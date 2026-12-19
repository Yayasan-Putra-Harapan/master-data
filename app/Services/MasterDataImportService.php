<?php

namespace App\Services;

use App\Models\Alumni;
use App\Models\Bangunan;
use App\Models\Ekstrakurikuler;
use App\Models\GuruMapel;
use App\Models\Karyawan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Ruang;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Unit;
use App\Models\Vendor;
use App\Rules\PoligonGeoJson;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class MasterDataImportService
{
    // ================= SISWA =================
    public function importSiswa(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if (!$handle) {
            return ['success' => false, 'message' => 'Gagal membaca berkas CSV.'];
        }

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return ['success' => false, 'message' => 'Berkas CSV kosong.'];
        }

        $header[0] = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $header[0]);
        $header = array_map('trim', array_map('strtolower', $header));

        $expected = ['nisn', 'nama_lengkap', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'kode_unit', 'alamat', 'angkatan'];
        foreach ($expected as $exp) {
            if (!in_array($exp, $header)) {
                fclose($handle);
                return [
                    'success' => false,
                    'message' => "Kolom wajib '{$exp}' tidak ditemukan pada header berkas CSV."
                ];
            }
        }

        $rowNum = 1;
        $imported = 0;
        $errors = [];
        $unitsCache = Unit::pluck('id', 'kode_unit')->toArray();

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                if (empty(array_filter($row))) continue;

                $data = array_combine($header, array_pad($row, count($header), null));
                $data = array_map(fn($v) => is_string($v) ? trim($v) : $v, $data);

                $kodeUnit = strtoupper($data['kode_unit'] ?? '');
                $unitId = $unitsCache[$kodeUnit] ?? null;

                $validator = Validator::make([
                    'nisn' => $data['nisn'] ?? null,
                    'nik' => !empty($data['nik']) ? $data['nik'] : null,
                    'nama_lengkap' => $data['nama_lengkap'] ?? null,
                    'jenis_kelamin' => strtoupper($data['jenis_kelamin'] ?? ''),
                    'tempat_lahir' => $data['tempat_lahir'] ?? null,
                    'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                    'unit_id' => $unitId,
                    'no_hp' => !empty($data['no_hp']) ? $data['no_hp'] : null,
                    'alamat' => $data['alamat'] ?? null,
                    'angkatan' => $data['angkatan'] ?? null,
                    'status' => strtolower($data['status'] ?? 'aktif'),
                ], [
                    'nisn' => ['required', 'digits:10', 'unique:siswa,nisn'],
                    'nik' => ['nullable', 'digits:16', 'unique:siswa,nik'],
                    'nama_lengkap' => ['required', 'string', 'max:150'],
                    'jenis_kelamin' => ['required', 'in:L,P'],
                    'tempat_lahir' => ['required', 'string', 'max:100'],
                    'tanggal_lahir' => ['required', 'date'],
                    'unit_id' => ['required', 'exists:units,id'],
                    'no_hp' => ['nullable', 'string', 'max:25', 'regex:/^(\+62|62|0)[0-9]{8,15}$/'],
                    'alamat' => ['required', 'string', 'max:500'],
                    'angkatan' => ['required', 'integer', 'between:2010,2035'],
                    'status' => ['required', 'in:aktif,lulus,mutasi,keluar'],
                ], [
                    'nisn.digits' => 'NISN harus 10 digit',
                    'nisn.unique' => 'NISN sudah ada',
                    'nik.digits' => 'NIK harus 16 digit',
                    'nik.unique' => 'NIK sudah ada',
                    'no_hp.regex' => 'Format nomor HP tidak valid',
                    'unit_id.required' => "Unit '{$kodeUnit}' tidak ditemukan",
                ]);

                if ($validator->fails()) {
                    $errors[] = "Baris {$rowNum}: " . implode(', ', $validator->errors()->all());
                    continue;
                }

                $siswa = new Siswa([
                    'nisn' => $data['nisn'],
                    'nis' => !empty($data['nis']) ? $data['nis'] : null,
                    'nik' => !empty($data['nik']) ? $data['nik'] : null,
                    'nama_lengkap' => $data['nama_lengkap'],
                    'nama_panggilan' => $data['nama_panggilan'] ?? null,
                    'jenis_kelamin' => strtoupper($data['jenis_kelamin']),
                    'tempat_lahir' => $data['tempat_lahir'],
                    'tanggal_lahir' => $data['tanggal_lahir'],
                    'agama' => $data['agama'] ?? 'Islam',
                    'unit_id' => $unitId,
                    'no_hp' => !empty($data['no_hp']) ? $data['no_hp'] : null,
                    'alamat' => $data['alamat'],
                    'angkatan' => (int)$data['angkatan'],
                    'status' => strtolower($data['status'] ?? 'aktif'),
                ]);
                $siswa->pendingTahunLulus = !empty($data['tahun_lulus']) ? (int) $data['tahun_lulus'] : null;
                $siswa->save();

                $imported++;
            }

            DB::commit();
            fclose($handle);

            return [
                'success' => true,
                'imported' => $imported,
                'errors' => $errors,
                'total_rows' => $rowNum - 1,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            fclose($handle);
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()
            ];
        }
    }

    // ================= KARYAWAN & GURU =================
    public function importKaryawan(UploadedFile $file, bool $forceGuru = false): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if (!$handle) {
            return ['success' => false, 'message' => 'Gagal membaca berkas CSV.'];
        }

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return ['success' => false, 'message' => 'Berkas CSV kosong.'];
        }

        $header[0] = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $header[0]);
        $header = array_map('trim', array_map('strtolower', $header));

        $expected = $forceGuru
            ? ['nik', 'nama', 'jenis_kelamin', 'tanggal_lahir', 'kode_unit', 'telepon', 'email', 'tanggal_masuk']
            : ['nik', 'nama', 'jenis_kelamin', 'tanggal_lahir', 'kode_unit', 'role', 'telepon', 'email', 'tanggal_masuk'];
        foreach ($expected as $exp) {
            if (!in_array($exp, $header)) {
                fclose($handle);
                return [
                    'success' => false,
                    'message' => "Kolom wajib '{$exp}' tidak ditemukan pada header berkas CSV."
                ];
            }
        }

        $rowNum = 1;
        $imported = 0;
        $errors = [];
        $unitsCache = Unit::pluck('id', 'kode_unit')->toArray();

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                if (empty(array_filter($row))) continue;

                $data = array_combine($header, array_pad($row, count($header), null));
                $data = array_map(fn($v) => is_string($v) ? trim($v) : $v, $data);

                $kodeUnit = strtoupper($data['kode_unit'] ?? '');
                $unitId = $unitsCache[$kodeUnit] ?? null;

                $rawRoles = !empty($data['roles'])
                    ? preg_split('/[,;|]+/', (string) $data['roles'])
                    : [];
                $parsedRoles = array_values(array_unique(array_filter(array_map(
                    fn ($r) => strtolower(trim((string) $r)),
                    $rawRoles
                ))));

                $rawRole = strtolower(trim((string) ($data['role'] ?? '')));
                if ($forceGuru) {
                    if (!in_array('guru', $parsedRoles, true)) {
                        array_unshift($parsedRoles, 'guru');
                    }
                } elseif ($rawRole !== '' && !in_array($rawRole, $parsedRoles, true)) {
                    array_unshift($parsedRoles, $rawRole);
                }

                $primaryRole = Karyawan::resolvePrimaryRole($parsedRoles, $forceGuru ? 'guru' : $rawRole)
                    ?? ($forceGuru ? 'guru' : ($rawRole !== '' ? $rawRole : ($parsedRoles[0] ?? '')));

                $validator = Validator::make([
                    'nik' => $data['nik'] ?? null,
                    'nama' => $data['nama'] ?? null,
                    'jenis_kelamin' => strtoupper($data['jenis_kelamin'] ?? ''),
                    'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                    'unit_id' => $unitId,
                    'role' => $primaryRole,
                    'roles' => $parsedRoles,
                    'status_kepegawaian' => strtolower($data['status_kepegawaian'] ?? 'tetap'),
                    'telepon' => $data['telepon'] ?? null,
                    'email' => $data['email'] ?? null,
                    'tanggal_masuk' => $data['tanggal_masuk'] ?? null,
                ], [
                    'nik' => ['required', 'digits:16', 'unique:karyawan,nik'],
                    'nama' => ['required', 'string', 'max:100'],
                    'jenis_kelamin' => ['required', 'in:L,P'],
                    'tanggal_lahir' => ['required', 'date'],
                    'unit_id' => ['required', 'exists:units,id'],
                    'role' => ['required', \Illuminate\Validation\Rule::in(Karyawan::ALL_ROLES)],
                    'roles.*' => [\Illuminate\Validation\Rule::in(Karyawan::ALL_ROLES)],
                    'status_kepegawaian' => ['required', 'in:tetap,kontrak,honorer'],
                    'telepon' => ['required', 'string'],
                    'email' => ['required', 'email', 'unique:karyawan,email'],
                    'tanggal_masuk' => ['required', 'date'],
                ], [
                    'nik.digits' => 'NIK harus 16 digit',
                    'nik.unique' => 'NIK sudah terdaftar',
                    'email.unique' => 'Email sudah terdaftar',
                    'unit_id.required' => "Unit '{$kodeUnit}' tidak ditemukan",
                ]);

                if ($validator->fails()) {
                    $errors[] = "Baris {$rowNum}: " . implode(', ', $validator->errors()->all());
                    continue;
                }

                $karyawan = Karyawan::create([
                    'nik' => $data['nik'],
                    'nip' => !empty($data['nip']) ? $data['nip'] : null,
                    'nuptk' => !empty($data['nuptk']) ? $data['nuptk'] : null,
                    'nama' => $data['nama'],
                    'jenis_kelamin' => strtoupper($data['jenis_kelamin']),
                    'tempat_lahir' => $data['tempat_lahir'] ?? null,
                    'tanggal_lahir' => $data['tanggal_lahir'],
                    'unit_id' => $unitId,
                    'role' => $primaryRole,
                    'status_kepegawaian' => strtolower($data['status_kepegawaian'] ?? 'tetap'),
                    'telepon' => $data['telepon'],
                    'email' => $data['email'],
                    'alamat' => $data['alamat'] ?? null,
                    'pendidikan_terakhir' => $data['pendidikan_terakhir'] ?? null,
                    'tanggal_masuk' => $data['tanggal_masuk'],
                    'is_aktif' => true,
                ]);
                $karyawan->syncRoles($parsedRoles);

                $imported++;
            }

            DB::commit();
            fclose($handle);

            return [
                'success' => true,
                'imported' => $imported,
                'errors' => $errors,
                'total_rows' => $rowNum - 1,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            fclose($handle);
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()
            ];
        }
    }

    public function importGuru(UploadedFile $file): array
    {
        return $this->importKaryawan($file, true);
    }

    // ================= KELAS =================
    public function importKelas(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if (!$handle) return ['success' => false, 'message' => 'Gagal membaca berkas CSV.'];

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return ['success' => false, 'message' => 'Berkas CSV kosong.'];
        }

        $header[0] = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $header[0]);
        $header = array_map('trim', array_map('strtolower', $header));

        $expected = ['kode_kelas', 'nama_kelas', 'tingkat', 'kode_unit', 'kode_tahun_ajaran'];
        foreach ($expected as $exp) {
            if (!in_array($exp, $header)) {
                fclose($handle);
                return ['success' => false, 'message' => "Kolom wajib '{$exp}' tidak ditemukan."];
            }
        }

        $rowNum = 1;
        $imported = 0;
        $errors = [];
        $unitsCache = Unit::pluck('id', 'kode_unit')->toArray();
        $taCache = TahunAjaran::pluck('id', 'kode')->toArray();
        $karyawanCache = Karyawan::withRole('guru')->whereNotNull('nip')->pluck('id', 'nip')->toArray();

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                if (empty(array_filter($row))) continue;

                $data = array_combine($header, array_pad($row, count($header), null));
                $data = array_map(fn($v) => is_string($v) ? trim($v) : $v, $data);

                $unitId = $unitsCache[strtoupper($data['kode_unit'] ?? '')] ?? null;
                $taId = $taCache[strtoupper($data['kode_tahun_ajaran'] ?? '')] ?? null;
                $waliId = !empty($data['nip_wali_kelas']) ? ($karyawanCache[$data['nip_wali_kelas']] ?? null) : null;

                $validator = Validator::make([
                    'kode_kelas' => $data['kode_kelas'] ?? null,
                    'nama_kelas' => $data['nama_kelas'] ?? null,
                    'tingkat' => $data['tingkat'] ?? null,
                    'unit_id' => $unitId,
                    'tahun_ajaran_id' => $taId,
                    'kapasitas' => (int)($data['kapasitas'] ?? 30),
                ], [
                    'kode_kelas' => ['required', 'string', 'max:30', 'unique:kelas,kode_kelas'],
                    'nama_kelas' => ['required', 'string', 'max:100'],
                    'tingkat' => ['required', 'integer', 'between:1,12'],
                    'unit_id' => ['required', 'exists:units,id'],
                    'tahun_ajaran_id' => ['required', 'exists:tahun_ajaran,id'],
                    'kapasitas' => ['required', 'integer', 'between:1,60'],
                ], [
                    'kode_kelas.unique' => 'Kode kelas sudah terdaftar',
                    'unit_id.required' => 'Kode unit tidak valid',
                    'tahun_ajaran_id.required' => 'Kode tahun ajaran tidak valid',
                ]);

                if ($validator->fails()) {
                    $errors[] = "Baris {$rowNum}: " . implode(', ', $validator->errors()->all());
                    continue;
                }

                Kelas::create([
                    'kode_kelas' => strtoupper($data['kode_kelas']),
                    'nama_kelas' => $data['nama_kelas'],
                    'tingkat' => (int)$data['tingkat'],
                    'unit_id' => $unitId,
                    'tahun_ajaran_id' => $taId,
                    'wali_kelas_id' => $waliId,
                    'kapasitas' => (int)($data['kapasitas'] ?? 30),
                ]);

                $imported++;
            }

            DB::commit();
            fclose($handle);
            return ['success' => true, 'imported' => $imported, 'errors' => $errors, 'total_rows' => $rowNum - 1];
        } catch (\Exception $e) {
            DB::rollBack();
            fclose($handle);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    // ================= MATA PELAJARAN =================
    public function importMataPelajaran(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if (!$handle) return ['success' => false, 'message' => 'Gagal membaca berkas CSV.'];

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return ['success' => false, 'message' => 'Berkas CSV kosong.'];
        }

        $header[0] = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $header[0]);
        $header = array_map('trim', array_map('strtolower', $header));

        $expected = ['kode_mapel', 'nama_mapel', 'kode_unit', 'kelompok', 'beban_jam'];
        foreach ($expected as $exp) {
            if (!in_array($exp, $header)) {
                fclose($handle);
                return ['success' => false, 'message' => "Kolom wajib '{$exp}' tidak ditemukan."];
            }
        }

        $rowNum = 1;
        $imported = 0;
        $errors = [];
        $unitsCache = Unit::pluck('id', 'kode_unit')->toArray();

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                if (empty(array_filter($row))) continue;

                $data = array_combine($header, array_pad($row, count($header), null));
                $data = array_map(fn($v) => is_string($v) ? trim($v) : $v, $data);

                $unitId = $unitsCache[strtoupper($data['kode_unit'] ?? '')] ?? null;
                $kelompok = strtolower($data['kelompok'] ?? 'wajib');

                $validator = Validator::make([
                    'kode_mapel' => $data['kode_mapel'] ?? null,
                    'nama_mapel' => $data['nama_mapel'] ?? null,
                    'unit_id' => $unitId,
                    'kelompok' => $kelompok,
                    'beban_jam' => (int)($data['beban_jam'] ?? 2),
                ], [
                    'kode_mapel' => ['required', 'string', 'max:30', 'unique:mata_pelajaran,kode_mapel'],
                    'nama_mapel' => ['required', 'string', 'max:100'],
                    'unit_id' => ['required', 'exists:units,id'],
                    'kelompok' => ['required', 'in:wajib,peminatan,muatan_lokal,ekstrakurikuler'],
                    'beban_jam' => ['required', 'integer', 'between:1,10'],
                ]);

                if ($validator->fails()) {
                    $errors[] = "Baris {$rowNum}: " . implode(', ', $validator->errors()->all());
                    continue;
                }

                MataPelajaran::create([
                    'kode_mapel' => strtoupper($data['kode_mapel']),
                    'nama_mapel' => $data['nama_mapel'],
                    'unit_id' => $unitId,
                    'kelompok' => $kelompok,
                    'beban_jam' => (int)$data['beban_jam'],
                    'keterangan' => $data['keterangan'] ?? null,
                ]);

                $imported++;
            }

            DB::commit();
            fclose($handle);
            return ['success' => true, 'imported' => $imported, 'errors' => $errors, 'total_rows' => $rowNum - 1];
        } catch (\Exception $e) {
            DB::rollBack();
            fclose($handle);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    // ================= BANGUNAN =================
    public function importBangunan(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if (!$handle) return ['success' => false, 'message' => 'Gagal membaca berkas CSV.'];

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return ['success' => false, 'message' => 'Berkas CSV kosong.'];
        }

        $header[0] = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $header[0]);
        $header = array_map('trim', array_map('strtolower', $header));

        $expected = ['kode_bangunan', 'nama_bangunan', 'kode_unit', 'jumlah_lantai'];
        foreach ($expected as $exp) {
            if (!in_array($exp, $header)) {
                fclose($handle);
                return ['success' => false, 'message' => "Kolom wajib '{$exp}' tidak ditemukan."];
            }
        }

        $rowNum = 1;
        $imported = 0;
        $errors = [];
        $unitsCache = Unit::pluck('id', 'kode_unit')->toArray();

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                if (empty(array_filter($row))) continue;

                $data = array_combine($header, array_pad($row, count($header), null));
                $data = array_map(fn($v) => is_string($v) ? trim($v) : $v, $data);

                $unitId = $unitsCache[strtoupper($data['kode_unit'] ?? '')] ?? null;
                $kondisi = strtolower($data['kondisi'] ?? 'baik');
                $lokasi = $this->lokasiBangunan($data);

                $validator = Validator::make([
                    'kode_bangunan' => $data['kode_bangunan'] ?? null,
                    'nama_bangunan' => $data['nama_bangunan'] ?? null,
                    'unit_id' => $unitId,
                    'jumlah_lantai' => (int)($data['jumlah_lantai'] ?? 1),
                    'kondisi' => $kondisi,
                ] + $lokasi, [
                    'kode_bangunan' => ['required', 'string', 'max:30', 'unique:bangunan,kode_bangunan'],
                    'nama_bangunan' => ['required', 'string', 'max:100'],
                    'unit_id' => ['required', 'exists:units,id'],
                    'jumlah_lantai' => ['required', 'integer', 'between:1,10'],
                    'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
                    'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
                    'area' => ['nullable', 'array', new PoligonGeoJson],
                    'kondisi' => ['required', 'in:baik,rusak_ringan,rusak_berat'],
                ], [
                    'area.array' => 'Kolom area harus berisi GeoJSON Polygon yang valid.',
                ]);

                if ($validator->fails()) {
                    $errors[] = "Baris {$rowNum}: " . implode(', ', $validator->errors()->all());
                    continue;
                }

                Bangunan::create([
                    'kode_bangunan' => strtoupper($data['kode_bangunan']),
                    'nama_bangunan' => $data['nama_bangunan'],
                    'unit_id' => $unitId,
                    'jumlah_lantai' => (int)$data['jumlah_lantai'],
                    'luas' => !empty($data['luas']) ? (float)$data['luas'] : null,
                    'latitude' => $lokasi['latitude'],
                    'longitude' => $lokasi['longitude'],
                    'area' => is_array($lokasi['area']) ? PoligonGeoJson::normalisasi($lokasi['area']) : null,
                    'kondisi' => $kondisi,
                    'keterangan' => $data['keterangan'] ?? null,
                ]);

                $imported++;
            }

            DB::commit();
            fclose($handle);
            return ['success' => true, 'imported' => $imported, 'errors' => $errors, 'total_rows' => $rowNum - 1];
        } catch (\Exception $e) {
            DB::rollBack();
            fclose($handle);
            return ['success' => false, 'message' => $e->getMessage()];
        }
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

        if ($lat === null && $lng === null && !empty($data['koordinat'])
            && preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*$/', (string) $data['koordinat'], $m)) {
            [$lat, $lng] = [$m[1], $m[2]];
        }

        $area = null;
        if (!empty($data['area'])) {
            // Teks yang bukan JSON dibiarkan apa adanya agar ditolak validasi dengan pesan yang jelas.
            $area = json_decode((string) $data['area'], true) ?? $data['area'];
        }

        return ['latitude' => $lat, 'longitude' => $lng, 'area' => $area];
    }

    // ================= RUANG =================
    public function importRuang(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if (!$handle) return ['success' => false, 'message' => 'Gagal membaca berkas CSV.'];

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return ['success' => false, 'message' => 'Berkas CSV kosong.'];
        }

        $header[0] = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $header[0]);
        $header = array_map('trim', array_map('strtolower', $header));

        $expected = ['kode_ruang', 'nama_ruang', 'kode_bangunan', 'lantai', 'fungsi'];
        foreach ($expected as $exp) {
            if (!in_array($exp, $header)) {
                fclose($handle);
                return ['success' => false, 'message' => "Kolom wajib '{$exp}' tidak ditemukan."];
            }
        }

        $rowNum = 1;
        $imported = 0;
        $errors = [];
        $bangunanCache = Bangunan::pluck('id', 'kode_bangunan')->toArray();

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                if (empty(array_filter($row))) continue;

                $data = array_combine($header, array_pad($row, count($header), null));
                $data = array_map(fn($v) => is_string($v) ? trim($v) : $v, $data);

                $bangunanId = $bangunanCache[strtoupper($data['kode_bangunan'] ?? '')] ?? null;
                $fungsi = strtolower($data['fungsi'] ?? 'kelas');
                $kondisi = strtolower($data['kondisi'] ?? 'baik');

                $validator = Validator::make([
                    'kode_ruang' => $data['kode_ruang'] ?? null,
                    'nama_ruang' => $data['nama_ruang'] ?? null,
                    'bangunan_id' => $bangunanId,
                    'lantai' => (int)($data['lantai'] ?? 1),
                    'fungsi' => $fungsi,
                    'kapasitas' => (int)($data['kapasitas'] ?? 30),
                    'kondisi' => $kondisi,
                ], [
                    'kode_ruang' => ['required', 'string', 'max:30', 'unique:ruang,kode_ruang'],
                    'nama_ruang' => ['required', 'string', 'max:100'],
                    'bangunan_id' => ['required', 'exists:bangunan,id'],
                    'lantai' => ['required', 'integer', 'between:1,10'],
                    'fungsi' => ['required', 'in:kelas,laboratorium,perpustakaan,kantor,aula,ibadah,lainnya'],
                    'kapasitas' => ['required', 'integer', 'between:1,500'],
                    'kondisi' => ['required', 'in:baik,rusak_ringan,rusak_berat'],
                ]);

                if ($validator->fails()) {
                    $errors[] = "Baris {$rowNum}: " . implode(', ', $validator->errors()->all());
                    continue;
                }

                Ruang::create([
                    'kode_ruang' => strtoupper($data['kode_ruang']),
                    'nama_ruang' => $data['nama_ruang'],
                    'bangunan_id' => $bangunanId,
                    'lantai' => (int)$data['lantai'],
                    'fungsi' => $fungsi,
                    'kapasitas' => (int)($data['kapasitas'] ?? 30),
                    'kondisi' => $kondisi,
                    'keterangan' => $data['keterangan'] ?? null,
                ]);

                $imported++;
            }

            DB::commit();
            fclose($handle);
            return ['success' => true, 'imported' => $imported, 'errors' => $errors, 'total_rows' => $rowNum - 1];
        } catch (\Exception $e) {
            DB::rollBack();
            fclose($handle);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    // ================= VENDOR =================
    public function importVendor(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if (!$handle) return ['success' => false, 'message' => 'Gagal membaca berkas CSV.'];

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return ['success' => false, 'message' => 'Berkas CSV kosong.'];
        }

        $header[0] = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $header[0]);
        $header = array_map('trim', array_map('strtolower', $header));

        $expected = ['kode_vendor', 'nama_vendor', 'kategori', 'telepon'];
        foreach ($expected as $exp) {
            if (!in_array($exp, $header)) {
                fclose($handle);
                return ['success' => false, 'message' => "Kolom wajib '{$exp}' tidak ditemukan."];
            }
        }

        $rowNum = 1;
        $imported = 0;
        $errors = [];

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                if (empty(array_filter($row))) continue;

                $data = array_combine($header, array_pad($row, count($header), null));
                $data = array_map(fn($v) => is_string($v) ? trim($v) : $v, $data);

                $kategori = strtolower($data['kategori'] ?? 'lainnya');
                $status = strtolower($data['status'] ?? 'aktif');

                $validator = Validator::make([
                    'kode_vendor' => $data['kode_vendor'] ?? null,
                    'nama_vendor' => $data['nama_vendor'] ?? null,
                    'kategori' => $kategori,
                    'telepon' => $data['telepon'] ?? null,
                    'status' => $status,
                ], [
                    'kode_vendor' => ['required', 'string', 'max:30', 'unique:vendor,kode_vendor'],
                    'nama_vendor' => ['required', 'string', 'max:100'],
                    'kategori' => ['required', 'in:sarana_prasarana,buku_pelajaran,katering,seragam,teknologi,kebersihan,lainnya'],
                    'telepon' => ['required', 'string'],
                    'status' => ['required', 'in:aktif,non_aktif'],
                ]);

                if ($validator->fails()) {
                    $errors[] = "Baris {$rowNum}: " . implode(', ', $validator->errors()->all());
                    continue;
                }

                Vendor::create([
                    'kode_vendor' => strtoupper($data['kode_vendor']),
                    'nama_vendor' => $data['nama_vendor'],
                    'kategori' => $kategori,
                    'nama_kontak' => $data['nama_kontak'] ?? null,
                    'telepon' => $data['telepon'],
                    'email' => !empty($data['email']) ? $data['email'] : null,
                    'alamat' => $data['alamat'] ?? null,
                    'status' => $status,
                ]);

                $imported++;
            }

            DB::commit();
            fclose($handle);
            return ['success' => true, 'imported' => $imported, 'errors' => $errors, 'total_rows' => $rowNum - 1];
        } catch (\Exception $e) {
            DB::rollBack();
            fclose($handle);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    // ================= EKSTRAKURIKULER =================
    public function importEkstrakurikuler(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if (!$handle) return ['success' => false, 'message' => 'Gagal membaca berkas CSV.'];

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return ['success' => false, 'message' => 'Berkas CSV kosong.'];
        }

        $header[0] = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $header[0]);
        $header = array_map('trim', array_map('strtolower', $header));

        $expected = ['kode_ekskul', 'nama_ekskul', 'kode_unit', 'kategori'];
        foreach ($expected as $exp) {
            if (!in_array($exp, $header)) {
                fclose($handle);
                return ['success' => false, 'message' => "Kolom wajib '{$exp}' tidak ditemukan."];
            }
        }

        $rowNum = 1;
        $imported = 0;
        $errors = [];
        $unitsCache = Unit::pluck('id', 'kode_unit')->toArray();

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                if (empty(array_filter($row))) continue;

                $data = array_combine($header, array_pad($row, count($header), null));
                $data = array_map(fn($v) => is_string($v) ? trim($v) : $v, $data);

                $kodeUnit = strtoupper($data['kode_unit'] ?? '');
                $unitId = $unitsCache[$kodeUnit] ?? null;
                $kategori = strtolower($data['kategori'] ?? 'pilihan');
                $kuota = isset($data['kuota_default']) && $data['kuota_default'] !== '' ? (int) $data['kuota_default'] : null;
                $rawAktif = strtolower((string) ($data['is_aktif'] ?? '1'));
                $isAktif = !in_array($rawAktif, ['0', 'false', 'non_aktif', 'nonaktif', 'tidak']);

                $validator = Validator::make([
                    'kode_ekskul' => strtoupper($data['kode_ekskul'] ?? ''),
                    'nama_ekskul' => $data['nama_ekskul'] ?? null,
                    'unit_id' => $unitId,
                    'kategori' => $kategori,
                    'kuota_default' => $kuota,
                ], [
                    'kode_ekskul' => ['required', 'string', 'max:30', 'unique:ekstrakurikuler,kode_ekskul'],
                    'nama_ekskul' => ['required', 'string', 'max:100'],
                    'unit_id' => ['required', 'exists:units,id'],
                    'kategori' => ['required', 'in:wajib,pilihan,olahraga,seni_budaya,akademik_ilmiah,keagamaan,lainnya'],
                    'kuota_default' => ['nullable', 'integer', 'between:1,500'],
                ]);

                if ($validator->fails()) {
                    $errors[] = "Baris {$rowNum}: " . implode(', ', $validator->errors()->all());
                    continue;
                }

                Ekstrakurikuler::create([
                    'kode_ekskul' => strtoupper($data['kode_ekskul']),
                    'nama_ekskul' => $data['nama_ekskul'],
                    'unit_id' => $unitId,
                    'kategori' => $kategori,
                    'kuota_default' => $kuota,
                    'is_aktif' => $isAktif,
                    'deskripsi' => $data['deskripsi'] ?? null,
                ]);

                $imported++;
            }

            DB::commit();
            fclose($handle);
            return ['success' => true, 'imported' => $imported, 'errors' => $errors, 'total_rows' => $rowNum - 1];
        } catch (\Exception $e) {
            DB::rollBack();
            fclose($handle);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    // ================= GURU MAPEL =================
    public function importGuruMapel(UploadedFile $file, ?int $restrictedUnitId = null): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if (!$handle) return ['success' => false, 'message' => 'Gagal membaca berkas CSV.'];

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return ['success' => false, 'message' => 'Berkas CSV kosong.'];
        }

        $header[0] = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $header[0]);
        $header = array_map('trim', array_map('strtolower', $header));

        $expected = ['kode_kelas', 'kode_mapel', 'nip_guru'];
        foreach ($expected as $exp) {
            if (!in_array($exp, $header)) {
                fclose($handle);
                return ['success' => false, 'message' => "Kolom wajib '{$exp}' tidak ditemukan."];
            }
        }

        $rowNum = 1;
        $imported = 0;
        $errors = [];
        $kelasCache = Kelas::all()->keyBy(fn ($k) => strtoupper($k->kode_kelas));
        $mapelCache = MataPelajaran::all()->keyBy(fn ($m) => strtoupper($m->kode_mapel));
        $guruByNip = Karyawan::withRole('guru')->whereNotNull('nip')->get()->keyBy('nip');
        $guruByNik = Karyawan::withRole('guru')->whereNotNull('nik')->get()->keyBy('nik');
        $service = app(GuruMapelService::class);

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                if (empty(array_filter($row))) continue;

                $data = array_combine($header, array_slice(array_pad($row, count($header), null), 0, count($header)));
                $data = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $data);

                $kodeKelas = strtoupper($data['kode_kelas'] ?? '');
                $kodeMapel = strtoupper($data['kode_mapel'] ?? '');
                $guruIdent = (string) ($data['nip_guru'] ?? '');

                $kelas = $kelasCache->get($kodeKelas);
                $mapel = $mapelCache->get($kodeMapel);
                $guru = $guruByNip->get($guruIdent) ?? $guruByNik->get($guruIdent);

                if (!$kelas) {
                    $errors[] = "Baris {$rowNum}: Kelas '{$kodeKelas}' tidak ditemukan.";
                    continue;
                }
                if ($restrictedUnitId && (int) $kelas->unit_id !== $restrictedUnitId) {
                    $errors[] = "Baris {$rowNum}: Kelas '{$kodeKelas}' berada di luar unit tugas Anda.";
                    continue;
                }
                if (!$mapel) {
                    $errors[] = "Baris {$rowNum}: Mata pelajaran '{$kodeMapel}' tidak ditemukan.";
                    continue;
                }
                if (!$guru) {
                    $errors[] = "Baris {$rowNum}: Guru dengan NIP/NIK '{$guruIdent}' tidak ditemukan.";
                    continue;
                }

                $validationErrors = $service->validateAssignment([
                    'kelas_id' => $kelas->id,
                    'mata_pelajaran_id' => $mapel->id,
                    'guru_id' => $guru->id,
                ]);

                if (!empty($validationErrors)) {
                    $errors[] = "Baris {$rowNum}: " . implode(', ', array_values($validationErrors));
                    continue;
                }

                $service->create([
                    'kelas_id' => $kelas->id,
                    'mata_pelajaran_id' => $mapel->id,
                    'guru_id' => $guru->id,
                    'keterangan' => $data['keterangan'] ?? null,
                    'is_aktif' => true,
                ]);

                $imported++;
            }

            DB::commit();
            fclose($handle);
            return ['success' => true, 'imported' => $imported, 'errors' => $errors, 'total_rows' => $rowNum - 1];
        } catch (\Exception $e) {
            DB::rollBack();
            fclose($handle);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    // ================= ALUMNI =================
    public function importAlumni(UploadedFile $file, ?int $restrictedUnitId = null): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if (! $handle) {
            return ['success' => false, 'message' => 'Gagal membaca berkas CSV.'];
        }

        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);
            return ['success' => false, 'message' => 'Berkas CSV kosong.'];
        }

        $header[0] = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $header[0]);
        $header = array_map('trim', array_map('strtolower', $header));

        $expected = ['nisn', 'kode_unit', 'tahun_lulus'];
        foreach ($expected as $exp) {
            if (! in_array($exp, $header, true)) {
                fclose($handle);
                return [
                    'success' => false,
                    'message' => "Kolom wajib '{$exp}' tidak ditemukan pada header berkas CSV.",
                ];
            }
        }

        $rowNum = 1;
        $imported = 0;
        $errors = [];
        $unitsByCode = Unit::all()->keyBy(fn (Unit $u) => strtoupper($u->kode_unit));

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                if (empty(array_filter($row))) {
                    continue;
                }

                $data = array_combine($header, array_slice(array_pad($row, count($header), null), 0, count($header)));
                $data = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $data);

                $kodeUnit = strtoupper($data['kode_unit'] ?? '');
                /** @var Unit|null $unit */
                $unit = $unitsByCode->get($kodeUnit);

                if (! $unit) {
                    $errors[] = "Baris {$rowNum}: Unit '{$kodeUnit}' tidak ditemukan.";
                    continue;
                }

                if ($restrictedUnitId && (int) $unit->id !== $restrictedUnitId) {
                    $errors[] = "Baris {$rowNum}: Unit '{$kodeUnit}' berada di luar unit tugas Anda.";
                    continue;
                }

                $nisn = $data['nisn'] ?? null;
                $existingSiswa = $nisn ? Siswa::where('nisn', $nisn)->first() : null;

                if ($existingSiswa) {
                    $validator = Validator::make([
                        'tahun_lulus' => $data['tahun_lulus'] ?? null,
                    ], [
                        'tahun_lulus' => ['required', 'integer', 'between:1950,2035'],
                    ]);

                    if ($validator->fails()) {
                        $errors[] = "Baris {$rowNum}: ".implode(', ', $validator->errors()->all());
                        continue;
                    }

                    $eligibilityError = Alumni::validateEligibilityForSiswa($existingSiswa, $unit, false);
                    if ($eligibilityError !== null) {
                        $errors[] = "Baris {$rowNum}: {$eligibilityError}";
                        continue;
                    }

                    Alumni::syncForGraduation(
                        siswa: $existingSiswa,
                        unit: $unit,
                        tahunLulus: (int) $data['tahun_lulus'],
                        overwriteYear: true,
                        catatan: ! empty($data['catatan']) ? $data['catatan'] : null,
                        overwriteCatatan: ! empty($data['catatan']),
                    );
                    $imported++;
                    continue;
                }

                $tahunLulus = $data['tahun_lulus'] ?? null;
                $validator = Validator::make([
                    'nisn' => $nisn,
                    'nis' => ! empty($data['nis']) ? $data['nis'] : null,
                    'nik' => ! empty($data['nik']) ? $data['nik'] : null,
                    'nama_lengkap' => $data['nama_lengkap'] ?? null,
                    'nama_panggilan' => ! empty($data['nama_panggilan']) ? $data['nama_panggilan'] : null,
                    'jenis_kelamin' => strtoupper($data['jenis_kelamin'] ?? ''),
                    'tempat_lahir' => $data['tempat_lahir'] ?? null,
                    'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                    'agama' => ! empty($data['agama']) ? $data['agama'] : null,
                    'no_hp' => ! empty($data['no_hp']) ? $data['no_hp'] : null,
                    'alamat' => $data['alamat'] ?? null,
                    'tahun_lulus' => $tahunLulus,
                    'angkatan' => ! empty($data['angkatan']) ? $data['angkatan'] : $tahunLulus,
                ], [
                    'nisn' => ['required', 'digits:10', 'unique:siswa,nisn'],
                    'nis' => ['nullable', 'string', 'max:20', 'unique:siswa,nis'],
                    'nik' => ['nullable', 'digits:16', 'unique:siswa,nik'],
                    'nama_lengkap' => ['required', 'string', 'max:150'],
                    'nama_panggilan' => ['nullable', 'string', 'max:50'],
                    'jenis_kelamin' => ['required', 'in:L,P'],
                    'tempat_lahir' => ['required', 'string', 'max:100'],
                    'tanggal_lahir' => ['required', 'date', 'before:today'],
                    'agama' => ['nullable', 'string', 'max:30'],
                    'no_hp' => ['nullable', 'string', 'max:25', 'regex:/^(\+62|62|0)[0-9]{8,15}$/'],
                    'alamat' => ['required', 'string', 'max:500'],
                    'tahun_lulus' => ['required', 'integer', 'between:1950,2035'],
                    'angkatan' => ['required', 'integer', 'between:1945,2035'],
                ], [
                    'nisn.digits' => 'NISN harus 10 digit',
                    'nisn.unique' => 'NISN sudah terdaftar',
                    'nis.max' => 'NIS maksimal 20 karakter',
                    'nis.unique' => 'NIS sudah terdaftar',
                    'nik.digits' => 'NIK harus 16 digit',
                    'nik.unique' => 'NIK sudah terdaftar',
                    'no_hp.regex' => 'Format nomor HP tidak valid',
                ]);

                if ($validator->fails()) {
                    $errors[] = "Baris {$rowNum}: ".implode(', ', $validator->errors()->all());
                    continue;
                }

                $siswa = new Siswa([
                    'nisn' => $data['nisn'],
                    'nis' => ! empty($data['nis']) ? $data['nis'] : null,
                    'nik' => ! empty($data['nik']) ? $data['nik'] : null,
                    'nama_lengkap' => $data['nama_lengkap'],
                    'nama_panggilan' => ! empty($data['nama_panggilan']) ? $data['nama_panggilan'] : null,
                    'jenis_kelamin' => strtoupper($data['jenis_kelamin']),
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

                $imported++;
            }

            DB::commit();
            fclose($handle);

            return [
                'success' => true,
                'imported' => $imported,
                'errors' => $errors,
                'total_rows' => $rowNum - 1,
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            if (is_resource($handle)) {
                fclose($handle);
            }

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan sistem: '.$e->getMessage(),
            ];
        }
    }
}
