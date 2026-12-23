<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Web\ActivityLogController;
use App\Http\Controllers\Web\AlumniController;
use App\Http\Controllers\Web\AnggotaKelasController;
use App\Http\Controllers\Web\ApiTokenController;
use App\Http\Controllers\Web\BangunanController;
use App\Http\Controllers\Web\BusinessIntelligenceController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\DataQualityAuditController;
use App\Http\Controllers\Web\EkstrakurikulerController;
use App\Http\Controllers\Web\GuruController;
use App\Http\Controllers\Web\GuruMapelController;
use App\Http\Controllers\Web\JadwalPelajaranController;
use App\Http\Controllers\Web\KaryawanController;
use App\Http\Controllers\Web\KelasController;
use App\Http\Controllers\Web\KurikulumController;
use App\Http\Controllers\Web\MataPelajaranController;
use App\Http\Controllers\Web\OrangTuaController;
use App\Http\Controllers\Web\RuangController;
use App\Http\Controllers\Web\SiswaController;
use App\Http\Controllers\Web\TahunAjaranController;
use App\Http\Controllers\Web\UnitController;
use App\Http\Controllers\Web\UserController;
use App\Http\Controllers\Web\VendorController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route(Auth::user()->homeRouteName());
    }

    return redirect()->route('login');
});

