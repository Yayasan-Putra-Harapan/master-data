<?php

namespace Database\Seeders;

use App\Models\AnggotaKelas;
use App\Models\Ekstrakurikuler;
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
use Database\Seeders\Support\BanyumasRealisticData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class AkademikPlottingSeeder extends Seeder
{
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

    /** @var array<string, list<array{jam_mulai: string, jam_selesai: string, kelas_id: ?int, guru_id: int, ruang_id: ?int}>> */
    private array $occupiedByDay = [];

    public function run(): void
    {
        $activeTA = TahunAjaran::where('is_aktif', true)->first()
            ?? TahunAjaran::orderByDesc('tanggal_mulai')->first();

        if (! $activeTA) {
            return;
        }

        $this->loadExistingSchedules($activeTA);

        $units = Unit::where('is_aktif', true)->orderBy('id')->get();
        foreach ($units as $unit) {
            $teachers = Karyawan::query()
                ->where('unit_id', $unit->id)
                ->where('is_aktif', true)
                ->withRole('guru')
                ->orderBy('id')
                ->get();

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

            if ($classes->isEmpty() || $teachers->isEmpty()) {
                continue;
            }

            $this->seedAnggotaKelas($unit, $activeTA, $classes);

            // Plotting 1 guru per mata pelajaran per kelas (tanpa team teaching)
            $primaryAssignments = $this->seedGuruMapel($unit, $activeTA, $classes, $teachers);

            // Jadwal Pelajaran terdistribusi merata Senin-Sabtu bebas bentrok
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

        Ekstrakurikuler::query()
            ->where('is_aktif', true)
            ->whereNotNull('hari')
            ->whereNotNull('jam_mulai')
            ->whereNotNull('jam_selesai')
            ->get(['hari', 'jam_mulai', 'jam_selesai', 'pembina_id', 'ruang_id'])
            ->each(function (Ekstrakurikuler $row) {
                if ($row->pembina_id || $row->ruang_id) {
                    $this->occupiedByDay[$row->hari][] = [
                        'jam_mulai' => JadwalPelajaran::normalizeTime((string) $row->jam_mulai),
                        'jam_selesai' => JadwalPelajaran::normalizeTime((string) $row->jam_selesai),
                        'kelas_id' => null,
                        'guru_id' => $row->pembina_id ? (int) $row->pembina_id : 0,
                        'ruang_id' => $row->ruang_id ? (int) $row->ruang_id : null,
                    ];
                }
            });
    }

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
            if (! $targetClass) {
                break;
            }

            $this->enrollStudentToClass($student, $targetClass, $activeTA);
            $countsByClass[$targetClass->id] = ($countsByClass[$targetClass->id] ?? 0) + 1;
        }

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
            if ($existing && ! $existing->trashed() && (int) $existing->unit_id === (int) $unit->id) {
                $alreadyActive = AnggotaKelas::where('siswa_id', $existing->id)
                    ->where('tahun_ajaran_id', $activeTA->id)
                    ->where('status', 'aktif')
                    ->exists();
                if (! $alreadyActive) {
                    return $existing;
                }
            }
            if (! $existing) {
                break;
            }
            $seq++;
        } while (true);

        $gender = $seq % 2 === 0 ? 'P' : 'L';
        $name = BanyumasRealisticData::studentName($seq + 900, $gender);

        $ageYears = match ($unit->jenjang) {
            'TPA' => 3,
            'PG' => 4,
            'TK' => 5,
            'SD' => min(12, max(7, (int) $kelas->tingkat + 6)),
            'SMP' => min(15, max(13, (int) $kelas->tingkat + 6)),
            'SMA' => min(18, max(16, (int) $kelas->tingkat + 6)),
            default => 10,
        };

        $birthDate = now()->subYears($ageYears)->format('Y-m-d');
        $angkatan = (int) ($activeTA->tanggal_mulai?->format('Y') ?? now()->year);

        return Siswa::create([
            'nisn' => $nisn,
            'nis' => $this->nextUniqueNumericValue(
                fn ($s) => 'RM' . sprintf('%02d%04d', $unit->id % 100, $s),
                fn ($val) => Siswa::withTrashed()->where('nis', $val)->exists(),
                $seq
            ),
            'nik' => $this->nextUniqueNumericValue(
                fn ($s) => BanyumasRealisticData::banyumasNik($birthDate, $gender, $s + 7000, $s),
                fn ($val) => Siswa::withTrashed()->where('nik', $val)->exists(),
                $seq
            ),
            'nama_lengkap' => $name['full'],
            'nama_panggilan' => $name['nickname'],
            'jenis_kelamin' => $gender,
            'tempat_lahir' => BanyumasRealisticData::banyumasBirthplace($seq),
            'tanggal_lahir' => $birthDate,
            'agama' => 'Islam',
            'unit_id' => $unit->id,
            'orang_tua_id' => $orangTuaId,
            'no_hp' => null,
            'alamat' => BanyumasRealisticData::banyumasAddress($seq),
            'angkatan' => $angkatan,
            'status' => 'aktif',
            'is_boarding' => false,
        ]);
    }

    /**
     * Memetakan tepat 1 guru pengampu per (kelas, mata_pelajaran) tanpa team teaching.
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
                    ->first();

                if ($existingActive) {
                    $primaryByKelas[$kelas->id][] = $existingActive;
                    continue;
                }

                // Distribusikan beban mapel ke seluruh guru unit secara merata (1 guru pengampu per mapel/rombel).
                $teacherIdx = ($subjectIdx + ($classIdx * 3)) % $teacherCount;
                $primaryTeacher = $teachers[$teacherIdx];

                $primaryAssignment = GuruMapel::withTrashed()->updateOrCreate(
                    [
                        'kelas_id' => $kelas->id,
                        'mata_pelajaran_id' => $mapel->id,
                        'tahun_ajaran_id' => $activeTA->id,
                        'guru_id' => $primaryTeacher->id,
                    ],
                    [
                        'is_aktif' => true,
                        'keterangan' => 'Pengampu utama semester ' . ucfirst((string) $activeTA->semester),
                        'deleted_at' => null,
                    ]
                );

                $primaryByKelas[$kelas->id][] = $primaryAssignment;
            }
        }

        return $primaryByKelas;
    }

    /**
     * Menyusun jadwal pelajaran Senin-Sabtu bebas bentrok untuk seluruh rombel aktif.
     *
     * @param  array<int, list<GuruMapel>>  $primaryAssignmentsByKelas
     */
    protected function seedJadwalPelajaran(
        Unit $unit,
        TahunAjaran $activeTA,
        Collection $classes,
        array $primaryAssignmentsByKelas
    ): void {
        // TPA berbagi Gedung Terpadu PAUD milik PG -> ruang_id dikosongkan agar konsisten dengan unitnya.
        $rooms = $unit->jenjang === 'TPA'
            ? collect()
            : Ruang::whereHas('bangunan', fn ($q) => $q->where('unit_id', $unit->id))
                ->whereIn('fungsi', ['kelas', 'laboratorium', 'aula', 'ibadah', 'perpustakaan'])
                ->orderByRaw("CASE WHEN fungsi = 'kelas' THEN 0 ELSE 1 END")
                ->orderBy('id')
                ->get();

        $slots = $this->buildBalancedWeeklySlots();
        $slotCount = count($slots);

        foreach ($classes as $classIdx => $kelas) {
            $assignments = $primaryAssignmentsByKelas[$kelas->id] ?? [];
            $existingIds = JadwalPelajaran::query()
                ->where('kelas_id', $kelas->id)
                ->where('tahun_ajaran_id', $activeTA->id)
                ->where('is_aktif', true)
                ->get(['mata_pelajaran_id', 'guru_id'])
                ->mapWithKeys(fn ($j) => ["{$j->mata_pelajaran_id}:{$j->guru_id}" => true])
                ->all();

            foreach ($assignments as $subjectOffset => $assignment) {
                $pairKey = "{$assignment->mata_pelajaran_id}:{$assignment->guru_id}";
                if (isset($existingIds[$pairKey])) {
                    continue;
                }

                for ($attempt = 0; $attempt < $slotCount; $attempt++) {
                    $candidate = $slots[($attempt + ($classIdx * 5) + $subjectOffset) % $slotCount];
                    $hari = $candidate['hari'];
                    $jamMulai = $candidate['jam_mulai'];
                    $jamSelesai = $candidate['jam_selesai'];

                    if ($this->hasClassOrTeacherOverlap($hari, $jamMulai, $jamSelesai, (int) $kelas->id, (int) $assignment->guru_id)) {
                        continue;
                    }

                    $ruangId = $this->pickFreeRoomId($rooms, $hari, $jamMulai, $jamSelesai, $classIdx);
                    if ($rooms->isNotEmpty() && $ruangId === null) {
                        continue;
                    }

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
                        'keterangan' => 'Jadwal reguler Senin-Sabtu',
                    ]);

                    $this->occupiedByDay[$hari][] = [
                        'jam_mulai' => $jamMulai,
                        'jam_selesai' => $jamSelesai,
                        'kelas_id' => (int) $kelas->id,
                        'guru_id' => (int) $assignment->guru_id,
                        'ruang_id' => $ruangId,
                    ];
                    $existingIds[$pairKey] = true;
                    break;
                }
            }
        }
    }

    /**
     * Round-robin hari (Senin-Sabtu) per jam pelajaran agar distribusi tiap rombel merata sampai Sabtu.
     *
     * @return list<array{hari: string, jam_ke: int, jam_mulai: string, jam_selesai: string}>
     */
    protected function buildBalancedWeeklySlots(): array
    {
        $slots = [];
        foreach (self::DAILY_SLOTS as $slot) {
            foreach (self::WEEKLY_DAYS as $hari) {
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
                if ($entry['kelas_id'] === $kelasId || ($guruId > 0 && $entry['guru_id'] === $guruId)) {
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

        for ($offset = 0; $offset < $count; $offset++) {
            $room = $rooms[($classIdx + $offset) % $count];
            $busy = false;

            foreach ($this->occupiedByDay[$hari] ?? [] as $entry) {
                if ($entry['ruang_id'] !== null && (int) $entry['ruang_id'] === (int) $room->id) {
                    if ($entry['jam_mulai'] < $jamSelesai && $entry['jam_selesai'] > $jamMulai) {
                        $busy = true;
                        break;
                    }
                }
            }

            if (! $busy) {
                return (int) $room->id;
            }
        }

        return null;
    }

    protected function nextUniqueNumericValue(callable $generator, callable $existsCheck, int &$seed): string
    {
        do {
            $candidate = $generator($seed);
            $seed++;
        } while ($existsCheck($candidate));

        return $candidate;
    }
}
