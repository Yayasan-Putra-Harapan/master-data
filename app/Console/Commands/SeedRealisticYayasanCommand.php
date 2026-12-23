<?php

namespace App\Console\Commands;

use App\Models\Alumni;
use App\Models\AnggotaKelas;
use App\Models\Bangunan;
use App\Models\Ekstrakurikuler;
use App\Models\GuruMapel;
use App\Models\JadwalPelajaran;
use App\Models\Karyawan;
use App\Models\KaryawanRole;
use App\Models\Kelas;
use App\Models\Kurikulum;
use App\Models\MataPelajaran;
use App\Models\OrangTua;
use App\Models\Ruang;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vendor;
use App\Services\DataQualityEvaluatorService;
use App\Services\UserProvisioningService;
use Database\Seeders\AkademikPlottingSeeder;
use Database\Seeders\EkstrakurikulerSeeder;
use Database\Seeders\IncrementTwoSeeder;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class SeedRealisticYayasanCommand extends Command
{
    protected $signature = 'yayasan:seed-realistic
        {--replace-master : Bersihkan data master dummy lama secara transaksional sambil menjaga token API dan akun admin/operator}
        {--skip-user-sync : Lewati sinkronisasi akun users (hanya isi data master)}
        {--force : Konfirmasi eksekusi pada environment production}';

    protected $description = 'Mengisi dataset realistis Yayasan Putra Harapan Banyumas dengan aman di lokal maupun production';

    public function handle(
        UserProvisioningService $provisioningService,
        DataQualityEvaluatorService $evaluator
    ): int {
        if (app()->environment('production') && ! $this->option('force')) {
            $this->error('Perintah dibatalkan: di environment production wajib menambahkan flag --force setelah backup database.');

            return self::FAILURE;
        }

        $replaceMaster = (bool) $this->option('replace-master');
        $preservedTokenCount = PersonalAccessToken::count();

        if ($replaceMaster) {
            $this->info('Menjalankan penggantian data master dummy -> dataset realistis Banyumas dalam transaksi database...');
        } else {
            $this->info('Menjalankan seeding idempoten dataset realistis Yayasan Putra Harapan Banyumas...');
        }

        $preservedUserIds = [];

        DB::transaction(function () use ($replaceMaster, &$preservedUserIds): void {
            if ($replaceMaster) {
                $preservedUsers = User::query()
                    ->where(function ($q) {
                        $q->whereIn('role', array_merge(User::PROTECTED_ADMIN_ROLES, ['ketua_yayasan']))
                            ->orWhereHas('tokens')
                            ->orWhere(function ($sub) {
                                $sub->whereNull('siswa_id')
                                    ->whereNull('karyawan_id')
                                    ->whereNull('orang_tua_id');
                            });
                    })
                    ->get();

                $preservedUserIds = $preservedUsers->pluck('id')->all();

                $pgUnitId = Unit::withTrashed()->where('kode_unit', 'PG')->value('id');
                $tkUnitIds = Unit::withTrashed()
                    ->where(fn ($q) => $q->where('kode_unit', 'TK')->orWhere('jenjang', 'TK'))
                    ->pluck('id')
                    ->all();

                foreach ($preservedUsers as $u) {
                    $nextUnitId = $u->unit_id;
                    if ($nextUnitId && in_array((int) $nextUnitId, array_map('intval', $tkUnitIds), true)) {
                        $nextUnitId = $pgUnitId;
                    }

                    $u->forceFill([
                        'karyawan_id' => null,
                        'siswa_id' => null,
                        'orang_tua_id' => null,
                        'unit_id' => $nextUnitId,
                    ])->saveQuietly();
                }

                // Hapus hanya akun users non-admin hasil auto-provisioning data dummy lama yang tidak punya token API.
                User::query()
                    ->when(! empty($preservedUserIds), fn ($q) => $q->whereNotIn('id', $preservedUserIds))
                    ->delete();

                // Hapus tabel master secara berurutan dari anak ke induk (transaksional DML).
                JadwalPelajaran::query()->forceDelete();
                GuruMapel::query()->forceDelete();
                AnggotaKelas::withTrashed()->forceDelete();
                Alumni::withTrashed()->forceDelete();
                DB::table('kurikulum_ekstrakurikuler')->delete();
                DB::table('kurikulum_mata_pelajaran')->delete();
                DB::table('tahun_ajaran_kurikulum')->delete();
                Ekstrakurikuler::withTrashed()->forceDelete();
                MataPelajaran::withTrashed()->forceDelete();
                Ruang::withTrashed()->forceDelete();
                Bangunan::withTrashed()->forceDelete();
                Kelas::withTrashed()->forceDelete();
                TahunAjaran::withTrashed()->forceDelete();
                Kurikulum::withTrashed()->forceDelete();
                Siswa::withTrashed()->forceDelete();
                OrangTua::withTrashed()->forceDelete();
                KaryawanRole::query()->delete();
                Karyawan::withTrashed()->forceDelete();
                Vendor::withTrashed()->forceDelete();

                if (! empty($tkUnitIds)) {
                    Unit::withTrashed()->whereIn('id', $tkUnitIds)->forceDelete();
                }
            }

            Model::withoutEvents(function (): void {
                app(MasterDataSeeder::class)->run();
                app(IncrementTwoSeeder::class)->run();
                app(EkstrakurikulerSeeder::class)->run();
                app(AkademikPlottingSeeder::class)->run();
            });
        });

        $syncCounts = ['karyawan' => 0, 'siswa' => 0, 'orang_tua' => 0];
        if (! $this->option('skip-user-sync')) {
            $this->line('Menyinkronkan akun Portal/SSO untuk Karyawan, Siswa, dan Orang Tua (mohon tunggu ~1-2 menit untuk hashing bcrypt)...');
            $syncCounts = $provisioningService->syncAllExisting();
        }

        $quality = $evaluator->evaluateAll();

        $this->newLine();
        $this->info('Dataset realistis Yayasan Putra Harapan (Banyumas) berhasil disiapkan.');
        $this->table(
            ['Komponen', 'Jumlah / Status'],
            [
                ['Unit Pendidikan', (string) Unit::count()],
                ['Guru & Karyawan', (string) Karyawan::count()],
                ['Siswa Aktif', (string) Siswa::where('status', 'aktif')->count()],
                ['Alumni', (string) Alumni::count()],
                ['Orang Tua / Wali', (string) OrangTua::count()],
                ['Kurikulum', (string) Kurikulum::count()],
                ['Tahun Ajaran', (string) TahunAjaran::count()],
                ['Bangunan / Gedung', (string) Bangunan::count()],
                ['Ruangan', (string) Ruang::count()],
                ['Rombel / Kelas (TA Aktif)', (string) Kelas::whereHas('tahunAjaran', fn ($q) => $q->where('is_aktif', true))->count()],
                ['Mata Pelajaran', (string) MataPelajaran::count()],
                ['Ekstrakurikuler', (string) Ekstrakurikuler::count()],
                ['Plotting Guru Mapel', (string) GuruMapel::count()],
                ['Jadwal Pelajaran', (string) JadwalPelajaran::count()],
                ['Rekanan & Vendor', (string) Vendor::count()],
                ['Akun Admin/Operator/Token Terjaga', (string) count($preservedUserIds)],
                ['API Token (personal_access_tokens) Tetap Aktif', (string) $preservedTokenCount],
                ['Akun Tersinkron (Karyawan / Siswa / Ortu)', "{$syncCounts['karyawan']} / {$syncCounts['siswa']} / {$syncCounts['orang_tua']}"],
                ['Skor Kualitas Data (DataQualityEvaluator)', number_format((float) $quality['summary'], 2) . '%'],
            ]
        );

        return self::SUCCESS;
    }
}
