<?php

use App\Models\ActivityLog;
use App\Models\Alumni;
use App\Models\AnggotaKelas;
use App\Models\Bangunan;
use App\Models\Ekstrakurikuler;
use App\Models\GuruMapel;
use App\Models\JadwalPelajaran;
use App\Models\Karyawan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\OrangTua;
use App\Models\Ruang;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vendor;
use App\Services\DataQualityEvaluatorService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Laravel\Sanctum\Sanctum;

test('data quality evaluator audits all 16 master entities and preserves 100 percent on valid dataset', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $unit = Unit::factory()->create(['kode_unit' => 'SMP', 'jenjang' => 'SMP']);
    $kurikulum = \App\Models\Kurikulum::create([
        'kode_kurikulum' => 'KUMER-2026',
        'nama_kurikulum' => 'Kurikulum Merdeka 2026',
        'is_aktif' => true,
    ]);
    $ta = TahunAjaran::factory()->create(['is_aktif' => true, 'kurikulum_id' => $kurikulum->id]);
    $ortu = OrangTua::factory()->create();
    $guru = Karyawan::factory()->create(['unit_id' => $unit->id, 'role' => 'guru', 'is_aktif' => true]);
    $siswa = Siswa::factory()->create([
        'unit_id' => $unit->id,
        'is_boarding' => true,
        'orang_tua_id' => $ortu->id,
        'tanggal_lahir' => now()->subYears(13)->format('Y-m-d'),
        'status' => 'aktif',
    ]);
    $kelas = Kelas::create([
        'kode_kelas' => 'KLS-SMP-7A',
        'nama_kelas' => 'Kelas 7A',
        'tingkat' => 7,
        'unit_id' => $unit->id,
        'tahun_ajaran_id' => $ta->id,
        'wali_kelas_id' => $guru->id,
        'kapasitas' => 30,
    ]);
    AnggotaKelas::create([
        'siswa_id' => $siswa->id,
        'kelas_id' => $kelas->id,
        'tahun_ajaran_id' => $ta->id,
        'tanggal_masuk' => $ta->tanggal_mulai,
        'status' => 'aktif',
    ]);
    $bangunan = Bangunan::factory()->create(['unit_id' => $unit->id, 'jumlah_lantai' => 2]);
    $ruang = Ruang::factory()->create(['bangunan_id' => $bangunan->id, 'lantai' => 1, 'kapasitas' => 30]);
    $mapel = MataPelajaran::factory()->create(['unit_id' => $unit->id]);
    $kurikulum->mataPelajaran()->sync([$mapel->id]);
    $gm = GuruMapel::create([
        'kelas_id' => $kelas->id,
        'mata_pelajaran_id' => $mapel->id,
        'guru_id' => $guru->id,
        'tahun_ajaran_id' => $ta->id,
        'is_aktif' => true,
    ]);
    JadwalPelajaran::create([
        'kelas_id' => $kelas->id,
        'tahun_ajaran_id' => $ta->id,
        'mata_pelajaran_id' => $mapel->id,
        'guru_id' => $guru->id,
        'guru_mapel_id' => $gm->id,
        'ruang_id' => $ruang->id,
        'hari' => 'senin',
        'jam_ke' => 1,
        'jam_mulai' => '07:00:00',
        'jam_selesai' => '08:20:00',
        'is_aktif' => true,
    ]);
    $ekskul = Ekstrakurikuler::factory()->create([
        'unit_id' => $unit->id,
        'pembina_id' => $guru->id,
        'ruang_id' => $ruang->id,
        'hari' => 'sabtu',
        'jam_mulai' => '15:00:00',
        'jam_selesai' => '16:30:00',
        'lokasi' => 'Lapangan Basket',
    ]);
    $ekskul->kurikulum()->sync([$kurikulum->id => ['is_wajib' => false]]);
    Vendor::factory()->create();

    $sdUnit = Unit::factory()->create(['kode_unit' => 'SD', 'jenjang' => 'SD']);
    $alumnusSiswa = Siswa::factory()->create([
        'unit_id' => $sdUnit->id,
        'status' => 'lulus',
    ]);
    Alumni::syncForGraduation($alumnusSiswa, $sdUnit, 2024, overwriteYear: true);

    $evaluation = app(DataQualityEvaluatorService::class)->evaluateAll();

    expect($evaluation['total_entities'])->toBe(16)
        ->and($evaluation['entities'])->toHaveCount(16)
        ->and($evaluation['completeness']['score'])->toBe(100.0)
        ->and($evaluation['uniqueness']['score'])->toBe(100.0)
        ->and($evaluation['consistency']['score'])->toBe(100.0)
        ->and($evaluation['validity']['score'])->toBe(100.0)
        ->and($evaluation['accuracy']['score'])->toBe(100.0)
        ->and($evaluation['summary'])->toBe(100.0);

    $this->actingAs($admin)->get('/data-quality')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('DataQuality/Index')
            ->has('evaluation.entities', 16)
            ->where('evaluation.summary', 100)
        );
});

