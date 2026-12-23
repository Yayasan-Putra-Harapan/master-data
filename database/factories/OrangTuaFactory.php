<?php

namespace Database\Factories;

use App\Models\OrangTua;
use Database\Seeders\Support\BanyumasRealisticData;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrangTua>
 */
class OrangTuaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    protected $model = OrangTua::class;

    private static int $sequence = 1;

    public function definition(): array
    {
        $seq = self::$sequence++;
        $ayah = BanyumasRealisticData::adultName($seq + $this->faker->numberBetween(1, 300), 'L');
        $ibu = BanyumasRealisticData::adultName($seq + $this->faker->numberBetween(1, 300), 'P');

        return [
            'no_kk' => $this->faker->numerify('3302############'),
            'nik_ayah' => $this->faker->numerify('3302############'),
            'nama_ayah' => $ayah,
            'pekerjaan_ayah' => $this->faker->randomElement(BanyumasRealisticData::FATHER_JOBS),
            'penghasilan_ayah' => $this->faker->randomElement(OrangTua::PENGHASILAN_OPTIONS),
            'nik_ibu' => $this->faker->numerify('3302############'),
            'nama_ibu' => $ibu,
            'pekerjaan_ibu' => $this->faker->randomElement(BanyumasRealisticData::MOTHER_JOBS),
            'penghasilan_ibu' => $this->faker->randomElement(OrangTua::PENGHASILAN_OPTIONS),
            'telepon' => BanyumasRealisticData::banyumasPhone($seq + 2000),
            'email' => $this->faker->unique()->safeEmail(),
            'alamat' => BanyumasRealisticData::banyumasAddress($seq),
        ];
    }
}
