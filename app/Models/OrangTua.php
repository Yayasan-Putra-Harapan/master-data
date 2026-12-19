<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrangTua extends Model
{
    /** @use HasFactory<\Database\Factories\OrangTuaFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'orang_tua';

    /**
     * Pilihan rentang penghasilan resmi sesuai standar Dapodik.
     *
     * @var array<int, string>
     */
    public const PENGHASILAN_OPTIONS = [
        'Tidak Berpenghasilan',
        '< Rp 500.000',
        'Rp 500.000 - Rp 999.999',
        'Rp 1.000.000 - Rp 1.999.999',
        'Rp 2.000.000 - Rp 4.999.999',
        'Rp 5.000.000 - Rp 20.000.000',
        '> Rp 20.000.000',
    ];

    /**
     * @return array<int, string>
     */
    public static function allowedPenghasilanValues(?string $preservedLegacyValue = null): array
    {
        $options = self::PENGHASILAN_OPTIONS;
        $trimmedLegacy = $preservedLegacyValue !== null ? trim($preservedLegacyValue) : null;
        if ($trimmedLegacy !== null && $trimmedLegacy !== '' && ! in_array($trimmedLegacy, $options, true)) {
            $options[] = $trimmedLegacy;
        }

        return $options;
    }

    protected $fillable = [
        'no_kk',
        'nik_ayah',
        'nama_ayah',
        'pekerjaan_ayah',
        'penghasilan_ayah',
        'nik_ibu',
        'nama_ibu',
        'pekerjaan_ibu',
        'penghasilan_ibu',
        'nama_wali',
        'nik_wali',
        'hubungan_wali',
        'telepon',
        'email',
        'alamat',
    ];

    public function siswa(): HasMany
    {
        return $this->hasMany(Siswa::class, 'orang_tua_id');
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(User::class, 'orang_tua_id');
    }
}