test('data quality evaluator detects injected anomalies on non-core entities such as orang_tua, anggota_kelas, and jadwal_pelajaran', function () {
    $unit = Unit::factory()->create(['kode_unit' => 'SD', 'jenjang' => 'SD']);
    $ta = TahunAjaran::factory()->create(['is_aktif' => true]);
    $guru = Karyawan::factory()->create(['unit_id' => $unit->id, 'role' => 'guru', 'is_aktif' => true]);

    // OrangTua with non-Dapodik free text income (Accuracy fail) & bad phone (Validity fail)
    DB::table('orang_tua')->insert([
        'nama_ayah' => 'Budi',
        'penghasilan_ayah' => '5jt bebas',
        'telepon' => 'abc',
        'email' => 'anomali@ortu.test',
        'alamat' => 'Jl. Uji',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Kelas kapasitas 1 yet 2 active students plotted (Accuracy fail on kelas & anggota_kelas)
    $kelas = Kelas::create([
        'kode_kelas' => 'KLS-OVER',
        'nama_kelas' => 'Kelas Penuh',
        'tingkat' => 1,
        'unit_id' => $unit->id,
        'tahun_ajaran_id' => $ta->id,
        'kapasitas' => 1,
    ]);
    $s1 = Siswa::factory()->create(['unit_id' => $unit->id, 'tanggal_lahir' => now()->subYears(8)->format('Y-m-d')]);
    $s2 = Siswa::factory()->create(['unit_id' => $unit->id, 'tanggal_lahir' => now()->subYears(8)->format('Y-m-d')]);
    AnggotaKelas::create(['siswa_id' => $s1->id, 'kelas_id' => $kelas->id, 'tahun_ajaran_id' => $ta->id, 'status' => 'aktif']);
    AnggotaKelas::create(['siswa_id' => $s2->id, 'kelas_id' => $kelas->id, 'tahun_ajaran_id' => $ta->id, 'status' => 'aktif']);

    // Jadwal overlapping time conflict for same class & teacher (Uniqueness + Accuracy fail)
    $mapel = MataPelajaran::factory()->create(['unit_id' => $unit->id]);
    JadwalPelajaran::create([
        'kelas_id' => $kelas->id, 'tahun_ajaran_id' => $ta->id, 'mata_pelajaran_id' => $mapel->id,
        'guru_id' => $guru->id, 'hari' => 'selasa', 'jam_mulai' => '07:00:00', 'jam_selesai' => '08:20:00', 'is_aktif' => true,
    ]);
    JadwalPelajaran::create([
        'kelas_id' => $kelas->id, 'tahun_ajaran_id' => $ta->id, 'mata_pelajaran_id' => $mapel->id,
        'guru_id' => $guru->id, 'hari' => 'selasa', 'jam_mulai' => '07:30:00', 'jam_selesai' => '09:00:00', 'is_aktif' => true,
    ]);

    $evaluation = app(DataQualityEvaluatorService::class)->evaluateAll();
    $entities = collect($evaluation['entities'])->keyBy('key');

    expect($entities['orang_tua']['validity'])->toBeLessThan(100.0)
        ->and($entities['orang_tua']['accuracy'])->toBeLessThan(100.0)
        ->and($entities['kelas']['accuracy'])->toBeLessThan(100.0)
        ->and($entities['anggota_kelas']['accuracy'])->toBeLessThan(100.0)
        ->and($entities['jadwal_pelajaran']['uniqueness'])->toBeLessThan(100.0)
        ->and($entities['jadwal_pelajaran']['accuracy'])->toBeLessThan(100.0)
        ->and($evaluation['summary'])->toBeLessThan(100.0);
});

test('orang tua supports template download, dry-run audit preview without persisting, and clean csv commit with user provisioning', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);

    $this->actingAs($admin)->get('/orang-tua/template')
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');

    $csv = "no_kk,nama_ayah,nik_ayah,pekerjaan_ayah,penghasilan_ayah,nama_ibu,nik_ibu,pekerjaan_ibu,penghasilan_ibu,nama_wali,nik_wali,hubungan_wali,telepon,email,alamat,username\n";
    $csv .= "3302010101150011,Hendra Wijaya,3302010101800011,Wiraswasta,Rp 2.000.000 - Rp 4.999.999,Siti Rahma,3302014502820011,IRT,Tidak Berpenghasilan,,,,081234560011,keluarga.hendra@putraharapan.my.id,Jl. Melati No. 11,\n";
    $csv .= "3302010101150012,Ahmad Bebas,3302010101800012,Karyawan,5jt bebas,Ibu Rina,3302014502820012,IRT,Tidak Berpenghasilan,,,,081234560012,keluarga.ahmad@putraharapan.my.id,Jl. Mawar No. 12,\n";

    $file = UploadedFile::fake()->createWithContent('orang_tua_preview.csv', $csv);

    $preview = $this->actingAs($admin)->post('/orang-tua/import/preview', ['file' => $file]);
    $preview->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('imported', 0)
        ->assertJsonPath('audit.total_rows', 2)
        ->assertJsonPath('audit.valid_rows', 1)
        ->assertJsonPath('audit.invalid_rows', 1)
        ->assertJsonPath('audit.clean_percentage', 50)
        ->assertJsonPath('audit.dirty_percentage', 50)
        ->assertJsonPath('audit.dimensions.accuracy.failed', 1);

    // Pastikan preview dry-run tidak menyimpan apa pun ke tabel orang_tua maupun users
    $this->assertDatabaseMissing('orang_tua', ['email' => 'keluarga.hendra@putraharapan.my.id']);
    $this->assertDatabaseMissing('users', ['email' => 'keluarga.hendra@putraharapan.my.id']);

    // Commit nyata hanya menyimpan 1 baris valid dan membuat akun user login orang tua
    $this->actingAs($admin)->post('/orang-tua/import', ['file' => $file])
        ->assertRedirect('/orang-tua')
        ->assertSessionHas('success');

    $this->assertDatabaseHas('orang_tua', ['email' => 'keluarga.hendra@putraharapan.my.id']);
    $this->assertDatabaseHas('users', ['email' => 'keluarga.hendra@putraharapan.my.id', 'role' => 'orang_tua']);
    $this->assertDatabaseMissing('orang_tua', ['email' => 'keluarga.ahmad@putraharapan.my.id']);
    expect(ActivityLog::where('action', 'import')->exists())->toBeTrue();
});

