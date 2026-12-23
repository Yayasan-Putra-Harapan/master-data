<?php

namespace Database\Factories;

use App\Models\Karyawan;
use Database\Seeders\Support\BanyumasRealisticData;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Karyawan>
 */
class KaryawanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    protected $model = Karyawan::class;

    private static int $sequence = 1;

    public function definition(): array
    {
        $seq = self::$sequence++;
        $gender = $this->faker->randomElement(['L', 'P']);
        $nama = BanyumasRealisticData::adultName($seq + $this->faker->numberBetween(1, 400), $gender);

        return [
            'nip' => $this->faker->unique()->numerify('1985##########'),
            'nuptk' => $this->faker->unique()->numerify('################'),
            'nik' => $this->faker->unique()->numerify('3302############'),
            'nama' => $nama,
            'jenis_kelamin' => $gender,
            'tempat_lahir' => BanyumasRealisticData::banyumasBirthplace($seq),
            'tanggal_lahir' => $this->faker->dateTimeBetween('-52 years', '-24 years')->format('Y-m-d'),
            'unit_id' => \App\Models\Unit::inRandomOrder()->value('id') ?? \App\Models\Unit::factory(),
            'role' => $this->faker->randomElement(['guru', 'pustakawan', 'musyrif', 'staf', 'kepala_sekolah']),
            'status_kepegawaian' => $this->faker->randomElement(['tetap', 'kontrak', 'honorer']),
            'telepon' => BanyumasRealisticData::banyumasPhone($seq + 4000),
            'email' => $this->faker->unique()->safeEmail(),
            'alamat' => BanyumasRealisticData::banyumasAddress($seq),
            'pendidikan_terakhir' => $this->faker->randomElement(['S1 Pendidikan', 'S1 Pendidikan Islam', 'S2 Pendidikan', 'S1 Akuntansi']),
            'tanggal_masuk' => $this->faker->dateTimeBetween('-10 years', 'now')->format('Y-m-d'),
            'is_aktif' => true,
        ];
    }
}