Route::middleware(['auth', 'verified', 'backoffice'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // MDM Core Entities (Increment 1)
    Route::resource('units', UnitController::class)->except(['create', 'edit', 'show']);

    // Siswa Bulk Import, Export & Cetak
    Route::get('siswa/export', [SiswaController::class, 'export'])->name('siswa.export');
    Route::get('siswa/template', [SiswaController::class, 'template'])->name('siswa.template');
    Route::post('siswa/import/preview', [SiswaController::class, 'previewImport'])->name('siswa.import.preview');
    Route::post('siswa/import', [SiswaController::class, 'import'])->name('siswa.import');
    Route::get('siswa/{siswa}/cetak', [SiswaController::class, 'cetak'])->name('siswa.cetak');
    Route::resource('siswa', SiswaController::class)->except(['create', 'edit', 'show']);

    // Alumni Bulk Import & Export
    Route::get('alumni/export', [AlumniController::class, 'export'])->name('alumni.export');
    Route::get('alumni/template', [AlumniController::class, 'template'])->name('alumni.template');
    Route::post('alumni/import/preview', [AlumniController::class, 'previewImport'])->name('alumni.import.preview');
    Route::post('alumni/import', [AlumniController::class, 'import'])->name('alumni.import');
    Route::get('alumni/siswa-options', [AlumniController::class, 'siswaOptions'])->name('alumni.siswa-options');
    Route::resource('alumni', AlumniController::class)->except(['create', 'edit', 'show']);

    // Guru Bulk Import, Export & Cetak
    Route::get('guru/export', [GuruController::class, 'export'])->name('guru.export');
    Route::get('guru/template', [GuruController::class, 'template'])->name('guru.template');
    Route::post('guru/import/preview', [GuruController::class, 'previewImport'])->name('guru.import.preview');
    Route::post('guru/import', [GuruController::class, 'import'])->name('guru.import');
    Route::get('guru/{guru}/cetak', [GuruController::class, 'cetak'])->name('guru.cetak');
    Route::resource('guru', GuruController::class)->except(['create', 'edit', 'show']);

    // Karyawan Bulk Import, Export & Cetak
    Route::get('karyawan/export', [KaryawanController::class, 'export'])->name('karyawan.export');
    Route::get('karyawan/template', [KaryawanController::class, 'template'])->name('karyawan.template');
    Route::post('karyawan/import/preview', [KaryawanController::class, 'previewImport'])->name('karyawan.import.preview');
    Route::post('karyawan/import', [KaryawanController::class, 'import'])->name('karyawan.import');
    Route::get('karyawan/{karyawan}/cetak', [KaryawanController::class, 'cetak'])->name('karyawan.cetak');
    Route::resource('karyawan', KaryawanController::class)->except(['create', 'edit', 'show']);

    // Orang Tua Bulk Import & Export
    Route::get('orang-tua/export', [OrangTuaController::class, 'export'])->name('orang-tua.export');
    Route::get('orang-tua/template', [OrangTuaController::class, 'template'])->name('orang-tua.template');
    Route::post('orang-tua/import/preview', [OrangTuaController::class, 'previewImport'])->name('orang-tua.import.preview');
    Route::post('orang-tua/import', [OrangTuaController::class, 'import'])->name('orang-tua.import');
    Route::resource('orang-tua', OrangTuaController::class)->except(['create', 'edit', 'show']);

    // MDM Extension Entities (Increment 2)
    Route::resource('tahun-ajaran', TahunAjaranController::class)->except(['create', 'edit', 'show']);

    // Rombel Siswa Management
    Route::get('kelas/export', [KelasController::class, 'export'])->name('kelas.export');
    Route::get('kelas/template', [KelasController::class, 'template'])->name('kelas.template');
    Route::post('kelas/import/preview', [KelasController::class, 'previewImport'])->name('kelas.import.preview');
    Route::post('kelas/import', [KelasController::class, 'import'])->name('kelas.import');
    Route::get('kelas/{kelas}/cetak', [KelasController::class, 'cetak'])->name('kelas.cetak');
    Route::get('kelas/{kelas}/anggota', [AnggotaKelasController::class, 'index'])->name('kelas.anggota.index');
    Route::get('kelas/{kelas}/available-siswa', [AnggotaKelasController::class, 'availableSiswa'])->name('kelas.anggota.available');
    Route::post('kelas/{kelas}/anggota', [AnggotaKelasController::class, 'store'])->name('kelas.anggota.store');
    Route::delete('kelas/{kelas}/anggota/{siswa}', [AnggotaKelasController::class, 'destroy'])->name('kelas.anggota.destroy');
    Route::post('kelas/{kelas}/transfer', [AnggotaKelasController::class, 'transfer'])->name('kelas.anggota.transfer');
    Route::resource('kelas', KelasController::class)->except(['create', 'edit', 'show']);

    // Bangunan Bulk Import & Export
    Route::get('bangunan/export', [BangunanController::class, 'export'])->name('bangunan.export');
    Route::get('bangunan/template', [BangunanController::class, 'template'])->name('bangunan.template');
    Route::post('bangunan/import/preview', [BangunanController::class, 'previewImport'])->name('bangunan.import.preview');
    Route::post('bangunan/import', [BangunanController::class, 'import'])->name('bangunan.import');
    Route::get('bangunan/{bangunan}/area', [BangunanController::class, 'area'])->name('bangunan.area');
    Route::put('bangunan/{bangunan}/area', [BangunanController::class, 'updateArea'])->name('bangunan.area.update');
    Route::resource('bangunan', BangunanController::class)->except(['create', 'edit', 'show']);

    // Ruang Bulk Import & Export
    Route::get('ruang/export', [RuangController::class, 'export'])->name('ruang.export');
    Route::get('ruang/template', [RuangController::class, 'template'])->name('ruang.template');
    Route::post('ruang/import/preview', [RuangController::class, 'previewImport'])->name('ruang.import.preview');
    Route::post('ruang/import', [RuangController::class, 'import'])->name('ruang.import');
    Route::resource('ruang', RuangController::class)->except(['create', 'edit', 'show']);

    // Mata Pelajaran & Kurikulum
    Route::put('kurikulum/{kurikulum}/sync-mapel', [KurikulumController::class, 'syncMapel'])->name('kurikulum.sync-mapel');
    Route::put('kurikulum/{kurikulum}/sync-ekskul', [KurikulumController::class, 'syncEkskul'])->name('kurikulum.sync-ekskul');
    Route::resource('kurikulum', KurikulumController::class)->except(['create', 'edit', 'show']);
    Route::get('mata-pelajaran/export', [MataPelajaranController::class, 'export'])->name('mata-pelajaran.export');
    Route::get('mata-pelajaran/template', [MataPelajaranController::class, 'template'])->name('mata-pelajaran.template');
    Route::post('mata-pelajaran/import/preview', [MataPelajaranController::class, 'previewImport'])->name('mata-pelajaran.import.preview');
    Route::post('mata-pelajaran/import', [MataPelajaranController::class, 'import'])->name('mata-pelajaran.import');
    Route::resource('mata-pelajaran', MataPelajaranController::class)->except(['create', 'edit', 'show']);

    // Plotting Guru Mapel (Pengampu Mata Pelajaran)
    Route::get('guru-mapel/export', [GuruMapelController::class, 'export'])->name('guru-mapel.export');
    Route::get('guru-mapel/template', [GuruMapelController::class, 'template'])->name('guru-mapel.template');
    Route::post('guru-mapel/import/preview', [GuruMapelController::class, 'previewImport'])->name('guru-mapel.import.preview');
    Route::post('guru-mapel/import', [GuruMapelController::class, 'import'])->name('guru-mapel.import');
    Route::post('guru-mapel/bulk', [GuruMapelController::class, 'bulkStore'])->name('guru-mapel.bulk');
    Route::resource('guru-mapel', GuruMapelController::class)->except(['create', 'edit', 'show']);

    // Jadwal Pelajaran Induk
    Route::get('jadwal-pelajaran/export', [JadwalPelajaranController::class, 'export'])->name('jadwal-pelajaran.export');
    Route::get('jadwal-pelajaran/cetak', [JadwalPelajaranController::class, 'cetak'])->name('jadwal-pelajaran.cetak');
    Route::resource('jadwal-pelajaran', JadwalPelajaranController::class)->except(['create', 'edit', 'show']);

    // Ekstrakurikuler Bulk Import & Export
    Route::get('ekstrakurikuler/export', [EkstrakurikulerController::class, 'export'])->name('ekstrakurikuler.export');
    Route::get('ekstrakurikuler/template', [EkstrakurikulerController::class, 'template'])->name('ekstrakurikuler.template');
    Route::post('ekstrakurikuler/import/preview', [EkstrakurikulerController::class, 'previewImport'])->name('ekstrakurikuler.import.preview');
    Route::post('ekstrakurikuler/import', [EkstrakurikulerController::class, 'import'])->name('ekstrakurikuler.import');
    Route::resource('ekstrakurikuler', EkstrakurikulerController::class)->except(['create', 'edit', 'show']);

    // Vendor Bulk Import & Export
    Route::get('vendor/export', [VendorController::class, 'export'])->name('vendor.export');
    Route::get('vendor/template', [VendorController::class, 'template'])->name('vendor.template');
    Route::post('vendor/import/preview', [VendorController::class, 'previewImport'])->name('vendor.import.preview');
    Route::post('vendor/import', [VendorController::class, 'import'])->name('vendor.import');
    Route::resource('vendor', VendorController::class)->except(['create', 'edit', 'show']);

    // API Tokens Management
    Route::get('/api-tokens', [ApiTokenController::class, 'index'])->name('api-tokens.index');
    Route::post('/api-tokens', [ApiTokenController::class, 'store'])->name('api-tokens.store');
    Route::delete('/api-tokens/{id}', [ApiTokenController::class, 'destroy'])->name('api-tokens.destroy');

    // User Management (Superadmin only)
    Route::resource('users', UserController::class)->except(['create', 'edit', 'show'])->middleware('superadmin');

    // Activity Logs / Audit Trail
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
});

// Business Intelligence & Data Quality Module (Superadmin, Ketua Yayasan, Kepala Sekolah)
Route::middleware(['auth', 'verified', 'bi'])->group(function () {
    Route::prefix('bi')->name('bi.')->group(function () {
        Route::get('/', [BusinessIntelligenceController::class, 'overview'])->name('overview');
        Route::get('/akademik', [BusinessIntelligenceController::class, 'akademik'])->name('akademik');
        Route::get('/sdm', [BusinessIntelligenceController::class, 'sdm'])->name('sdm');
        Route::get('/sarpras', [BusinessIntelligenceController::class, 'sarpras'])->name('sarpras');
        Route::get('/export', [BusinessIntelligenceController::class, 'exportSummary'])->name('export');
    });

    Route::get('/data-quality', [DataQualityAuditController::class, 'index'])->name('data-quality.index');
});

// Shared Portal Profile Routes
Route::middleware(['auth', 'verified', 'portal'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
