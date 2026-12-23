<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\KurikulumRequest;
use App\Http\Resources\KurikulumResource;
use App\Models\Kurikulum;
use App\Services\KurikulumService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class KurikulumApiController extends Controller
{
    public function __construct(protected KurikulumService $service) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->only(['search', 'is_aktif']);
        $perPage = (int) $request->input('per_page', 15);

        return KurikulumResource::collection($this->service->getPaginated($filters, $perPage));
    }

    public function store(KurikulumRequest $request): JsonResponse
    {
        $item = $this->service->create($request->validated());

        return (new KurikulumResource($item))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Kurikulum $kurikulum): KurikulumResource
    {
        return new KurikulumResource($kurikulum->load(['mataPelajaran.unit', 'ekstrakurikuler.unit'])->loadCount(['mataPelajaran', 'ekstrakurikuler', 'tahunAjaran']));
    }

    public function update(KurikulumRequest $request, Kurikulum $kurikulum): KurikulumResource
    {
        $updated = $this->service->update($kurikulum, $request->validated());

        return new KurikulumResource($updated);
    }

    public function destroy(Kurikulum $kurikulum): JsonResponse
    {
        $this->service->delete($kurikulum);

        return response()->json(['message' => 'Kurikulum deleted successfully'], 200);
    }
}
