<?php

namespace Database\Seeders;

use App\Models\AnggotaKelas;
use App\Models\GuruMapel;
use App\Models\JadwalPelajaran;
use App\Models\Karyawan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\OrangTua;
use App\Models\Ruang;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class AkademikPlottingSeeder extends Seeder
{
    private const MIN_TEACHERS_PER_UNIT = 6;

    private const WEEKLY_DAYS = [
        'senin',
        'selasa',
        'rabu',
        'kamis',
        'jumat',
        'sabtu',
    ];

    private const DAILY_SLOTS = [
        ['jam_ke' => 1, 'jam_mulai' => '07:00:00', 'jam_selesai' => '08:20:00'],
        ['jam_ke' => 2, 'jam_mulai' => '08:20:00', 'jam_selesai' => '09:40:00'],
        ['jam_ke' => 3, 'jam_mulai' => '10:00:00', 'jam_selesai' => '11:20:00'],
        ['jam_ke' => 4, 'jam_mulai' => '11:20:00', 'jam_selesai' => '12:40:00'],
        ['jam_ke' => 5, 'jam_mulai' => '13:15:00', 'jam_selesai' => '14:35:00'],
    ];

    private const TEACHER_TEMPLATES_BY_JENJANG = [
        'TPA' => [
            ['nama' => 'Budi Santoso, S.Pd.', 'jenis_kelamin' => 'L', 'pendidikan' => 'S1 Pendidikan'],
            ['nama' => 'Aisyah Rahma, S.Pd.', 'jenis_kelamin' => 'P', 'pendidikan' => 'S1 PAUD'],
            ['nama' => 'Fajar Pratama, S.Pd.', 'jenis_kelamin' => 'L', 'pendidikan' => 'S1 Pendidikan'],
            ['nama' => 'Lestari Putri, S.Pd.I.', 'jenis_kelamin' => 'P', 'pendidikan' => 'S1 Pendidikan Agama'],
            ['nama' => 'Rizky Maulana, S.Psi.', 'jenis_kelamin' => 'L', 'pendidikan' => 'S1 Psikologi'],
            ['nama' => 'Nadia Permata, S.Pd.', 'jenis_kelamin' => 'P', 'pendidikan' => 'S1 Pendidikan'],
        ],
        'PG' => [
            ['nama' => 'Dimas Saputra, S.Pd.', 'jenis_kelamin' => 'L', 'pendidikan' => 'S1 Pendidikan'],
            ['nama' => 'Fitria Handayani, S.Pd.', 'jenis_kelamin' => 'P', 'pendidikan' => 'S1 PAUD'],
            ['nama' => 'Arif Nugroho, S.Pd.', 'jenis_kelamin' => 'L', 'pendidikan' => 'S1 Pendidikan'],
            ['nama' => 'Salma Khairunnisa, S.Pd.I.', 'jenis_kelamin' => 'P', 'pendidikan' => 'S1 Pendidikan Agama'],
            ['nama' => 'Galih Prakoso, S.Sn.', 'jenis_kelamin' => 'L', 'pendidikan' => 'S1 Seni'],
            ['nama' => 'Wulan Sari, S.Pd.', 'jenis_kelamin' => 'P', 'pendidikan' => 'S1 PAUD'],
        ],
        'TK' => [
            ['nama' => 'Ilham Setiawan, S.Pd.', 'jenis_kelamin' => 'L', 'pendidikan' => 'S1 Pendidikan'],
            ['nama' => 'Ratna Kusuma, S.Pd.', 'jenis_kelamin' => 'P', 'pendidikan' => 'S1 PAUD'],
            ['nama' => 'Bagas Wibowo, S.Pd.', 'jenis_kelamin' => 'L', 'pendidikan' => 'S1 Pendidikan'],
            ['nama' => 'Hana Maharani, S.Pd.I.', 'jenis_kelamin' => 'P', 'pendidikan' => 'S1 Pendidikan Agama'],
            ['nama' => 'Taufik Hidayat, S.Or.', 'jenis_kelamin' => 'L', 'pendidikan' => 'S1 Olahraga'],
            ['nama' => 'Melati Anggraini, S.Pd.', 'jenis_kelamin' => 'P', 'pendidikan' => 'S1 PAUD'],
        ],
        'SD' => [
            ['nama' => 'Rahmat Hidayat, S.Pd.', 'jenis_kelamin' => 'L', 'pendidikan' => 'S1 PGSD'],
            ['nama' => 'Siti Maryam, S.Pd.', 'jenis_kelamin' => 'P', 'pendidikan' => 'S1 PGSD'],
            ['nama' => 'Ahmad Fauzan, M.Pd.', 'jenis_kelamin' => 'L', 'pendidikan' => 'S2 Pendidikan Dasar'],
            ['nama' => 'Nurul Azizah, S.Pd.I.', 'jenis_kelamin' => 'P', 'pendidikan' => 'S1 Pendidikan Agama'],
            ['nama' => 'Hendra Wijaya, S.Si.', 'jenis_kelamin' => 'L', 'pendidikan' => 'S1 Sains'],
            ['nama' => 'Dewi Kartika, S.Pd.', 'jenis_kelamin' => 'P', 'pendidikan' => 'S1 Bahasa Inggris'],
        ],
        'SMP' => [
            ['nama' => 'Agus Salim, M.Pd.', 'jenis_kelamin' => 'L', 'pendidikan' => 'S2 Pendidikan Matematika'],
            ['nama' => 'Indah Puspita, S.Pd.', 'jenis_kelamin' => 'P', 'pendidikan' => 'S1 Bahasa Indonesia'],
            ['nama' => 'Eko Prasetyo, S.Si.', 'jenis_kelamin' => 'L', 'pendidikan' => 'S1 Fisika'],
            ['nama' => 'Nisa Fadilah, S.Pd.I.', 'jenis_kelamin' => 'P', 'pendidikan' => 'S1 Pendidikan Agama'],
            ['nama' => 'Dodi Kurniawan, S.Kom.', 'jenis_kelamin' => 'L', 'pendidikan' => 'S1 Informatika'],
            ['nama' => 'Rina Oktaviani, S.Pd.', 'jenis_kelamin' => 'P', 'pendidikan' => 'S1 Pendidikan IPS'],
        ],
        'SMA' => [
            ['nama' => 'Dr. Bambang Hermanto, M.Pd.', 'jenis_kelamin' => 'L', 'pendidikan' => 'S3 Manajemen Pendidikan'],
            ['nama' => 'Yuniarti Larasati, M.Si.', 'jenis_kelamin' => 'P', 'pendidikan' => 'S2 Kimia'],
            ['nama' => 'Wahyu Ramadhan, M.Pd.', 'jenis_kelamin' => 'L', 'pendidikan' => 'S2 Bahasa Inggris'],
            ['nama' => 'Khadijah Amalia, M.Ag.', 'jenis_kelamin' => 'P', 'pendidikan' => 'S2 Studi Islam'],
            ['nama' => 'Reza Firmansyah, M.Kom.', 'jenis_kelamin' => 'L', 'pendidikan' => 'S2 Ilmu Komputer'],
            ['nama' => 'Kartini Puspitasari, M.E.', 'jenis_kelamin' => 'P', 'pendidikan' => 'S2 Ekonomi'],
        ],
    ];

    /** @var array<string, list<array{jam_mulai: string, jam_selesai: string, kelas_id: int, guru_id: int, ruang_id: ?int}>> */
    private array $occupiedByDay = [];

    public function run(): void
    {
        $activeTA = TahunAjaran::where('is_aktif', true)->first()
            ?? TahunAjaran::orderByDesc('tanggal_mulai')->first();

        if (!$activeTA) {
            return;
        }

        $this->loadExistingSchedules($activeTA);

        $units = Unit::where('is_aktif', true)->orderBy('id')->get();
        foreach ($units as $unit) {
            $teachers = $this->ensureUnitTeachers($unit, self::MIN_TEACHERS_PER_UNIT, $activeTA);

            $classes = Kelas::where('unit_id', $unit->id)
                ->where('tahun_ajaran_id', $activeTA->id)
                ->orderBy('tingkat')
                ->orderBy('kode_kelas')
                ->get();

            if ($classes->isEmpty()) {
                IncrementTwoSeeder::seedClassesForUnitAndYear($unit, $activeTA, $teachers);
                $classes = Kelas::where('unit_id', $unit->id)
                    ->where('tahun_ajaran_id', $activeTA->id)
                    ->orderBy('tingkat')
                    ->orderBy('kode_kelas')
                    ->get();
            }

            if ($classes->isEmpty()) {
                continue;
            }

            $this->seedAnggotaKelas($unit, $activeTA, $classes);

            $primaryAssignments = $this->seedGuruMapel($unit, $activeTA, $classes, $teachers);

            $this->seedJadwalPelajaran($unit, $activeTA, $classes, $primaryAssignments);
        }
    }

    protected function loadExistingSchedules(TahunAjaran $activeTA): void
    {
        $this->occupiedByDay = [];

        JadwalPelajaran::query()
            ->where('tahun_ajaran_id', $activeTA->id)
            ->where('is_aktif', true)
            ->get(['hari', 'jam_mulai', 'jam_selesai', 'kelas_id', 'guru_id', 'ruang_id'])
            ->each(function (JadwalPelajaran $row) {
                $this->occupiedByDay[$row->hari][] = [
                    'jam_mulai' => JadwalPelajaran::normalizeTime((string) $row->jam_mulai),
                    'jam_selesai' => JadwalPelajaran::normalizeTime((string) $row->jam_selesai),
                    'kelas_id' => (int) $row->kelas_id,
                    'guru_id' => (int) $row->guru_id,
                    'ruang_id' => $row->ruang_id ? (int) $row->ruang_id : null,
                ];
            });
    }

    /**
     * Memetakan seluruh siswa aktif unit ke rombel tahun ajaran aktif (1 siswa = 1 rombel aktif),
     * dan melengkapi kelas kosong agar setiap rombel memiliki anggota.
     */
    protected function seedAnggotaKelas(Unit $unit, TahunAjaran $activeTA, Collection $classes): void
    {
        $classIds = $classes->pluck('id')->all();

        $countsByClass = AnggotaKelas::query()
            ->selectRaw('kelas_id, COUNT(*) as total')
            ->where('tahun_ajaran_id', $activeTA->id)
            ->where('status', 'aktif')
            ->whereIn('kelas_id', $classIds)
            ->groupBy('kelas_id')
            ->pluck('total', 'kelas_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        $unplacedStudents = Siswa::query()
            ->where('unit_id', $unit->id)
            ->where('status', 'aktif')
            ->whereDoesntHave('anggotaKelas', fn ($q) => $q
                ->where('tahun_ajaran_id', $activeTA->id)
                ->where('status', 'aktif'))
            ->orderBy('id')
            ->get();

        foreach ($unplacedStudents as $student) {
            $targetClass = $this->pickLeastPopulatedClass($classes, $countsByClass);
            if (!$targetClass) {
                break;
            }

            $this->enrollStudentToClass($student, $targetClass, $activeTA);
            $countsByClass[$targetClass->id] = ($countsByClass[$targetClass->id] ?? 0) + 1;
        }

        // Pastikan tidak ada rombel aktif yang kosong jika jumlah siswa awal lebih sedikit dari jumlah rombel
        $orangTuaId = OrangTua::query()->value('id');
        foreach ($classes as $idx => $kelas) {
            if (($countsByClass[$kelas->id] ?? 0) > 0 || $kelas->kapasitas <= 0) {
                continue;
            }

            $student = $this->findOrCreateFallbackStudent($unit, $kelas, $activeTA, $idx + 1, $orangTuaId);
            $this->enrollStudentToClass($student, $kelas, $activeTA);
            $countsByClass[$kelas->id] = 1;
        }
    }

    protected function pickLeastPopulatedClass(Collection $classes, array $countsByClass): ?Kelas
    {
        $selected = null;
        $lowestCount = PHP_INT_MAX;

        foreach ($classes as $kelas) {
            $current = $countsByClass[$kelas->id] ?? 0;
            if ($current >= (int) $kelas->kapasitas) {
                continue;
            }

            if ($current < $lowestCount) {
                $lowestCount = $current;
                $selected = $kelas;
            }
        }

        return $selected;
    }

    protected function enrollStudentToClass(Siswa $student, Kelas $kelas, TahunAjaran $activeTA): void
    {
        AnggotaKelas::withTrashed()->updateOrCreate(
            [
                'siswa_id' => $student->id,
                'kelas_id' => $kelas->id,
                'tahun_ajaran_id' => $activeTA->id,
            ],
            [
                'tanggal_masuk' => $activeTA->tanggal_mulai?->format('Y-m-d') ?? now()->format('Y-m-d'),
                'status' => 'aktif',
                'keterangan' => 'Penempatan rombel ' . $activeTA->nama,
                'deleted_at' => null,
            ]
        );
    }

    protected function findOrCreateFallbackStudent(
        Unit $unit,
        Kelas $kelas,
        TahunAjaran $activeTA,
        int $sequence,
        ?int $orangTuaId
    ): Siswa {
        $seq = $sequence;
        do {
            $nisn = '0099' . sprintf('%02d%04d', $unit->id % 100, $seq % 10000);
            $existing = Siswa::withTrashed()->where('nisn', $nisn)->first();
            if ($existing && !$existing->trashed() && (int) $existing->unit_id === (int) $unit->id) {
                $alreadyActive = AnggotaKelas::where('siswa_id', $existing->id)
                    ->where('tahun_ajaran_id', $activeTA->id)
                    ->where('status', 'aktif')
                    ->exists();
                if (!$alreadyActive) {
                    return $existing;
                }
            }
            if (!$existing) {
                break;
            }
            $seq++;
        } while (true);

        $nik = $this->nextUniqueNumericValue(
            fn ($s) => '330299' . sprintf('%04d%06d', $unit->id % 10000, $s),
            fn ($val) => Siswa::withTrashed()->where('nik', $val)->exists(),
            $seq
        );

        $nis = $this->nextUniqueNumericValue(
            fn ($s) => 'RM' . sprintf('%02d%04d', $unit->id % 100, $s),
            fn ($val) => Siswa::withTrashed()->where('nis', $val)->exists(),
            $seq
        );

        $ageYears = match ($unit->jenjang) {
            'TPA' => 3,
            'PG' => 4,
            'TK' => 5,
            'SD' => min(13, max(7, (int) $kelas->tingkat + 6)),
            'SMP' => min(16, max(12, (int) $kelas->tingkat + 6)),
            'SMA' => min(18, max(15, (int) $kelas->tingkat + 6)),
            default => 10,
        };

        $angkatan = (int) ($activeTA->tanggal_mulai?->format('Y') ?? now()->year);

        return Siswa::create([
            'nisn' => $nisn,
            'nis' => $nis,
            'nik' => $nik,
            'nama_lengkap' => "Ananda Rombel {$kelas->tingkat}{$unit->kode_unit} {$seq}",
            'nama_panggilan' => "Ananda {$seq}",
            'jenis_kelamin' => $seq % 2 === 0 ? 'P' : 'L',
            'tempat_lahir' => 'Purwokerto',
            'tanggal_lahir' => now()->subYears($ageYears)->format('Y-m-d'),
            'agama' => 'Islam',
            'unit_id' => $unit->id,
            'orang_tua_id' => $orangTuaId,
            'no_hp' => null,
            'alamat' => 'Purwokerto, Jawa Tengah',
            'angkatan' => $angkatan,
            'status' => 'aktif',
        ]);
    }

    /**
     * Memastikan unit memiliki cukup guru aktif untuk plotting mapel dan jadwal bebas bentrok.
     */
    protected function ensureUnitTeachers(Unit $unit, int $minTeachers, TahunAjaran $activeTA): Collection
    {
        $teachers = Karyawan::query()
            ->where('unit_id', $unit->id)
            ->where('is_aktif', true)
            ->withRole('guru')
            ->orderBy('id')
            ->get();

        $kodeLower = strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', $unit->kode_unit));
        $unitKey = strtoupper((string) ($unit->jenjang ?: $unit->kode_unit));
        $fallbackGroups = array_values(self::TEACHER_TEMPLATES_BY_JENJANG);
        $templates = self::TEACHER_TEMPLATES_BY_JENJANG[$unitKey]
            ?? $fallbackGroups[((int) $unit->id) % count($fallbackGroups)];
        $slot = 1;

        while ($teachers->count() < $minTeachers) {
            $template = $templates[($slot - 1) % count($templates)];

            $nik = $this->nextUniqueNumericValue(
                fn ($s) => '330297' . sprintf('%04d%06d', $unit->id % 10000, $s),
                fn ($val) => Karyawan::withTrashed()->where('nik', $val)->exists(),
                $slot
            );
            $nip = $this->nextUniqueNumericValue(
                fn ($s) => '198801' . sprintf('%04d%04d', $unit->id % 10000, $s),
                fn ($val) => Karyawan::withTrashed()->where('nip', $val)->exists(),
                $slot
            );
            $nuptk = $this->nextUniqueNumericValue(
                fn ($s) => '887766' . sprintf('%04d%06d', $unit->id % 10000, $s),
                fn ($val) => Karyawan::withTrashed()->where('nuptk', $val)->exists(),
                $slot
            );
            $email = $this->nextUniqueNumericValue(
                fn ($s) => "guru.{$kodeLower}.{$s}@putraharapan.my.id",
                fn ($val) => Karyawan::withTrashed()->where('email', $val)->exists() || User::where('email', $val)->exists(),
                $slot
            );

            $teacher = Karyawan::create([
                'nip' => $nip,
                'nuptk' => $nuptk,
                'nik' => $nik,
                'nama' => $template['nama'],
                'jenis_kelamin' => $template['jenis_kelamin'],
                'tempat_lahir' => 'Purwokerto',
                'tanggal_lahir' => '1989-05-15',
                'unit_id' => $unit->id,
                'role' => 'guru',
                'status_kepegawaian' => 'tetap',
                'telepon' => '0812' . sprintf('%04d%04d', $unit->id % 10000, $slot % 10000),
                'email' => $email,
                'alamat' => 'Purwokerto, Jawa Tengah',
                'pendidikan_terakhir' => $template['pendidikan'],
                'tanggal_masuk' => $activeTA->tanggal_mulai?->format('Y-m-d') ?? '2020-07-01',
                'is_aktif' => true,
            ]);

            $teacher->syncRoles(['guru']);
            $teachers->push($teacher);
            $slot++;
        }

        return $teachers;
    }

    /**
     * Plotting guru pengampu setiap mata pelajaran di setiap rombel (termasuk contoh team teaching).
     *
     * @return array<int, list<GuruMapel>>
     */
    protected function seedGuruMapel(Unit $unit, TahunAjaran $activeTA, Collection $classes, Collection $teachers): array
    {
        $activeKurikulumId = $activeTA->resolveKurikulumIdForUnit($unit->id);

        $subjectsQuery = MataPelajaran::where('unit_id', $unit->id);
        if ($activeKurikulumId) {
            $kurikulumSubjects = (clone $subjectsQuery)
                ->whereHas('kurikulum', fn ($q) => $q->where('kurikulum.id', $activeKurikulumId))
                ->orderBy('id')
                ->get();
            $subjects = $kurikulumSubjects->isNotEmpty()
                ? $kurikulumSubjects
                : (clone $subjectsQuery)->orderBy('id')->get();
        } else {
            $subjects = $subjectsQuery->orderBy('id')->get();
        }

        if ($subjects->isEmpty() || $teachers->isEmpty()) {
            return [];
        }

        $primaryByKelas = [];
        $teacherCount = $teachers->count();

        foreach ($classes as $classIdx => $kelas) {
            $primaryByKelas[$kelas->id] = [];

            foreach ($subjects as $subjectIdx => $mapel) {
                $existingActive = GuruMapel::query()
                    ->where('kelas_id', $kelas->id)
                    ->where('mata_pelajaran_id', $mapel->id)
                    ->where('tahun_ajaran_id', $activeTA->id)
                    ->where('is_aktif', true)
                    ->orderBy('id')
                    ->get();

                if ($existingActive->isNotEmpty()) {
                    $primaryAssignment = $existingActive->first();
                    $primaryIdx = $teachers->search(fn (Karyawan $t) => (int) $t->id === (int) $primaryAssignment->guru_id);
                    if ($primaryIdx === false) {
                        $primaryIdx = ($classIdx + $subjectIdx) % $teacherCount;
                    }
                } else {
                    $primaryIdx = ($classIdx + $subjectIdx) % $teacherCount;
                    $primaryTeacher = $teachers[$primaryIdx];

                    $primaryAssignment = GuruMapel::withTrashed()->updateOrCreate(
                        [
                            'kelas_id' => $kelas->id,
                            'mata_pelajaran_id' => $mapel->id,
                            'guru_id' => $primaryTeacher->id,
                            'tahun_ajaran_id' => $activeTA->id,
                        ],
                        [
                            'is_aktif' => true,
                            'keterangan' => 'Pengampu utama semester ' . ucfirst((string) $activeTA->semester),
                            'deleted_at' => null,
                        ]
                    );
                }

                $primaryByKelas[$kelas->id][] = $primaryAssignment;

                // Beri 1 contoh team teaching pada kelas pertama tiap unit untuk mapel terakhir (misal Tahfidz)
                if ($classIdx === 0 && $subjectIdx === $subjects->count() - 1 && $teacherCount > 1 && $existingActive->count() < 2) {
                    $coTeacher = $teachers[($primaryIdx + 1) % $teacherCount];
                    if ((int) $coTeacher->id !== (int) $primaryAssignment->guru_id) {
                        GuruMapel::withTrashed()->updateOrCreate(
                            [
                                'kelas_id' => $kelas->id,
                                'mata_pelajaran_id' => $mapel->id,
                                'guru_id' => $coTeacher->id,
                                'tahun_ajaran_id' => $activeTA->id,
                            ],
                            [
                                'is_aktif' => true,
                                'keterangan' => 'Team teaching / pendamping mapel',
                                'deleted_at' => null,
                            ]
                        );
                    }
                }
            }
        }

        return $primaryByKelas;
    }

    /**
     * Menyusun jadwal pelajaran mingguan per rombel tanpa bentrok kelas, guru, maupun ruang.
     *
     * @param array<int, list<GuruMapel>> $primaryAssignmentsByKelas
     */
    protected function seedJadwalPelajaran(
        Unit $unit,
        TahunAjaran $activeTA,
        Collection $classes,
        array $primaryAssignmentsByKelas
    ): void {
        $weeklySlots = $this->buildWeeklySlots();
        $totalSlots = count($weeklySlots);
        if ($totalSlots === 0) {
            return;
        }

        $rooms = Ruang::query()
            ->whereHas('bangunan', fn ($q) => $q->where('unit_id', $unit->id))
            ->where('kondisi', '!=', 'rusak_berat')
            ->orderByRaw("CASE fungsi WHEN 'kelas' THEN 0 WHEN 'laboratorium' THEN 1 WHEN 'ibadah' THEN 2 ELSE 3 END")
            ->orderBy('id')
            ->get();

        $existingAssignmentKeys = JadwalPelajaran::query()
            ->where('tahun_ajaran_id', $activeTA->id)
            ->where('is_aktif', true)
            ->whereIn('kelas_id', $classes->pluck('id'))
            ->get(['kelas_id', 'mata_pelajaran_id', 'guru_id'])
            ->mapWithKeys(fn (JadwalPelajaran $j) => ["{$j->kelas_id}-{$j->mata_pelajaran_id}-{$j->guru_id}" => true])
            ->all();

        foreach ($classes as $classIdx => $kelas) {
            $assignments = $primaryAssignmentsByKelas[$kelas->id] ?? [];

            foreach ($assignments as $subjectIdx => $assignment) {
                $pairKey = "{$kelas->id}-{$assignment->mata_pelajaran_id}-{$assignment->guru_id}";
                if (isset($existingAssignmentKeys[$pairKey])) {
                    continue;
                }

                $startOffset = ($classIdx * 3 + $subjectIdx) % $totalSlots;

                for ($attempt = 0; $attempt < $totalSlots; $attempt++) {
                    $candidate = $weeklySlots[($startOffset + $attempt) % $totalSlots];
                    $hari = $candidate['hari'];
                    $jamMulai = $candidate['jam_mulai'];
                    $jamSelesai = $candidate['jam_selesai'];

                    if ($this->hasClassOrTeacherOverlap($hari, $jamMulai, $jamSelesai, (int) $kelas->id, (int) $assignment->guru_id)) {
                        continue;
                    }

                    $ruangId = $this->pickFreeRoomId($rooms, $hari, $jamMulai, $jamSelesai, $classIdx);

                    JadwalPelajaran::create([
                        'kelas_id' => $kelas->id,
                        'tahun_ajaran_id' => $activeTA->id,
                        'mata_pelajaran_id' => $assignment->mata_pelajaran_id,
                        'guru_id' => $assignment->guru_id,
                        'guru_mapel_id' => $assignment->id,
                        'ruang_id' => $ruangId,
                        'hari' => $hari,
                        'jam_ke' => $candidate['jam_ke'],
                        'jam_mulai' => $jamMulai,
                        'jam_selesai' => $jamSelesai,
                        'is_aktif' => true,
                        'keterangan' => 'Jadwal induk reguler',
                    ]);

                    $this->occupiedByDay[$hari][] = [
                        'jam_mulai' => $jamMulai,
                        'jam_selesai' => $jamSelesai,
                        'kelas_id' => (int) $kelas->id,
                        'guru_id' => (int) $assignment->guru_id,
                        'ruang_id' => $ruangId,
                    ];
                    $existingAssignmentKeys[$pairKey] = true;
                    break;
                }
            }
        }
    }

    /**
     * @return list<array{hari: string, jam_ke: int, jam_mulai: string, jam_selesai: string}>
     */
    protected function buildWeeklySlots(): array
    {
        $slots = [];
        foreach (self::WEEKLY_DAYS as $hari) {
            foreach (self::DAILY_SLOTS as $slot) {
                if ($hari === 'jumat' && $slot['jam_ke'] > 3) {
                    continue;
                }
                $slots[] = [
                    'hari' => $hari,
                    'jam_ke' => $slot['jam_ke'],
                    'jam_mulai' => $slot['jam_mulai'],
                    'jam_selesai' => $slot['jam_selesai'],
                ];
            }
        }

        return $slots;
    }

    protected function hasClassOrTeacherOverlap(
        string $hari,
        string $jamMulai,
        string $jamSelesai,
        int $kelasId,
        int $guruId
    ): bool {
        foreach ($this->occupiedByDay[$hari] ?? [] as $entry) {
            if ($entry['jam_mulai'] < $jamSelesai && $entry['jam_selesai'] > $jamMulai) {
                if ($entry['kelas_id'] === $kelasId || $entry['guru_id'] === $guruId) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function pickFreeRoomId(
        Collection $rooms,
        string $hari,
        string $jamMulai,
        string $jamSelesai,
        int $classIdx
    ): ?int {
        $count = $rooms->count();
        if ($count === 0) {
            return null;
        }

        $entries = $this->occupiedByDay[$hari] ?? [];
        for ($i = 0; $i < $count; $i++) {
            $room = $rooms[($classIdx + $i) % $count];
            $roomId = (int) $room->id;
            $inUse = false;

            foreach ($entries as $entry) {
                if (
                    $entry['ruang_id'] === $roomId &&
                    $entry['jam_mulai'] < $jamSelesai &&
                    $entry['jam_selesai'] > $jamMulai
                ) {
                    $inUse = true;
                    break;
                }
            }

            if (!$inUse) {
                return $roomId;
            }
        }

        return null;
    }

    protected function nextUniqueNumericValue(callable $formatter, callable $exists, int $start = 1): string
    {
        $seq = $start;
        do {
            $candidate = $formatter($seq);
            if (!$exists($candidate)) {
                return $candidate;
            }
            $seq++;
        } while (true);
    }
}
