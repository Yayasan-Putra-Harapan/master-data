<?php

namespace App\Services;

use App\Models\Alumni;
use App\Models\Siswa;
use App\Models\Unit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AlumniService
{
    private const BIODATA_FIELDS = [
        'nisn',
        'nis',
        'nik',
        'nama_lengkap',
        'nama_panggilan',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'agama',
        'orang_tua_id',
        'no_hp',
        'alamat',
        'angkatan',
    ];

    public function buildFilteredQuery(array $filters = []): Builder
    {
        $query = Alumni::query()
            ->whereHas('siswa')
            ->with([
                'unit',
                'siswa.unit',
                'siswa.orangTua',
                'siswa.alumni.unit',
                'siswa.latestAlumni.unit',
                'siswa.user:id,siswa_id,username,email,role,is_aktif',
            ]);

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('catatan', 'like', "%{$search}%")
                    ->orWhereHas('siswa', function ($sq) use ($search) {
                        $sq->where('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('nisn', 'like', "%{$search}%")
                            ->orWhere('nis', 'like', "%{$search}%")
                            ->orWhere('nik', 'like', "%{$search}%")
                            ->orWhere('no_hp', 'like', "%{$search}%");
                    });
            });
        }

        if (! empty($filters['unit_id'])) {
            $query->where('unit_id', (int) $filters['unit_id']);
        }

        if (! empty($filters['jenjang_lulus'])) {
            $query->where('jenjang_lulus', $filters['jenjang_lulus']);
        }

        if (! empty($filters['tahun_lulus'])) {
            $query->where('tahun_lulus', (int) $filters['tahun_lulus']);
        }

        if (! empty($filters['status_siswa'])) {
            $statusSiswa = $filters['status_siswa'];
            $query->whereHas('siswa', fn ($sq) => $sq->where('status', $statusSiswa));
        }

        if (! empty($filters['latest_only']) && filter_var($filters['latest_only'], FILTER_VALIDATE_BOOLEAN)) {
            $query->whereNotExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('alumni as newer')
                    ->whereColumn('newer.siswa_id', 'alumni.siswa_id')
                    ->whereNull('newer.deleted_at')
                    ->where(function ($cmp) {
                        $cmp->whereColumn('newer.tahun_lulus', '>', 'alumni.tahun_lulus')
                            ->orWhere(function ($tie) {
                                $tie->whereColumn('newer.tahun_lulus', '=', 'alumni.tahun_lulus')
                                    ->whereColumn('newer.id', '>', 'alumni.id');
                            });
                    });
            });
        }

        return $query;
    }

    public function getPaginated(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return $this->buildFilteredQuery($filters)
            ->orderByDesc('tahun_lulus')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getSiswaOptions(?string $search = null, int $limit = 50): Collection
    {
        return Siswa::query()
            ->with(['unit:id,kode_unit,nama_unit,jenjang', 'alumni:id,siswa_id,unit_id,jenjang_lulus,tahun_lulus'])
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%");
                });
            })
            ->orderBy('nama_lengkap')
            ->limit($limit)
            ->get(['id', 'nisn', 'nis', 'nama_lengkap', 'jenis_kelamin', 'unit_id', 'status', 'angkatan']);
    }

    /**
     * @return array<int, int>
     */
    public function getDistinctTahunLulus(?int $unitId = null): array
    {
        return Alumni::query()
            ->when($unitId, fn ($q) => $q->where('unit_id', $unitId))
            ->select('tahun_lulus')
            ->distinct()
            ->orderByDesc('tahun_lulus')
            ->pluck('tahun_lulus')
            ->map(fn ($year) => (int) $year)
            ->values()
            ->all();
    }

    public function create(array $data): Alumni
    {
        return DB::transaction(function () use ($data): Alumni {
            $unit = Unit::findOrFail((int) $data['unit_id']);
            $tahunLulus = (int) $data['tahun_lulus'];
            $catatan = $data['catatan'] ?? null;

            if (! empty($data['siswa_id'])) {
                $siswa = Siswa::findOrFail((int) $data['siswa_id']);

                if (! empty($data['mark_siswa_lulus']) && $siswa->status === 'aktif' && (int) $siswa->unit_id === (int) $unit->id) {
                    $siswa->pendingTahunLulus = $tahunLulus;
                    $siswa->status = 'lulus';
                    $siswa->save();
                }

                $alumni = Alumni::syncForGraduation(
                    siswa: $siswa,
                    unit: $unit,
                    tahunLulus: $tahunLulus,
                    overwriteYear: true,
                    catatan: $catatan,
                    overwriteCatatan: array_key_exists('catatan', $data),
                );

                ActivityLogger::log(
                    'create',
                    "Menambahkan data alumni: {$siswa->nama_lengkap} (Lulus {$unit->kode_unit} {$tahunLulus})",
                    $alumni,
                    ['siswa_id' => $siswa->id, 'unit_id' => $unit->id, 'tahun_lulus' => $tahunLulus]
                );

                return $alumni->fresh(['unit', 'siswa.unit', 'siswa.orangTua', 'siswa.latestAlumni.unit', 'siswa.user']);
            }

            $customUsername = $data['username'] ?? null;
            $customPassword = $data['password'] ?? null;

            $siswaPayload = [
                'unit_id' => $unit->id,
                'angkatan' => (int) ($data['angkatan'] ?? $tahunLulus),
                'status' => 'lulus',
                'agama' => ($data['agama'] ?? null) ?: 'Islam',
            ];

            foreach (self::BIODATA_FIELDS as $field) {
                if (array_key_exists($field, $data) && $field !== 'angkatan' && $field !== 'agama') {
                    $siswaPayload[$field] = $data[$field];
                }
            }

            if (isset($data['foto']) && $data['foto'] instanceof UploadedFile) {
                $siswaPayload['foto'] = $data['foto']->store('siswa', 'public');
            }

            $siswa = new Siswa($siswaPayload);
            $siswa->pendingTahunLulus = $tahunLulus;
            $siswa->save();

            $alumni = Alumni::syncForGraduation(
                siswa: $siswa,
                unit: $unit,
                tahunLulus: $tahunLulus,
                overwriteYear: true,
                catatan: $catatan,
                overwriteCatatan: true,
            );

            if ($customUsername !== null || $customPassword !== null) {
                app(UserProvisioningService::class)->syncSiswaUser($siswa, $customUsername, $customPassword);
            }

            ActivityLogger::log(
                'create',
                "Menambahkan alumni baru: {$siswa->nama_lengkap} (NISN: {$siswa->nisn}, Lulus {$unit->kode_unit} {$tahunLulus})",
                $alumni,
                ['siswa_id' => $siswa->id, 'unit_id' => $unit->id, 'tahun_lulus' => $tahunLulus]
            );

            return $alumni->fresh(['unit', 'siswa.unit', 'siswa.orangTua', 'siswa.latestAlumni.unit', 'siswa.user']);
        });
    }

    public function update(Alumni $alumni, array $data): Alumni
    {
        return DB::transaction(function () use ($alumni, $data): Alumni {
            $siswa = $alumni->siswa()->firstOrFail();
            $oldUnitId = (int) $alumni->unit_id;
            $customUsername = $data['username'] ?? null;
            $customPassword = $data['password'] ?? null;

            $siswaUpdates = [];
            foreach (self::BIODATA_FIELDS as $field) {
                if (array_key_exists($field, $data)) {
                    $siswaUpdates[$field] = $data[$field];
                }
            }

            if (isset($data['foto']) && $data['foto'] instanceof UploadedFile) {
                if ($siswa->foto && Storage::disk('public')->exists($siswa->foto)) {
                    Storage::disk('public')->delete($siswa->foto);
                }
                $siswaUpdates['foto'] = $data['foto']->store('siswa', 'public');
            } elseif (! empty($data['hapus_foto'])) {
                if ($siswa->foto && Storage::disk('public')->exists($siswa->foto)) {
                    Storage::disk('public')->delete($siswa->foto);
                }
                $siswaUpdates['foto'] = null;
            }

            $alumniUpdates = [];
            if (array_key_exists('unit_id', $data)) {
                $newUnit = Unit::findOrFail((int) $data['unit_id']);
                $alumniUpdates['unit_id'] = $newUnit->id;
                $alumniUpdates['jenjang_lulus'] = $newUnit->jenjang;

                if ((int) $newUnit->id !== $oldUnitId) {
                    Alumni::onlyTrashed()
                        ->where('siswa_id', $siswa->id)
                        ->where('unit_id', $newUnit->id)
                        ->where('id', '!=', $alumni->id)
                        ->forceDelete();
                }

                $latestId = $siswa->latestAlumni()->value('id');
                if ($siswa->status === 'lulus' && (int) $siswa->unit_id === $oldUnitId && (! $latestId || (int) $latestId === (int) $alumni->id)) {
                    $siswaUpdates['unit_id'] = $newUnit->id;
                }
            }

            if (array_key_exists('tahun_lulus', $data)) {
                $alumniUpdates['tahun_lulus'] = (int) $data['tahun_lulus'];
            }

            if (array_key_exists('catatan', $data)) {
                $alumniUpdates['catatan'] = $data['catatan'];
            }

            // Update graduation entry first (without firing duplicate user sync), then update shared siswa once.
            if ($alumniUpdates !== []) {
                Alumni::withoutEvents(fn () => $alumni->update($alumniUpdates));
            }

            if ($siswaUpdates !== []) {
                $siswa->skipAutoAlumniOnSave = true;
                Siswa::withoutEvents(fn () => $siswa->update($siswaUpdates));
                $siswa->skipAutoAlumniOnSave = false;
            }

            app(UserProvisioningService::class)->syncSiswaUser($siswa->fresh(), $customUsername, $customPassword);

            ActivityLogger::log(
                'update',
                "Memperbarui data alumni: {$siswa->nama_lengkap} (Lulus {$alumni->jenjang_lulus} {$alumni->tahun_lulus})",
                $alumni
            );

            return $alumni->fresh(['unit', 'siswa.unit', 'siswa.orangTua', 'siswa.latestAlumni.unit', 'siswa.user']);
        });
    }

    public function delete(Alumni $alumni): bool
    {
        $siswaName = $alumni->siswa?->nama_lengkap ?? "Siswa #{$alumni->siswa_id}";
        $unitCode = $alumni->unit?->kode_unit ?? "Unit #{$alumni->unit_id}";

        ActivityLogger::log(
            'delete',
            "Menghapus catatan alumni: {$siswaName} ({$unitCode} {$alumni->tahun_lulus})",
            $alumni
        );

        return (bool) $alumni->delete();
    }
}
