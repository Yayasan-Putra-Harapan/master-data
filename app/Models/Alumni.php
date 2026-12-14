<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Alumni extends Model
{
    /** @use HasFactory<\Database\Factories\AlumniFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'alumni';

    protected $fillable = [
        'siswa_id',
        'unit_id',
        'jenjang_lulus',
        'tahun_lulus',
        'catatan',
    ];

    protected $casts = [
        'tahun_lulus' => 'integer',
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    /**
     * Record or restore a graduation entry for a siswa + unit without hitting soft-delete unique collisions.
     */
    public static function syncForGraduation(
        Siswa $siswa,
        Unit|int $unit,
        ?int $tahunLulus = null,
        bool $overwriteYear = false,
        ?string $catatan = null,
        bool $overwriteCatatan = false,
    ): self {
        $unitModel = $unit instanceof Unit ? $unit : Unit::findOrFail($unit);
        $resolvedTahun = $tahunLulus ?? (int) now()->year;

        $existing = static::withTrashed()
            ->where('siswa_id', $siswa->id)
            ->where('unit_id', $unitModel->id)
            ->first();

        if ($existing) {
            $payload = [
                'jenjang_lulus' => $unitModel->jenjang,
            ];

            if ($existing->trashed()) {
                $existing->deleted_at = null;
                $payload['tahun_lulus'] = $resolvedTahun;
                if ($catatan !== null || $overwriteCatatan) {
                    $payload['catatan'] = $catatan;
                }
            } else {
                if ($overwriteYear && $tahunLulus !== null) {
                    $payload['tahun_lulus'] = $tahunLulus;
                }
                if ($overwriteCatatan) {
                    $payload['catatan'] = $catatan;
                }
            }

            $existing->fill($payload);
            $existing->save();

            return $existing;
        }

        return static::create([
            'siswa_id' => $siswa->id,
            'unit_id' => $unitModel->id,
            'jenjang_lulus' => $unitModel->jenjang,
            'tahun_lulus' => $resolvedTahun,
            'catatan' => $catatan,
        ]);
    }
}
