<?php

namespace App\Console\Commands;

use App\Models\Bangunan;
use App\Models\GuruMapel;
use App\Models\Karyawan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\OrangTua;
use App\Models\TahunAjaran;
use App\Models\Unit;
use Faker\Factory as FakerFactory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class GenerateDummyEvaluasiCommand extends Command
{
    protected $signature = 'data-quality:generate-dummy-csv
                            {--rows=500 : Total baris untuk dataset utama Siswa (kelipatan 10 disarankan)}
                            {--module-rows=50 : Total baris untuk masing-masing 11 modul CSV pendamping}
                            {--seed=2026 : Seed Faker untuk reproduktibilitas}
                            {--output=storage/app/evaluasi-dummy : Direktori tujuan penyimpanan CSV}';

    protected $description = 'Membangkitkan berkas CSV simulasi berbasis Faker (id_ID) beserta Data Dirt Injection lintas 5 dimensi ISO/IEC 25012 untuk audit pra-impor di Backoffice MDM.';

    public function handle(): int
    {
        $totalSiswaRows = max(10, (int) $this->option('rows'));
        $moduleRows = max(10, (int) $this->option('module-rows'));
        $seed = (int) $this->option('seed');
        $outputArg = (string) $this->option('output');
        $outputDir = str_starts_with($outputArg, DIRECTORY_SEPARATOR) || preg_match('/^[A-Za-z]:\\\\/', $outputArg)
            ? $outputArg
            : base_path($outputArg);

        File::ensureDirectoryExists($outputDir);

        $faker = FakerFactory::create('id_ID');
        $faker->seed($seed);

        $units = collect();
        $activeTaCode = 'TA-2026/2027-GANJIL';
        $bangunanCode = 'GDG-SD-A';
        $kelasObj = null;
        $guruObj = null;
        $mapelCode = 'PAI-SD';
        $dbAvailable = false;

        try {
            $units = Unit::where('is_aktif', true)->get();
            if ($units->isNotEmpty()) {
                $dbAvailable = true;
            }
            $activeTaCode = TahunAjaran::where('is_aktif', true)->value('kode')
                ?? TahunAjaran::value('kode')
                ?? $activeTaCode;
            $bangunanCode = Bangunan::value('kode_bangunan') ?? $bangunanCode;
            $kelasObj = Kelas::with('unit')->first();
            $guruObj = Karyawan::where('is_aktif', true)
                ->when($kelasObj, fn ($q) => $q->where('unit_id', $kelasObj->unit_id))
                ->withRole('guru')
                ->first();
            if ($kelasObj) {
                $mapelCode = MataPelajaran::where('unit_id', $kelasObj->unit_id)->value('kode_mapel')
                    ?? ('PAI-'.($units->first()->kode_unit ?? 'SD'));
            }
        } catch (\Throwable) {
            $this->warn('Koneksi database tidak aktif; memakai kode referensi seeder standar (TPA..SMA).');
        }

        if ($units->isEmpty()) {
            $units = collect([
                (object) ['kode_unit' => 'TPA', 'jenjang' => 'TPA'],
                (object) ['kode_unit' => 'PG', 'jenjang' => 'PG'],
                (object) ['kode_unit' => 'TK', 'jenjang' => 'TK'],
                (object) ['kode_unit' => 'SD', 'jenjang' => 'SD'],
                (object) ['kode_unit' => 'SMP', 'jenjang' => 'SMP'],
                (object) ['kode_unit' => 'SMA', 'jenjang' => 'SMA'],
            ]);
        }
        $unitList = $units->values()->all();
        $defaultUnitCode = $unitList[0]->kode_unit;

        if (! $kelasObj) {
            $mapelCode = "PAI-{$defaultUnitCode}";
        }

        $summary = [];
        $summary[] = $this->generateSiswaCsv($outputDir.'/01_siswa_uji.csv', $faker, $unitList, $totalSiswaRows);
        $summary[] = $this->generateOrangTuaCsv($outputDir.'/02_orang_tua_uji.csv', $faker, $moduleRows);
        $summary[] = $this->generateKaryawanCsv($outputDir.'/03_guru_uji.csv', $faker, $unitList, $moduleRows, forceGuru: true);
        $summary[] = $this->generateKaryawanCsv($outputDir.'/04_karyawan_uji.csv', $faker, $unitList, $moduleRows, forceGuru: false);
        $summary[] = $this->generateAlumniCsv($outputDir.'/05_alumni_uji.csv', $faker, $unitList, $moduleRows);
        $summary[] = $this->generateKelasCsv($outputDir.'/06_kelas_uji.csv', $faker, $unitList, $activeTaCode, $moduleRows);
        $summary[] = $this->generateMataPelajaranCsv($outputDir.'/07_mata_pelajaran_uji.csv', $faker, $unitList, $moduleRows);
        $summary[] = $this->generateBangunanCsv($outputDir.'/08_bangunan_uji.csv', $faker, $unitList, $moduleRows);
        $summary[] = $this->generateRuangCsv($outputDir.'/09_ruang_uji.csv', $faker, $bangunanCode, $moduleRows);
        $summary[] = $this->generateEkstrakurikulerCsv($outputDir.'/10_ekstrakurikuler_uji.csv', $faker, $unitList, $moduleRows);
        $summary[] = $this->generateVendorCsv($outputDir.'/11_vendor_uji.csv', $faker, $moduleRows);
        $guruMapelCleanPairs = $dbAvailable
            ? $this->resolveGuruMapelCleanPairs(max(5, $moduleRows), $kelasObj?->kode_kelas ?? 'KLS-SD-1A-2026-GAN', $mapelCode, $guruObj?->nip ?: ($guruObj?->nik ?? '19880101001'))
            : [[$kelasObj?->kode_kelas ?? 'KLS-SD-1A-2026-GAN', $mapelCode, $guruObj?->nip ?: ($guruObj?->nik ?? '19880101001')]];
        $summary[] = $this->generateGuruMapelCsv(
            $outputDir.'/12_guru_mapel_uji.csv',
            $guruMapelCleanPairs,
            min(20, $moduleRows)
        );

        $this->info("Berhasil membangkitkan 12 berkas CSV simulasi Faker (id_ID) + Data Dirt Injection di: {$outputDir}");
        $this->table(
            ['Berkas', 'Total', 'Bersih', 'Cacat', 'Persen Bersih', 'Persen Cacat'],
            array_map(fn (array $s) => [
                basename($s['path']),
                $s['total'],
                $s['clean'],
                $s['dirty'],
                $s['clean_pct'].'%',
                $s['dirty_pct'].'%',
            ], $summary)
        );

        return self::SUCCESS;
    }

    private function generateSiswaCsv(string $path, \Faker\Generator $faker, array $units, int $totalRows): array
    {
        $headers = [
            'nisn', 'nis', 'nik', 'nama_lengkap', 'nama_panggilan', 'jenis_kelamin',
            'tempat_lahir', 'tanggal_lahir', 'agama', 'kode_unit', 'is_boarding', 'no_hp', 'alamat', 'angkatan', 'status',
        ];

        $dirtyPerDim = (int) floor($totalRows * 0.10); // 10% per dimensi = 50% cacat, 50% bersih
        $cleanCount = $totalRows - ($dirtyPerDim * 5);
        $rows = [];
        $usedNisn = [];

        $makeValidDob = function (string $jenjang): string {
            [$min, $max] = Unit::studentAgeRange($jenjang);
            $safeAge = (int) floor(($min + $max) / 2);

            return now()->subYears($safeAge)->subDays(30)->format('Y-m-d');
        };

        $makeCleanRow = function (int $idx) use ($faker, $units, $makeValidDob, &$usedNisn): array {
            $unit = $units[$idx % count($units)];
            $gender = $idx % 2 === 0 ? 'L' : 'P';
            $first = $faker->firstName($gender === 'L' ? 'male' : 'female');
            $last = $faker->lastName();
            $nisn = sprintf('009%07d', 100000 + $idx);
            $usedNisn[] = $nisn;
            $isBoarding = in_array($unit->jenjang, ['SMP', 'SMA'], true) && $idx % 3 === 0 ? '1' : '0';

            return [
                $nisn,
                sprintf('2026%04d', 1000 + $idx),
                sprintf('330201%010d', 1000000 + $idx),
                "{$first} {$last}",
                $first,
                $gender,
                $faker->city(),
                $makeValidDob($unit->jenjang),
                'Islam',
                $unit->kode_unit,
                $isBoarding,
                '0812'.sprintf('%08d', 1000000 + $idx),
                $faker->streetAddress().', Purwokerto',
                '2026',
                'aktif',
            ];
        };

        $seq = 1;
        for ($i = 0; $i < $cleanCount; $i++) {
            $rows[] = $makeCleanRow($seq++);
        }

        // 1. Completeness: kosong nama_lengkap / alamat
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[3] = ''; // nama_lengkap kosong
            $rows[] = $r;
        }

        // 2. Uniqueness: duplikat NISN dari baris bersih
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[0] = $usedNisn[$i % count($usedNisn)]; // duplikat NISN
            $rows[] = $r;
        }

        // 3. Consistency: kode_unit fiktif tidak ada di master unit
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[9] = 'UNIT-FIKTIF-99';
            $rows[] = $r;
        }

        // 4. Validity: NISN bukan 10 digit / format salah (masing-masing tetap unik agar hanya menguji Validity)
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[0] = sprintf('%05d', 10000 + $i); // hanya 5 digit, unik
            $rows[] = $r;
        }

        // 5. Accuracy: usia tidak logis untuk jenjang terkait (mis. usia 29 tahun untuk siswa aktif)
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[7] = now()->subYears(29)->format('Y-m-d');
            $rows[] = $r;
        }

        return $this->writeCsv($path, $headers, $rows, $cleanCount, $dirtyPerDim * 5);
    }

    private function generateOrangTuaCsv(string $path, \Faker\Generator $faker, int $totalRows): array
    {
        $headers = [
            'no_kk', 'nama_ayah', 'nik_ayah', 'pekerjaan_ayah', 'penghasilan_ayah',
            'nama_ibu', 'nik_ibu', 'pekerjaan_ibu', 'penghasilan_ibu',
            'nama_wali', 'nik_wali', 'hubungan_wali', 'telepon', 'email', 'alamat', 'username',
        ];

        $dirtyPerDim = (int) floor($totalRows / 10);
        $cleanCount = $totalRows - ($dirtyPerDim * 5);
        $rows = [];
        $usedEmails = [];
        $options = OrangTua::PENGHASILAN_OPTIONS;

        $makeCleanRow = function (int $idx) use ($faker, $options, &$usedEmails): array {
            $email = "ortu.uji.{$idx}@putraharapan.my.id";
            $usedEmails[] = $email;

            return [
                sprintf('330201%010d', 2000000 + $idx),
                $faker->name('male'),
                sprintf('330201%010d', 3000000 + $idx),
                'Wiraswasta',
                $options[$idx % count($options)],
                $faker->name('female'),
                sprintf('330201%010d', 4000000 + $idx),
                'Ibu Rumah Tangga',
                $options[($idx + 1) % count($options)],
                '',
                '',
                '',
                '0813'.sprintf('%08d', 2000000 + $idx),
                $email,
                $faker->streetAddress().', Banyumas',
                '',
            ];
        };

        $seq = 1;
        for ($i = 0; $i < $cleanCount; $i++) {
            $rows[] = $makeCleanRow($seq++);
        }
        // Completeness: alamat kosong
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[14] = '';
            $rows[] = $r;
        }
        // Uniqueness: duplikat email
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[13] = $usedEmails[$i % count($usedEmails)];
            $rows[] = $r;
        }
        // Consistency: nik_ayah diisi tetapi nama_ayah dikosongkan
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[1] = '';
            $rows[] = $r;
        }
        // Validity: nik_ayah tidak 16 digit
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[2] = '330201';
            $rows[] = $r;
        }
        // Accuracy: penghasilan teks bebas di luar rentang Dapodik
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[4] = 'Rp 4.500.000 bebas';
            $rows[] = $r;
        }

        return $this->writeCsv($path, $headers, $rows, $cleanCount, $dirtyPerDim * 5);
    }

    private function generateKaryawanCsv(string $path, \Faker\Generator $faker, array $units, int $totalRows, bool $forceGuru): array
    {
        $headers = $forceGuru
            ? ['nik', 'nip', 'nuptk', 'nama', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'kode_unit', 'roles', 'status_kepegawaian', 'telepon', 'email', 'pendidikan_terakhir', 'tanggal_masuk', 'alamat']
            : ['nik', 'nip', 'nuptk', 'nama', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'kode_unit', 'role', 'roles', 'status_kepegawaian', 'telepon', 'email', 'pendidikan_terakhir', 'tanggal_masuk', 'alamat'];

        $dirtyPerDim = (int) floor($totalRows / 10);
        $cleanCount = $totalRows - ($dirtyPerDim * 5);
        $rows = [];
        $usedNik = [];
        $tag = $forceGuru ? 'guru' : 'staf';

        $makeCleanRow = function (int $idx) use ($faker, $units, $forceGuru, $tag, &$usedNik): array {
            $unit = $units[$idx % count($units)];
            $gender = $idx % 2 === 0 ? 'L' : 'P';
            $nikPrefix = $forceGuru ? '330210' : '330220';
            $nik = $nikPrefix.sprintf('%010d', 100000 + $idx);
            $usedNik[] = $nik;

            if ($forceGuru) {
                return [
                    $nik,
                    sprintf('1985%014d', 1000 + $idx),
                    sprintf('123456%010d', 100000 + $idx),
                    $faker->name($gender === 'L' ? 'male' : 'female').', S.Pd.',
                    $gender,
                    $faker->city(),
                    '1988-05-12',
                    $unit->kode_unit,
                    'guru',
                    'tetap',
                    '0815'.sprintf('%08d', 3000000 + $idx),
                    "{$tag}.uji.{$idx}@putraharapan.my.id",
                    'S1 Pendidikan',
                    '2020-07-01',
                    $faker->streetAddress(),
                ];
            }

            $role = ['staf', 'pustakawan', 'musyrif'][$idx % 3];

            return [
                $nik,
                sprintf('1990%014d', 1000 + $idx),
                '',
                $faker->name($gender === 'L' ? 'male' : 'female'),
                $gender,
                $faker->city(),
                '1991-08-20',
                $unit->kode_unit,
                $role,
                $role,
                'tetap',
                '0816'.sprintf('%08d', 4000000 + $idx),
                "{$tag}.uji.{$idx}@putraharapan.my.id",
                'S1 Administrasi',
                '2021-01-10',
                $faker->streetAddress(),
            ];
        };

        $namaCol = 3;
        $dobCol = 6;
        $unitCol = 7;

        $seq = 1;
        for ($i = 0; $i < $cleanCount; $i++) {
            $rows[] = $makeCleanRow($seq++);
        }
        // Completeness: nama kosong
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[$namaCol] = '';
            $rows[] = $r;
        }
        // Uniqueness: duplikat NIK
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[0] = $usedNik[$i % count($usedNik)];
            $rows[] = $r;
        }
        // Consistency: kode_unit fiktif
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[$unitCol] = 'UNIT-FIKTIF';
            $rows[] = $r;
        }
        // Validity: NIK bukan 16 digit (tetap unik per baris)
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[0] = sprintf('3302%04d', 1000 + $i);
            $rows[] = $r;
        }
        // Accuracy: usia di bawah 17 tahun
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[$dobCol] = now()->subYears(12)->format('Y-m-d');
            $rows[] = $r;
        }

        return $this->writeCsv($path, $headers, $rows, $cleanCount, $dirtyPerDim * 5);
    }

    private function generateAlumniCsv(string $path, \Faker\Generator $faker, array $units, int $totalRows): array
    {
        $headers = [
            'nisn', 'nis', 'nik', 'nama_lengkap', 'jenis_kelamin',
            'tempat_lahir', 'tanggal_lahir', 'kode_unit', 'tahun_lulus', 'angkatan', 'no_hp', 'alamat', 'catatan',
        ];
        $dirtyPerDim = (int) floor($totalRows / 10);
        $cleanCount = $totalRows - ($dirtyPerDim * 5);
        $rows = [];
        $usedPairs = [];

        $makeCleanRow = function (int $idx) use ($faker, $units, &$usedPairs): array {
            $unit = $units[$idx % count($units)];
            $nisn = sprintf('005%07d', 500000 + $idx);
            $usedPairs[] = [$nisn, $unit->kode_unit];

            return [
                $nisn,
                sprintf('AL%06d', $idx),
                sprintf('330255%010d', 100000 + $idx),
                $faker->name(),
                $idx % 2 === 0 ? 'L' : 'P',
                'Purwokerto',
                '2002-04-14',
                $unit->kode_unit,
                '2020',
                '2017',
                '0817'.sprintf('%08d', 5000000 + $idx),
                $faker->streetAddress(),
                'Alumni uji simulasi',
            ];
        };

        $seq = 1;
        for ($i = 0; $i < $cleanCount; $i++) {
            $rows[] = $makeCleanRow($seq++);
        }
        // Completeness: alamat kosong
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[11] = '';
            $rows[] = $r;
        }
        // Uniqueness: duplikat NISN + kode_unit
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            [$dupNisn, $dupUnit] = $usedPairs[$i % count($usedPairs)];
            $r[0] = $dupNisn;
            $r[7] = $dupUnit;
            $rows[] = $r;
        }
        // Consistency: kode_unit fiktif
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[7] = 'UNIT-FIKTIF';
            $rows[] = $r;
        }
        // Validity: NISN bukan 10 digit (tetap unik per baris)
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[0] = sprintf('9%04d', 1000 + $i);
            $rows[] = $r;
        }
        // Accuracy: tahun_lulus di luar rentang logis (1800)
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[8] = '1800';
            $rows[] = $r;
        }

        return $this->writeCsv($path, $headers, $rows, $cleanCount, $dirtyPerDim * 5);
    }

    private function generateKelasCsv(string $path, \Faker\Generator $faker, array $units, string $taCode, int $totalRows): array
    {
        $headers = ['kode_kelas', 'nama_kelas', 'tingkat', 'kode_unit', 'kode_tahun_ajaran', 'nip_wali_kelas', 'kapasitas'];
        $dirtyPerDim = (int) floor($totalRows / 10);
        $cleanCount = $totalRows - ($dirtyPerDim * 5);
        $rows = [];
        $usedCodes = [];

        $makeCleanRow = function (int $idx) use ($units, $taCode, &$usedCodes): array {
            $unit = $units[$idx % count($units)];
            $kode = sprintf('KLS-UJI-%03d', $idx);
            $usedCodes[] = $kode;
            $tingkat = match ($unit->jenjang) {
                'TPA', 'PG', 'TK' => 1,
                'SD' => (($idx - 1) % 6) + 1,
                'SMP' => 7 + (($idx - 1) % 3),
                'SMA' => 10 + (($idx - 1) % 3),
                default => 1,
            };

            return [$kode, "Kelas Uji {$idx}", (string) $tingkat, $unit->kode_unit, $taCode, '', '30'];
        };

        $seq = 1;
        for ($i = 0; $i < $cleanCount; $i++) {
            $rows[] = $makeCleanRow($seq++);
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[1] = '';
            $rows[] = $r;
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[0] = $usedCodes[$i % count($usedCodes)];
            $rows[] = $r;
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[3] = 'UNIT-FIKTIF';
            $rows[] = $r;
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[2] = 'BukanAngka';
            $rows[] = $r;
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[6] = '150'; // melebihi batas maksimal 60
            $rows[] = $r;
        }

        return $this->writeCsv($path, $headers, $rows, $cleanCount, $dirtyPerDim * 5);
    }

    private function generateMataPelajaranCsv(string $path, \Faker\Generator $faker, array $units, int $totalRows): array
    {
        $headers = ['kode_mapel', 'nama_mapel', 'kode_unit', 'kelompok', 'beban_jam', 'kode_kurikulum', 'keterangan'];
        $kurikulumKode = (string) (\App\Models\Kurikulum::where('is_aktif', true)->value('kode_kurikulum')
            ?? \App\Models\Kurikulum::value('kode_kurikulum')
            ?? '');
        $dirtyPerDim = (int) floor($totalRows / 10);
        $cleanCount = $totalRows - ($dirtyPerDim * 5);
        $rows = [];
        $usedCodes = [];

        $makeCleanRow = function (int $idx) use ($faker, $units, $kurikulumKode, &$usedCodes): array {
            $unit = $units[$idx % count($units)];
            $kode = sprintf('MP-UJI-%03d', $idx);
            $usedCodes[] = $kode;

            return [$kode, 'Mapel '.$faker->word(), $unit->kode_unit, 'wajib', '3', $kurikulumKode, 'Data simulasi'];
        };

        $seq = 1;
        for ($i = 0; $i < $cleanCount; $i++) {
            $rows[] = $makeCleanRow($seq++);
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[1] = '';
            $rows[] = $r;
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[0] = $usedCodes[$i % count($usedCodes)];
            $rows[] = $r;
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[2] = 'UNIT-FIKTIF';
            $rows[] = $r;
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[3] = 'kelompok_ngawur';
            $rows[] = $r;
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[4] = '25';
            $rows[] = $r;
        }

        return $this->writeCsv($path, $headers, $rows, $cleanCount, $dirtyPerDim * 5);
    }

    private function generateBangunanCsv(string $path, \Faker\Generator $faker, array $units, int $totalRows): array
    {
        $headers = ['kode_bangunan', 'nama_bangunan', 'kode_unit', 'jumlah_lantai', 'luas', 'latitude', 'longitude', 'kondisi', 'keterangan'];
        $dirtyPerDim = (int) floor($totalRows / 10);
        $cleanCount = $totalRows - ($dirtyPerDim * 5);
        $rows = [];
        $usedCodes = [];

        $makeCleanRow = function (int $idx) use ($units, &$usedCodes): array {
            $unit = $units[$idx % count($units)];
            $kode = sprintf('GDG-UJI-%03d', $idx);
            $usedCodes[] = $kode;

            return [$kode, "Gedung Uji {$idx}", $unit->kode_unit, '2', '450', '-7.4243', '109.2396', 'baik', 'Simulasi sarpras'];
        };

        $seq = 1;
        for ($i = 0; $i < $cleanCount; $i++) {
            $rows[] = $makeCleanRow($seq++);
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[1] = '';
            $rows[] = $r;
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[0] = $usedCodes[$i % count($usedCodes)];
            $rows[] = $r;
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[2] = 'UNIT-FIKTIF';
            $rows[] = $r;
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[7] = 'hancur_total';
            $rows[] = $r;
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[3] = '40';
            $rows[] = $r;
        }

        return $this->writeCsv($path, $headers, $rows, $cleanCount, $dirtyPerDim * 5);
    }

    private function generateRuangCsv(string $path, \Faker\Generator $faker, string $bangunanCode, int $totalRows): array
    {
        $headers = ['kode_ruang', 'nama_ruang', 'kode_bangunan', 'lantai', 'fungsi', 'kapasitas', 'kondisi', 'keterangan'];
        $dirtyPerDim = (int) floor($totalRows / 10);
        $cleanCount = $totalRows - ($dirtyPerDim * 5);
        $rows = [];
        $usedCodes = [];

        $makeCleanRow = function (int $idx) use ($bangunanCode, &$usedCodes): array {
            $kode = sprintf('RG-UJI-%03d', $idx);
            $usedCodes[] = $kode;

            return [$kode, "Ruang Uji {$idx}", $bangunanCode, '1', 'kelas', '30', 'baik', 'Simulasi ruangan'];
        };

        $seq = 1;
        for ($i = 0; $i < $cleanCount; $i++) {
            $rows[] = $makeCleanRow($seq++);
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[1] = '';
            $rows[] = $r;
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[0] = $usedCodes[$i % count($usedCodes)];
            $rows[] = $r;
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[2] = 'GDG-FIKTIF';
            $rows[] = $r;
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[4] = 'fungsi_salah';
            $rows[] = $r;
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[5] = '999';
            $rows[] = $r;
        }

        return $this->writeCsv($path, $headers, $rows, $cleanCount, $dirtyPerDim * 5);
    }

    private function generateEkstrakurikulerCsv(string $path, \Faker\Generator $faker, array $units, int $totalRows): array
    {
        $headers = [
            'kode_ekskul', 'nama_ekskul', 'kode_unit', 'kode_kurikulum', 'nip_pembina',
            'hari', 'jam_mulai', 'jam_selesai', 'kode_ruang', 'lokasi',
            'kategori', 'kuota_default', 'is_aktif', 'deskripsi',
        ];
        $aktifKurKode = (string) (
            \App\Models\Kurikulum::where('is_aktif', true)->whereNull('unit_id')->value('kode_kurikulum')
            ?? \App\Models\Kurikulum::where('is_aktif', true)->value('kode_kurikulum')
            ?? ''
        );
        $pembinaByUnit = Karyawan::where('is_aktif', true)->get()->groupBy('unit_id');
        $dirtyPerDim = (int) floor($totalRows / 10);
        $cleanCount = $totalRows - ($dirtyPerDim * 5);
        $rows = [];
        $usedCodes = [];

        $slots = [
            ['14:00', '14:40'],
            ['14:40', '15:20'],
            ['15:20', '16:00'],
            ['16:00', '16:40'],
            ['16:40', '17:20'],
            ['17:20', '18:00'],
        ];

        $makeCleanRow = function (int $idx) use ($faker, $units, $aktifKurKode, $pembinaByUnit, $slots, &$usedCodes): array {
            $unit = $units[$idx % count($units)];
            $kode = sprintf('EKS-UJI-%03d', $idx);
            $usedCodes[] = $kode;
            $unitPembinas = $pembinaByUnit->get($unit->id, collect())->values();
            $unitPembina = $unitPembinas->isNotEmpty()
                ? $unitPembinas->get($idx % $unitPembinas->count())
                : null;
            $nipPembina = $unitPembina ? (string) ($unitPembina->nip ?: $unitPembina->nik) : '';
            $hariList = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];
            $slot = $slots[intdiv($idx, count($hariList)) % count($slots)];

            return [
                $kode,
                'Ekskul '.$faker->word(),
                $unit->kode_unit,
                $aktifKurKode,
                $nipPembina,
                $hariList[$idx % count($hariList)],
                $slot[0],
                $slot[1],
                '',
                'Lapangan '.$unit->kode_unit,
                'pilihan',
                '25',
                '1',
                'Simulasi ekskul',
            ];
        };

        $seq = 1;
        for ($i = 0; $i < $cleanCount; $i++) {
            $rows[] = $makeCleanRow($seq++);
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[1] = '';
            $rows[] = $r;
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[0] = $usedCodes[$i % count($usedCodes)];
            $rows[] = $r;
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[2] = 'UNIT-FIKTIF';
            $rows[] = $r;
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[10] = 'kategori_salah';
            $rows[] = $r;
        }
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[11] = '999';
            $rows[] = $r;
        }

        return $this->writeCsv($path, $headers, $rows, $cleanCount, $dirtyPerDim * 5);
    }

    private function generateVendorCsv(string $path, \Faker\Generator $faker, int $totalRows): array
    {
        $headers = ['kode_vendor', 'nama_vendor', 'kategori', 'nama_kontak', 'telepon', 'email', 'alamat', 'status'];
        $dirtyPerDim = (int) floor($totalRows / 6);
        $cleanCount = $totalRows - ($dirtyPerDim * 3);
        $rows = [];
        $usedCodes = [];

        $makeCleanRow = function (int $idx) use ($faker, &$usedCodes): array {
            $kode = sprintf('VND-UJI-%03d', $idx);
            $usedCodes[] = $kode;

            return [$kode, 'CV '.$faker->company(), 'sarana_prasarana', $faker->name(), '0818'.sprintf('%08d', 6000000 + $idx), "vendor{$idx}@mitra.id", $faker->streetAddress(), 'aktif'];
        };

        $seq = 1;
        for ($i = 0; $i < $cleanCount; $i++) {
            $rows[] = $makeCleanRow($seq++);
        }
        // Completeness: nama_vendor kosong
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[1] = '';
            $rows[] = $r;
        }
        // Uniqueness: duplikat kode_vendor
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[0] = $usedCodes[$i % count($usedCodes)];
            $rows[] = $r;
        }
        // Validity: telepon tidak valid
        for ($i = 0; $i < $dirtyPerDim; $i++) {
            $r = $makeCleanRow($seq++);
            $r[4] = 'telepon_invalid';
            $rows[] = $r;
        }

        return $this->writeCsv($path, $headers, $rows, $cleanCount, $dirtyPerDim * 3);
    }

    private function resolveGuruMapelCleanPairs(int $limit, string $fallbackKelas, string $fallbackMapel, string $fallbackGuru): array
    {
        $pairs = [];
        $gurusByUnit = Karyawan::where('is_aktif', true)->withRole('guru')->get()->groupBy('unit_id');
        $mapelByUnit = MataPelajaran::with('kurikulum:id')->get()->groupBy('unit_id');
        $existingSet = GuruMapel::select('kelas_id', 'mata_pelajaran_id', 'guru_id')
            ->get()
            ->map(fn ($gm) => "{$gm->kelas_id}:{$gm->mata_pelajaran_id}:{$gm->guru_id}")
            ->flip()
            ->all();

        foreach (Kelas::with('tahunAjaran')->get() as $kelas) {
            $unitMapels = $mapelByUnit->get($kelas->unit_id, collect());
            $activeKurikulumId = $kelas->tahunAjaran?->resolveKurikulumIdForUnit((int) $kelas->unit_id);
            if ($activeKurikulumId) {
                $unitMapels = $unitMapels->filter(fn ($m) => $m->kurikulum->contains('id', $activeKurikulumId));
            }
            $unitGurus = $gurusByUnit->get($kelas->unit_id, collect());

            foreach ($unitMapels as $mapel) {
                foreach ($unitGurus as $guru) {
                    $guruIdent = $guru->nip ?: $guru->nik;
                    if (! $guruIdent) {
                        continue;
                    }
                    $key = "{$kelas->id}:{$mapel->id}:{$guru->id}";
                    if (isset($existingSet[$key])) {
                        continue;
                    }
                    $pairs[] = [$kelas->kode_kelas, $mapel->kode_mapel, $guruIdent];
                    if (count($pairs) >= $limit) {
                        return $pairs;
                    }
                }
            }
        }

        return ! empty($pairs) ? $pairs : [[$fallbackKelas, $fallbackMapel, $fallbackGuru]];
    }

    private function generateGuruMapelCsv(string $path, array $cleanPairs, int $totalRows): array
    {
        $headers = ['kode_kelas', 'kode_mapel', 'nip_guru', 'keterangan'];
        $cleanCount = min(count($cleanPairs), max(1, (int) floor($totalRows * 0.5)));
        $dirtyCount = $cleanCount; // seimbang & terukur: separuh bersih, separuh cacat
        $rows = [];

        for ($i = 0; $i < $cleanCount; $i++) {
            [$kls, $mpl, $nip] = $cleanPairs[$i];
            $rows[] = [$kls, $mpl, $nip, 'Plotting uji valid #'.($i + 1)];
        }
        [$sampleKls, $sampleMpl, $sampleNip] = $cleanPairs[0];
        for ($i = 0; $i < $dirtyCount; $i++) {
            $mode = $i % 3;
            if ($mode === 0) {
                $rows[] = [$sampleKls, $sampleMpl, $sampleNip, 'Uniqueness duplicate'];
            } elseif ($mode === 1) {
                $rows[] = [$sampleKls, 'MAPEL-FIKTIF', $sampleNip, 'Consistency error'];
            } else {
                $rows[] = ['', $sampleMpl, $sampleNip, 'Completeness error'];
            }
        }

        return $this->writeCsv($path, $headers, $rows, $cleanCount, $dirtyCount);
    }

    private function writeCsv(string $path, array $headers, array $rows, int $clean, int $dirty): array
    {
        $fp = fopen($path, 'w');
        fwrite($fp, "\xEF\xBB\xBF");
        fputcsv($fp, $headers);
        foreach ($rows as $row) {
            fputcsv($fp, $row);
        }
        fclose($fp);

        $total = count($rows);

        return [
            'path' => $path,
            'total' => $total,
            'clean' => $clean,
            'dirty' => $dirty,
            'clean_pct' => $total > 0 ? round(($clean / $total) * 100, 2) : 100.0,
            'dirty_pct' => $total > 0 ? round(($dirty / $total) * 100, 2) : 0.0,
        ];
    }
}
