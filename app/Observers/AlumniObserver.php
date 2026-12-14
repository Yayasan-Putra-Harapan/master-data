<?php

namespace App\Observers;

use App\Models\Alumni;
use App\Services\UserProvisioningService;

class AlumniObserver
{
    public function __construct(protected UserProvisioningService $provisioningService) {}

    public function saved(Alumni $alumni): void
    {
        if ($alumni->siswa) {
            $this->provisioningService->syncSiswaUser($alumni->siswa);
        }
    }

    public function deleted(Alumni $alumni): void
    {
        if ($alumni->siswa) {
            $this->provisioningService->syncSiswaUser($alumni->siswa);
        }
    }

    public function restored(Alumni $alumni): void
    {
        if ($alumni->siswa) {
            $this->provisioningService->syncSiswaUser($alumni->siswa);
        }
    }
}
