<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Lokasi bangunan:
 *  - latitude & longitude: titik penanda (peta, tautan Google Maps).
 *  - area: batas bangunan, GeoJSON Polygon (RFC 7946) dengan posisi [longitude, latitude] dan ring
 *    tertutup, mis. {"type": "Polygon", "coordinates": [[[110.42, -6.99], ..., [110.42, -6.99]]]}.
 *    Dipakai aplikasi lain (SiBoard, Presensi Pegawai) untuk geofencing presensi.
 */
class Bangunan extends Model
{
    /** @use HasFactory<\Database\Factories\BangunanFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'bangunan';

    protected $fillable = [
        'kode_bangunan',
        'nama_bangunan',
        'unit_id',
        'jumlah_lantai',
        'luas',
        'latitude',
        'longitude',
        'area',
        'kondisi',
        'keterangan',
    ];

    protected $casts = [
        'jumlah_lantai' => 'integer',
        'luas' => 'float',
        'latitude' => 'float',
        'longitude' => 'float',
        'area' => 'array',
    ];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function ruang(): HasMany
    {
        return $this->hasMany(Ruang::class, 'bangunan_id');
    }
}
