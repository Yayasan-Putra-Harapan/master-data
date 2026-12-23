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
    /**
     * Katalog Mata Pelajaran Sekolah Swasta Islam Indonesia (JSIT / Terpadu) per jenjang.
     *
     * @return array<string, list<array{kode: string, nama: string, kelompok: string, jam: int, k13: bool}>>
     */
    public static function mapelCatalogByJenjang(): array
    {
        return [
            'TPA' => [
                ['kode' => 'NIL', 'nama' => 'Nilai Agama Islam & Pembiasaan Akhlak', 'kelompok' => 'wajib', 'jam' => 2, 'k13' => true],
                ['kode' => 'THF', 'nama' => 'Tahfidz Doa Harian & Surat Pendek', 'kelompok' => 'muatan_lokal', 'jam' => 2, 'k13' => false],
                ['kode' => 'MTR', 'nama' => 'Stimulasi Motorik & Sensorik Anak', 'kelompok' => 'wajib', 'jam' => 2, 'k13' => true],
                ['kode' => 'KRT', 'nama' => 'Bahasa, Komunikasi & Bermain Kreatif', 'kelompok' => 'wajib', 'jam' => 2, 'k13' => true],
            ],
            'PG' => [
                ['kode' => 'PAI', 'nama' => 'Nilai Agama Islam & Budi Pekerti Anak', 'kelompok' => 'wajib', 'jam' => 2, 'k13' => true],
                ['kode' => 'THF', 'nama' => 'Tahfidz Juz \'Amma & Iqra Dasar', 'kelompok' => 'muatan_lokal', 'jam' => 2, 'k13' => false],
                ['kode' => 'LTR', 'nama' => 'Dasar Literasi & Pra-Membaca', 'kelompok' => 'wajib', 'jam' => 2, 'k13' => true],
                ['kode' => 'KOG', 'nama' => 'Dasar Kognitif, Berhitung & Sains Ceria', 'kelompok' => 'wajib', 'jam' => 2, 'k13' => true],
                ['kode' => 'SNP', 'nama' => 'Seni Budaya, Musik & Prakarya Anak', 'kelompok' => 'wajib', 'jam' => 2, 'k13' => true],
                ['kode' => 'MTR', 'nama' => 'Motorik Kasar & Kesehatan Anak', 'kelompok' => 'wajib', 'jam' => 2, 'k13' => true],
            ],
            'SD' => [
                ['kode' => 'PAI', 'nama' => 'Pendidikan Agama Islam & Budi Pekerti', 'kelompok' => 'wajib', 'jam' => 4, 'k13' => true],
                ['kode' => 'THF', 'nama' => 'Tahfidz & Tahsin Al-Qur\'an', 'kelompok' => 'muatan_lokal', 'jam' => 4, 'k13' => false],
                ['kode' => 'ARB', 'nama' => 'Bahasa Arab Dasar', 'kelompok' => 'muatan_lokal', 'jam' => 2, 'k13' => false],
                ['kode' => 'PKN', 'nama' => 'Pendidikan Pancasila', 'kelompok' => 'wajib', 'jam' => 2, 'k13' => true],
                ['kode' => 'BIN', 'nama' => 'Bahasa Indonesia', 'kelompok' => 'wajib', 'jam' => 5, 'k13' => true],
                ['kode' => 'MAT', 'nama' => 'Matematika', 'kelompok' => 'wajib', 'jam' => 5, 'k13' => true],
                ['kode' => 'IPAS', 'nama' => 'Ilmu Pengetahuan Alam & Sosial (IPAS)', 'kelompok' => 'wajib', 'jam' => 4, 'k13' => true],
                ['kode' => 'BIG', 'nama' => 'Bahasa Inggris', 'kelompok' => 'wajib', 'jam' => 2, 'k13' => true],
                ['kode' => 'PJK', 'nama' => 'Pendidikan Jasmani, Olahraga & Kesehatan', 'kelompok' => 'wajib', 'jam' => 3, 'k13' => true],
                ['kode' => 'SBP', 'nama' => 'Seni Budaya & Prakarya', 'kelompok' => 'wajib', 'jam' => 2, 'k13' => true],
                ['kode' => 'BJW', 'nama' => 'Bahasa Jawa (Muatan Lokal Jawa Tengah)', 'kelompok' => 'muatan_lokal', 'jam' => 2, 'k13' => true],
                ['kode' => 'TIK', 'nama' => 'Koding & Informatika Dasar', 'kelompok' => 'muatan_lokal', 'jam' => 2, 'k13' => false],
            ],
            'SMP' => [
                ['kode' => 'PAI', 'nama' => 'Pendidikan Agama Islam & Budi Pekerti', 'kelompok' => 'wajib', 'jam' => 3, 'k13' => true],
                ['kode' => 'THF', 'nama' => 'Tahfidz & Ilmu Al-Qur\'an', 'kelompok' => 'muatan_lokal', 'jam' => 3, 'k13' => false],
                ['kode' => 'ARB', 'nama' => 'Bahasa Arab', 'kelompok' => 'muatan_lokal', 'jam' => 2, 'k13' => false],
                ['kode' => 'PKN', 'nama' => 'Pendidikan Pancasila', 'kelompok' => 'wajib', 'jam' => 2, 'k13' => true],
                ['kode' => 'BIN', 'nama' => 'Bahasa Indonesia', 'kelompok' => 'wajib', 'jam' => 4, 'k13' => true],
                ['kode' => 'MAT', 'nama' => 'Matematika', 'kelompok' => 'wajib', 'jam' => 5, 'k13' => true],
                ['kode' => 'IPA', 'nama' => 'Ilmu Pengetahuan Alam (IPA)', 'kelompok' => 'wajib', 'jam' => 4, 'k13' => true],
                ['kode' => 'IPS', 'nama' => 'Ilmu Pengetahuan Sosial (IPS)', 'kelompok' => 'wajib', 'jam' => 4, 'k13' => true],
                ['kode' => 'BIG', 'nama' => 'Bahasa Inggris', 'kelompok' => 'wajib', 'jam' => 4, 'k13' => true],
                ['kode' => 'INF', 'nama' => 'Informatika', 'kelompok' => 'wajib', 'jam' => 2, 'k13' => false],
                ['kode' => 'PJK', 'nama' => 'Pendidikan Jasmani, Olahraga & Kesehatan', 'kelompok' => 'wajib', 'jam' => 2, 'k13' => true],
                ['kode' => 'SBP', 'nama' => 'Seni Budaya & Prakarya', 'kelompok' => 'wajib', 'jam' => 2, 'k13' => true],
                ['kode' => 'BJW', 'nama' => 'Bahasa Jawa (Muatan Lokal Jawa Tengah)', 'kelompok' => 'muatan_lokal', 'jam' => 2, 'k13' => true],
            ],
            'SMA' => [
                ['kode' => 'PAI', 'nama' => 'Pendidikan Agama Islam & Budi Pekerti', 'kelompok' => 'wajib', 'jam' => 3, 'k13' => true],
                ['kode' => 'THF', 'nama' => 'Tahfidz & Tafsir Al-Qur\'an', 'kelompok' => 'muatan_lokal', 'jam' => 3, 'k13' => false],
                ['kode' => 'ARB', 'nama' => 'Bahasa Arab', 'kelompok' => 'muatan_lokal', 'jam' => 2, 'k13' => false],
                ['kode' => 'PKN', 'nama' => 'Pendidikan Pancasila', 'kelompok' => 'wajib', 'jam' => 2, 'k13' => true],
                ['kode' => 'BIN', 'nama' => 'Bahasa Indonesia', 'kelompok' => 'wajib', 'jam' => 4, 'k13' => true],
                ['kode' => 'MAT', 'nama' => 'Matematika', 'kelompok' => 'wajib', 'jam' => 4, 'k13' => true],
                ['kode' => 'BIG', 'nama' => 'Bahasa Inggris', 'kelompok' => 'wajib', 'jam' => 3, 'k13' => true],
                ['kode' => 'FIS', 'nama' => 'Fisika', 'kelompok' => 'peminatan', 'jam' => 3, 'k13' => true],
                ['kode' => 'KIM', 'nama' => 'Kimia', 'kelompok' => 'peminatan', 'jam' => 3, 'k13' => true],
                ['kode' => 'BIO', 'nama' => 'Biologi', 'kelompok' => 'peminatan', 'jam' => 3, 'k13' => true],
                ['kode' => 'EKO', 'nama' => 'Ekonomi', 'kelompok' => 'peminatan', 'jam' => 3, 'k13' => true],
                ['kode' => 'SOS', 'nama' => 'Sosiologi', 'kelompok' => 'peminatan', 'jam' => 2, 'k13' => true],
                ['kode' => 'GEO', 'nama' => 'Geografi', 'kelompok' => 'peminatan', 'jam' => 2, 'k13' => true],
                ['kode' => 'SEJ', 'nama' => 'Sejarah Indonesia', 'kelompok' => 'wajib', 'jam' => 2, 'k13' => true],
                ['kode' => 'INF', 'nama' => 'Informatika', 'kelompok' => 'peminatan', 'jam' => 2, 'k13' => false],
                ['kode' => 'PJK', 'nama' => 'Pendidikan Jasmani, Olahraga & Kesehatan', 'kelompok' => 'wajib', 'jam' => 2, 'k13' => true],
                ['kode' => 'SBD', 'nama' => 'Seni Budaya & Bahasa Jawa', 'kelompok' => 'muatan_lokal', 'jam' => 2, 'k13' => true],
            ],
        ];
    }

    public function run(): void
    {
        // 1. Kurikulum Sekolah Swasta Islam Indonesia
        $k13 = Kurikulum::withTrashed()->updateOrCreate(
            ['kode_kurikulum' => 'K13-2013'],
            [
                'nama_kurikulum' => 'Kurikulum 2013 Terpadu (Nasional & Kepesantrenan)',
                'deskripsi' => 'Struktur kurikulum 2013 terintegrasi pembinaan adab dan Pramuka wajib.',
                'is_aktif' => true,
                'deleted_at' => null,
            ]
        );
        $kumer = Kurikulum::withTrashed()->updateOrCreate(
            ['kode_kurikulum' => 'KUMER-2026'],
            [
                'nama_kurikulum' => 'Kurikulum Merdeka Terpadu (Putra Harapan)',
                'deskripsi' => 'Kurikulum Merdeka Nasional terintegrasi Tahfidz, Bahasa Arab, dan karakter Islami.',
                'is_aktif' => true,
                'deleted_at' => null,
            ]
        );

        // 2. Tahun Ajaran (2025/2026 Genap, 2026/2027 Ganjil Aktif, 2026/2027 Genap)
        $taList = [
            [
                'kode' => 'TA-2025/2026-GENAP',
                'nama' => 'Tahun Ajaran 2025/2026 Semester Genap',
                'semester' => 'genap',
                'kurikulum_id' => $k13->id,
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
            TahunAjaran::withTrashed()->updateOrCreate(['kode' => $ta['kode']], $ta + ['deleted_at' => null]);
        }

        $activeTA = TahunAjaran::where('is_aktif', true)->firstOrFail();

        // 3. Gedung & Ruangan Realistis Banyumas
        $units = Unit::where('is_aktif', true)->orderBy('id')->get();
        $unitsByCode = $units->keyBy('kode_unit');

        $makePolygon = function (float $lat, float $lng, float $dLat = 0.00025, float $dLng = 0.00030): array {
            return [
                'type' => 'Polygon',
                'coordinates' => [[
                    [round($lng - $dLng, 7), round($lat - $dLat, 7)],
                    [round($lng + $dLng, 7), round($lat - $dLat, 7)],
                    [round($lng + $dLng, 7), round($lat + $dLat, 7)],
                    [round($lng - $dLng, 7), round($lat + $dLat, 7)],
                    [round($lng - $dLng, 7), round($lat - $dLat, 7)],
                ]],
            ];
        };

        $buildingSpecs = [
            [
                'kode' => 'GDG-YYS',
                'nama' => 'Gedung Kantor Yayasan Pusat Putra Harapan',
                'unit_id' => null,
                'lantai' => 1,
                'luas' => 420.0,
                'lat' => -7.412510,
                'lng' => 109.242120,
                'keterangan' => 'Gedung administrasi pusat Yayasan Putra Harapan (1 lantai)',
                'rooms' => [
                    ['kode' => 'R-YYS-101', 'nama' => 'Ruang Ketua & Pimpinan Yayasan', 'lantai' => 1, 'fungsi' => 'kantor', 'kapasitas' => 12],
                    ['kode' => 'R-YYS-102', 'nama' => 'Ruang Keuangan & Administrasi Pusat', 'lantai' => 1, 'fungsi' => 'kantor', 'kapasitas' => 16],
                    ['kode' => 'R-YYS-103', 'nama' => 'Ruang Rapat Utama Yayasan', 'lantai' => 1, 'fungsi' => 'aula', 'kapasitas' => 40],
                    ['kode' => 'R-YYS-104', 'nama' => 'Ruang Server & Pusat Data', 'lantai' => 1, 'fungsi' => 'lainnya', 'kapasitas' => 6],
                ],
            ],
            [
                'kode' => 'GDG-PAUD',
                'nama' => 'Gedung Terpadu TPA & PG Putra Harapan',
                'unit_id' => $unitsByCode->get('PG')?->id,
                'lantai' => 2,
                'luas' => 680.0,
                'lat' => -7.412890,
                'lng' => 109.242560,
                'keterangan' => 'Gedung bersama unit TPA (Lt. 1) dan Playgroup / PG (Lt. 2)',
                'rooms' => [
                    ['kode' => 'R-PAUD-101', 'nama' => 'Ruang Sentra TPA Melati', 'lantai' => 1, 'fungsi' => 'kelas', 'kapasitas' => 20],
                    ['kode' => 'R-PAUD-102', 'nama' => 'Ruang Sentra TPA Mawar', 'lantai' => 1, 'fungsi' => 'kelas', 'kapasitas' => 20],
                    ['kode' => 'R-PAUD-103', 'nama' => 'Ruang Guru & TU TPA/PG', 'lantai' => 1, 'fungsi' => 'kantor', 'kapasitas' => 22],
                    ['kode' => 'R-PAUD-104', 'nama' => 'Ruang UKS & Istirahat Anak', 'lantai' => 1, 'fungsi' => 'lainnya', 'kapasitas' => 12],
                    ['kode' => 'R-PG-201', 'nama' => 'Ruang Kelas PG-A (Abu Bakar)', 'lantai' => 2, 'fungsi' => 'kelas', 'kapasitas' => 28],
                    ['kode' => 'R-PG-202', 'nama' => 'Ruang Kelas PG-B (Umar)', 'lantai' => 2, 'fungsi' => 'kelas', 'kapasitas' => 28],
                    ['kode' => 'R-PG-203', 'nama' => 'Perpustakaan Ramah Anak', 'lantai' => 2, 'fungsi' => 'perpustakaan', 'kapasitas' => 25],
                    ['kode' => 'R-PG-204', 'nama' => 'Aula Mini & Sentra Tahfidz', 'lantai' => 2, 'fungsi' => 'aula', 'kapasitas' => 50],
                ],
            ],
            [
                'kode' => 'GDG-SD-A',
                'nama' => 'Gedung Utama SD Putra Harapan (Ibnu Sina)',
                'unit_id' => $unitsByCode->get('SD')?->id,
                'lantai' => 2,
                'luas' => 1200.0,
                'lat' => -7.413320,
                'lng' => 109.243050,
                'keterangan' => 'Gedung utama pembelajaran SD kelas 1-4 dan ruang layanan guru',
                'rooms' => [
                    ['kode' => 'R-SD-101', 'nama' => 'Ruang Kelas 1A', 'lantai' => 1, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SD-102', 'nama' => 'Ruang Kelas 1B', 'lantai' => 1, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SD-103', 'nama' => 'Ruang Kelas 2A', 'lantai' => 1, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SD-104', 'nama' => 'Ruang Kelas 2B', 'lantai' => 1, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SD-105', 'nama' => 'Ruang Guru SD', 'lantai' => 1, 'fungsi' => 'kantor', 'kapasitas' => 24],
                    ['kode' => 'R-SD-106', 'nama' => 'Ruang Kepala Sekolah & TU SD', 'lantai' => 1, 'fungsi' => 'kantor', 'kapasitas' => 12],
                    ['kode' => 'R-SD-201', 'nama' => 'Ruang Kelas 3A', 'lantai' => 2, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SD-202', 'nama' => 'Ruang Kelas 3B', 'lantai' => 2, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SD-203', 'nama' => 'Ruang Kelas 4A', 'lantai' => 2, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SD-204', 'nama' => 'Lab Komputer & Koding SD', 'lantai' => 2, 'fungsi' => 'laboratorium', 'kapasitas' => 32],
                ],
            ],
            [
                'kode' => 'GDG-SD-B',
                'nama' => 'Gedung Penunjang SD Putra Harapan (Al-Khawarizmi)',
                'unit_id' => $unitsByCode->get('SD')?->id,
                'lantai' => 2,
                'luas' => 920.0,
                'lat' => -7.413760,
                'lng' => 109.243520,
                'keterangan' => 'Gedung kedua SD untuk kelas 4B-6B, perpustakaan, lab sains, dan mushola',
                'rooms' => [
                    ['kode' => 'R-SD-107', 'nama' => 'Ruang Kelas 4B', 'lantai' => 1, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SD-108', 'nama' => 'Ruang Kelas 5A', 'lantai' => 1, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SD-109', 'nama' => 'Ruang Kelas 5B', 'lantai' => 1, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SD-110', 'nama' => 'Perpustakaan & Literasi SD', 'lantai' => 1, 'fungsi' => 'perpustakaan', 'kapasitas' => 40],
                    ['kode' => 'R-SD-111', 'nama' => 'Mushola Al-Ikhlas SD', 'lantai' => 1, 'fungsi' => 'ibadah', 'kapasitas' => 120],
                    ['kode' => 'R-SD-205', 'nama' => 'Ruang Kelas 6A', 'lantai' => 2, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SD-206', 'nama' => 'Ruang Kelas 6B', 'lantai' => 2, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SD-207', 'nama' => 'Lab Sains Dasar SD', 'lantai' => 2, 'fungsi' => 'laboratorium', 'kapasitas' => 32],
                    ['kode' => 'R-SD-208', 'nama' => 'Aula & Ruang UKS SD', 'lantai' => 2, 'fungsi' => 'aula', 'kapasitas' => 140],
                ],
            ],
            [
                'kode' => 'GDG-SMP',
                'nama' => 'Gedung Terpadu SMP Putra Harapan (Umar bin Khattab)',
                'unit_id' => $unitsByCode->get('SMP')?->id,
                'lantai' => 2,
                'luas' => 1350.0,
                'lat' => -7.424150,
                'lng' => 109.253120,
                'keterangan' => 'Gedung utama pembelajaran SMP IT Putra Harapan (2 lantai)',
                'rooms' => [
                    ['kode' => 'R-SMP-101', 'nama' => 'Ruang Kelas 7A', 'lantai' => 1, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SMP-102', 'nama' => 'Ruang Kelas 7B', 'lantai' => 1, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SMP-103', 'nama' => 'Ruang Kelas 8A', 'lantai' => 1, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SMP-104', 'nama' => 'Ruang Guru SMP', 'lantai' => 1, 'fungsi' => 'kantor', 'kapasitas' => 24],
                    ['kode' => 'R-SMP-105', 'nama' => 'Ruang Kepala, TU & Keuangan SMP', 'lantai' => 1, 'fungsi' => 'kantor', 'kapasitas' => 12],
                    ['kode' => 'R-SMP-106', 'nama' => 'Perpustakaan SMP', 'lantai' => 1, 'fungsi' => 'perpustakaan', 'kapasitas' => 45],
                    ['kode' => 'R-SMP-107', 'nama' => 'Mushola SMP Putra Harapan', 'lantai' => 1, 'fungsi' => 'ibadah', 'kapasitas' => 120],
                    ['kode' => 'R-SMP-201', 'nama' => 'Ruang Kelas 8B', 'lantai' => 2, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SMP-202', 'nama' => 'Ruang Kelas 9A', 'lantai' => 2, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SMP-203', 'nama' => 'Ruang Kelas 9B', 'lantai' => 2, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SMP-204', 'nama' => 'Lab IPA Terpadu SMP', 'lantai' => 2, 'fungsi' => 'laboratorium', 'kapasitas' => 35],
                    ['kode' => 'R-SMP-205', 'nama' => 'Lab Komputer & Bahasa SMP', 'lantai' => 2, 'fungsi' => 'laboratorium', 'kapasitas' => 35],
                    ['kode' => 'R-SMP-206', 'nama' => 'Aula Mini & UKS SMP', 'lantai' => 2, 'fungsi' => 'aula', 'kapasitas' => 110],
                ],
            ],
            [
                'kode' => 'GDG-SMA',
                'nama' => 'Gedung Terpadu SMA Putra Harapan (Shalahuddin Al-Ayyubi)',
                'unit_id' => $unitsByCode->get('SMA')?->id,
                'lantai' => 2,
                'luas' => 1480.0,
                'lat' => -7.424680,
                'lng' => 109.253750,
                'keterangan' => 'Gedung utama pembelajaran SMA IT Putra Harapan (2 lantai)',
                'rooms' => [
                    ['kode' => 'R-SMA-101', 'nama' => 'Ruang Kelas 10A', 'lantai' => 1, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SMA-102', 'nama' => 'Ruang Kelas 10B', 'lantai' => 1, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SMA-103', 'nama' => 'Ruang Kelas 11A', 'lantai' => 1, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SMA-104', 'nama' => 'Ruang Guru SMA', 'lantai' => 1, 'fungsi' => 'kantor', 'kapasitas' => 24],
                    ['kode' => 'R-SMA-105', 'nama' => 'Ruang Kepala, TU & BK SMA', 'lantai' => 1, 'fungsi' => 'kantor', 'kapasitas' => 14],
                    ['kode' => 'R-SMA-106', 'nama' => 'Perpustakaan Riset SMA', 'lantai' => 1, 'fungsi' => 'perpustakaan', 'kapasitas' => 50],
                    ['kode' => 'R-SMA-107', 'nama' => 'Masjid An-Nur SMA Putra Harapan', 'lantai' => 1, 'fungsi' => 'ibadah', 'kapasitas' => 160],
                    ['kode' => 'R-SMA-201', 'nama' => 'Ruang Kelas 11B', 'lantai' => 2, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SMA-202', 'nama' => 'Ruang Kelas 12A', 'lantai' => 2, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SMA-203', 'nama' => 'Ruang Kelas 12B', 'lantai' => 2, 'fungsi' => 'kelas', 'kapasitas' => 30],
                    ['kode' => 'R-SMA-204', 'nama' => 'Lab Fisika & Kimia SMA', 'lantai' => 2, 'fungsi' => 'laboratorium', 'kapasitas' => 35],
                    ['kode' => 'R-SMA-205', 'nama' => 'Lab Biologi SMA', 'lantai' => 2, 'fungsi' => 'laboratorium', 'kapasitas' => 35],
                    ['kode' => 'R-SMA-206', 'nama' => 'Lab Komputer & Multimedia SMA', 'lantai' => 2, 'fungsi' => 'laboratorium', 'kapasitas' => 35],
                    ['kode' => 'R-SMA-207', 'nama' => 'Aula & Ruang Pembinaan Boarding SMA', 'lantai' => 2, 'fungsi' => 'aula', 'kapasitas' => 140],
                ],
            ],
        ];

        foreach ($buildingSpecs as $spec) {
            $b = Bangunan::withTrashed()->updateOrCreate(
                ['kode_bangunan' => $spec['kode']],
                [
                    'nama_bangunan' => $spec['nama'],
                    'unit_id' => $spec['unit_id'],
                    'jumlah_lantai' => $spec['lantai'],
                    'luas' => $spec['luas'],
                    'latitude' => $spec['lat'],
                    'longitude' => $spec['lng'],
                    'area' => $makePolygon($spec['lat'], $spec['lng']),
                    'kondisi' => 'baik',
                    'keterangan' => $spec['keterangan'],
                    'deleted_at' => null,
                ]
            );

            foreach ($spec['rooms'] as $r) {
                Ruang::withTrashed()->updateOrCreate(
                    ['kode_ruang' => $r['kode']],
                    [
                        'nama_ruang' => $r['nama'],
                        'bangunan_id' => $b->id,
                        'lantai' => $r['lantai'],
                        'fungsi' => $r['fungsi'],
                        'kapasitas' => $r['kapasitas'],
                        'kondisi' => 'baik',
                        'deleted_at' => null,
                    ]
                );
            }
        }

        // 4. Kelas (Rombel) per Unit per Tahun Ajaran
        foreach (TahunAjaran::orderBy('tanggal_mulai')->get() as $ta) {
            foreach ($units as $unit) {
                $guruList = Karyawan::where('unit_id', $unit->id)->withRole('guru')->orderBy('id')->get();
                self::seedClassesForUnitAndYear($unit, $ta, $guruList);
            }
        }

        // 5. Mata Pelajaran Sekolah Swasta Islam & Pemetaan Kurikulum
        $catalog = self::mapelCatalogByJenjang();
        $kumerMapelIds = [];
        $k13MapelIds = [];

        foreach ($units as $unit) {
            $unitSubjects = $catalog[$unit->jenjang] ?? $catalog['SD'];
            foreach ($unitSubjects as $m) {
                $mapel = MataPelajaran::withTrashed()->updateOrCreate(
                    ['kode_mapel' => "{$m['kode']}-{$unit->kode_unit}"],
                    [
                        'nama_mapel' => $m['nama'],
                        'unit_id' => $unit->id,
                        'kelompok' => $m['kelompok'],
                        'beban_jam' => $m['jam'],
                        'keterangan' => "Kurikulum {$unit->nama_unit}",
                        'deleted_at' => null,
                    ]
                );
                $kumerMapelIds[] = $mapel->id;
                if ($m['k13']) {
                    $k13MapelIds[] = $mapel->id;
                }
            }
        }

        if (! empty($kumerMapelIds)) {
            $kumer->mataPelajaran()->syncWithoutDetaching($kumerMapelIds);
        }
        if (! empty($k13MapelIds)) {
            $k13->mataPelajaran()->syncWithoutDetaching($k13MapelIds);
        }

        // 6. Rekanan & Vendor Wilayah Banyumas / Jawa Tengah
        $vendors = [
            [
                'kode_vendor' => 'VND-001',
                'nama_vendor' => 'PT Erlangga Cabang Purwokerto',
                'kategori' => 'buku_pelajaran',
                'nama_kontak' => 'Hendra Setiawan',
                'telepon' => '0281-641122',
                'email' => 'cabang.pwt@erlangga.co.id',
                'alamat' => 'Jl. Jenderal Soedirman No. 120, Purwokerto Timur, Kab. Banyumas',
                'status' => 'aktif',
            ],
            [
                'kode_vendor' => 'VND-002',
                'nama_vendor' => 'Pustaka Al-Ikhlas Banyumas',
                'kategori' => 'buku_pelajaran',
                'nama_kontak' => 'Muhammad Ridwan, S.Pd.I.',
                'telepon' => '081327441100',
                'email' => 'order@pustakaalikhlas.id',
                'alamat' => 'Jl. Prof. Dr. Suharso No. 34, Purwokerto Timur, Kab. Banyumas',
                'status' => 'aktif',
            ],
            [
                'kode_vendor' => 'VND-003',
                'nama_vendor' => 'Katering Dapur Barokah Purwokerto',
                'kategori' => 'katering',
                'nama_kontak' => 'Hj. Siti Aminah',
                'telepon' => '085711223344',
                'email' => 'dapurbarokah.pwt@gmail.com',
                'alamat' => 'Jl. Dr. Angka No. 88, Sokanegara, Purwokerto Timur, Kab. Banyumas',
                'status' => 'aktif',
            ],
            [
                'kode_vendor' => 'VND-004',
                'nama_vendor' => 'CV Karya Busana Muslim Sokaraja',
                'kategori' => 'seragam',
                'nama_kontak' => 'Agus Santoso',
                'telepon' => '081399887766',
                'email' => 'produksi@karyabusanaskr.co.id',
                'alamat' => 'Jl. Jenderal Soedirman No. 55, Sokaraja Kulon, Kab. Banyumas',
                'status' => 'aktif',
            ],
            [
                'kode_vendor' => 'VND-005',
                'nama_vendor' => 'CV Harapan Sarana Edukasi Banyumas',
                'kategori' => 'sarana_prasarana',
                'nama_kontak' => 'Bambang Irawan',
                'telepon' => '081223344550',
                'email' => 'pengadaan@harapansarana.id',
                'alamat' => 'Jl. Gerilya Timur No. 45, Berkoh, Purwokerto Selatan, Kab. Banyumas',
                'status' => 'aktif',
            ],
            [
                'kode_vendor' => 'VND-006',
                'nama_vendor' => 'PT Mitra Digital Satria Nusantara',
                'kategori' => 'teknologi',
                'nama_kontak' => 'Faisal Rahman, S.Kom.',
                'telepon' => '0281-652390',
                'email' => 'layanan@mitradigitalsatria.id',
                'alamat' => 'Jl. HR. Bunyamin No. 67, Bancarkembar, Purwokerto Utara, Kab. Banyumas',
                'status' => 'aktif',
            ],
        ];

        foreach ($vendors as $v) {
            Vendor::withTrashed()->updateOrCreate(['kode_vendor' => $v['kode_vendor']], $v + ['deleted_at' => null]);
        }

        // 7. Plotting Seluruh Siswa Aktif ke Rombel Tahun Ajaran Aktif (1 siswa = 1 rombel aktif)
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
                        'keterangan' => 'Penempatan rombel ' . $activeTA->nama,
                        'deleted_at' => null,
                    ]
                );
            }
        }
    }

    public static function seedClassesForUnitAndYear(Unit $unit, TahunAjaran $ta, ?\Illuminate\Support\Collection $guruList = null): void
    {
        $guruList ??= Karyawan::where('unit_id', $unit->id)->withRole('guru')->orderBy('id')->get();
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

        $rombelIndex = 0;
        foreach ($tingkatOptions as $tingkat) {
            foreach (['A', 'B'] as $paralel) {
                $kodeKelas = "KLS-{$unit->kode_unit}-{$tingkat}{$paralel}-{$taYear}-{$semCode}";
                $existingClass = Kelas::withTrashed()->where('kode_kelas', $kodeKelas)->first();

                if (! $existingClass) {
                    $existingInTa = Kelas::where('unit_id', $unit->id)
                        ->where('tahun_ajaran_id', $ta->id)
                        ->where('tingkat', $tingkat)
                        ->where('kode_kelas', 'like', "KLS-{$unit->kode_unit}-{$tingkat}{$paralel}-%")
                        ->exists();

                    if ($existingInTa) {
                        $rombelIndex++;
                        continue;
                    }
                }

                $wali = $guruList->isNotEmpty()
                    ? $guruList->get($rombelIndex % $guruList->count())?->id
                    : null;

                $namaKelas = match ($unit->jenjang) {
                    'TPA' => "TPA Kelompok {$paralel} ({$taYear} {$semLabel})",
                    'PG' => "PG Kelompok {$paralel} ({$taYear} {$semLabel})",
                    default => "Kelas {$tingkat}{$paralel} - {$unit->kode_unit} ({$taYear} {$semLabel})",
                };

                Kelas::withTrashed()->updateOrCreate(
                    ['kode_kelas' => $kodeKelas],
                    [
                        'nama_kelas' => $namaKelas,
                        'tingkat' => $tingkat,
                        'unit_id' => $unit->id,
                        'tahun_ajaran_id' => $ta->id,
                        'wali_kelas_id' => $wali,
                        'kapasitas' => match ($unit->jenjang) {
                            'TPA' => 20,
                            'PG' => 28,
                            default => 30,
                        },
                        'deleted_at' => null,
                    ]
                );

                $rombelIndex++;
            }
        }
    }
}
