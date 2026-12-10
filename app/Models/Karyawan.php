<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Karyawan extends Model
{
    /** @use HasFactory<\Database\Factories\KaryawanFactory> */
    use HasFactory, SoftDeletes;

    public const ALL_ROLES = [
        'guru',
        'pustakawan',
        'musyrif',
        'ketua_yayasan',
        'kepala_sekolah',
        'staf',
    ];

    public const NON_GURU_ROLES = [
        'pustakawan',
        'musyrif',
        'ketua_yayasan',
        'kepala_sekolah',
        'staf',
    ];

    public const ROLE_PRIORITY = [
        'ketua_yayasan',
        'kepala_sekolah',
        'guru',
        'musyrif',
        'pustakawan',
        'staf',
    ];

    protected $table = 'karyawan';

    protected $fillable = [
        'nip',
        'nuptk',
        'nik',
        'nama',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'unit_id',
        'role',
        'status_kepegawaian',
        'telepon',
        'email',
        'alamat',
        'pendidikan_terakhir',
        'tanggal_masuk',
        'is_aktif',
        'foto',
    ];

    protected $appends = [
        'foto_url',
        'role_list',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'tanggal_masuk' => 'date',
        'is_aktif' => 'boolean',
    ];

    public function getFotoUrlAttribute(): ?string
    {
        return $this->foto ? asset('storage/' . $this->foto) : null;
    }

    public static function sortRolesByPriority(array $roles): array
    {
        $normalized = array_values(array_unique(array_filter(
            array_map(fn ($r) => is_string($r) ? strtolower(trim($r)) : '', $roles),
            fn ($r) => in_array($r, self::ALL_ROLES, true)
        )));

        usort($normalized, function (string $a, string $b): int {
            $posA = array_search($a, self::ROLE_PRIORITY, true);
            $posB = array_search($b, self::ROLE_PRIORITY, true);
            $posA = $posA === false ? PHP_INT_MAX : $posA;
            $posB = $posB === false ? PHP_INT_MAX : $posB;

            return $posA <=> $posB;
        });

        return $normalized;
    }

    public static function resolvePrimaryRole(array $roles, ?string $fallback = null): ?string
    {
        $sorted = self::sortRolesByPriority($roles);
        if (!empty($sorted)) {
            return $sorted[0];
        }

        if (is_string($fallback)) {
            $normalized = strtolower(trim($fallback));
            if (in_array($normalized, self::ALL_ROLES, true)) {
                return $normalized;
            }
        }

        return null;
    }

    public function getRoleListAttribute(): array
    {
        if ($this->relationLoaded('roles') && $this->roles->isNotEmpty()) {
            return self::sortRolesByPriority($this->roles->pluck('role')->values()->all());
        }

        $roles = $this->roles()->pluck('role')->values()->all();
        if (!empty($roles)) {
            return self::sortRolesByPriority($roles);
        }

        return $this->role ? [$this->role] : [];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'karyawan_id');
    }

    public function roles(): HasMany
    {
        return $this->hasMany(KaryawanRole::class, 'karyawan_id');
    }

    public function guruMapel(): HasMany
    {
        return $this->hasMany(GuruMapel::class, 'guru_id');
    }

    public function jadwalPelajaran(): HasMany
    {
        return $this->hasMany(JadwalPelajaran::class, 'guru_id');
    }

    public function hasRole(string $role): bool
    {
        return in_array($role, $this->role_list, true);
    }

    public function syncRoles(array $roles): void
    {
        $normalized = self::sortRolesByPriority($roles);

        if (empty($normalized) && $this->role) {
            $normalized = [$this->role];
        }

        $this->roles()->whereNotIn('role', $normalized)->delete();

        foreach ($normalized as $role) {
            $this->roles()->firstOrCreate(['role' => $role]);
        }

        $resolvedPrimary = self::resolvePrimaryRole($normalized);
        if ($resolvedPrimary && $this->role !== $resolvedPrimary) {
            $this->update(['role' => $resolvedPrimary]);
        }

        $this->unsetRelation('roles');
        $this->load('roles');
    }

    public function scopeWithRole(Builder $query, string $role): Builder
    {
        return $query->where(function (Builder $q) use ($role) {
            $q->where('role', $role)
              ->orWhereHas('roles', fn (Builder $rq) => $rq->where('role', $role));
        });
    }

    public function scopeWithAnyRole(Builder $query, array $roles): Builder
    {
        return $query->where(function (Builder $q) use ($roles) {
            $q->whereIn('role', $roles)
              ->orWhereHas('roles', fn (Builder $rq) => $rq->whereIn('role', $roles));
        });
    }
}
