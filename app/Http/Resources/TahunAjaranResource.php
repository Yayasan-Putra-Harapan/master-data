<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TahunAjaranResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode' => $this->kode,
            'nama' => $this->nama,
            'semester' => $this->semester,
            'kurikulum_id' => $this->kurikulum_id,
            'kurikulum' => new KurikulumResource($this->whenLoaded('kurikulum')),
            'unit_kurikulum' => $this->whenLoaded('unitKurikulum', fn () => $this->unitKurikulum->map(fn ($ov) => [
                'unit_id' => $ov->unit_id,
                'kode_unit' => $ov->unit?->kode_unit,
                'nama_unit' => $ov->unit?->nama_unit,
                'kurikulum_id' => $ov->kurikulum_id,
                'kode_kurikulum' => $ov->kurikulum?->kode_kurikulum,
                'nama_kurikulum' => $ov->kurikulum?->nama_kurikulum,
            ])->values()->all()),
            'tanggal_mulai' => $this->tanggal_mulai?->format('Y-m-d'),
            'tanggal_selesai' => $this->tanggal_selesai?->format('Y-m-d'),
            'is_aktif' => (bool)$this->is_aktif,
            'total_kelas' => $this->whenCounted('kelas'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
