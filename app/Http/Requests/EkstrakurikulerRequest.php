<?php

namespace App\Http\Requests;

use App\Models\Ekstrakurikuler;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EkstrakurikulerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (!$user) {
            return true;
        }

        if ($user->isSuperadmin()) {
            return true;
        }

        $ekskul = $this->route('ekstrakurikuler');
        if ($ekskul) {
            $ekskulModel = $ekskul instanceof Ekstrakurikuler ? $ekskul : Ekstrakurikuler::find($ekskul);
            if ($ekskulModel && !$user->canAccessUnit($ekskulModel->unit_id)) {
                return false;
            }
        }

        if ($this->has('unit_id') && !$user->canAccessUnit((int) $this->input('unit_id'))) {
            return false;
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('kode_ekskul') && is_string($this->input('kode_ekskul'))) {
            $this->merge([
                'kode_ekskul' => strtoupper(trim($this->input('kode_ekskul'))),
            ]);
        }
    }

    public function rules(): array
    {
        $id = $this->route('ekstrakurikuler')
            ? ($this->route('ekstrakurikuler') instanceof Ekstrakurikuler ? $this->route('ekstrakurikuler')->id : $this->route('ekstrakurikuler'))
            : null;

        return [
            'kode_ekskul' => ['required', 'string', 'max:30', Rule::unique('ekstrakurikuler', 'kode_ekskul')->ignore($id)],
            'nama_ekskul' => ['required', 'string', 'max:100'],
            'unit_id' => ['required', 'exists:units,id'],
            'kategori' => ['required', Rule::in(['wajib', 'pilihan', 'olahraga', 'seni_budaya', 'akademik_ilmiah', 'keagamaan', 'lainnya'])],
            'kuota_default' => ['nullable', 'integer', 'between:1,500'],
            'is_aktif' => ['boolean'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode_ekskul.required' => 'Kode ekstrakurikuler wajib diisi.',
            'kode_ekskul.unique' => 'Kode ekstrakurikuler sudah digunakan.',
            'nama_ekskul.required' => 'Nama ekstrakurikuler wajib diisi.',
            'unit_id.required' => 'Unit pendidikan wajib dipilih.',
            'unit_id.exists' => 'Unit pendidikan yang dipilih tidak ditemukan.',
            'kategori.required' => 'Kategori ekstrakurikuler wajib dipilih.',
            'kategori.in' => 'Kategori ekstrakurikuler tidak valid.',
            'kuota_default.between' => 'Kuota default harus antara 1 hingga 500 siswa.',
        ];
    }
}
