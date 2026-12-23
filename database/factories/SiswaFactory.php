<?php

namespace Database\Factories;

use App\Models\Siswa;
use Database\Seeders\Support\BanyumasRealisticData;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Siswa>
 */
class SiswaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    protected $model = Siswa::class;

    private static int $sequence = 1;

    public function definition(): array
    {
        $seq = self::$sequence++;
        $gender = $this->faker->randomElement(['L', 'P']);
        $unitId = \App\Models\Unit::inRandomOrder()->value('id') ?? \App\Models\Unit::factory();
        $name = BanyumasRealisticData::studentName($seq + $this->faker->numberBetween(1, 500), $gender);

        return [
            'unit_id' => $unitId,
            'orang_tua_id' => fn () => \App\Models\OrangTua::inRandomOrder()->value('id') ?? \App\Models\OrangTua::factory(),
            'nisn' => $this->faker->unique()->numerify('00########'),
            'nis' => $this->faker->unique()->numerify('2026####'),
            'nik' => $this->faker->unique()->numerify('3302############'),
            'nama_lengkap' => $name['full'],
            'nama_panggilan' => $name['nickname'],
            'jenis_kelamin' => $gender,
            'tempat_lahir' => BanyumasRealisticData::banyumasBirthplace($seq),
            'tanggal_lahir' => function (array $attributes): string {
                $jenjang = \App\Models\Unit::find($attributes['unit_id'])?->jenjang ?? 'SD';
                $yearOffset = match ($jenjang) {
                    'TPA' => '-3 years',
                    'PG' => '-4 years',
                    'TK' => '-5 years',
                    'SD' => '-9 years',
                    'SMP' => '-13 years',
                    'SMA' => '-16 years',
                    default => '-9 years',
                };

                return $this->faker->dateTimeBetween("{$yearOffset} -1 year", "{$yearOffset} +1 year")->format('Y-m-d');
            },
            'agama' => 'Islam',
            'no_hp' => function (array $attributes) use ($seq): ?string {
                $jenjang = \App\Models\Unit::find($attributes['unit_id'])?->jenjang ?? 'SD';

                return in_array($jenjang, ['SMP', 'SMA'], true)
                    ? BanyumasRealisticData::banyumasPhone($seq + 1000)
                    : null;
            },
            'alamat' => BanyumasRealisticData::banyumasAddress($seq),
            'angkatan' => $this->faker->numberBetween(2021, 2026),
            'status' => 'aktif',
            'is_boarding' => function (array $attributes): bool {
                $jenjang = \App\Models\Unit::find($attributes['unit_id'])?->jenjang ?? 'SD';

                return in_array($jenjang, ['SMP', 'SMA'], true)
                    ? $this->faker->boolean(35)
                    : false;
            },
        ];
    }
}
