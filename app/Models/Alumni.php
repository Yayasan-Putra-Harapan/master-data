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
     * Validate whether recording graduation at $alumniUnit is logically valid for $siswa.
     */
    public static function validateEligibilityForSiswa(
        Siswa $siswa,
        Unit $alumniUnit,
        bool $markSiswaLulus = false,
        ?self $updatingAlumni = null,
    ): ?string {
        $currentUnit = $siswa->relationLoaded('unit') && $siswa->unit
            ? $siswa->unit
            : $siswa->unit()->withTrashed()->first();

        if (! $currentUnit) {
            return null;
        }

        if ($updatingAlumni && $siswa->status === 'lulus') {
            $latestId = $siswa->latestAlumni()->value('id');
            if ((int) $siswa->unit_id === (int) $updatingAlumni->unit_id && (! $latestId || (int) $latestId === (int) $updatingAlumni->id)) {
                $alumniLevel = Unit::jenjangLevel($alumniUnit->jenjang);
                $otherAlumni = $siswa->alumni()
                    ->with(['unit' => fn ($query) => $query->withTrashed()])
                    ->where('id', '!=', $updatingAlumni->id)
                    ->get();

                foreach ($otherAlumni as $other) {
                    $otherUnit = $other->unit;
                    if (! $otherUnit || $alumniLevel === null) {
                        continue;
                    }

                    $otherLevel = Unit::jenjangLevel($otherUnit->jenjang);
                    if ($otherLevel === null) {
                        continue;
                    }

                    if ($alumniLevel < $otherLevel) {
                        $otherJenjang = Unit::formatJenjangLabel($otherUnit->jenjang);
                        $alumniJenjang = Unit::formatJenjangLabel($alumniUnit->jenjang);

                        return "Jenjang tidak valid: Catatan kelulusan terbaru ({$alumniUnit->kode_unit} / {$alumniJenjang}) tidak boleh lebih rendah dari riwayat alumni {$otherUnit->kode_unit} ({$otherJenjang}).";
                    }

                    if ($alumniLevel === $otherLevel && (int) $alumniUnit->id !== (int) $otherUnit->id) {
                        $otherJenjang = Unit::formatJenjangLabel($otherUnit->jenjang);
                        $alumniJenjang = Unit::formatJenjangLabel($alumniUnit->jenjang);

                        return "Jenjang setara harus konsisten: Siswa sudah memiliki catatan alumni pada jenjang setara ({$otherUnit->kode_unit} / {$otherJenjang}), bukan {$alumniUnit->kode_unit} ({$alumniJenjang}).";
                    }
                }

                return null;
            }
        }

        $siswaLevel = Unit::jenjangLevel($currentUnit->jenjang);
        $alumniLevel = Unit::jenjangLevel($alumniUnit->jenjang);

        if ($siswaLevel !== null && $alumniLevel !== null) {
            if ($alumniLevel > $siswaLevel) {
                $siswaJenjang = Unit::formatJenjangLabel($currentUnit->jenjang);
                $alumniJenjang = Unit::formatJenjangLabel($alumniUnit->jenjang);

                return "Jenjang tidak valid: Siswa dengan unit terkini {$currentUnit->kode_unit} ({$siswaJenjang}) tidak dapat dicatat sebagai alumni {$alumniUnit->kode_unit} ({$alumniJenjang}).";
            }

            if ($alumniLevel === $siswaLevel && (int) $alumniUnit->id !== (int) $currentUnit->id) {
                $siswaJenjang = Unit::formatJenjangLabel($currentUnit->jenjang);
                $alumniJenjang = Unit::formatJenjangLabel($alumniUnit->jenjang);

                return "Jenjang setara harus pada unit yang sama: Siswa terdaftar pada unit {$currentUnit->kode_unit} ({$siswaJenjang}), bukan {$alumniUnit->kode_unit} ({$alumniJenjang}).";
            }
        }

        if ((int) $alumniUnit->id === (int) $currentUnit->id && $siswa->status === 'aktif' && ! $markSiswaLulus) {
            if ($updatingAlumni) {
                return "Siswa masih berstatus aktif pada unit {$currentUnit->kode_unit}. Gunakan tombol Tambah Alumni dan pilih siswa tersebut untuk meluluskannya pada unit terkini.";
            }

            return "Siswa masih berstatus aktif pada unit {$currentUnit->kode_unit}. Konfirmasi perubahan status menjadi Lulus terlebih dahulu.";
        }

        return null;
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
