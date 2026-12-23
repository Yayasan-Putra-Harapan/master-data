<?php

namespace App\Services;

use App\Models\AnggotaKelas;
use App\Models\Bangunan;
use App\Models\Ekstrakurikuler;
use App\Models\GuruMapel;
use App\Models\JadwalPelajaran;
use App\Models\Karyawan;
use App\Models\Kelas;
use App\Models\Kurikulum;
use App\Models\MataPelajaran;
use App\Models\Ruang;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class BiAnalyticsService
{
    public function __construct(
        protected DataQualityEvaluatorService $dataQualityEvaluator
    ) {}

    /**
     * Resolve effective unit, academic year, and cohort filters with role-based scoping.
     *
     * @return array{
     *     unit_id: int|null,
     *     tahun_ajaran_id: int|null,
     *     angkatan: int|null,
     *     is_unit_locked: bool
     * }
     */
    public function resolveScope(User $user, array $filters = []): array
    {
        $isUnitLocked = ! $user->hasGlobalUnitScope();

        if ($isUnitLocked) {
            $unitId = $user->unit_id ? (int) $user->unit_id : null;
        } else {
            $rawUnit = $filters['unit_id'] ?? null;
            $unitId = ($rawUnit && $rawUnit !== 'all') ? (int) $rawUnit : null;
        }

        $rawTa = $filters['tahun_ajaran_id'] ?? null;
        $tahunAjaranId = ($rawTa && $rawTa !== 'all') ? (int) $rawTa : null;

        $rawAngkatan = $filters['angkatan'] ?? null;
        $angkatan = ($rawAngkatan && $rawAngkatan !== 'all') ? (int) $rawAngkatan : null;

        return [
            'unit_id' => $unitId,
            'tahun_ajaran_id' => $tahunAjaranId,
            'angkatan' => $angkatan,
            'is_unit_locked' => $isUnitLocked,
        ];
    }

    /**
     * Shared filter dropdown options and active filter state.
     */
    public function getFilterMetadata(User $user, array $scope): array
    {
        $units = Unit::query()
            ->when($scope['is_unit_locked'] && $scope['unit_id'], fn (Builder $q) => $q->where('id', $scope['unit_id']))
            ->orderBy('id')
            ->get(['id', 'kode_unit', 'nama_unit', 'jenjang'])
            ->map(fn (Unit $unit) => [
                'id' => $unit->id,
                'kode_unit' => $unit->kode_unit,
                'nama_unit' => $unit->nama_unit,
                'jenjang' => $unit->jenjang,
                'jenjang_label' => Unit::formatJenjangLabel($unit->jenjang),
            ])
            ->values()
            ->all();

        $tahunAjaran = TahunAjaran::query()
            ->orderByDesc('is_aktif')
            ->orderByDesc('kode')
            ->get(['id', 'kode', 'nama', 'semester', 'is_aktif']);

        $angkatanOptions = Siswa::query()
            ->when($scope['is_unit_locked'] && $scope['unit_id'], fn (Builder $q) => $q->where('unit_id', $scope['unit_id']))
            ->whereNotNull('angkatan')
            ->select('angkatan')
            ->distinct()
            ->orderByDesc('angkatan')
            ->pluck('angkatan')
            ->map(fn ($year) => (string) $year)
            ->values()
            ->all();

        return [
            'units' => $units,
            'tahunAjaran' => $tahunAjaran,
            'angkatanOptions' => $angkatanOptions,
            'filters' => [
                'unit_id' => $scope['unit_id'] ? (string) $scope['unit_id'] : 'all',
                'tahun_ajaran_id' => $scope['tahun_ajaran_id'] ? (string) $scope['tahun_ajaran_id'] : 'all',
                'angkatan' => $scope['angkatan'] ? (string) $scope['angkatan'] : 'all',
                'is_unit_locked' => $scope['is_unit_locked'],
            ],
        ];
    }

    /**
     * Executive overview KPIs, unit comparison, cohort trend, and student demographics.
     */
    public function getOverviewData(User $user, array $filters = []): array
    {
        $scope = $this->resolveScope($user, $filters);
        $meta = $this->getFilterMetadata($user, $scope);

        $siswaBase = $this->siswaQuery($scope);
        $totalSiswa = (clone $siswaBase)->count();
        $siswaAktif = (clone $siswaBase)->where('status', 'aktif')->count();
        $siswaBoarding = (clone $siswaBase)->where('is_boarding', true)->count();
        $siswaReguler = max(0, $totalSiswa - $siswaBoarding);

        $karyawanBase = $this->karyawanQuery($scope);
        $totalKaryawan = (clone $karyawanBase)->count();
        $pendidikCount = (clone $karyawanBase)
            ->withAnyRole(['guru', 'kepala_sekolah'])
            ->count();

        $kelasBase = $this->kelasQuery($scope);
        $totalKelas = (clone $kelasBase)->count();
        $totalKapasitasKelas = (int) (clone $kelasBase)->sum('kapasitas');

        $totalTerisiKelas = $this->anggotaKelasAktifQuery($scope)->count();

        $totalBangunan = $this->bangunanQuery($scope)->count();
        $totalRuang = $this->ruangQuery($scope)->count();
        $totalGuruMapel = $this->guruMapelQuery($scope)->count();
        $totalJadwal = $this->jadwalQuery($scope)->count();
        $totalEkskul = $this->ekskulQuery($scope)->count();

        $dataQuality = $this->dataQualityEvaluator->evaluateAll();

        $unitDistribution = $this->buildUnitDistribution($scope);

        $angkatanTrend = (clone $siswaBase)
            ->select('angkatan')
            ->selectRaw('COUNT(*) as jumlah')
            ->groupBy('angkatan')
            ->orderBy('angkatan')
            ->get()
            ->map(fn ($row) => [
                'angkatan' => (string) ($row->angkatan ?? 'Tidak Diisi'),
                'jumlah' => (int) $row->jumlah,
            ])
            ->values()
            ->all();

        $genderDistribution = (clone $siswaBase)
            ->select('jenis_kelamin')
            ->selectRaw('COUNT(*) as value')
            ->groupBy('jenis_kelamin')
            ->get()
            ->map(fn ($row) => [
                'name' => $row->jenis_kelamin === 'L' ? 'Laki-laki' : ($row->jenis_kelamin === 'P' ? 'Perempuan' : (string) $row->jenis_kelamin),
                'value' => (int) $row->value,
            ])
            ->values()
            ->all();

        $statusDistribution = (clone $siswaBase)
            ->select('status')
            ->selectRaw('COUNT(*) as value')
            ->groupBy('status')
            ->get()
            ->map(fn ($row) => [
                'name' => ucfirst((string) ($row->status ?? 'Tidak Diketahui')),
                'value' => (int) $row->value,
            ])
            ->values()
            ->all();

        $boardingDistribution = [
            ['name' => 'Reguler', 'value' => $siswaReguler],
            ['name' => 'Boarding (Asrama)', 'value' => $siswaBoarding],
        ];

        $ratioDivisor = $pendidikCount > 0 ? $pendidikCount : $totalKaryawan;

        return [
            ...$meta,
            'kpis' => [
                'total_siswa' => $totalSiswa,
                'siswa_aktif' => $siswaAktif,
                'siswa_boarding' => $siswaBoarding,
                'siswa_reguler' => $siswaReguler,
                'total_karyawan' => $totalKaryawan,
                'pendidik_count' => $pendidikCount,
                'teacher_ratio' => $ratioDivisor > 0 ? '1 : '.round($totalSiswa / $ratioDivisor) : '0 : 0',
                'total_kelas' => $totalKelas,
                'total_kapasitas_kelas' => $totalKapasitasKelas,
                'total_terisi_kelas' => $totalTerisiKelas,
                'okupansi_persen' => $totalKapasitasKelas > 0
                    ? round(($totalTerisiKelas / $totalKapasitasKelas) * 100, 1)
                    : 0.0,
                'total_bangunan' => $totalBangunan,
                'total_ruang' => $totalRuang,
                'total_kurikulum' => Kurikulum::count(),
                'total_guru_mapel' => $totalGuruMapel,
                'total_jadwal' => $totalJadwal,
                'total_ekskul' => $totalEkskul,
                'data_quality_score' => (float) ($dataQuality['summary'] ?? 0),
            ],
            'unitDistribution' => $unitDistribution,
            'angkatanTrend' => $angkatanTrend,
            'genderDistribution' => $genderDistribution,
            'statusDistribution' => $statusDistribution,
            'boardingDistribution' => $boardingDistribution,
        ];
    }

    /**
     * Academic, class occupancy, and curriculum subject analytics.
     */
    public function getAkademikData(User $user, array $filters = []): array
    {
        $scope = $this->resolveScope($user, $filters);
        $meta = $this->getFilterMetadata($user, $scope);

        $kelasBase = $this->kelasQuery($scope);
        $totalKelas = (clone $kelasBase)->count();
        $totalKapasitas = (int) (clone $kelasBase)->sum('kapasitas');
        $totalTerisi = $this->anggotaKelasAktifQuery($scope)->count();

        $mapelBase = MataPelajaran::query()
            ->when($scope['unit_id'], fn (Builder $q) => $q->where('unit_id', $scope['unit_id']));
        $totalMapel = (clone $mapelBase)->count();
        $totalGuruMapel = $this->guruMapelQuery($scope)->count();
        $totalJadwal = $this->jadwalQuery($scope)->count();
        $ekskulBase = $this->ekskulQuery($scope);
        $totalEkskul = (clone $ekskulBase)->count();
        $ekskulWithPembina = (clone $ekskulBase)->whereNotNull('pembina_id')->count();
        $ekskulWithJadwal = (clone $ekskulBase)->whereNotNull('hari')->whereNotNull('jam_mulai')->count();

        $activeTa = TahunAjaran::with('kurikulum:id,kode_kurikulum,nama_kurikulum')
            ->where('is_aktif', true)
            ->first(['id', 'nama', 'semester', 'kurikulum_id']);
        $totalKurikulum = Kurikulum::where('is_aktif', true)->count();

        $unitDistribution = $this->buildUnitDistribution($scope);

        $jadwalCountsByHari = $this->jadwalQuery($scope)
            ->select('hari')
            ->selectRaw('COUNT(*) as jumlah')
            ->groupBy('hari')
            ->pluck('jumlah', 'hari');

        $jadwalByHari = collect(JadwalPelajaran::HARI_OPTIONS)
            ->map(fn (string $hari) => [
                'hari' => $hari,
                'label' => JadwalPelajaran::HARI_LABELS[$hari] ?? ucfirst($hari),
                'jumlah' => (int) ($jadwalCountsByHari->get($hari) ?? 0),
            ])
            ->values()
            ->all();

        $mapelByKelompok = (clone $mapelBase)
            ->select('kelompok')
            ->selectRaw('COUNT(*) as value')
            ->selectRaw('COALESCE(SUM(beban_jam), 0) as total_jam')
            ->groupBy('kelompok')
            ->get()
            ->map(fn ($row) => [
                'name' => $this->formatLabel((string) $row->kelompok),
                'value' => (int) $row->value,
                'total_jam' => (int) $row->total_jam,
            ])
            ->values()
            ->all();

        $kelasList = (clone $kelasBase)
            ->with([
                'unit:id,kode_unit,nama_unit,jenjang',
                'tahunAjaran:id,nama,semester',
                'waliKelas:id,nama',
            ])
            ->withCount([
                'anggotaKelas as terisi_count' => fn (Builder $q) => $q->where('status', 'aktif'),
                'guruMapel as guru_mapel_count' => fn (Builder $q) => $q->where('is_aktif', true),
                'jadwalPelajaran as jadwal_count' => fn (Builder $q) => $q->where('is_aktif', true),
            ])
            ->orderBy('unit_id')
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->limit(30)
            ->get()
            ->map(function (Kelas $kelas) {
                $kapasitas = (int) $kelas->kapasitas;
                $terisi = (int) $kelas->terisi_count;

                return [
                    'id' => $kelas->id,
                    'kode_kelas' => $kelas->kode_kelas,
                    'nama_kelas' => $kelas->nama_kelas,
                    'tingkat' => $kelas->tingkat,
                    'jenjang' => $kelas->unit?->jenjang ?? '-',
                    'jenjang_label' => Unit::formatJenjangLabel($kelas->unit?->jenjang),
                    'nama_unit' => $kelas->unit?->nama_unit ?? '-',
                    'tahun_ajaran' => $kelas->tahunAjaran ? "{$kelas->tahunAjaran->nama} ({$kelas->tahunAjaran->semester})" : '-',
                    'wali_kelas' => $kelas->waliKelas?->nama ?? '-',
                    'kapasitas' => $kapasitas,
                    'terisi' => $terisi,
                    'okupansi' => $kapasitas > 0 ? round(($terisi / $kapasitas) * 100, 1) : 0.0,
                    'guru_mapel_count' => (int) $kelas->guru_mapel_count,
                    'jadwal_count' => (int) $kelas->jadwal_count,
                ];
            })
            ->values()
            ->all();

        return [
            ...$meta,
            'kpis' => [
                'total_kelas' => $totalKelas,
                'total_kapasitas' => $totalKapasitas,
                'total_terisi' => $totalTerisi,
                'avg_kapasitas' => $totalKelas > 0 ? (int) round($totalKapasitas / $totalKelas) : 0,
                'okupansi_persen' => $totalKapasitas > 0 ? round(($totalTerisi / $totalKapasitas) * 100, 1) : 0.0,
                'total_mapel' => $totalMapel,
                'total_kurikulum' => $totalKurikulum,
                'active_kurikulum' => $activeTa?->kurikulum ? "{$activeTa->kurikulum->kode_kurikulum} — {$activeTa->kurikulum->nama_kurikulum}" : '-',
                'total_guru_mapel' => $totalGuruMapel,
                'total_jadwal' => $totalJadwal,
                'total_ekskul' => $totalEkskul,
                'ekskul_with_pembina' => $ekskulWithPembina,
                'ekskul_with_jadwal' => $ekskulWithJadwal,
                'active_tahun_ajaran' => $activeTa ? "{$activeTa->nama} ({$activeTa->semester})" : '-',
            ],
            'kelasByUnit' => $unitDistribution,
            'mapelByKelompok' => $mapelByKelompok,
            'jadwalByHari' => $jadwalByHari,
            'kelasList' => $kelasList,
        ];
    }

    /**
     * Human resources, teacher-student ratios, employment status, and education qualifications.
     */
    public function getSdmData(User $user, array $filters = []): array
    {
        $scope = $this->resolveScope($user, $filters);
        $meta = $this->getFilterMetadata($user, $scope);

        $karyawanBase = $this->karyawanQuery($scope);
        $totalKaryawan = (clone $karyawanBase)->count();
        $aktifKaryawan = (clone $karyawanBase)->where('is_aktif', true)->count();
        $pendidikCount = (clone $karyawanBase)
            ->withAnyRole(['guru', 'kepala_sekolah'])
            ->count();
        $tendikCount = $totalKaryawan - $pendidikCount;

        $totalSiswa = $this->siswaQuery($scope)->count();

        $units = Unit::query()
            ->when($scope['unit_id'], fn (Builder $q) => $q->where('id', $scope['unit_id']))
            ->orderBy('id')
            ->get(['id', 'kode_unit', 'nama_unit', 'jenjang']);

        $sdmCounts = (clone $karyawanBase)
            ->select('unit_id')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN role IN ('guru', 'kepala_sekolah') OR EXISTS (SELECT 1 FROM karyawan_roles kr WHERE kr.karyawan_id = karyawan.id AND kr.role IN ('guru', 'kepala_sekolah')) THEN 1 ELSE 0 END) as pendidik")
            ->groupBy('unit_id')
            ->get()
            ->keyBy('unit_id');

        $siswaCounts = $this->siswaQuery($scope)
            ->select('unit_id')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('unit_id')
            ->pluck('total', 'unit_id');

        $sdmByUnit = $units->map(function (Unit $unit) use ($sdmCounts, $siswaCounts) {
            $row = $sdmCounts->get($unit->id);
            $total = (int) ($row->total ?? 0);
            $pendidik = (int) ($row->pendidik ?? 0);
            $tendik = max(0, $total - $pendidik);
            $siswa = (int) ($siswaCounts->get($unit->id) ?? 0);

            return [
                'id' => $unit->id,
                'jenjang' => $unit->jenjang,
                'jenjang_label' => Unit::formatJenjangLabel($unit->jenjang),
                'nama_unit' => $unit->nama_unit,
                'pendidik' => $pendidik,
                'tendik' => $tendik,
                'total' => $total,
                'siswa' => $siswa,
                'rasio' => $pendidik > 0 ? round($siswa / $pendidik, 1) : 0.0,
            ];
        })->values()->all();

        $roleCounts = array_fill_keys(Karyawan::ALL_ROLES, 0);
        $karyawanRoleRows = (clone $karyawanBase)
            ->with('roles:id,karyawan_id,role')
            ->get(['id', 'role']);

        foreach ($karyawanRoleRows as $emp) {
            foreach ($emp->role_list as $roleName) {
                if (array_key_exists($roleName, $roleCounts)) {
                    $roleCounts[$roleName]++;
                }
            }
        }

        $roleDistribution = collect($roleCounts)
            ->map(fn (int $value, string $roleKey) => [
                'role' => $roleKey,
                'name' => $this->formatLabel($roleKey),
                'value' => $value,
            ])
            ->filter(fn (array $item) => $item['value'] > 0)
            ->values()
            ->all();

        $statusKepegawaian = (clone $karyawanBase)
            ->select('status_kepegawaian')
            ->selectRaw('COUNT(*) as value')
            ->groupBy('status_kepegawaian')
            ->get()
            ->map(fn ($row) => [
                'name' => $this->formatLabel((string) ($row->status_kepegawaian ?? 'Lainnya')),
                'value' => (int) $row->value,
            ])
            ->values()
            ->all();

        $pendidikanDistribution = (clone $karyawanBase)
            ->selectRaw("COALESCE(NULLIF(pendidikan_terakhir, ''), 'Tidak Diisi') as edu_label")
            ->selectRaw('COUNT(*) as value')
            ->groupBy('edu_label')
            ->orderByDesc('value')
            ->get()
            ->map(fn ($row) => [
                'name' => (string) $row->edu_label,
                'value' => (int) $row->value,
            ])
            ->values()
            ->all();

        return [
            ...$meta,
            'kpis' => [
                'total_karyawan' => $totalKaryawan,
                'aktif_karyawan' => $aktifKaryawan,
                'pendidik_count' => $pendidikCount,
                'tendik_count' => $tendikCount,
                'teacher_ratio' => $pendidikCount > 0 ? '1 : '.round($totalSiswa / $pendidikCount) : '-',
            ],
            'sdmByUnit' => $sdmByUnit,
            'statusKepegawaian' => $statusKepegawaian,
            'pendidikanDistribution' => $pendidikanDistribution,
            'roleDistribution' => $roleDistribution,
        ];
    }

    /**
     * Infrastructure (buildings, rooms) and vendor partnership analytics.
     */
    public function getSarprasData(User $user, array $filters = []): array
    {
        $scope = $this->resolveScope($user, $filters);
        $meta = $this->getFilterMetadata($user, $scope);

        $bangunanBase = $this->bangunanQuery($scope);
        $ruangBase = $this->ruangQuery($scope);

        $totalBangunan = (clone $bangunanBase)->count();
        $totalRuang = (clone $ruangBase)->count();
        $totalKapasitasRuang = (int) (clone $ruangBase)->sum('kapasitas');

        $totalVendor = Vendor::query()->count();
        $activeVendor = Vendor::query()->where('status', 'aktif')->count();
        $vendorWithLogo = Vendor::query()->whereNotNull('logo')->where('logo', '!=', '')->count();

        $kondisiRuangChart = (clone $ruangBase)
            ->select('kondisi')
            ->selectRaw('COUNT(*) as jumlah')
            ->groupBy('kondisi')
            ->get()
            ->map(fn ($row) => [
                'kondisi' => $this->formatLabel((string) $row->kondisi),
                'jumlah' => (int) $row->jumlah,
            ])
            ->values()
            ->all();

        $fungsiRuangChart = (clone $ruangBase)
            ->select('fungsi')
            ->selectRaw('COUNT(*) as value')
            ->groupBy('fungsi')
            ->get()
            ->map(fn ($row) => [
                'name' => $this->formatLabel((string) $row->fungsi),
                'value' => (int) $row->value,
            ])
            ->values()
            ->all();

        $vendorByKategori = Vendor::query()
            ->select('kategori')
            ->selectRaw('COUNT(*) as value')
            ->groupBy('kategori')
            ->get()
            ->map(fn ($row) => [
                'name' => $this->formatLabel((string) $row->kategori),
                'value' => (int) $row->value,
            ])
            ->values()
            ->all();

        $bangunanList = (clone $bangunanBase)
            ->with('unit:id,kode_unit,nama_unit,jenjang')
            ->withCount('ruang')
            ->orderBy('unit_id')
            ->orderBy('nama_bangunan')
            ->limit(20)
            ->get()
            ->map(fn (Bangunan $b) => [
                'id' => $b->id,
                'kode_bangunan' => $b->kode_bangunan,
                'nama_bangunan' => $b->nama_bangunan,
                'jenjang' => $b->unit?->jenjang ?? 'YAYASAN',
                'jenjang_label' => $b->unit ? Unit::formatJenjangLabel($b->unit->jenjang) : 'Yayasan Pusat',
                'nama_unit' => $b->unit?->nama_unit ?? 'Yayasan Putra Harapan',
                'jumlah_lantai' => (int) $b->jumlah_lantai,
                'ruang_count' => (int) $b->ruang_count,
                'kondisi' => $b->kondisi,
                'kondisi_label' => $this->formatLabel($b->kondisi),
            ])
            ->values()
            ->all();

        return [
            ...$meta,
            'kpis' => [
                'total_bangunan' => $totalBangunan,
                'total_ruang' => $totalRuang,
                'total_kapasitas_ruang' => $totalKapasitasRuang,
                'total_vendor' => $totalVendor,
                'active_vendor' => $activeVendor,
                'vendor_with_logo' => $vendorWithLogo,
            ],
            'kondisiRuangChart' => $kondisiRuangChart,
            'fungsiRuangChart' => $fungsiRuangChart,
            'vendorByKategori' => $vendorByKategori,
            'bangunanList' => $bangunanList,
        ];
    }

    /**
     * Build per-unit executive summary table & bar chart dataset.
     *
     * @return array<int, array<string, int|float|string>>
     */
    public function buildUnitDistribution(array $scope): array
    {
        $units = Unit::query()
            ->when($scope['unit_id'], fn (Builder $q) => $q->where('id', $scope['unit_id']))
            ->orderBy('id')
            ->get(['id', 'kode_unit', 'nama_unit', 'jenjang']);

        $siswaCounts = $this->siswaQuery($scope)
            ->select('unit_id')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('unit_id')
            ->pluck('total', 'unit_id');

        $karyawanCounts = $this->karyawanQuery($scope)
            ->select('unit_id')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('unit_id')
            ->pluck('total', 'unit_id');

        $kelasStats = $this->kelasQuery($scope)
            ->select('unit_id')
            ->selectRaw('COUNT(*) as total_kelas')
            ->selectRaw('COALESCE(SUM(kapasitas), 0) as total_kapasitas')
            ->groupBy('unit_id')
            ->get()
            ->keyBy('unit_id');

        $terisiCounts = AnggotaKelas::query()
            ->join('kelas', 'anggota_kelas.kelas_id', '=', 'kelas.id')
            ->where('anggota_kelas.status', 'aktif')
            ->whereNull('kelas.deleted_at')
            ->when($scope['unit_id'], fn (Builder $q) => $q->where('kelas.unit_id', $scope['unit_id']))
            ->when($scope['tahun_ajaran_id'], fn (Builder $q) => $q->where('kelas.tahun_ajaran_id', $scope['tahun_ajaran_id']))
            ->select('kelas.unit_id')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('kelas.unit_id')
            ->pluck('total', 'unit_id');

        return $units->map(function (Unit $unit) use ($siswaCounts, $karyawanCounts, $kelasStats, $terisiCounts) {
            $siswa = (int) ($siswaCounts->get($unit->id) ?? 0);
            $karyawan = (int) ($karyawanCounts->get($unit->id) ?? 0);
            $kelasRow = $kelasStats->get($unit->id);
            $kelasCount = (int) ($kelasRow->total_kelas ?? 0);
            $kapasitas = (int) ($kelasRow->total_kapasitas ?? 0);
            $terisi = (int) ($terisiCounts->get($unit->id) ?? 0);

            return [
                'id' => $unit->id,
                'kode_unit' => $unit->kode_unit,
                'jenjang' => $unit->jenjang,
                'jenjang_label' => Unit::formatJenjangLabel($unit->jenjang),
                'nama_unit' => $unit->nama_unit,
                'siswa' => $siswa,
                'karyawan' => $karyawan,
                'kelas' => $kelasCount,
                'kapasitas' => $kapasitas,
                'terisi' => $terisi,
                'okupansi' => $kapasitas > 0 ? (int) round(($terisi / $kapasitas) * 100) : 0,
            ];
        })->values()->all();
    }

    private function siswaQuery(array $scope): Builder
    {
        return Siswa::query()
            ->when($scope['unit_id'], fn (Builder $q) => $q->where('unit_id', $scope['unit_id']))
            ->when($scope['angkatan'], fn (Builder $q) => $q->where('angkatan', $scope['angkatan']));
    }

    private function karyawanQuery(array $scope): Builder
    {
        return Karyawan::query()
            ->when($scope['unit_id'], fn (Builder $q) => $q->where('unit_id', $scope['unit_id']));
    }

    private function kelasQuery(array $scope): Builder
    {
        return Kelas::query()
            ->when($scope['unit_id'], fn (Builder $q) => $q->where('unit_id', $scope['unit_id']))
            ->when($scope['tahun_ajaran_id'], fn (Builder $q) => $q->where('tahun_ajaran_id', $scope['tahun_ajaran_id']));
    }

    private function anggotaKelasAktifQuery(array $scope): Builder
    {
        return AnggotaKelas::query()
            ->where('status', 'aktif')
            ->whereHas('kelas', function (Builder $q) use ($scope) {
                $q->when($scope['unit_id'], fn (Builder $sub) => $sub->where('unit_id', $scope['unit_id']))
                    ->when($scope['tahun_ajaran_id'], fn (Builder $sub) => $sub->where('tahun_ajaran_id', $scope['tahun_ajaran_id']));
            });
    }

    private function bangunanQuery(array $scope): Builder
    {
        return Bangunan::query()
            ->when($scope['unit_id'], fn (Builder $q) => $q->where('unit_id', $scope['unit_id']));
    }

    private function ruangQuery(array $scope): Builder
    {
        return Ruang::query()
            ->when($scope['unit_id'], function (Builder $q) use ($scope) {
                $q->whereHas('bangunan', fn (Builder $sub) => $sub->where('unit_id', $scope['unit_id']));
            });
    }

    private function guruMapelQuery(array $scope): Builder
    {
        return GuruMapel::query()
            ->where('is_aktif', true)
            ->when($scope['tahun_ajaran_id'], fn (Builder $q) => $q->where('tahun_ajaran_id', $scope['tahun_ajaran_id']))
            ->whereHas('kelas', fn (Builder $q) => $q
                ->when($scope['unit_id'], fn (Builder $sub) => $sub->where('unit_id', $scope['unit_id']))
            );
    }

    private function jadwalQuery(array $scope): Builder
    {
        return JadwalPelajaran::query()
            ->where('is_aktif', true)
            ->when($scope['tahun_ajaran_id'], fn (Builder $q) => $q->where('tahun_ajaran_id', $scope['tahun_ajaran_id']))
            ->whereHas('kelas', fn (Builder $q) => $q
                ->when($scope['unit_id'], fn (Builder $sub) => $sub->where('unit_id', $scope['unit_id']))
            );
    }

    private function ekskulQuery(array $scope): Builder
    {
        $query = Ekstrakurikuler::query()
            ->where('is_aktif', true)
            ->when($scope['unit_id'], fn (Builder $q) => $q->where('unit_id', $scope['unit_id']));

        if ($scope['tahun_ajaran_id']) {
            $ta = TahunAjaran::with('unitKurikulum')->find($scope['tahun_ajaran_id']);
            if ($ta) {
                if ($scope['unit_id']) {
                    $kurId = $ta->resolveKurikulumIdForUnit((int) $scope['unit_id']);
                    if ($kurId) {
                        $query->where(function (Builder $sub) use ($kurId) {
                            $sub->whereHas('kurikulum', fn (Builder $kq) => $kq->where('kurikulum.id', $kurId))
                                ->orWhereDoesntHave('kurikulum');
                        });
                    }
                } else {
                    $overrideByUnit = $ta->unitKurikulum->pluck('kurikulum_id', 'unit_id');
                    $defaultKurId = $ta->kurikulum_id ? (int) $ta->kurikulum_id : null;

                    $query->where(function (Builder $outer) use ($overrideByUnit, $defaultKurId) {
                        $outer->whereDoesntHave('kurikulum');

                        foreach ($overrideByUnit as $uId => $kurId) {
                            $outer->orWhere(function (Builder $q) use ($uId, $kurId) {
                                $q->where('unit_id', (int) $uId)
                                    ->whereHas('kurikulum', fn (Builder $kq) => $kq->where('kurikulum.id', (int) $kurId));
                            });
                        }

                        if ($defaultKurId) {
                            $outer->orWhere(function (Builder $q) use ($overrideByUnit, $defaultKurId) {
                                if ($overrideByUnit->isNotEmpty()) {
                                    $q->whereNotIn('unit_id', $overrideByUnit->keys()->map(fn ($id) => (int) $id)->all());
                                }
                                $q->whereHas('kurikulum', fn (Builder $kq) => $kq->where('kurikulum.id', $defaultKurId));
                            });
                        }
                    });
                }
            }
        }

        return $query;
    }

    private function formatLabel(string $value): string
    {
        return ucwords(str_replace('_', ' ', $value));
    }
}
