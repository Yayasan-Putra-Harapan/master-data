<?php

namespace Database\Seeders;

use App\Models\Karyawan;
use App\Models\OrangTua;
use App\Models\Siswa;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MasterDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Admin User (Superadmin)
        User::updateOrCreate(
            ['email' => 'admin@yayasan.ac.id'],
            [
                'name' => 'Administrator Yayasan',
                'role' => 'superadmin',
                'unit_id' => null,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        // 2. Unit Pendidikan Putra Harapan (6 Jenjang: TPA s.d. SMA; status boarding melekat pada siswa)
        $unitsData = [
            [
                'kode_unit' => 'TPA',
                'nama_unit' => 'TPA Putra Harapan',
                'jenjang' => 'TPA',
                'alamat' => 'Jl. Kompol Sumarto No. 98, Purwokerto',
                'telepon' => '0281-635110',
                'email' => 'tpa@putraharapan.sch.id',
                'kepala_sekolah' => 'Ustadzah Fatimah Azzahra, S.Pd.',
                'is_aktif' => true,
            ],
            [
                'kode_unit' => 'PG',
                'nama_unit' => 'Playgroup Putra Harapan',
                'jenjang' => 'PG',
                'alamat' => 'Jl. Kompol Sumarto No. 100, Purwokerto',
                'telepon' => '0281-635111',
                'email' => 'pg@putraharapan.sch.id',
                'kepala_sekolah' => 'Siti Nurhaliza, S.Pd.',
                'is_aktif' => true,
            ],
            [
                'kode_unit' => 'TK',
                'nama_unit' => 'TK Putra Harapan',
                'jenjang' => 'TK',
                'alamat' => 'Jl. Kompol Sumarto No. 100, Purwokerto',
                'telepon' => '0281-635112',
                'email' => 'tk@putraharapan.sch.id',
                'kepala_sekolah' => 'Rina Wijayanti, S.Pd.AUD.',
                'is_aktif' => true,
            ],
            [
                'kode_unit' => 'SD',
                'nama_unit' => 'SD Putra Harapan',
                'jenjang' => 'SD',
                'alamat' => 'Jl. Kompol Sumarto No. 102, Purwokerto',
                'telepon' => '0281-635113',
                'email' => 'sd@putraharapan.sch.id',
                'kepala_sekolah' => 'Bambang Santoso, M.Pd.',
                'is_aktif' => true,
            ],
            [
                'kode_unit' => 'SMP',
                'nama_unit' => 'SMP Putra Harapan',
                'jenjang' => 'SMP',
                'alamat' => 'Jl. Dr. Soeparno No. 45, Purwokerto',
                'telepon' => '0281-635114',
                'email' => 'smp@putraharapan.sch.id',
                'kepala_sekolah' => 'Drs. Hendro Wibowo, M.M.',
                'is_aktif' => true,
            ],
            [
                'kode_unit' => 'SMA',
                'nama_unit' => 'SMA Putra Harapan',
                'jenjang' => 'SMA',
                'alamat' => 'Jl. Dr. Soeparno No. 47, Purwokerto',
                'telepon' => '0281-635115',
                'email' => 'sma@putraharapan.sch.id',
                'kepala_sekolah' => 'Dr. Tri Wulandari, M.Pd.',
                'is_aktif' => true,
            ],
        ];

        foreach ($unitsData as $data) {
            Unit::firstOrCreate(['kode_unit' => $data['kode_unit']], $data);
        }

        // 3. Orang Tua
        $orangTuaList = OrangTua::factory()->count(25)->create();

        // 4. Karyawan (Guru dan Staf)
        $units = Unit::all();
        foreach ($units as $unit) {
            Karyawan::factory()->count(3)->create([
                'unit_id' => $unit->id,
            ]);
        }

        // 5. Siswa (Unit SMP & SMA mencakup siswa reguler dan boarding)
        foreach ($units as $unit) {
            $isSecondary = in_array($unit->jenjang, ['SMP', 'SMA'], true);
            $boardingCount = $isSecondary ? 4 : 0;
            $regularCount = 10 - $boardingCount;

            if ($regularCount > 0) {
                Siswa::factory()->count($regularCount)->create([
                    'unit_id' => $unit->id,
                    'orang_tua_id' => $orangTuaList->random()->id,
                    'is_boarding' => false,
                ]);
            }

            if ($boardingCount > 0) {
                Siswa::factory()->count($boardingCount)->create([
                    'unit_id' => $unit->id,
                    'orang_tua_id' => $orangTuaList->random()->id,
                    'is_boarding' => true,
                ]);
            }
        }
    }
}
