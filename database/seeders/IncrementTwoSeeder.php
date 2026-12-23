<?php

namespace Database\Seeders;

use App\Models\AnggotaKelas;
use App\Models\Bangunan;
use App\Models\Karyawan;
use App\Models\Kelas;
use App\Models\Kurikulum;
use App\Models\MataPelajaran;
use App\Models\Ruang;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Unit;
use App\Models\Vendor;
use Illuminate\Database\Seeder;

class IncrementTwoSeeder extends Seeder
{
    public function run(): void
    {
        // 0. Kurikulum Master
        $k13 = Kurikulum::firstOrCreate(
            ['kode_kurikulum' => 'K13-2013'],
            [
                'nama_kurikulum' => 'Kurikulum 2013 (K-13)',
                'deskripsi' => 'Struktur kurikulum nasional 2013 untuk masa transisi.',
                'is_aktif' => true,
            ]
        );
        $kumer = Kurikulum::firstOrCreate(
            ['kode_kurikulum' => 'KUMER-2026'],
            [
                'nama_kurikulum' => 'Kurikulum Merdeka Putra Harapan',
                'deskripsi' => 'Struktur kurikulum merdeka terintegrasi muatan lokal kepesantrenan.',
                'is_aktif' => true,
            ]
        );

        // 1. Tahun Ajaran
        $taList = [
            [
                'kode' => 'TA-2024/2025-GANJIL',
                'nama' => 'Tahun Ajaran 2024/2025 Semester Ganjil',
                'semester' => 'ganjil',
                'kurikulum_id' => $k13->id,
                'tanggal_mulai' => '2024-07-15',
                'tanggal_selesai' => '2024-12-20',
                'is_aktif' => false,
            ],
            [
                'kode' => 'TA-2024/2025-GENAP',
                'nama' => 'Tahun Ajaran 2024/2025 Semester Genap',
                'semester' => 'genap',
                'kurikulum_id' => $k13->id,
                'tanggal_mulai' => '2025-01-06',
                'tanggal_selesai' => '2025-06-20',
                'is_aktif' => false,
            ],
            [
                'kode' => 'TA-2025/2026-GANJIL',
                'nama' => 'Tahun Ajaran 2025/2026 Semester Ganjil',
                'semester' => 'ganjil',
                'kurikulum_id' => $kumer->id,
                'tanggal_mulai' => '2025-07-14',
                'tanggal_selesai' => '2025-12-19',
                'is_aktif' => false,
            ],
            [
                'kode' => 'TA-2025/2026-GENAP',
                'nama' => 'Tahun Ajaran 2025/2026 Semester Genap',
                'semester' => 'genap',
                'kurikulum_id' => $kumer->id,
                'tanggal_mulai' => '2026-01-05',
                'tanggal_selesai' => '2026-06-19',
                'is_aktif' => false,
            ],
            [
                'kode' => 'TA-2026/2027-GANJIL',
                'nama' => 'Tahun Ajaran 2026/2027 Semester Ganjil',
                'semester' => 'ganjil',
                'kurikulum_id' => $kumer->id,
                'tanggal_mulai' => '2026-07-13',
                'tanggal_selesai' => '2026-12-18',
                'is_aktif' => true,
            ],
            [
                'kode' => 'TA-2026/2027-GENAP',
                'nama' => 'Tahun Ajaran 2026/2027 Semester Genap',
                'semester' => 'genap',
                'kurikulum_id' => $kumer->id,
                'tanggal_mulai' => '2027-01-04',
                'tanggal_selesai' => '2027-06-18',
                'is_aktif' => false,
            ],
        ];

        foreach ($taList as $ta) {
            // updateOrCreate agar status aktif & kurikulum bawaan selalu konsisten saat seeder dijalankan ulang.
            TahunAjaran::updateOrCreate(['kode' => $ta['kode']], $ta);
        }

        $activeTA = TahunAjaran::where('is_aktif', true)->first() ?? TahunAjaran::first();

        // 2. Bangunan & Fasilitas
        $units = Unit::all();
        $bangunanConfigs = [
            'TPA' => [
                ['kode' => 'GDG-TPA', 'nama' => 'Gedung Taman Penitipan Anak', 'lantai' => 1, 'luas' => 250],
            ],
            'PG' => [
                ['kode' => 'GDG-PG', 'nama' => 'Gedung Ceria Playgroup', 'lantai' => 1, 'luas' => 300],
            ],
            'TK' => [
                ['kode' => 'GDG-TK', 'nama' => 'Gedung Pelangi TK', 'lantai' => 2, 'luas' => 450],
            ],
            'SD' => [
                ['kode' => 'GDG-SD-A', 'nama' => 'Gedung Utama SD (Aisyah)', 'lantai' => 3, 'luas' => 1200],
                ['kode' => 'GDG-SD-B', 'nama' => 'Gedung Penunjang SD (Ali bin Abi Thalib)', 'lantai' => 2, 'luas' => 800],
            ],
            'SMP' => [
                ['kode' => 'GDG-SMP', 'nama' => 'Gedung Terpadu SMP (Umar bin Khattab)', 'lantai' => 3, 'luas' => 1400],
                ['kode' => 'GDG-SMP-PA', 'nama' => 'Asrama Putra SMP (Thoriq bin Ziyad)', 'lantai' => 2, 'luas' => 1100],
                ['kode' => 'GDG-SMP-PI', 'nama' => 'Asrama Putri SMP (Khadijah)', 'lantai' => 2, 'luas' => 1100],
            ],
            'SMA' => [
                ['kode' => 'GDG-SMA', 'nama' => 'Gedung Sains & Humaniora SMA', 'lantai' => 4, 'luas' => 1800],
                ['kode' => 'GDG-SMA-PA', 'nama' => 'Asrama Putra SMA (Shalahuddin)', 'lantai' => 3, 'luas' => 1400],
                ['kode' => 'GDG-SMA-PI', 'nama' => 'Asrama Putri SMA (Aisyah)', 'lantai' => 3, 'luas' => 1400],
            ],
        ];

        foreach ($units as $unit) {
            $configs = $bangunanConfigs[$unit->jenjang] ?? [];
            foreach ($configs as $cfg) {
                $b = Bangunan::firstOrCreate(
                    ['kode_bangunan' => $cfg['kode']],
                    [
                        'nama_bangunan' => $cfg['nama'],
                        'unit_id' => $unit->id,
                        'jumlah_lantai' => $cfg['lantai'],
                        'luas' => $cfg['luas'],
                        'kondisi' => 'baik',
                        'keterangan' => 'Gedung operasional aktif',
                    ]
                );

                // 3. Ruang per Bangunan
                for ($lt = 1; $lt <= $cfg['lantai']; $lt++) {
                    Ruang::firstOrCreate(
                        ['kode_ruang' => "R-{$unit->kode_unit}-{$lt}01"],
                        [
                            'nama_ruang' => "Ruang Kelas {$unit->kode_unit} {$lt}.1",
                            'bangunan_id' => $b->id,
                            'lantai' => $lt,
                            'fungsi' => 'kelas',
                            'kapasitas' => 30,
                            'kondisi' => 'baik',
                        ]
                    );
                    Ruang::firstOrCreate(
                        ['kode_ruang' => "R-{$unit->kode_unit}-{$lt}02"],
                        [
                            'nama_ruang' => "Ruang Laboratorium / Praktik {$unit->kode_unit} {$lt}.2",
                            'bangunan_id' => $b->id,
                            'lantai' => $lt,
                            'fungsi' => 'laboratorium',
                            'kapasitas' => 35,
                            'kondisi' => 'baik',
                        ]
                    );
                }
            }
        }

        // 4. Kelas (Rombel) per Unit per Tahun Ajaran
        foreach (TahunAjaran::orderBy('tanggal_mulai')->get() as $ta) {
            foreach ($units as $unit) {
                $guruList = Karyawan::where('unit_id', $unit->id)->withRole('guru')->get();
                self::seedClassesForUnitAndYear($unit, $ta, $guruList);
            }
        }

        // 5. Mata Pelajaran
        $commonMapel = [
            ['kode' => 'PAI', 'nama' => 'Pendidikan Agama Islam', 'kelompok' => 'wajib', 'jam' => 3],
            ['kode' => 'PKN', 'nama' => 'Pendidikan Pancasila & Kewarganegaraan', 'kelompok' => 'wajib', 'jam' => 2],
            ['kode' => 'BIN', 'nama' => 'Bahasa Indonesia', 'kelompok' => 'wajib', 'jam' => 4],
            ['kode' => 'BIG', 'nama' => 'Bahasa Inggris', 'kelompok' => 'wajib', 'jam' => 3],
            ['kode' => 'MAT', 'nama' => 'Matematika', 'kelompok' => 'wajib', 'jam' => 4],
            ['kode' => 'PJK', 'nama' => 'Pendidikan Jasmani & Kesehatan', 'kelompok' => 'wajib', 'jam' => 2],
            ['kode' => 'ARF', 'nama' => 'Bahasa Arab & Keislaman', 'kelompok' => 'muatan_lokal', 'jam' => 2],
            ['kode' => 'THZ', 'nama' => 'Tahfidz Al-Qur\'an', 'kelompok' => 'muatan_lokal', 'jam' => 3],
        ];

        $kumerMapelIds = [];
        $k13MapelIds = [];
        foreach ($units as $unit) {
            foreach ($commonMapel as $m) {
                $mapel = MataPelajaran::firstOrCreate(
                    ['kode_mapel' => "{$m['kode']}-{$unit->kode_unit}"],
                    [
                        'nama_mapel' => $m['nama'],
                        'unit_id' => $unit->id,
                        'kelompok' => $m['kelompok'],
                        'beban_jam' => $m['jam'],
                        'keterangan' => 'Kurikulum Merdeka Putra Harapan',
                    ]
                );
                $kumerMapelIds[] = $mapel->id;
                if ($m['kelompok'] === 'wajib') {
                    $k13MapelIds[] = $mapel->id;
                }
            }
        }

        if (!empty($kumerMapelIds)) {
            $kumer->mataPelajaran()->syncWithoutDetaching($kumerMapelIds);
        }
        if (!empty($k13MapelIds)) {
            $k13->mataPelajaran()->syncWithoutDetaching($k13MapelIds);
        }

        // 6. Vendor
        $vendors = [
            [
                'kode_vendor' => 'VND-001',
                'nama_vendor' => 'PT Erlangga Mahameru Pratama',
                'kategori' => 'buku_pelajaran',
                'nama_kontak' => 'Hendra Setiawan',
                'telepon' => '0281-641122',
                'email' => 'sales.pwt@erlangga.co.id',
                'alamat' => 'Jl. Jenderal Soedirman No. 120, Purwokerto',
                'status' => 'aktif',
            ],
            [
                'kode_vendor' => 'VND-002',
                'nama_vendor' => 'CV Harapan Media Edukasi',
                'kategori' => 'sarana_prasarana',
                'nama_kontak' => 'Bambang Irawan',
                'telepon' => '08122334455',
                'email' => 'contact@harapanmedia.com',
                'alamat' => 'Jl. Gerilya Timur No. 45, Purwokerto Selatan',
                'status' => 'aktif',
            ],
            [
                'kode_vendor' => 'VND-003',
                'nama_vendor' => 'Katering Barokah Putra Harapan',
                'kategori' => 'katering',
                'nama_kontak' => 'Hj. Siti Aminah',
                'telepon' => '085711223344',
                'email' => 'barokahkatering@gmail.com',
                'alamat' => 'Jl. Dr. Angka No. 88, Purwokerto',
                'status' => 'aktif',
            ],
            [
                'kode_vendor' => 'VND-004',
                'nama_vendor' => 'CV Karya Cipta Busana Sekolah',
                'kategori' => 'seragam',
                'nama_kontak' => 'Agus Santoso',
                'telepon' => '081399887766',
                'email' => 'seragampwt@karyacipta.com',
                'alamat' => 'Jl. Supriyadi No. 12, Purwokerto',
                'status' => 'aktif',
            ],
            [
                'kode_vendor' => 'VND-005',
                'nama_vendor' => 'PT Solusi Teknologi Nusantara (EduTech)',
                'kategori' => 'teknologi',
                'nama_kontak' => 'Faisal Rahman, S.Kom.',
                'telepon' => '021-55667788',
                'email' => 'enterprise@edutech.id',
                'alamat' => 'Cyber Building Lt. 4, Jakarta Selatan',
                'status' => 'aktif',
            ],
        ];

        foreach ($vendors as $v) {
            Vendor::firstOrCreate(['kode_vendor' => $v['kode_vendor']], $v);
        }

        // 7. Plotting Siswa ke Rombel Kelas Aktif (1 siswa = 1 rombel aktif per TA)
        foreach ($units as $unit) {
            $unitClasses = Kelas::where('unit_id', $unit->id)
                ->where('tahun_ajaran_id', $activeTA->id)
                ->orderBy('tingkat')
                ->orderBy('kode_kelas')
                ->get();

            if ($unitClasses->isEmpty()) {
                continue;
            }

            $unitStudents = Siswa::where('unit_id', $unit->id)
                ->where('status', 'aktif')
                ->whereDoesntHave('anggotaKelas', fn ($q) => $q
                    ->where('tahun_ajaran_id', $activeTA->id)
                    ->where('status', 'aktif'))
                ->orderBy('id')
                ->get();

            foreach ($unitStudents as $idx => $student) {
                $targetClass = $unitClasses[$idx % $unitClasses->count()];

                AnggotaKelas::withTrashed()->updateOrCreate(
                    [
                        'siswa_id' => $student->id,
                        'kelas_id' => $targetClass->id,
                        'tahun_ajaran_id' => $activeTA->id,
                    ],
                    [
                        'tanggal_masuk' => $activeTA->tanggal_mulai,
                        'status' => 'aktif',
                        'keterangan' => 'Penempatan awal tahun ajaran ' . $activeTA->nama,
                        'deleted_at' => null,
                    ]
                );
            }
        }
    }

