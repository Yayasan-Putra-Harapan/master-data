<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Concerns\HandlesCsvImport;
use App\Http\Controllers\Controller;
use App\Http\Requests\VendorRequest;
use App\Models\Vendor;
use App\Services\MasterDataExportService;
use App\Services\MasterDataImportService;
use App\Services\VendorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VendorController extends Controller
{
    use HandlesCsvImport;
    public function __construct(
        protected VendorService $service,
        protected MasterDataExportService $exportService,
        protected MasterDataImportService $importService
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'kategori', 'status', 'per_page']);
        $perPage = (int)$request->input('per_page', 10);
        $vendors = $this->service->getPaginated($filters, $perPage);

        return Inertia::render('Vendor/Index', [
            'vendors' => $vendors,
            'filters' => $filters,
        ]);
    }

    public function store(VendorRequest $request): RedirectResponse
    {
        $this->service->create($request->validatedPayload());

        return redirect()->route('vendor.index')->with('success', 'Data mitra/vendor berhasil ditambahkan.');
    }

    public function update(VendorRequest $request, Vendor $vendor): RedirectResponse
    {
        $this->service->update($vendor, $request->validatedPayload(true));

        return redirect()->route('vendor.index')->with('success', 'Data mitra/vendor berhasil diperbarui.');
    }

    public function destroy(Vendor $vendor): RedirectResponse
    {
        $this->service->delete($vendor);

        return redirect()->route('vendor.index')->with('success', 'Data mitra/vendor berhasil dihapus.');
    }

    public function export(Request $request): StreamedResponse
    {
        return $this->exportService->exportVendor($request->all());
    }

    public function template(): StreamedResponse
    {
        return $this->exportService->templateVendor();
    }

    public function previewImport(Request $request): JsonResponse
    {
        return $this->previewCsvImport($request, fn ($file) => $this->importService->importVendor($file, true));
    }

    public function import(Request $request): RedirectResponse
    {
        return $this->executeCsvImport($request, fn ($file) => $this->importService->importVendor($file), 'vendor.index', 'mitra vendor');
    }
}
