<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ekstrakurikuler extends Model
{
    /** @use HasFactory<\Database\Factories\EkstrakurikulerFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'ekstrakurikuler';

    protected $fillable = [
        'kode_ekskul',
        'nama_ekskul',
        'unit_id',
        'pembina_id',
        'ruang_id',
        'kategori',
        'kuota_default',
        'hari',
        'jam_mulai',
        'jam_selesai',
        'lokasi',
        'is_aktif',
        'deskripsi',
    ];

    protected $casts = [
        'kuota_default' => 'integer',
        'is_aktif' => 'boolean',
    ];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function kurikulum(): BelongsToMany
    {
        return $this->belongsToMany(Kurikulum::class, 'kurikulum_ekstrakurikuler', 'ekstrakurikuler_id', 'kurikulum_id')
            ->withPivot('is_wajib')
            ->withTimestamps();
    }

    public function pembina(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'pembina_id');
    }

    public function ruang(): BelongsTo
    {
        return $this->belongsTo(Ruang::class, 'ruang_id');
    }
}
