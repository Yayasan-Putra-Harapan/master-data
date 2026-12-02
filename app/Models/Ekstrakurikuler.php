<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
        'kategori',
        'kuota_default',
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
}
