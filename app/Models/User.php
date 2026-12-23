<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\NewAccessToken;

#[Fillable(['name', 'username', 'email', 'password', 'role', 'unit_id', 'is_aktif', 'karyawan_id', 'siswa_id', 'orang_tua_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const PROTECTED_ADMIN_ROLES = [
        'superadmin',
        'operator',
    ];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function orangTua(): BelongsTo
    {
        return $this->belongsTo(OrangTua::class, 'orang_tua_id');
    }

    public function isSuperadmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isOperator(): bool
    {
        return $this->role === 'operator';
    }

    public function isKetuaYayasan(): bool
    {
        return $this->role === 'ketua_yayasan';
    }

    public function isKepalaSekolah(): bool
    {
        return $this->role === 'kepala_sekolah';
    }

    public function canAccessBackoffice(): bool
    {
        return in_array($this->role, ['superadmin', 'operator'], true);
    }

    public function canAccessBi(): bool
    {
        return in_array($this->role, ['superadmin', 'ketua_yayasan', 'kepala_sekolah'], true);
    }

    public function canAccessPortal(): bool
    {
        return $this->canAccessBackoffice() || $this->canAccessBi();
    }

    public function hasGlobalUnitScope(): bool
    {
        return in_array($this->role, ['superadmin', 'ketua_yayasan'], true);
    }

    /**
     * Resolve all active/effective roles for API & SSO consumers (including dual roles).
     *
     * @return array<int, string>
     */
    public function resolvedRoles(): array
    {
        $roles = [$this->role];

        if ($this->relationLoaded('karyawan') && $this->karyawan) {
            $roles = array_merge($roles, $this->karyawan->role_list);
        }

        if ($this->relationLoaded('siswa') && $this->siswa) {
            $hasAlumni = $this->siswa->relationLoaded('alumni')
                ? $this->siswa->alumni->isNotEmpty()
                : ($this->siswa->relationLoaded('latestAlumni')
                    ? $this->siswa->latestAlumni !== null
                    : $this->siswa->alumni()->exists());

            if ($hasAlumni || $this->siswa->status === 'lulus') {
                $roles[] = 'alumni';
            }
        }

        return array_values(array_unique(array_filter($roles)));
    }

    public function homeRouteName(): string
    {
        return $this->canAccessBackoffice() ? 'dashboard' : 'bi.overview';
    }

    public function canAccessUnit(int|Unit|null $unit): bool
    {
        if ($this->hasGlobalUnitScope()) {
            return true;
        }

        if ($unit === null) {
            return false;
        }

        $targetUnitId = $unit instanceof Unit ? $unit->id : $unit;
        return (int) $this->unit_id === (int) $targetUnitId;
    }

    /**
     * Create a new personal access token with official secret key prefix: sk-yayasan-ph-
     *
     * @param  string  $name
     * @param  array  $abilities
     * @param  \DateTimeInterface|null  $expiresAt
     * @return \Laravel\Sanctum\NewAccessToken
     */
    public function createToken(string $name, array $abilities = ['*'], ?DateTimeInterface $expiresAt = null)
    {
        $plainTextToken = sprintf(
            'sk-yayasan-ph-%s%s',
            $entropy = Str::random(40),
            hash('crc32b', $entropy)
        );

        $token = $this->tokens()->create([
            'name' => $name,
            'token' => hash('sha256', $plainTextToken),
            'abilities' => $abilities,
            'expires_at' => $expiresAt,
        ]);

        return new NewAccessToken($token, $plainTextToken);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_aktif' => 'boolean',
        ];
    }
}
