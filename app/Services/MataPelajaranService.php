<?php

namespace App\Services;

use App\Models\MataPelajaran;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class MataPelajaranService
{
    public function getPaginated(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = MataPelajaran::query()->with([
            'unit',
            'kurikulum:id,kode_kurikulum,nama_kurikulum,is_aktif',
        ]);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('kode_mapel', 'like', "%{$search}%")
                  ->orWhere('nama_mapel', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['unit_id'])) {
            $query->where('unit_id', $filters['unit_id']);
        }

        if (!empty($filters['kelompok'])) {
            $query->where('kelompok', $filters['kelompok']);
        }

        if (!empty($filters['kurikulum_id'])) {
            $kurId = (int) $filters['kurikulum_id'];
            $query->whereHas('kurikulum', fn ($q) => $q->where('kurikulum.id', $kurId));
        }

        return $query->latest('id')->paginate($perPage)->withQueryString();
    }

    public function create(array $data): MataPelajaran
    {
        return DB::transaction(function () use ($data): MataPelajaran {
            $kurikulumIds = $data['kurikulum_ids'] ?? null;
            unset($data['kurikulum_ids']);

            $mapel = MataPelajaran::create($data);

            if (is_array($kurikulumIds)) {
                $mapel->kurikulum()->sync(array_values(array_unique(array_map('intval', $kurikulumIds))));
            }

            return $mapel->fresh(['unit', 'kurikulum:id,kode_kurikulum,nama_kurikulum,is_aktif']);
        });
    }

    public function update(MataPelajaran $item, array $data): MataPelajaran
    {
        return DB::transaction(function () use ($item, $data): MataPelajaran {
            $kurikulumIds = array_key_exists('kurikulum_ids', $data) ? ($data['kurikulum_ids'] ?? []) : null;
            unset($data['kurikulum_ids']);

            $item->update($data);

            if (is_array($kurikulumIds)) {
                $item->kurikulum()->sync(array_values(array_unique(array_map('intval', $kurikulumIds))));
            }

            return $item->fresh(['unit', 'kurikulum:id,kode_kurikulum,nama_kurikulum,is_aktif']);
        });
    }

    public function delete(MataPelajaran $item): bool
    {
        return $item->delete();
    }
}
