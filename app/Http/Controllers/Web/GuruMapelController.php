<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Concerns\HandlesCsvImport;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkGuruMapelRequest;
use App\Http\Requests\GuruMapelRequest;
use App\Models\GuruMapel;
use App\Models\Karyawan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\TahunAjaran;
use App\Models\Unit;
use App\Services\GuruMapelService;
use App\Services\MasterDataExportService;
use App\Services\MasterDataImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GuruMapelController extends Controller
{
    use HandlesCsvImport;
    public function __construct(
        protected GuruMapelService $service,
        protected MasterDataExportService $exportService,
        protected MasterDataImportService $importService
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $filters = $request->only([
            'search',
            'unit_id',
            'tahun_ajaran_id',
            'kelas_id',
            'mata_pelajaran_id',
            'guru_id',
            'is_aktif',
            'per_page',
        ]);

        if ($user && $user->isOperator()) {
            $filters['unit_id'] = (string) $user->unit_id;
        }

        $perPage = max(1, min(100, (int) $request->input('per_page', 10)));
        $assignments = $this->service->getPaginated($filters, $perPage);

        $unitsQuery = Unit::select('id', 'kode_unit', 'nama_unit', 'jenjang')->where('is_aktif', true);
        $kelasQuery = Kelas::with(['unit:id,kode_unit', 'tahunAjaran:id,kode,nama,semester,is_aktif'])
            ->select('id', 'kode_kelas', 'nama_kelas', 'tingkat', 'unit_id', 'tahun_ajaran_id')
            ->orderByDesc('tahun_ajaran_id')
            ->orderBy('tingkat')
            ->orderBy('nama_kelas');
        $mapelQuery = MataPelajaran::with(['unit:id,kode_unit', 'kurikulum:id,kode_kurikulum,nama_kurikulum'])
            ->select('id', 'kode_mapel', 'nama_mapel', 'unit_id', 'kelompok', 'beban_jam')
            ->orderBy('nama_mapel');
        $guruQuery = Karyawan::with('unit:id,kode_unit')
            ->select('id', 'nip', 'nama', 'unit_id')
            ->withRole('guru')
            ->where('is_aktif', true)
            ->orderBy('nama');

        if ($user && $user->isOperator()) {
            $unitsQuery->where('id', $user->unit_id);
            $kelasQuery->where('unit_id', $user->unit_id);
            $mapelQuery->where('unit_id', $user->unit_id);
            $guruQuery->where('unit_id', $user->unit_id);
        }

        return Inertia::render('GuruMapel/Index', [
            'assignments' => $assignments,
            'units' => $unitsQuery->get(),
            'tahunAjaranList' => TahunAjaran::with([
                'kurikulum:id,kode_kurikulum,nama_kurikulum',
                'unitKurikulum.kurikulum:id,kode_kurikulum,nama_kurikulum',
            ])
                ->select('id', 'kode', 'nama', 'semester', 'is_aktif', 'kurikulum_id')
                ->orderByDesc('is_aktif')
                ->orderByDesc('id')
                ->get(),
            'kelasList' => $kelasQuery->get(),
            'mapelList' => $mapelQuery->get(),
            'guruList' => $guruQuery->get(),
            'filters' => $filters,
            'isOperator' => $user?->isOperator() ?? false,
        ]);
    }

    public function store(GuruMapelRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());

        return redirect()->back()->with('success', 'Plotting guru mata pelajaran berhasil ditambahkan.');
    }

    public function bulkStore(BulkGuruMapelRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $created = $this->service->bulkAssign(
            (int) $validated['kelas_id'],
            (int) $validated['mata_pelajaran_id'],
            $validated['guru_ids'],
            array_key_exists('is_aktif', $validated) ? (bool) $validated['is_aktif'] : true,
            $validated['keterangan'] ?? null
        );

        return redirect()->back()->with('success', count($created) . ' guru pengampu berhasil di-plot pada mata pelajaran.');
    }

    public function update(GuruMapelRequest $request, GuruMapel $guruMapel): RedirectResponse
    {
        $guruMapel->load('kelas');
        abort_if(
            !$request->user()->canAccessUnit($guruMapel->kelas->unit_id),
            403,
            'Akses ditolak. Anda tidak memiliki wewenang pada data unit ini.'
        );

        $this->service->update($guruMapel, $request->validated());

        return redirect()->back()->with('success', 'Plotting guru mata pelajaran berhasil diperbarui.');
    }

    public function destroy(Request $request, GuruMapel $guruMapel): RedirectResponse
    {
        $guruMapel->load('kelas');
        abort_if(
            !$request->user()->canAccessUnit($guruMapel->kelas->unit_id),
            403,
            'Akses ditolak. Anda tidak memiliki wewenang pada data unit ini.'
        );

        $this->service->delete($guruMapel);

        return redirect()->back()->with('success', 'Plotting guru mata pelajaran berhasil dihapus.');
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $request->all();
        if ($request->user() && $request->user()->isOperator()) {
            $filters['unit_id'] = $request->user()->unit_id;
        }

        return $this->exportService->exportGuruMapel($filters);
    }

    public function template(): StreamedResponse
    {
        return $this->exportService->templateGuruMapel();
    }

    public function previewImport(Request $request): JsonResponse
    {
        $restrictedUnitId = ($request->user() && $request->user()->isOperator())
            ? (int) $request->user()->unit_id
            : null;

        return $this->previewCsvImport(
            $request,
            fn ($file) => $this->importService->importGuruMapel($file, $restrictedUnitId, true)
        );
    }

    public function import(Request $request): RedirectResponse
    {
        $restrictedUnitId = ($request->user() && $request->user()->isOperator())
            ? (int) $request->user()->unit_id
            : null;

        return $this->executeCsvImport(
            $request,
            fn ($file) => $this->importService->importGuruMapel($file, $restrictedUnitId),
            'guru-mapel.index',
            'plotting guru mapel'
        );
    }
}
