<?php

namespace App\Services;

use App\Models\Vendor;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class VendorService
{
    public function getPaginated(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = Vendor::query();

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('kode_vendor', 'like', "%{$search}%")
                  ->orWhere('nama_vendor', 'like', "%{$search}%")
                  ->orWhere('nama_kontak', 'like', "%{$search}%")
                  ->orWhere('telepon', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['kategori'])) {
            $query->where('kategori', $filters['kategori']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->latest('id')->paginate($perPage)->withQueryString();
    }

    public function create(array $data): Vendor
    {
        if (isset($data['logo']) && $data['logo'] instanceof UploadedFile) {
            $data['logo'] = $data['logo']->store('vendor', 'public');
        }

        $vendor = Vendor::create($data);

        ActivityLogger::log('create', "Menambahkan rekanan/vendor: {$vendor->nama_vendor} (Kode: {$vendor->kode_vendor})", $vendor, [
            'kode_vendor' => $vendor->kode_vendor,
            'kategori' => $vendor->kategori,
        ]);

        return $vendor;
    }

    public function update(Vendor $item, array $data): Vendor
    {
        if (isset($data['logo']) && $data['logo'] instanceof UploadedFile) {
            $this->deleteLogoFile($item->logo);
            $data['logo'] = $data['logo']->store('vendor', 'public');
        } elseif (array_key_exists('logo', $data) && is_null($data['logo'])) {
            $this->deleteLogoFile($item->logo);
            $data['logo'] = null;
        }

        $item->update($data);

        ActivityLogger::log('update', "Memperbarui rekanan/vendor: {$item->nama_vendor} (Kode: {$item->kode_vendor})", $item, [
            'kode_vendor' => $item->kode_vendor,
            'kategori' => $item->kategori,
        ]);

        return $item;
    }

    public function delete(Vendor $item): bool
    {
        $this->deleteLogoFile($item->logo);

        ActivityLogger::log('delete', "Menghapus rekanan/vendor: {$item->nama_vendor} (Kode: {$item->kode_vendor})", $item);

        return $item->delete();
    }

    protected function deleteLogoFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
