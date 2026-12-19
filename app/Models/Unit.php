<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Unit extends Model
{
    /** @use HasFactory<\Database\Factories\UnitFactory> */
    use HasFactory, SoftDeletes;

    public const JENJANG_OPTIONS = [
        'TPA',
        'PG',
        'TK',
        'SD',
        'SMP',
        'SMA',
        'SMP_BOARDING',
        'SMA_BOARDING',
    ];

    public const JENJANG_LABELS = [
        'TPA' => 'TPA (Taman Penitipan Anak)',
        'PG' => 'Playgroup (PG)',
        'TK' => 'TK',
        'SD' => 'SD',
        'SMP' => 'SMP',
        'SMA' => 'SMA',
        'SMP_BOARDING' => 'SMP Boarding',
        'SMA_BOARDING' => 'SMA Boarding',
    ];

    public const JENJANG_SHORT_LABELS = [
        'TPA' => 'TPA',
        'PG' => 'PG',
        'TK' => 'TK',
        'SD' => 'SD',
        'SMP' => 'SMP',
        'SMA' => 'SMA',
        'SMP_BOARDING' => 'SMP Boarding',
        'SMA_BOARDING' => 'SMA Boarding',
    ];

    /**
     * Progressive education hierarchy level (SMP_BOARDING == SMP, SMA_BOARDING == SMA).
     */
    public const JENJANG_LEVELS = [
        'TPA' => 1,
        'PG' => 2,
        'TK' => 3,
        'SD' => 4,
        'SMP' => 5,
        'SMP_BOARDING' => 5,
        'SMA' => 6,
        'SMA_BOARDING' => 6,
    ];

    protected $table = 'units';

    public static function jenjangLevel(?string $jenjang): ?int
    {
        if (! $jenjang) {
            return null;
        }

        return self::JENJANG_LEVELS[$jenjang] ?? null;
    }

    public static function formatJenjangLabel(?string $jenjang): string
    {
        if (!$jenjang) {
            return '-';
        }

        return self::JENJANG_SHORT_LABELS[$jenjang] ?? ucwords(strtolower(str_replace('_', ' ', $jenjang)));
    }

    protected $fillable = [
        'kode_unit',
        'nama_unit',
        'jenjang',
        'alamat',
        'telepon',
        'email',
        'kepala_sekolah',
        'is_aktif',
    ];

    protected $casts = [
        'is_aktif' => 'boolean',
    ];

    public function karyawan(): HasMany
    {
        return $this->hasMany(Karyawan::class, 'unit_id');
    }

    public function siswa(): HasMany
    {
        return $this->hasMany(Siswa::class, 'unit_id');
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class, 'unit_id');
    }

    public function bangunan(): HasMany
    {
        return $this->hasMany(Bangunan::class, 'unit_id');
    }

    public function mataPelajaran(): HasMany
    {
        return $this->hasMany(MataPelajaran::class, 'unit_id');
    }

    public function ekstrakurikuler(): HasMany
    {
        return $this->hasMany(Ekstrakurikuler::class, 'unit_id');
    }

    public function alumni(): HasMany
    {
        return $this->hasMany(Alumni::class, 'unit_id');
    }
}
