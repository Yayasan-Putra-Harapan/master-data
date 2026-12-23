<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TahunAjaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('kurikulum_id') === '' || $this->input('kurikulum_id') === 'none') {
            $this->merge(['kurikulum_id' => null]);
        }
    }

    public function rules(): array
    {
        $id = $this->route('tahun_ajaran')
            ? ($this->route('tahun_ajaran') instanceof \App\Models\TahunAjaran ? $this->route('tahun_ajaran')->id : $this->route('tahun_ajaran'))
            : null;

        return [
            'kode' => ['required', 'string', 'max:25', Rule::unique('tahun_ajaran', 'kode')->ignore($id)],
            'nama' => ['required', 'string', 'max:100'],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
            'kurikulum_id' => ['nullable', 'integer', Rule::exists('kurikulum', 'id')->whereNull('deleted_at')],
            'unit_kurikulum' => ['nullable', 'array'],
            'unit_kurikulum.*.unit_id' => ['required', 'integer', Rule::exists('units', 'id')->whereNull('deleted_at')],
            'unit_kurikulum.*.kurikulum_id' => ['nullable', 'integer', Rule::exists('kurikulum', 'id')->whereNull('deleted_at')],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
            'is_aktif' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode.required' => 'Kode tahun ajaran wajib diisi.',
            'kode.unique' => 'Kode tahun ajaran sudah digunakan.',
            'kurikulum_id.exists' => 'Kurikulum default yang dipilih tidak ditemukan.',
            'unit_kurikulum.*.unit_id.exists' => 'Unit pendidikan pada pemetaan kurikulum tidak valid.',
            'unit_kurikulum.*.kurikulum_id.exists' => 'Kurikulum pada pemetaan unit tidak ditemukan.',
            'tanggal_selesai.after' => 'Tanggal selesai harus setelah tanggal mulai.',
        ];
    }
}