test('all 12 backoffice import preview endpoints validate without persisting dirty rows and faker 500-row csv yields exact pre and post scores', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $unit = Unit::factory()->create(['kode_unit' => 'SD', 'jenjang' => 'SD']);
    $ta = TahunAjaran::factory()->create(['kode' => 'TA-2026', 'is_aktif' => true]);
    $bangunan = Bangunan::factory()->create(['kode_bangunan' => 'GDG-01', 'unit_id' => $unit->id]);
    $kelas = Kelas::create([
        'kode_kelas' => 'KLS-SD-1A', 'nama_kelas' => '1A', 'tingkat' => 1,
        'unit_id' => $unit->id, 'tahun_ajaran_id' => $ta->id, 'kapasitas' => 30,
    ]);
    $mapel = MataPelajaran::factory()->create(['kode_mapel' => 'BIN-SD', 'unit_id' => $unit->id]);
    $guru = Karyawan::factory()->create(['unit_id' => $unit->id, 'role' => 'guru', 'nip' => '19890101001', 'is_aktif' => true]);

    // 1. Jalankan generator Faker 500 baris ke direktori sementara khusus uji
    $tempDir = storage_path('framework/testing/dummy-evaluasi-'.uniqid());
    $exitCode = Artisan::call('data-quality:generate-dummy-csv', [
        '--rows' => 500,
        '--module-rows' => 20,
        '--seed' => 2026,
        '--output' => $tempDir,
    ]);
    expect($exitCode)->toBe(0);

    try {
        $siswaPath = $tempDir.'/01_siswa_uji.csv';
        expect(File::exists($siswaPath))->toBeTrue();

        $siswaFile = new UploadedFile($siswaPath, '01_siswa_uji.csv', 'text/csv', null, true);

        // Pre-Validation via Dry-Run Modal Endpoint (500 baris: 250 bersih, 250 cacat = 50 per dimensi)
        $preRes = $this->actingAs($admin)->post('/siswa/import/preview', ['file' => $siswaFile]);
        $preRes->assertOk()
            ->assertJsonPath('audit.total_rows', 500)
            ->assertJsonPath('audit.valid_rows', 250)
            ->assertJsonPath('audit.invalid_rows', 250)
            ->assertJsonPath('audit.clean_percentage', 50)
            ->assertJsonPath('audit.dirty_percentage', 50)
            ->assertJsonPath('audit.dimensions.completeness.score', 90)
            ->assertJsonPath('audit.dimensions.uniqueness.score', 90)
            ->assertJsonPath('audit.dimensions.consistency.score', 90)
            ->assertJsonPath('audit.dimensions.validity.score', 90)
            ->assertJsonPath('audit.dimensions.accuracy.score', 90)
            ->assertJsonPath('audit.overall_score', 90);

        // Zero DB pollution before commit
        expect(Siswa::count())->toBe(0);

        // Commit hanya 250 baris valid ke DB
        $commitFile = new UploadedFile($siswaPath, '01_siswa_uji.csv', 'text/csv', null, true);
        $this->actingAs($admin)->post('/siswa/import', ['file' => $commitFile])
            ->assertRedirect('/siswa');
        expect(Siswa::count())->toBe(250);

        // Post-Validation via BI DataQualityEvaluatorService -> 100.0%
        $postEval = app(DataQualityEvaluatorService::class)->evaluateAll();
        expect($postEval['summary'])->toBe(100.0);

        // 2. Verifikasi seluruh endpoint /import/preview pada 10 modul lainnya mengembalikan JSON 200 OK tanpa menyimpan
        $otherSamples = [
            ['/guru/import/preview', '03_guru_uji.csv'],
            ['/karyawan/import/preview', '04_karyawan_uji.csv'],
            ['/alumni/import/preview', '05_alumni_uji.csv'],
            ['/kelas/import/preview', '06_kelas_uji.csv'],
            ['/mata-pelajaran/import/preview', '07_mata_pelajaran_uji.csv'],
            ['/bangunan/import/preview', '08_bangunan_uji.csv'],
            ['/ruang/import/preview', '09_ruang_uji.csv'],
            ['/ekstrakurikuler/import/preview', '10_ekstrakurikuler_uji.csv'],
            ['/vendor/import/preview', '11_vendor_uji.csv'],
            ['/guru-mapel/import/preview', '12_guru_mapel_uji.csv'],
        ];

        foreach ($otherSamples as [$endpoint, $filename]) {
            $upload = new UploadedFile($tempDir.'/'.$filename, $filename, 'text/csv', null, true);
            $this->actingAs($admin)->post($endpoint, ['file' => $upload])
                ->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonStructure([
                    'audit' => [
                        'total_rows', 'valid_rows', 'invalid_rows',
                        'clean_percentage', 'dirty_percentage', 'overall_score',
                        'dimensions', 'row_issues',
                    ],
                ]);
        }

        // Pastikan tidak ada ruang/vendor baru hasil preview saja
        expect(Ruang::count())->toBe(0)
            ->and(Vendor::count())->toBe(0)
            ->and(Ekstrakurikuler::count())->toBe(0);
    } finally {
        File::deleteDirectory($tempDir);
    }
});

