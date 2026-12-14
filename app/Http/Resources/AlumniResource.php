<?php

namespace App\Http\Resources;

use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AlumniResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'siswa_id' => $this->siswa_id,
            'unit_id' => $this->unit_id,
            'unit' => new UnitResource($this->whenLoaded('unit')),
            'jenjang_lulus' => $this->jenjang_lulus,
            'jenjang_lulus_label' => Unit::formatJenjangLabel($this->jenjang_lulus),
            'tahun_lulus' => $this->tahun_lulus,
            'catatan' => $this->catatan,
            'siswa' => new SiswaResource($this->whenLoaded('siswa')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
