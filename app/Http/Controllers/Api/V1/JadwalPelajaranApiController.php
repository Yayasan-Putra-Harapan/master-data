<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\JadwalPelajaranRequest;
use App\Http\Resources\JadwalPelajaranResource;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Services\JadwalPelajaranService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class JadwalPelajaranApiController extends Controller
{
    public function __construct(protected JadwalPelajaranService $service) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->only([
            'search',
            'unit_id',
            'tahun_ajaran_id',
            'kelas_id',
            'guru_id',
            'mata_pelajaran_id',
            'ruang_id',
            'hari',
            'is_aktif',
        ]);
        $perPage = max(1, min(100, (int) $request->input('per_page', 15)));
        $data = $this->service->getPaginated($filters, $perPage);

        return JadwalPelajaranResource::collection($data);
    }

    public function byKelas(Request $request, Kelas $kelas): AnonymousResourceCollection
    {
        $filters = [
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            'hari' => $request->input('hari'),
            'is_aktif' => $request->input('is_aktif', true),
        ];
        $perPage = max(1, min(100, (int) $request->input('per_page', 100)));
        $data = $this->service->getPaginated($filters, $perPage);

        return JadwalPelajaranResource::collection($data);
    }

    public function store(JadwalPelajaranRequest $request): JsonResponse
    {
        $item = $this->service->create($request->validated());

        return (new JadwalPelajaranResource($item->load(['kelas.unit', 'mataPelajaran', 'guru', 'ruang', 'tahunAjaran'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(JadwalPelajaran $jadwalPelajaran): JadwalPelajaranResource
    {
        return new JadwalPelajaranResource($jadwalPelajaran->load(['kelas.unit', 'mataPelajaran', 'guru', 'ruang', 'tahunAjaran']));
    }

    public function update(JadwalPelajaranRequest $request, JadwalPelajaran $jadwalPelajaran): JadwalPelajaranResource
    {
        $updated = $this->service->update($jadwalPelajaran, $request->validated());

        return new JadwalPelajaranResource($updated->load(['kelas.unit', 'mataPelajaran', 'guru', 'ruang', 'tahunAjaran']));
    }

    public function destroy(JadwalPelajaran $jadwalPelajaran): JsonResponse
    {
        $this->service->delete($jadwalPelajaran);

        return response()->json(['message' => 'Jadwal pelajaran deleted successfully'], 200);
    }
}