test('non-csv entities enforce pre-validation via api and achieve 100 percent post-validation in evaluator', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    Sanctum::actingAs($admin);

    // 1. Units: invalid lowercase/deprecated jenjang ditolak 422, valid 201
    $this->postJson('/api/v1/units', [
        'kode_unit' => 'smp',
        'nama_unit' => '',
        'jenjang' => 'BOARDING',
    ])->assertStatus(422);

    $unitRes = $this->postJson('/api/v1/units', [
        'kode_unit' => 'SMP',
        'nama_unit' => 'SMP Putra Harapan',
        'jenjang' => 'SMP',
        'is_aktif' => true,
    ])->assertStatus(201);
    $unitId = $unitRes->json('data.id');

    // 2. Tahun Ajaran: tanggal_selesai <= tanggal_mulai ditolak 422, valid 201
    $this->postJson('/api/v1/tahun-ajaran', [
        'kode' => 'TA-ERR',
        'nama' => 'TA Error',
        'semester' => 'ganjil',
        'tanggal_mulai' => '2026-12-20',
        'tanggal_selesai' => '2026-07-13',
    ])->assertStatus(422);

    $taRes = $this->postJson('/api/v1/tahun-ajaran', [
        'kode' => 'TA-2026-GJL',
        'nama' => '2026/2027 Ganjil',
        'semester' => 'ganjil',
        'tanggal_mulai' => '2026-07-13',
        'tanggal_selesai' => '2026-12-20',
        'is_aktif' => true,
    ])->assertStatus(201);
    $taId = $taRes->json('data.id');

    // 3. Anggota Kelas: melebihi kapasitas kelas (1) ditolak 422, valid (1) 201
    $guru = Karyawan::factory()->create(['unit_id' => $unitId, 'role' => 'guru', 'is_aktif' => true]);
    $kelas = Kelas::create([
        'kode_kelas' => 'KLS-7A', 'nama_kelas' => '7A', 'tingkat' => 7,
        'unit_id' => $unitId, 'tahun_ajaran_id' => $taId, 'kapasitas' => 1,
    ]);
    $s1 = Siswa::factory()->create(['unit_id' => $unitId, 'tanggal_lahir' => now()->subYears(13)->format('Y-m-d')]);
    $s2 = Siswa::factory()->create(['unit_id' => $unitId, 'tanggal_lahir' => now()->subYears(13)->format('Y-m-d')]);

    $this->postJson("/api/v1/kelas/{$kelas->id}/siswa", [
        'siswa_ids' => [$s1->id, $s2->id],
    ])->assertStatus(422);

    $this->postJson("/api/v1/kelas/{$kelas->id}/siswa", [
        'siswa_ids' => [$s1->id],
    ])->assertStatus(201);

    // 4. Jadwal Pelajaran: jam selesai < jam mulai ditolak 422, valid 201
    $mapel = MataPelajaran::factory()->create(['unit_id' => $unitId]);
    $this->postJson('/api/v1/jadwal-pelajaran', [
        'kelas_id' => $kelas->id,
        'mata_pelajaran_id' => $mapel->id,
        'guru_id' => $guru->id,
        'hari' => 'senin',
        'jam_mulai' => '09:00',
        'jam_selesai' => '08:00',
    ])->assertStatus(422);

    $this->postJson('/api/v1/jadwal-pelajaran', [
        'kelas_id' => $kelas->id,
        'mata_pelajaran_id' => $mapel->id,
        'guru_id' => $guru->id,
        'hari' => 'senin',
        'jam_mulai' => '07:00',
        'jam_selesai' => '08:20',
    ])->assertStatus(201);

    // 5. Kurikulum & Ekstrakurikuler API pre-validation
    $this->postJson('/api/v1/kurikulum', [
        'kode_kurikulum' => '',
        'nama_kurikulum' => 'Kurikulum Tanpa Kode',
    ])->assertStatus(422);

    $kurRes = $this->postJson('/api/v1/kurikulum', [
        'kode_kurikulum' => 'KUMER-API',
        'nama_kurikulum' => 'Kurikulum Merdeka API',
        'is_aktif' => true,
        'mata_pelajaran_ids' => [$mapel->id],
    ])->assertStatus(201);
    expect($kurRes->json('data.kode_kurikulum'))->toBe('KUMER-API');

    $this->postJson('/api/v1/ekstrakurikuler', [
        'kode_ekskul' => 'PRM-ERR',
        'nama_ekskul' => 'Pramuka Error Jam',
        'unit_id' => $unitId,
        'kategori' => 'wajib',
        'hari' => 'jumat',
        'jam_mulai' => '16:30',
        'jam_selesai' => '15:00',
    ])->assertStatus(422);

    $kurId = $kurRes->json('data.id');

    $this->postJson('/api/v1/ekstrakurikuler', [
        'kode_ekskul' => 'PRM-API',
        'nama_ekskul' => 'Pramuka Wajib API',
        'unit_id' => $unitId,
        'kurikulum_ids' => [$kurId],
        'wajib_kurikulum_ids' => [$kurId],
        'pembina_id' => $guru->id,
        'hari' => 'jumat',
        'jam_mulai' => '15:00',
        'jam_selesai' => '16:30',
        'lokasi' => 'Lapangan Utama',
        'kategori' => 'wajib',
        'is_aktif' => true,
    ])->assertStatus(201);

    $eval = app(DataQualityEvaluatorService::class)->evaluateAll();
    expect($eval['summary'])->toBe(100.0);
});
