<?php

use App\Http\Controllers\Api\V1\AlumniApiController;
use App\Http\Controllers\Api\V1\AnggotaKelasApiController;
use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\BangunanApiController;
use App\Http\Controllers\Api\V1\DataQualityApiController;
use App\Http\Controllers\Api\V1\EkstrakurikulerApiController;
use App\Http\Controllers\Api\V1\GuruApiController;
use App\Http\Controllers\Api\V1\GuruMapelApiController;
use App\Http\Controllers\Api\V1\JadwalPelajaranApiController;
use App\Http\Controllers\Api\V1\KaryawanApiController;
use App\Http\Controllers\Api\V1\KelasApiController;
use App\Http\Controllers\Api\V1\KurikulumApiController;
use App\Http\Controllers\Api\V1\MataPelajaranApiController;
use App\Http\Controllers\Api\V1\OrangTuaApiController;
use App\Http\Controllers\Api\V1\RuangApiController;
use App\Http\Controllers\Api\V1\SiswaApiController;
use App\Http\Controllers\Api\V1\TahunAjaranApiController;
use App\Http\Controllers\Api\V1\UnitApiController;
use App\Http\Controllers\Api\V1\UserApiController;
use App\Http\Controllers\Api\V1\VendorApiController;
use Illuminate\Support\Facades\Route;

// Public Auth API for External Satellite Systems
Route::prefix('v1/auth')->name('api.v1.auth.')->group(function () {
    Route::post('login', [AuthApiController::class, 'login'])->name('login');
});

Route::prefix('v1')->name('api.v1.')->middleware('auth:sanctum')->group(function () {
    // Authenticated Auth Endpoints
    Route::prefix('auth')->name('auth.')->group(function () {
        Route::get('me', [AuthApiController::class, 'me'])->name('me');
        Route::post('logout', [AuthApiController::class, 'logout'])->name('logout');
    });

    // User Master Data
    Route::apiResource('users', UserApiController::class)->only(['index', 'show']);

    // Increment 1
    Route::apiResource('units', UnitApiController::class);
    Route::apiResource('orang-tua', OrangTuaApiController::class);
    Route::apiResource('guru', GuruApiController::class);
    Route::apiResource('karyawan', KaryawanApiController::class);
    Route::apiResource('siswa', SiswaApiController::class);
    Route::apiResource('alumni', AlumniApiController::class);

    // Increment 2
    Route::apiResource('tahun-ajaran', TahunAjaranApiController::class);
    Route::get('kelas/{kelas}/siswa', [AnggotaKelasApiController::class, 'index'])->name('kelas.siswa.index');
    Route::post('kelas/{kelas}/siswa', [AnggotaKelasApiController::class, 'store'])->name('kelas.siswa.store');
    Route::delete('kelas/{kelas}/siswa/{siswa}', [AnggotaKelasApiController::class, 'destroy'])->name('kelas.siswa.destroy');
    Route::post('kelas/{kelas}/transfer', [AnggotaKelasApiController::class, 'transfer'])->name('kelas.siswa.transfer');
    Route::get('kelas/{kelas}/guru-mapel', [GuruMapelApiController::class, 'byKelas'])->name('kelas.guru-mapel.index');
    Route::get('kelas/{kelas}/jadwal', [JadwalPelajaranApiController::class, 'byKelas'])->name('kelas.jadwal.index');
    Route::apiResource('kelas', KelasApiController::class);
    Route::apiResource('bangunan', BangunanApiController::class);
    Route::apiResource('ruang', RuangApiController::class);
    Route::apiResource('kurikulum', KurikulumApiController::class);
    Route::apiResource('mata-pelajaran', MataPelajaranApiController::class);
    Route::apiResource('guru-mapel', GuruMapelApiController::class);
    Route::apiResource('jadwal-pelajaran', JadwalPelajaranApiController::class);
    Route::apiResource('ekstrakurikuler', EkstrakurikulerApiController::class);
    Route::apiResource('vendor', VendorApiController::class);

    Route::get('data-quality', [DataQualityApiController::class, 'index'])->name('data-quality');
});
