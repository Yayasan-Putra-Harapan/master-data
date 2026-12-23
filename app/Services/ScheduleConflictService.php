<?php

namespace App\Services;

use App\Models\Ekstrakurikuler;
use App\Models\JadwalPelajaran;
use App\Models\Karyawan;
use App\Models\Kelas;
use App\Models\Ruang;
use App\Models\TahunAjaran;

class ScheduleConflictService
{
    /**
     * Validate Ekstrakurikuler pembina & room conflicts against other Ekstrakurikuler and active JadwalPelajaran.
     *
     * @return array<string, string>
     */
    public function validateEkstrakurikulerConflicts(array $data, ?int $ignoreEkskulId = null): array
    {
        $errors = [];

        $isAktif = array_key_exists('is_aktif', $data) ? (bool) $data['is_aktif'] : true;
        $hari = isset($data['hari']) && $data['hari'] !== '' ? strtolower((string) $data['hari']) : null;
        $jamMulai = ! empty($data['jam_mulai']) ? JadwalPelajaran::normalizeTime((string) $data['jam_mulai']) : null;
        $jamSelesai = ! empty($data['jam_selesai']) ? JadwalPelajaran::normalizeTime((string) $data['jam_selesai']) : null;
        $pembinaId = ! empty($data['pembina_id']) ? (int) $data['pembina_id'] : null;
        $ruangId = ! empty($data['ruang_id']) ? (int) $data['ruang_id'] : null;

        if (! $isAktif || ! $hari || ! $jamMulai || ! $jamSelesai || ($pembinaId === null && $ruangId === null)) {
            return $errors;
        }

        $hariLabel = JadwalPelajaran::HARI_LABELS[$hari] ?? ucfirst($hari);

        $ekskulOverlap = fn () => Ekstrakurikuler::query()
            ->where('is_aktif', true)
            ->where('hari', $hari)
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
            ->when($ignoreEkskulId, fn ($q) => $q->whereKeyNot($ignoreEkskulId));

        if ($pembinaId) {
            $ekskulPembinaConflict = $ekskulOverlap()
                ->where('pembina_id', $pembinaId)
                ->first();

            if ($ekskulPembinaConflict) {
                $pembinaNama = Karyawan::where('id', $pembinaId)->value('nama') ?? 'Pembina';
                $slot = JadwalPelajaran::formatTimeShort($ekskulPembinaConflict->jam_mulai)
                    .'-'.JadwalPelajaran::formatTimeShort($ekskulPembinaConflict->jam_selesai);
                $errors['pembina_id'] = "Bentrok jadwal pembina: {$pembinaNama} sudah membina {$ekskulPembinaConflict->nama_ekskul} pada hari {$hariLabel} jam {$slot}.";
            }
        }

        if ($ruangId) {
            $ekskulRuangConflict = $ekskulOverlap()
                ->where('ruang_id', $ruangId)
                ->first();

            if ($ekskulRuangConflict) {
                $ruangNama = Ruang::where('id', $ruangId)->value('nama_ruang') ?? 'Ruangan';
                $slot = JadwalPelajaran::formatTimeShort($ekskulRuangConflict->jam_mulai)
                    .'-'.JadwalPelajaran::formatTimeShort($ekskulRuangConflict->jam_selesai);
                $errors['ruang_id'] = "Bentrok ruang ekstrakurikuler: {$ruangNama} sedang dipakai oleh {$ekskulRuangConflict->nama_ekskul} pada hari {$hariLabel} jam {$slot}.";
            }
        }

        // Validasi silang terhadap Jadwal Pelajaran pada Tahun Ajaran aktif (jika ada).
        $activeTaId = TahunAjaran::where('is_aktif', true)->value('id');
        if (! $activeTaId) {
            return $errors;
        }

        $jadwalOverlap = fn () => JadwalPelajaran::query()
            ->where('tahun_ajaran_id', $activeTaId)
            ->where('hari', $hari)
            ->where('is_aktif', true)
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai);

