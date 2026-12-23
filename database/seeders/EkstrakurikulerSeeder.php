<?php

namespace Database\Seeders;

use App\Models\Ekstrakurikuler;
use App\Models\Karyawan;
use App\Models\Kurikulum;
use App\Models\Ruang;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class EkstrakurikulerSeeder extends Seeder
{
    private const DAYS = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $units = Unit::where('is_aktif', true)->get();
        $k13 = Kurikulum::where('kode_kurikulum', 'K13-2013')->first();
        $kumer = Kurikulum::where('kode_kurikulum', 'KUMER-2026')->first();

        $paudEkskul = [
            ['kode' => 'MRW', 'nama' => 'Mewarnai & Melukis', 'kategori' => 'seni_budaya', 'kuota' => 20, 'lokasi' => 'Ruang Bermain Utama', 'deskripsi' => 'Pengembangan kreativitas seni rupa anak usia dini'],
            ['kode' => 'TRI', 'nama' => 'Tari Kreasi Anak', 'kategori' => 'seni_budaya', 'kuota' => 20, 'lokasi' => 'Aula PAUD', 'deskripsi' => 'Pelatihan gerak, irama, dan motorik anak'],
            ['kode' => 'HFZ', 'nama' => 'Tahfidz Juz Amma Cilik', 'kategori' => 'keagamaan', 'kuota' => 25, 'lokasi' => 'Mushola Anak', 'deskripsi' => 'Pembiasaan hafalan surat pendek dan doa harian'],
        ];

        $sdEkskul = [
            ['kode' => 'PRM', 'nama' => 'Pramuka Siaga & Penggalang', 'kategori' => 'wajib', 'kuota' => 45, 'lokasi' => 'Lapangan Utama SD', 'deskripsi' => 'Kegiatan kepramukaan pembentukan karakter siswa sekolah dasar'],
            ['kode' => 'FTS', 'nama' => 'Futsal', 'kategori' => 'olahraga', 'kuota' => 25, 'lokasi' => 'Lapangan Futsal Yayasan', 'deskripsi' => 'Latihan teknik dasar dan kerja sama tim futsal'],
            ['kode' => 'PNK', 'nama' => 'Pencak Silat', 'kategori' => 'olahraga', 'kuota' => 30, 'lokasi' => 'Aula Olahraga SD', 'deskripsi' => 'Pembinaan bela diri tradisional dan ketangkasan'],
            ['kode' => 'HDR', 'nama' => 'Hadroh & Rebana', 'kategori' => 'keagamaan', 'kuota' => 20, 'lokasi' => 'Mushola Al-Ikhlas', 'deskripsi' => 'Seni musik islami dan sholawat'],
            ['kode' => 'RBT', 'nama' => 'Robotika & Coding Dasar', 'kategori' => 'akademik_ilmiah', 'kuota' => 20, 'lokasi' => 'Lab Komputer SD', 'deskripsi' => 'Pengenalan logika pemrograman visual dan robotika'],
            ['kode' => 'DKS', 'nama' => 'Dokter Kecil (UKS)', 'kategori' => 'pilihan', 'kuota' => 20, 'lokasi' => 'Ruang UKS SD', 'deskripsi' => 'Edukasi kesehatan sekolah dan pertolongan pertama'],
        ];

        $menengahEkskul = [
            ['kode' => 'PRM', 'nama' => 'Pramuka', 'kategori' => 'wajib', 'kuota' => 50, 'lokasi' => 'Lapangan Upacara Utama', 'deskripsi' => 'Kegiatan kepramukaan pembentukan karakter dan kemandirian'],
            ['kode' => 'FTS', 'nama' => 'Futsal', 'kategori' => 'olahraga', 'kuota' => 30, 'lokasi' => 'Lapangan Futsal Yayasan', 'deskripsi' => 'Pembinaan atlet futsal sekolah'],
            ['kode' => 'BSK', 'nama' => 'Bola Basket', 'kategori' => 'olahraga', 'kuota' => 25, 'lokasi' => 'Lapangan Basket Putra Harapan', 'deskripsi' => 'Latihan rutin dan kompetisi tim basket'],
            ['kode' => 'PMR', 'nama' => 'Palang Merah Remaja (PMR)', 'kategori' => 'pilihan', 'kuota' => 30, 'lokasi' => 'Ruang UKS Terpadu', 'deskripsi' => 'Kepalangmerahan dan pertolongan pertama'],
            ['kode' => 'KIR', 'nama' => 'Karya Ilmiah Remaja (KIR)', 'kategori' => 'akademik_ilmiah', 'kuota' => 25, 'lokasi' => 'Perpustakaan & Lab Sains', 'deskripsi' => 'Riset sains terapan dan penulisan ilmiah'],
            ['kode' => 'RBT', 'nama' => 'Robotika & IoT', 'kategori' => 'akademik_ilmiah', 'kuota' => 20, 'lokasi' => 'Lab Komputer & IoT', 'deskripsi' => 'Perakitan mikrokontroler, sensor, dan pemrograman'],
            ['kode' => 'ENGC', 'nama' => 'English Debate & Club', 'kategori' => 'akademik_ilmiah', 'kuota' => 25, 'lokasi' => 'Ruang Bahasa', 'deskripsi' => 'Pengembangan kemampuan berbahasa Inggris dan debat'],
            ['kode' => 'HDR', 'nama' => 'Hadroh & Marawis', 'kategori' => 'keagamaan', 'kuota' => 25, 'lokasi' => 'Masjid Putra Harapan', 'deskripsi' => 'Seni musik islami dan syiar'],
            ['kode' => 'PAD', 'nama' => 'Paduan Suara & Musik', 'kategori' => 'seni_budaya', 'kuota' => 30, 'lokasi' => 'Ruang Seni & Aula', 'deskripsi' => 'Olahan vokal dan ansambel musik sekolah'],
            ['kode' => 'PAN', 'nama' => 'Panahan (Archery)', 'kategori' => 'olahraga', 'kuota' => 20, 'lokasi' => 'Arena Panahan Yayasan', 'deskripsi' => 'Olahraga memanah untuk melatih fokus dan ketenangan'],
            ['kode' => 'QIR', 'nama' => 'Qiroatul Qur\'an & Tilawah', 'kategori' => 'keagamaan', 'kuota' => 30, 'lokasi' => 'Masjid Putra Harapan', 'deskripsi' => 'Pendalaman seni baca Al-Qur\'an, tilawah, dan muhadhoroh'],
        ];

        $k13Codes = ['PRM', 'FTS', 'PNK', 'HDR', 'PMR', 'KIR', 'MRW', 'TRI', 'HFZ', 'DKS'];

        foreach ($units as $unit) {
            $catalog = match ($unit->jenjang) {
                'TPA', 'PG', 'TK' => $paudEkskul,
                'SD' => $sdEkskul,
                default => $menengahEkskul,
            };

            $pembinaList = Karyawan::where('unit_id', $unit->id)
                ->where('is_aktif', true)
                ->orderBy('id')
                ->get();
            $rooms = Ruang::whereHas('bangunan', fn ($q) => $q->where('unit_id', $unit->id))
                ->orderBy('id')
                ->get();

            foreach ($catalog as $idx => $item) {
                $pembina = $pembinaList->isNotEmpty() ? $pembinaList[$idx % $pembinaList->count()] : null;
                $ruang = $rooms->isNotEmpty() && ($idx % 2 === 0) ? $rooms[$idx % $rooms->count()] : null;
                $round = intdiv($idx, count(self::DAYS));
                $jamMulai = $round === 0 ? '15:00:00' : '16:15:00';
                $jamSelesai = $round === 0 ? '16:15:00' : '17:30:00';

                $ekskul = Ekstrakurikuler::updateOrCreate(
                    ['kode_ekskul' => "{$item['kode']}-{$unit->kode_unit}"],
                    [
                        'nama_ekskul' => $item['nama'],
                        'unit_id' => $unit->id,
                        'pembina_id' => $pembina?->id,
                        'ruang_id' => $ruang?->id,
                        'kategori' => $item['kategori'],
                        'kuota_default' => $item['kuota'],
                        'hari' => self::DAYS[$idx % count(self::DAYS)],
                        'jam_mulai' => $jamMulai,
                        'jam_selesai' => $jamSelesai,
                        'lokasi' => $item['lokasi'],
                        'is_aktif' => true,
                        'deskripsi' => $item['deskripsi'],
                    ]
                );

                // Di Kurikulum Merdeka (Permendikbudristek 12/2024), keikutsertaan Pramuka & seluruh ekskul bersifat pilihan.
                if ($kumer) {
                    $kumer->ekstrakurikuler()->syncWithoutDetaching([
                        $ekskul->id => ['is_wajib' => false],
                    ]);
                }

                // Di K-13, Pramuka wajib diambil seluruh siswa sementara ekskul lain bersifat pilihan.
                if ($k13 && in_array($item['kode'], $k13Codes, true)) {
                    $k13->ekstrakurikuler()->syncWithoutDetaching([
                        $ekskul->id => ['is_wajib' => $item['kode'] === 'PRM'],
                    ]);
                }
            }
        }
    }
}
