<?php

namespace App\Http\Requests;

use App\Models\Ekstrakurikuler;
use App\Models\JadwalPelajaran;
use App\Models\Karyawan;
use App\Models\Ruang;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
        $merged = [];

        if ($this->has('kode_ekskul') && is_string($this->input('kode_ekskul'))) {
            $merged['kode_ekskul'] = strtoupper(trim($this->input('kode_ekskul')));
        }

        if ($this->has('hari')) {
            $hari = $this->input('hari');
            $merged['hari'] = is_string($hari) && trim($hari) !== '' ? strtolower(trim($hari)) : null;
        }

        foreach (['pembina_id', 'ruang_id', 'jam_mulai', 'jam_selesai', 'lokasi'] as $nullableKey) {
            if ($this->has($nullableKey) && $this->input($nullableKey) === '') {
                $merged[$nullableKey] = null;
            }
        }

        if (!empty($merged)) {
            $this->merge($merged);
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
            'pembina_id' => ['nullable', 'exists:karyawan,id'],
            'ruang_id' => ['nullable', 'exists:ruang,id'],
            'hari' => ['nullable', Rule::in(JadwalPelajaran::HARI_OPTIONS)],
            'jam_mulai' => ['nullable', 'string', 'regex:/^([01]?\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'jam_selesai' => ['nullable', 'string', 'regex:/^([01]?\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'lokasi' => ['nullable', 'string', 'max:120'],
            'kategori' => ['required', Rule::in(['wajib', 'pilihan', 'olahraga', 'seni_budaya', 'akademik_ilmiah', 'keagamaan', 'lainnya'])],
            'kuota_default' => ['nullable', 'integer', 'between:1,500'],
            'is_aktif' => ['boolean'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'kurikulum_ids' => ['nullable', 'array'],
            'kurikulum_ids.*' => ['integer', Rule::exists('kurikulum', 'id')->whereNull('deleted_at')],
            'wajib_kurikulum_ids' => ['nullable', 'array'],
            'wajib_kurikulum_ids.*' => ['integer', Rule::exists('kurikulum', 'id')->whereNull('deleted_at')],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->any()) {
                return;
            }

            $routeEkskul = $this->route('ekstrakurikuler');
            $ekskulModel = $routeEkskul instanceof Ekstrakurikuler
                ? $routeEkskul
                : ($routeEkskul ? Ekstrakurikuler::find($routeEkskul) : null);

            $unitId = $this->input('unit_id') ?? $ekskulModel?->unit_id;

            if ($pembinaId = $this->input('pembina_id')) {
                $pembina = Karyawan::find((int) $pembinaId);
                if ($pembina) {
                    if (!$pembina->is_aktif) {
                        $v->errors()->add('pembina_id', 'Pembina yang dipilih sedang non-aktif.');
                    } elseif ($unitId && (int) $pembina->unit_id !== (int) $unitId) {
                        $v->errors()->add('pembina_id', 'Pembina harus berasal dari unit pendidikan yang sama dengan ekstrakurikuler.');
                    }
                }
            }

            if ($ruangId = $this->input('ruang_id')) {
                $ruang = Ruang::with('bangunan')->find((int) $ruangId);
                if ($ruang && $ruang->bangunan && $unitId && (int) $ruang->bangunan->unit_id !== (int) $unitId) {
                    $v->errors()->add('ruang_id', 'Ruangan harus berada pada unit pendidikan yang sama dengan ekstrakurikuler.');
                }
            }

            $hari = $this->exists('hari') ? $this->input('hari') : $ekskulModel?->hari;
            $jamMulai = $this->exists('jam_mulai') ? $this->input('jam_mulai') : $ekskulModel?->jam_mulai;
            $jamSelesai = $this->exists('jam_selesai') ? $this->input('jam_selesai') : $ekskulModel?->jam_selesai;

            if (($jamMulai && !$jamSelesai) || (!$jamMulai && $jamSelesai)) {
                $field = $jamMulai ? 'jam_selesai' : 'jam_mulai';
                $v->errors()->add($field, 'Jam mulai dan jam selesai wajib diisi berpasangan.');
                return;
            }

            if ($jamMulai && $jamSelesai) {
                $normMulai = JadwalPelajaran::normalizeTime((string) $jamMulai);
                $normSelesai = JadwalPelajaran::normalizeTime((string) $jamSelesai);
                if ($normSelesai <= $normMulai) {
                    $v->errors()->add('jam_selesai', 'Jam selesai harus lebih besar dari jam mulai.');
                }
                if (!$hari) {
                    $v->errors()->add('hari', 'Hari kegiatan wajib dipilih jika jam pelaksanaan diisi.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'kode_ekskul.required' => 'Kode ekstrakurikuler wajib diisi.',
            'kode_ekskul.unique' => 'Kode ekstrakurikuler sudah digunakan.',
            'nama_ekskul.required' => 'Nama ekstrakurikuler wajib diisi.',
            'unit_id.required' => 'Unit pendidikan wajib dipilih.',
            'unit_id.exists' => 'Unit pendidikan yang dipilih tidak ditemukan.',
            'pembina_id.exists' => 'Pembina yang dipilih tidak ditemukan.',
            'kurikulum_ids.*.exists' => 'Kurikulum yang dipilih tidak ditemukan.',
            'ruang_id.exists' => 'Ruangan yang dipilih tidak ditemukan.',
            'hari.in' => 'Pilihan hari kegiatan tidak valid.',
            'jam_mulai.regex' => 'Format jam mulai tidak valid (gunakan HH:MM).',
            'jam_selesai.regex' => 'Format jam selesai tidak valid (gunakan HH:MM).',
            'kategori.required' => 'Kategori ekstrakurikuler wajib dipilih.',
            'kategori.in' => 'Kategori ekstrakurikuler tidak valid.',
            'kuota_default.between' => 'Kuota default harus antara 1 hingga 500 siswa.',
        ];
    }
}
