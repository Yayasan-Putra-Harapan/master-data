<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperadmin() ?? false;
    }

    public function rules(): array
    {
        $userId = $this->route('user')
            ? ($this->route('user') instanceof \App\Models\User ? $this->route('user')->id : $this->route('user'))
            : null;

        $passwordRules = $userId
            ? ['nullable', 'string', Password::defaults()]
            : ['required', 'string', Password::defaults()];

        return [
            'name' => ['required', 'string', 'max:100'],
            'username' => ['nullable', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($userId)],
            'email' => ['required', 'string', 'email', 'max:100', Rule::unique('users', 'email')->ignore($userId)],
            'role' => ['required', 'string', 'max:50'],
            'unit_id' => [
                'nullable',
                Rule::requiredIf(in_array($this->input('role'), ['operator', 'kepala_sekolah'], true)),
                'exists:units,id',
            ],
            'is_aktif' => ['nullable', 'boolean'],
            'karyawan_id' => ['nullable', 'exists:karyawan,id'],
            'siswa_id' => ['nullable', 'exists:siswa,id'],
            'orang_tua_id' => ['nullable', 'exists:orang_tua,id'],
            'password' => $passwordRules,
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama pengguna wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar pada akun lain.',
            'role.required' => 'Peran / hak akses pengguna wajib dipilih.',
            'unit_id.required' => 'Operator unit dan Kepala Sekolah wajib memilih satuan pendidikan penempatan.',
            'unit_id.exists' => 'Satuan pendidikan yang dipilih tidak valid.',
            'password.required' => 'Kata sandi wajib diisi untuk pengguna baru.',
        ];
    }
}
