<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AlumniRequest;
use App\Http\Resources\AlumniResource;
use App\Models\Alumni;
use App\Services\AlumniService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AlumniApiController extends Controller
{
    public function __construct(protected AlumniService $alumniService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        abort_if(! $user || ! $user->canAccessPortal(), 403, 'Akses ditolak.');

        $filters = $request->only([
            'search',
            'unit_id',
            'jenjang_lulus',
            'tahun_lulus',
            'status_siswa',
            'latest_only',
        ]);

        if (! $user->hasGlobalUnitScope()) {
            $filters['unit_id'] = (string) $user->unit_id;
        }

        $perPage = (int) $request->input('per_page', 15);
        $alumni = $this->alumniService->getPaginated($filters, $perPage);

        return AlumniResource::collection($alumni);
    }

    public function store(AlumniRequest $request): JsonResponse
    {
        $validated = $request->safe()->except(['hapus_foto']);
        if ($request->user() && $request->user()->isOperator()) {
            $validated['unit_id'] = $request->user()->unit_id;
        }

        $item = $this->alumniService->create($validated);

        return (new AlumniResource($item->load(['unit', 'siswa.unit', 'siswa.orangTua', 'siswa.latestAlumni.unit'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Alumni $alumni): AlumniResource
    {
        $user = $request->user();
        abort_if(! $user || ! $user->canAccessPortal() || ! $user->canAccessUnit($alumni->unit_id), 403, 'Akses ditolak.');

        return new AlumniResource($alumni->load(['unit', 'siswa.unit', 'siswa.orangTua', 'siswa.latestAlumni.unit']));
    }

    public function update(AlumniRequest $request, Alumni $alumni): AlumniResource
    {
        $validated = $request->safe()->except(['foto', 'hapus_foto']);
        if ($request->user() && $request->user()->isOperator()) {
            $validated['unit_id'] = $request->user()->unit_id;
        }

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto');
        } elseif ($request->boolean('hapus_foto')) {
            $validated['hapus_foto'] = true;
        }

        $updated = $this->alumniService->update($alumni, $validated);

        return new AlumniResource($updated->load(['unit', 'siswa.unit', 'siswa.orangTua', 'siswa.latestAlumni.unit']));
    }

    public function destroy(Request $request, Alumni $alumni): JsonResponse
    {
        $user = $request->user();
        abort_if(! $user || ! $user->canAccessBackoffice() || ! $user->canAccessUnit($alumni->unit_id), 403, 'Akses ditolak.');

        $this->alumniService->delete($alumni);

        return response()->json(['message' => 'Alumni deleted successfully'], 200);
    }
}
