<?php

namespace Database\Factories;

use App\Models\Alumni;
use App\Models\Siswa;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Alumni>
 */
class AlumniFactory extends Factory
{
    protected $model = Alumni::class;

    public function definition(): array
    {
        return [
            'unit_id' => fn () => Unit::inRandomOrder()->value('id') ?? Unit::factory()->create()->id,
            'jenjang_lulus' => fn (array $attributes) => Unit::find($attributes['unit_id'])?->jenjang ?? 'SMP',
            'tahun_lulus' => (int) now()->year,
            'catatan' => null,
            'siswa_id' => function (array $attributes) {
                $siswa = Siswa::factory()->create([
                    'unit_id' => $attributes['unit_id'],
                    'status' => 'aktif',
                ]);
                // Avoid SiswaObserver auto-inserting a duplicate Alumni row before the factory inserts this one.
                $siswa->forceFill(['status' => 'lulus'])->saveQuietly();

                return $siswa->id;
            },
        ];
    }
}
