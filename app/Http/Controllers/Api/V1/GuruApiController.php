<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\KaryawanRequest;
use App\Http\Resources\KaryawanResource;
use App\Models\Karyawan;
use App\Services\KaryawanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GuruApiController extends Controller
{
    public function __construct(protected KaryawanService $karyawanService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->only(['search', 'unit_id', 'is_aktif']);
        $filters['scope'] = 'guru';
        $perPage = (int) $request->input('per_page', 15);
        $guru = $this->karyawanService->getPaginated($filters, $perPage);

        return KaryawanResource::collection($guru);
    }

    public function store(KaryawanRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $roles = $validated['roles'] ?? [];
        if (!in_array('guru', $roles, true)) {
            array_unshift($roles, 'guru');
        }
        $roles = Karyawan::sortRolesByPriority($roles);
        $validated['role'] = Karyawan::resolvePrimaryRole($roles, 'guru') ?? 'guru';
        $validated['roles'] = $roles;

        $item = $this->karyawanService->create($validated);

        return (new KaryawanResource($item->load(['unit', 'roles'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Karyawan $guru): KaryawanResource
    {
        return new KaryawanResource($guru->load(['unit', 'roles']));
    }

    public function update(KaryawanRequest $request, Karyawan $guru): KaryawanResource
    {
        $validated = $request->validated();
        $roles = $validated['roles'] ?? [];
        if (!in_array('guru', $roles, true)) {
            array_unshift($roles, 'guru');
        }
        $roles = Karyawan::sortRolesByPriority($roles);
        $validated['role'] = Karyawan::resolvePrimaryRole($roles, 'guru') ?? 'guru';
        $validated['roles'] = $roles;

        $updated = $this->karyawanService->update($guru, $validated);

        return new KaryawanResource($updated->load(['unit', 'roles']));
    }

    public function destroy(Karyawan $guru): JsonResponse
    {
        $this->karyawanService->delete($guru);

        return response()->json(['message' => 'Guru deleted successfully'], 200);
    }
}
