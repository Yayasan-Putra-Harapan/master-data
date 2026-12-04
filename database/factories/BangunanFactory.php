<?php

namespace Database\Factories;

use App\Models\Bangunan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bangunan>
 */
class BangunanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    protected $model = Bangunan::class;

    public function definition(): array
    {
        $huruf = strtoupper($this->faker->unique()->lexify('?'));
        return [
            'kode_bangunan' => "GDG-{$huruf}-" . $this->faker->unique()->numberBetween(10, 99),
            'nama_bangunan' => 'Gedung ' . $this->faker->randomElement(['Utama', 'Aisyah', 'Umar bin Khattab', 'Abu Bakar', 'Laboratorium Terpadu', 'Perpustakaan']),
            'unit_id' => \App\Models\Unit::inRandomOrder()->value('id') ?? \App\Models\Unit::factory(),
            'jumlah_lantai' => $this->faker->numberBetween(1, 4),
            'luas' => $this->faker->randomFloat(2, 200, 1500),
            'latitude' => round($this->faker->latitude(-7.5, -7.3), 7),
            'longitude' => round($this->faker->longitude(109.1, 109.4), 7),
            'area' => null,
            'kondisi' => $this->faker->randomElement(['baik', 'baik', 'baik', 'rusak_ringan']),
            'keterangan' => $this->faker->optional()->sentence(),
        ];
    }

    /** Area persegi ±20 m di sekitar titik bangunan (GeoJSON Polygon, [lng, lat], ring tertutup). */
    public function denganArea(): static
    {
        return $this->state(function (array $attributes) {
            $lat = (float) $attributes['latitude'];
            $lng = (float) $attributes['longitude'];
            $d = 0.0002;

            return [
                'area' => [
                    'type' => 'Polygon',
                    'coordinates' => [[
                        [round($lng - $d, 7), round($lat - $d, 7)],
                        [round($lng + $d, 7), round($lat - $d, 7)],
                        [round($lng + $d, 7), round($lat + $d, 7)],
                        [round($lng - $d, 7), round($lat + $d, 7)],
                        [round($lng - $d, 7), round($lat - $d, 7)],
                    ]],
                ],
            ];
        });
    }
}
