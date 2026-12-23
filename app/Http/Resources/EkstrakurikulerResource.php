<?php

namespace App\Http\Resources;

use App\Models\JadwalPelajaran;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EkstrakurikulerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $resolvedKurikulumId = $request->filled('kurikulum_id')
            ? (int) $request->input('kurikulum_id')
            : null;

        if ($resolvedKurikulumId === null && $request->filled('tahun_ajaran_id')) {
            $resolvedKurikulumId = TahunAjaran::find((int) $request->input('tahun_ajaran_id'))
                ?->resolveKurikulumIdForUnit((int) $this->unit_id);
        }

        $contextualWajib = $this->kategori === 'wajib';
        if ($resolvedKurikulumId !== null && $this->relationLoaded('kurikulum')) {
            $matched = $this->kurikulum->firstWhere('id', $resolvedKurikulumId);
            if ($matched) {
                $contextualWajib = (bool) ($matched->pivot->is_wajib ?? $contextualWajib);
            }
        }

        return [
            'id' => $this->id,
            'kode_ekskul' => $this->kode_ekskul,
            'nama_ekskul' => $this->nama_ekskul,
            'unit_id' => $this->unit_id,
            'unit' => new UnitResource($this->whenLoaded('unit')),
            'kurikulum' => $this->whenLoaded('kurikulum', fn () => $this->kurikulum->map(fn ($k) => [
                'id' => $k->id,
                'kode_kurikulum' => $k->kode_kurikulum,
                'nama_kurikulum' => $k->nama_kurikulum,
                'is_wajib' => (bool) ($k->pivot->is_wajib ?? ($this->kategori === 'wajib')),
            ])->values()->all()),
            'is_wajib' => $contextualWajib,
            'pembina_id' => $this->pembina_id,
            'pembina' => $this->whenLoaded('pembina', fn () => [
                'id' => $this->pembina->id,
                'nip' => $this->pembina->nip,
                'nama' => $this->pembina->nama,
                'role' => $this->pembina->role,
            ]),
            'ruang_id' => $this->ruang_id,
            'ruang' => $this->whenLoaded('ruang', fn () => [
                'id' => $this->ruang->id,
                'kode_ruang' => $this->ruang->kode_ruang,
                'nama_ruang' => $this->ruang->nama_ruang,
                'bangunan' => $this->ruang->relationLoaded('bangunan') && $this->ruang->bangunan ? [
                    'id' => $this->ruang->bangunan->id,
                    'nama_bangunan' => $this->ruang->bangunan->nama_bangunan,
                ] : null,
            ]),
            'hari' => $this->hari,
            'hari_label' => $this->hari ? (JadwalPelajaran::HARI_LABELS[$this->hari] ?? ucfirst($this->hari)) : null,
            'jam_mulai' => JadwalPelajaran::formatTimeShort($this->jam_mulai),
            'jam_selesai' => JadwalPelajaran::formatTimeShort($this->jam_selesai),
            'lokasi' => $this->lokasi,
            'kategori' => $this->kategori,
            'kuota_default' => $this->kuota_default,
            'is_aktif' => $this->is_aktif,
            'deskripsi' => $this->deskripsi,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
