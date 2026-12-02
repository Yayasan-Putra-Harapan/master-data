<?php

namespace Database\Factories;

use App\Models\Ekstrakurikuler;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ekstrakurikuler>
 */
class EkstrakurikulerFactory extends Factory
{
    protected $model = Ekstrakurikuler::class;

    public function definition(): array
    {
        $ekskul = $this->faker->randomElement([
            ['kode' => 'PRM', 'nama' => 'Pramuka', 'kategori' => 'wajib'],
            ['kode' => 'FTS', 'nama' => 'Futsal', 'kategori' => 'olahraga'],
            ['kode' => 'BSK', 'nama' => 'Basket', 'kategori' => 'olahraga'],
            ['kode' => 'RBT', 'nama' => 'Robotika', 'kategori' => 'akademik_ilmiah'],
            ['kode' => 'HDR', 'nama' => 'Hadroh & Rebana', 'kategori' => 'keagamaan'],
            ['kode' => 'PAD', 'nama' => 'Paduan Suara', 'kategori' => 'seni_budaya'],
            ['kode' => 'KIR', 'nama' => 'Karya Ilmiah Remaja', 'kategori' => 'akademik_ilmiah'],
            ['kode' => 'PMR', 'nama' => 'Palang Merah Remaja', 'kategori' => 'pilihan'],
        ]);

        $unit = Unit::inRandomOrder()->first() ?? Unit::factory()->create();

        return [
            'kode_ekskul' => "{$ekskul['kode']}-{$unit->kode_unit}-" . $this->faker->unique()->numberBetween(10, 99),
            'nama_ekskul' => $ekskul['nama'],
            'unit_id' => $unit->id,
            'kategori' => $ekskul['kategori'],
            'kuota_default' => $this->faker->randomElement([20, 25, 30, 40]),
            'is_aktif' => true,
            'deskripsi' => 'Kegiatan pengembangan minat dan bakat siswa.',
        ];
    }
}
