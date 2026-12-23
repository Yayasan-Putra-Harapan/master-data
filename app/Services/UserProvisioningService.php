<?php

namespace App\Services;

use App\Models\Karyawan;
use App\Models\OrangTua;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserProvisioningService
{
    private ?string $cachedDefaultOrtuHash = null;

    /**
     * Find an existing user for a master entity without hijacking another entity's account.
     */
    protected function findUser(string $foreignKey, int $id, ?string $email, ?string $username): ?User
    {
        $user = User::where($foreignKey, $id)->first();

        if ($user) {
            return $user;
        }

        $isUnlinked = static fn (User $candidate): bool => $candidate->karyawan_id === null
            && $candidate->siswa_id === null
            && $candidate->orang_tua_id === null;

        if ($email) {
            $user = User::where('email', $email)->first();
            if ($user && $isUnlinked($user)) {
                return $user;
            }
        }

        if ($username) {
            $user = User::where('username', $username)->first();
            if ($user && $isUnlinked($user)) {
                return $user;
            }
        }

        return null;
    }

    /**
     * Guarantee a username stays unique across all user accounts.
     */
    protected function uniqueUsername(string $username, ?int $ignoreUserId = null): string
    {
        $candidate = $username;
        $suffix = 1;

        while (User::where('username', $candidate)->when($ignoreUserId, fn ($q) => $q->whereKeyNot($ignoreUserId))->exists()) {
            $candidate = $username.'_'.$suffix;
            $suffix++;

            if ($suffix > 50) {
                $candidate = $username.'_'.Str::lower(Str::random(5));
                break;
            }
        }

        return $candidate;
    }

    /**
     * Guarantee an email stays unique across all user accounts with a single probe query.
     */
    protected function uniqueEmail(
        string $email,
        ?int $ignoreUserId = null,
        string $separator = '_',
        int $startSuffix = 1
    ): string {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, 'putraharapan.my.id');
        $escapedLocal = addcslashes($local, '\\%_');

        $takenEmails = User::query()
            ->when($ignoreUserId, fn ($q) => $q->whereKeyNot($ignoreUserId))
            ->where(function ($q) use ($email, $escapedLocal, $domain) {
                $q->where('email', $email)
                    ->orWhere('email', 'like', $escapedLocal.'%@'.$domain);
            })
            ->pluck('email')
            ->map(fn (string $taken) => strtolower($taken))
            ->flip()
            ->all();

        $candidate = strtolower($email);
        if (! isset($takenEmails[$candidate])) {
            return $candidate;
        }

        $maxSuffix = $startSuffix + 50;
        for ($suffix = $startSuffix; $suffix <= $maxSuffix; $suffix++) {
            $next = strtolower($local.$separator.$suffix.'@'.$domain);
            if (! isset($takenEmails[$next])) {
                return $next;
            }
        }

        $fallbackSep = $separator !== '' ? $separator : '_';
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $random = strtolower($local.$fallbackSep.Str::lower(Str::random(5)).'@'.$domain);
            if (! isset($takenEmails[$random]) && ! User::where('email', $random)->exists()) {
                return $random;
            }
        }

        return strtolower($local.$fallbackSep.Str::lower(Str::random(10)).'@'.$domain);
    }

    /**
     * Save a provisioned user while retrying transient unique email/username races.
     */
    protected function saveUserSafely(
        User $user,
        string $baseUsername,
        string $baseEmail,
        string $emailSeparator = '_',
        int $emailStartSuffix = 1
    ): void {
        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                DB::transaction(fn () => $user->save());

                return;
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt === 2) {
                    throw $e;
                }

                $ignoreId = $user->exists ? $user->id : null;
                $user->username = $this->uniqueUsername($baseUsername, $ignoreId);
                $user->email = $this->uniqueEmail($baseEmail, $ignoreId, $emailSeparator, $emailStartSuffix);
            }
        }
    }

    /**
     * Build sanitized first.last email local-part from a student's full name.
     */
    protected function siswaEmailLocalPart(Siswa $siswa): string
    {
        $ascii = Str::lower(Str::ascii((string) $siswa->nama_lengkap));
        $rawTokens = preg_split('/\s+/', trim($ascii), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $tokens = [];

        foreach ($rawTokens as $token) {
            $clean = preg_replace('/[^a-z0-9]/', '', $token) ?? '';
            if ($clean !== '') {
                $tokens[] = $clean;
            }
        }

        if ($tokens === []) {
            $fallback = preg_replace('/[^a-z0-9]/', '', Str::lower((string) $siswa->nisn)) ?: 'siswa';

            return substr($fallback, 0, 55);
        }

        $base = count($tokens) === 1
            ? $tokens[0]
            : $tokens[0].'.'.$tokens[count($tokens) - 1];

        return rtrim(substr($base, 0, 55), '.');
    }

    /**
     * Provision or sync User account for Siswa.
     */
    public function syncSiswaUser(Siswa $siswa, ?string $customUsername = null, ?string $customPassword = null): User
    {
        $username = $customUsername ?: ($siswa->custom_username ?? $siswa->nisn);
        $baseLocal = $this->siswaEmailLocalPart($siswa);
        $baseEmail = $baseLocal.'@siswa.putraharapan.my.id';

        // Match only by siswa_id or unique username — never adopt unrelated/orphan accounts by name-based email.
        $user = $this->findUser('siswa_id', $siswa->id, null, $username);

        $baseUsernameForResolution = $customUsername ?: ($user?->username ?: $username);
        $username = $this->uniqueUsername($baseUsernameForResolution, $user?->id);

        $existingEmail = $user?->exists ? strtolower((string) $user->email) : '';
        $matchesCurrentName = $existingEmail !== ''
            && preg_match('/^'.preg_quote($baseLocal, '/').'(?:[2-9]|[1-9]\d+|_[a-z0-9]{5,10})?@siswa\.putraharapan\.my\.id$/', $existingEmail) === 1;

        if ($matchesCurrentName && ! User::where('email', $existingEmail)->whereKeyNot($user->id)->exists()) {
            $email = $existingEmail;
        } else {
            $email = $this->uniqueEmail($baseEmail, $user?->id, separator: '', startSuffix: 2);
        }

        $birthPass = $siswa->tanggal_lahir ? $siswa->tanggal_lahir->format('dmY') : '12345678';
        $finalPassword = $customPassword ?: ($siswa->custom_password ?: $birthPass);

        if (! $user) {
            $user = new User();
            $user->password = Hash::make($finalPassword);
            $user->email_verified_at = now();
        } elseif ($customPassword || $siswa->custom_password) {
            $user->password = Hash::make($finalPassword);
        }

        $siswa->unsetRelation('alumni');
        $siswa->unsetRelation('latestAlumni');

        $latestAlumni = $siswa->latestAlumni()->first();
        $hasAlumni = $latestAlumni !== null;
        $hasProtectedRole = $user->exists && in_array($user->role, User::PROTECTED_ADMIN_ROLES, true);

        $user->name = $siswa->nama_lengkap;
        $user->username = $username;
        $user->email = $email;

        if ($siswa->status === 'aktif') {
            if (! $hasProtectedRole) {
                $user->role = 'siswa';
            }
            if (! ($hasProtectedRole && $user->isSuperadmin())) {
                $user->unit_id = $siswa->unit_id;
            }
            $user->is_aktif = true;
        } elseif ($siswa->status === 'lulus' || $hasAlumni) {
            if (! $hasProtectedRole) {
                $user->role = 'alumni';
            }
            if (! ($hasProtectedRole && $user->isSuperadmin())) {
                $user->unit_id = $latestAlumni?->unit_id ?? $siswa->unit_id;
            }
            $user->is_aktif = true;
        } else {
            if (! $hasProtectedRole) {
                $user->role = 'siswa';
            }
            if (! ($hasProtectedRole && $user->isSuperadmin())) {
                $user->unit_id = $siswa->unit_id;
            }
            $user->is_aktif = false;
        }

        $user->siswa_id = $siswa->id;
        $this->saveUserSafely($user, $baseUsernameForResolution, $baseEmail, '', 2);

        return $user;
    }

    /**
     * Handle soft delete or deletion of Siswa.
     */
    public function deleteSiswaUser(Siswa $siswa): void
    {
        User::where('siswa_id', $siswa->id)->update(['is_aktif' => false]);
    }

    /**
     * Provision or sync User account for Karyawan.
     */
    public function syncKaryawanUser(Karyawan $karyawan, ?string $customUsername = null, ?string $customPassword = null): User
    {
        $username = $customUsername ?: ($karyawan->custom_username ?: ($karyawan->nip ?: ($karyawan->nuptk ?: $karyawan->nik)));
        $password = $customPassword ?: ($karyawan->custom_password ?? null);

        $user = $this->findUser('karyawan_id', $karyawan->id, $karyawan->email, $username);

        $username = $this->uniqueUsername($customUsername ?: ($user?->username ?: $username), $user?->id);
        $email = $this->uniqueEmail($karyawan->email, $user?->id);

        if (! $user) {
            $birthPass = $password ?: ($karyawan->tanggal_lahir ? $karyawan->tanggal_lahir->format('dmY') : 'karyawan123');
            $user = new User();
            $user->password = Hash::make($birthPass);
            $user->email_verified_at = now();
        } elseif ($password) {
            $user->password = Hash::make($password);
        }

        $hasProtectedRole = $user->exists && in_array($user->role, User::PROTECTED_ADMIN_ROLES, true);

        $user->name = $karyawan->nama;
        $user->username = $username;
        $user->email = $email;
        if (! $hasProtectedRole) {
            $user->role = $karyawan->role;
        }
        if (! ($hasProtectedRole && $user->isSuperadmin())) {
            $user->unit_id = $karyawan->unit_id;
        }
        $user->is_aktif = (bool) $karyawan->is_aktif;
        $user->karyawan_id = $karyawan->id;
        $user->save();

        return $user;
    }

    /**
     * Handle soft delete or deletion of Karyawan.
     */
    public function deleteKaryawanUser(Karyawan $karyawan): void
    {
        User::where('karyawan_id', $karyawan->id)->update(['is_aktif' => false]);
    }

    /**
     * Provision or sync User account for Orang Tua.
     */
    public function syncOrangTuaUser(OrangTua $orangTua, ?string $customUsername = null, ?string $customPassword = null): ?User
    {
        $nik = $orangTua->nik_ayah ?: ($orangTua->nik_ibu ?: ($orangTua->no_kk ?: null));
        $username = $customUsername ?: ($orangTua->custom_username ?: ($nik ?: ('ortu_'.$orangTua->id)));
        $email = $orangTua->email ?: ("{$username}@putraharapan.my.id");
        $nama = $orangTua->nama_ayah ?: ($orangTua->nama_ibu ?: ($orangTua->nama_wali ?: 'Orang Tua Siswa'));
        $password = $customPassword ?: ($orangTua->custom_password ?? null);

        $user = $this->findUser('orang_tua_id', $orangTua->id, $email, $username);

        $username = $this->uniqueUsername($customUsername ?: ($user?->username ?: $username), $user?->id);
        $email = $this->uniqueEmail($email, $user?->id);

        if (! $user) {
            $user = new User();
            if ($password) {
                $user->password = Hash::make($password);
            } else {
                $user->password = $this->cachedDefaultOrtuHash ??= Hash::make('ortu123');
            }
            $user->email_verified_at = now();
        } elseif ($password) {
            $user->password = Hash::make($password);
        }

        $user->name = $nama;
        $user->username = $username;
        $user->email = $email;
        $user->role = 'orang_tua';
        $user->unit_id = null;
        $user->is_aktif = true;
        $user->orang_tua_id = $orangTua->id;
        $user->save();

        return $user;
    }

    /**
     * Handle soft delete or deletion of Orang Tua.
     */
    public function deleteOrangTuaUser(OrangTua $orangTua): void
    {
        User::where('orang_tua_id', $orangTua->id)->update(['is_aktif' => false]);
    }

    /**
     * Sync all existing Karyawan, Siswa, and OrangTua into Users table.
     */
    public function syncAllExisting(): array
    {
        $karyawanCount = 0;
        $siswaCount = 0;
        $orangTuaCount = 0;

        DB::transaction(function () use (&$karyawanCount, &$siswaCount, &$orangTuaCount): void {
            Karyawan::chunk(100, function ($items) use (&$karyawanCount) {
                foreach ($items as $item) {
                    $this->syncKaryawanUser($item);
                    $karyawanCount++;
                }
            });

            Siswa::chunk(100, function ($items) use (&$siswaCount) {
                foreach ($items as $item) {
                    $this->syncSiswaUser($item);
                    $siswaCount++;
                }
            });

            OrangTua::chunk(100, function ($items) use (&$orangTuaCount) {
                foreach ($items as $item) {
                    $this->syncOrangTuaUser($item);
                    $orangTuaCount++;
                }
            });
        });

        return [
            'karyawan' => $karyawanCount,
            'siswa' => $siswaCount,
            'orang_tua' => $orangTuaCount,
        ];
    }
}
