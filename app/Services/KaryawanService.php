<?php

namespace App\Services;

use App\Models\Karyawan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class KaryawanService
{
    public function getPaginated(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = Karyawan::query()->with([
            'unit',
            'roles:id,karyawan_id,role',
            'user:id,karyawan_id,username,email,is_aktif',
        ]);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%")
                  ->orWhere('nuptk', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['unit_id'])) {
            $query->where('unit_id', $filters['unit_id']);
        }

        if (!empty($filters['scope'])) {
            if ($filters['scope'] === 'guru') {
                $query->withRole('guru');
            } elseif ($filters['scope'] === 'karyawan') {
                $query->withAnyRole(Karyawan::NON_GURU_ROLES);
            }
        }

        if (!empty($filters['role'])) {
            $query->withRole($filters['role']);
        }

        if (isset($filters['is_aktif']) && $filters['is_aktif'] !== '') {
            $query->where('is_aktif', filter_var($filters['is_aktif'], FILTER_VALIDATE_BOOLEAN));
        }

        return $query->latest('id')->paginate($perPage)->withQueryString();
    }

    public function create(array $data): Karyawan
    {
        $customUsername = $data['username'] ?? null;
        $customPassword = $data['password'] ?? null;
        $roles = Karyawan::sortRolesByPriority($data['roles'] ?? (!empty($data['role']) ? [$data['role']] : []));
        $resolvedPrimary = Karyawan::resolvePrimaryRole($roles, $data['role'] ?? null);
        if ($resolvedPrimary) {
            $data['role'] = $resolvedPrimary;
        }
        unset($data['username'], $data['password'], $data['roles']);

        if (isset($data['foto']) && $data['foto'] instanceof UploadedFile) {
            $data['foto'] = $data['foto']->store('karyawan', 'public');
        }

        $karyawan = Karyawan::create($data);
        $karyawan->syncRoles($roles);

        app(UserProvisioningService::class)->syncKaryawanUser($karyawan, $customUsername, $customPassword);

        ActivityLogger::log('create', "Menambahkan pegawai/guru: {$karyawan->nama} (NIK: {$karyawan->nik})", $karyawan, [
            'role' => $karyawan->role,
            'roles' => $karyawan->role_list,
            'unit_id' => $karyawan->unit_id,
        ]);

        return $karyawan;
    }

    public function update(Karyawan $karyawan, array $data): Karyawan
    {
        $customUsername = $data['username'] ?? null;
        $customPassword = $data['password'] ?? null;
        $roles = $data['roles'] ?? null;
        unset($data['username'], $data['password'], $data['roles']);

        if (is_array($roles)) {
            $roles = Karyawan::sortRolesByPriority($roles);
            $resolvedPrimary = Karyawan::resolvePrimaryRole($roles, $data['role'] ?? $karyawan->role);
            if ($resolvedPrimary) {
                $data['role'] = $resolvedPrimary;
            }
        } elseif (!empty($data['role'])) {
            $roles = Karyawan::sortRolesByPriority([$data['role']]);
            $resolvedPrimary = Karyawan::resolvePrimaryRole($roles, $data['role']);
            if ($resolvedPrimary) {
                $data['role'] = $resolvedPrimary;
            }
        }

        if (isset($data['foto']) && $data['foto'] instanceof UploadedFile) {
            if ($karyawan->foto && Storage::disk('public')->exists($karyawan->foto)) {
                Storage::disk('public')->delete($karyawan->foto);
            }
            $data['foto'] = $data['foto']->store('karyawan', 'public');
        } elseif (array_key_exists('foto', $data) && is_null($data['foto'])) {
            if ($karyawan->foto && Storage::disk('public')->exists($karyawan->foto)) {
                Storage::disk('public')->delete($karyawan->foto);
            }
            $data['foto'] = null;
        }

        $karyawan->update($data);

        if (is_array($roles)) {
            $karyawan->syncRoles($roles);
        } elseif (!empty($data['role'])) {
            $karyawan->syncRoles([$data['role']]);
        }

        app(UserProvisioningService::class)->syncKaryawanUser($karyawan, $customUsername, $customPassword);

        ActivityLogger::log('update', "Memperbarui data pegawai/guru: {$karyawan->nama} (NIK: {$karyawan->nik})", $karyawan, [
            'role' => $karyawan->role,
            'roles' => $karyawan->role_list,
        ]);

        return $karyawan;
    }

    public function delete(Karyawan $karyawan): bool
    {
        if ($karyawan->foto && Storage::disk('public')->exists($karyawan->foto)) {
            Storage::disk('public')->delete($karyawan->foto);
        }

        ActivityLogger::log('delete', "Menghapus data pegawai/guru: {$karyawan->nama} (NIK: {$karyawan->nik})", $karyawan);

        return $karyawan->delete();
    }
}
