<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\EkstrakurikulerRequest;
use App\Http\Resources\EkstrakurikulerResource;
use App\Models\Ekstrakurikuler;
use App\Services\EkstrakurikulerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EkstrakurikulerApiController extends Controller
{
    public function __construct(protected EkstrakurikulerService $service) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->only(['search', 'unit_id', 'kurikulum_id', 'tahun_ajaran_id', 'pembina_id', 'hari', 'kategori', 'is_aktif']);
        $perPage = (int) $request->input('per_page', 15);
        $data = $this->service->getPaginated($filters, $perPage);

        return EkstrakurikulerResource::collection($data);
    }

    public function store(EkstrakurikulerRequest $request): JsonResponse
    {
        $item = $this->service->create($request->validated());

        return (new EkstrakurikulerResource($item->load(['unit', 'kurikulum', 'pembina', 'ruang.bangunan'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Ekstrakurikuler $ekstrakurikuler): EkstrakurikulerResource
    {
        return new EkstrakurikulerResource($ekstrakurikuler->load(['unit', 'kurikulum', 'pembina', 'ruang.bangunan']));
    }

    public function update(EkstrakurikulerRequest $request, Ekstrakurikuler $ekstrakurikuler): EkstrakurikulerResource
    {
        $updated = $this->service->update($ekstrakurikuler, $request->validated());

        return new EkstrakurikulerResource($updated->load(['unit', 'kurikulum', 'pembina', 'ruang.bangunan']));
    }

    public function destroy(Ekstrakurikuler $ekstrakurikuler): JsonResponse
    {
        $this->service->delete($ekstrakurikuler);

        return response()->json(['message' => 'Ekstrakurikuler deleted successfully'], 200);
    }
}
