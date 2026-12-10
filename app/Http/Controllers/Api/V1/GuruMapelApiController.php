<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuruMapelRequest;
use App\Http\Resources\GuruMapelResource;
use App\Models\GuruMapel;
use App\Models\Kelas;
use App\Services\GuruMapelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GuruMapelApiController extends Controller
{
    public function __construct(protected GuruMapelService $service) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->only([
            'search',
            'unit_id',
            'tahun_ajaran_id',
            'kelas_id',
            'mata_pelajaran_id',
            'guru_id',
            'is_aktif',
        ]);
        $perPage = max(1, min(100, (int) $request->input('per_page', 15)));
        $data = $this->service->getPaginated($filters, $perPage);

        return GuruMapelResource::collection($data);
    }

    public function byKelas(Request $request, Kelas $kelas): AnonymousResourceCollection
    {
        $filters = [
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            'is_aktif' => $request->input('is_aktif', true),
        ];
        $perPage = max(1, min(100, (int) $request->input('per_page', 50)));
        $data = $this->service->getPaginated($filters, $perPage);

        return GuruMapelResource::collection($data);
    }

    public function store(GuruMapelRequest $request): JsonResponse
    {
        $item = $this->service->create($request->validated());

        return (new GuruMapelResource($item->load(['kelas.unit', 'mataPelajaran', 'guru', 'tahunAjaran'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(GuruMapel $guruMapel): GuruMapelResource
    {
        return new GuruMapelResource($guruMapel->load(['kelas.unit', 'mataPelajaran', 'guru', 'tahunAjaran']));
    }

    public function update(GuruMapelRequest $request, GuruMapel $guruMapel): GuruMapelResource
    {
        $updated = $this->service->update($guruMapel, $request->validated());

        return new GuruMapelResource($updated->load(['kelas.unit', 'mataPelajaran', 'guru', 'tahunAjaran']));
    }

    public function destroy(GuruMapel $guruMapel): JsonResponse
    {
        $this->service->delete($guruMapel);

        return response()->json(['message' => 'Plotting guru mapel deleted successfully'], 200);
    }
}
