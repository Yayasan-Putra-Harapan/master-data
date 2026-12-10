<?php

namespace Database\Factories;

use App\Models\GuruMapel;
use App\Models\Karyawan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuruMapel>
 */
class GuruMapelFactory extends Factory
{
    protected $model = GuruMapel::class;

    public function definition(): array
    {
        $unit = Unit::inRandomOrder()->first() ?? Unit::factory()->create();
        $kelas = Kelas::where('unit_id', $unit->id)->inRandomOrder()->first()
            ?? Kelas::factory()->create(['unit_id' => $unit->id]);
        $mapel = MataPelajaran::where('unit_id', $unit->id)->inRandomOrder()->first()
            ?? MataPelajaran::factory()->create(['unit_id' => $unit->id]);
        $guru = Karyawan::where('unit_id', $unit->id)->withRole('guru')->where('is_aktif', true)->inRandomOrder()->first()
            ?? Karyawan::factory()->create(['unit_id' => $unit->id, 'role' => 'guru', 'is_aktif' => true]);

        return [
            'kelas_id' => $kelas->id,
            'mata_pelajaran_id' => $mapel->id,
            'guru_id' => $guru->id,
            'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            'is_aktif' => true,
            'keterangan' => null,
        ];
    }
}
