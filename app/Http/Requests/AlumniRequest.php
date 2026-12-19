<?php

namespace App\Http\Requests;

use App\Models\Alumni;
use App\Models\Siswa;
use App\Models\Unit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AlumniRequest extends FormRequest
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

        if ($user->isSuperadmin()) {
            return true;
        }

        $alumni = $this->route('alumni');
        if ($alumni) {
            $alumniModel = $alumni instanceof Alumni ? $alumni : Alumni::find($alumni);
            if ($alumniModel && ! $user->canAccessUnit($alumniModel->unit_id)) {
                return false;
            }
        }

        if ($this->has('unit_id') && ! $user->canAccessUnit((int) $this->input('unit_id'))) {
            return false;
        }

        return true;
    }

    public function rules(): array
    {
        $routeAlumni = $this->route('alumni');
        $alumniModel = $routeAlumni instanceof Alumni
            ? $routeAlumni
            : ($routeAlumni ? Alumni::find($routeAlumni) : null);

        if ($alumniModel) {
            $biodataRules = [];
            foreach (SiswaRequest::biodataRules((int) $alumniModel->siswa_id) as $field => $rules) {
                $biodataRules[$field] = array_merge(['sometimes'], $rules);
            }

            return array_merge($biodataRules, [
                'unit_id' => [
                    'sometimes',
                    'required',
                    'exists:units,id',
                    Rule::unique('alumni', 'unit_id')
                        ->where(fn ($q) => $q->where('siswa_id', $alumniModel->siswa_id)->whereNull('deleted_at'))
                        ->ignore($alumniModel->id),
                ],
                'tahun_lulus' => ['sometimes', 'required', 'integer', 'between:1950,2035'],
                'angkatan' => ['sometimes', 'required', 'integer', 'between:1945,2035'],
                'catatan' => ['nullable', 'string', 'max:1000'],
            ]);
        }

        if ($this->filled('siswa_id')) {
            return [
                'siswa_id' => ['required', 'integer', Rule::exists('siswa', 'id')->whereNull('deleted_at')],
                'unit_id' => [
                    'required',
                    'exists:units,id',
                    Rule::unique('alumni', 'unit_id')
                        ->where(fn ($q) => $q->where('siswa_id', $this->input('siswa_id'))->whereNull('deleted_at')),
                ],
                'tahun_lulus' => ['required', 'integer', 'between:1950,2035'],
                'mark_siswa_lulus' => ['nullable', 'boolean'],
                'catatan' => ['nullable', 'string', 'max:1000'],
            ];
        }

        return array_merge(SiswaRequest::biodataRules(null), [
            'unit_id' => ['required', 'exists:units,id'],
            'tahun_lulus' => ['required', 'integer', 'between:1950,2035'],
            'angkatan' => ['nullable', 'integer', 'between:1945,2035'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $routeAlumni = $this->route('alumni');
            $alumniModel = $routeAlumni instanceof Alumni
                ? $routeAlumni
                : ($routeAlumni ? Alumni::find($routeAlumni) : null);

            $unitId = $this->input('unit_id') ?? $alumniModel?->unit_id;
            $siswaId = $alumniModel?->siswa_id ?? ($this->filled('siswa_id') ? (int) $this->input('siswa_id') : null);

            if (! $siswaId || ! $unitId) {
                return;
            }

            $siswa = Siswa::with('unit')->find($siswaId);
            $unit = Unit::find($unitId);

            if (! $siswa || ! $unit) {
                return;
            }

            $markLulus = $alumniModel ? false : $this->boolean('mark_siswa_lulus');
            $errorMessage = Alumni::validateEligibilityForSiswa($siswa, $unit, $markLulus, $alumniModel);

            if ($errorMessage !== null) {
                $validator->errors()->add('unit_id', $errorMessage);
            }
        });
    }

    public function messages(): array
    {
        return array_merge(SiswaRequest::biodataMessages(), [
            'siswa_id.required' => 'Siswa wajib dipilih.',
            'siswa_id.exists' => 'Data siswa yang dipilih tidak ditemukan.',
            'unit_id.required' => 'Unit kelulusan wajib dipilih.',
            'unit_id.unique' => 'Siswa ini sudah tercatat sebagai alumni pada unit tersebut.',
            'tahun_lulus.required' => 'Tahun lulus wajib diisi.',
            'tahun_lulus.between' => 'Tahun lulus harus antara 1950 hingga 2035.',
        ]);
    }
}
