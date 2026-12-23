<?php

namespace Database\Factories;

use App\Models\Kurikulum;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kurikulum>
 */
class KurikulumFactory extends Factory
{
    protected $model = Kurikulum::class;

    public function definition(): array
    {
        return [
            'kode_kurikulum' => 'KUR-' . $this->faker->unique()->numberBetween(100, 999),
            'nama_kurikulum' => $this->faker->randomElement([
                'Kurikulum Merdeka',
                'Kurikulum 2013',
                'Kurikulum Khusus Putra Harapan',
            ]),
            'deskripsi' => 'Paket struktur mata pelajaran satuan pendidikan.',
            'is_aktif' => true,
        ];
    }
}
