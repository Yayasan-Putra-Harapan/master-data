<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class KaryawanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        if (!$user) {
            return true;
        }

        if ($user->isSuperadmin()) {
            return true;
        }

        $karyawan = $this->route('karyawan') ?? $this->route('guru');
        if ($karyawan) {
            $karyawanModel = $karyawan instanceof \App\Models\Karyawan ? $karyawan : \App\Models\Karyawan::find($karyawan);
            if ($karyawanModel && !$user->canAccessUnit($karyawanModel->unit_id)) {
                return false;
            }
        }

        if ($this->has('unit_id') && !$user->canAccessUnit((int)$this->input('unit_id'))) {
            return false;
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        $roles = $this->input('roles');
        $role = $this->input('role');

        if (is_array($roles)) {
            $roles = array_values(array_unique(array_filter(array_map(
                fn ($r) => is_string($r) ? strtolower(trim($r)) : '',
                $roles
            ))));
            if ($role && !in_array(strtolower(trim((string) $role)), $roles, true)) {
                array_unshift($roles, strtolower(trim((string) $role)));
            }
            if (!$role && !empty($roles)) {
                $role = $roles[0];
            }
            $this->merge([
                'role' => $role,
                'roles' => $roles,
            ]);
        } elseif (is_string($role) && $role !== '') {
            $normalizedRole = strtolower(trim($role));
            $this->merge([
                'role' => $normalizedRole,
                'roles' => [$normalizedRole],
            ]);
        }
    }

    public function rules(): array
    {
        $routeModel = $this->route('karyawan') ?? $this->route('guru');
        $karyawanId = $routeModel ? ($routeModel instanceof \App\Models\Karyawan ? $routeModel->id : $routeModel) : null;

        return [
            'nip' => ['nullable', 'string', 'max:30', \Illuminate\Validation\Rule::unique('karyawan', 'nip')->ignore($karyawanId)],
            'nuptk' => ['nullable', 'digits:16', \Illuminate\Validation\Rule::unique('karyawan', 'nuptk')->ignore($karyawanId)],
            'nik' => ['required', 'digits:16', \Illuminate\Validation\Rule::unique('karyawan', 'nik')->ignore($karyawanId)],
            'nama' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', \Illuminate\Validation\Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:-17 years'],
            'unit_id' => ['required', 'exists:units,id'],
            'role' => ['required', \Illuminate\Validation\Rule::in(\App\Models\Karyawan::ALL_ROLES)],
            'roles' => ['nullable', 'array', 'min:1'],
            'roles.*' => [\Illuminate\Validation\Rule::in(\App\Models\Karyawan::ALL_ROLES)],
            'status_kepegawaian' => ['required', \Illuminate\Validation\Rule::in(['tetap', 'kontrak', 'honorer'])],
            'telepon' => ['required', 'string', 'regex:/^(\+62|62|0)[0-9]{8,15}$/'],
            'email' => ['required', 'email', 'max:100', \Illuminate\Validation\Rule::unique('karyawan', 'email')->ignore($karyawanId)],
            'alamat' => ['nullable', 'string', 'max:500'],
            'pendidikan_terakhir' => ['nullable', 'string', 'max:50'],
            'tanggal_masuk' => ['required', 'date'],
            'is_aktif' => ['boolean'],
            'username' => ['nullable', 'string', 'max:50', 'alpha_dash', \Illuminate\Validation\Rule::unique('users', 'username')->ignore(
                $karyawanId ? \App\Models\User::where('karyawan_id', $karyawanId)->value('id') : null
            )],
            'password' => $karyawanId ? ['nullable', 'string', 'min:6'] : ['required', 'string', 'min:6'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'hapus_foto' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nik.required' => 'NIK wajib diisi untuk integritas data karyawan.',
            'nik.digits' => 'NIK harus tepat 16 digit angka.',
            'nik.unique' => 'NIK sudah terdaftar pada karyawan lain.',
            'nuptk.digits' => 'NUPTK harus 16 digit angka.',
            'email.unique' => 'Alamat email sudah terdaftar.',
            'password.required' => 'Kata sandi akun pegawai wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
            'username.unique' => 'Username ini sudah dipakai akun pengguna lain.',
            'unit_id.exists' => 'Unit sekolah yang dipilih tidak valid atau tidak ditemukan.',
            'tanggal_lahir.before_or_equal' => 'Usia karyawan minimal harus 17 tahun.',
            'telepon.regex' => 'Format nomor telepon tidak valid (contoh: 081234567890).',
            'foto.image' => 'Berkas pas foto harus berupa gambar.',
            'foto.mimes' => 'Format pas foto harus berupa jpeg, jpg, png, atau webp.',
            'foto.max' => 'Ukuran pas foto maksimal 2MB.',
        ];
    }
}
