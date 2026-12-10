<?php

namespace App\Http\Requests;

use App\Models\Kelas;
use App\Services\GuruMapelService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class BulkGuruMapelRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (!$user || $user->isSuperadmin()) {
            return true;
        }

        if ($this->filled('kelas_id')) {
            $kelas = Kelas::find((int) $this->input('kelas_id'));
            if ($kelas && !$user->canAccessUnit($kelas->unit_id)) {
                return false;
            }
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'mata_pelajaran_id' => ['required', 'integer', 'exists:mata_pelajaran,id'],
            'guru_ids' => ['required', 'array', 'min:1'],
            'guru_ids.*' => ['required', 'integer', 'exists:karyawan,id'],
            'is_aktif' => ['nullable', 'boolean'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $service = app(GuruMapelService::class);
            $kelasId = (int) $this->input('kelas_id');
            $mapelId = (int) $this->input('mata_pelajaran_id');
            $guruIds = array_values(array_unique(array_map('intval', $this->input('guru_ids', []))));

            foreach ($guruIds as $guruId) {
                $errors = $service->validateAssignment([
                    'kelas_id' => $kelasId,
                    'mata_pelajaran_id' => $mapelId,
                    'guru_id' => $guruId,
                ]);
                foreach ($errors as $field => $message) {
                    $validator->errors()->add($field === 'guru_id' ? 'guru_ids' : $field, $message);
                    break 2;
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'kelas_id.required' => 'Kelas / rombel wajib dipilih.',
            'mata_pelajaran_id.required' => 'Mata pelajaran wajib dipilih.',
            'guru_ids.required' => 'Pilih minimal satu guru pengampu.',
            'guru_ids.min' => 'Pilih minimal satu guru pengampu.',
            'guru_ids.*.exists' => 'Data guru yang dipilih tidak ditemukan.',
        ];
    }
}
