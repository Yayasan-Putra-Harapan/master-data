<?php

namespace App\Http\Requests;

use App\Models\Kurikulum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KurikulumRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return true;
        }

        if (! $user->canAccessBackoffice()) {
            return false;
        }

        return $user->isSuperadmin() || $user->isOperator();
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('kode_kurikulum') && is_string($this->input('kode_kurikulum'))) {
            $this->merge([
                'kode_kurikulum' => strtoupper(trim($this->input('kode_kurikulum'))),
            ]);
        }
    }

    public function rules(): array
    {
        $routeModel = $this->route('kurikulum');
        $id = $routeModel instanceof Kurikulum ? $routeModel->id : $routeModel;

        return [
            'kode_kurikulum' => ['required', 'string', 'max:30', Rule::unique('kurikulum', 'kode_kurikulum')->ignore($id)],
            'nama_kurikulum' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'is_aktif' => ['boolean'],
            'mata_pelajaran_ids' => ['nullable', 'array'],
            'mata_pelajaran_ids.*' => ['integer', Rule::exists('mata_pelajaran', 'id')->whereNull('deleted_at')],
            'ekstrakurikuler_ids' => ['nullable', 'array'],
            'ekstrakurikuler_ids.*' => ['integer', Rule::exists('ekstrakurikuler', 'id')->whereNull('deleted_at')],
            'ekstrakurikuler_items' => ['nullable', 'array'],
            'ekstrakurikuler_items.*.id' => ['required', 'integer', Rule::exists('ekstrakurikuler', 'id')->whereNull('deleted_at')],
            'ekstrakurikuler_items.*.is_wajib' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode_kurikulum.required' => 'Kode kurikulum wajib diisi.',
            'kode_kurikulum.unique' => 'Kode kurikulum sudah digunakan.',
            'nama_kurikulum.required' => 'Nama kurikulum wajib diisi.',
            'mata_pelajaran_ids.*.exists' => 'Mata pelajaran yang dipilih tidak valid.',
            'ekstrakurikuler_ids.*.exists' => 'Ekstrakurikuler yang dipilih tidak valid.',
            'ekstrakurikuler_items.*.id.exists' => 'Ekstrakurikuler yang dipilih tidak valid.',
        ];
    }
}
