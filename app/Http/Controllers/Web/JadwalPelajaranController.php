<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\JadwalPelajaranRequest;
use App\Models\GuruMapel;
use App\Models\JadwalPelajaran;
use App\Models\Karyawan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Ruang;
use App\Models\TahunAjaran;
use App\Models\Unit;
use App\Services\JadwalPelajaranService;
use App\Services\MasterDataExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JadwalPelajaranController extends Controller
{
    public function __construct(
        protected JadwalPelajaranService $service,
        protected MasterDataExportService $exportService
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $filters = $request->only([
            'search',
            'unit_id',
            'tahun_ajaran_id',
            'kelas_id',
            'guru_id',
            'ruang_id',
            'hari',
            'is_aktif',
            'per_page',
            'view',
        ]);

        if ($user && $user->isOperator()) {
            $filters['unit_id'] = (string) $user->unit_id;
        }

        $perPage = max(1, min(100, (int) $request->input('per_page', 15)));
        $jadwal = $this->service->getPaginated($filters, $perPage);
        $weeklyJadwal = $this->service->getFilteredList($filters)->take(200)->values();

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
        $ruangQuery = Ruang::with(['bangunan:id,unit_id,nama_bangunan', 'bangunan.unit:id,kode_unit'])
            ->select('id', 'kode_ruang', 'nama_ruang', 'bangunan_id', 'fungsi', 'kapasitas', 'kondisi')
            ->orderBy('nama_ruang');
        $guruMapelQuery = GuruMapel::with(['mataPelajaran:id,kode_mapel,nama_mapel', 'guru:id,nip,nama'])
            ->where('is_aktif', true)
            ->select('id', 'kelas_id', 'mata_pelajaran_id', 'guru_id', 'tahun_ajaran_id');

        if ($user && $user->isOperator()) {
            $unitsQuery->where('id', $user->unit_id);
            $kelasQuery->where('unit_id', $user->unit_id);
            $mapelQuery->where('unit_id', $user->unit_id);
            $guruQuery->where('unit_id', $user->unit_id);
            $ruangQuery->whereHas('bangunan', fn ($q) => $q->where('unit_id', $user->unit_id));
            $guruMapelQuery->whereHas('kelas', fn ($q) => $q->where('unit_id', $user->unit_id));
        }

        return Inertia::render('JadwalPelajaran/Index', [
            'jadwal' => $jadwal,
            'weeklyJadwal' => $weeklyJadwal,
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
            'ruangList' => $ruangQuery->get(),
            'guruMapelList' => $guruMapelQuery->get(),
            'filters' => $filters,
            'isOperator' => $user?->isOperator() ?? false,
        ]);
    }

    public function store(JadwalPelajaranRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());

        return redirect()->back()->with('success', 'Jadwal pelajaran berhasil ditambahkan.');
    }

    public function update(JadwalPelajaranRequest $request, JadwalPelajaran $jadwalPelajaran): RedirectResponse
    {
        $jadwalPelajaran->load('kelas');
        abort_if(
            !$request->user()->canAccessUnit($jadwalPelajaran->kelas->unit_id),
            403,
            'Akses ditolak. Anda tidak memiliki wewenang pada data unit ini.'
        );

        $this->service->update($jadwalPelajaran, $request->validated());

        return redirect()->back()->with('success', 'Jadwal pelajaran berhasil diperbarui.');
    }

    public function destroy(Request $request, JadwalPelajaran $jadwalPelajaran): RedirectResponse
    {
        $jadwalPelajaran->load('kelas');
        abort_if(
            !$request->user()->canAccessUnit($jadwalPelajaran->kelas->unit_id),
            403,
            'Akses ditolak. Anda tidak memiliki wewenang pada data unit ini.'
        );

        $this->service->delete($jadwalPelajaran);

        return redirect()->back()->with('success', 'Jadwal pelajaran berhasil dihapus.');
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $request->all();
        if ($request->user() && $request->user()->isOperator()) {
            $filters['unit_id'] = $request->user()->unit_id;
        }

        return $this->exportService->exportJadwalPelajaran($filters);
    }

    public function cetak(Request $request): Response
    {
        $user = $request->user();
        $filters = $request->only(['unit_id', 'tahun_ajaran_id', 'kelas_id', 'guru_id', 'hari']);

        if ($user && $user->isOperator()) {
            $filters['unit_id'] = (string) $user->unit_id;
        }

        $selectedKelas = null;
        if (!empty($filters['kelas_id'])) {
            $selectedKelas = Kelas::with(['unit', 'tahunAjaran', 'waliKelas'])->find((int) $filters['kelas_id']);
            if ($selectedKelas && $user) {
                abort_if(!$user->canAccessUnit($selectedKelas->unit_id), 403, 'Akses ditolak.');
            }
        }

        $selectedGuru = null;
        if (!empty($filters['guru_id'])) {
            $selectedGuru = Karyawan::with('unit')->find((int) $filters['guru_id']);
            if ($selectedGuru && $user) {
                abort_if(!$user->canAccessUnit($selectedGuru->unit_id), 403, 'Akses ditolak.');
            }
        }

        $filters['is_aktif'] = '1';
        $items = $this->service->getFilteredList($filters);

        return Inertia::render('JadwalPelajaran/Cetak', [
            'jadwal' => $items,
            'kelas' => $selectedKelas,
            'guru' => $selectedGuru,
            'unit' => $selectedKelas?->unit ?? $selectedGuru?->unit ?? (!empty($filters['unit_id']) ? Unit::find((int) $filters['unit_id']) : null),
            'filters' => $filters,
        ]);
    }
}
