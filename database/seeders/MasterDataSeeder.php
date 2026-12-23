<?php

namespace Database\Seeders;

use App\Models\Alumni;
use App\Models\Karyawan;
use App\Models\OrangTua;
use App\Models\Siswa;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\Support\BanyumasRealisticData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MasterDataSeeder extends Seeder
{
    /**
     * Definisi staf dan guru per unit sesuai target Yayasan Putra Harapan (TPA 10, PG 10, SD 20, SMP 20, SMA 20).
     *
     * @return array<string, list<array{nama: string, jk: string, roles: list<string>, pendidikan: string}>>
     */
    public static function staffCatalogByUnit(): array
    {
        return [
            'TPA' => [
                ['nama' => 'Ustadzah Fatimah Azzahra, S.Pd.AUD.', 'jk' => 'P', 'roles' => ['kepala_sekolah', 'guru'], 'pendidikan' => 'S1 PAUD'],
                ['nama' => 'Rina Sulistyorini, S.Pd.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S1 Pendidikan Islam Anak Usia Dini'],
                ['nama' => 'Aisyah Nur Rahmawati, S.Pd.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S1 PAUD'],
                ['nama' => 'Lestari Putri Utami, S.Pd.I.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S1 Pendidikan Agama Islam'],
                ['nama' => 'Rizky Maulana Hakim, S.Psi.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S1 Psikologi Pendidikan'],
                ['nama' => 'Nadia Permata Kusuma, S.Pd.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S1 Pendidikan'],
                ['nama' => 'Siti Aminah Handayani', 'jk' => 'P', 'roles' => ['administrasi'], 'pendidikan' => 'D3 Administrasi Perkantoran'],
                ['nama' => 'Dian Pratiwi, A.Md.', 'jk' => 'P', 'roles' => ['keuangan'], 'pendidikan' => 'D3 Akuntansi'],
                ['nama' => 'Sri Wahyuni Ningsih', 'jk' => 'P', 'roles' => ['staf'], 'pendidikan' => 'SMA / Pengasuhan PAUD'],
                ['nama' => 'Nurhayati Khasanah', 'jk' => 'P', 'roles' => ['staf'], 'pendidikan' => 'SMA / Pengasuhan PAUD'],
            ],
            'PG' => [
                ['nama' => 'Siti Nurhaliza, S.Pd.AUD.', 'jk' => 'P', 'roles' => ['kepala_sekolah', 'guru'], 'pendidikan' => 'S1 PAUD'],
                ['nama' => 'Fitria Wulandari, S.Pd.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S1 Pendidikan Anak Usia Dini'],
                ['nama' => 'Ratna Kusumaningrum, S.Pd.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S1 PG-PAUD'],
                ['nama' => 'Salma Khairunnisa, S.Pd.I.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S1 Pendidikan Agama Islam'],
                ['nama' => 'Galih Prakoso, S.Sn.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S1 Pendidikan Seni'],
                ['nama' => 'Melati Anggraini, S.Pd.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S1 PAUD'],
                ['nama' => 'Hana Maharani, S.Pd.', 'jk' => 'P', 'roles' => ['guru', 'pustakawan'], 'pendidikan' => 'S1 Pendidikan Bahasa'],
                ['nama' => 'Arif Budiman, S.E.', 'jk' => 'L', 'roles' => ['keuangan'], 'pendidikan' => 'S1 Akuntansi'],
                ['nama' => 'Yulianti Susanti, A.Md.', 'jk' => 'P', 'roles' => ['administrasi'], 'pendidikan' => 'D3 Sekretaris'],
                ['nama' => 'Taufik Hidayat, S.Or.', 'jk' => 'L', 'roles' => ['staf'], 'pendidikan' => 'S1 Ilmu Keolahragaan'],
            ],
            'SD' => [
                ['nama' => 'Bambang Santoso, M.Pd.', 'jk' => 'L', 'roles' => ['kepala_sekolah', 'guru'], 'pendidikan' => 'S2 Pendidikan Dasar'],
                ['nama' => 'Rahmat Hidayatullah, S.Pd.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S1 PGSD'],
                ['nama' => 'Siti Maryam Puspitasari, S.Pd.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S1 PGSD'],
                ['nama' => 'Ahmad Fauzan, M.Pd.I.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S2 Pendidikan Agama Islam'],
                ['nama' => 'Nurul Azizah, Lc.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S1 Bahasa Arab & Syariah'],
                ['nama' => 'Hendra Wijaya, S.Si.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S1 Pendidikan Matematika'],
                ['nama' => 'Dewi Kartika Sari, S.Pd.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S1 Pendidikan Bahasa Inggris'],
                ['nama' => 'Bagus Setiawan, S.Pd.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S1 PGSD'],
                ['nama' => 'Eka Purnamasari, S.Pd.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S1 Pendidikan Bahasa Indonesia'],
                ['nama' => 'Muhammad Yusuf, S.Pd.I.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S1 Ilmu Al-Qur\'an & Tafsir'],
                ['nama' => 'Novi Kurniawati, S.Pd.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S1 Pendidikan IPA'],
                ['nama' => 'Ilham Ramadhan, S.Pd.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S1 PJOK'],
                ['nama' => 'Rani Widiyanti, S.Pd.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S1 Pendidikan Bahasa Jawa'],
                ['nama' => 'Farid Kurniawan, S.Kom.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S1 Pendidikan TIK'],
                ['nama' => 'Anisa Fadhilah, S.Pd.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S1 Pendidikan Seni Rupa'],
                ['nama' => 'Dwi Cahyono, A.Md.', 'jk' => 'L', 'roles' => ['administrasi'], 'pendidikan' => 'D3 Tata Usaha'],
                ['nama' => 'Wahyuni Setyowati, S.E.', 'jk' => 'P', 'roles' => ['keuangan'], 'pendidikan' => 'S1 Akuntansi'],
                ['nama' => 'Puji Astuti, S.I.Pust.', 'jk' => 'P', 'roles' => ['pustakawan'], 'pendidikan' => 'S1 Ilmu Perpustakaan'],
                ['nama' => 'Slamet Riyadi', 'jk' => 'L', 'roles' => ['staf'], 'pendidikan' => 'SMK Teknik'],
                ['nama' => 'Endang Lestari, A.Md.Kep.', 'jk' => 'P', 'roles' => ['staf'], 'pendidikan' => 'D3 Keperawatan (UKS)'],
            ],
            'SMP' => [
                ['nama' => 'Drs. Hendro Wibowo, M.M.', 'jk' => 'L', 'roles' => ['kepala_sekolah', 'guru'], 'pendidikan' => 'S2 Manajemen Pendidikan'],
                ['nama' => 'Agus Salim, M.Pd.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S2 Pendidikan Matematika'],
                ['nama' => 'Indah Puspita Dewi, S.Pd.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S1 Pendidikan Bahasa Indonesia'],
                ['nama' => 'Eko Prasetyo Utomo, S.Si.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S1 Pendidikan Fisika & IPA'],
                ['nama' => 'Nisa Fadilah, S.Pd.I.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S1 Pendidikan Agama Islam'],
                ['nama' => 'Dodi Kurniawan, S.Kom.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S1 Informatika'],
                ['nama' => 'Rina Oktaviani, S.Pd.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S1 Pendidikan IPS'],
                ['nama' => 'Ustadz Hasan Al-Banna, Lc.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S1 Syariah & Bahasa Arab'],
                ['nama' => 'Lia Mar\'atus Sholihah, S.Pd.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S1 Pendidikan Bahasa Inggris'],
                ['nama' => 'Teguh Pamungkas, S.Pd.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S1 PPKn'],
                ['nama' => 'Bayu Setyo Nugroho, S.Or.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S1 Pendidikan Jasmani'],
                ['nama' => 'Sekar Ayu Cahyaningrum, S.Pd.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S1 Pendidikan Bahasa Jawa'],
                ['nama' => 'Ustadzah Zahra Humaira, S.Ag.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S1 Ilmu Al-Qur\'an & Tahfidz'],
                ['nama' => 'Dimas Adi Saputra, S.Sn.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S1 Pendidikan Seni & Prakarya'],
                ['nama' => 'Ustadz Hanif Mubarok', 'jk' => 'L', 'roles' => ['musyrif'], 'pendidikan' => 'Ma\'had Aly Kepesantrenan'],
                ['nama' => 'Ustadzah Khadijah Salma', 'jk' => 'P', 'roles' => ['musyrif'], 'pendidikan' => 'S1 Pendidikan Islam'],
                ['nama' => 'Retno Winarni, S.I.Pust.', 'jk' => 'P', 'roles' => ['pustakawan'], 'pendidikan' => 'S1 Ilmu Perpustakaan'],
                ['nama' => 'Purnomo Subekti, S.E.', 'jk' => 'L', 'roles' => ['keuangan'], 'pendidikan' => 'S1 Ekonomi Akuntansi'],
                ['nama' => 'Tuti Mardiyani, A.Md.', 'jk' => 'P', 'roles' => ['administrasi'], 'pendidikan' => 'D3 Administrasi'],
                ['nama' => 'Joko Susilo, A.Md.', 'jk' => 'L', 'roles' => ['staf'], 'pendidikan' => 'D3 Laboran Sains'],
            ],
            'SMA' => [
                ['nama' => 'Dr. Tri Wulandari, M.Pd.', 'jk' => 'P', 'roles' => ['kepala_sekolah', 'guru'], 'pendidikan' => 'S3 Manajemen Pendidikan'],
                ['nama' => 'Dr. Bambang Hermanto, M.Pd.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S3 Pendidikan Matematika'],
                ['nama' => 'Yuniarti Larasati, M.Si.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S2 Pendidikan Kimia'],
                ['nama' => 'Wahyu Ramadhan, M.Pd.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S2 Pendidikan Bahasa Inggris'],
                ['nama' => 'Khadijah Amalia, M.Ag.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S2 Pendidikan Agama Islam'],
                ['nama' => 'Reza Firmansyah, M.Kom.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S2 Ilmu Komputer'],
                ['nama' => 'Kartini Puspitasari, M.E.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S2 Pendidikan Ekonomi'],
                ['nama' => 'Irwan Setiyawan, S.Si., M.Pd.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S2 Pendidikan Fisika'],
                ['nama' => 'Sri Hartini, M.Pd.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S2 Pendidikan Biologi'],
                ['nama' => 'Fajar Setyadi, S.Pd.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S1 Pendidikan Sejarah & Geografi'],
                ['nama' => 'Nuning Hidayah, S.Sos., M.Pd.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S2 Sosiologi & PPKn'],
                ['nama' => 'Arifin Mustofa, Lc., M.A.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S2 Bahasa Arab & Tafsir'],
                ['nama' => 'Danang Wicaksono, M.Pd.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S2 Pendidikan Bahasa Indonesia'],
                ['nama' => 'Intan Cahyani, S.Pd.', 'jk' => 'P', 'roles' => ['guru'], 'pendidikan' => 'S1 Seni Budaya & Bahasa Jawa'],
                ['nama' => 'Bima Adriansyah, M.Or.', 'jk' => 'L', 'roles' => ['guru'], 'pendidikan' => 'S2 Pendidikan Jasmani'],
                ['nama' => 'Ustadz Syamsul Arifin, Lc.', 'jk' => 'L', 'roles' => ['musyrif'], 'pendidikan' => 'S1 Al-Azhar Kairo'],
                ['nama' => 'Ustadzah Nafisah Azzahra', 'jk' => 'P', 'roles' => ['musyrif'], 'pendidikan' => 'S1 Tafsir Hadits'],
                ['nama' => 'Sumiati Kurniasari, S.I.Pust.', 'jk' => 'P', 'roles' => ['pustakawan'], 'pendidikan' => 'S1 Ilmu Perpustakaan'],
                ['nama' => 'Haryanto Kuswanto, S.E.', 'jk' => 'L', 'roles' => ['keuangan'], 'pendidikan' => 'S1 Akuntansi'],
                ['nama' => 'Nining Setiyawati, S.AP.', 'jk' => 'P', 'roles' => ['administrasi'], 'pendidikan' => 'S1 Administrasi Publik'],
            ],
        ];
    }

    /**
     * Jumlah siswa aktif realistis sesuai ketentuan yayasan (TPA 32, PG 50, SD 200, SMP 100, SMA 100).
     *
     * @return array<string, array{total: int, boarding: int}>
     */
    public static function studentTargetsByUnit(): array
    {
        return [
            'TPA' => ['total' => 32, 'boarding' => 0],
            'PG' => ['total' => 50, 'boarding' => 0],
            'SD' => ['total' => 200, 'boarding' => 0],
            'SMP' => ['total' => 100, 'boarding' => 36],
            'SMA' => ['total' => 100, 'boarding' => 40],
        ];
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Akun Administrator Yayasan (pertahankan kredensial & data admin bila sudah ada di production).
        User::firstOrCreate(
            ['email' => 'admin@yayasan.ac.id'],
            [
                'name' => 'Administrator Yayasan',
                'role' => 'superadmin',
                'unit_id' => null,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'is_aktif' => true,
            ]
        );

        // 2. Unit Pendidikan Putra Harapan (5 Jenjang: TPA, PG, SD, SMP, SMA).
        $unitsData = [
            [
                'kode_unit' => 'TPA',
                'nama_unit' => 'TPA Putra Harapan',
                'jenjang' => 'TPA',
                'alamat' => 'Jl. Kompol Sumarto No. 98, Karangjambu, Purwokerto Utara, Kab. Banyumas',
                'telepon' => '0281-635110',
                'email' => 'tpa@putraharapan.sch.id',
                'kepala_sekolah' => 'Ustadzah Fatimah Azzahra, S.Pd.AUD.',
                'is_aktif' => true,
            ],
            [
                'kode_unit' => 'PG',
                'nama_unit' => 'Playgroup Putra Harapan',
                'jenjang' => 'PG',
                'alamat' => 'Jl. Kompol Sumarto No. 100, Karangjambu, Purwokerto Utara, Kab. Banyumas',
                'telepon' => '0281-635111',
                'email' => 'pg@putraharapan.sch.id',
                'kepala_sekolah' => 'Siti Nurhaliza, S.Pd.AUD.',
                'is_aktif' => true,
            ],
            [
                'kode_unit' => 'SD',
                'nama_unit' => 'SD Islam Terpadu Putra Harapan',
                'jenjang' => 'SD',
                'alamat' => 'Jl. Kompol Sumarto No. 102, Karangjambu, Purwokerto Utara, Kab. Banyumas',
                'telepon' => '0281-635113',
                'email' => 'sd@putraharapan.sch.id',
                'kepala_sekolah' => 'Bambang Santoso, M.Pd.',
                'is_aktif' => true,
            ],
            [
                'kode_unit' => 'SMP',
                'nama_unit' => 'SMP Islam Terpadu Putra Harapan',
                'jenjang' => 'SMP',
                'alamat' => 'Jl. Dr. Soeparno No. 45, Arcawinangun, Purwokerto Timur, Kab. Banyumas',
                'telepon' => '0281-635114',
                'email' => 'smp@putraharapan.sch.id',
                'kepala_sekolah' => 'Drs. Hendro Wibowo, M.M.',
                'is_aktif' => true,
            ],
            [
                'kode_unit' => 'SMA',
                'nama_unit' => 'SMA Islam Terpadu Putra Harapan',
                'jenjang' => 'SMA',
                'alamat' => 'Jl. Dr. Soeparno No. 47, Arcawinangun, Purwokerto Timur, Kab. Banyumas',
                'telepon' => '0281-635115',
                'email' => 'sma@putraharapan.sch.id',
                'kepala_sekolah' => 'Dr. Tri Wulandari, M.Pd.',
                'is_aktif' => true,
            ],
        ];

        $unitsByCode = [];
        foreach ($unitsData as $data) {
            $unitsByCode[$data['kode_unit']] = Unit::updateOrCreate(['kode_unit' => $data['kode_unit']], $data);
        }

        // 3. Guru & Karyawan per Unit (Total 80 SDM realistis Banyumas)
        $staffSeq = 1;
        $unitIndexMap = ['TPA' => 1, 'PG' => 2, 'SD' => 3, 'SMP' => 4, 'SMA' => 5];

        foreach (self::staffCatalogByUnit() as $kodeUnit => $staffList) {
            $unit = $unitsByCode[$kodeUnit];
            $uCode = $unitIndexMap[$kodeUnit];
            $uLower = strtolower($kodeUnit);

            foreach ($staffList as $idx => $person) {
                $slot = $idx + 1;
                $birthYear = 1974 + (($staffSeq * 3) % 24);
                $birthMonth = (($staffSeq * 2) % 12) + 1;
                $birthDay = (($staffSeq * 5) % 27) + 1;
                $birthDate = sprintf('%04d-%02d-%02d', $birthYear, $birthMonth, $birthDay);

                $joinYear = 2016 + ($staffSeq % 9);
                $joinDate = sprintf('%04d-07-01', min(2025, $joinYear));

                $nip = sprintf('19%02d%02d%02d%02d%04d', $birthYear % 100, $birthMonth, $joinYear % 100, $uCode, $slot);
                $nik = BanyumasRealisticData::banyumasNik($birthDate, $person['jk'], $staffSeq, $staffSeq);
                $isEducator = in_array('guru', $person['roles'], true) || in_array('kepala_sekolah', $person['roles'], true);
                $nuptk = $isEducator
                    ? sprintf('58%02d76%02d%02d%04d%02d', $uCode, $birthYear % 100, $birthMonth, $slot + 1100, $staffSeq % 99)
                    : null;

                $email = sprintf('sdm.%s.%02d@putraharapan.sch.id', $uLower, $slot);
                $statusPegawai = $slot <= 7 ? 'tetap' : ($slot % 2 === 0 ? 'kontrak' : 'honorer');
                $primaryRole = Karyawan::resolvePrimaryRole($person['roles']) ?? 'staf';

                $karyawan = Karyawan::withTrashed()->updateOrCreate(
                    ['email' => $email],
                    [
                        'nip' => $nip,
                        'nuptk' => $nuptk,
                        'nik' => $nik,
                        'nama' => $person['nama'],
                        'jenis_kelamin' => $person['jk'],
                        'tempat_lahir' => BanyumasRealisticData::banyumasBirthplace($staffSeq),
                        'tanggal_lahir' => $birthDate,
                        'unit_id' => $unit->id,
                        'role' => $primaryRole,
                        'status_kepegawaian' => $statusPegawai,
                        'telepon' => BanyumasRealisticData::banyumasPhone($staffSeq + 500),
                        'alamat' => BanyumasRealisticData::banyumasAddress($staffSeq + 3),
                        'pendidikan_terakhir' => $person['pendidikan'],
                        'tanggal_masuk' => $joinDate,
                        'is_aktif' => true,
                        'deleted_at' => null,
                    ]
                );

                $karyawan->syncRoles($person['roles']);
                $staffSeq++;
            }
        }

        // 4. Orang Tua Banyumas (~385 keluarga unik yang tertaut ke seluruh siswa)
        $incomeOptions = OrangTua::PENGHASILAN_OPTIONS;
        $orangTuaRecords = [];

        for ($i = 1; $i <= 385; $i++) {
            $ayahBirth = sprintf('%04d-%02d-%02d', 1974 + ($i % 20), (($i * 3) % 12) + 1, (($i * 5) % 27) + 1);
            $ibuBirth = sprintf('%04d-%02d-%02d', 1977 + ($i % 19), (($i * 5) % 12) + 1, (($i * 7) % 27) + 1);
            $email = sprintf('wali.ph.%03d@banyumas.id', $i);

            $ayahJob = BanyumasRealisticData::FATHER_JOBS[$i % count(BanyumasRealisticData::FATHER_JOBS)];
            $ibuJob = BanyumasRealisticData::MOTHER_JOBS[$i % count(BanyumasRealisticData::MOTHER_JOBS)];
            $ayahIncome = $incomeOptions[($i % 4) + 2]; // Mayoritas kategori berpenghasilan menengah-stabil
            $ibuIncome = $ibuJob === 'Ibu Rumah Tangga'
                ? 'Tidak Berpenghasilan'
                : $incomeOptions[(($i + 1) % 4) + 1];

            $orangTuaRecords[] = OrangTua::withTrashed()->updateOrCreate(
                ['email' => $email],
                [
                    'no_kk' => BanyumasRealisticData::banyumasKk($i, $i),
                    'nik_ayah' => BanyumasRealisticData::banyumasNik($ayahBirth, 'L', $i + 200, $i),
                    'nama_ayah' => BanyumasRealisticData::adultName($i * 3 + 1, 'L'),
                    'pekerjaan_ayah' => $ayahJob,
                    'penghasilan_ayah' => $ayahIncome,
                    'nik_ibu' => BanyumasRealisticData::banyumasNik($ibuBirth, 'P', $i + 500, $i),
                    'nama_ibu' => BanyumasRealisticData::adultName($i * 5 + 2, 'P'),
                    'pekerjaan_ibu' => $ibuJob,
                    'penghasilan_ibu' => $ibuIncome,
                    'telepon' => BanyumasRealisticData::banyumasPhone($i + 1200),
                    'alamat' => BanyumasRealisticData::banyumasAddress($i),
                    'deleted_at' => null,
                ]
            );
        }

        // 5. Siswa Aktif Realistis (TPA 32, PG 50, SD 200, SMP 100, SMA 100 = 482 Siswa)
        $targets = self::studentTargetsByUnit();
        $studentSeq = 1;
        $activeByUnit = [];

        foreach ($targets as $kodeUnit => $cfg) {
            $unit = $unitsByCode[$kodeUnit];
            $uNum = $unitIndexMap[$kodeUnit];
            $activeByUnit[$kodeUnit] = [];

            $tingkatSpan = match ($kodeUnit) {
                'SD' => [1, 2, 3, 4, 5, 6],
                'SMP' => [7, 8, 9],
                'SMA' => [10, 11, 12],
                default => [1],
            };

            for ($idx = 0; $idx < $cfg['total']; $idx++) {
                $gender = ($studentSeq % 2 === 0) ? 'P' : 'L';
                $nameParts = BanyumasRealisticData::studentName($studentSeq * 7 + $idx, $gender);
                $tingkat = $tingkatSpan[$idx % count($tingkatSpan)];

                $age = match ($kodeUnit) {
                    'TPA' => 2 + ($idx % 3),                  // 2 - 4 tahun (valid TPA: 0-5)
                    'PG' => 4 + ($idx % 2),                   // 4 - 5 tahun (valid PG: 2-8)
                    'SD' => 6 + $tingkat,                     // 7 - 12 tahun (valid SD: 5-16)
                    'SMP' => 6 + $tingkat,                    // 13 - 15 tahun (valid SMP: 10-20)
                    'SMA' => 6 + $tingkat,                    // 16 - 18 tahun (valid SMA: 13-22)
                    default => 10,
                };

                $birthYear = 2026 - $age;
                $birthMonth = (($studentSeq * 3) % 12) + 1;
                $birthDay = (($studentSeq * 7) % 27) + 1;
                $birthDate = sprintf('%04d-%02d-%02d', $birthYear, $birthMonth, $birthDay);

                $angkatan = match ($kodeUnit) {
                    'TPA', 'PG' => 2024 + ($idx % 3),
                    'SD' => max(2021, 2027 - $tingkat),
                    'SMP' => 2027 - ($tingkat - 6),
                    'SMA' => 2027 - ($tingkat - 9),
                    default => 2026,
                };

                $parent = $orangTuaRecords[($studentSeq - 1) % count($orangTuaRecords)];
                $nisn = sprintf('0%02d%02d%05d', $birthYear % 100, $uNum, 10000 + $studentSeq);
                $nis = sprintf('%02d%02d%04d', $angkatan % 100, $uNum, $idx + 1);
                $nik = BanyumasRealisticData::banyumasNik($birthDate, $gender, $studentSeq + 1000, $studentSeq);
                $isBoarding = $idx < $cfg['boarding'];

                $siswa = Siswa::withTrashed()->updateOrCreate(
                    ['nisn' => $nisn],
                    [
                        'nis' => $nis,
                        'nik' => $nik,
                        'nama_lengkap' => $nameParts['full'],
                        'nama_panggilan' => $nameParts['nickname'],
                        'jenis_kelamin' => $gender,
                        'tempat_lahir' => BanyumasRealisticData::banyumasBirthplace($studentSeq + 2),
                        'tanggal_lahir' => $birthDate,
                        'agama' => 'Islam',
                        'unit_id' => $unit->id,
                        'orang_tua_id' => $parent->id,
                        'no_hp' => in_array($kodeUnit, ['SMP', 'SMA'], true)
                            ? BanyumasRealisticData::banyumasPhone($studentSeq + 3000)
                            : null,
                        'alamat' => $parent->alamat,
                        'angkatan' => $angkatan,
                        'status' => 'aktif',
                        'is_boarding' => $isBoarding,
                        'deleted_at' => null,
                    ]
                );

                $activeByUnit[$kodeUnit][] = $siswa;
                $studentSeq++;
            }
        }

        // 6. Alumni Realistis dari Setiap Jenjang (5 Alumni per unit = 25 Catatan Alumni)
        $alumniGradConfigs = [
            'TPA' => ['grad_count' => 3, 'age' => 6, 'angkatan' => 2021, 'tahun_lulus' => 2024, 'next_unit' => 'PG', 'progression' => 2],
            'PG' => ['grad_count' => 3, 'age' => 8, 'angkatan' => 2022, 'tahun_lulus' => 2024, 'next_unit' => 'SD', 'progression' => 2],
            'SD' => ['grad_count' => 3, 'age' => 14, 'angkatan' => 2019, 'tahun_lulus' => 2025, 'next_unit' => 'SMP', 'progression' => 2],
            'SMP' => ['grad_count' => 3, 'age' => 17, 'angkatan' => 2022, 'tahun_lulus' => 2025, 'next_unit' => 'SMA', 'progression' => 2],
            'SMA' => ['grad_count' => 5, 'age' => 20, 'angkatan' => 2022, 'tahun_lulus' => 2025, 'next_unit' => null, 'progression' => 0],
        ];

        $alumniSeq = 1;
        foreach ($alumniGradConfigs as $kodeUnit => $cfg) {
            $unit = $unitsByCode[$kodeUnit];
            $uNum = $unitIndexMap[$kodeUnit];

            // A. Lulusan murni (status siswa = 'lulus')
            for ($g = 0; $g < $cfg['grad_count']; $g++) {
                $gender = ($alumniSeq % 2 === 0) ? 'P' : 'L';
                $nameParts = BanyumasRealisticData::studentName($alumniSeq * 11 + 800, $gender);
                $birthYear = 2026 - $cfg['age'];
                $birthDate = sprintf('%04d-%02d-%02d', $birthYear, (($alumniSeq * 3) % 12) + 1, (($alumniSeq * 5) % 27) + 1);
                $parent = $orangTuaRecords[($alumniSeq * 13) % count($orangTuaRecords)];

                $nisn = sprintf('0%02d%02d9%04d', $birthYear % 100, $uNum, $alumniSeq);
                $gradStudent = Siswa::withTrashed()->updateOrCreate(
                    ['nisn' => $nisn],
                    [
                        'nis' => sprintf('AL%02d%04d', $uNum, $alumniSeq),
                        'nik' => BanyumasRealisticData::banyumasNik($birthDate, $gender, $alumniSeq + 5000, $alumniSeq),
                        'nama_lengkap' => $nameParts['full'],
                        'nama_panggilan' => $nameParts['nickname'],
                        'jenis_kelamin' => $gender,
                        'tempat_lahir' => BanyumasRealisticData::banyumasBirthplace($alumniSeq),
                        'tanggal_lahir' => $birthDate,
                        'agama' => 'Islam',
                        'unit_id' => $unit->id,
                        'orang_tua_id' => $parent->id,
                        'no_hp' => in_array($kodeUnit, ['SMP', 'SMA'], true)
                            ? BanyumasRealisticData::banyumasPhone($alumniSeq + 6000)
                            : null,
                        'alamat' => $parent->alamat,
                        'angkatan' => $cfg['angkatan'],
                        'status' => 'lulus',
                        'is_boarding' => false,
                        'deleted_at' => null,
                    ]
                );

                Alumni::withTrashed()->updateOrCreate(
                    ['siswa_id' => $gradStudent->id, 'unit_id' => $unit->id],
                    [
                        'jenjang_lulus' => $unit->jenjang,
                        'tahun_lulus' => $cfg['tahun_lulus'] - ($g % 2),
                        'catatan' => "Lulusan {$unit->nama_unit} angkatan {$cfg['angkatan']}",
                        'deleted_at' => null,
                    ]
                );

                $alumniSeq++;
            }

            // B. Siswa aktif jenjang lanjut yang merupakan alumni jenjang sebelumnya
            if ($cfg['next_unit'] && ! empty($activeByUnit[$cfg['next_unit']])) {
                $nextList = $activeByUnit[$cfg['next_unit']];
                for ($p = 0; $p < min($cfg['progression'], count($nextList)); $p++) {
                    $progStudent = $nextList[$p];
                    Alumni::withTrashed()->updateOrCreate(
                        ['siswa_id' => $progStudent->id, 'unit_id' => $unit->id],
                        [
                            'jenjang_lulus' => $unit->jenjang,
                            'tahun_lulus' => $cfg['tahun_lulus'],
                            'catatan' => "Melanjutkan pendidikan ke {$unitsByCode[$cfg['next_unit']]->nama_unit}",
                            'deleted_at' => null,
                        ]
                    );
                }
            }
        }
    }
}
