<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\AlumniRequest;
use App\Models\Alumni;
use App\Models\OrangTua;
use App\Models\Unit;
use App\Services\AlumniService;
use App\Services\MasterDataExportService;
use App\Services\MasterDataImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AlumniController extends Controller
{
    public function __construct(
        protected AlumniService $alumniService,
        protected MasterDataExportService $exportService,
        protected MasterDataImportService $importService
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $filters = $request->only(['search', 'unit_id', 'jenjang_lulus', 'tahun_lulus', 'status_siswa', 'latest_only', 'per_page']);

        if ($user && $user->isOperator()) {
            $filters['unit_id'] = (string) $user->unit_id;
        }

        $perPage = (int) $request->input('per_page', 10);
        $alumni = $this->alumniService->getPaginated($filters, $perPage);

        $unitsQuery = Unit::select('id', 'kode_unit', 'nama_unit', 'jenjang')->where('is_aktif', true);
        if ($user && $user->isOperator()) {
            $unitsQuery->where('id', $user->unit_id);
        }
        $units = $unitsQuery->get();

        $tahunLulusOptions = $this->alumniService->getDistinctTahunLulus(
            $user && $user->isOperator() ? (int) $user->unit_id : null
        );
        $orangTuaList = OrangTua::select('id', 'nama_ayah', 'nama_ibu', 'nama_wali', 'telepon')->get();
        $siswaOptions = $this->alumniService->getSiswaOptions(null, 50);

        return Inertia::render('Alumni/Index', [
            'alumni' => $alumni,
            'units' => $units,
            'jenjangOptions' => Unit::JENJANG_SHORT_LABELS,
            'tahunLulusOptions' => $tahunLulusOptions,
            'orangTuaList' => $orangTuaList,
            'siswaOptions' => $siswaOptions,
            'filters' => $filters,
            'isOperator' => $user?->isOperator() ?? false,
        ]);
    }

    public function siswaOptions(Request $request): JsonResponse
    {
        $search = $request->string('search')->value() ?: null;

        return response()->json([
            'data' => $this->alumniService->getSiswaOptions($search, 50),
        ]);
    }

    public function store(AlumniRequest $request): RedirectResponse
    {
        $validated = $request->safe()->except(['foto', 'hapus_foto']);
        if ($request->user() && $request->user()->isOperator()) {
            $validated['unit_id'] = $request->user()->unit_id;
        }

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto');
        }

        $this->alumniService->create($validated);

        return redirect()->route('alumni.index')->with('success', 'Data alumni berhasil ditambahkan.');
    }

    public function update(AlumniRequest $request, Alumni $alumni): RedirectResponse
    {
        abort_if(! $request->user()->canAccessUnit($alumni->unit_id), 403, 'Akses ditolak. Anda tidak memiliki wewenang pada data unit ini.');

        $validated = $request->safe()->except(['foto', 'hapus_foto']);
        if ($request->user() && $request->user()->isOperator()) {
            $validated['unit_id'] = $request->user()->unit_id;
        }

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto');
        } elseif ($request->boolean('hapus_foto')) {
            $validated['hapus_foto'] = true;
        }

        $this->alumniService->update($alumni, $validated);

        return redirect()->route('alumni.index')->with('success', 'Data alumni berhasil diperbarui.');
    }

    public function destroy(Request $request, Alumni $alumni): RedirectResponse
    {
        abort_if(! $request->user()->canAccessUnit($alumni->unit_id), 403, 'Akses ditolak. Anda tidak memiliki wewenang pada data unit ini.');

        $this->alumniService->delete($alumni);

        return redirect()->route('alumni.index')->with('success', 'Data alumni berhasil dihapus.');
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $request->all();
        if ($request->user() && $request->user()->isOperator()) {
            $filters['unit_id'] = $request->user()->unit_id;
        }

        return $this->exportService->exportAlumni($filters);
    }

    public function template(): StreamedResponse
    {
        return $this->exportService->templateAlumni();
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ], [
            'file.required' => 'Pilih berkas CSV terlebih dahulu.',
            'file.mimes' => 'Format berkas harus berupa .csv',
        ]);

        $restrictedUnitId = $request->user() && $request->user()->isOperator()
            ? (int) $request->user()->unit_id
            : null;

        $res = $this->importService->importAlumni($request->file('file'), $restrictedUnitId);

        if (! $res['success']) {
            return redirect()->route('alumni.index')->with('error', $res['message']);
        }

        $msg = "Impor selesai: {$res['imported']} data alumni berhasil ditambahkan.";
        if (! empty($res['errors'])) {
            $msg .= ' Namun, '.count($res['errors']).' baris dilewati karena validasi.';
        }

        return redirect()->route('alumni.index')->with('success', $msg);
    }
}
