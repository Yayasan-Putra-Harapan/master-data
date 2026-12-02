<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EkstrakurikulerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode_ekskul' => $this->kode_ekskul,
            'nama_ekskul' => $this->nama_ekskul,
            'unit_id' => $this->unit_id,
            'unit' => new UnitResource($this->whenLoaded('unit')),
            'kategori' => $this->kategori,
            'kuota_default' => $this->kuota_default,
            'is_aktif' => $this->is_aktif,
            'deskripsi' => $this->deskripsi,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
