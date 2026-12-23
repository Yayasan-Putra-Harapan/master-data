<?php

namespace App\Services;

use App\Models\GuruMapel;
use App\Models\Karyawan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GuruMapelService
{
    public function getPaginated(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = GuruMapel::query()->with([
            'kelas.unit:id,kode_unit,nama_unit',
            'kelas.tahunAjaran:id,kode,nama,semester,is_aktif',
            'mataPelajaran:id,kode_mapel,nama_mapel,unit_id,kelompok,beban_jam',
            'guru:id,nip,nama,unit_id,is_aktif',
            'tahunAjaran:id,kode,nama,semester,is_aktif',
        ]);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->whereHas('kelas', fn ($kq) => $kq->where('nama_kelas', 'like', "%{$search}%")->orWhere('kode_kelas', 'like', "%{$search}%"))
                    ->orWhereHas('mataPelajaran', fn ($mq) => $mq->where('nama_mapel', 'like', "%{$search}%")->orWhere('kode_mapel', 'like', "%{$search}%"))
                    ->orWhereHas('guru', fn ($gq) => $gq->where('nama', 'like', "%{$search}%")->orWhere('nip', 'like', "%{$search}%"));
            });
        }

        if (!empty($filters['unit_id'])) {
            $unitId = (int) $filters['unit_id'];
            $query->whereHas('kelas', fn ($kq) => $kq->where('unit_id', $unitId));
        }

        if (!empty($filters['tahun_ajaran_id'])) {
            $query->where('tahun_ajaran_id', (int) $filters['tahun_ajaran_id']);
        }

        if (!empty($filters['kelas_id'])) {
            $query->where('kelas_id', (int) $filters['kelas_id']);
        }

        if (!empty($filters['mata_pelajaran_id'])) {
            $query->where('mata_pelajaran_id', (int) $filters['mata_pelajaran_id']);
        }

        if (!empty($filters['guru_id'])) {
            $query->where('guru_id', (int) $filters['guru_id']);
        }

        if (isset($filters['is_aktif']) && $filters['is_aktif'] !== '') {
            $query->where('is_aktif', filter_var($filters['is_aktif'], FILTER_VALIDATE_BOOLEAN));
        }

        return $query->latest('id')->paginate($perPage)->withQueryString();
    }

    /**
     * Validate consistency (same unit, active guru role, non-duplicate active assignment).
     *
     * @return array<string, string>
     */
    public function validateAssignment(array $data, ?int $ignoreId = null): array
    {
        $errors = [];

        $kelas = !empty($data['kelas_id']) ? Kelas::with('tahunAjaran')->find((int) $data['kelas_id']) : null;
        $mapel = !empty($data['mata_pelajaran_id']) ? MataPelajaran::find((int) $data['mata_pelajaran_id']) : null;
        $guru = !empty($data['guru_id']) ? Karyawan::find((int) $data['guru_id']) : null;

        if (!$kelas || !$mapel || !$guru) {
            return $errors;
        }

        if ((int) $mapel->unit_id !== (int) $kelas->unit_id) {
            $errors['mata_pelajaran_id'] = 'Mata pelajaran harus berasal dari unit yang sama dengan kelas.';
        } else {
            $activeKurikulum = $kelas->tahunAjaran?->resolveKurikulumForUnit((int) $kelas->unit_id);
            if ($activeKurikulum && !$mapel->kurikulum()->where('kurikulum.id', $activeKurikulum->id)->exists()) {
                $errors['mata_pelajaran_id'] = "Mata pelajaran ini tidak terdaftar pada {$activeKurikulum->nama_kurikulum} untuk unit kelas terkait.";
            }
        }

        if (!$guru->hasRole('guru')) {
            $errors['guru_id'] = 'Karyawan yang dipilih harus memiliki peran sebagai guru.';
        } elseif (!$guru->is_aktif) {
            $errors['guru_id'] = 'Guru yang dipilih sedang non-aktif.';
        } elseif ((int) $guru->unit_id !== (int) $kelas->unit_id) {
            $errors['guru_id'] = 'Guru pengampu harus berasal dari unit yang sama dengan kelas.';
        }

        if (empty($errors)) {
            $duplicate = GuruMapel::query()
                ->where('kelas_id', $kelas->id)
                ->where('mata_pelajaran_id', $mapel->id)
                ->where('guru_id', $guru->id)
                ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
                ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
                ->exists();

            if ($duplicate) {
                $errors['guru_id'] = 'Guru tersebut sudah di-plot pada mata pelajaran dan kelas ini.';
            }
        }

        return $errors;
    }

    public function create(array $data): GuruMapel
    {
        $errors = $this->validateAssignment($data);
        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        $kelas = Kelas::findOrFail($data['kelas_id']);

        $item = GuruMapel::withTrashed()->updateOrCreate(
            [
                'kelas_id' => $kelas->id,
                'mata_pelajaran_id' => (int) $data['mata_pelajaran_id'],
                'guru_id' => (int) $data['guru_id'],
                'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            ],
            [
                'is_aktif' => array_key_exists('is_aktif', $data) ? (bool) $data['is_aktif'] : true,
                'keterangan' => $data['keterangan'] ?? null,
                'deleted_at' => null,
            ]
        );

        $item->load(['kelas', 'mataPelajaran', 'guru']);
        ActivityLogger::log(
            'create',
            "Menambahkan plotting guru mapel: {$item->guru?->nama} - {$item->mataPelajaran?->nama_mapel} ({$item->kelas?->nama_kelas})",
            $item
        );

        return $item;
    }

    /**
     * Assign one or more teachers (team teaching) to a subject in a class.
     *
     * @return array<int, GuruMapel>
     */
    public function bulkAssign(int $kelasId, int $mapelId, array $guruIds, bool $isAktif = true, ?string $keterangan = null): array
    {
        $uniqueGuruIds = array_values(array_unique(array_map('intval', $guruIds)));

        foreach ($uniqueGuruIds as $guruId) {
            $errors = $this->validateAssignment([
                'kelas_id' => $kelasId,
                'mata_pelajaran_id' => $mapelId,
                'guru_id' => $guruId,
            ]);
            if (!empty($errors)) {
                throw ValidationException::withMessages($errors);
            }
        }

        $created = [];
        DB::transaction(function () use ($kelasId, $mapelId, $uniqueGuruIds, $isAktif, $keterangan, &$created) {
            foreach ($uniqueGuruIds as $guruId) {
                $created[] = $this->create([
                    'kelas_id' => $kelasId,
                    'mata_pelajaran_id' => $mapelId,
                    'guru_id' => $guruId,
                    'is_aktif' => $isAktif,
                    'keterangan' => $keterangan,
                ]);
            }
        });

        return $created;
    }

    public function update(GuruMapel $guruMapel, array $data): GuruMapel
    {
        $merged = [
            'kelas_id' => $data['kelas_id'] ?? $guruMapel->kelas_id,
            'mata_pelajaran_id' => $data['mata_pelajaran_id'] ?? $guruMapel->mata_pelajaran_id,
            'guru_id' => $data['guru_id'] ?? $guruMapel->guru_id,
        ];

        $errors = $this->validateAssignment($merged, $guruMapel->id);
        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        $kelas = Kelas::findOrFail($merged['kelas_id']);
        $linkedSchedules = $guruMapel->jadwalPelajaran()->get();

        $jadwalService = app(JadwalPelajaranService::class);
        foreach ($linkedSchedules as $schedule) {
            if (!$schedule->is_aktif) {
                continue;
            }
            $scheduleErrors = $jadwalService->validateSchedule([
                'kelas_id' => $kelas->id,
                'mata_pelajaran_id' => (int) $merged['mata_pelajaran_id'],
                'guru_id' => (int) $merged['guru_id'],
                'ruang_id' => $schedule->ruang_id,
                'hari' => $schedule->hari,
                'jam_mulai' => $schedule->jam_mulai,
                'jam_selesai' => $schedule->jam_selesai,
                'is_aktif' => array_key_exists('is_aktif', $data) ? (bool) $data['is_aktif'] : $schedule->is_aktif,
            ], $schedule->id);

            if (!empty($scheduleErrors)) {
                throw ValidationException::withMessages($scheduleErrors);
            }
        }

        DB::transaction(function () use ($guruMapel, $data, $merged, $kelas, $linkedSchedules) {
            $guruMapel->update([
                'kelas_id' => $kelas->id,
                'mata_pelajaran_id' => (int) $merged['mata_pelajaran_id'],
                'guru_id' => (int) $merged['guru_id'],
                'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
                'is_aktif' => array_key_exists('is_aktif', $data) ? (bool) $data['is_aktif'] : $guruMapel->is_aktif,
                'keterangan' => array_key_exists('keterangan', $data) ? $data['keterangan'] : $guruMapel->keterangan,
            ]);

            foreach ($linkedSchedules as $schedule) {
                $schedule->update([
                    'kelas_id' => $kelas->id,
                    'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
                    'mata_pelajaran_id' => (int) $merged['mata_pelajaran_id'],
                    'guru_id' => (int) $merged['guru_id'],
                ]);
            }
        });

        $guruMapel->load(['kelas', 'mataPelajaran', 'guru']);
        ActivityLogger::log(
            'update',
            "Memperbarui plotting guru mapel: {$guruMapel->guru?->nama} - {$guruMapel->mataPelajaran?->nama_mapel} ({$guruMapel->kelas?->nama_kelas})",
            $guruMapel
        );

        return $guruMapel;
    }

    public function delete(GuruMapel $guruMapel): bool
    {
        $guruMapel->load(['kelas', 'mataPelajaran', 'guru']);
        ActivityLogger::log(
            'delete',
            "Menghapus plotting guru mapel: {$guruMapel->guru?->nama} - {$guruMapel->mataPelajaran?->nama_mapel} ({$guruMapel->kelas?->nama_kelas})",
            $guruMapel
        );

        return (bool) $guruMapel->delete();
    }
}
