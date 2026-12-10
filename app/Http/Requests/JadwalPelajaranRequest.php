<?php

namespace App\Http\Requests;

use App\Models\GuruMapel;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Services\JadwalPelajaranService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class JadwalPelajaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (!$user || $user->isSuperadmin()) {
            return true;
        }

        $routeModel = $this->route('jadwal_pelajaran') ?? $this->route('jadwalPelajaran');
        if ($routeModel) {
            $model = $routeModel instanceof JadwalPelajaran ? $routeModel : JadwalPelajaran::with('kelas')->find($routeModel);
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

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->has('hari') && is_string($this->input('hari'))) {
            $merge['hari'] = strtolower(trim($this->input('hari')));
        }

        if ($this->input('ruang_id') === '' || $this->input('ruang_id') === 'none') {
            $merge['ruang_id'] = null;
        }

        if ($this->input('jam_ke') === '') {
            $merge['jam_ke'] = null;
        }

        if ($this->input('guru_mapel_id') === '' || $this->input('guru_mapel_id') === 'none') {
            $merge['guru_mapel_id'] = null;
        } elseif ($this->filled('guru_mapel_id')) {
            $gm = GuruMapel::find((int) $this->input('guru_mapel_id'));
            if ($gm) {
                if (!$this->filled('kelas_id')) {
                    $merge['kelas_id'] = $gm->kelas_id;
                }
                if (!$this->filled('mata_pelajaran_id')) {
                    $merge['mata_pelajaran_id'] = $gm->mata_pelajaran_id;
                }
                if (!$this->filled('guru_id')) {
                    $merge['guru_id'] = $gm->guru_id;
                }
            }
        }

        if (!empty($merge)) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        return [
            'guru_mapel_id' => ['nullable', 'integer', 'exists:guru_mapel,id'],
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'mata_pelajaran_id' => ['required', 'integer', 'exists:mata_pelajaran,id'],
            'guru_id' => ['required', 'integer', 'exists:karyawan,id'],
            'ruang_id' => ['nullable', 'integer', 'exists:ruang,id'],
            'hari' => ['required', Rule::in(JadwalPelajaran::HARI_OPTIONS)],
            'jam_ke' => ['nullable', 'integer', 'between:1,20'],
            'jam_mulai' => ['required', 'string', 'regex:/^([01]?\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'jam_selesai' => ['required', 'string', 'regex:/^([01]?\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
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

            $routeModel = $this->route('jadwal_pelajaran') ?? $this->route('jadwalPelajaran');
            $ignoreId = $routeModel instanceof JadwalPelajaran ? $routeModel->id : ($routeModel ? (int) $routeModel : null);

            $errors = app(JadwalPelajaranService::class)->validateSchedule($this->all(), $ignoreId);
            foreach ($errors as $field => $message) {
                $validator->errors()->add($field, $message);
            }
        });
    }

    public function messages(): array
    {
        return [
            'kelas_id.required' => 'Kelas wajib dipilih.',
            'kelas_id.exists' => 'Kelas yang dipilih tidak ditemukan.',
            'mata_pelajaran_id.required' => 'Mata pelajaran wajib dipilih.',
            'mata_pelajaran_id.exists' => 'Mata pelajaran yang dipilih tidak ditemukan.',
            'guru_id.required' => 'Guru pengajar wajib dipilih.',
            'guru_id.exists' => 'Guru pengajar tidak ditemukan.',
            'ruang_id.exists' => 'Ruangan yang dipilih tidak ditemukan.',
            'hari.required' => 'Hari wajib dipilih.',
            'hari.in' => 'Hari harus Senin sampai Minggu.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jam_mulai.regex' => 'Format jam mulai harus HH:MM (contoh: 07:30).',
            'jam_selesai.required' => 'Jam selesai wajib diisi.',
            'jam_selesai.regex' => 'Format jam selesai harus HH:MM (contoh: 08:50).',
        ];
    }
}
