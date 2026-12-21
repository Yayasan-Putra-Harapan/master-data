<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Concerns\HandlesCsvImport;
use App\Http\Controllers\Controller;
use App\Http\Requests\OrangTuaRequest;
use App\Models\OrangTua;
use App\Services\MasterDataExportService;
use App\Services\MasterDataImportService;
use App\Services\OrangTuaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrangTuaController extends Controller
{
    use HandlesCsvImport;

    public function __construct(
        protected OrangTuaService $orangTuaService,
        protected MasterDataExportService $exportService,
        protected MasterDataImportService $importService
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'per_page']);
        $perPage = (int)$request->input('per_page', 10);
        $orangTua = $this->orangTuaService->getPaginated($filters, $perPage);

        return Inertia::render('OrangTua/Index', [
            'orangTua' => $orangTua,
            'filters' => $filters,
            'penghasilanOptions' => OrangTua::PENGHASILAN_OPTIONS,
        ]);
    }

    public function store(OrangTuaRequest $request): RedirectResponse
    {
        $this->orangTuaService->create($request->validated());

        return redirect()->route('orang-tua.index')->with('success', 'Data orang tua/wali berhasil ditambahkan.');
    }

    public function update(OrangTuaRequest $request, OrangTua $orangTua): RedirectResponse
    {
        $this->orangTuaService->update($orangTua, $request->validated());

        return redirect()->route('orang-tua.index')->with('success', 'Data orang tua/wali berhasil diperbarui.');
    }

    public function destroy(OrangTua $orangTua): RedirectResponse
    {
        $this->orangTuaService->delete($orangTua);

        return redirect()->route('orang-tua.index')->with('success', 'Data orang tua/wali berhasil dihapus.');
    }

    public function export(Request $request): StreamedResponse
    {
        return $this->exportService->exportOrangTua($request->all());
    }

    public function template(): StreamedResponse
    {
        return $this->exportService->templateOrangTua();
    }

    public function previewImport(Request $request): JsonResponse
    {
        return $this->previewCsvImport($request, fn ($file) => $this->importService->importOrangTua($file, true));
    }

    public function import(Request $request): RedirectResponse
    {
        return $this->executeCsvImport($request, fn ($file) => $this->importService->importOrangTua($file), 'orang-tua.index', 'orang tua/wali');
    }
}
