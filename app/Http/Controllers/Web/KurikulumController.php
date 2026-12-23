<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\KurikulumRequest;
use App\Models\Ekstrakurikuler;
use App\Models\Kurikulum;
use App\Models\MataPelajaran;
use App\Models\Unit;
use App\Services\KurikulumService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KurikulumController extends Controller
{
    public function __construct(protected KurikulumService $service) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isOperator = $user && $user->isOperator();
        $operatorUnitId = $isOperator ? (int) $user->unit_id : null;

        $filters = $request->only(['search', 'is_aktif', 'per_page']);
        $perPage = (int) $request->input('per_page', 10);

        $kurikulum = $this->service->getPaginated($filters, $perPage, $operatorUnitId);

        $unitsQuery = Unit::select('id', 'kode_unit', 'nama_unit', 'jenjang')->where('is_aktif', true)->orderBy('id');
        $mapelQuery = MataPelajaran::with('unit:id,kode_unit,nama_unit')
            ->select('id', 'kode_mapel', 'nama_mapel', 'unit_id', 'kelompok', 'beban_jam')
            ->orderBy('unit_id')
            ->orderBy('nama_mapel');
        $ekskulQuery = Ekstrakurikuler::with('unit:id,kode_unit,nama_unit')
            ->select('id', 'kode_ekskul', 'nama_ekskul', 'unit_id', 'kategori', 'is_aktif')
            ->orderBy('unit_id')
            ->orderBy('nama_ekskul');

        if ($operatorUnitId) {
            $unitsQuery->where('id', $operatorUnitId);
            $mapelQuery->where('unit_id', $operatorUnitId);
            $ekskulQuery->where('unit_id', $operatorUnitId);
        }

        return Inertia::render('Kurikulum/Index', [
            'kurikulum' => $kurikulum,
            'units' => $unitsQuery->get(),
            'mapelList' => $mapelQuery->get(),
            'ekskulList' => $ekskulQuery->get(),
            'filters' => $filters,
            'isOperator' => $isOperator,
        ]);
    }

    public function store(KurikulumRequest $request): RedirectResponse
    {
        abort_if(
            $request->user() && ! $request->user()->isSuperadmin(),
            403,
            'Hanya Superadmin Yayasan yang dapat menambahkan paket kurikulum baru.'
        );

        $this->service->create($request->validated());

        return redirect()->route('kurikulum.index')->with('success', 'Kurikulum berhasil ditambahkan.');
    }

    public function update(KurikulumRequest $request, Kurikulum $kurikulum): RedirectResponse
    {
        $user = $request->user();
        $operatorUnitId = ($user && $user->isOperator()) ? (int) $user->unit_id : null;

        $payload = $request->validated();
        if ($operatorUnitId !== null) {
            // Operator hanya dapat memilih/melepas mapel & ekskul unitnya pada kurikulum yang sudah ada.
            $allowedKeys = [];
            if (array_key_exists('mata_pelajaran_ids', $payload)) {
                $allowedKeys['mata_pelajaran_ids'] = $payload['mata_pelajaran_ids'] ?? [];
            }
            if (array_key_exists('ekstrakurikuler_items', $payload)) {
                $allowedKeys['ekstrakurikuler_items'] = $payload['ekstrakurikuler_items'] ?? [];
            } elseif (array_key_exists('ekstrakurikuler_ids', $payload)) {
                $allowedKeys['ekstrakurikuler_ids'] = $payload['ekstrakurikuler_ids'] ?? [];
            }
            $payload = $allowedKeys;
        }

        $this->service->update($kurikulum, $payload, $operatorUnitId);

        return redirect()->route('kurikulum.index')->with('success', 'Kurikulum berhasil diperbarui.');
    }

    public function syncMapel(Request $request, Kurikulum $kurikulum): RedirectResponse
    {
        $user = $request->user();
        abort_if(
            $user && ! ($user->isSuperadmin() || $user->isOperator()),
            403,
            'Akses ditolak.'
        );

        $validated = $request->validate([
            'mata_pelajaran_ids' => ['nullable', 'array'],
            'mata_pelajaran_ids.*' => ['integer', \Illuminate\Validation\Rule::exists('mata_pelajaran', 'id')->whereNull('deleted_at')],
        ]);

        $operatorUnitId = ($user && $user->isOperator()) ? (int) $user->unit_id : null;
        $this->service->update($kurikulum, [
            'mata_pelajaran_ids' => $validated['mata_pelajaran_ids'] ?? [],
        ], $operatorUnitId);

        return redirect()->route('kurikulum.index')->with('success', 'Pemetaan mata pelajaran kurikulum berhasil diperbarui.');
    }

    public function syncEkskul(Request $request, Kurikulum $kurikulum): RedirectResponse
    {
        $user = $request->user();
        abort_if(
            $user && ! ($user->isSuperadmin() || $user->isOperator()),
            403,
            'Akses ditolak.'
        );

        $validated = $request->validate([
            'ekstrakurikuler_items' => ['nullable', 'array'],
            'ekstrakurikuler_items.*.id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('ekstrakurikuler', 'id')->whereNull('deleted_at')],
            'ekstrakurikuler_items.*.is_wajib' => ['boolean'],
        ]);

        $operatorUnitId = ($user && $user->isOperator()) ? (int) $user->unit_id : null;
        $this->service->update($kurikulum, [
            'ekstrakurikuler_items' => $validated['ekstrakurikuler_items'] ?? [],
        ], $operatorUnitId);

        return redirect()->route('kurikulum.index')->with('success', 'Pemetaan ekstrakurikuler kurikulum berhasil diperbarui.');
    }

    public function destroy(Request $request, Kurikulum $kurikulum): RedirectResponse
    {
        abort_if(
            $request->user() && ! $request->user()->isSuperadmin(),
            403,
            'Hanya Superadmin Yayasan yang dapat menghapus kurikulum.'
        );

        $this->service->delete($kurikulum);

        return redirect()->route('kurikulum.index')->with('success', 'Kurikulum berhasil dihapus.');
    }
}