        if ($pembinaId && ! isset($errors['pembina_id'])) {
            $jadwalGuruConflict = $jadwalOverlap()
                ->with(['kelas:id,nama_kelas', 'mataPelajaran:id,nama_mapel'])
                ->where('guru_id', $pembinaId)
                ->first();

            if ($jadwalGuruConflict) {
                $pembinaNama = Karyawan::where('id', $pembinaId)->value('nama') ?? 'Pembina';
                $slot = JadwalPelajaran::formatTimeShort($jadwalGuruConflict->jam_mulai)
                    .'-'.JadwalPelajaran::formatTimeShort($jadwalGuruConflict->jam_selesai);
                $errors['pembina_id'] = "Bentrok jadwal pembina: {$pembinaNama} sedang mengajar {$jadwalGuruConflict->mataPelajaran?->nama_mapel} ({$jadwalGuruConflict->kelas?->nama_kelas}) pada jam {$slot}.";
            }
        }

        if ($ruangId && ! isset($errors['ruang_id'])) {
            $jadwalRuangConflict = $jadwalOverlap()
                ->with(['kelas:id,nama_kelas', 'mataPelajaran:id,nama_mapel'])
                ->where('ruang_id', $ruangId)
                ->first();

            if ($jadwalRuangConflict) {
                $ruangNama = Ruang::where('id', $ruangId)->value('nama_ruang') ?? 'Ruangan';
                $slot = JadwalPelajaran::formatTimeShort($jadwalRuangConflict->jam_mulai)
                    .'-'.JadwalPelajaran::formatTimeShort($jadwalRuangConflict->jam_selesai);
                $errors['ruang_id'] = "Bentrok ruangan dengan jadwal pelajaran: {$ruangNama} dipakai kelas {$jadwalRuangConflict->kelas?->nama_kelas} pada jam {$slot}.";
            }
        }

        return $errors;
    }

    /**
     * Validate a JadwalPelajaran slot against active Ekstrakurikuler pembina & room schedules (on active TA).
     *
     * @return array<string, string>
     */
    public function validateJadwalAgainstEkstrakurikuler(
        Kelas $kelas,
        int $guruId,
        ?int $ruangId,
        string $hari,
        string $jamMulai,
        string $jamSelesai
    ): array {
        $errors = [];
        $ta = $kelas->tahunAjaran;

        if (! $ta || ! $ta->is_aktif) {
            return $errors;
        }

        $activeKurikulumId = $ta->resolveKurikulumIdForUnit((int) $kelas->unit_id);

        $ekskulBase = fn () => Ekstrakurikuler::query()
            ->where('is_aktif', true)
            ->where('hari', $hari)
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
            ->when($activeKurikulumId, function ($q) use ($activeKurikulumId) {
                $q->where(function ($sub) use ($activeKurikulumId) {
                    $sub->whereHas('kurikulum', fn ($kq) => $kq->where('kurikulum.id', $activeKurikulumId))
                        ->orWhereDoesntHave('kurikulum');
                });
            });

        $pembinaConflict = $ekskulBase()
            ->where('pembina_id', $guruId)
            ->first();

        if ($pembinaConflict) {
            $guruNama = Karyawan::where('id', $guruId)->value('nama') ?? 'Guru';
            $slot = JadwalPelajaran::formatTimeShort($pembinaConflict->jam_mulai)
                .'-'.JadwalPelajaran::formatTimeShort($pembinaConflict->jam_selesai);
            $errors['guru_id'] = "Bentrok jadwal ekstrakurikuler: {$guruNama} membina {$pembinaConflict->nama_ekskul} pada jam {$slot}.";
        }

        if ($ruangId) {
            $ruangConflict = $ekskulBase()
                ->where('ruang_id', $ruangId)
                ->first();

            if ($ruangConflict) {
                $ruangNama = Ruang::where('id', $ruangId)->value('nama_ruang') ?? 'Ruangan';
                $slot = JadwalPelajaran::formatTimeShort($ruangConflict->jam_mulai)
                    .'-'.JadwalPelajaran::formatTimeShort($ruangConflict->jam_selesai);
                $errors['ruang_id'] = "Bentrok ruangan dengan ekstrakurikuler: {$ruangNama} dipakai {$ruangConflict->nama_ekskul} pada jam {$slot}.";
            }
        }

        return $errors;
    }
}
