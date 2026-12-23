<?php

namespace App\Services;

use App\Models\GuruMapel;
use App\Models\JadwalPelajaran;
use App\Models\Karyawan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Ruang;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JadwalPelajaranService
{
    public function getPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->baseFilteredQuery($filters);

        return $this->applyOrdering($query)
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getFilteredList(array $filters = []): Collection
    {
        return $this->applyOrdering($this->baseFilteredQuery($filters))->get();
    }

    protected function baseFilteredQuery(array $filters = [])
    {
        $query = JadwalPelajaran::query()->with([
            'kelas.unit:id,kode_unit,nama_unit',
            'kelas.tahunAjaran:id,kode,nama,semester,is_aktif',
            'mataPelajaran:id,kode_mapel,nama_mapel,unit_id,kelompok,beban_jam',
            'guru:id,nip,nama,unit_id,is_aktif',
            'ruang.bangunan:id,kode_bangunan,nama_bangunan,unit_id',
            'tahunAjaran:id,kode,nama,semester,is_aktif',
        ]);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->whereHas('kelas', fn ($kq) => $kq->where('nama_kelas', 'like', "%{$search}%")->orWhere('kode_kelas', 'like', "%{$search}%"))
                    ->orWhereHas('mataPelajaran', fn ($mq) => $mq->where('nama_mapel', 'like', "%{$search}%")->orWhere('kode_mapel', 'like', "%{$search}%"))
                    ->orWhereHas('guru', fn ($gq) => $gq->where('nama', 'like', "%{$search}%")->orWhere('nip', 'like', "%{$search}%"))
                    ->orWhereHas('ruang', fn ($rq) => $rq->where('nama_ruang', 'like', "%{$search}%")->orWhere('kode_ruang', 'like', "%{$search}%"));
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

        if (!empty($filters['guru_id'])) {
            $query->where('guru_id', (int) $filters['guru_id']);
        }

        if (!empty($filters['mata_pelajaran_id'])) {
            $query->where('mata_pelajaran_id', (int) $filters['mata_pelajaran_id']);
        }

        if (!empty($filters['ruang_id'])) {
            $query->where('ruang_id', (int) $filters['ruang_id']);
        }

        if (!empty($filters['hari'])) {
            $query->where('hari', strtolower((string) $filters['hari']));
        }

        if (isset($filters['is_aktif']) && $filters['is_aktif'] !== '') {
            $query->where('is_aktif', filter_var($filters['is_aktif'], FILTER_VALIDATE_BOOLEAN));
        }

        return $query;
    }

    protected function applyOrdering($query)
    {
        return $query->orderByRaw("CASE hari
            WHEN 'senin' THEN 1
            WHEN 'selasa' THEN 2
            WHEN 'rabu' THEN 3
            WHEN 'kamis' THEN 4
            WHEN 'jumat' THEN 5
            WHEN 'sabtu' THEN 6
            WHEN 'minggu' THEN 7
            ELSE 8 END")
            ->orderBy('jam_mulai')
            ->orderBy('id');
    }

    /**
     * Validate time order, same-unit consistency, and class/teacher/room schedule conflicts.
     *
     * @return array<string, string>
     */
    public function validateSchedule(array $data, ?int $ignoreId = null): array
    {
        $errors = [];

        $jamMulai = isset($data['jam_mulai']) ? JadwalPelajaran::normalizeTime((string) $data['jam_mulai']) : null;
        $jamSelesai = isset($data['jam_selesai']) ? JadwalPelajaran::normalizeTime((string) $data['jam_selesai']) : null;
        $hari = isset($data['hari']) ? strtolower((string) $data['hari']) : null;

        if ($jamMulai && $jamSelesai && $jamSelesai <= $jamMulai) {
            $errors['jam_selesai'] = 'Jam selesai harus lebih besar dari jam mulai.';
        }

        $kelas = !empty($data['kelas_id']) ? Kelas::with('tahunAjaran')->find((int) $data['kelas_id']) : null;
        $mapel = !empty($data['mata_pelajaran_id']) ? MataPelajaran::find((int) $data['mata_pelajaran_id']) : null;
        $guru = !empty($data['guru_id']) ? Karyawan::find((int) $data['guru_id']) : null;
        $ruang = !empty($data['ruang_id']) ? Ruang::with('bangunan')->find((int) $data['ruang_id']) : null;
        $guruMapel = !empty($data['guru_mapel_id']) ? GuruMapel::find((int) $data['guru_mapel_id']) : null;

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
            $errors['guru_id'] = 'Guru pengajar harus berasal dari unit yang sama dengan kelas.';
        }

        if ($ruang && $ruang->bangunan && (int) $ruang->bangunan->unit_id !== (int) $kelas->unit_id) {
            $errors['ruang_id'] = 'Ruangan harus berada pada unit yang sama dengan kelas.';
        }

        if ($guruMapel && (
            (int) $guruMapel->kelas_id !== (int) $kelas->id ||
            (int) $guruMapel->mata_pelajaran_id !== (int) $mapel->id ||
            (int) $guruMapel->guru_id !== (int) $guru->id
        )) {
            $errors['guru_mapel_id'] = 'Plotting guru mapel tidak sesuai dengan kelas, mapel, dan guru yang dipilih.';
        }

        $isAktif = array_key_exists('is_aktif', $data) ? (bool) $data['is_aktif'] : true;

        if (!empty($errors) || !$isAktif || !$hari || !$jamMulai || !$jamSelesai) {
            return $errors;
        }

        $overlapBase = fn () => JadwalPelajaran::query()
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->where('hari', $hari)
            ->where('is_aktif', true)
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId));

        // 1. Bentrok kelas
        $classConflict = $overlapBase()
            ->with('mataPelajaran:id,nama_mapel')
            ->where('kelas_id', $kelas->id)
            ->first();

        if ($classConflict) {
            $slot = JadwalPelajaran::formatTimeShort($classConflict->jam_mulai) . '-' . JadwalPelajaran::formatTimeShort($classConflict->jam_selesai);
            $errors['jam_mulai'] = "Bentrok jadwal kelas: {$kelas->nama_kelas} sudah memiliki mapel {$classConflict->mataPelajaran?->nama_mapel} pada jam {$slot}.";
        }

        // 2. Bentrok guru (lintas kelas)
        $teacherConflict = $overlapBase()
            ->with(['kelas:id,nama_kelas', 'mataPelajaran:id,nama_mapel'])
            ->where('guru_id', $guru->id)
            ->first();

        if ($teacherConflict) {
            $slot = JadwalPelajaran::formatTimeShort($teacherConflict->jam_mulai) . '-' . JadwalPelajaran::formatTimeShort($teacherConflict->jam_selesai);
            $errors['guru_id'] = "Bentrok jadwal guru: {$guru->nama} sudah terjadwal di {$teacherConflict->kelas?->nama_kelas} ({$teacherConflict->mataPelajaran?->nama_mapel}) pada jam {$slot}.";
        }

        // 3. Bentrok ruang (bila ruang dipilih)
        if ($ruang) {
            $roomConflict = $overlapBase()
                ->with(['kelas:id,nama_kelas', 'mataPelajaran:id,nama_mapel'])
                ->where('ruang_id', $ruang->id)
                ->first();

            if ($roomConflict) {
                $slot = JadwalPelajaran::formatTimeShort($roomConflict->jam_mulai) . '-' . JadwalPelajaran::formatTimeShort($roomConflict->jam_selesai);
                $errors['ruang_id'] = "Bentrok jadwal ruang: {$ruang->nama_ruang} sedang dipakai oleh {$roomConflict->kelas?->nama_kelas} ({$roomConflict->mataPelajaran?->nama_mapel}) pada jam {$slot}.";
            }
        }

        // 4. Bentrok silang dengan jadwal Ekstrakurikuler aktif (pembina & ruang)
        $ekskulConflicts = app(ScheduleConflictService::class)->validateJadwalAgainstEkstrakurikuler(
            $kelas,
            $guru->id,
            $ruang?->id,
            $hari,
            $jamMulai,
            $jamSelesai
        );
        foreach ($ekskulConflicts as $field => $msg) {
            if (! isset($errors[$field])) {
                $errors[$field] = $msg;
            }
        }

        return $errors;
    }

    public function create(array $data): JadwalPelajaran
    {
        $errors = $this->validateSchedule($data);
        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        $kelas = Kelas::findOrFail($data['kelas_id']);
        $jamMulai = JadwalPelajaran::normalizeTime((string) $data['jam_mulai']);
        $jamSelesai = JadwalPelajaran::normalizeTime((string) $data['jam_selesai']);

        $item = DB::transaction(function () use ($data, $kelas, $jamMulai, $jamSelesai) {
            $guruMapelId = $this->resolveOrCreateGuruMapelId(
                $kelas,
                (int) $data['mata_pelajaran_id'],
                (int) $data['guru_id'],
                !empty($data['guru_mapel_id']) ? (int) $data['guru_mapel_id'] : null
            );

            return JadwalPelajaran::create([
                'kelas_id' => $kelas->id,
                'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
                'mata_pelajaran_id' => (int) $data['mata_pelajaran_id'],
                'guru_id' => (int) $data['guru_id'],
                'guru_mapel_id' => $guruMapelId,
                'ruang_id' => !empty($data['ruang_id']) ? (int) $data['ruang_id'] : null,
                'hari' => strtolower((string) $data['hari']),
                'jam_ke' => isset($data['jam_ke']) && $data['jam_ke'] !== '' ? (int) $data['jam_ke'] : null,
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'is_aktif' => array_key_exists('is_aktif', $data) ? (bool) $data['is_aktif'] : true,
                'keterangan' => $data['keterangan'] ?? null,
            ]);
        });

        $item->load(['kelas', 'mataPelajaran', 'guru', 'ruang']);
        ActivityLogger::log(
            'create',
            "Menambahkan jadwal {$item->hari} " . JadwalPelajaran::formatTimeShort($item->jam_mulai) . '-' . JadwalPelajaran::formatTimeShort($item->jam_selesai) . ": {$item->mataPelajaran?->nama_mapel} ({$item->kelas?->nama_kelas})",
            $item
        );

        return $item;
    }

    public function update(JadwalPelajaran $jadwal, array $data): JadwalPelajaran
    {
        $merged = [
            'kelas_id' => $data['kelas_id'] ?? $jadwal->kelas_id,
            'mata_pelajaran_id' => $data['mata_pelajaran_id'] ?? $jadwal->mata_pelajaran_id,
            'guru_id' => $data['guru_id'] ?? $jadwal->guru_id,
            'guru_mapel_id' => array_key_exists('guru_mapel_id', $data) ? $data['guru_mapel_id'] : null,
            'ruang_id' => array_key_exists('ruang_id', $data) ? $data['ruang_id'] : $jadwal->ruang_id,
            'hari' => $data['hari'] ?? $jadwal->hari,
            'jam_mulai' => $data['jam_mulai'] ?? $jadwal->jam_mulai,
            'jam_selesai' => $data['jam_selesai'] ?? $jadwal->jam_selesai,
            'is_aktif' => array_key_exists('is_aktif', $data) ? (bool) $data['is_aktif'] : $jadwal->is_aktif,
        ];

        $errors = $this->validateSchedule($merged, $jadwal->id);
        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        $kelas = Kelas::findOrFail($merged['kelas_id']);
        $jamMulai = JadwalPelajaran::normalizeTime((string) $merged['jam_mulai']);
        $jamSelesai = JadwalPelajaran::normalizeTime((string) $merged['jam_selesai']);

        DB::transaction(function () use ($jadwal, $data, $merged, $kelas, $jamMulai, $jamSelesai) {
            $guruMapelId = $this->resolveOrCreateGuruMapelId(
                $kelas,
                (int) $merged['mata_pelajaran_id'],
                (int) $merged['guru_id'],
                !empty($merged['guru_mapel_id']) ? (int) $merged['guru_mapel_id'] : null
            );

            $jadwal->update([
                'kelas_id' => $kelas->id,
                'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
                'mata_pelajaran_id' => (int) $merged['mata_pelajaran_id'],
                'guru_id' => (int) $merged['guru_id'],
                'guru_mapel_id' => $guruMapelId,
                'ruang_id' => !empty($merged['ruang_id']) ? (int) $merged['ruang_id'] : null,
                'hari' => strtolower((string) $merged['hari']),
                'jam_ke' => array_key_exists('jam_ke', $data)
                    ? ($data['jam_ke'] !== null && $data['jam_ke'] !== '' ? (int) $data['jam_ke'] : null)
                    : $jadwal->jam_ke,
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'is_aktif' => (bool) $merged['is_aktif'],
                'keterangan' => array_key_exists('keterangan', $data) ? $data['keterangan'] : $jadwal->keterangan,
            ]);
        });

        $jadwal->load(['kelas', 'mataPelajaran', 'guru', 'ruang']);
        ActivityLogger::log(
            'update',
            "Memperbarui jadwal {$jadwal->hari} " . JadwalPelajaran::formatTimeShort($jadwal->jam_mulai) . '-' . JadwalPelajaran::formatTimeShort($jadwal->jam_selesai) . ": {$jadwal->mataPelajaran?->nama_mapel} ({$jadwal->kelas?->nama_kelas})",
            $jadwal
        );

        return $jadwal;
    }

    public function delete(JadwalPelajaran $jadwal): bool
    {
        $jadwal->load(['kelas', 'mataPelajaran']);
        ActivityLogger::log(
            'delete',
            "Menghapus jadwal {$jadwal->hari} " . JadwalPelajaran::formatTimeShort($jadwal->jam_mulai) . '-' . JadwalPelajaran::formatTimeShort($jadwal->jam_selesai) . ": {$jadwal->mataPelajaran?->nama_mapel} ({$jadwal->kelas?->nama_kelas})",
            $jadwal
        );

        return (bool) $jadwal->delete();
    }

    protected function resolveOrCreateGuruMapelId(Kelas $kelas, int $mapelId, int $guruId, ?int $explicitId = null): int
    {
        if ($explicitId) {
            return $explicitId;
        }

        $existing = GuruMapel::withTrashed()
            ->where('kelas_id', $kelas->id)
            ->where('mata_pelajaran_id', $mapelId)
            ->where('guru_id', $guruId)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->first();

        if ($existing) {
            if ($existing->trashed() || !$existing->is_aktif) {
                $existing->update([
                    'deleted_at' => null,
                    'is_aktif' => true,
                ]);
            }

            return $existing->id;
        }

        $created = GuruMapel::create([
            'kelas_id' => $kelas->id,
            'mata_pelajaran_id' => $mapelId,
            'guru_id' => $guruId,
            'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            'is_aktif' => true,
        ]);

        return $created->id;
    }
}
