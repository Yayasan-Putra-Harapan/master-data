<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kurikulum extends Model
{
    /** @use HasFactory<\Database\Factories\KurikulumFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'kurikulum';

    protected $fillable = [
        'kode_kurikulum',
        'nama_kurikulum',
        'deskripsi',
        'is_aktif',
    ];

    protected $casts = [
        'is_aktif' => 'boolean',
    ];

    public function mataPelajaran(): BelongsToMany
    {
        return $this->belongsToMany(MataPelajaran::class, 'kurikulum_mata_pelajaran', 'kurikulum_id', 'mata_pelajaran_id')
            ->withTimestamps();
    }

    public function ekstrakurikuler(): BelongsToMany
    {
        return $this->belongsToMany(Ekstrakurikuler::class, 'kurikulum_ekstrakurikuler', 'kurikulum_id', 'ekstrakurikuler_id')
            ->withPivot('is_wajib')
            ->withTimestamps();
    }

    public function tahunAjaran(): HasMany
    {
        return $this->hasMany(TahunAjaran::class, 'kurikulum_id');
    }

    public function tahunAjaranOverrides(): HasMany
    {
        return $this->hasMany(TahunAjaranKurikulum::class, 'kurikulum_id');
    }
}
