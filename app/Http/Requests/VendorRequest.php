<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VendorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('vendor')
            ? ($this->route('vendor') instanceof \App\Models\Vendor ? $this->route('vendor')->id : $this->route('vendor'))
            : null;

        return [
            'kode_vendor' => ['required', 'string', 'max:30', Rule::unique('vendor', 'kode_vendor')->ignore($id)],
            'nama_vendor' => ['required', 'string', 'max:100'],
            'kategori' => ['required', Rule::in(['sarana_prasarana', 'buku_pelajaran', 'katering', 'seragam', 'teknologi', 'kebersihan', 'lainnya'])],
            'nama_kontak' => ['nullable', 'string', 'max:100'],
            'telepon' => ['required', 'string', 'regex:/^(\+62|62|0)[0-9]{8,15}$/'],
            'email' => ['nullable', 'email', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in(['aktif', 'non_aktif'])],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'hapus_logo' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Ekstrak payload tervalidasi dengan penanganan file upload dan penghapusan logo secara seragam.
     */
    public function validatedPayload(bool $isUpdate = false): array
    {
        $data = $this->safe()->except(['logo', 'hapus_logo']);

        if ($this->hasFile('logo')) {
            $data['logo'] = $this->file('logo');
        } elseif ($isUpdate && $this->boolean('hapus_logo')) {
            $data['logo'] = null;
        }

        return $data;
    }

    public function messages(): array
    {
        return [
            'kode_vendor.required' => 'Kode vendor wajib diisi.',
            'kode_vendor.unique' => 'Kode vendor sudah digunakan.',
            'nama_vendor.required' => 'Nama perusahaan / vendor wajib diisi.',
            'telepon.required' => 'Nomor kontak telepon vendor wajib diisi.',
            'telepon.regex' => 'Format nomor telepon tidak valid.',
            'email.email' => 'Format alamat email vendor tidak valid.',
            'logo.image' => 'Berkas logo vendor harus berupa gambar.',
            'logo.mimes' => 'Format logo vendor harus berupa jpeg, jpg, png, atau webp.',
            'logo.max' => 'Ukuran logo vendor maksimal 2MB.',
        ];
    }
}
