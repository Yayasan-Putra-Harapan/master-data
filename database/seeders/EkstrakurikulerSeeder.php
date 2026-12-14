<?php

namespace Database\Seeders;

use App\Models\Ekstrakurikuler;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class EkstrakurikulerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $units = Unit::where('is_aktif', true)->get();

        $paudEkskul = [
            ['kode' => 'MRW', 'nama' => 'Mewarnai & Melukis', 'kategori' => 'seni_budaya', 'kuota' => 20, 'deskripsi' => 'Pengembangan kreativitas seni rupa anak usia dini'],
            ['kode' => 'TRI', 'nama' => 'Tari Kreasi Anak', 'kategori' => 'seni_budaya', 'kuota' => 20, 'deskripsi' => 'Pelatihan gerak, irama, dan motorik anak'],
            ['kode' => 'HFZ', 'nama' => 'Tahfidz Juz Amma Cilik', 'kategori' => 'keagamaan', 'kuota' => 25, 'deskripsi' => 'Pembiasaan hafalan surat pendek dan doa harian'],
        ];

        $sdEkskul = [
            ['kode' => 'PRM', 'nama' => 'Pramuka Siaga & Penggalang', 'kategori' => 'wajib', 'kuota' => 45, 'deskripsi' => 'Kegiatan kepramukaan wajib siswa sekolah dasar'],
            ['kode' => 'FTS', 'nama' => 'Futsal', 'kategori' => 'olahraga', 'kuota' => 25, 'deskripsi' => 'Latihan teknik dasar dan kerja sama tim futsal'],
            ['kode' => 'PNK', 'nama' => 'Pencak Silat', 'kategori' => 'olahraga', 'kuota' => 30, 'deskripsi' => 'Pembinaan bela diri tradisional dan ketangkasan'],
            ['kode' => 'HDR', 'nama' => 'Hadroh & Rebana', 'kategori' => 'keagamaan', 'kuota' => 20, 'deskripsi' => 'Seni musik islami dan sholawat'],
            ['kode' => 'RBT', 'nama' => 'Robotika & Coding Dasar', 'kategori' => 'akademik_ilmiah', 'kuota' => 20, 'deskripsi' => 'Pengenalan logika pemrograman visual dan robotika'],
            ['kode' => 'DKS', 'nama' => 'Dokter Kecil (UKS)', 'kategori' => 'pilihan', 'kuota' => 20, 'deskripsi' => 'Edukasi kesehatan sekolah dan pertolongan pertama'],
        ];

        $menengahEkskul = [
            ['kode' => 'PRM', 'nama' => 'Pramuka', 'kategori' => 'wajib', 'kuota' => 50, 'deskripsi' => 'Kegiatan kepramukaan wajib pembentukan karakter dan kemandirian'],
            ['kode' => 'FTS', 'nama' => 'Futsal', 'kategori' => 'olahraga', 'kuota' => 30, 'deskripsi' => 'Pembinaan atlet futsal sekolah'],
            ['kode' => 'BSK', 'nama' => 'Bola Basket', 'kategori' => 'olahraga', 'kuota' => 25, 'deskripsi' => 'Latihan rutin dan kompetisi tim basket'],
            ['kode' => 'PMR', 'nama' => 'Palang Merah Remaja (PMR)', 'kategori' => 'pilihan', 'kuota' => 30, 'deskripsi' => 'Kepalangmerahan dan pertolongan pertama'],
            ['kode' => 'KIR', 'nama' => 'Karya Ilmiah Remaja (KIR)', 'kategori' => 'akademik_ilmiah', 'kuota' => 25, 'deskripsi' => 'Riset sains terapan dan penulisan ilmiah'],
            ['kode' => 'RBT', 'nama' => 'Robotika & IoT', 'kategori' => 'akademik_ilmiah', 'kuota' => 20, 'deskripsi' => 'Perakitan mikrokontroler, sensor, dan pemrograman'],
            ['kode' => 'ENGC', 'nama' => 'English Debate & Club', 'kategori' => 'akademik_ilmiah', 'kuota' => 25, 'deskripsi' => 'Pengembangan kemampuan berbahasa Inggris dan debat'],
            ['kode' => 'HDR', 'nama' => 'Hadroh & Marawis', 'kategori' => 'keagamaan', 'kuota' => 25, 'deskripsi' => 'Seni musik islami dan syiar'],
            ['kode' => 'PAD', 'nama' => 'Paduan Suara & Musik', 'kategori' => 'seni_budaya', 'kuota' => 30, 'deskripsi' => 'Olahan vokal dan ansambel musik sekolah'],
        ];

        $boardingEkskul = [
            ['kode' => 'PRM', 'nama' => 'Pramuka Santri', 'kategori' => 'wajib', 'kuota' => 50, 'deskripsi' => 'Kepramukaan dan kedisiplinan santri asrama'],
            ['kode' => 'QIR', 'nama' => 'Qiroatul Qur\'an & Tilawah', 'kategori' => 'keagamaan', 'kuota' => 30, 'deskripsi' => 'Pendalaman seni baca Al-Qur\'an dan tahsin'],
            ['kode' => 'KHT', 'nama' => 'Kaligrafi & Khot Arab', 'kategori' => 'seni_budaya', 'kuota' => 25, 'deskripsi' => 'Seni menulis indah huruf Arab'],
            ['kode' => 'PAN', 'nama' => 'Panahan (Archery)', 'kategori' => 'olahraga', 'kuota' => 20, 'deskripsi' => 'Olahraga sunnah memanah fokus dan ketenangan'],
            ['kode' => 'MHD', 'nama' => 'Muhadhoroh 3 Bahasa', 'kategori' => 'akademik_ilmiah', 'kuota' => 40, 'deskripsi' => 'Latihan pidato Bahasa Arab, Inggris, dan Indonesia'],
        ];

        foreach ($units as $unit) {
            $catalog = match ($unit->jenjang) {
                'TPA', 'PG', 'TK' => $paudEkskul,
                'SD' => $sdEkskul,
                'SMP_BOARDING', 'SMA_BOARDING' => $boardingEkskul,
                default => $menengahEkskul,
            };

            foreach ($catalog as $item) {
                Ekstrakurikuler::firstOrCreate(
                    ['kode_ekskul' => "{$item['kode']}-{$unit->kode_unit}"],
                    [
                        'nama_ekskul' => $item['nama'],
                        'unit_id' => $unit->id,
                        'kategori' => $item['kategori'],
                        'kuota_default' => $item['kuota'],
                        'is_aktif' => true,
                        'deskripsi' => $item['deskripsi'],
                    ]
                );
            }
        }
    }
}
