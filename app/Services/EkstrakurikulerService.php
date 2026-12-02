<?php

namespace App\Services;

use App\Models\Ekstrakurikuler;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EkstrakurikulerService
{
    public function getPaginated(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = Ekstrakurikuler::query()->with('unit');

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('kode_ekskul', 'like', "%{$search}%")
                  ->orWhere('nama_ekskul', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['unit_id'])) {
            $query->where('unit_id', $filters['unit_id']);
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
        $item = Ekstrakurikuler::create($data);

        ActivityLogger::log('create', "Menambahkan ekstrakurikuler: {$item->nama_ekskul} ({$item->kode_ekskul})", $item, [
            'kode_ekskul' => $item->kode_ekskul,
            'unit_id' => $item->unit_id,
        ]);

        return $item;
    }

    public function update(Ekstrakurikuler $item, array $data): Ekstrakurikuler
    {
        $item->update($data);

        ActivityLogger::log('update', "Memperbarui ekstrakurikuler: {$item->nama_ekskul} ({$item->kode_ekskul})", $item, [
            'kode_ekskul' => $item->kode_ekskul,
            'unit_id' => $item->unit_id,
        ]);

        return $item;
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
