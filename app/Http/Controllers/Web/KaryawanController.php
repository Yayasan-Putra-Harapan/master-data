<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Concerns\HandlesCsvImport;
use App\Http\Controllers\Controller;
use App\Http\Requests\KaryawanRequest;
use App\Models\Karyawan;
use App\Models\Unit;
use App\Services\KaryawanService;
use App\Services\MasterDataExportService;
use App\Services\MasterDataImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KaryawanController extends Controller
{
    use HandlesCsvImport;
    public function __construct(
        protected KaryawanService $karyawanService,
        protected MasterDataExportService $exportService,
        protected MasterDataImportService $importService
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $filters = $request->only(['search', 'unit_id', 'role', 'is_aktif', 'per_page']);
        $filters['scope'] = 'karyawan';

        if ($user && $user->isOperator()) {
            $filters['unit_id'] = (string) $user->unit_id;
        }

        $perPage = (int)$request->input('per_page', 10);
        $karyawan = $this->karyawanService->getPaginated($filters, $perPage);

        $unitsQuery = Unit::select('id', 'kode_unit', 'nama_unit')->where('is_aktif', true);
        if ($user && $user->isOperator()) {
            $unitsQuery->where('id', $user->unit_id);
        }
        $units = $unitsQuery->get();

        return Inertia::render('Karyawan/Index', [
            'karyawan' => $karyawan,
            'units' => $units,
            'filters' => $filters,
            'isOperator' => $user?->isOperator() ?? false,
        ]);
    }

    public function store(KaryawanRequest $request): RedirectResponse
    {
        $validated = $request->safe()->except(['foto', 'hapus_foto']);
        if ($request->user() && $request->user()->isOperator()) {
            $validated['unit_id'] = $request->user()->unit_id;
        }

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto');
        }

        $this->karyawanService->create($validated);

        return redirect()->route('karyawan.index')->with('success', 'Data karyawan/guru berhasil ditambahkan.');
    }

    public function update(KaryawanRequest $request, Karyawan $karyawan): RedirectResponse
    {
        abort_if(!$request->user()->canAccessUnit($karyawan->unit_id), 403, 'Akses ditolak. Anda tidak memiliki wewenang pada data unit ini.');

        $validated = $request->safe()->except(['foto', 'hapus_foto']);
        if ($request->user() && $request->user()->isOperator()) {
            $validated['unit_id'] = $request->user()->unit_id;
        }

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto');
        } elseif ($request->boolean('hapus_foto')) {
            $validated['foto'] = null;
        }

        $this->karyawanService->update($karyawan, $validated);

        return redirect()->route('karyawan.index')->with('success', 'Data karyawan/guru berhasil diperbarui.');
    }

    public function destroy(Request $request, Karyawan $karyawan): RedirectResponse
    {
        abort_if(!$request->user()->canAccessUnit($karyawan->unit_id), 403, 'Akses ditolak. Anda tidak memiliki wewenang pada data unit ini.');

        $this->karyawanService->delete($karyawan);

        return redirect()->route('karyawan.index')->with('success', 'Data karyawan/guru berhasil dihapus.');
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $request->all();
        $filters['scope'] = 'karyawan';
        if ($request->user() && $request->user()->isOperator()) {
            $filters['unit_id'] = $request->user()->unit_id;
        }

        return $this->exportService->exportKaryawan($filters);
    }

    public function template(): StreamedResponse
    {
        return $this->exportService->templateKaryawan();
    }

    public function previewImport(Request $request): JsonResponse
    {
        return $this->previewCsvImport($request, fn ($file) => $this->importService->importKaryawan($file, false, true));
    }

    public function import(Request $request): RedirectResponse
    {
        return $this->executeCsvImport($request, fn ($file) => $this->importService->importKaryawan($file), 'karyawan.index', 'pegawai/guru');
    }

    public function cetak(Request $request, Karyawan $karyawan): Response
    {
        abort_if(!$request->user()->canAccessUnit($karyawan->unit_id), 403, 'Akses ditolak. Anda tidak memiliki wewenang pada data unit ini.');

        $karyawan->load(['unit', 'roles']);

        return Inertia::render('Karyawan/Cetak', [
            'karyawan' => $karyawan,
        ]);
    }
}
