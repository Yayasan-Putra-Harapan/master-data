<?php

namespace App\Services;

use App\Models\Ekstrakurikuler;
use App\Models\Kurikulum;
use App\Models\MataPelajaran;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class KurikulumService
{
    public function getPaginated(array $filters = [], int $perPage = 10, ?int $unitId = null): LengthAwarePaginator
    {
        $query = Kurikulum::query()
            ->withCount([
                'mataPelajaran as mata_pelajaran_count' => fn ($q) => $unitId
                    ? $q->where('mata_pelajaran.unit_id', $unitId)
                    : $q,
                'ekstrakurikuler as ekstrakurikuler_count' => fn ($q) => $unitId
                    ? $q->where('ekstrakurikuler.unit_id', $unitId)
                    : $q,
                'tahunAjaran',
            ])
            ->with([
                'mataPelajaran' => fn ($q) => $q
                    ->when($unitId, fn ($sub) => $sub->where('mata_pelajaran.unit_id', $unitId))
                    ->with('unit:id,kode_unit,nama_unit')
                    ->orderBy('mata_pelajaran.unit_id')
                    ->orderBy('mata_pelajaran.nama_mapel'),
                'ekstrakurikuler' => fn ($q) => $q
                    ->when($unitId, fn ($sub) => $sub->where('ekstrakurikuler.unit_id', $unitId))
                    ->with('unit:id,kode_unit,nama_unit')
                    ->orderBy('ekstrakurikuler.unit_id')
                    ->orderBy('ekstrakurikuler.nama_ekskul'),
            ]);

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('kode_kurikulum', 'like', "%{$search}%")
                    ->orWhere('nama_kurikulum', 'like', "%{$search}%");
            });
        }

        if (isset($filters['is_aktif']) && $filters['is_aktif'] !== '') {
            $query->where('is_aktif', filter_var($filters['is_aktif'], FILTER_VALIDATE_BOOLEAN));
        }

        return $query->latest('id')->paginate($perPage)->withQueryString();
    }

    public function create(array $data, ?int $operatorUnitId = null): Kurikulum
    {
        return DB::transaction(function () use ($data, $operatorUnitId): Kurikulum {
            $mapelIds = $data['mata_pelajaran_ids'] ?? null;
            $ekskulItems = $data['ekstrakurikuler_items'] ?? ($data['ekstrakurikuler_ids'] ?? null);
            unset($data['mata_pelajaran_ids'], $data['ekstrakurikuler_ids'], $data['ekstrakurikuler_items']);

            $kurikulum = Kurikulum::create($data);

            if (is_array($mapelIds)) {
                $this->syncMapel($kurikulum, $mapelIds, $operatorUnitId);
            }
            if (is_array($ekskulItems)) {
                $this->syncEkstrakurikuler($kurikulum, $ekskulItems, $operatorUnitId);
            }

            ActivityLogger::log('create', "Menambahkan kurikulum: {$kurikulum->nama_kurikulum} ({$kurikulum->kode_kurikulum})", $kurikulum);

            return $kurikulum->fresh(['mataPelajaran.unit', 'ekstrakurikuler.unit'])->loadCount(['mataPelajaran', 'ekstrakurikuler', 'tahunAjaran']);
        });
    }

    public function update(Kurikulum $kurikulum, array $data, ?int $operatorUnitId = null): Kurikulum
    {
        return DB::transaction(function () use ($kurikulum, $data, $operatorUnitId): Kurikulum {
            $mapelIds = array_key_exists('mata_pelajaran_ids', $data) ? ($data['mata_pelajaran_ids'] ?? []) : null;
            $hasEkskul = array_key_exists('ekstrakurikuler_items', $data) || array_key_exists('ekstrakurikuler_ids', $data);
            $ekskulItems = $hasEkskul
                ? ($data['ekstrakurikuler_items'] ?? ($data['ekstrakurikuler_ids'] ?? []))
                : null;
            unset($data['mata_pelajaran_ids'], $data['ekstrakurikuler_ids'], $data['ekstrakurikuler_items']);

            if (! empty($data)) {
                $kurikulum->update($data);
            }

            if (is_array($mapelIds)) {
                $this->syncMapel($kurikulum, $mapelIds, $operatorUnitId);
            }
            if (is_array($ekskulItems)) {
                $this->syncEkstrakurikuler($kurikulum, $ekskulItems, $operatorUnitId);
            }

            ActivityLogger::log('update', "Memperbarui kurikulum: {$kurikulum->nama_kurikulum} ({$kurikulum->kode_kurikulum})", $kurikulum);

            return $kurikulum->fresh(['mataPelajaran.unit', 'ekstrakurikuler.unit'])->loadCount(['mataPelajaran', 'ekstrakurikuler', 'tahunAjaran']);
        });
    }

    public function delete(Kurikulum $kurikulum): bool
    {
        $deleted = (bool) $kurikulum->delete();

        if ($deleted) {
            ActivityLogger::log('delete', "Menghapus kurikulum: {$kurikulum->nama_kurikulum} ({$kurikulum->kode_kurikulum})", $kurikulum);
        }

        return $deleted;
    }

    /**
     * @param  array<int, int|string>  $mapelIds
     */
    private function syncMapel(Kurikulum $kurikulum, array $mapelIds, ?int $operatorUnitId = null): void
    {
        $cleanIds = array_values(array_unique(array_map('intval', $mapelIds)));

        if ($operatorUnitId !== null) {
            // Operator hanya mengelola keterikatan mapel milik unitnya tanpa melepas mapel unit lain.
            $allowedUnitIds = MataPelajaran::where('unit_id', $operatorUnitId)
                ->whereIn('id', $cleanIds)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $otherUnitIds = $kurikulum->mataPelajaran()
                ->where('mata_pelajaran.unit_id', '!=', $operatorUnitId)
                ->pluck('mata_pelajaran.id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $kurikulum->mataPelajaran()->sync(array_values(array_unique(array_merge($otherUnitIds, $allowedUnitIds))));

            return;
        }

        $kurikulum->mataPelajaran()->sync($cleanIds);
    }

    /**
     * Sync Ekstrakurikuler (beserta flag is_wajib per kurikulum) dengan isolasi unit untuk Operator.
     *
     * @param  array<int, int|string|array{id: int|string, is_wajib?: bool}>  $items
     */
    public function syncEkstrakurikuler(Kurikulum $kurikulum, array $items, ?int $operatorUnitId = null): void
    {
        $kategoriById = Ekstrakurikuler::pluck('kategori', 'id');
        $unitById = Ekstrakurikuler::pluck('unit_id', 'id');
        $syncMap = [];

        foreach ($items as $entry) {
            $id = (int) (is_array($entry) ? ($entry['id'] ?? 0) : $entry);
            if ($id <= 0 || ! $kategoriById->has($id)) {
                continue;
            }
            if ($operatorUnitId !== null && (int) $unitById->get($id) !== $operatorUnitId) {
                continue;
            }

            $defaultWajib = $kategoriById->get($id) === 'wajib';
            $isWajib = is_array($entry) && array_key_exists('is_wajib', $entry)
                ? (bool) $entry['is_wajib']
                : $defaultWajib;

            $syncMap[$id] = ['is_wajib' => $isWajib];
        }

        if ($operatorUnitId !== null) {
            $otherUnits = $kurikulum->ekstrakurikuler()
                ->where('ekstrakurikuler.unit_id', '!=', $operatorUnitId)
                ->get(['ekstrakurikuler.id']);

            foreach ($otherUnits as $other) {
                $syncMap[(int) $other->id] = [
                    'is_wajib' => (bool) ($other->pivot->is_wajib ?? false),
                ];
            }
        }

        $kurikulum->ekstrakurikuler()->sync($syncMap);
    }
}
