<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\BiAnalyticsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BusinessIntelligenceController extends Controller
{
    public function __construct(protected BiAnalyticsService $biService) {}

    public function overview(Request $request): Response
    {
        $filters = $request->only(['unit_id', 'tahun_ajaran_id', 'angkatan']);

        return Inertia::render('Bi/Overview', $this->biService->getOverviewData($request->user(), $filters));
    }

    public function akademik(Request $request): Response
    {
        $filters = $request->only(['unit_id', 'tahun_ajaran_id', 'angkatan']);

        return Inertia::render('Bi/Akademik', $this->biService->getAkademikData($request->user(), $filters));
    }

    public function sdm(Request $request): Response
    {
        $filters = $request->only(['unit_id', 'tahun_ajaran_id', 'angkatan']);

        return Inertia::render('Bi/Sdm', $this->biService->getSdmData($request->user(), $filters));
    }

    public function sarpras(Request $request): Response
    {
        $filters = $request->only(['unit_id', 'tahun_ajaran_id', 'angkatan']);

        return Inertia::render('Bi/Sarpras', $this->biService->getSarprasData($request->user(), $filters));
    }

    public function exportSummary(Request $request): StreamedResponse
    {
        $filters = $request->only(['unit_id', 'tahun_ajaran_id', 'angkatan']);
        $scope = $this->biService->resolveScope($request->user(), $filters);
        $rows = $this->biService->buildUnitDistribution($scope);

        $filename = 'ringkasan-bi-yayasan-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Kode Unit', 'Jenjang', 'Nama Unit', 'Jumlah Siswa', 'Jumlah SDM', 'Jumlah Rombel', 'Kapasitas Kursi', 'Kursi Terisi', 'Okupansi (%)']);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['kode_unit'],
                    $row['jenjang_label'] ?? $row['jenjang'],
                    $row['nama_unit'],
                    $row['siswa'],
                    $row['karyawan'],
                    $row['kelas'],
                    $row['kapasitas'],
                    $row['terisi'],
                    $row['okupansi'],
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
