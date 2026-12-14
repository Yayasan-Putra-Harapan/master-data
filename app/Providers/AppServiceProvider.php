<?php

namespace App\Providers;

use App\Models\Alumni;
use App\Models\Karyawan;
use App\Models\OrangTua;
use App\Models\Siswa;
use App\Models\User;
use App\Observers\AlumniObserver;
use App\Observers\KaryawanObserver;
use App\Observers\OrangTuaObserver;
use App\Observers\SiswaObserver;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale(config('app.locale', 'id'));
        Vite::prefetch(concurrency: 3);

        Route::resourceParameters([
            'kelas' => 'kelas',
            'alumni' => 'alumni',
        ]);

        Gate::define('viewApiDocs', function (?User $user) {
            return $user !== null;
        });

        Siswa::observe(SiswaObserver::class);
        Alumni::observe(AlumniObserver::class);
        Karyawan::observe(KaryawanObserver::class);
        OrangTua::observe(OrangTuaObserver::class);
    }
}
