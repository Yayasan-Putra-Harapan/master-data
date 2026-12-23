<?php

namespace App\Services;

use App\Models\Alumni;
use App\Models\AnggotaKelas;
use App\Models\Bangunan;
use App\Models\Ekstrakurikuler;
use App\Models\GuruMapel;
use App\Models\JadwalPelajaran;
use App\Models\Karyawan;
use App\Models\Kelas;
use App\Models\Kurikulum;
use App\Models\MataPelajaran;
use App\Models\OrangTua;
use App\Models\Ruang;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Unit;
use App\Models\Vendor;
use App\Rules\PoligonGeoJson;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DataQualityEvaluatorService
{
    /**
     * Evaluasi 5 Dimensi Kualitas Data (ISO/IEC 25012) pada seluruh 16 entitas master domain.
     */
    public function evaluateAll(): array
    {
        return $this->buildEvaluation();
    }

    public function evaluateCompleteness(): array
    {
        return $this->buildEvaluation()['completeness'];
    }

    public function evaluateUniqueness(): array
    {
        return $this->buildEvaluation()['uniqueness'];
    }

    public function evaluateConsistency(): array
    {
        return $this->buildEvaluation()['consistency'];
    }

    public function evaluateValidity(): array
    {
        return $this->buildEvaluation()['validity'];
    }

    public function evaluateAccuracy(): array
    {
        return $this->buildEvaluation()['accuracy'];
    }

    /**
     * Hitung seluruh dimensi dalam satu lintasan kueri agar efisien dan konsisten.
     */
    private function buildEvaluation(): array
    {
        $units = Unit::all();
        $unitsById = $units->keyBy('id');

        $orangTuaList = OrangTua::with('user:id,orang_tua_id,role,email')->get();
        $orangTuaById = $orangTuaList->keyBy('id');

        $karyawanList = Karyawan::with('roles:id,karyawan_id,role')->get();
        $karyawanById = $karyawanList->keyBy('id');

        $siswaList = Siswa::all();
        $siswaById = $siswaList->keyBy('id');

        $tahunAjaranList = TahunAjaran::with('unitKurikulum:id,tahun_ajaran_id,unit_id,kurikulum_id')->get();
        $taById = $tahunAjaranList->keyBy('id');

        $kurikulumList = Kurikulum::with([
            'mataPelajaran:id,unit_id',
            'ekstrakurikuler:id,unit_id',
        ])->get();
        $kurikulumById = $kurikulumList->keyBy('id');

        $kelasList = Kelas::all();
        $kelasById = $kelasList->keyBy('id');

        $bangunanList = Bangunan::all();
        $bangunanById = $bangunanList->keyBy('id');

        $ruangList = Ruang::all();
        $ruangById = $ruangList->keyBy('id');

        $mapelList = MataPelajaran::all();
        $mapelById = $mapelList->keyBy('id');

        $guruMapelList = GuruMapel::all();
        $guruMapelById = $guruMapelList->keyBy('id');

        $anggotaKelasList = AnggotaKelas::all();
        $activeAnggotaCountByKelas = $anggotaKelasList
            ->where('status', 'aktif')
            ->groupBy('kelas_id')
            ->map->count();

        $entityAudits = [
            $this->auditUnits($units),
            $this->auditOrangTua($orangTuaList),
            $this->auditKaryawan($karyawanList, $unitsById),
            $this->auditSiswa($siswaList, $unitsById, $orangTuaById),
            $this->auditAlumni(Alumni::all(), $siswaById, $unitsById),
            $this->auditTahunAjaran($tahunAjaranList, $kurikulumById, $unitsById),
            $this->auditKurikulum($kurikulumList, $unitsById),
            $this->auditKelas($kelasList, $unitsById, $taById, $karyawanById, $activeAnggotaCountByKelas),
            $this->auditAnggotaKelas($anggotaKelasList, $siswaById, $kelasById, $taById, $activeAnggotaCountByKelas),
            $this->auditBangunan($bangunanList, $unitsById),
            $this->auditRuang($ruangList, $bangunanById),
            $this->auditMataPelajaran($mapelList, $unitsById),
            $this->auditGuruMapel($guruMapelList, $kelasById, $mapelById, $karyawanById, $taById),
            $this->auditJadwalPelajaran(JadwalPelajaran::all(), $kelasById, $taById, $mapelById, $karyawanById, $ruangById, $bangunanById, $guruMapelById),
            $this->auditEkstrakurikuler(Ekstrakurikuler::with('kurikulum:id')->get(), $unitsById, $kurikulumById, $karyawanById, $ruangById, $bangunanById),
            $this->auditVendor(Vendor::all()),
        ];

        $byEntityKey = collect($entityAudits)->keyBy('key');

        $compTotal = collect($entityAudits)->sum('completeness_total');
        $compPassed = collect($entityAudits)->sum('completeness_passed');
        $compScore = $this->percentage($compPassed, $compTotal);

        $uniqTotal = collect($entityAudits)->sum('uniqueness_total');
        $uniqPassed = collect($entityAudits)->sum('uniqueness_passed');
        $uniqDuplicates = max(0, $uniqTotal - $uniqPassed);
        $uniqScore = $this->percentage($uniqPassed, $uniqTotal);

        $consTotal = collect($entityAudits)->sum('consistency_total');
        $consPassed = collect($entityAudits)->sum('consistency_passed');
        $consOrphaned = max(0, $consTotal - $consPassed);
        $consScore = $this->percentage($consPassed, $consTotal);

        $valTotal = collect($entityAudits)->sum('validity_total');
        $valPassed = collect($entityAudits)->sum('validity_passed');
        $valScore = $this->percentage($valPassed, $valTotal);

        $accTotal = collect($entityAudits)->sum('accuracy_total');
        $accPassed = collect($entityAudits)->sum('accuracy_passed');
        $accScore = $this->percentage($accPassed, $accTotal);

        $summary = round(($compScore + $uniqScore + $consScore + $valScore + $accScore) / 5, 2);

        $siswaAudit = $byEntityKey->get('siswa');
        $karyawanAudit = $byEntityKey->get('karyawan');

        $entitySummaries = array_map(function (array $audit): array {
            $cScore = $this->percentage($audit['completeness_passed'], $audit['completeness_total']);
            $uScore = $this->percentage($audit['uniqueness_passed'], $audit['uniqueness_total']);
            $kScore = $this->percentage($audit['consistency_passed'], $audit['consistency_total']);
            $vScore = $this->percentage($audit['validity_passed'], $audit['validity_total']);
            $aScore = $this->percentage($audit['accuracy_passed'], $audit['accuracy_total']);
            $issues = ($audit['completeness_total'] - $audit['completeness_passed'])
                + ($audit['uniqueness_total'] - $audit['uniqueness_passed'])
                + ($audit['consistency_total'] - $audit['consistency_passed'])
                + ($audit['validity_total'] - $audit['validity_passed'])
                + ($audit['accuracy_total'] - $audit['accuracy_passed']);

            return [
                'key' => $audit['key'],
                'label' => $audit['label'],
                'total_records' => $audit['total_records'],
                'completeness' => $cScore,
                'uniqueness' => $uScore,
                'consistency' => $kScore,
                'validity' => $vScore,
                'accuracy' => $aScore,
                'overall_score' => round(($cScore + $uScore + $kScore + $vScore + $aScore) / 5, 2),
                'issues_count' => $issues,
            ];
        }, $entityAudits);

        return [
            'completeness' => [
                'score' => $compScore,
                'total_records' => $compTotal,
                'complete_records' => $compPassed,
                'siswa_percentage' => $this->percentage($siswaAudit['completeness_passed'], $siswaAudit['completeness_total']),
                'karyawan_percentage' => $this->percentage($karyawanAudit['completeness_passed'], $karyawanAudit['completeness_total']),
                'by_entity' => $this->formatDimensionByEntity($entityAudits, 'completeness'),
            ],
            'uniqueness' => [
                'score' => $uniqScore,
                'total_records' => $uniqTotal,
                'duplicates_found' => $uniqDuplicates,
                'duplicate_nisn' => (int) ($siswaAudit['meta']['duplicate_nisn'] ?? 0),
                'duplicate_nik' => (int) ($karyawanAudit['meta']['duplicate_nik'] ?? 0),
                'by_entity' => $this->formatDimensionByEntity($entityAudits, 'uniqueness'),
            ],
            'consistency' => [
                'score' => $consScore,
                'total_records' => $consTotal,
                'orphaned_records' => $consOrphaned,
                'orphaned_unit_siswa' => (int) ($siswaAudit['meta']['orphaned_unit_siswa'] ?? 0),
                'orphaned_ortu_siswa' => (int) ($siswaAudit['meta']['orphaned_ortu_siswa'] ?? 0),
                'orphaned_unit_karyawan' => (int) ($karyawanAudit['meta']['orphaned_unit_karyawan'] ?? 0),
                'by_entity' => $this->formatDimensionByEntity($entityAudits, 'consistency'),
            ],
            'validity' => [
                'score' => $valScore,
                'total_records' => $valTotal,
                'valid_records' => $valPassed,
                'invalid_records' => max(0, $valTotal - $valPassed),
                'by_entity' => $this->formatDimensionByEntity($entityAudits, 'validity'),
            ],
            'accuracy' => [
                'score' => $accScore,
                'total_records' => $accTotal,
                'accurate_records' => $accPassed,
                'inaccurate_records' => max(0, $accTotal - $accPassed),
                'by_entity' => $this->formatDimensionByEntity($entityAudits, 'accuracy'),
            ],
            'summary' => $summary,
            'total_entities' => count($entitySummaries),
            'total_records' => $compTotal,
            'entities' => $entitySummaries,
        ];
    }

    private function auditUnits(Collection $rows): array
    {
        $total = $rows->count();
        $dupSet = $this->duplicateValueSet($rows->map(fn ($r) => strtoupper(trim((string) $r->kode_unit))));

        $comp = 0;
        $uniq = 0;
        $cons = 0;
        $val = 0;
        $acc = 0;
        foreach ($rows as $r) {
            if (! blank($r->kode_unit) && ! blank($r->nama_unit) && ! blank($r->jenjang)) {
                $comp++;
            }
            $kode = strtoupper(trim((string) $r->kode_unit));
            if ($kode !== '' && ! isset($dupSet[$kode])) {
                $uniq++;
            }
            if (in_array($r->jenjang, Unit::JENJANG_OPTIONS, true)) {
                $cons++;
                $acc++;
            }
            $isUpperCode = ! blank($r->kode_unit) && ! preg_match('/[a-z]/', (string) $r->kode_unit) && strlen((string) $r->kode_unit) <= 20;
            $isEmailOk = blank($r->email) || filter_var($r->email, FILTER_VALIDATE_EMAIL) !== false;
            if ($isUpperCode && $isEmailOk) {
                $val++;
            }
        }

        return $this->packAudit('units', 'Unit Pendidikan', $total, $comp, $uniq, $cons, $val, $acc);
    }

    private function auditOrangTua(Collection $rows): array
    {
        $total = $rows->count();
        $emailDupSet = $this->duplicateValueSet($rows->map(fn ($r) => strtolower(trim((string) ($r->email ?? '')))));

        $comp = 0;
        $uniq = 0;
        $cons = 0;
        $val = 0;
        $acc = 0;
        foreach ($rows as $r) {
            $hasParentName = ! blank($r->nama_ayah) || ! blank($r->nama_ibu) || ! blank($r->nama_wali);
            if (! blank($r->telepon) && ! blank($r->alamat) && $hasParentName) {
                $comp++;
            }

            $email = strtolower(trim((string) ($r->email ?? '')));
            if ($email === '' || ! isset($emailDupSet[$email])) {
                $uniq++;
            }

            $ayahConsistent = blank($r->nik_ayah) || ! blank($r->nama_ayah);
            $ibuConsistent = blank($r->nik_ibu) || ! blank($r->nama_ibu);
            $waliConsistent = blank($r->nik_wali) || ! blank($r->nama_wali);
            $userConsistent = ! $r->user || $r->user->role === 'orang_tua';
            if ($ayahConsistent && $ibuConsistent && $waliConsistent && $userConsistent) {
                $cons++;
            }

            $noKkOk = blank($r->no_kk) || preg_match('/^[0-9]{16}$/', (string) $r->no_kk) === 1;
            $nikAyahOk = blank($r->nik_ayah) || preg_match('/^[0-9]{16}$/', (string) $r->nik_ayah) === 1;
            $nikIbuOk = blank($r->nik_ibu) || preg_match('/^[0-9]{16}$/', (string) $r->nik_ibu) === 1;
            $nikWaliOk = blank($r->nik_wali) || preg_match('/^[0-9]{16}$/', (string) $r->nik_wali) === 1;
            $phoneOk = $this->isValidIndonesianPhone((string) $r->telepon);
            $emailOk = blank($r->email) || filter_var($r->email, FILTER_VALIDATE_EMAIL) !== false;
            if ($noKkOk && $nikAyahOk && $nikIbuOk && $nikWaliOk && $phoneOk && $emailOk) {
                $val++;
            }

            $incAyahOk = blank($r->penghasilan_ayah) || in_array($r->penghasilan_ayah, OrangTua::PENGHASILAN_OPTIONS, true);
            $incIbuOk = blank($r->penghasilan_ibu) || in_array($r->penghasilan_ibu, OrangTua::PENGHASILAN_OPTIONS, true);
            if ($incAyahOk && $incIbuOk) {
                $acc++;
            }
        }

        return $this->packAudit('orang_tua', 'Orang Tua / Wali', $total, $comp, $uniq, $cons, $val, $acc);
    }

    private function auditKaryawan(Collection $rows, Collection $unitsById): array
    {
        $total = $rows->count();
        $nikCounts = $rows->map(fn ($r) => trim((string) $r->nik))->filter()->countBy();

        $comp = 0;
        $uniq = 0;
        $cons = 0;
        $val = 0;
        $acc = 0;
        $orphanedUnit = 0;

        foreach ($rows as $r) {
            if (
                ! blank($r->nik)
                && ! blank($r->nama)
                && ! blank($r->jenis_kelamin)
                && ! blank($r->tanggal_lahir)
                && ! blank($r->unit_id)
                && ! blank($r->role)
                && ! blank($r->telepon)
                && ! blank($r->email)
            ) {
                $comp++;
            }

            $nik = trim((string) $r->nik);
            if ($nik !== '' && ($nikCounts->get($nik, 0) === 1)) {
                $uniq++;
            }

            $hasUnit = $unitsById->has($r->unit_id);
            if (! $hasUnit) {
                $orphanedUnit++;
            }

            $rolesConsistent = true;
            if ($r->relationLoaded('roles') && $r->roles->isNotEmpty()) {
                $pivotRoles = $r->roles->pluck('role')->all();
                $allValid = collect($pivotRoles)->every(fn ($role) => in_array($role, Karyawan::ALL_ROLES, true));
                $resolvedPrimary = Karyawan::resolvePrimaryRole($pivotRoles, $r->role);
                $rolesConsistent = $allValid && $resolvedPrimary === $r->role;
            }

            if ($hasUnit && $rolesConsistent) {
                $cons++;
            }

            $nikValid = preg_match('/^[0-9]{16}$/', $nik) === 1;
            $nuptkValid = blank($r->nuptk) || preg_match('/^[0-9]{16}$/', (string) $r->nuptk) === 1;
            $emailValid = filter_var($r->email, FILTER_VALIDATE_EMAIL) !== false;
            $genderValid = in_array($r->jenis_kelamin, ['L', 'P'], true);
            $roleValid = in_array($r->role, Karyawan::ALL_ROLES, true);
            $phoneValid = $this->isValidIndonesianPhone((string) $r->telepon);
            if ($nikValid && $nuptkValid && $emailValid && $genderValid && $roleValid && $phoneValid) {
                $val++;
            }

            $dob = $this->safeCarbon($r->tanggal_lahir);
            $joinDate = blank($r->tanggal_masuk) ? null : $this->safeCarbon($r->tanggal_masuk);
            $ageOk = $dob !== null && $dob->age >= 17 && $dob->age <= 85;
            $joinOk = blank($r->tanggal_masuk) || ($joinDate !== null && $joinDate->lte(now()->endOfDay()));
            if ($ageOk && $joinOk) {
                $acc++;
            }
        }

        $uniqueNikCount = $rows->pluck('nik')->filter()->unique()->count();
        $duplicateNik = max(0, $total - $uniqueNikCount);

        return $this->packAudit('karyawan', 'Guru & Karyawan', $total, $comp, $uniq, $cons, $val, $acc, meta: [
            'duplicate_nik' => $duplicateNik,
            'orphaned_unit_karyawan' => $orphanedUnit,
        ]);
    }

    private function auditSiswa(Collection $rows, Collection $unitsById, Collection $orangTuaById): array
    {
        $total = $rows->count();
        $nisnCounts = $rows->map(fn ($r) => trim((string) $r->nisn))->filter()->countBy();

        $comp = 0;
        $uniq = 0;
        $cons = 0;
        $val = 0;
        $acc = 0;
        $accTotal = 0;
        $orphanedUnit = 0;
        $orphanedOrtu = 0;

        foreach ($rows as $r) {
            if (
                ! blank($r->nisn)
                && ! blank($r->nama_lengkap)
                && ! blank($r->jenis_kelamin)
                && ! blank($r->tempat_lahir)
                && ! blank($r->tanggal_lahir)
                && ! blank($r->unit_id)
                && ! blank($r->alamat)
                && $r->angkatan !== null
            ) {
                $comp++;
            }

            $nisn = trim((string) $r->nisn);
            if ($nisn !== '' && $nisnCounts->get($nisn, 0) === 1) {
                $uniq++;
            }

            $unitOk = $unitsById->has($r->unit_id);
            $ortuOk = $r->orang_tua_id === null || $orangTuaById->has($r->orang_tua_id);
            if (! $unitOk) {
                $orphanedUnit++;
            }
            if (! $ortuOk) {
                $orphanedOrtu++;
            }
            if ($unitOk && $ortuOk) {
                $cons++;
            }

            $nisnValid = preg_match('/^[0-9]{10}$/', $nisn) === 1;
            $nikValid = blank($r->nik) || preg_match('/^[0-9]{16}$/', (string) $r->nik) === 1;
            $hpValid = blank($r->no_hp) || $this->isValidIndonesianPhone((string) $r->no_hp);
            $genderValid = in_array($r->jenis_kelamin, ['L', 'P'], true);
            $statusValid = in_array($r->status, ['aktif', 'lulus', 'mutasi', 'keluar'], true);
            $boardingValid = $r->is_boarding !== null;
            if ($nisnValid && $nikValid && $hpValid && $genderValid && $statusValid && $boardingValid) {
                $val++;
            }

            if ($r->status === 'aktif') {
                $accTotal++;
                $unit = $unitsById->get($r->unit_id);
                $dob = $this->safeCarbon($r->tanggal_lahir);
                if ($unit && $dob !== null && $unit->validateStudentAgeMessage($dob) === null) {
                    $acc++;
                }
            }
        }

        $uniqueNisnCount = $rows->pluck('nisn')->filter()->unique()->count();
        $duplicateNisn = max(0, $total - $uniqueNisnCount);

        return $this->packAudit('siswa', 'Siswa', $total, $comp, $uniq, $cons, $val, $acc, accuracyTotal: $accTotal, meta: [
            'duplicate_nisn' => $duplicateNisn,
            'orphaned_unit_siswa' => $orphanedUnit,
            'orphaned_ortu_siswa' => $orphanedOrtu,
        ]);
    }

    private function auditAlumni(Collection $rows, Collection $siswaById, Collection $unitsById): array
    {
        $total = $rows->count();
        $pairDupSet = $this->duplicateValueSet($rows->map(fn ($r) => "{$r->siswa_id}:{$r->unit_id}"));

        $comp = 0;
        $uniq = 0;
        $cons = 0;
        $val = 0;
        $acc = 0;
        foreach ($rows as $r) {
            if (! blank($r->siswa_id) && ! blank($r->unit_id) && ! blank($r->jenjang_lulus) && ! blank($r->tahun_lulus)) {
                $comp++;
            }

            $pairKey = "{$r->siswa_id}:{$r->unit_id}";
            if (! isset($pairDupSet[$pairKey])) {
                $uniq++;
            }

            $siswa = $siswaById->get($r->siswa_id);
            $unit = $unitsById->get($r->unit_id);
            if ($siswa && $unit && $r->jenjang_lulus === $unit->jenjang) {
                $cons++;
            }

            $tahun = is_numeric($r->tahun_lulus) ? (int) $r->tahun_lulus : 0;
            if ($tahun >= 1950 && $tahun <= 2035 && in_array($r->jenjang_lulus, Unit::JENJANG_OPTIONS, true)) {
                $val++;
            }

            if ($siswa && $unit) {
                $siswaUnit = $unitsById->get($siswa->unit_id);
                $alumniLevel = Unit::jenjangLevel($unit->jenjang);
                $siswaLevel = $siswaUnit ? Unit::jenjangLevel($siswaUnit->jenjang) : null;
                $hierarchyOk = $alumniLevel === null || $siswaLevel === null || $alumniLevel <= $siswaLevel;
                $dob = $this->safeCarbon($siswa->tanggal_lahir);
                $chronologyOk = $dob === null || $tahun >= $dob->year;
                if ($hierarchyOk && $chronologyOk) {
                    $acc++;
                }
            }
        }

        return $this->packAudit('alumni', 'Alumni', $total, $comp, $uniq, $cons, $val, $acc);
    }

    private function auditTahunAjaran(Collection $rows, Collection $kurikulumById, Collection $unitsById): array
    {
        $total = $rows->count();
        $dupSet = $this->duplicateValueSet($rows->map(fn ($r) => strtoupper(trim((string) $r->kode))));

        $comp = 0;
        $uniq = 0;
        $cons = 0;
        $val = 0;
        $acc = 0;
        foreach ($rows as $r) {
            if (! blank($r->kode) && ! blank($r->nama) && ! blank($r->semester) && ! blank($r->tanggal_mulai) && ! blank($r->tanggal_selesai)) {
                $comp++;
            }
            $kode = strtoupper(trim((string) $r->kode));
            if ($kode !== '' && ! isset($dupSet[$kode])) {
                $uniq++;
            }
            $semesterOk = in_array($r->semester, ['ganjil', 'genap'], true);
            $kurikulumOk = $r->kurikulum_id === null || $kurikulumById->has($r->kurikulum_id);
            $overrideOk = ! $r->relationLoaded('unitKurikulum') || $r->unitKurikulum->every(
                fn ($uk) => $unitsById->has($uk->unit_id) && $kurikulumById->has($uk->kurikulum_id)
            );
            if ($semesterOk && $kurikulumOk && $overrideOk) {
                $cons++;
            }
            $start = $this->safeCarbon($r->tanggal_mulai);
            $end = $this->safeCarbon($r->tanggal_selesai);
            if ($semesterOk && $start !== null && $end !== null) {
                $val++;
            }
            if ($start !== null && $end !== null && $end->gt($start)) {
                $acc++;
            }
        }

        return $this->packAudit('tahun_ajaran', 'Tahun Ajaran', $total, $comp, $uniq, $cons, $val, $acc);
    }

    private function auditKurikulum(Collection $rows, Collection $unitsById): array
    {
        $total = $rows->count();
        $dupSet = $this->duplicateValueSet($rows->map(fn ($r) => strtoupper(trim((string) $r->kode_kurikulum))));

        $comp = 0;
        $uniq = 0;
        $cons = 0;
        $val = 0;
        $acc = 0;
        foreach ($rows as $r) {
            if (! blank($r->kode_kurikulum) && ! blank($r->nama_kurikulum)) {
                $comp++;
            }
            $kode = strtoupper(trim((string) $r->kode_kurikulum));
            if ($kode !== '' && ! isset($dupSet[$kode])) {
                $uniq++;
            }
            $mapelUnitsOk = ! $r->relationLoaded('mataPelajaran') || $r->mataPelajaran->every(
                fn ($m) => $unitsById->has($m->unit_id)
            );
            $ekskulUnitsOk = ! $r->relationLoaded('ekstrakurikuler') || $r->ekstrakurikuler->every(
                fn ($e) => $unitsById->has($e->unit_id)
            );
            if ($mapelUnitsOk && $ekskulUnitsOk && $r->is_aktif !== null) {
                $cons++;
            }
            $kodeOk = preg_match('/^[A-Z0-9_-]{2,30}$/', $kode) === 1;
            $namaOk = mb_strlen(trim((string) $r->nama_kurikulum)) >= 2 && mb_strlen((string) $r->nama_kurikulum) <= 120;
            if ($kodeOk && $namaOk) {
                $val++;
            }
            if ($namaOk && $mapelUnitsOk && $ekskulUnitsOk) {
                $acc++;
            }
        }

        return $this->packAudit('kurikulum', 'Kurikulum', $total, $comp, $uniq, $cons, $val, $acc);
    }

    private function auditKelas(
        Collection $rows,
        Collection $unitsById,
        Collection $taById,
        Collection $karyawanById,
        Collection $activeAnggotaCountByKelas
    ): array {
        $total = $rows->count();
        $dupSet = $this->duplicateValueSet($rows->map(fn ($r) => strtoupper(trim((string) $r->kode_kelas))));

        $comp = 0;
        $uniq = 0;
        $cons = 0;
        $val = 0;
        $acc = 0;
        foreach ($rows as $r) {
            if (! blank($r->kode_kelas) && ! blank($r->nama_kelas) && $r->tingkat !== null && ! blank($r->unit_id) && ! blank($r->tahun_ajaran_id) && $r->kapasitas !== null) {
                $comp++;
            }
            $kode = strtoupper(trim((string) $r->kode_kelas));
            if ($kode !== '' && ! isset($dupSet[$kode])) {
                $uniq++;
            }
            $waliOk = $r->wali_kelas_id === null || $karyawanById->has($r->wali_kelas_id);
            if ($unitsById->has($r->unit_id) && $taById->has($r->tahun_ajaran_id) && $waliOk) {
                $cons++;
            }
            $tingkatOk = (int) $r->tingkat >= 1 && (int) $r->tingkat <= 12;
            $kapasitasOk = (int) $r->kapasitas >= 1 && (int) $r->kapasitas <= 60;
            if ($tingkatOk && $kapasitasOk) {
                $val++;
            }
            $activeInClass = (int) $activeAnggotaCountByKelas->get($r->id, 0);
            if ($kapasitasOk && $activeInClass <= (int) $r->kapasitas) {
                $acc++;
            }
        }

        return $this->packAudit('kelas', 'Kelas / Rombel', $total, $comp, $uniq, $cons, $val, $acc);
    }

    private function auditAnggotaKelas(
        Collection $rows,
        Collection $siswaById,
        Collection $kelasById,
        Collection $taById,
        Collection $activeAnggotaCountByKelas
    ): array {
        $total = $rows->count();
        $activeDupSet = $this->duplicateValueSet(
            $rows->map(fn ($r) => $r->status === 'aktif' ? "{$r->siswa_id}:{$r->tahun_ajaran_id}" : '')
        );

        $comp = 0;
        $uniq = 0;
        $cons = 0;
        $val = 0;
        $acc = 0;
        foreach ($rows as $r) {
            if (! blank($r->siswa_id) && ! blank($r->kelas_id) && ! blank($r->tahun_ajaran_id) && ! blank($r->status)) {
                $comp++;
            }
            $activeKey = "{$r->siswa_id}:{$r->tahun_ajaran_id}";
            if ($r->status !== 'aktif' || ! isset($activeDupSet[$activeKey])) {
                $uniq++;
            }
            $siswa = $siswaById->get($r->siswa_id);
            $kelas = $kelasById->get($r->kelas_id);
            $taOk = $taById->has($r->tahun_ajaran_id);
            if ($siswa && $kelas && $taOk && (int) $siswa->unit_id === (int) $kelas->unit_id && (int) $r->tahun_ajaran_id === (int) $kelas->tahun_ajaran_id) {
                $cons++;
            }
            $statusOk = in_array($r->status, ['aktif', 'pindah', 'keluar'], true);
            $dateOk = $this->safeCarbon($r->tanggal_masuk) !== null;
            if ($statusOk && $dateOk) {
                $val++;
            }
            if ($r->status !== 'aktif' || ($kelas && (int) $activeAnggotaCountByKelas->get($kelas->id, 0) <= (int) $kelas->kapasitas)) {
                $acc++;
            }
        }

        return $this->packAudit('anggota_kelas', 'Anggota Kelas (Rombel)', $total, $comp, $uniq, $cons, $val, $acc);
    }

    private function auditBangunan(Collection $rows, Collection $unitsById): array
    {
        $total = $rows->count();
        $dupSet = $this->duplicateValueSet($rows->map(fn ($r) => strtoupper(trim((string) $r->kode_bangunan))));

        $comp = 0;
        $uniq = 0;
        $cons = 0;
        $val = 0;
        $acc = 0;
        foreach ($rows as $r) {
            if (! blank($r->kode_bangunan) && ! blank($r->nama_bangunan) && $r->jumlah_lantai !== null && ! blank($r->kondisi)) {
                $comp++;
            }
            $kode = strtoupper(trim((string) $r->kode_bangunan));
            if ($kode !== '' && ! isset($dupSet[$kode])) {
                $uniq++;
            }
            $coordPairOk = ($r->latitude === null && $r->longitude === null) || ($r->latitude !== null && $r->longitude !== null);
            if (($r->unit_id === null || $unitsById->has($r->unit_id)) && $coordPairOk) {
                $cons++;
            }
            $lantaiOk = (int) $r->jumlah_lantai >= 1 && (int) $r->jumlah_lantai <= 10;
            $kondisiOk = in_array($r->kondisi, ['baik', 'rusak_ringan', 'rusak_berat'], true);
            $latOk = $r->latitude === null || ((float) $r->latitude >= -90 && (float) $r->latitude <= 90);
            $lngOk = $r->longitude === null || ((float) $r->longitude >= -180 && (float) $r->longitude <= 180);
            $areaOk = $r->area === null || PoligonGeoJson::periksa($r->area) === null;
            if ($lantaiOk && $kondisiOk && $latOk && $lngOk && $areaOk) {
                $val++;
            }
            $luasOk = $r->luas === null || (float) $r->luas > 0;
            if ($luasOk && $lantaiOk && $areaOk) {
                $acc++;
            }
        }

        return $this->packAudit('bangunan', 'Bangunan & Gedung', $total, $comp, $uniq, $cons, $val, $acc);
    }

    private function auditRuang(Collection $rows, Collection $bangunanById): array
    {
        $total = $rows->count();
        $dupSet = $this->duplicateValueSet($rows->map(fn ($r) => strtoupper(trim((string) $r->kode_ruang))));

        $comp = 0;
        $uniq = 0;
        $cons = 0;
        $val = 0;
        $acc = 0;
        foreach ($rows as $r) {
            if (! blank($r->kode_ruang) && ! blank($r->nama_ruang) && ! blank($r->bangunan_id) && $r->lantai !== null && ! blank($r->fungsi) && $r->kapasitas !== null && ! blank($r->kondisi)) {
                $comp++;
            }
            $kode = strtoupper(trim((string) $r->kode_ruang));
            if ($kode !== '' && ! isset($dupSet[$kode])) {
                $uniq++;
            }
            $hasBangunan = $bangunanById->has($r->bangunan_id);
            if ($hasBangunan) {
                $cons++;
            }
            $lantaiOk = (int) $r->lantai >= 1 && (int) $r->lantai <= 10;
            $kapasitasOk = (int) $r->kapasitas >= 1 && (int) $r->kapasitas <= 500;
            $fungsiOk = in_array($r->fungsi, ['kelas', 'laboratorium', 'perpustakaan', 'kantor', 'aula', 'ibadah', 'lainnya'], true);
            $kondisiOk = in_array($r->kondisi, ['baik', 'rusak_ringan', 'rusak_berat'], true);
            if ($lantaiOk && $kapasitasOk && $fungsiOk && $kondisiOk) {
                $val++;
            }
            if ($hasBangunan && $lantaiOk && $kapasitasOk) {
                $acc++;
            }
        }

        return $this->packAudit('ruang', 'Ruangan', $total, $comp, $uniq, $cons, $val, $acc);
    }

    private function auditMataPelajaran(Collection $rows, Collection $unitsById): array
    {
        $total = $rows->count();
        $dupSet = $this->duplicateValueSet($rows->map(fn ($r) => strtoupper(trim((string) $r->kode_mapel))));

        $comp = 0;
        $uniq = 0;
        $cons = 0;
        $val = 0;
        $acc = 0;
        foreach ($rows as $r) {
            if (! blank($r->kode_mapel) && ! blank($r->nama_mapel) && ! blank($r->unit_id) && ! blank($r->kelompok) && $r->beban_jam !== null) {
                $comp++;
            }
            $kode = strtoupper(trim((string) $r->kode_mapel));
            if ($kode !== '' && ! isset($dupSet[$kode])) {
                $uniq++;
            }
            if ($unitsById->has($r->unit_id)) {
                $cons++;
            }
            if (in_array($r->kelompok, ['wajib', 'peminatan', 'muatan_lokal', 'ekstrakurikuler'], true)) {
                $val++;
            }
            if ((int) $r->beban_jam >= 1 && (int) $r->beban_jam <= 10) {
                $acc++;
            }
        }

        return $this->packAudit('mata_pelajaran', 'Mata Pelajaran', $total, $comp, $uniq, $cons, $val, $acc);
    }

    private function auditGuruMapel(
        Collection $rows,
        Collection $kelasById,
        Collection $mapelById,
        Collection $karyawanById,
        Collection $taById
    ): array {
        $total = $rows->count();
        $dupSet = $this->duplicateValueSet($rows->map(fn ($r) => "{$r->kelas_id}:{$r->mata_pelajaran_id}:{$r->guru_id}:{$r->tahun_ajaran_id}"));

        $comp = 0;
        $uniq = 0;
        $cons = 0;
        $val = 0;
        $acc = 0;
        foreach ($rows as $r) {
            if (! blank($r->kelas_id) && ! blank($r->mata_pelajaran_id) && ! blank($r->guru_id) && ! blank($r->tahun_ajaran_id)) {
                $comp++;
            }
            $key = "{$r->kelas_id}:{$r->mata_pelajaran_id}:{$r->guru_id}:{$r->tahun_ajaran_id}";
            if (! isset($dupSet[$key])) {
                $uniq++;
            }
            $kelas = $kelasById->get($r->kelas_id);
            $mapel = $mapelById->get($r->mata_pelajaran_id);
            $guru = $karyawanById->get($r->guru_id);
            $taOk = $taById->has($r->tahun_ajaran_id);
            if ($kelas && $mapel && $guru && $taOk
                && (int) $kelas->unit_id === (int) $mapel->unit_id
                && (int) $kelas->unit_id === (int) $guru->unit_id
                && (int) $r->tahun_ajaran_id === (int) $kelas->tahun_ajaran_id
            ) {
                $cons++;
            }
            if ($guru && $guru->hasRole('guru')) {
                $val++;
            }
            if (! $r->is_aktif || ($guru && $guru->is_aktif)) {
                $acc++;
            }
        }

        return $this->packAudit('guru_mapel', 'Plotting Guru Mapel', $total, $comp, $uniq, $cons, $val, $acc);
    }

    private function auditJadwalPelajaran(
        Collection $rows,
        Collection $kelasById,
        Collection $taById,
        Collection $mapelById,
        Collection $karyawanById,
        Collection $ruangById,
        Collection $bangunanById,
        Collection $guruMapelById
    ): array {
        $total = $rows->count();
        $conflictIds = [];
        $activeByGroup = $rows->where('is_aktif', true)->groupBy(fn ($r) => "{$r->tahun_ajaran_id}:{$r->hari}");

        foreach ($activeByGroup as $group) {
            $items = $group->values();
            $count = $items->count();
            for ($i = 0; $i < $count; $i++) {
                $a = $items[$i];
                for ($j = $i + 1; $j < $count; $j++) {
                    $b = $items[$j];
                    if ((string) $a->jam_mulai < (string) $b->jam_selesai && (string) $a->jam_selesai > (string) $b->jam_mulai) {
                        $sameClass = (int) $a->kelas_id === (int) $b->kelas_id;
                        $sameTeacher = (int) $a->guru_id === (int) $b->guru_id;
                        $sameRoom = $a->ruang_id !== null && $b->ruang_id !== null && (int) $a->ruang_id === (int) $b->ruang_id;
                        if ($sameClass || $sameTeacher || $sameRoom) {
                            $conflictIds[$a->id] = true;
                            $conflictIds[$b->id] = true;
                        }
                    }
                }
            }
        }

        $comp = 0;
        $uniq = 0;
        $cons = 0;
        $val = 0;
        $acc = 0;
        foreach ($rows as $r) {
            if (! blank($r->kelas_id) && ! blank($r->tahun_ajaran_id) && ! blank($r->mata_pelajaran_id) && ! blank($r->guru_id) && ! blank($r->hari) && ! blank($r->jam_mulai) && ! blank($r->jam_selesai)) {
                $comp++;
            }
            if (! isset($conflictIds[$r->id])) {
                $uniq++;
            }
            $kelas = $kelasById->get($r->kelas_id);
            $mapel = $mapelById->get($r->mata_pelajaran_id);
            $guru = $karyawanById->get($r->guru_id);
            $taOk = $taById->has($r->tahun_ajaran_id);
            $gmOk = $r->guru_mapel_id === null || $guruMapelById->has($r->guru_mapel_id);
            $ruangOk = true;
            if ($r->ruang_id !== null) {
                $ruang = $ruangById->get($r->ruang_id);
                $bangunan = $ruang ? $bangunanById->get($ruang->bangunan_id) : null;
                $ruangOk = $ruang && $bangunan && $kelas && (int) $bangunan->unit_id === (int) $kelas->unit_id;
            }
            if ($kelas && $mapel && $guru && $taOk && $gmOk && $ruangOk
                && (int) $kelas->unit_id === (int) $mapel->unit_id
                && (int) $kelas->unit_id === (int) $guru->unit_id
            ) {
                $cons++;
            }

            $hariOk = in_array($r->hari, JadwalPelajaran::HARI_OPTIONS, true);
            $timeRegex = '/^([01]?\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/';
            $timeFormatOk = preg_match($timeRegex, (string) $r->jam_mulai) === 1 && preg_match($timeRegex, (string) $r->jam_selesai) === 1;
            $jamKeOk = $r->jam_ke === null || ((int) $r->jam_ke >= 1 && (int) $r->jam_ke <= 20);
            if ($hariOk && $timeFormatOk && $jamKeOk) {
                $val++;
            }

            $orderOk = (string) $r->jam_selesai > (string) $r->jam_mulai;
            $guruOk = $guru && $guru->hasRole('guru');
            if ($orderOk && $guruOk && ! isset($conflictIds[$r->id])) {
                $acc++;
            }
        }

        return $this->packAudit('jadwal_pelajaran', 'Jadwal Pelajaran', $total, $comp, $uniq, $cons, $val, $acc);
    }

    private function auditEkstrakurikuler(
        Collection $rows,
        Collection $unitsById,
        Collection $kurikulumById,
        Collection $karyawanById,
        Collection $ruangById,
        Collection $bangunanById
    ): array {
        $total = $rows->count();
        $dupSet = $this->duplicateValueSet($rows->map(fn ($r) => strtoupper(trim((string) $r->kode_ekskul))));
        $validKategori = ['wajib', 'pilihan', 'olahraga', 'seni_budaya', 'akademik_ilmiah', 'keagamaan', 'lainnya'];
        $timeRegex = '/^([01]?\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/';

        $conflictIds = [];
        $activeByDay = $rows->where('is_aktif', true)
            ->filter(fn ($r) => ! blank($r->hari) && ! blank($r->jam_mulai) && ! blank($r->jam_selesai))
            ->groupBy('hari');

        foreach ($activeByDay as $group) {
            $items = $group->values();
            $count = $items->count();
            for ($i = 0; $i < $count; $i++) {
                $a = $items[$i];
                for ($j = $i + 1; $j < $count; $j++) {
                    $b = $items[$j];
                    if ((string) $a->jam_mulai < (string) $b->jam_selesai && (string) $a->jam_selesai > (string) $b->jam_mulai) {
                        $samePembina = $a->pembina_id !== null && $b->pembina_id !== null && (int) $a->pembina_id === (int) $b->pembina_id;
                        $sameRoom = $a->ruang_id !== null && $b->ruang_id !== null && (int) $a->ruang_id === (int) $b->ruang_id;
                        if ($samePembina || $sameRoom) {
                            $conflictIds[$a->id] = true;
                            $conflictIds[$b->id] = true;
                        }
                    }
                }
            }
        }

        $comp = 0;
        $uniq = 0;
        $cons = 0;
        $val = 0;
        $acc = 0;
        foreach ($rows as $r) {
            if (! blank($r->kode_ekskul) && ! blank($r->nama_ekskul) && ! blank($r->unit_id) && ! blank($r->kategori)) {
                $comp++;
            }
            $kode = strtoupper(trim((string) $r->kode_ekskul));
            if ($kode !== '' && ! isset($dupSet[$kode])) {
                $uniq++;
            }

            $unitOk = $unitsById->has($r->unit_id);
            $kurOk = ! $r->relationLoaded('kurikulum') || $r->kurikulum->every(fn ($k) => $kurikulumById->has($k->id));
            $pembina = $r->pembina_id !== null ? $karyawanById->get($r->pembina_id) : null;
            $pembinaOk = $r->pembina_id === null || ($pembina && $pembina->is_aktif && (int) $pembina->unit_id === (int) $r->unit_id);
            $ruang = $r->ruang_id !== null ? $ruangById->get($r->ruang_id) : null;
            $bangunan = $ruang ? $bangunanById->get($ruang->bangunan_id) : null;
            $ruangOk = $r->ruang_id === null || ($ruang && $bangunan && (int) $bangunan->unit_id === (int) $r->unit_id);
            $hasMulai = ! blank($r->jam_mulai);
            $hasSelesai = ! blank($r->jam_selesai);
            $pairOk = $hasMulai === $hasSelesai && (! $hasMulai || ! blank($r->hari));

            if ($unitOk && $kurOk && $pembinaOk && $ruangOk && $pairOk) {
                $cons++;
            }

            $kategoriOk = in_array($r->kategori, $validKategori, true);
            $hariOk = $r->hari === null || in_array($r->hari, JadwalPelajaran::HARI_OPTIONS, true);
            $jamMulaiOk = ! $hasMulai || preg_match($timeRegex, (string) $r->jam_mulai) === 1;
            $jamSelesaiOk = ! $hasSelesai || preg_match($timeRegex, (string) $r->jam_selesai) === 1;
            if ($kategoriOk && $hariOk && $jamMulaiOk && $jamSelesaiOk) {
                $val++;
            }

            $kuotaOk = $r->kuota_default === null || ((int) $r->kuota_default >= 1 && (int) $r->kuota_default <= 500);
            $timeOrderOk = ! $hasMulai || ! $hasSelesai || (string) $r->jam_selesai > (string) $r->jam_mulai;
            if ($kuotaOk && $timeOrderOk && ! isset($conflictIds[$r->id])) {
                $acc++;
            }
        }

        return $this->packAudit('ekstrakurikuler', 'Ekstrakurikuler', $total, $comp, $uniq, $cons, $val, $acc);
    }

    private function auditVendor(Collection $rows): array
    {
        $total = $rows->count();
        $dupSet = $this->duplicateValueSet($rows->map(fn ($r) => strtoupper(trim((string) $r->kode_vendor))));
        $validKategori = ['sarana_prasarana', 'buku_pelajaran', 'katering', 'seragam', 'teknologi', 'kebersihan', 'lainnya'];

        $comp = 0;
        $uniq = 0;
        $cons = 0;
        $val = 0;
        $acc = 0;
        foreach ($rows as $r) {
            if (! blank($r->kode_vendor) && ! blank($r->nama_vendor) && ! blank($r->kategori) && ! blank($r->telepon) && ! blank($r->status)) {
                $comp++;
            }
            $kode = strtoupper(trim((string) $r->kode_vendor));
            if ($kode !== '' && ! isset($dupSet[$kode])) {
                $uniq++;
            }
            if (in_array($r->kategori, $validKategori, true)) {
                $cons++;
            }
            $phoneOk = $this->isValidIndonesianPhone((string) $r->telepon, allowFormatting: true);
            $emailOk = blank($r->email) || filter_var($r->email, FILTER_VALIDATE_EMAIL) !== false;
            if ($phoneOk && $emailOk) {
                $val++;
            }
            if (in_array($r->status, ['aktif', 'non_aktif'], true)) {
                $acc++;
            }
        }

        return $this->packAudit('vendor', 'Mitra & Vendor', $total, $comp, $uniq, $cons, $val, $acc);
    }

    private function packAudit(
        string $key,
        string $label,
        int $total,
        int $comp,
        int $uniq,
        int $cons,
        int $val,
        int $acc,
        ?int $accuracyTotal = null,
        array $meta = []
    ): array {
        return [
            'key' => $key,
            'label' => $label,
            'total_records' => $total,
            'completeness_total' => $total,
            'completeness_passed' => $comp,
            'uniqueness_total' => $total,
            'uniqueness_passed' => $uniq,
            'consistency_total' => $total,
            'consistency_passed' => $cons,
            'validity_total' => $total,
            'validity_passed' => $val,
            'accuracy_total' => $accuracyTotal ?? $total,
            'accuracy_passed' => $acc,
            'meta' => $meta,
        ];
    }

    private function formatDimensionByEntity(array $audits, string $dimension): array
    {
        $totalKey = "{$dimension}_total";
        $passedKey = "{$dimension}_passed";
        $result = [];

        foreach ($audits as $audit) {
            $total = $audit[$totalKey];
            $passed = $audit[$passedKey];
            $result[$audit['key']] = [
                'label' => $audit['label'],
                'total' => $total,
                'passed' => $passed,
                'failed' => max(0, $total - $passed),
                'score' => $this->percentage($passed, $total),
            ];
        }

        return $result;
    }

    private function duplicateValueSet(Collection $values): array
    {
        return $values
            ->filter(fn ($v) => $v !== null && $v !== '')
            ->countBy()
            ->filter(fn (int $count) => $count > 1)
            ->keys()
            ->flip()
            ->all();
    }

    private function percentage(int $passed, int $total): float
    {
        return $total > 0 ? round(($passed / $total) * 100, 2) : 100.0;
    }

    private function isValidIndonesianPhone(string $value, bool $allowFormatting = false): bool
    {
        $target = $allowFormatting ? (preg_replace('/[\s()-]+/', '', $value) ?? '') : trim($value);

        return preg_match('/^(\+62|62|0)[0-9]{8,15}$/', $target) === 1;
    }

    private function safeCarbon(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return $value instanceof Carbon ? $value : Carbon::parse((string) $value);
        } catch (\Throwable) {
            return null;
        }
    }
}
