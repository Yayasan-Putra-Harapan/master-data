<?php

namespace App\Services;

use App\Models\Ekstrakurikuler;
use App\Models\JadwalPelajaran;
use App\Models\TahunAjaran;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EkstrakurikulerService
{
    public function getPaginated(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = Ekstrakurikuler::query()->with([
            'unit',
            'kurikulum:id,kode_kurikulum,nama_kurikulum,is_aktif',
            'pembina:id,nip,nama,unit_id,role,is_aktif',
            'ruang.bangunan:id,kode_bangunan,nama_bangunan,unit_id',
        ]);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('kode_ekskul', 'like', "%{$search}%")
                  ->orWhere('nama_ekskul', 'like', "%{$search}%")
                  ->orWhere('lokasi', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['unit_id'])) {
            $query->where('unit_id', $filters['unit_id']);
        }

        if (!empty($filters['kurikulum_id'])) {
            $kurId = (int) $filters['kurikulum_id'];
            $query->whereHas('kurikulum', fn ($q) => $q->where('kurikulum.id', $kurId));
        } elseif (!empty($filters['tahun_ajaran_id'])) {
            $ta = TahunAjaran::with('unitKurikulum')->find((int) $filters['tahun_ajaran_id']);
            if ($ta) {
                if (!empty($filters['unit_id'])) {
                    $resolvedKurId = $ta->resolveKurikulumIdForUnit((int) $filters['unit_id']);
                    if ($resolvedKurId) {
                        $query->whereHas('kurikulum', fn ($q) => $q->where('kurikulum.id', $resolvedKurId));
                    }
                } else {
                    $overrideByUnit = $ta->unitKurikulum->pluck('kurikulum_id', 'unit_id');
                    $defaultKurId = $ta->kurikulum_id ? (int) $ta->kurikulum_id : null;

                    $query->where(function ($outer) use ($overrideByUnit, $defaultKurId) {
                        foreach ($overrideByUnit as $uId => $kurId) {
                            $outer->orWhere(function ($q) use ($uId, $kurId) {
                                $q->where('unit_id', (int) $uId)
                                    ->whereHas('kurikulum', fn ($kq) => $kq->where('kurikulum.id', (int) $kurId));
                            });
                        }

                        if ($defaultKurId) {
                            $outer->orWhere(function ($q) use ($overrideByUnit, $defaultKurId) {
                                if ($overrideByUnit->isNotEmpty()) {
                                    $q->whereNotIn('unit_id', $overrideByUnit->keys()->map(fn ($id) => (int) $id)->all());
                                }
                                $q->whereHas('kurikulum', fn ($kq) => $kq->where('kurikulum.id', $defaultKurId));
                            });
                        }
                    });
                }
            }
        }

        if (!empty($filters['pembina_id'])) {
            $query->where('pembina_id', $filters['pembina_id']);
        }

        if (!empty($filters['hari'])) {
            $query->where('hari', strtolower((string) $filters['hari']));
        }

        if (!empty($filters['kategori'])) {
            $query->where('kategori', $filters['kategori']);
        }

        if (isset($filters['is_aktif']) && $filters['is_aktif'] !== '') {
            $query->where('is_aktif', filter_var($filters['is_aktif'], FILTER_VALIDATE_BOOLEAN));
        }

        return $query->latest('id')->paginate($perPage)->withQueryString();
    }

    public function create(array $data): Ekstrakurikuler
    {
        $normalized = $this->normalizePayload($data);
        $kurikulumIds = $normalized['kurikulum_ids'] ?? null;
        $hasWajibParam = array_key_exists('wajib_kurikulum_ids', $normalized);
        $wajibKurikulumIds = $normalized['wajib_kurikulum_ids'] ?? [];
        unset($normalized['kurikulum_ids'], $normalized['wajib_kurikulum_ids']);

        $conflicts = app(ScheduleConflictService::class)->validateEkstrakurikulerConflicts($normalized);
        if (!empty($conflicts)) {
            throw ValidationException::withMessages($conflicts);
        }

        $item = DB::transaction(function () use ($normalized, $kurikulumIds, $wajibKurikulumIds, $hasWajibParam): Ekstrakurikuler {
            $ekskul = Ekstrakurikuler::create($normalized);

            if (is_array($kurikulumIds)) {
                $this->syncKurikulumPivot($ekskul, $kurikulumIds, $wajibKurikulumIds, $hasWajibParam);
            }

            return $ekskul;
        });

        ActivityLogger::log('create', "Menambahkan ekstrakurikuler: {$item->nama_ekskul} ({$item->kode_ekskul})", $item, [
            'kode_ekskul' => $item->kode_ekskul,
            'unit_id' => $item->unit_id,
            'pembina_id' => $item->pembina_id,
        ]);

        return $item->fresh(['unit', 'kurikulum:id,kode_kurikulum,nama_kurikulum,is_aktif', 'pembina', 'ruang.bangunan']);
    }

    public function update(Ekstrakurikuler $item, array $data): Ekstrakurikuler
    {
        $normalized = $this->normalizePayload($data);
        $hasKurikulumIds = array_key_exists('kurikulum_ids', $normalized);
        $kurikulumIds = $hasKurikulumIds ? ($normalized['kurikulum_ids'] ?? []) : null;
        $hasWajibParam = array_key_exists('wajib_kurikulum_ids', $normalized);
        $wajibKurikulumIds = $normalized['wajib_kurikulum_ids'] ?? [];
        unset($normalized['kurikulum_ids'], $normalized['wajib_kurikulum_ids']);

        $mergedForConflict = [
            'is_aktif' => array_key_exists('is_aktif', $normalized) ? $normalized['is_aktif'] : $item->is_aktif,
            'hari' => array_key_exists('hari', $normalized) ? $normalized['hari'] : $item->hari,
            'jam_mulai' => array_key_exists('jam_mulai', $normalized) ? $normalized['jam_mulai'] : $item->jam_mulai,
            'jam_selesai' => array_key_exists('jam_selesai', $normalized) ? $normalized['jam_selesai'] : $item->jam_selesai,
            'pembina_id' => array_key_exists('pembina_id', $normalized) ? $normalized['pembina_id'] : $item->pembina_id,
            'ruang_id' => array_key_exists('ruang_id', $normalized) ? $normalized['ruang_id'] : $item->ruang_id,
        ];

        $conflicts = app(ScheduleConflictService::class)->validateEkstrakurikulerConflicts($mergedForConflict, $item->id);
        if (!empty($conflicts)) {
            throw ValidationException::withMessages($conflicts);
        }

        DB::transaction(function () use ($item, $normalized, $hasKurikulumIds, $kurikulumIds, $wajibKurikulumIds, $hasWajibParam): void {
            $item->update($normalized);

            if ($hasKurikulumIds && is_array($kurikulumIds)) {
                $this->syncKurikulumPivot($item, $kurikulumIds, $wajibKurikulumIds, $hasWajibParam, preserveIfOmittedWajib: true);
            }
        });

        ActivityLogger::log('update', "Memperbarui ekstrakurikuler: {$item->nama_ekskul} ({$item->kode_ekskul})", $item, [
            'kode_ekskul' => $item->kode_ekskul,
            'unit_id' => $item->unit_id,
            'pembina_id' => $item->pembina_id,
        ]);

        return $item->fresh(['unit', 'kurikulum:id,kode_kurikulum,nama_kurikulum,is_aktif', 'pembina', 'ruang.bangunan']);
    }

    /**
     * @param  array<int, int|string>  $kurikulumIds
     * @param  array<int, int|string>  $wajibKurikulumIds
     */
    private function syncKurikulumPivot(
        Ekstrakurikuler $item,
        array $kurikulumIds,
        array $wajibKurikulumIds = [],
        bool $hasWajibParam = false,
        bool $preserveIfOmittedWajib = false
    ): void {
        $cleanKurIds = array_values(array_unique(array_filter(array_map('intval', $kurikulumIds))));
        $wajibSet = array_flip(array_map('intval', $wajibKurikulumIds));
        $existingWajib = $preserveIfOmittedWajib
            ? $item->kurikulum->mapWithKeys(fn ($k) => [(int) $k->id => (bool) ($k->pivot->is_wajib ?? false)])->all()
            : [];

        $syncMap = [];
        foreach ($cleanKurIds as $kurId) {
            if ($hasWajibParam) {
                $isWajib = isset($wajibSet[$kurId]);
            } elseif ($preserveIfOmittedWajib) {
                $isWajib = $existingWajib[$kurId] ?? ($item->kategori === 'wajib');
            } else {
                $isWajib = $item->kategori === 'wajib';
            }

            $syncMap[$kurId] = ['is_wajib' => $isWajib];
        }

        $item->kurikulum()->sync($syncMap);
    }

    private function normalizePayload(array $data): array
    {
        foreach (['jam_mulai', 'jam_selesai'] as $timeField) {
            if (array_key_exists($timeField, $data)) {
                $data[$timeField] = $data[$timeField]
                    ? JadwalPelajaran::normalizeTime((string) $data[$timeField])
                    : null;
            }
        }

        if (array_key_exists('hari', $data)) {
            $data['hari'] = $data['hari'] ? strtolower((string) $data['hari']) : null;
        }

        foreach (['pembina_id', 'ruang_id', 'lokasi', 'deskripsi'] as $nullable) {
            if (array_key_exists($nullable, $data) && $data[$nullable] === '') {
                $data[$nullable] = null;
            }
        }

        return $data;
    }

    public function delete(Ekstrakurikuler $item): bool
    {
        $deleted = $item->delete();

        if ($deleted) {
            ActivityLogger::log('delete', "Menghapus ekstrakurikuler: {$item->nama_ekskul} ({$item->kode_ekskul})", $item);
        }

        return $deleted;
    }
}
