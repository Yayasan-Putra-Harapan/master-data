<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KurikulumResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode_kurikulum' => $this->kode_kurikulum,
            'nama_kurikulum' => $this->nama_kurikulum,
            'deskripsi' => $this->deskripsi,
            'is_aktif' => (bool) $this->is_aktif,
            'mata_pelajaran_count' => $this->whenCounted('mataPelajaran'),
            'ekstrakurikuler_count' => $this->whenCounted('ekstrakurikuler'),
            'tahun_ajaran_count' => $this->whenCounted('tahunAjaran'),
            'mata_pelajaran' => MataPelajaranResource::collection($this->whenLoaded('mataPelajaran')),
            'ekstrakurikuler' => $this->whenLoaded('ekstrakurikuler', fn () => $this->ekstrakurikuler->map(fn ($e) => [
                'id' => $e->id,
                'kode_ekskul' => $e->kode_ekskul,
                'nama_ekskul' => $e->nama_ekskul,
                'unit_id' => $e->unit_id,
                'kategori' => $e->kategori,
                'is_wajib' => (bool) ($e->pivot->is_wajib ?? ($e->kategori === 'wajib')),
            ])->values()->all()),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
