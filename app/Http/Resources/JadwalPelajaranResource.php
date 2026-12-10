<?php

namespace App\Http\Resources;

use App\Models\JadwalPelajaran;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JadwalPelajaranResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kelas_id' => $this->kelas_id,
            'kelas' => new KelasResource($this->whenLoaded('kelas')),
            'tahun_ajaran_id' => $this->tahun_ajaran_id,
            'tahun_ajaran' => new TahunAjaranResource($this->whenLoaded('tahunAjaran')),
            'mata_pelajaran_id' => $this->mata_pelajaran_id,
            'mata_pelajaran' => new MataPelajaranResource($this->whenLoaded('mataPelajaran')),
            'guru_id' => $this->guru_id,
            'guru' => new KaryawanResource($this->whenLoaded('guru')),
            'guru_mapel_id' => $this->guru_mapel_id,
            'ruang_id' => $this->ruang_id,
            'ruang' => new RuangResource($this->whenLoaded('ruang')),
            'hari' => $this->hari,
            'hari_label' => JadwalPelajaran::HARI_LABELS[$this->hari] ?? ucfirst((string) $this->hari),
            'jam_ke' => $this->jam_ke,
            'jam_mulai' => JadwalPelajaran::formatTimeShort($this->jam_mulai),
            'jam_selesai' => JadwalPelajaran::formatTimeShort($this->jam_selesai),
            'is_aktif' => (bool) $this->is_aktif,
            'keterangan' => $this->keterangan,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