    public static function seedClassesForUnitAndYear(Unit $unit, TahunAjaran $ta, ?\Illuminate\Support\Collection $guruList = null): void
    {
        $guruList ??= Karyawan::where('unit_id', $unit->id)->withRole('guru')->get();
        $taYear = $ta->tanggal_mulai->format('Y');
        $semCode = $ta->semester === 'ganjil' ? 'GAN' : 'GEN';
        $semLabel = ucfirst((string) $ta->semester);

        $tingkatOptions = match ($unit->jenjang) {
            'TPA', 'PG' => [1],
            'TK' => [1, 2],
            'SD' => [1, 2, 3, 4, 5, 6],
            'SMP' => [7, 8, 9],
            'SMA' => [10, 11, 12],
            default => [1],
        };

        foreach ($tingkatOptions as $tingkat) {
            foreach (['A', 'B'] as $paralel) {
                $existingClass = Kelas::where('unit_id', $unit->id)
                    ->where('tahun_ajaran_id', $ta->id)
                    ->where('tingkat', $tingkat)
                    ->where('kode_kelas', 'like', "KLS-{$unit->kode_unit}-{$tingkat}{$paralel}-%")
                    ->exists();

                if ($existingClass) {
                    continue;
                }

                $wali = $guruList->isNotEmpty() ? $guruList->random()->id : null;
                Kelas::firstOrCreate(
                    ['kode_kelas' => "KLS-{$unit->kode_unit}-{$tingkat}{$paralel}-{$taYear}-{$semCode}"],
                    [
                        'nama_kelas' => "Kelas {$tingkat}{$paralel} - {$unit->nama_unit} ({$taYear} {$semLabel})",
                        'tingkat' => $tingkat,
                        'unit_id' => $unit->id,
                        'tahun_ajaran_id' => $ta->id,
                        'wali_kelas_id' => $wali,
                        'kapasitas' => 30,
                    ]
                );
            }
        }
    }
}
