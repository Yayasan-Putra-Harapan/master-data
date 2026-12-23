<?php

namespace App\Services;

use App\Models\Alumni;
use App\Models\Bangunan;
use App\Models\Ekstrakurikuler;
use App\Models\GuruMapel;
use App\Models\JadwalPelajaran;
use App\Models\Karyawan;
use App\Models\Kelas;
use App\Models\Kurikulum;
use App\Models\MataPelajaran;
use App\Models\OrangTua;
use App\Models\Ruang;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vendor;
use App\Rules\PoligonGeoJson;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as ValidationValidator;

class MasterDataImportService
{
    private const DIMENSIONS = ['completeness', 'uniqueness', 'consistency', 'validity', 'accuracy'];

    private const DIMENSION_LABELS = [
        'completeness' => 'Completeness (Kelengkapan)',
        'uniqueness' => 'Uniqueness (Keunikan)',
        'consistency' => 'Consistency (Konsistensi)',
        'validity' => 'Validity (Keabsahan)',
        'accuracy' => 'Accuracy (Akurasi)',
    ];

    // ================= SISWA =================
    public function importSiswa(UploadedFile $file, bool $dryRun = false): array
    {
        $unitsByCode = Unit::all()->keyBy(fn (Unit $u) => strtoupper($u->kode_unit));
        $ortuByTel = OrangTua::pluck('id', 'telepon')->all();
        $ortuByKk = OrangTua::whereNotNull('no_kk')->where('no_kk', '!=', '')->pluck('id', 'no_kk')->all();

        $existingNisn = array_flip(Siswa::withTrashed()->pluck('nisn')->filter()->all());
        $existingNik = array_flip(Siswa::withTrashed()->whereNotNull('nik')->pluck('nik')->filter()->all());
        $existingNis = array_flip(Siswa::withTrashed()->whereNotNull('nis')->pluck('nis')->filter()->all());
        $seen = ['nisn' => [], 'nik' => [], 'nis' => []];

        return $this->runCsvImport(
            $file,
            ['nisn', 'nama_lengkap', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'kode_unit', 'alamat', 'angkatan'],
            'siswa',
            $dryRun,
            function (array $data, int $rowNum, bool $isDryRun) use (
                $unitsByCode,
                $ortuByTel,
                $ortuByKk,
                $existingNisn,
                $existingNik,
                $existingNis,
                &$seen
            ): array {
                $violations = $this->emptyViolations();
                $nisn = $data['nisn'] ?? '';
                $nik = $data['nik'] ?? '';
                $nis = $data['nis'] ?? '';
                $kodeUnit = strtoupper($data['kode_unit'] ?? '');
                $status = strtolower($data['status'] ?: 'aktif');
                $gender = strtoupper($data['jenis_kelamin'] ?? '');
                $identifier = $nisn !== '' ? "NISN {$nisn}" : ($data['nama_lengkap'] ?: "Baris {$rowNum}");

                $this->checkRequiredCells($data, [
                    'nisn' => 'NISN',
                    'nama_lengkap' => 'Nama lengkap',
                    'jenis_kelamin' => 'Jenis kelamin',
                    'tempat_lahir' => 'Tempat lahir',
                    'tanggal_lahir' => 'Tanggal lahir',
                    'kode_unit' => 'Kode unit',
                    'alamat' => 'Alamat',
                    'angkatan' => 'Angkatan',
                ], $violations);

                /** @var Unit|null $unit */
                $unit = $kodeUnit !== '' ? $unitsByCode->get($kodeUnit) : null;
                if ($kodeUnit !== '' && ! $unit) {
                    $violations['consistency'][] = "Unit '{$kodeUnit}' tidak ditemukan";
                }

                $orangTuaId = null;
                $ortuTel = trim((string) ($data['telepon_orang_tua'] ?? ''));
                $ortuKk = trim((string) ($data['no_kk_orang_tua'] ?? ''));
                if ($ortuKk !== '') {
                    $orangTuaId = $ortuByKk[$ortuKk] ?? null;
                    if (! $orangTuaId) {
                        $violations['consistency'][] = "Orang tua dengan No. KK '{$ortuKk}' tidak ditemukan";
                    }
                } elseif ($ortuTel !== '') {
                    $orangTuaId = $ortuByTel[$ortuTel] ?? null;
                    if (! $orangTuaId) {
                        $violations['consistency'][] = "Orang tua dengan telepon '{$ortuTel}' tidak ditemukan";
                    }
                }

                $this->checkUniqueValue($nisn, $existingNisn, $seen['nisn'], $rowNum, 'NISN', $violations);
                $this->checkUniqueValue($nik, $existingNik, $seen['nik'], $rowNum, 'NIK', $violations);
                $this->checkUniqueValue($nis, $existingNis, $seen['nis'], $rowNum, 'NIS', $violations);

                $rawBoarding = strtolower(trim((string) ($data['is_boarding'] ?? '')));
                $isBoarding = false;
                if ($rawBoarding !== '') {
                    if (in_array($rawBoarding, ['1', 'true', 'ya', 'yes', 'boarding'], true)) {
                        $isBoarding = true;
                    } elseif (in_array($rawBoarding, ['0', 'false', 'tidak', 'no', 'reguler'], true)) {
                        $isBoarding = false;
                    } else {
                        $violations['validity'][] = "Nilai kolom is_boarding '{$data['is_boarding']}' tidak valid (gunakan 1/0 atau Ya/Tidak)";
                    }
                }

                $validator = Validator::make([
                    'nisn' => $nisn !== '' ? $nisn : null,
                    'nik' => $nik !== '' ? $nik : null,
                    'nis' => $nis !== '' ? $nis : null,
                    'nama_lengkap' => $data['nama_lengkap'] !== '' ? $data['nama_lengkap'] : null,
                    'jenis_kelamin' => $gender !== '' ? $gender : null,
                    'tempat_lahir' => $data['tempat_lahir'] !== '' ? $data['tempat_lahir'] : null,
                    'tanggal_lahir' => $data['tanggal_lahir'] !== '' ? $data['tanggal_lahir'] : null,
                    'no_hp' => ($data['no_hp'] ?? '') !== '' ? $data['no_hp'] : null,
                    'alamat' => $data['alamat'] !== '' ? $data['alamat'] : null,
                    'angkatan' => $data['angkatan'] !== '' ? $data['angkatan'] : null,
                    'status' => $status,
                    'tahun_lulus' => ($data['tahun_lulus'] ?? '') !== '' ? $data['tahun_lulus'] : null,
                ], [
                    'nisn' => ['nullable', 'digits:10'],
                    'nik' => ['nullable', 'digits:16'],
                    'nis' => ['nullable', 'string', 'max:20'],
                    'nama_lengkap' => ['nullable', 'string', 'max:150'],
                    'jenis_kelamin' => ['nullable', 'in:L,P'],
                    'tempat_lahir' => ['nullable', 'string', 'max:100'],
                    'tanggal_lahir' => ['nullable', 'date', 'before:today'],
                    'no_hp' => ['nullable', 'string', 'max:25', 'regex:/^(\+62|62|0)[0-9]{8,15}$/'],
                    'alamat' => ['nullable', 'string', 'max:500'],
                    'angkatan' => ['nullable', 'integer', 'between:1945,2035'],
                    'status' => ['required', 'in:aktif,lulus,mutasi,keluar'],
                    'tahun_lulus' => ['nullable', 'integer', 'between:1950,2035'],
                ], [
                    'nisn.digits' => 'NISN harus 10 digit angka',
                    'nik.digits' => 'NIK harus 16 digit angka',
                    'jenis_kelamin.in' => 'Jenis kelamin harus L atau P',
                    'tanggal_lahir.date' => 'Format tanggal lahir tidak valid',
                    'tanggal_lahir.before' => 'Tanggal lahir harus sebelum hari ini',
                    'no_hp.regex' => 'Format nomor HP tidak valid',
                    'angkatan.integer' => 'Angkatan harus berupa angka tahun',
                    'angkatan.between' => 'Angkatan harus antara tahun 1945 hingga 2035',
                    'status.in' => 'Status siswa harus aktif, lulus, mutasi, atau keluar',
                    'tahun_lulus.between' => 'Tahun lulus harus antara 1950 hingga 2035',
                ]);

                $this->collectValidatorViolations($validator, $violations, [
                    'angkatan.Between' => 'accuracy',
                    'tahun_lulus.Between' => 'accuracy',
                ]);

                if ($status === 'aktif' && $unit && ($data['tanggal_lahir'] ?? '') !== '' && ! $validator->errors()->has('tanggal_lahir')) {
                    $ageError = $unit->validateStudentAgeMessage($data['tanggal_lahir']);
                    if ($ageError !== null) {
                        $violations['accuracy'][] = $ageError;
                    }
                }

                if ($this->hasViolations($violations)) {
                    return $this->failRow($identifier, $violations);
                }

                if (! $isDryRun) {
                    $siswa = new Siswa([
                        'nisn' => $nisn,
                        'nis' => $nis !== '' ? $nis : null,
                        'nik' => $nik !== '' ? $nik : null,
                        'nama_lengkap' => $data['nama_lengkap'],
                        'nama_panggilan' => ($data['nama_panggilan'] ?? '') !== '' ? $data['nama_panggilan'] : null,
                        'jenis_kelamin' => $gender,
                        'tempat_lahir' => $data['tempat_lahir'],
                        'tanggal_lahir' => $data['tanggal_lahir'],
                        'agama' => ($data['agama'] ?? '') !== '' ? $data['agama'] : 'Islam',
                        'unit_id' => $unit->id,
                        'is_boarding' => $isBoarding,
                        'orang_tua_id' => $orangTuaId,
                        'no_hp' => ($data['no_hp'] ?? '') !== '' ? $data['no_hp'] : null,
                        'alamat' => $data['alamat'],
                        'angkatan' => (int) $data['angkatan'],
                        'status' => $status,
                    ]);
                    $siswa->pendingTahunLulus = ! empty($data['tahun_lulus']) ? (int) $data['tahun_lulus'] : null;
                    $siswa->save();
                }

                return ['valid' => true];
            }
        );
    }

