<?php

namespace App\Http\Requests;

use App\Models\GuruMapel;
use App\Models\Kelas;
use App\Services\GuruMapelService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class GuruMapelRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (!$user || $user->isSuperadmin()) {
            return true;
        }

        $routeModel = $this->route('guru_mapel') ?? $this->route('guruMapel');
        if ($routeModel) {
            $model = $routeModel instanceof GuruMapel ? $routeModel : GuruMapel::with('kelas')->find($routeModel);
            if ($model && $model->kelas && !$user->canAccessUnit($model->kelas->unit_id)) {
                return false;
            }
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
            'guru_id' => ['required', 'integer', 'exists:karyawan,id'],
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

            $routeModel = $this->route('guru_mapel') ?? $this->route('guruMapel');
            $ignoreId = $routeModel instanceof GuruMapel ? $routeModel->id : ($routeModel ? (int) $routeModel : null);

            $errors = app(GuruMapelService::class)->validateAssignment($this->all(), $ignoreId);
            foreach ($errors as $field => $message) {
                $validator->errors()->add($field, $message);
            }
        });
    }

    public function messages(): array
    {
        return [
            'kelas_id.required' => 'Kelas / rombel wajib dipilih.',
            'kelas_id.exists' => 'Kelas yang dipilih tidak ditemukan.',
            'mata_pelajaran_id.required' => 'Mata pelajaran wajib dipilih.',
            'mata_pelajaran_id.exists' => 'Mata pelajaran yang dipilih tidak ditemukan.',
            'guru_id.required' => 'Guru pengampu wajib dipilih.',
            'guru_id.exists' => 'Guru pengampu yang dipilih tidak ditemukan.',
        ];
    }
}
