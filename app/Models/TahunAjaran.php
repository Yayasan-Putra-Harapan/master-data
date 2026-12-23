<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TahunAjaran extends Model
{
    /** @use HasFactory<\Database\Factories\TahunAjaranFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'tahun_ajaran';

    protected $fillable = [
        'kode',
        'nama',
        'semester',
        'kurikulum_id',
        'tanggal_mulai',
        'tanggal_selesai',
        'is_aktif',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date:Y-m-d',
        'tanggal_selesai' => 'date:Y-m-d',
        'is_aktif' => 'boolean',
    ];

    public function kurikulum(): BelongsTo
    {
        return $this->belongsTo(Kurikulum::class, 'kurikulum_id');
    }

    public function unitKurikulum(): HasMany
    {
        return $this->hasMany(TahunAjaranKurikulum::class, 'tahun_ajaran_id');
    }

    public function resolveKurikulumIdForUnit(int $unitId): ?int
    {
        $overrideId = $this->relationLoaded('unitKurikulum')
            ? $this->unitKurikulum->firstWhere('unit_id', $unitId)?->kurikulum_id
            : $this->unitKurikulum()->where('unit_id', $unitId)->value('kurikulum_id');

        return $overrideId ? (int) $overrideId : ($this->kurikulum_id ? (int) $this->kurikulum_id : null);
    }

    public function resolveKurikulumForUnit(int $unitId): ?Kurikulum
    {
        $kurikulumId = $this->resolveKurikulumIdForUnit($unitId);

        return $kurikulumId ? Kurikulum::find($kurikulumId) : null;
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class, 'tahun_ajaran_id');
    }

    public function guruMapel(): HasMany
    {
        return $this->hasMany(GuruMapel::class, 'tahun_ajaran_id');
    }

    public function jadwalPelajaran(): HasMany
    {
        return $this->hasMany(JadwalPelajaran::class, 'tahun_ajaran_id');
    }
}
