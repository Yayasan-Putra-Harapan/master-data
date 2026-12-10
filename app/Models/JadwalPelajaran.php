<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class JadwalPelajaran extends Model
{
    /** @use HasFactory<\Database\Factories\JadwalPelajaranFactory> */
    use HasFactory, SoftDeletes;

    public const HARI_OPTIONS = [
        'senin',
        'selasa',
        'rabu',
        'kamis',
        'jumat',
        'sabtu',
        'minggu',
    ];

    public const HARI_LABELS = [
        'senin' => 'Senin',
        'selasa' => 'Selasa',
        'rabu' => 'Rabu',
        'kamis' => 'Kamis',
        'jumat' => 'Jumat',
        'sabtu' => 'Sabtu',
        'minggu' => 'Minggu',
    ];

    protected $table = 'jadwal_pelajaran';

    protected $fillable = [
        'kelas_id',
        'tahun_ajaran_id',
        'mata_pelajaran_id',
        'guru_id',
        'guru_mapel_id',
        'ruang_id',
        'hari',
        'jam_ke',
        'jam_mulai',
        'jam_selesai',
        'is_aktif',
        'keterangan',
    ];

    protected $casts = [
        'jam_ke' => 'integer',
        'is_aktif' => 'boolean',
    ];

    public static function normalizeTime(string $value): string
    {
        $trimmed = trim($value);
        if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $trimmed, $m)) {
            return sprintf('%02d:%02d:00', (int) $m[1], (int) $m[2]);
        }
        if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d):([0-5]\d)$/', $trimmed, $m)) {
            return sprintf('%02d:%02d:%02d', (int) $m[1], (int) $m[2], (int) $m[3]);
        }

        return $trimmed;
    }

    public static function formatTimeShort(?string $value): ?string
    {
        if (!$value) {
            return null;
        }

        return substr($value, 0, 5);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'guru_id');
    }

    public function guruMapel(): BelongsTo
    {
        return $this->belongsTo(GuruMapel::class, 'guru_mapel_id');
    }

    public function ruang(): BelongsTo
    {
        return $this->belongsTo(Ruang::class, 'ruang_id');
    }
}
