<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Concerns\HandlesCsvImport;
use App\Http\Controllers\Controller;
use App\Http\Requests\EkstrakurikulerRequest;
use App\Models\Ekstrakurikuler;
use App\Models\Unit;
use App\Services\EkstrakurikulerService;
use App\Services\MasterDataExportService;
use App\Services\MasterDataImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EkstrakurikulerController extends Controller
{
    use HandlesCsvImport;
    public function __construct(
        protected EkstrakurikulerService $service,
        protected MasterDataExportService $exportService,
        protected MasterDataImportService $importService
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $filters = $request->only(['search', 'unit_id', 'kategori', 'is_aktif', 'per_page']);

        if ($user && $user->isOperator()) {
            $filters['unit_id'] = (string) $user->unit_id;
        }

        $perPage = (int) $request->input('per_page', 10);
        $ekstrakurikuler = $this->service->getPaginated($filters, $perPage);

        $unitsQuery = Unit::select('id', 'kode_unit', 'nama_unit')->where('is_aktif', true);
        if ($user && $user->isOperator()) {
            $unitsQuery->where('id', $user->unit_id);
        }
        $units = $unitsQuery->get();

        return Inertia::render('Ekstrakurikuler/Index', [
            'ekstrakurikuler' => $ekstrakurikuler,
            'units' => $units,
            'filters' => $filters,
            'isOperator' => $user?->isOperator() ?? false,
        ]);
    }

    public function store(EkstrakurikulerRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        if ($request->user() && $request->user()->isOperator()) {
            $validated['unit_id'] = $request->user()->unit_id;
        }

        $this->service->create($validated);

        return redirect()->route('ekstrakurikuler.index')->with('success', 'Data ekstrakurikuler berhasil ditambahkan.');
    }

    public function update(EkstrakurikulerRequest $request, Ekstrakurikuler $ekstrakurikuler): RedirectResponse
    {
        abort_if(!$request->user()->canAccessUnit($ekstrakurikuler->unit_id), 403, 'Akses ditolak. Anda tidak memiliki wewenang pada data unit ini.');

        $validated = $request->validated();
        if ($request->user() && $request->user()->isOperator()) {
            $validated['unit_id'] = $request->user()->unit_id;
        }

        $this->service->update($ekstrakurikuler, $validated);

        return redirect()->route('ekstrakurikuler.index')->with('success', 'Data ekstrakurikuler berhasil diperbarui.');
    }

    public function destroy(Request $request, Ekstrakurikuler $ekstrakurikuler): RedirectResponse
    {
        abort_if(!$request->user()->canAccessUnit($ekstrakurikuler->unit_id), 403, 'Akses ditolak. Anda tidak memiliki wewenang pada data unit ini.');

        $this->service->delete($ekstrakurikuler);

        return redirect()->route('ekstrakurikuler.index')->with('success', 'Data ekstrakurikuler berhasil dihapus.');
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $request->all();
        if ($request->user() && $request->user()->isOperator()) {
            $filters['unit_id'] = $request->user()->unit_id;
        }

        return $this->exportService->exportEkstrakurikuler($filters);
    }

    public function template(): StreamedResponse
    {
        return $this->exportService->templateEkstrakurikuler();
    }

    public function previewImport(Request $request): JsonResponse
    {
        return $this->previewCsvImport($request, fn ($file) => $this->importService->importEkstrakurikuler($file, true));
    }

    public function import(Request $request): RedirectResponse
    {
        return $this->executeCsvImport($request, fn ($file) => $this->importService->importEkstrakurikuler($file), 'ekstrakurikuler.index', 'ekstrakurikuler');
    }
}
