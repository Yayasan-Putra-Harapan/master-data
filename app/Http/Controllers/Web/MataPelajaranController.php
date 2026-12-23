<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Concerns\HandlesCsvImport;
use App\Http\Controllers\Controller;
use App\Http\Requests\MataPelajaranRequest;
use App\Models\Kurikulum;
use App\Models\MataPelajaran;
use App\Models\Unit;
use App\Services\MasterDataExportService;
use App\Services\MasterDataImportService;
use App\Services\MataPelajaranService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MataPelajaranController extends Controller
{
    use HandlesCsvImport;
    public function __construct(
        protected MataPelajaranService $service,
        protected MasterDataExportService $exportService,
        protected MasterDataImportService $importService
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $filters = $request->only(['search', 'unit_id', 'kelompok', 'kurikulum_id', 'per_page']);

        if ($user && $user->isOperator()) {
            $filters['unit_id'] = (string) $user->unit_id;
        }

        $perPage = (int)$request->input('per_page', 10);
        $mataPelajaran = $this->service->getPaginated($filters, $perPage);

        $unitsQuery = Unit::select('id', 'kode_unit', 'nama_unit')->where('is_aktif', true);
        if ($user && $user->isOperator()) {
            $unitsQuery->where('id', $user->unit_id);
        }
        $units = $unitsQuery->get();

        return Inertia::render('MataPelajaran/Index', [
            'mataPelajaran' => $mataPelajaran,
            'units' => $units,
            'kurikulumList' => Kurikulum::where('is_aktif', true)
                ->orderBy('nama_kurikulum')
                ->get(['id', 'kode_kurikulum', 'nama_kurikulum', 'is_aktif']),
            'filters' => $filters,
            'isOperator' => $user?->isOperator() ?? false,
        ]);
    }

    public function store(MataPelajaranRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        if ($request->user() && $request->user()->isOperator()) {
            $validated['unit_id'] = $request->user()->unit_id;
        }

        $this->service->create($validated);

        return redirect()->route('mata-pelajaran.index')->with('success', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function update(MataPelajaranRequest $request, MataPelajaran $mataPelajaran): RedirectResponse
    {
        abort_if(!$request->user()->canAccessUnit($mataPelajaran->unit_id), 403, 'Akses ditolak. Anda tidak memiliki wewenang pada data unit ini.');

        $validated = $request->validated();
        if ($request->user() && $request->user()->isOperator()) {
            $validated['unit_id'] = $request->user()->unit_id;
        }

        $this->service->update($mataPelajaran, $validated);

        return redirect()->route('mata-pelajaran.index')->with('success', 'Mata pelajaran berhasil diperbarui.');
    }

    public function destroy(Request $request, MataPelajaran $mataPelajaran): RedirectResponse
    {
        abort_if(!$request->user()->canAccessUnit($mataPelajaran->unit_id), 403, 'Akses ditolak. Anda tidak memiliki wewenang pada data unit ini.');

        $this->service->delete($mataPelajaran);

        return redirect()->route('mata-pelajaran.index')->with('success', 'Mata pelajaran berhasil dihapus.');
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $request->all();
        if ($request->user() && $request->user()->isOperator()) {
            $filters['unit_id'] = $request->user()->unit_id;
        }

        return $this->exportService->exportMataPelajaran($filters);
    }

    public function template(): StreamedResponse
    {
        return $this->exportService->templateMataPelajaran();
    }

    public function previewImport(Request $request): JsonResponse
    {
        return $this->previewCsvImport($request, fn ($file) => $this->importService->importMataPelajaran($file, true));
    }

    public function import(Request $request): RedirectResponse
    {
        return $this->executeCsvImport($request, fn ($file) => $this->importService->importMataPelajaran($file), 'mata-pelajaran.index', 'mata pelajaran');
    }
}
