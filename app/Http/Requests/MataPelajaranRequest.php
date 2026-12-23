<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MataPelajaranRequest extends FormRequest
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

        $mapel = $this->route('mata_pelajaran');
        if ($mapel) {
            $mapelModel = $mapel instanceof \App\Models\MataPelajaran ? $mapel : \App\Models\MataPelajaran::find($mapel);
            if ($mapelModel && !$user->canAccessUnit($mapelModel->unit_id)) {
                return false;
            }
        }

        if ($this->has('unit_id') && !$user->canAccessUnit((int)$this->input('unit_id'))) {
            return false;
        }

        return true;
    }

    public function rules(): array
    {
        $id = $this->route('mata_pelajaran')
            ? ($this->route('mata_pelajaran') instanceof \App\Models\MataPelajaran ? $this->route('mata_pelajaran')->id : $this->route('mata_pelajaran'))
            : null;

        return [
            'kode_mapel' => ['required', 'string', 'max:30', Rule::unique('mata_pelajaran', 'kode_mapel')->ignore($id)],
            'nama_mapel' => ['required', 'string', 'max:100'],
            'unit_id' => ['required', 'exists:units,id'],
            'kelompok' => ['required', Rule::in(['wajib', 'peminatan', 'muatan_lokal', 'ekstrakurikuler'])],
            'beban_jam' => ['required', 'integer', 'between:1,10'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'kurikulum_ids' => ['nullable', 'array'],
            'kurikulum_ids.*' => ['integer', Rule::exists('kurikulum', 'id')->whereNull('deleted_at')],
        ];
    }

    public function messages(): array
    {
        return [
            'kode_mapel.required' => 'Kode mata pelajaran wajib diisi.',
            'kode_mapel.unique' => 'Kode mata pelajaran sudah digunakan.',
            'unit_id.exists' => 'Unit pendidikan yang dipilih tidak ditemukan.',
            'kurikulum_ids.*.exists' => 'Kurikulum yang dipilih tidak ditemukan.',
        ];
    }
}
