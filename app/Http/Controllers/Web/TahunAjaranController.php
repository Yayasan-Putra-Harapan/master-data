<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\TahunAjaranRequest;
use App\Models\Kurikulum;
use App\Models\TahunAjaran;
use App\Models\Unit;
use App\Services\TahunAjaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TahunAjaranController extends Controller
{
    public function __construct(protected TahunAjaranService $service) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'semester', 'kurikulum_id', 'is_aktif']);
        $tahunAjaran = $this->service->getPaginated($filters, 10);

        return Inertia::render('TahunAjaran/Index', [
            'tahunAjaran' => $tahunAjaran,
            'kurikulumList' => Kurikulum::withCount('mataPelajaran')
                ->where('is_aktif', true)
                ->orderBy('nama_kurikulum')
                ->get(['id', 'kode_kurikulum', 'nama_kurikulum', 'is_aktif']),
            'units' => Unit::where('is_aktif', true)
                ->orderBy('id')
                ->get(['id', 'kode_unit', 'nama_unit', 'jenjang']),
            'filters' => $filters,
        ]);
    }

    public function store(TahunAjaranRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());

        return redirect()->route('tahun-ajaran.index')->with('success', 'Tahun ajaran berhasil ditambahkan.');
    }

    public function update(TahunAjaranRequest $request, TahunAjaran $tahunAjaran): RedirectResponse
    {
        $this->service->update($tahunAjaran, $request->validated());

        return redirect()->route('tahun-ajaran.index')->with('success', 'Tahun ajaran berhasil diperbarui.');
    }

    public function destroy(TahunAjaran $tahunAjaran): RedirectResponse
    {
        $this->service->delete($tahunAjaran);

        return redirect()->route('tahun-ajaran.index')->with('success', 'Tahun ajaran berhasil dihapus.');
    }
}
