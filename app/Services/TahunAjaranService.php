<?php

namespace App\Services;

use App\Models\TahunAjaran;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class TahunAjaranService
{
    public function getPaginated(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = TahunAjaran::query()
            ->with([
                'kurikulum:id,kode_kurikulum,nama_kurikulum,is_aktif',
                'unitKurikulum.unit:id,kode_unit,nama_unit',
                'unitKurikulum.kurikulum:id,kode_kurikulum,nama_kurikulum',
            ])
            ->withCount('kelas');

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('kode', 'like', "%{$search}%")
                  ->orWhere('nama', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['semester'])) {
            $query->where('semester', $filters['semester']);
        }

        if (!empty($filters['kurikulum_id'])) {
            $kurId = (int) $filters['kurikulum_id'];
            $query->where(function ($q) use ($kurId) {
                $q->where('kurikulum_id', $kurId)
                    ->orWhereHas('unitKurikulum', fn ($sub) => $sub->where('kurikulum_id', $kurId));
            });
        }

        if (isset($filters['is_aktif']) && $filters['is_aktif'] !== '') {
            $query->where('is_aktif', filter_var($filters['is_aktif'], FILTER_VALIDATE_BOOLEAN));
        }

        return $query->latest('id')->paginate($perPage)->withQueryString();
    }

    public function getAll(): Collection
    {
        return TahunAjaran::with('kurikulum:id,kode_kurikulum,nama_kurikulum')->orderBy('id', 'desc')->get();
    }

    public function create(array $data): TahunAjaran
    {
        return DB::transaction(function () use ($data): TahunAjaran {
            $unitOverrides = $data['unit_kurikulum'] ?? null;
            unset($data['unit_kurikulum']);

            if (!empty($data['is_aktif'])) {
                TahunAjaran::where('is_aktif', true)->update(['is_aktif' => false]);
            }

            $item = TahunAjaran::create($data);

            if (is_array($unitOverrides)) {
                $this->syncUnitKurikulum($item, $unitOverrides);
            }

            return $item->fresh([
                'kurikulum:id,kode_kurikulum,nama_kurikulum,is_aktif',
                'unitKurikulum.unit:id,kode_unit,nama_unit',
                'unitKurikulum.kurikulum:id,kode_kurikulum,nama_kurikulum',
            ]);
        });
    }

    public function update(TahunAjaran $item, array $data): TahunAjaran
    {
        return DB::transaction(function () use ($item, $data): TahunAjaran {
            $unitOverrides = array_key_exists('unit_kurikulum', $data) ? ($data['unit_kurikulum'] ?? []) : null;
            unset($data['unit_kurikulum']);

            if (!empty($data['is_aktif']) && !$item->is_aktif) {
                TahunAjaran::where('is_aktif', true)->update(['is_aktif' => false]);
            }

            $item->update($data);

            if (is_array($unitOverrides)) {
                $this->syncUnitKurikulum($item, $unitOverrides);
            }

            return $item->fresh([
                'kurikulum:id,kode_kurikulum,nama_kurikulum,is_aktif',
                'unitKurikulum.unit:id,kode_unit,nama_unit',
                'unitKurikulum.kurikulum:id,kode_kurikulum,nama_kurikulum',
            ]);
        });
    }

    public function delete(TahunAjaran $item): bool
    {
        return $item->delete();
    }

    /**
     * @param  array<int, array{unit_id: int|string, kurikulum_id?: int|string|null}>  $overrides
     */
    private function syncUnitKurikulum(TahunAjaran $item, array $overrides): void
    {
        $item->unitKurikulum()->delete();

        $defaultKurikulumId = $item->kurikulum_id ? (int) $item->kurikulum_id : null;
        $seenUnits = [];

        foreach ($overrides as $entry) {
            $unitId = (int) ($entry['unit_id'] ?? 0);
            $kurikulumId = isset($entry['kurikulum_id']) && $entry['kurikulum_id'] !== ''
                ? (int) $entry['kurikulum_id']
                : null;

            if ($unitId <= 0 || $kurikulumId === null || isset($seenUnits[$unitId])) {
                continue;
            }

            // Hanya simpan jika berbeda dari kurikulum default (atau saat default belum disetel).
            if ($defaultKurikulumId !== null && $kurikulumId === $defaultKurikulumId) {
                continue;
            }

            $item->unitKurikulum()->create([
                'unit_id' => $unitId,
                'kurikulum_id' => $kurikulumId,
            ]);
            $seenUnits[$unitId] = true;
        }
    }
}