    // ================= KARYAWAN & GURU =================
    public function importKaryawan(UploadedFile $file, bool $forceGuru = false, bool $dryRun = false): array
    {
        $expected = $forceGuru
            ? ['nik', 'nama', 'jenis_kelamin', 'tanggal_lahir', 'kode_unit', 'telepon', 'email', 'tanggal_masuk']
            : ['nik', 'nama', 'jenis_kelamin', 'tanggal_lahir', 'kode_unit', 'role', 'telepon', 'email', 'tanggal_masuk'];

        $unitsByCode = Unit::all()->keyBy(fn (Unit $u) => strtoupper($u->kode_unit));
        $existingNik = array_flip(Karyawan::withTrashed()->pluck('nik')->filter()->all());
        $existingEmail = array_flip(Karyawan::withTrashed()->pluck('email')->filter()->map(fn ($v) => strtolower($v))->all());
        $existingUserEmail = array_flip(User::pluck('email')->filter()->map(fn ($v) => strtolower($v))->all());
        $existingNip = array_flip(Karyawan::withTrashed()->whereNotNull('nip')->pluck('nip')->filter()->all());
        $existingNuptk = array_flip(Karyawan::withTrashed()->whereNotNull('nuptk')->pluck('nuptk')->filter()->all());
        $seen = ['nik' => [], 'email' => [], 'nip' => [], 'nuptk' => []];

        return $this->runCsvImport(
            $file,
            $expected,
            $forceGuru ? 'guru' : 'karyawan',
            $dryRun,
            function (array $data, int $rowNum, bool $isDryRun) use (
                $forceGuru,
                $unitsByCode,
                $existingNik,
                $existingEmail,
                $existingUserEmail,
                $existingNip,
                $existingNuptk,
                &$seen
            ): array {
                $violations = $this->emptyViolations();
                $nik = $data['nik'] ?? '';
                $email = strtolower($data['email'] ?? '');
                $nip = $data['nip'] ?? '';
                $nuptk = $data['nuptk'] ?? '';
                $kodeUnit = strtoupper($data['kode_unit'] ?? '');
                $gender = strtoupper($data['jenis_kelamin'] ?? '');
                $identifier = $nik !== '' ? "NIK {$nik}" : ($data['nama'] ?: "Baris {$rowNum}");

                $requiredCells = [
                    'nik' => 'NIK',
                    'nama' => 'Nama lengkap',
                    'jenis_kelamin' => 'Jenis kelamin',
                    'tanggal_lahir' => 'Tanggal lahir',
                    'kode_unit' => 'Kode unit',
                    'telepon' => 'Telepon',
                    'email' => 'Email',
                    'tanggal_masuk' => 'Tanggal masuk',
                ];
                if (! $forceGuru && trim((string) ($data['roles'] ?? '')) === '') {
                    $requiredCells['role'] = 'Peran/jabatan';
                }
                $this->checkRequiredCells($data, $requiredCells, $violations);

                /** @var Unit|null $unit */
                $unit = $kodeUnit !== '' ? $unitsByCode->get($kodeUnit) : null;
                if ($kodeUnit !== '' && ! $unit) {
                    $violations['consistency'][] = "Unit '{$kodeUnit}' tidak ditemukan";
                }

                $rawRoles = ! empty($data['roles'])
                    ? preg_split('/[,;|]+/', (string) $data['roles'])
                    : [];
                $parsedRoles = array_values(array_unique(array_filter(array_map(
                    fn ($r) => strtolower(trim((string) $r)),
                    $rawRoles
                ))));

                $rawRole = strtolower(trim((string) ($data['role'] ?? '')));
                if ($forceGuru) {
                    if (! in_array('guru', $parsedRoles, true)) {
                        array_unshift($parsedRoles, 'guru');
                    }
                } elseif ($rawRole !== '' && ! in_array($rawRole, $parsedRoles, true)) {
                    array_unshift($parsedRoles, $rawRole);
                }

                $primaryRole = Karyawan::resolvePrimaryRole($parsedRoles, $forceGuru ? 'guru' : $rawRole)
                    ?? ($forceGuru ? 'guru' : ($rawRole !== '' ? $rawRole : ($parsedRoles[0] ?? '')));

                $this->checkUniqueValue($nik, $existingNik, $seen['nik'], $rowNum, 'NIK', $violations);
                $this->checkUniqueValue($email, $existingEmail + $existingUserEmail, $seen['email'], $rowNum, 'Email', $violations);
                $this->checkUniqueValue($nip, $existingNip, $seen['nip'], $rowNum, 'NIP', $violations);
                $this->checkUniqueValue($nuptk, $existingNuptk, $seen['nuptk'], $rowNum, 'NUPTK', $violations);

                $validator = Validator::make([
                    'nik' => $nik !== '' ? $nik : null,
                    'nip' => $nip !== '' ? $nip : null,
                    'nuptk' => $nuptk !== '' ? $nuptk : null,
                    'nama' => $data['nama'] !== '' ? $data['nama'] : null,
                    'jenis_kelamin' => $gender !== '' ? $gender : null,
                    'tanggal_lahir' => $data['tanggal_lahir'] !== '' ? $data['tanggal_lahir'] : null,
                    'role' => $primaryRole !== '' ? $primaryRole : null,
                    'roles' => $parsedRoles,
                    'status_kepegawaian' => strtolower(($data['status_kepegawaian'] ?? '') !== '' ? $data['status_kepegawaian'] : 'tetap'),
                    'telepon' => $data['telepon'] !== '' ? $data['telepon'] : null,
                    'email' => $email !== '' ? $email : null,
                    'tanggal_masuk' => $data['tanggal_masuk'] !== '' ? $data['tanggal_masuk'] : null,
                ], [
                    'nik' => ['nullable', 'digits:16'],
                    'nip' => ['nullable', 'string', 'max:30'],
                    'nuptk' => ['nullable', 'digits:16'],
                    'nama' => ['nullable', 'string', 'max:100'],
                    'jenis_kelamin' => ['nullable', 'in:L,P'],
                    'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:-17 years'],
                    'role' => ['nullable', Rule::in(Karyawan::ALL_ROLES)],
                    'roles.*' => [Rule::in(Karyawan::ALL_ROLES)],
                    'status_kepegawaian' => ['required', 'in:tetap,kontrak,honorer'],
                    'telepon' => ['nullable', 'string', 'regex:/^(\+62|62|0)[0-9]{8,15}$/'],
                    'email' => ['nullable', 'email', 'max:100'],
                    'tanggal_masuk' => ['nullable', 'date'],
                ], [
                    'nik.digits' => 'NIK harus 16 digit',
                    'nuptk.digits' => 'NUPTK harus 16 digit',
                    'jenis_kelamin.in' => 'Jenis kelamin harus L atau P',
                    'tanggal_lahir.date' => 'Format tanggal lahir tidak valid',
                    'tanggal_lahir.before_or_equal' => 'Usia pegawai/guru minimal 17 tahun',
                    'role.in' => 'Peran tidak valid',
                    'status_kepegawaian.in' => 'Status kepegawaian harus tetap, kontrak, atau honorer',
                    'telepon.regex' => 'Format nomor telepon tidak valid',
                    'email.email' => 'Format email tidak valid',
                    'tanggal_masuk.date' => 'Format tanggal masuk tidak valid',
                ]);

                $this->collectValidatorViolations($validator, $violations, [
                    'tanggal_lahir.BeforeOrEqual' => 'accuracy',
                ]);

                if ($this->hasViolations($violations)) {
                    return $this->failRow($identifier, $violations);
                }

                if (! $isDryRun) {
                    $karyawan = Karyawan::create([
                        'nik' => $nik,
                        'nip' => $nip !== '' ? $nip : null,
                        'nuptk' => $nuptk !== '' ? $nuptk : null,
                        'nama' => $data['nama'],
                        'jenis_kelamin' => $gender,
                        'tempat_lahir' => ($data['tempat_lahir'] ?? '') !== '' ? $data['tempat_lahir'] : null,
                        'tanggal_lahir' => $data['tanggal_lahir'],
                        'unit_id' => $unit->id,
                        'role' => $primaryRole,
                        'status_kepegawaian' => strtolower(($data['status_kepegawaian'] ?? '') !== '' ? $data['status_kepegawaian'] : 'tetap'),
                        'telepon' => $data['telepon'],
                        'email' => $email,
                        'alamat' => ($data['alamat'] ?? '') !== '' ? $data['alamat'] : null,
                        'pendidikan_terakhir' => ($data['pendidikan_terakhir'] ?? '') !== '' ? $data['pendidikan_terakhir'] : null,
                        'tanggal_masuk' => $data['tanggal_masuk'],
                        'is_aktif' => true,
                    ]);
                    $karyawan->syncRoles($parsedRoles);
                }

                return ['valid' => true];
            }
        );
    }

    public function importGuru(UploadedFile $file, bool $dryRun = false): array
    {
        return $this->importKaryawan($file, true, $dryRun);
    }

    // ================= ORANG TUA =================
    public function importOrangTua(UploadedFile $file, bool $dryRun = false): array
    {
        $existingEmails = array_flip(
            collect(OrangTua::withTrashed()->whereNotNull('email')->pluck('email')->all())
                ->merge(User::pluck('email')->all())
                ->filter()
                ->map(fn ($v) => strtolower((string) $v))
                ->all()
        );
        $existingUsernames = array_flip(
            User::whereNotNull('username')->pluck('username')->filter()->map(fn ($v) => strtolower((string) $v))->all()
        );
        $seen = ['email' => [], 'username' => []];

        return $this->runCsvImport(
            $file,
            ['telepon', 'email', 'alamat'],
            'orang_tua',
            $dryRun,
            function (array $data, int $rowNum, bool $isDryRun) use ($existingEmails, $existingUsernames, &$seen): array {
                $violations = $this->emptyViolations();
                $email = strtolower(trim((string) ($data['email'] ?? '')));
                $username = strtolower(trim((string) ($data['username'] ?? '')));
                $namaAyah = $data['nama_ayah'] ?? '';
                $namaIbu = $data['nama_ibu'] ?? '';
                $namaWali = $data['nama_wali'] ?? '';
                $identifier = $namaAyah !== '' ? $namaAyah : ($namaIbu !== '' ? $namaIbu : ($namaWali !== '' ? $namaWali : ($email !== '' ? $email : "Baris {$rowNum}")));

                $this->checkRequiredCells($data, [
                    'telepon' => 'Nomor telepon',
                    'email' => 'Alamat email login',
                    'alamat' => 'Alamat tempat tinggal',
                ], $violations);

                if ($namaAyah === '' && $namaIbu === '' && $namaWali === '') {
                    $violations['completeness'][] = 'Minimal salah satu nama ayah, ibu, atau wali wajib diisi';
                }

                if (($data['nik_ayah'] ?? '') !== '' && $namaAyah === '') {
                    $violations['consistency'][] = 'Nama ayah wajib diisi ketika NIK ayah dicantumkan';
                }
                if (($data['nik_ibu'] ?? '') !== '' && $namaIbu === '') {
                    $violations['consistency'][] = 'Nama ibu wajib diisi ketika NIK ibu dicantumkan';
                }
                if (($data['nik_wali'] ?? '') !== '' && ($namaWali === '' || ($data['hubungan_wali'] ?? '') === '')) {
                    $violations['consistency'][] = 'Nama dan hubungan wali wajib diisi ketika NIK wali dicantumkan';
                }

                $this->checkUniqueValue($email, $existingEmails, $seen['email'], $rowNum, 'Email', $violations);
                $this->checkUniqueValue($username, $existingUsernames, $seen['username'], $rowNum, 'Username', $violations);

                $validator = Validator::make([
                    'no_kk' => ($data['no_kk'] ?? '') !== '' ? $data['no_kk'] : null,
                    'nik_ayah' => ($data['nik_ayah'] ?? '') !== '' ? $data['nik_ayah'] : null,
                    'nama_ayah' => $namaAyah !== '' ? $namaAyah : null,
                    'pekerjaan_ayah' => ($data['pekerjaan_ayah'] ?? '') !== '' ? $data['pekerjaan_ayah'] : null,
                    'penghasilan_ayah' => ($data['penghasilan_ayah'] ?? '') !== '' ? $data['penghasilan_ayah'] : null,
                    'nik_ibu' => ($data['nik_ibu'] ?? '') !== '' ? $data['nik_ibu'] : null,
                    'nama_ibu' => $namaIbu !== '' ? $namaIbu : null,
                    'pekerjaan_ibu' => ($data['pekerjaan_ibu'] ?? '') !== '' ? $data['pekerjaan_ibu'] : null,
                    'penghasilan_ibu' => ($data['penghasilan_ibu'] ?? '') !== '' ? $data['penghasilan_ibu'] : null,
                    'nama_wali' => $namaWali !== '' ? $namaWali : null,
                    'nik_wali' => ($data['nik_wali'] ?? '') !== '' ? $data['nik_wali'] : null,
                    'hubungan_wali' => ($data['hubungan_wali'] ?? '') !== '' ? $data['hubungan_wali'] : null,
                    'telepon' => ($data['telepon'] ?? '') !== '' ? $data['telepon'] : null,
                    'email' => $email !== '' ? $email : null,
                    'alamat' => ($data['alamat'] ?? '') !== '' ? $data['alamat'] : null,
                    'username' => $username !== '' ? $username : null,
                ], [
                    'no_kk' => ['nullable', 'digits:16'],
                    'nik_ayah' => ['nullable', 'digits:16'],
                    'nama_ayah' => ['nullable', 'string', 'max:100'],
                    'pekerjaan_ayah' => ['nullable', 'string', 'max:100'],
                    'penghasilan_ayah' => ['nullable', 'string', 'max:50', Rule::in(OrangTua::PENGHASILAN_OPTIONS)],
                    'nik_ibu' => ['nullable', 'digits:16'],
                    'nama_ibu' => ['nullable', 'string', 'max:100'],
                    'pekerjaan_ibu' => ['nullable', 'string', 'max:100'],
                    'penghasilan_ibu' => ['nullable', 'string', 'max:50', Rule::in(OrangTua::PENGHASILAN_OPTIONS)],
                    'nama_wali' => ['nullable', 'string', 'max:100'],
                    'nik_wali' => ['nullable', 'digits:16'],
                    'hubungan_wali' => ['nullable', 'string', 'max:50'],
                    'telepon' => ['nullable', 'string', 'regex:/^(\+62|62|0)[0-9]{8,15}$/'],
                    'email' => ['nullable', 'email', 'max:100'],
                    'alamat' => ['nullable', 'string', 'max:500'],
                    'username' => ['nullable', 'string', 'max:50', 'alpha_dash'],
                ], [
                    'no_kk.digits' => 'Nomor KK harus 16 digit angka',
                    'nik_ayah.digits' => 'NIK Ayah harus 16 digit angka',
                    'nik_ibu.digits' => 'NIK Ibu harus 16 digit angka',
                    'nik_wali.digits' => 'NIK Wali harus 16 digit angka',
                    'penghasilan_ayah.in' => 'Penghasilan ayah harus sesuai rentang standar Dapodik',
                    'penghasilan_ibu.in' => 'Penghasilan ibu harus sesuai rentang standar Dapodik',
                    'telepon.regex' => 'Format nomor telepon tidak valid',
                    'email.email' => 'Format email tidak valid',
                    'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah',
                ]);

                $this->collectValidatorViolations($validator, $violations, [
                    'penghasilan_ayah.In' => 'accuracy',
                    'penghasilan_ibu.In' => 'accuracy',
                ]);

                if ($this->hasViolations($violations)) {
                    return $this->failRow($identifier, $violations);
                }

                if (! $isDryRun) {
                    $orangTua = OrangTua::create([
                        'no_kk' => ($data['no_kk'] ?? '') !== '' ? $data['no_kk'] : null,
                        'nik_ayah' => ($data['nik_ayah'] ?? '') !== '' ? $data['nik_ayah'] : null,
                        'nama_ayah' => $namaAyah !== '' ? $namaAyah : null,
                        'pekerjaan_ayah' => ($data['pekerjaan_ayah'] ?? '') !== '' ? $data['pekerjaan_ayah'] : null,
                        'penghasilan_ayah' => ($data['penghasilan_ayah'] ?? '') !== '' ? $data['penghasilan_ayah'] : null,
                        'nik_ibu' => ($data['nik_ibu'] ?? '') !== '' ? $data['nik_ibu'] : null,
                        'nama_ibu' => $namaIbu !== '' ? $namaIbu : null,
                        'pekerjaan_ibu' => ($data['pekerjaan_ibu'] ?? '') !== '' ? $data['pekerjaan_ibu'] : null,
                        'penghasilan_ibu' => ($data['penghasilan_ibu'] ?? '') !== '' ? $data['penghasilan_ibu'] : null,
                        'nama_wali' => $namaWali !== '' ? $namaWali : null,
                        'nik_wali' => ($data['nik_wali'] ?? '') !== '' ? $data['nik_wali'] : null,
                        'hubungan_wali' => ($data['hubungan_wali'] ?? '') !== '' ? $data['hubungan_wali'] : null,
                        'telepon' => $data['telepon'],
                        'email' => $email,
                        'alamat' => $data['alamat'],
                    ]);
                    if ($username !== '') {
                        app(UserProvisioningService::class)->syncOrangTuaUser($orangTua, $username);
                    }
                }

                return ['valid' => true];
            }
        );
    }

    // ================= KELAS =================
    public function importKelas(UploadedFile $file, bool $dryRun = false): array
    {
        $unitsCache = Unit::pluck('id', 'kode_unit')->all();
        $taCache = TahunAjaran::pluck('id', 'kode')->all();
        $karyawanCache = Karyawan::withRole('guru')->whereNotNull('nip')->pluck('id', 'nip')->all();
        $existingCodes = array_flip(Kelas::withTrashed()->pluck('kode_kelas')->map(fn ($v) => strtoupper($v))->all());
        $seen = ['kode_kelas' => []];

        return $this->runCsvImport(
            $file,
            ['kode_kelas', 'nama_kelas', 'tingkat', 'kode_unit', 'kode_tahun_ajaran'],
            'kelas',
            $dryRun,
            function (array $data, int $rowNum, bool $isDryRun) use (
                $unitsCache,
                $taCache,
                $karyawanCache,
                $existingCodes,
                &$seen
            ): array {
                $violations = $this->emptyViolations();
                $kodeKelas = strtoupper($data['kode_kelas'] ?? '');
                $kodeUnit = strtoupper($data['kode_unit'] ?? '');
                $kodeTa = strtoupper($data['kode_tahun_ajaran'] ?? '');
                $nipWali = trim((string) ($data['nip_wali_kelas'] ?? ''));
                $identifier = $kodeKelas !== '' ? $kodeKelas : ($data['nama_kelas'] ?: "Baris {$rowNum}");

                $this->checkRequiredCells($data, [
                    'kode_kelas' => 'Kode kelas',
                    'nama_kelas' => 'Nama kelas',
                    'tingkat' => 'Tingkat kelas',
                    'kode_unit' => 'Kode unit',
                    'kode_tahun_ajaran' => 'Kode tahun ajaran',
                ], $violations);

                $unitId = $kodeUnit !== '' ? ($unitsCache[$kodeUnit] ?? null) : null;
                $taId = $kodeTa !== '' ? ($taCache[$kodeTa] ?? null) : null;
                $waliId = $nipWali !== '' ? ($karyawanCache[$nipWali] ?? null) : null;

                if ($kodeUnit !== '' && ! $unitId) {
                    $violations['consistency'][] = "Kode unit '{$kodeUnit}' tidak valid";
                }
                if ($kodeTa !== '' && ! $taId) {
                    $violations['consistency'][] = "Kode tahun ajaran '{$kodeTa}' tidak valid";
                }
                if ($nipWali !== '' && ! $waliId) {
                    $violations['consistency'][] = "Guru wali kelas dengan NIP '{$nipWali}' tidak ditemukan";
                }

                $this->checkUniqueValue($kodeKelas, $existingCodes, $seen['kode_kelas'], $rowNum, 'Kode kelas', $violations);

                $kapasitas = ($data['kapasitas'] ?? '') !== '' ? $data['kapasitas'] : 30;
                $validator = Validator::make([
                    'kode_kelas' => $kodeKelas !== '' ? $kodeKelas : null,
                    'nama_kelas' => $data['nama_kelas'] !== '' ? $data['nama_kelas'] : null,
                    'tingkat' => $data['tingkat'] !== '' ? $data['tingkat'] : null,
                    'kapasitas' => $kapasitas,
                ], [
                    'kode_kelas' => ['nullable', 'string', 'max:30'],
                    'nama_kelas' => ['nullable', 'string', 'max:100'],
                    'tingkat' => ['nullable', 'integer', 'between:1,12'],
                    'kapasitas' => ['required', 'integer', 'between:1,60'],
                ], [
                    'tingkat.between' => 'Tingkat kelas harus antara 1 hingga 12',
                    'kapasitas.between' => 'Kapasitas kelas harus antara 1 hingga 60 siswa',
                ]);

                $this->collectValidatorViolations($validator, $violations, [
                    'tingkat.Between' => 'accuracy',
                    'kapasitas.Between' => 'accuracy',
                ]);

                if ($this->hasViolations($violations)) {
                    return $this->failRow($identifier, $violations);
                }

                if (! $isDryRun) {
                    Kelas::create([
                        'kode_kelas' => $kodeKelas,
                        'nama_kelas' => $data['nama_kelas'],
                        'tingkat' => (int) $data['tingkat'],
                        'unit_id' => $unitId,
                        'tahun_ajaran_id' => $taId,
                        'wali_kelas_id' => $waliId,
                        'kapasitas' => (int) $kapasitas,
                    ]);
                }

                return ['valid' => true];
            }
        );
    }

    // ================= MATA PELAJARAN =================
    public function importMataPelajaran(UploadedFile $file, bool $dryRun = false): array
    {
        $unitsCache = Unit::pluck('id', 'kode_unit')->all();
        $kurikulumCache = \App\Models\Kurikulum::pluck('id', 'kode_kurikulum')
            ->mapWithKeys(fn ($id, $code) => [strtoupper(trim((string) $code)) => (int) $id])
            ->all();
        $existingCodes = array_flip(MataPelajaran::withTrashed()->pluck('kode_mapel')->map(fn ($v) => strtoupper($v))->all());
        $seen = ['kode_mapel' => []];

        return $this->runCsvImport(
            $file,
            ['kode_mapel', 'nama_mapel', 'kode_unit', 'kelompok', 'beban_jam'],
            'mata_pelajaran',
            $dryRun,
            function (array $data, int $rowNum, bool $isDryRun) use ($unitsCache, $kurikulumCache, $existingCodes, &$seen): array {
                $violations = $this->emptyViolations();
                $kodeMapel = strtoupper($data['kode_mapel'] ?? '');
                $kodeUnit = strtoupper($data['kode_unit'] ?? '');
                $kelompok = strtolower(($data['kelompok'] ?? '') !== '' ? $data['kelompok'] : 'wajib');
                $identifier = $kodeMapel !== '' ? $kodeMapel : ($data['nama_mapel'] ?: "Baris {$rowNum}");

                $this->checkRequiredCells($data, [
                    'kode_mapel' => 'Kode mapel',
                    'nama_mapel' => 'Nama mapel',
                    'kode_unit' => 'Kode unit',
                    'kelompok' => 'Kelompok',
                    'beban_jam' => 'Beban jam',
                ], $violations);

                $unitId = $kodeUnit !== '' ? ($unitsCache[$kodeUnit] ?? null) : null;
                if ($kodeUnit !== '' && ! $unitId) {
                    $violations['consistency'][] = "Kode unit '{$kodeUnit}' tidak ditemukan";
                }

                $rawKurCodes = trim((string) ($data['kode_kurikulum'] ?? ''));
                $kurikulumIds = [];
                if ($rawKurCodes !== '') {
                    foreach (preg_split('/[;|,]+/', $rawKurCodes) ?: [] as $code) {
                        $normCode = strtoupper(trim($code));
                        if ($normCode === '') {
                            continue;
                        }
                        if (! isset($kurikulumCache[$normCode])) {
                            $violations['consistency'][] = "Kode kurikulum '{$normCode}' tidak ditemukan";
                        } else {
                            $kurikulumIds[] = $kurikulumCache[$normCode];
                        }
                    }
                    $kurikulumIds = array_values(array_unique($kurikulumIds));
                }

                $this->checkUniqueValue($kodeMapel, $existingCodes, $seen['kode_mapel'], $rowNum, 'Kode mapel', $violations);

                $validator = Validator::make([
                    'kode_mapel' => $kodeMapel !== '' ? $kodeMapel : null,
                    'nama_mapel' => $data['nama_mapel'] !== '' ? $data['nama_mapel'] : null,
                    'kelompok' => $kelompok,
                    'beban_jam' => ($data['beban_jam'] ?? '') !== '' ? $data['beban_jam'] : null,
                ], [
                    'kode_mapel' => ['nullable', 'string', 'max:30'],
                    'nama_mapel' => ['nullable', 'string', 'max:100'],
                    'kelompok' => ['required', 'in:wajib,peminatan,muatan_lokal,ekstrakurikuler'],
                    'beban_jam' => ['nullable', 'integer', 'between:1,10'],
                ], [
                    'kelompok.in' => 'Kelompok harus wajib, peminatan, muatan_lokal, atau ekstrakurikuler',
                    'beban_jam.between' => 'Beban jam harus antara 1 hingga 10 jam',
                ]);

                $this->collectValidatorViolations($validator, $violations, [
                    'beban_jam.Between' => 'accuracy',
                ]);

                if ($this->hasViolations($violations)) {
                    return $this->failRow($identifier, $violations);
                }

                if (! $isDryRun) {
                    $mapel = MataPelajaran::create([
                        'kode_mapel' => $kodeMapel,
                        'nama_mapel' => $data['nama_mapel'],
                        'unit_id' => $unitId,
                        'kelompok' => $kelompok,
                        'beban_jam' => (int) $data['beban_jam'],
                        'keterangan' => ($data['keterangan'] ?? '') !== '' ? $data['keterangan'] : null,
                    ]);

                    if (! empty($kurikulumIds)) {
                        $mapel->kurikulum()->syncWithoutDetaching($kurikulumIds);
                    }
                }

                return ['valid' => true];
            }
        );
    }

    // ================= BANGUNAN =================
    public function importBangunan(UploadedFile $file, bool $dryRun = false): array
    {
        $unitsCache = Unit::pluck('id', 'kode_unit')->all();
        $existingCodes = array_flip(Bangunan::withTrashed()->pluck('kode_bangunan')->map(fn ($v) => strtoupper($v))->all());
        $seen = ['kode_bangunan' => []];

        return $this->runCsvImport(
            $file,
            ['kode_bangunan', 'nama_bangunan', 'kode_unit', 'jumlah_lantai'],
            'bangunan',
            $dryRun,
            function (array $data, int $rowNum, bool $isDryRun) use ($unitsCache, $existingCodes, &$seen): array {
                $violations = $this->emptyViolations();
                $kodeBangunan = strtoupper($data['kode_bangunan'] ?? '');
                $kodeUnit = strtoupper($data['kode_unit'] ?? '');
                $kondisi = strtolower(($data['kondisi'] ?? '') !== '' ? $data['kondisi'] : 'baik');
                $lokasi = $this->lokasiBangunan($data);
                $identifier = $kodeBangunan !== '' ? $kodeBangunan : ($data['nama_bangunan'] ?: "Baris {$rowNum}");

                $this->checkRequiredCells($data, [
                    'kode_bangunan' => 'Kode bangunan',
                    'nama_bangunan' => 'Nama bangunan',
                    'kode_unit' => 'Kode unit',
                    'jumlah_lantai' => 'Jumlah lantai',
                ], $violations);

                $unitId = null;
                if ($kodeUnit !== '' && $kodeUnit !== 'YAYASAN') {
                    $unitId = $unitsCache[$kodeUnit] ?? null;
                    if (! $unitId) {
                        $violations['consistency'][] = "Kode unit '{$kodeUnit}' tidak ditemukan";
                    }
                }

                if (($lokasi['latitude'] === null) !== ($lokasi['longitude'] === null)) {
                    $violations['consistency'][] = 'Latitude dan longitude harus diisi berpasangan';
                }

                $this->checkUniqueValue($kodeBangunan, $existingCodes, $seen['kode_bangunan'], $rowNum, 'Kode bangunan', $violations);

                $validator = Validator::make([
                    'kode_bangunan' => $kodeBangunan !== '' ? $kodeBangunan : null,
                    'nama_bangunan' => $data['nama_bangunan'] !== '' ? $data['nama_bangunan'] : null,
                    'jumlah_lantai' => ($data['jumlah_lantai'] ?? '') !== '' ? $data['jumlah_lantai'] : null,
                    'luas' => ($data['luas'] ?? '') !== '' ? $data['luas'] : null,
                    'kondisi' => $kondisi,
                ] + $lokasi, [
                    'kode_bangunan' => ['nullable', 'string', 'max:30'],
                    'nama_bangunan' => ['nullable', 'string', 'max:100'],
                    'jumlah_lantai' => ['nullable', 'integer', 'between:1,10'],
                    'luas' => ['nullable', 'numeric', 'gt:0'],
                    'latitude' => ['nullable', 'numeric', 'between:-90,90'],
                    'longitude' => ['nullable', 'numeric', 'between:-180,180'],
                    'area' => ['nullable', 'array', new PoligonGeoJson],
                    'kondisi' => ['required', 'in:baik,rusak_ringan,rusak_berat'],
                ], [
                    'area.array' => 'Kolom area harus berisi GeoJSON Polygon yang valid.',
                    'jumlah_lantai.between' => 'Jumlah lantai harus antara 1 hingga 10',
                    'luas.gt' => 'Luas bangunan harus lebih besar dari 0 m2',
                ]);

                $this->collectValidatorViolations($validator, $violations, [
                    'jumlah_lantai.Between' => 'accuracy',
                    'luas.Gt' => 'accuracy',
                ]);

                if ($this->hasViolations($violations)) {
                    return $this->failRow($identifier, $violations);
                }

                if (! $isDryRun) {
                    Bangunan::create([
                        'kode_bangunan' => $kodeBangunan,
                        'nama_bangunan' => $data['nama_bangunan'],
                        'unit_id' => $unitId,
                        'jumlah_lantai' => (int) $data['jumlah_lantai'],
                        'luas' => ! empty($data['luas']) ? (float) $data['luas'] : null,
                        'latitude' => $lokasi['latitude'],
                        'longitude' => $lokasi['longitude'],
                        'area' => is_array($lokasi['area']) ? PoligonGeoJson::normalisasi($lokasi['area']) : null,
                        'kondisi' => $kondisi,
                        'keterangan' => ($data['keterangan'] ?? '') !== '' ? $data['keterangan'] : null,
                    ]);
                }

                return ['valid' => true];
            }
        );
    }

    /**
     * Lokasi bangunan dari baris CSV: kolom latitude & longitude, atau kolom lama `koordinat`
     * ("lat, lng") dari template sebelumnya. Kolom `area` berisi teks GeoJSON Polygon.
     *
     * @param  array<string, mixed>  $data
     * @return array{latitude: mixed, longitude: mixed, area: mixed}
     */
    private function lokasiBangunan(array $data): array
    {
        $lat = ($data['latitude'] ?? '') !== '' ? $data['latitude'] : null;
        $lng = ($data['longitude'] ?? '') !== '' ? $data['longitude'] : null;

        if ($lat === null && $lng === null && ! empty($data['koordinat'])
            && preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*$/', (string) $data['koordinat'], $m)) {
            [$lat, $lng] = [$m[1], $m[2]];
        }

        $area = null;
        if (! empty($data['area'])) {
            $area = json_decode((string) $data['area'], true) ?? $data['area'];
        }

        return ['latitude' => $lat, 'longitude' => $lng, 'area' => $area];
    }

    // ================= RUANG =================
    public function importRuang(UploadedFile $file, bool $dryRun = false): array
    {
        $bangunanCache = Bangunan::pluck('id', 'kode_bangunan')->all();
        $existingCodes = array_flip(Ruang::withTrashed()->pluck('kode_ruang')->map(fn ($v) => strtoupper($v))->all());
        $seen = ['kode_ruang' => []];

        return $this->runCsvImport(
            $file,
            ['kode_ruang', 'nama_ruang', 'kode_bangunan', 'lantai', 'fungsi'],
            'ruang',
            $dryRun,
            function (array $data, int $rowNum, bool $isDryRun) use ($bangunanCache, $existingCodes, &$seen): array {
                $violations = $this->emptyViolations();
                $kodeRuang = strtoupper($data['kode_ruang'] ?? '');
                $kodeBangunan = strtoupper($data['kode_bangunan'] ?? '');
                $fungsi = strtolower(($data['fungsi'] ?? '') !== '' ? $data['fungsi'] : 'kelas');
                $kondisi = strtolower(($data['kondisi'] ?? '') !== '' ? $data['kondisi'] : 'baik');
                $kapasitas = ($data['kapasitas'] ?? '') !== '' ? $data['kapasitas'] : 30;
                $identifier = $kodeRuang !== '' ? $kodeRuang : ($data['nama_ruang'] ?: "Baris {$rowNum}");

                $this->checkRequiredCells($data, [
                    'kode_ruang' => 'Kode ruang',
                    'nama_ruang' => 'Nama ruang',
                    'kode_bangunan' => 'Kode bangunan',
                    'lantai' => 'Lantai',
                    'fungsi' => 'Fungsi ruangan',
                ], $violations);

                $bangunanId = $kodeBangunan !== '' ? ($bangunanCache[$kodeBangunan] ?? null) : null;
                if ($kodeBangunan !== '' && ! $bangunanId) {
                    $violations['consistency'][] = "Kode bangunan '{$kodeBangunan}' tidak ditemukan";
                }

                $this->checkUniqueValue($kodeRuang, $existingCodes, $seen['kode_ruang'], $rowNum, 'Kode ruang', $violations);

                $validator = Validator::make([
                    'kode_ruang' => $kodeRuang !== '' ? $kodeRuang : null,
                    'nama_ruang' => $data['nama_ruang'] !== '' ? $data['nama_ruang'] : null,
                    'lantai' => ($data['lantai'] ?? '') !== '' ? $data['lantai'] : null,
                    'fungsi' => $fungsi,
                    'kapasitas' => $kapasitas,
                    'kondisi' => $kondisi,
                ], [
                    'kode_ruang' => ['nullable', 'string', 'max:30'],
                    'nama_ruang' => ['nullable', 'string', 'max:100'],
                    'lantai' => ['nullable', 'integer', 'between:1,10'],
                    'fungsi' => ['required', 'in:kelas,laboratorium,perpustakaan,kantor,aula,ibadah,lainnya'],
                    'kapasitas' => ['required', 'integer', 'between:1,500'],
                    'kondisi' => ['required', 'in:baik,rusak_ringan,rusak_berat'],
                ], [
                    'lantai.between' => 'Lantai harus antara 1 hingga 10',
                    'kapasitas.between' => 'Kapasitas ruang harus antara 1 hingga 500',
                ]);

                $this->collectValidatorViolations($validator, $violations, [
                    'lantai.Between' => 'accuracy',
                    'kapasitas.Between' => 'accuracy',
                ]);

                if ($this->hasViolations($violations)) {
                    return $this->failRow($identifier, $violations);
                }

                if (! $isDryRun) {
                    Ruang::create([
                        'kode_ruang' => $kodeRuang,
                        'nama_ruang' => $data['nama_ruang'],
                        'bangunan_id' => $bangunanId,
                        'lantai' => (int) $data['lantai'],
                        'fungsi' => $fungsi,
                        'kapasitas' => (int) $kapasitas,
                        'kondisi' => $kondisi,
                        'keterangan' => ($data['keterangan'] ?? '') !== '' ? $data['keterangan'] : null,
                    ]);
                }

                return ['valid' => true];
            }
        );
    }

    // ================= VENDOR =================
    public function importVendor(UploadedFile $file, bool $dryRun = false): array
    {
        $existingCodes = array_flip(Vendor::withTrashed()->pluck('kode_vendor')->map(fn ($v) => strtoupper($v))->all());
        $seen = ['kode_vendor' => []];

        return $this->runCsvImport(
            $file,
            ['kode_vendor', 'nama_vendor', 'kategori', 'telepon'],
            'vendor',
            $dryRun,
            function (array $data, int $rowNum, bool $isDryRun) use ($existingCodes, &$seen): array {
                $violations = $this->emptyViolations();
                $kodeVendor = strtoupper($data['kode_vendor'] ?? '');
                $kategori = strtolower(($data['kategori'] ?? '') !== '' ? $data['kategori'] : 'lainnya');
                $status = strtolower(($data['status'] ?? '') !== '' ? $data['status'] : 'aktif');
                $identifier = $kodeVendor !== '' ? $kodeVendor : ($data['nama_vendor'] ?: "Baris {$rowNum}");

                $this->checkRequiredCells($data, [
                    'kode_vendor' => 'Kode vendor',
                    'nama_vendor' => 'Nama vendor',
                    'kategori' => 'Kategori',
                    'telepon' => 'Telepon',
                ], $violations);

                $this->checkUniqueValue($kodeVendor, $existingCodes, $seen['kode_vendor'], $rowNum, 'Kode vendor', $violations);

                $validator = Validator::make([
                    'kode_vendor' => $kodeVendor !== '' ? $kodeVendor : null,
                    'nama_vendor' => $data['nama_vendor'] !== '' ? $data['nama_vendor'] : null,
                    'kategori' => $kategori,
                    'telepon' => ($data['telepon'] ?? '') !== '' ? $data['telepon'] : null,
                    'email' => ($data['email'] ?? '') !== '' ? $data['email'] : null,
                    'status' => $status,
                ], [
                    'kode_vendor' => ['nullable', 'string', 'max:30'],
                    'nama_vendor' => ['nullable', 'string', 'max:100'],
                    'kategori' => ['required', 'in:sarana_prasarana,buku_pelajaran,katering,seragam,teknologi,kebersihan,lainnya'],
                    'telepon' => ['nullable', 'string', 'regex:/^(\+62|62|0)[0-9\s-]{8,16}$/'],
                    'email' => ['nullable', 'email', 'max:100'],
                    'status' => ['required', 'in:aktif,non_aktif'],
                ], [
                    'telepon.regex' => 'Format nomor telepon vendor tidak valid',
                    'email.email' => 'Format email vendor tidak valid',
                ]);

                $this->collectValidatorViolations($validator, $violations);

                if ($this->hasViolations($violations)) {
                    return $this->failRow($identifier, $violations);
                }

                if (! $isDryRun) {
                    Vendor::create([
                        'kode_vendor' => $kodeVendor,
                        'nama_vendor' => $data['nama_vendor'],
                        'kategori' => $kategori,
                        'nama_kontak' => ($data['nama_kontak'] ?? '') !== '' ? $data['nama_kontak'] : null,
                        'telepon' => $data['telepon'],
                        'email' => ($data['email'] ?? '') !== '' ? $data['email'] : null,
                        'alamat' => ($data['alamat'] ?? '') !== '' ? $data['alamat'] : null,
                        'status' => $status,
                    ]);
                }

                return ['valid' => true];
            }
        );
    }

    // ================= EKSTRAKURIKULER =================
    public function importEkstrakurikuler(UploadedFile $file, bool $dryRun = false): array
    {
        $unitsCache = Unit::pluck('id', 'kode_unit')->all();
        $kurikulumCache = \App\Models\Kurikulum::all(['id', 'kode_kurikulum', 'unit_id'])
            ->keyBy(fn ($k) => strtoupper(trim((string) $k->kode_kurikulum)));
        $karyawanByNip = Karyawan::whereNotNull('nip')
            ->get()
            ->keyBy(fn ($k) => strtoupper(trim((string) $k->nip)));
        $karyawanByNik = Karyawan::whereNotNull('nik')
            ->get()
            ->keyBy(fn ($k) => trim((string) $k->nik));
        $ruangByCode = Ruang::with('bangunan')
            ->get()
            ->keyBy(fn ($r) => strtoupper(trim((string) $r->kode_ruang)));
        $existingCodes = array_flip(Ekstrakurikuler::withTrashed()->pluck('kode_ekskul')->map(fn ($v) => strtoupper($v))->all());
        $conflictService = app(\App\Services\ScheduleConflictService::class);
        $seen = ['kode_ekskul' => [], 'schedules' => []];

        return $this->runCsvImport(
            $file,
            ['kode_ekskul', 'nama_ekskul', 'kode_unit', 'kategori'],
            'ekstrakurikuler',
            $dryRun,
            function (array $data, int $rowNum, bool $isDryRun) use (
                $unitsCache,
                $kurikulumCache,
                $karyawanByNip,
                $karyawanByNik,
                $ruangByCode,
                $existingCodes,
                $conflictService,
                &$seen
            ): array {
                $violations = $this->emptyViolations();
                $kodeEkskul = strtoupper($data['kode_ekskul'] ?? '');
                $kodeUnit = strtoupper($data['kode_unit'] ?? '');
                $kategori = strtolower(($data['kategori'] ?? '') !== '' ? $data['kategori'] : 'pilihan');
                $kuota = isset($data['kuota_default']) && $data['kuota_default'] !== '' ? $data['kuota_default'] : null;
                $rawAktif = strtolower((string) (($data['is_aktif'] ?? '') !== '' ? $data['is_aktif'] : '1'));
                $isAktif = ! in_array($rawAktif, ['0', 'false', 'non_aktif', 'nonaktif', 'tidak'], true);
                $rawKurikulum = trim((string) ($data['kode_kurikulum'] ?? ''));
                $rawPembina = trim((string) ($data['nip_pembina'] ?? ''));
                $rawRuang = strtoupper(trim((string) ($data['kode_ruang'] ?? '')));
                $hari = ($data['hari'] ?? '') !== '' ? strtolower(trim((string) $data['hari'])) : null;
                $jamMulai = ($data['jam_mulai'] ?? '') !== '' ? trim((string) $data['jam_mulai']) : null;
                $jamSelesai = ($data['jam_selesai'] ?? '') !== '' ? trim((string) $data['jam_selesai']) : null;
                $lokasi = ($data['lokasi'] ?? '') !== '' ? trim((string) $data['lokasi']) : null;
                $identifier = $kodeEkskul !== '' ? $kodeEkskul : ($data['nama_ekskul'] ?: "Baris {$rowNum}");

                $this->checkRequiredCells($data, [
                    'kode_ekskul' => 'Kode ekskul',
                    'nama_ekskul' => 'Nama ekskul',
                    'kode_unit' => 'Kode unit',
                    'kategori' => 'Kategori',
                ], $violations);

                $unitId = $kodeUnit !== '' ? ($unitsCache[$kodeUnit] ?? null) : null;
                if ($kodeUnit !== '' && ! $unitId) {
                    $violations['consistency'][] = "Kode unit '{$kodeUnit}' tidak ditemukan";
                }

                $syncKurMap = [];
                if ($rawKurikulum !== '') {
                    $tokens = array_filter(array_map('trim', preg_split('/[;|,]+/', $rawKurikulum) ?: []));
                    foreach ($tokens as $token) {
                        $parts = array_map('trim', explode(':', $token, 2));
                        $kurCode = strtoupper($parts[0]);
                        if ($kurCode === '') {
                            continue;
                        }
                        $kurModel = $kurikulumCache->get($kurCode);
                        if (! $kurModel) {
                            $violations['consistency'][] = "Kode kurikulum '{$kurCode}' tidak ditemukan";
                            continue;
                        }
                        if ($kurModel->unit_id !== null && $unitId && (int) $kurModel->unit_id !== (int) $unitId) {
                            $violations['consistency'][] = "Kurikulum '{$kurCode}' tidak berada pada unit '{$kodeUnit}'";
                            continue;
                        }
                        $isWajibFlag = $kategori === 'wajib';
                        if (isset($parts[1]) && $parts[1] !== '') {
                            $flag = strtolower($parts[1]);
                            $isWajibFlag = in_array($flag, ['1', 'true', 'wajib', 'ya'], true);
                        }
                        $syncKurMap[$kurModel->id] = ['is_wajib' => $isWajibFlag];
                    }
                }

                $pembinaId = null;
                if ($rawPembina !== '') {
                    $pembina = $karyawanByNip->get(strtoupper($rawPembina)) ?? $karyawanByNik->get($rawPembina);
                    if (! $pembina) {
                        $violations['consistency'][] = "Pembina dengan NIP/NIK '{$rawPembina}' tidak ditemukan";
                    } elseif (! $pembina->is_aktif) {
                        $violations['consistency'][] = "Pembina '{$pembina->nama}' sedang non-aktif";
                    } elseif ($unitId && (int) $pembina->unit_id !== (int) $unitId) {
                        $violations['consistency'][] = "Pembina '{$pembina->nama}' bukan berasal dari unit yang sama";
                    } else {
                        $pembinaId = $pembina->id;
                    }
                }

                $ruangId = null;
                if ($rawRuang !== '') {
                    $ruang = $ruangByCode->get($rawRuang);
                    if (! $ruang) {
                        $violations['consistency'][] = "Kode ruang '{$rawRuang}' tidak ditemukan";
                    } elseif ($ruang->bangunan && $unitId && (int) $ruang->bangunan->unit_id !== (int) $unitId) {
                        $violations['consistency'][] = "Ruangan '{$rawRuang}' tidak berada pada unit pendidikan yang sama";
                    } else {
                        $ruangId = $ruang->id;
                    }
                }

                $this->checkUniqueValue($kodeEkskul, $existingCodes, $seen['kode_ekskul'], $rowNum, 'Kode ekstrakurikuler', $violations);

                $validator = Validator::make([
                    'kode_ekskul' => $kodeEkskul !== '' ? $kodeEkskul : null,
                    'nama_ekskul' => $data['nama_ekskul'] !== '' ? $data['nama_ekskul'] : null,
                    'kategori' => $kategori,
                    'kuota_default' => $kuota,
                    'hari' => $hari,
                    'jam_mulai' => $jamMulai,
                    'jam_selesai' => $jamSelesai,
                    'lokasi' => $lokasi,
                ], [
                    'kode_ekskul' => ['nullable', 'string', 'max:30'],
                    'nama_ekskul' => ['nullable', 'string', 'max:100'],
                    'kategori' => ['required', 'in:wajib,pilihan,olahraga,seni_budaya,akademik_ilmiah,keagamaan,lainnya'],
                    'kuota_default' => ['nullable', 'integer', 'between:1,500'],
                    'hari' => ['nullable', Rule::in(JadwalPelajaran::HARI_OPTIONS)],
                    'jam_mulai' => ['nullable', 'string', 'regex:/^([01]?\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
                    'jam_selesai' => ['nullable', 'string', 'regex:/^([01]?\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
                    'lokasi' => ['nullable', 'string', 'max:120'],
                ], [
                    'kuota_default.between' => 'Kuota default harus antara 1 hingga 500 siswa',
                    'hari.in' => 'Hari kegiatan ekstrakurikuler tidak valid',
                    'jam_mulai.regex' => 'Format jam mulai tidak valid (gunakan HH:MM)',
                    'jam_selesai.regex' => 'Format jam selesai tidak valid (gunakan HH:MM)',
                ]);

                $this->collectValidatorViolations($validator, $violations, [
                    'kuota_default.Between' => 'accuracy',
                ]);

                $normMulai = null;
                $normSelesai = null;
                if (($jamMulai && ! $jamSelesai) || (! $jamMulai && $jamSelesai)) {
                    $violations['consistency'][] = 'Jam mulai dan jam selesai ekstrakurikuler harus diisi berpasangan';
                } elseif ($jamMulai && $jamSelesai && ! $validator->errors()->has('jam_mulai') && ! $validator->errors()->has('jam_selesai')) {
                    $normMulai = JadwalPelajaran::normalizeTime($jamMulai);
                    $normSelesai = JadwalPelajaran::normalizeTime($jamSelesai);
                    if ($normSelesai <= $normMulai) {
                        $violations['accuracy'][] = 'Jam selesai ekstrakurikuler harus lebih besar dari jam mulai';
                    }
                    if (! $hari) {
                        $violations['consistency'][] = 'Hari kegiatan wajib diisi jika jam pelaksanaan ditentukan';
                    }
                }

                if ($isAktif && $hari && $normMulai && $normSelesai && $normSelesai > $normMulai && ! $validator->errors()->has('hari')) {
                    $scheduleConflicts = $conflictService->validateEkstrakurikulerConflicts([
                        'is_aktif' => true,
                        'hari' => $hari,
                        'jam_mulai' => $normMulai,
                        'jam_selesai' => $normSelesai,
                        'pembina_id' => $pembinaId,
                        'ruang_id' => $ruangId,
                    ]);
                    foreach ($scheduleConflicts as $conflictMessage) {
                        $violations['consistency'][] = $conflictMessage;
                    }

                    foreach ($seen['schedules'] as $prev) {
                        if ($prev['hari'] !== $hari || $normMulai >= $prev['jam_selesai'] || $normSelesai <= $prev['jam_mulai']) {
                            continue;
                        }
                        if ($pembinaId && $prev['pembina_id'] === $pembinaId) {
                            $violations['consistency'][] = "Bentrok pembina di berkas CSV dengan baris {$prev['row']} ({$prev['kode']}) pada hari {$hari}";
                        }
                        if ($ruangId && $prev['ruang_id'] === $ruangId) {
                            $violations['consistency'][] = "Bentrok ruangan di berkas CSV dengan baris {$prev['row']} ({$prev['kode']}) pada hari {$hari}";
                        }
                    }
                }

                if ($this->hasViolations($violations)) {
                    return $this->failRow($identifier, $violations);
                }

                if ($isAktif && $hari && $normMulai && $normSelesai) {
                    $seen['schedules'][] = [
                        'row' => $rowNum,
                        'kode' => $kodeEkskul,
                        'hari' => $hari,
                        'jam_mulai' => $normMulai,
                        'jam_selesai' => $normSelesai,
                        'pembina_id' => $pembinaId,
                        'ruang_id' => $ruangId,
                    ];
                }

                if (! $isDryRun) {
                    $ekskul = Ekstrakurikuler::create([
                        'kode_ekskul' => $kodeEkskul,
                        'nama_ekskul' => $data['nama_ekskul'],
                        'unit_id' => $unitId,
                        'pembina_id' => $pembinaId,
                        'ruang_id' => $ruangId,
                        'hari' => $hari,
                        'jam_mulai' => $normMulai,
                        'jam_selesai' => $normSelesai,
                        'lokasi' => $lokasi,
                        'kategori' => $kategori,
                        'kuota_default' => $kuota !== null ? (int) $kuota : null,
                        'is_aktif' => $isAktif,
                        'deskripsi' => ($data['deskripsi'] ?? '') !== '' ? $data['deskripsi'] : null,
                    ]);

                    if (! empty($syncKurMap)) {
                        $ekskul->kurikulum()->sync($syncKurMap);
                    }
                }

                return ['valid' => true];
            }
        );
    }

    // ================= GURU MAPEL =================
    public function importGuruMapel(UploadedFile $file, ?int $restrictedUnitId = null, bool $dryRun = false): array
    {
        $kelasCache = Kelas::all()->keyBy(fn ($k) => strtoupper($k->kode_kelas));
        $mapelCache = MataPelajaran::all()->keyBy(fn ($m) => strtoupper($m->kode_mapel));
        $guruByNip = Karyawan::withRole('guru')->whereNotNull('nip')->get()->keyBy('nip');
        $guruByNik = Karyawan::withRole('guru')->whereNotNull('nik')->get()->keyBy('nik');
        $service = app(GuruMapelService::class);
        $seen = ['pair' => []];

        return $this->runCsvImport(
            $file,
            ['kode_kelas', 'kode_mapel', 'nip_guru'],
            'guru_mapel',
            $dryRun,
            function (array $data, int $rowNum, bool $isDryRun) use (
                $kelasCache,
                $mapelCache,
                $guruByNip,
                $guruByNik,
                $service,
                $restrictedUnitId,
                &$seen
            ): array {
                $violations = $this->emptyViolations();
                $kodeKelas = strtoupper($data['kode_kelas'] ?? '');
                $kodeMapel = strtoupper($data['kode_mapel'] ?? '');
                $guruIdent = (string) ($data['nip_guru'] ?? '');
                $identifier = "{$kodeKelas} / {$kodeMapel} / {$guruIdent}";

                $this->checkRequiredCells($data, [
                    'kode_kelas' => 'Kode kelas',
                    'kode_mapel' => 'Kode mata pelajaran',
                    'nip_guru' => 'NIP/NIK guru',
                ], $violations);

                $kelas = $kodeKelas !== '' ? $kelasCache->get($kodeKelas) : null;
                $mapel = $kodeMapel !== '' ? $mapelCache->get($kodeMapel) : null;
                $guru = $guruIdent !== '' ? ($guruByNip->get($guruIdent) ?? $guruByNik->get($guruIdent)) : null;

                if ($kodeKelas !== '' && ! $kelas) {
                    $violations['consistency'][] = "Kelas '{$kodeKelas}' tidak ditemukan.";
                } elseif ($kelas && $restrictedUnitId && (int) $kelas->unit_id !== $restrictedUnitId) {
                    $violations['consistency'][] = "Kelas '{$kodeKelas}' berada di luar unit tugas Anda.";
                }

                if ($kodeMapel !== '' && ! $mapel) {
                    $violations['consistency'][] = "Mata pelajaran '{$kodeMapel}' tidak ditemukan.";
                }
                if ($guruIdent !== '' && ! $guru) {
                    $violations['consistency'][] = "Guru dengan NIP/NIK '{$guruIdent}' tidak ditemukan.";
                }

                if ($kelas && $mapel && $guru) {
                    $pairKey = "{$kelas->id}:{$mapel->id}:{$guru->id}:{$kelas->tahun_ajaran_id}";
                    if (isset($seen['pair'][$pairKey])) {
                        $violations['uniqueness'][] = "Duplikat plotting guru mapel di dalam CSV (baris {$seen['pair'][$pairKey]}).";
                    } else {
                        $seen['pair'][$pairKey] = $rowNum;
                    }

                    $validationErrors = $service->validateAssignment([
                        'kelas_id' => $kelas->id,
                        'mata_pelajaran_id' => $mapel->id,
                        'guru_id' => $guru->id,
                    ]);

                    foreach ($validationErrors as $field => $message) {
                        if (str_contains($message, 'sudah di-plot')) {
                            $violations['uniqueness'][] = $message;
                        } elseif (str_contains($message, 'non-aktif')) {
                            $violations['accuracy'][] = $message;
                        } elseif (str_contains($message, 'peran sebagai guru')) {
                            $violations['validity'][] = $message;
                        } else {
                            $violations['consistency'][] = $message;
                        }
                    }
                }

                if ($this->hasViolations($violations)) {
                    return $this->failRow($identifier, $violations);
                }

                if (! $isDryRun) {
                    $service->create([
                        'kelas_id' => $kelas->id,
                        'mata_pelajaran_id' => $mapel->id,
                        'guru_id' => $guru->id,
                        'keterangan' => ($data['keterangan'] ?? '') !== '' ? $data['keterangan'] : null,
                        'is_aktif' => true,
                    ]);
                }

                return ['valid' => true];
            }
        );
    }

    // ================= ALUMNI =================
    public function importAlumni(UploadedFile $file, ?int $restrictedUnitId = null, bool $dryRun = false): array
    {
        $unitsByCode = Unit::all()->keyBy(fn (Unit $u) => strtoupper($u->kode_unit));
        $seen = ['pair' => []];

        return $this->runCsvImport(
            $file,
            ['nisn', 'kode_unit', 'tahun_lulus'],
            'alumni',
            $dryRun,
            function (array $data, int $rowNum, bool $isDryRun) use ($unitsByCode, $restrictedUnitId, &$seen): array {
                $violations = $this->emptyViolations();
                $nisn = $data['nisn'] ?? '';
                $kodeUnit = strtoupper($data['kode_unit'] ?? '');
                $tahunLulus = $data['tahun_lulus'] ?? '';
                $identifier = $nisn !== '' ? "NISN {$nisn}" : (($data['nama_lengkap'] ?? '') !== '' ? $data['nama_lengkap'] : "Baris {$rowNum}");

                $this->checkRequiredCells($data, [
                    'nisn' => 'NISN',
                    'kode_unit' => 'Kode unit',
                    'tahun_lulus' => 'Tahun lulus',
                ], $violations);

                /** @var Unit|null $unit */
                $unit = $kodeUnit !== '' ? $unitsByCode->get($kodeUnit) : null;
                if ($kodeUnit !== '' && ! $unit) {
                    $violations['consistency'][] = "Unit '{$kodeUnit}' tidak ditemukan.";
                } elseif ($unit && $restrictedUnitId && (int) $unit->id !== $restrictedUnitId) {
                    $violations['consistency'][] = "Unit '{$kodeUnit}' berada di luar unit tugas Anda.";
                }

                $pairKey = "{$nisn}:{$kodeUnit}";
                if ($nisn !== '' && $kodeUnit !== '') {
                    if (isset($seen['pair'][$pairKey])) {
                        $violations['uniqueness'][] = "Duplikat alumni NISN '{$nisn}' pada unit '{$kodeUnit}' di CSV (baris {$seen['pair'][$pairKey]}).";
                    } else {
                        $seen['pair'][$pairKey] = $rowNum;
                    }
                }

                $existingSiswa = $nisn !== '' ? Siswa::where('nisn', $nisn)->first() : null;

                if ($existingSiswa) {
                    $validator = Validator::make([
                        'tahun_lulus' => $tahunLulus !== '' ? $tahunLulus : null,
                    ], [
                        'tahun_lulus' => ['nullable', 'integer', 'between:1950,2035'],
                    ], [
                        'tahun_lulus.between' => 'Tahun lulus harus antara 1950 hingga 2035',
                    ]);

                    $this->collectValidatorViolations($validator, $violations, [
                        'tahun_lulus.Between' => 'accuracy',
                    ]);

                    if ($unit) {
                        $eligibilityError = Alumni::validateEligibilityForSiswa($existingSiswa, $unit, false);
                        if ($eligibilityError !== null) {
                            $violations['accuracy'][] = $eligibilityError;
                        }
                    }

                    if ($this->hasViolations($violations)) {
                        return $this->failRow($identifier, $violations);
                    }

                    if (! $isDryRun) {
                        Alumni::syncForGraduation(
                            siswa: $existingSiswa,
                            unit: $unit,
                            tahunLulus: (int) $tahunLulus,
                            overwriteYear: true,
                            catatan: ! empty($data['catatan']) ? $data['catatan'] : null,
                            overwriteCatatan: ! empty($data['catatan']),
                        );
                    }

                    return ['valid' => true];
                }

                $this->checkRequiredCells($data, [
                    'nama_lengkap' => 'Nama lengkap',
                    'jenis_kelamin' => 'Jenis kelamin',
                    'tempat_lahir' => 'Tempat lahir',
                    'tanggal_lahir' => 'Tanggal lahir',
                    'alamat' => 'Alamat',
                ], $violations);

                $gender = strtoupper($data['jenis_kelamin'] ?? '');
                $rawBoarding = strtolower(trim((string) ($data['is_boarding'] ?? '')));
                $isBoarding = false;
                if ($rawBoarding !== '') {
                    if (in_array($rawBoarding, ['1', 'true', 'ya', 'yes', 'boarding'], true)) {
                        $isBoarding = true;
                    } elseif (in_array($rawBoarding, ['0', 'false', 'tidak', 'no', 'reguler'], true)) {
                        $isBoarding = false;
                    } else {
                        $violations['validity'][] = "Nilai kolom is_boarding '{$data['is_boarding']}' tidak valid (gunakan 1/0 atau Ya/Tidak)";
                    }
                }

                $validator = Validator::make([
                    'nisn' => $nisn !== '' ? $nisn : null,
                    'nis' => ! empty($data['nis']) ? $data['nis'] : null,
                    'nik' => ! empty($data['nik']) ? $data['nik'] : null,
                    'nama_lengkap' => ($data['nama_lengkap'] ?? '') !== '' ? $data['nama_lengkap'] : null,
                    'nama_panggilan' => ! empty($data['nama_panggilan']) ? $data['nama_panggilan'] : null,
                    'jenis_kelamin' => $gender !== '' ? $gender : null,
                    'tempat_lahir' => ($data['tempat_lahir'] ?? '') !== '' ? $data['tempat_lahir'] : null,
                    'tanggal_lahir' => ($data['tanggal_lahir'] ?? '') !== '' ? $data['tanggal_lahir'] : null,
                    'agama' => ! empty($data['agama']) ? $data['agama'] : null,
                    'no_hp' => ! empty($data['no_hp']) ? $data['no_hp'] : null,
                    'alamat' => ($data['alamat'] ?? '') !== '' ? $data['alamat'] : null,
                    'tahun_lulus' => $tahunLulus !== '' ? $tahunLulus : null,
                    'angkatan' => ! empty($data['angkatan']) ? $data['angkatan'] : ($tahunLulus !== '' ? $tahunLulus : null),
                ], [
                    'nisn' => ['nullable', 'digits:10', 'unique:siswa,nisn'],
                    'nis' => ['nullable', 'string', 'max:20', 'unique:siswa,nis'],
                    'nik' => ['nullable', 'digits:16', 'unique:siswa,nik'],
                    'nama_lengkap' => ['nullable', 'string', 'max:150'],
                    'nama_panggilan' => ['nullable', 'string', 'max:50'],
                    'jenis_kelamin' => ['nullable', 'in:L,P'],
                    'tempat_lahir' => ['nullable', 'string', 'max:100'],
                    'tanggal_lahir' => ['nullable', 'date', 'before:today'],
                    'agama' => ['nullable', 'string', 'max:30'],
                    'no_hp' => ['nullable', 'string', 'max:25', 'regex:/^(\+62|62|0)[0-9]{8,15}$/'],
                    'alamat' => ['nullable', 'string', 'max:500'],
                    'tahun_lulus' => ['nullable', 'integer', 'between:1950,2035'],
                    'angkatan' => ['nullable', 'integer', 'between:1945,2035'],
                ], [
                    'nisn.digits' => 'NISN harus 10 digit',
                    'nisn.unique' => 'NISN sudah terdaftar',
                    'nis.max' => 'NIS maksimal 20 karakter',
                    'nis.unique' => 'NIS sudah terdaftar',
                    'nik.digits' => 'NIK harus 16 digit',
                    'nik.unique' => 'NIK sudah terdaftar',
                    'no_hp.regex' => 'Format nomor HP tidak valid',
                ]);

                $this->collectValidatorViolations($validator, $violations, [
                    'tahun_lulus.Between' => 'accuracy',
                    'angkatan.Between' => 'accuracy',
                ]);

                if ($this->hasViolations($violations)) {
                    return $this->failRow($identifier, $violations);
                }

                if (! $isDryRun) {
                    $siswa = new Siswa([
                        'nisn' => $nisn,
                        'nis' => ! empty($data['nis']) ? $data['nis'] : null,
                        'nik' => ! empty($data['nik']) ? $data['nik'] : null,
                        'nama_lengkap' => $data['nama_lengkap'],
                        'nama_panggilan' => ! empty($data['nama_panggilan']) ? $data['nama_panggilan'] : null,
                        'jenis_kelamin' => $gender,
                        'tempat_lahir' => $data['tempat_lahir'],
                        'tanggal_lahir' => $data['tanggal_lahir'],
                        'agama' => ! empty($data['agama']) ? $data['agama'] : 'Islam',
                        'unit_id' => $unit->id,
                        'no_hp' => ! empty($data['no_hp']) ? $data['no_hp'] : null,
                        'alamat' => $data['alamat'],
                        'angkatan' => ! empty($data['angkatan']) ? (int) $data['angkatan'] : (int) $tahunLulus,
                        'status' => 'lulus',
                    ]);
                    $siswa->pendingTahunLulus = (int) $tahunLulus;
                    $siswa->save();

                    if (! empty($data['catatan'])) {
                        Alumni::syncForGraduation(
                            siswa: $siswa,
                            unit: $unit,
                            tahunLulus: (int) $tahunLulus,
                            overwriteYear: true,
                            catatan: $data['catatan'],
                            overwriteCatatan: true,
                        );
                    }
                }

                return ['valid' => true];
            }
        );
    }

    // ================= ENGINE CSV TERPADU (DRY-RUN & COMMIT) =================
    /**
     * @param  list<string>  $expectedHeaders
     * @param  callable(array<string, mixed>, int, bool): array<string, mixed>  $rowProcessor
     * @return array<string, mixed>
     */
    private function runCsvImport(
        UploadedFile $file,
        array $expectedHeaders,
        string $entityKey,
        bool $dryRun,
        callable $rowProcessor
    ): array {
        $handle = fopen($file->getRealPath(), 'r');
        if (! $handle) {
            return ['success' => false, 'message' => 'Gagal membaca berkas CSV.'];
        }

        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);

            return ['success' => false, 'message' => 'Berkas CSV kosong.'];
        }

        $header[0] = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', (string) $header[0]);
        $header = array_map('trim', array_map('strtolower', $header));

        foreach ($expectedHeaders as $exp) {
            if (! in_array($exp, $header, true)) {
                fclose($handle);

                return [
                    'success' => false,
                    'message' => "Kolom wajib '{$exp}' tidak ditemukan pada header berkas CSV.",
                ];
            }
        }

        $rowNum = 1;
        $totalRows = 0;
        $validRows = 0;
        $imported = 0;
        $errors = [];
        $rowIssues = [];
        $dimensionFails = array_fill_keys(self::DIMENSIONS, 0);

        if (! $dryRun) {
            DB::beginTransaction();
        }

        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                if (empty(array_filter($row, fn ($v) => $v !== null && trim((string) $v) !== ''))) {
                    continue;
                }

                $totalRows++;
                $data = array_combine($header, array_slice(array_pad($row, count($header), null), 0, count($header)));
                $data = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $data);

                $res = $rowProcessor($data, $rowNum, $dryRun);

                if ($res['valid'] ?? false) {
                    $validRows++;
                    if (! $dryRun) {
                        $imported++;
                    }
                    continue;
                }

                $violations = $res['violations'] ?? [];
                $flatMessages = [];
                $violatedDimensions = [];

                foreach (self::DIMENSIONS as $dim) {
                    if (! empty($violations[$dim])) {
                        $dimensionFails[$dim]++;
                        $violatedDimensions[] = $dim;
                        foreach ($violations[$dim] as $msg) {
                            $flatMessages[] = $msg;
                        }
                    }
                }

                $flatMessages = array_values(array_unique($flatMessages));
                $errors[] = "Baris {$rowNum}: ".implode(', ', $flatMessages);
                $rowIssues[] = [
                    'row' => $rowNum,
                    'identifier' => (string) ($res['identifier'] ?? "Baris {$rowNum}"),
                    'dimensions' => $violatedDimensions,
                    'messages' => $flatMessages,
                ];
            }

            if (! $dryRun) {
                DB::commit();
            }
            fclose($handle);

            $invalidRows = max(0, $totalRows - $validRows);
            $cleanPercentage = $totalRows > 0 ? round(($validRows / $totalRows) * 100, 2) : 100.0;
            $dirtyPercentage = $totalRows > 0 ? round(($invalidRows / $totalRows) * 100, 2) : 0.0;

            $dimensionsPayload = [];
            $scoreSum = 0.0;
            foreach (self::DIMENSIONS as $dim) {
                $failed = $dimensionFails[$dim];
                $passed = max(0, $totalRows - $failed);
                $score = $totalRows > 0 ? round(($passed / $totalRows) * 100, 2) : 100.0;
                $scoreSum += $score;
                $dimensionsPayload[$dim] = [
                    'key' => $dim,
                    'label' => self::DIMENSION_LABELS[$dim],
                    'passed' => $passed,
                    'failed' => $failed,
                    'score' => $score,
                ];
            }

            return [
                'success' => true,
                'imported' => $imported,
                'errors' => $errors,
                'total_rows' => $totalRows,
                'audit' => [
                    'dry_run' => $dryRun,
                    'entity' => $entityKey,
                    'total_rows' => $totalRows,
                    'valid_rows' => $validRows,
                    'invalid_rows' => $invalidRows,
                    'clean_percentage' => $cleanPercentage,
                    'dirty_percentage' => $dirtyPercentage,
                    'overall_score' => round($scoreSum / 5, 2),
                    'dimensions' => $dimensionsPayload,
                    'row_issues' => $rowIssues,
                ],
            ];
        } catch (\Throwable $e) {
            if (! $dryRun) {
                DB::rollBack();
            }
            if (is_resource($handle)) {
                fclose($handle);
            }

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan sistem: '.$e->getMessage(),
            ];
        }
    }

    /**
     * @return array<string, list<string>>
     */
    private function emptyViolations(): array
    {
        return array_fill_keys(self::DIMENSIONS, []);
    }

    private function hasViolations(array $violations): bool
    {
        foreach ($violations as $items) {
            if (! empty($items)) {
                return true;
            }
        }

        return false;
    }

    private function failRow(string $identifier, array $violations): array
    {
        return [
            'valid' => false,
            'identifier' => $identifier,
            'violations' => $violations,
        ];
    }

    /**
     * @param  array<string, string>  $requiredMap
     */
    private function checkRequiredCells(array $data, array $requiredMap, array &$violations): void
    {
        foreach ($requiredMap as $column => $label) {
            if (trim((string) ($data[$column] ?? '')) === '') {
                $violations['completeness'][] = "{$label} ({$column}) wajib diisi";
            }
        }
    }

    /**
     * @param  array<string, int>  $existingSet
     * @param  array<string, int>  $seenMap
     */
    private function checkUniqueValue(
        string $value,
        array $existingSet,
        array &$seenMap,
        int $rowNum,
        string $label,
        array &$violations
    ): void {
        if ($value === '') {
            return;
        }

        if (isset($existingSet[$value])) {
            $violations['uniqueness'][] = "{$label} '{$value}' sudah terdaftar di database";
        } elseif (isset($seenMap[$value])) {
            $violations['uniqueness'][] = "{$label} '{$value}' duplikat di dalam CSV (baris {$seenMap[$value]})";
        } else {
            $seenMap[$value] = $rowNum;
        }
    }

    /**
     * Memetakan error Validator ke 5 dimensi kualitas data ISO/IEC 25012.
     *
     * @param  array<string, string>  $overrides  Format: 'field.RuleName' => 'dimension'
     */
    private function collectValidatorViolations(
        ValidationValidator $validator,
        array &$violations,
        array $overrides = []
    ): void {
        if (! $validator->fails()) {
            return;
        }

        $failedRules = $validator->failed();
        $messageBag = $validator->errors();

        foreach ($failedRules as $field => $rules) {
            $messages = $messageBag->get($field);
            $idx = 0;

            foreach ($rules as $ruleName => $params) {
                $msg = $messages[$idx] ?? ($messages[0] ?? "Nilai {$field} tidak valid");
                $idx++;

                $overrideKey = "{$field}.{$ruleName}";
                if (isset($overrides[$overrideKey])) {
                    $violations[$overrides[$overrideKey]][] = $msg;
                    continue;
                }

                $dim = match (strtolower((string) $ruleName)) {
                    'required', 'requiredwith', 'requiredwithout', 'present', 'filled' => 'completeness',
                    'unique' => 'uniqueness',
                    'exists' => 'consistency',
                    default => 'validity',
                };

                $violations[$dim][] = $msg;
            }
        }
    }
}
