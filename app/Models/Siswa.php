<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Siswa extends Model
{
    /** @use HasFactory<\Database\Factories\SiswaFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Optional graduation year carried across a save when marking status = lulus.
     */
    public ?int $pendingTahunLulus = null;

    /**
     * Suppress automatic SiswaObserver alumni creation when managed directly by AlumniService.
     */
    public bool $skipAutoAlumniOnSave = false;

    protected $table = 'siswa';

    protected $fillable = [
        'nisn',
        'nis',
        'nik',
        'nama_lengkap',
        'nama_panggilan',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'agama',
        'unit_id',
        'orang_tua_id',
        'no_hp',
        'alamat',
        'angkatan',
        'status',
        'is_boarding',
        'foto',
    ];

    protected $appends = [
        'foto_url',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'angkatan' => 'integer',
        'is_boarding' => 'boolean',
    ];

    public function getFotoUrlAttribute(): ?string
    {
        return $this->foto ? asset('storage/' . $this->foto) : null;
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function orangTua(): BelongsTo
    {
        return $this->belongsTo(OrangTua::class, 'orang_tua_id');
    }

    public function anggotaKelas(): HasMany
    {
        return $this->hasMany(AnggotaKelas::class, 'siswa_id');
    }

    public function riwayatKelas(): BelongsToMany
    {
        return $this->belongsToMany(Kelas::class, 'anggota_kelas', 'siswa_id', 'kelas_id')
            ->withPivot(['tahun_ajaran_id', 'status', 'tanggal_masuk', 'keterangan'])
            ->withTimestamps();
    }

    public function alumni(): HasMany
    {
        return $this->hasMany(Alumni::class, 'siswa_id')
            ->orderByDesc('tahun_lulus')
            ->orderByDesc('id');
    }

    public function latestAlumni(): HasOne
    {
        return $this->hasOne(Alumni::class, 'siswa_id')
            ->ofMany([
                'tahun_lulus' => 'max',
                'id' => 'max',
            ]);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'siswa_id');
    }
}
