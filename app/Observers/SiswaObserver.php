<?php

namespace App\Observers;

use App\Models\Alumni;
use App\Models\Siswa;
use App\Services\UserProvisioningService;

class SiswaObserver
{
    public function __construct(protected UserProvisioningService $provisioningService) {}

    public function saved(Siswa $siswa): void
    {
        if (! $siswa->skipAutoAlumniOnSave && $siswa->status === 'lulus' && $siswa->unit_id) {
            Alumni::syncForGraduation(
                siswa: $siswa,
                unit: (int) $siswa->unit_id,
                tahunLulus: $siswa->pendingTahunLulus,
                overwriteYear: $siswa->pendingTahunLulus !== null,
            );
        }

        $siswa->pendingTahunLulus = null;
        $siswa->skipAutoAlumniOnSave = false;

        $this->provisioningService->syncSiswaUser($siswa);
    }

    public function deleted(Siswa $siswa): void
    {
        $siswa->alumni()->delete();
        $this->provisioningService->deleteSiswaUser($siswa);
    }

    public function restored(Siswa $siswa): void
    {
        $siswa->alumni()->onlyTrashed()->restore();
        $this->provisioningService->syncSiswaUser($siswa);
    }
}
