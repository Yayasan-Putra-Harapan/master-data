<?php

namespace Database\Factories;

use App\Models\GuruMapel;
use App\Models\JadwalPelajaran;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JadwalPelajaran>
 */
class JadwalPelajaranFactory extends Factory
{
    protected $model = JadwalPelajaran::class;

    public function definition(): array
    {
        $guruMapel = GuruMapel::factory()->create();

        return [
            'kelas_id' => $guruMapel->kelas_id,
            'tahun_ajaran_id' => $guruMapel->tahun_ajaran_id,
            'mata_pelajaran_id' => $guruMapel->mata_pelajaran_id,
            'guru_id' => $guruMapel->guru_id,
            'guru_mapel_id' => $guruMapel->id,
            'ruang_id' => null,
            'hari' => $this->faker->randomElement(['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu']),
            'jam_ke' => 1,
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '08:20:00',
            'is_aktif' => true,
            'keterangan' => null,
        ];
    }
}
