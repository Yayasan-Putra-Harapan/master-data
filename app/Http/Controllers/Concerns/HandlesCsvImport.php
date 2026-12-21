<?php

namespace App\Http\Controllers\Concerns;

use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

trait HandlesCsvImport
{
    /**
     * Validasi berkas CSV yang diunggah sebelum diproses.
     */
    protected function validateCsvUpload(Request $request): void
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ], [
            'file.required' => 'Pilih berkas CSV terlebih dahulu.',
            'file.mimes' => 'Format berkas harus berupa .csv',
        ]);
    }

    /**
     * Menjalankan audit pratinjau (dry-run) CSV tanpa menyimpan data ke database.
     *
     * @param  callable(\Illuminate\Http\UploadedFile): array<string, mixed>  $importer
     */
    protected function previewCsvImport(Request $request, callable $importer): JsonResponse
    {
        $this->validateCsvUpload($request);

        $result = $importer($request->file('file'));

        if (! ($result['success'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'Berkas CSV gagal diproses.',
            ], 422);
        }

        return response()->json($result);
    }

    /**
     * Menjalankan impor CSV ke database hanya untuk baris valid, lalu mencatat log auditnya.
     *
     * @param  callable(\Illuminate\Http\UploadedFile): array<string, mixed>  $importer
     */
    protected function executeCsvImport(
        Request $request,
        callable $importer,
        string $redirectRoute,
        string $entityLabel
    ): RedirectResponse {
        $this->validateCsvUpload($request);

        $res = $importer($request->file('file'));

        if (! ($res['success'] ?? false)) {
            return redirect()->route($redirectRoute)->with('error', $res['message']);
        }

        $imported = (int) ($res['imported'] ?? 0);
        $errorCount = count($res['errors'] ?? []);
        $totalRows = (int) ($res['total_rows'] ?? ($imported + $errorCount));

        ActivityLogger::log(
            'import',
            "Impor CSV {$entityLabel}: {$imported} dari {$totalRows} baris valid tersimpan ({$errorCount} baris cacat ditolak).",
            null,
            [
                'entity' => $res['audit']['entity'] ?? $entityLabel,
                'total_rows' => $totalRows,
                'valid_rows' => $imported,
                'invalid_rows' => $errorCount,
                'clean_percentage' => $res['audit']['clean_percentage'] ?? null,
                'overall_score' => $res['audit']['overall_score'] ?? null,
            ]
        );

        $msg = "Impor selesai: {$imported} data {$entityLabel} berhasil ditambahkan.";
        if ($errorCount > 0) {
            $msg .= " Namun, {$errorCount} baris dilewati karena validasi.";
        }

        return redirect()->route($redirectRoute)->with('success', $msg);
    }
}
