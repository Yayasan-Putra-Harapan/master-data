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
        $units = Unit::where('is_aktif', true)->orderBy('id')->get();
        $k13 = Kurikulum::where('kode_kurikulum', 'K13-2013')->first();
        $kumer = Kurikulum::where('kode_kurikulum', 'KUMER-2026')->first();

        $tpaEkskul = [
            ['kode' => 'THF', 'nama' => 'Tahfidz Doa & Surat Pendek Cilik', 'kategori' => 'keagamaan', 'kuota' => 20, 'lokasi' => 'Aula Sentra Terpadu TPA & PG', 'deskripsi' => 'Pembiasaan hafalan doa harian dan surat pendek untuk anak TPA'],
            ['kode' => 'MRW', 'nama' => 'Mewarnai & Motorik Ceria', 'kategori' => 'seni_budaya', 'kuota' => 20, 'lokasi' => 'Ruang Bermain TPA', 'deskripsi' => 'Pelatihan kreativitas warna dan koordinasi motorik halus'],
            ['kode' => 'GRK', 'nama' => 'Gerak & Lagu Islami', 'kategori' => 'seni_budaya', 'kuota' => 20, 'lokasi' => 'Aula Sentra Terpadu TPA & PG', 'deskripsi' => 'Senam irama ceria dan lagu anak Islami'],
        ];

        $pgEkskul = [
            ['kode' => 'HFZ', 'nama' => 'Tahfidz Juz \'Amma Cilik', 'kategori' => 'keagamaan', 'kuota' => 25, 'lokasi' => 'Aula Mini & Sentra Tahfidz PG', 'deskripsi' => 'Pembiasaan hafalan surat pendek dan adab Islami'],
            ['kode' => 'MRW', 'nama' => 'Melukis & Kaligrafi Anak', 'kategori' => 'seni_budaya', 'kuota' => 25, 'lokasi' => 'Ruang Kelas PG', 'deskripsi' => 'Pengembangan kreativitas seni rupa dan huruf hijaiyah anak usia dini'],
            ['kode' => 'TRI', 'nama' => 'Tari Kreasi Nusantara & Senam Anak', 'kategori' => 'olahraga', 'kuota' => 25, 'lokasi' => 'Halaman Bermain TPA/PG', 'deskripsi' => 'Pelatihan gerak, irama, dan motorik anak'],
            ['kode' => 'SNC', 'nama' => 'Sains Eksperimen Ceria', 'kategori' => 'akademik_ilmiah', 'kuota' => 20, 'lokasi' => 'Perpustakaan Ramah Anak', 'deskripsi' => 'Pengenalan sains sederhana yang menyenangkan'],
        ];

        $sdEkskul = [
            ['kode' => 'PRM', 'nama' => 'Pramuka Siaga & Penggalang', 'kategori' => 'wajib', 'kuota' => 45, 'lokasi' => 'Lapangan Utama SD Putra Harapan', 'deskripsi' => 'Kegiatan kepramukaan pembentukan kemandirian dan akhlak siswa SD'],
            ['kode' => 'THF', 'nama' => 'Tahfidz & Tartil Qur\'an', 'kategori' => 'keagamaan', 'kuota' => 35, 'lokasi' => 'Mushola Al-Ikhlas SD', 'deskripsi' => 'Bimbingan tahsin qiro\'ah dan akselerasi hafalan juz 29-30'],
            ['kode' => 'HDR', 'nama' => 'Hadroh & Rebana SD', 'kategori' => 'keagamaan', 'kuota' => 25, 'lokasi' => 'Mushola Al-Ikhlas SD', 'deskripsi' => 'Seni musik Islami rebana dan sholawat'],
            ['kode' => 'TPS', 'nama' => 'Tapak Suci / Pencak Silat', 'kategori' => 'olahraga', 'kuota' => 35, 'lokasi' => 'Aula & Lapangan SD', 'deskripsi' => 'Bela diri Islami untuk ketangkasan dan sportivitas siswa'],
            ['kode' => 'FTS', 'nama' => 'Futsal SD Putra Harapan', 'kategori' => 'olahraga', 'kuota' => 30, 'lokasi' => 'Lapangan Futsal Yayasan', 'deskripsi' => 'Latihan teknik dasar dan kekompakan tim futsal SD'],
            ['kode' => 'PAN', 'nama' => 'Panahan Cilik (Archery)', 'kategori' => 'olahraga', 'kuota' => 20, 'lokasi' => 'Arena Panahan Putra Harapan', 'deskripsi' => 'Olahraga sunnah memanah untuk melatih konsentrasi dan disiplin'],
            ['kode' => 'DKS', 'nama' => 'Dokter Kecil & UKS', 'kategori' => 'pilihan', 'kuota' => 25, 'lokasi' => 'Aula & Ruang UKS SD', 'deskripsi' => 'Pembinaan kesehatan sekolah, P3K, dan kader hidup bersih'],
            ['kode' => 'RBT', 'nama' => 'Robotika & Koding Anak', 'kategori' => 'akademik_ilmiah', 'kuota' => 24, 'lokasi' => 'Lab Komputer & Koding SD', 'deskripsi' => 'Logika pemrograman visual dan perakitan robot dasar'],
        ];

        $smpEkskul = [
            ['kode' => 'PRM', 'nama' => 'Pramuka Penggalang SMP', 'kategori' => 'wajib', 'kuota' => 45, 'lokasi' => 'Lapangan Upacara Utama', 'deskripsi' => 'Pendidikan kepramukaan, kepemimpinan, dan survival'],
            ['kode' => 'ROH', 'nama' => 'Tahfidz & Tilawah (Rohis)', 'kategori' => 'keagamaan', 'kuota' => 35, 'lokasi' => 'Mushola SMP Putra Harapan', 'deskripsi' => 'Pendalaman tilawah Al-Qur\'an, tahfidz, dan khitobah'],
            ['kode' => 'HDR', 'nama' => 'Hadroh & Nasyid SMP', 'kategori' => 'keagamaan', 'kuota' => 25, 'lokasi' => 'Mushola SMP Putra Harapan', 'deskripsi' => 'Seni musik Islami hadroh dan vokal nasyid'],
            ['kode' => 'TPS', 'nama' => 'Tapak Suci / Pencak Silat', 'kategori' => 'olahraga', 'kuota' => 30, 'lokasi' => 'Aula Mini SMP', 'deskripsi' => 'Seni bela diri prestasi dan penguatan fisik siswa'],
            ['kode' => 'FTS', 'nama' => 'Futsal SMP Putra Harapan', 'kategori' => 'olahraga', 'kuota' => 30, 'lokasi' => 'Lapangan Futsal Yayasan', 'deskripsi' => 'Pembinaan atlet futsal pelajar tingkat kabupaten'],
            ['kode' => 'PAN', 'nama' => 'Panahan (Archery) SMP', 'kategori' => 'olahraga', 'kuota' => 20, 'lokasi' => 'Arena Panahan Yayasan', 'deskripsi' => 'Latihan teknik panahan standar pelajar'],
            ['kode' => 'PMR', 'nama' => 'Palang Merah Remaja (PMR Madya)', 'kategori' => 'pilihan', 'kuota' => 30, 'lokasi' => 'Aula Mini & UKS SMP', 'deskripsi' => 'Keterampilan kepalangmerahan dan tanggap darurat'],
            ['kode' => 'KIR', 'nama' => 'Karya Ilmiah Remaja (KIR & Sains)', 'kategori' => 'akademik_ilmiah', 'kuota' => 25, 'lokasi' => 'Lab IPA Terpadu SMP', 'deskripsi' => 'Eksperimen ilmiah dan persiapan olimpiade sains'],
            ['kode' => 'RBT', 'nama' => 'Robotika & IoT SMP', 'kategori' => 'akademik_ilmiah', 'kuota' => 24, 'lokasi' => 'Lab Komputer & Bahasa SMP', 'deskripsi' => 'Perakitan mikrokontroler, sensor, dan pemrograman dasar'],
            ['kode' => 'ENG', 'nama' => 'English Club & Public Speaking', 'kategori' => 'akademik_ilmiah', 'kuota' => 25, 'lokasi' => 'Perpustakaan SMP', 'deskripsi' => 'Pengembangan kecakapan berbahasa Inggris dan pidato'],
        ];

        $smaEkskul = [
            ['kode' => 'PRM', 'nama' => 'Pramuka Penegak SMA', 'kategori' => 'wajib', 'kuota' => 50, 'lokasi' => 'Lapangan Upacara Utama', 'deskripsi' => 'Kepramukaan penegak dan pembinaan kepemimpinan'],
            ['kode' => 'ROH', 'nama' => 'Rohis, Tahfidz & Kajian Islam', 'kategori' => 'keagamaan', 'kuota' => 40, 'lokasi' => 'Masjid An-Nur SMA Putra Harapan', 'deskripsi' => 'Kajian keislaman, tahfidz, dan dakwah pelajar'],
            ['kode' => 'HDR', 'nama' => 'Hadroh & Seni Nasyid SMA', 'kategori' => 'keagamaan', 'kuota' => 25, 'lokasi' => 'Masjid An-Nur SMA Putra Harapan', 'deskripsi' => 'Pembinaan seni musik Islami dan festival nasyid'],
            ['kode' => 'PSK', 'nama' => 'Paskibra SMA Putra Harapan', 'kategori' => 'pilihan', 'kuota' => 35, 'lokasi' => 'Lapangan Upacara SMA', 'deskripsi' => 'Pasukan pengibar bendera, kedisiplinan, dan baris-berbaris'],
            ['kode' => 'PMR', 'nama' => 'Palang Merah Remaja (PMR Wira)', 'kategori' => 'pilihan', 'kuota' => 30, 'lokasi' => 'Aula SMA & Ruang UKS', 'deskripsi' => 'Pendidikan relawan kesehatan remaja'],
            ['kode' => 'FTS', 'nama' => 'Futsal SMA Putra Harapan', 'kategori' => 'olahraga', 'kuota' => 30, 'lokasi' => 'Lapangan Futsal Yayasan', 'deskripsi' => 'Latihan tim inti futsal SMA'],
            ['kode' => 'BSK', 'nama' => 'Bola Basket SMA', 'kategori' => 'olahraga', 'kuota' => 25, 'lokasi' => 'Lapangan Basket Yayasan', 'deskripsi' => 'Latihan rutin tim basket putra dan putri'],
            ['kode' => 'PAN', 'nama' => 'Panahan (Archery) SMA', 'kategori' => 'olahraga', 'kuota' => 24, 'lokasi' => 'Arena Panahan Yayasan', 'deskripsi' => 'Pembinaan atlet panahan SMA Putra Harapan'],
            ['kode' => 'KIR', 'nama' => 'Karya Ilmiah Remaja & Riset (KIR)', 'kategori' => 'akademik_ilmiah', 'kuota' => 28, 'lokasi' => 'Lab Fisika & Kimia SMA', 'deskripsi' => 'Penelitian terapan sains dan lomba karya tulis ilmiah'],
            ['kode' => 'ENG', 'nama' => 'English Debate & MUN Club', 'kategori' => 'akademik_ilmiah', 'kuota' => 25, 'lokasi' => 'Perpustakaan Riset SMA', 'deskripsi' => 'Debat bahasa Inggris kompetitif dan simulasi diplomasi'],
            ['kode' => 'ITD', 'nama' => 'IT Club, Robotika & Jurnalistik Dakwah', 'kategori' => 'akademik_ilmiah', 'kuota' => 28, 'lokasi' => 'Lab Komputer & Multimedia SMA', 'deskripsi' => 'Pengembangan aplikasi, robotika, dan media dakwah kreatif'],
        ];

        $k13EligibleCodes = ['PRM', 'THF', 'ROH', 'MRW', 'GRK', 'HFZ', 'TRI', 'HDR', 'TPS', 'FTS', 'DKS', 'PMR', 'PSK', 'KIR'];

        foreach ($units as $unitIdx => $unit) {
            $catalog = match ($unit->jenjang) {
                'TPA' => $tpaEkskul,
                'PG' => $pgEkskul,
                'SD' => $sdEkskul,
                'SMP' => $smpEkskul,
                'SMA' => $smaEkskul,
                default => $sdEkskul,
            };

            $pembinaList = Karyawan::where('unit_id', $unit->id)
                ->where('is_aktif', true)
                ->orderBy('id')
                ->get();

            // Gedung terpadu TPA & PG terikat ke PG; TPA menggunakan ruang_id null agar lolos audit konsistensi unit.
            $rooms = $unit->jenjang === 'TPA'
                ? collect()
                : Ruang::whereHas('bangunan', fn ($q) => $q->where('unit_id', $unit->id))
                    ->whereIn('fungsi', ['aula', 'ibadah', 'laboratorium', 'perpustakaan', 'lainnya'])
                    ->orderBy('id')
                    ->get();

            foreach ($catalog as $idx => $item) {
                $pembina = $pembinaList->isNotEmpty() ? $pembinaList[$idx % $pembinaList->count()] : null;
                $ruang = $rooms->isNotEmpty() && ($idx % 2 === 1) ? $rooms[$idx % $rooms->count()] : null;
                $dayIndex = ($idx + $unitIdx) % count(self::DAYS);
                $round = intdiv($idx, count(self::DAYS));
                $jamMulai = $round === 0 ? '15:00:00' : '16:15:00';
                $jamSelesai = $round === 0 ? '16:15:00' : '17:30:00';

                $ekskul = Ekstrakurikuler::withTrashed()->updateOrCreate(
                    ['kode_ekskul' => "{$item['kode']}-{$unit->kode_unit}"],
                    [
                        'nama_ekskul' => $item['nama'],
                        'unit_id' => $unit->id,
                        'pembina_id' => $pembina?->id,
                        'ruang_id' => $ruang?->id,
                        'kategori' => $item['kategori'],
                        'kuota_default' => $item['kuota'],
                        'hari' => self::DAYS[$dayIndex],
                        'jam_mulai' => $jamMulai,
                        'jam_selesai' => $jamSelesai,
                        'lokasi' => $item['lokasi'],
                        'is_aktif' => true,
                        'deskripsi' => $item['deskripsi'],
                        'deleted_at' => null,
                    ]
                );

                // Kurikulum Merdeka: Pramuka & seluruh ekskul bersifat pilihan.
                if ($kumer) {
                    $kumer->ekstrakurikuler()->syncWithoutDetaching([
                        $ekskul->id => ['is_wajib' => false],
                    ]);
                }

                // Kurikulum 2013: Pramuka wajib bagi seluruh siswa.
                if ($k13 && in_array($item['kode'], $k13EligibleCodes, true)) {
                    $k13->ekstrakurikuler()->syncWithoutDetaching([
                        $ekskul->id => ['is_wajib' => $item['kode'] === 'PRM'],
                    ]);
                }
            }
        }
    }
}
