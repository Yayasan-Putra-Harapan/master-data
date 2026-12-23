<?php

use App\Models\Bangunan;
use App\Models\GuruMapel;
use App\Models\JadwalPelajaran;
use App\Models\Karyawan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Ruang;
use App\Models\TahunAjaran;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\UploadedFile;

test('plotting guru mapel supports team teaching, multi-mapel per guru, and enforces same-unit rules', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $unitSmp = Unit::factory()->create(['kode_unit' => 'SMP', 'jenjang' => 'SMP']);
    $unitSma = Unit::factory()->create(['kode_unit' => 'SMA', 'jenjang' => 'SMA']);

    $ta = TahunAjaran::create([
        'kode' => 'TA-2026-GJL',
        'nama' => '2026/2027 Ganjil',
        'semester' => 'ganjil',
        'tanggal_mulai' => '2026-07-13',
        'tanggal_selesai' => '2026-12-18',
        'is_aktif' => true,
    ]);

    $kelas7A = Kelas::create([
        'kode_kelas' => 'KLS-SMP-7A',
        'nama_kelas' => 'Kelas 7A',
        'tingkat' => 7,
        'unit_id' => $unitSmp->id,
        'tahun_ajaran_id' => $ta->id,
        'kapasitas' => 30,
    ]);

    $mapelMat = MataPelajaran::create([
        'kode_mapel' => 'MAT-SMP',
        'nama_mapel' => 'Matematika',
        'unit_id' => $unitSmp->id,
        'kelompok' => 'wajib',
        'beban_jam' => 4,
    ]);

    $mapelIpa = MataPelajaran::create([
        'kode_mapel' => 'IPA-SMP',
        'nama_mapel' => 'IPA Terpadu',
        'unit_id' => $unitSmp->id,
        'kelompok' => 'wajib',
        'beban_jam' => 4,
    ]);

    $mapelSma = MataPelajaran::create([
        'kode_mapel' => 'FIS-SMA',
        'nama_mapel' => 'Fisika SMA',
        'unit_id' => $unitSma->id,
        'kelompok' => 'wajib',
        'beban_jam' => 4,
    ]);

    $guru1 = Karyawan::factory()->create(['unit_id' => $unitSmp->id, 'role' => 'guru', 'nip' => '19880101001', 'is_aktif' => true]);
    $guru2 = Karyawan::factory()->create(['unit_id' => $unitSmp->id, 'role' => 'guru', 'nip' => '19880101002', 'is_aktif' => true]);
    $staf = Karyawan::factory()->create(['unit_id' => $unitSmp->id, 'role' => 'staf', 'is_aktif' => true]);
    $guruSma = Karyawan::factory()->create(['unit_id' => $unitSma->id, 'role' => 'guru', 'is_aktif' => true]);

    $this->actingAs($admin)->get('/guru-mapel')->assertStatus(200);

    // 1. Team teaching via bulk endpoint: 2 teachers for Matematika in Kelas 7A
    $this->actingAs($admin)->post('/guru-mapel/bulk', [
        'kelas_id' => $kelas7A->id,
        'mata_pelajaran_id' => $mapelMat->id,
        'guru_ids' => [$guru1->id, $guru2->id],
    ])->assertRedirect();

    expect(GuruMapel::where('kelas_id', $kelas7A->id)->where('mata_pelajaran_id', $mapelMat->id)->count())->toBe(2);

    // 2. Same teacher (guru1) can teach another subject (IPA) in the same class
    $this->actingAs($admin)->post('/guru-mapel', [
        'kelas_id' => $kelas7A->id,
        'mata_pelajaran_id' => $mapelIpa->id,
        'guru_id' => $guru1->id,
    ])->assertRedirect();

    expect(GuruMapel::where('kelas_id', $kelas7A->id)->where('guru_id', $guru1->id)->count())->toBe(2);

    // 3. Duplicate exact (kelas, mapel, guru) rejected
    $this->actingAs($admin)->post('/guru-mapel', [
        'kelas_id' => $kelas7A->id,
        'mata_pelajaran_id' => $mapelIpa->id,
        'guru_id' => $guru1->id,
    ])->assertSessionHasErrors('guru_id');

    // 4. Cross-unit mapel rejected
    $this->actingAs($admin)->post('/guru-mapel', [
        'kelas_id' => $kelas7A->id,
        'mata_pelajaran_id' => $mapelSma->id,
        'guru_id' => $guru1->id,
    ])->assertSessionHasErrors('mata_pelajaran_id');

    // 5. Cross-unit teacher rejected
    $this->actingAs($admin)->post('/guru-mapel', [
        'kelas_id' => $kelas7A->id,
        'mata_pelajaran_id' => $mapelMat->id,
        'guru_id' => $guruSma->id,
    ])->assertSessionHasErrors('guru_id');

    // 6. Non-guru employee rejected
    $this->actingAs($admin)->post('/guru-mapel', [
        'kelas_id' => $kelas7A->id,
        'mata_pelajaran_id' => $mapelMat->id,
        'guru_id' => $staf->id,
    ])->assertSessionHasErrors('guru_id');

    // 7. CSV template, export, and import
    $this->actingAs($admin)->get('/guru-mapel/template')->assertStatus(200);
    $this->actingAs($admin)->get('/guru-mapel/export')->assertStatus(200);

    $csv = "kode_kelas,kode_mapel,nip_guru,keterangan\n";
    $csv .= "KLS-SMP-7A,IPA-SMP,19880101002,Team Teaching IPA\n";
    $file = UploadedFile::fake()->createWithContent('guru_mapel.csv', $csv);

    $this->actingAs($admin)->post('/guru-mapel/import', ['file' => $file])->assertRedirect('/guru-mapel');
    $this->assertDatabaseHas('guru_mapel', [
        'kelas_id' => $kelas7A->id,
        'mata_pelajaran_id' => $mapelIpa->id,
        'guru_id' => $guru2->id,
    ]);

    // 8. Nested API endpoint returns all assignments for class
    $token = $admin->createToken('lms-token')->plainTextToken;
    $apiRes = $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson("/api/v1/kelas/{$kelas7A->id}/guru-mapel")
        ->assertStatus(200)
        ->json('data');

    expect($apiRes)->toHaveCount(4);
});

test('jadwal pelajaran enforces class, teacher, and room conflict validation and supports api endpoints', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $unit = Unit::factory()->create(['kode_unit' => 'SMA', 'jenjang' => 'SMA']);

    $ta = TahunAjaran::create([
        'kode' => 'TA-2026-BRD',
        'nama' => '2026/2027 Boarding',
        'semester' => 'ganjil',
        'tanggal_mulai' => '2026-07-13',
        'tanggal_selesai' => '2026-12-18',
        'is_aktif' => true,
    ]);

    $kelasA = Kelas::create([
        'kode_kelas' => 'KLS-BRD-10A',
        'nama_kelas' => 'Kelas 10A',
        'tingkat' => 10,
        'unit_id' => $unit->id,
        'tahun_ajaran_id' => $ta->id,
        'kapasitas' => 25,
    ]);

    $kelasB = Kelas::create([
        'kode_kelas' => 'KLS-BRD-10B',
        'nama_kelas' => 'Kelas 10B',
        'tingkat' => 10,
        'unit_id' => $unit->id,
        'tahun_ajaran_id' => $ta->id,
        'kapasitas' => 25,
    ]);

    $mapel1 = MataPelajaran::create([
        'kode_mapel' => 'THZ-BRD',
        'nama_mapel' => 'Tahfidz',
        'unit_id' => $unit->id,
        'kelompok' => 'muatan_lokal',
        'beban_jam' => 4,
    ]);

    $mapel2 = MataPelajaran::create([
        'kode_mapel' => 'ARB-BRD',
        'nama_mapel' => 'Bahasa Arab',
        'unit_id' => $unit->id,
        'kelompok' => 'muatan_lokal',
        'beban_jam' => 3,
    ]);

    $guruA = Karyawan::factory()->create(['unit_id' => $unit->id, 'role' => 'guru', 'is_aktif' => true]);
    $guruB = Karyawan::factory()->create(['unit_id' => $unit->id, 'role' => 'guru', 'is_aktif' => true]);

    $bangunan = Bangunan::factory()->create(['unit_id' => $unit->id]);
    $ruang1 = Ruang::factory()->create(['bangunan_id' => $bangunan->id, 'kode_ruang' => 'R-BRD-1']);
    $ruang2 = Ruang::factory()->create(['bangunan_id' => $bangunan->id, 'kode_ruang' => 'R-BRD-2']);

    $this->actingAs($admin)->get('/jadwal-pelajaran')->assertStatus(200);

    // 1. Create schedule on Minggu (Sunday allowed) 07:00 - 08:30 -> auto-creates guru_mapel
    $this->actingAs($admin)->post('/jadwal-pelajaran', [
        'kelas_id' => $kelasA->id,
        'mata_pelajaran_id' => $mapel1->id,
        'guru_id' => $guruA->id,
        'ruang_id' => $ruang1->id,
        'hari' => 'minggu',
        'jam_ke' => 1,
        'jam_mulai' => '07:00',
        'jam_selesai' => '08:30',
    ])->assertRedirect();

    $jadwal1 = JadwalPelajaran::firstOrFail();
    expect($jadwal1->guru_mapel_id)->not->toBeNull();
    $this->assertDatabaseHas('guru_mapel', [
        'id' => $jadwal1->guru_mapel_id,
        'kelas_id' => $kelasA->id,
        'mata_pelajaran_id' => $mapel1->id,
        'guru_id' => $guruA->id,
    ]);

    // 2. Class conflict (same class, overlapping time 08:00 - 09:00)
    $this->actingAs($admin)->post('/jadwal-pelajaran', [
        'kelas_id' => $kelasA->id,
        'mata_pelajaran_id' => $mapel2->id,
        'guru_id' => $guruB->id,
        'ruang_id' => $ruang2->id,
        'hari' => 'minggu',
        'jam_mulai' => '08:00',
        'jam_selesai' => '09:00',
    ])->assertSessionHasErrors('jam_mulai');

    // 3. Teacher conflict (guruA in kelasB, overlapping time 07:30 - 08:45)
    $this->actingAs($admin)->post('/jadwal-pelajaran', [
        'kelas_id' => $kelasB->id,
        'mata_pelajaran_id' => $mapel2->id,
        'guru_id' => $guruA->id,
        'ruang_id' => $ruang2->id,
        'hari' => 'minggu',
        'jam_mulai' => '07:30',
        'jam_selesai' => '08:45',
    ])->assertSessionHasErrors('guru_id');

    // 4. Room conflict (ruang1 in kelasB with guruB, overlapping time 08:00 - 09:00)
    $this->actingAs($admin)->post('/jadwal-pelajaran', [
        'kelas_id' => $kelasB->id,
        'mata_pelajaran_id' => $mapel2->id,
        'guru_id' => $guruB->id,
        'ruang_id' => $ruang1->id,
        'hari' => 'minggu',
        'jam_mulai' => '08:00',
        'jam_selesai' => '09:00',
    ])->assertSessionHasErrors('ruang_id');

    // 5. Adjacent slot (08:30 - 09:30) succeeds without conflict
    $this->actingAs($admin)->post('/jadwal-pelajaran', [
        'kelas_id' => $kelasA->id,
        'mata_pelajaran_id' => $mapel2->id,
        'guru_id' => $guruA->id,
        'ruang_id' => $ruang1->id,
        'hari' => 'minggu',
        'jam_ke' => 2,
        'jam_mulai' => '08:30',
        'jam_selesai' => '09:30',
    ])->assertRedirect();

    // 6. Updating own schedule slot does not self-conflict
    $this->actingAs($admin)->put("/jadwal-pelajaran/{$jadwal1->id}", [
        'kelas_id' => $kelasA->id,
        'mata_pelajaran_id' => $mapel1->id,
        'guru_id' => $guruA->id,
        'ruang_id' => $ruang1->id,
        'hari' => 'minggu',
        'jam_ke' => 1,
        'jam_mulai' => '07:15',
        'jam_selesai' => '08:30',
    ])->assertRedirect();

    // 7. Export, print view, and API endpoints
    $this->actingAs($admin)->get('/jadwal-pelajaran/export')->assertStatus(200);
    $this->actingAs($admin)->get("/jadwal-pelajaran/cetak?kelas_id={$kelasA->id}")->assertStatus(200);

    $token = $admin->createToken('lms-token')->plainTextToken;
    $client = $this->withHeader('Authorization', "Bearer {$token}");

    $apiList = $client->getJson("/api/v1/kelas/{$kelasA->id}/jadwal")
        ->assertStatus(200)
        ->json('data');

    expect($apiList)->toHaveCount(2)
        ->and($apiList[0]['jam_mulai'])->toBe('07:15')
        ->and($apiList[1]['jam_mulai'])->toBe('08:30');

    // API returns 422 on conflict
    $client->postJson('/api/v1/jadwal-pelajaran', [
        'kelas_id' => $kelasB->id,
        'mata_pelajaran_id' => $mapel2->id,
        'guru_id' => $guruA->id,
        'hari' => 'minggu',
        'jam_mulai' => '07:30',
        'jam_selesai' => '08:00',
    ])->assertStatus(422)->assertJsonValidationErrors(['guru_id']);
});

test('operator unit scoping restricts guru mapel and jadwal pelajaran to assigned unit', function () {
    $unitA = Unit::factory()->create(['kode_unit' => 'SD', 'jenjang' => 'SD']);
    $unitB = Unit::factory()->create(['kode_unit' => 'SMP', 'jenjang' => 'SMP']);
    $operatorA = User::factory()->operator()->create(['unit_id' => $unitA->id]);

    $ta = TahunAjaran::create([
        'kode' => 'TA-2026-OP',
        'nama' => '2026/2027',
        'semester' => 'ganjil',
        'tanggal_mulai' => '2026-07-13',
        'tanggal_selesai' => '2026-12-18',
        'is_aktif' => true,
    ]);

    $kelasB = Kelas::create([
        'kode_kelas' => 'KLS-SMP-OP',
        'nama_kelas' => 'Kelas SMP',
        'tingkat' => 7,
        'unit_id' => $unitB->id,
        'tahun_ajaran_id' => $ta->id,
        'kapasitas' => 30,
    ]);

    $mapelB = MataPelajaran::create([
        'kode_mapel' => 'BIN-SMP-OP',
        'nama_mapel' => 'Bahasa Indonesia',
        'unit_id' => $unitB->id,
        'kelompok' => 'wajib',
        'beban_jam' => 4,
    ]);

    $guruB = Karyawan::factory()->create(['unit_id' => $unitB->id, 'role' => 'guru', 'is_aktif' => true]);

    $this->actingAs($operatorA)->post('/guru-mapel', [
        'kelas_id' => $kelasB->id,
        'mata_pelajaran_id' => $mapelB->id,
        'guru_id' => $guruB->id,
    ])->assertStatus(403);

    $this->actingAs($operatorA)->post('/jadwal-pelajaran', [
        'kelas_id' => $kelasB->id,
        'mata_pelajaran_id' => $mapelB->id,
        'guru_id' => $guruB->id,
        'hari' => 'senin',
        'jam_mulai' => '07:00',
        'jam_selesai' => '08:00',
    ])->assertStatus(403);
});

test('database seeder and akademik plotting seeder populate rombel, guru mapel, and conflict-free jadwal idempotently', function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);

    $activeTA = TahunAjaran::where('is_aktif', true)->firstOrFail();
    $activeClasses = Kelas::where('tahun_ajaran_id', $activeTA->id)->get();

    expect($activeClasses)->not->toBeEmpty();

    $smpUnit = Unit::where('jenjang', 'SMP')->first();
    $smaUnit = Unit::where('jenjang', 'SMA')->first();
    expect($smpUnit)->not->toBeNull()
        ->and($smaUnit)->not->toBeNull()
        ->and(Unit::whereIn('jenjang', ['TPA', 'PG', 'SD', 'SMP', 'SMA'])->count())->toBe(5)
        ->and(Unit::where('jenjang', 'TK')->count())->toBe(0);
    expect(Kelas::where('unit_id', $smpUnit->id)->pluck('tingkat')->unique()->sort()->values()->all())->toBe([7, 8, 9]);
    expect(Kelas::where('unit_id', $smaUnit->id)->pluck('tingkat')->unique()->sort()->values()->all())->toBe([10, 11, 12]);
    expect(\App\Models\Siswa::where('is_boarding', true)->count())->toBeGreaterThanOrEqual(1);
    expect(\App\Models\Kurikulum::count())->toBe(2);
    expect(\App\Models\Ekstrakurikuler::whereHas('kurikulum')->whereNotNull('pembina_id')->whereNotNull('hari')->count())->toBeGreaterThanOrEqual(1);
    expect(\App\Models\Bangunan::whereNull('unit_id')->where('jumlah_lantai', 1)->count())->toBe(1);
    expect(\App\Models\Bangunan::whereNotNull('unit_id')->where('jumlah_lantai', 2)->count())->toBe(5);
    expect(\App\Models\Alumni::count())->toBe(25);
    expect(\App\Models\Vendor::count())->toBe(6);

    // 1. Setiap kelas di tahun ajaran aktif punya minimal 1 siswa & tidak ada siswa ganda aktif di >1 kelas
    foreach ($activeClasses as $kelas) {
        $activeCount = \App\Models\AnggotaKelas::where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $activeTA->id)
            ->where('status', 'aktif')
            ->count();
        expect($activeCount)->toBeGreaterThanOrEqual(1);
    }

    $duplicateActiveEnrollments = \App\Models\AnggotaKelas::query()
        ->selectRaw('siswa_id, COUNT(*) as total')
        ->where('tahun_ajaran_id', $activeTA->id)
        ->where('status', 'aktif')
        ->groupBy('siswa_id')
        ->havingRaw('COUNT(*) > 1')
        ->count();
    expect($duplicateActiveEnrollments)->toBe(0);

    // 2. Plotting Guru Mapel terisi di setiap kelas tanpa team teaching (tepat 1 guru per kelas & mapel)
    foreach ($activeClasses as $kelas) {
        $gmCount = GuruMapel::where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $activeTA->id)
            ->where('is_aktif', true)
            ->count();
        expect($gmCount)->toBeGreaterThanOrEqual(1);
    }

    $hasTeamTeaching = GuruMapel::query()
        ->selectRaw('kelas_id, mata_pelajaran_id, COUNT(*) as total')
        ->where('tahun_ajaran_id', $activeTA->id)
        ->where('is_aktif', true)
        ->groupBy('kelas_id', 'mata_pelajaran_id')
        ->havingRaw('COUNT(*) >= 2')
        ->exists();
    expect($hasTeamTeaching)->toBeFalse();

    // 3. Jadwal Pelajaran terisi untuk tiap kelas & 100% bebas bentrok kelas/guru/ruang + unit valid
    $jadwalService = app(\App\Services\JadwalPelajaranService::class);
    $seededSchedules = JadwalPelajaran::where('tahun_ajaran_id', $activeTA->id)->get();
    expect($seededSchedules)->not->toBeEmpty();

    foreach ($activeClasses as $kelas) {
        $classJadwalCount = JadwalPelajaran::where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $activeTA->id)
            ->where('is_aktif', true)
            ->count();
        expect($classJadwalCount)->toBeGreaterThanOrEqual(1);
    }

    foreach ($seededSchedules as $jadwal) {
        expect($jadwal->guru_mapel_id)->not->toBeNull();
        $errors = $jadwalService->validateSchedule([
            'kelas_id' => $jadwal->kelas_id,
            'mata_pelajaran_id' => $jadwal->mata_pelajaran_id,
            'guru_id' => $jadwal->guru_id,
            'guru_mapel_id' => $jadwal->guru_mapel_id,
            'ruang_id' => $jadwal->ruang_id,
            'hari' => $jadwal->hari,
            'jam_mulai' => $jadwal->jam_mulai,
            'jam_selesai' => $jadwal->jam_selesai,
            'is_aktif' => $jadwal->is_aktif,
        ], $jadwal->id);
        expect($errors)->toBe([]);
    }

    // 4. Jalankan ulang AkademikPlottingSeeder -> idempoten (tidak menggandakan data)
    $snapshot = [
        'siswa' => \App\Models\Siswa::count(),
        'karyawan' => Karyawan::count(),
        'anggota' => \App\Models\AnggotaKelas::count(),
        'guru_mapel' => GuruMapel::count(),
        'jadwal' => JadwalPelajaran::count(),
    ];

    $this->seed(\Database\Seeders\AkademikPlottingSeeder::class);

    expect(\App\Models\Siswa::count())->toBe($snapshot['siswa'])
        ->and(Karyawan::count())->toBe($snapshot['karyawan'])
        ->and(\App\Models\AnggotaKelas::count())->toBe($snapshot['anggota'])
        ->and(GuruMapel::count())->toBe($snapshot['guru_mapel'])
        ->and(JadwalPelajaran::count())->toBe($snapshot['jadwal']);

    // 5. Siswa aktif baru yang belum masuk rombel otomatis di-plot saat seeder dijalankan ulang
    $sdUnit = Unit::where('kode_unit', 'SD')->firstOrFail();
    $newStudent = \App\Models\Siswa::factory()->create([
        'unit_id' => $sdUnit->id,
        'status' => 'aktif',
    ]);

    $this->seed(\Database\Seeders\AkademikPlottingSeeder::class);

    $newEnrollment = \App\Models\AnggotaKelas::where('siswa_id', $newStudent->id)
        ->where('tahun_ajaran_id', $activeTA->id)
        ->where('status', 'aktif')
        ->with('kelas')
        ->first();

    expect($newEnrollment)->not->toBeNull()
        ->and((int) $newEnrollment->kelas?->unit_id)->toBe((int) $sdUnit->id);

    $seededDays = JadwalPelajaran::where('tahun_ajaran_id', $activeTA->id)->pluck('hari')->unique()->all();
    expect($seededDays)->toContain('senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu');

    // Hapus siswa sintetis sementara sebelum cek Data Quality 100% dataset realistis
    \App\Models\AnggotaKelas::where('siswa_id', $newStudent->id)->forceDelete();
    $newStudent->forceDelete();

    $quality = app(\App\Services\DataQualityEvaluatorService::class)->evaluateAll();
    expect($quality['summary'])->toBe(100.0);
});

test('kurikulum supports global tahun ajaran default and per-unit override in guru mapel and jadwal pelajaran', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $unitSmp = Unit::factory()->create(['kode_unit' => 'SMP', 'jenjang' => 'SMP']);
    $unitSma = Unit::factory()->create(['kode_unit' => 'SMA', 'jenjang' => 'SMA']);
    $operatorSmp = User::factory()->create(['role' => 'operator', 'unit_id' => $unitSmp->id]);

    $kumer = \App\Models\Kurikulum::create([
        'kode_kurikulum' => 'KUMER-2026',
        'nama_kurikulum' => 'Kurikulum Merdeka 2026',
        'is_aktif' => true,
    ]);
    $k13 = \App\Models\Kurikulum::create([
        'kode_kurikulum' => 'K13-2013',
        'nama_kurikulum' => 'Kurikulum 2013',
        'is_aktif' => true,
    ]);

    $mapelSmpKumer = MataPelajaran::factory()->create(['unit_id' => $unitSmp->id, 'kode_mapel' => 'INF-SMP']);
    $mapelSmpK13 = MataPelajaran::factory()->create(['unit_id' => $unitSmp->id, 'kode_mapel' => 'TIK-SMP']);
    $mapelSmaK13 = MataPelajaran::factory()->create(['unit_id' => $unitSma->id, 'kode_mapel' => 'MAT-SMA']);
    $mapelSmaKumer = MataPelajaran::factory()->create(['unit_id' => $unitSma->id, 'kode_mapel' => 'KKA-SMA']);

    $kumer->mataPelajaran()->sync([$mapelSmpKumer->id, $mapelSmaKumer->id]);
    $k13->mataPelajaran()->sync([$mapelSmpK13->id, $mapelSmaK13->id]);

    // Default TA = KUMER-2026, namun SMA menggunakan override K13-2013 dalam tahun ajaran yang sama
    $this->actingAs($admin)->post('/tahun-ajaran', [
        'kode' => 'TA-2026-MULTI',
        'nama' => 'Tahun Ajaran Multi Kurikulum',
        'semester' => 'ganjil',
        'tanggal_mulai' => '2026-07-13',
        'tanggal_selesai' => '2026-12-18',
        'is_aktif' => true,
        'kurikulum_id' => $kumer->id,
        'unit_kurikulum' => [
            ['unit_id' => $unitSma->id, 'kurikulum_id' => $k13->id],
        ],
    ])->assertRedirect('/tahun-ajaran')->assertSessionHasNoErrors();

    $ta = TahunAjaran::where('kode', 'TA-2026-MULTI')->firstOrFail();
    expect($ta->resolveKurikulumIdForUnit($unitSmp->id))->toBe($kumer->id)
        ->and($ta->resolveKurikulumIdForUnit($unitSma->id))->toBe($k13->id);

    $guruSmp = Karyawan::factory()->create(['unit_id' => $unitSmp->id, 'role' => 'guru', 'is_aktif' => true]);
    $guruSma = Karyawan::factory()->create(['unit_id' => $unitSma->id, 'role' => 'guru', 'is_aktif' => true]);
    $kelasSmp = Kelas::create(['kode_kelas' => 'KLS-7M', 'nama_kelas' => '7M', 'tingkat' => 7, 'unit_id' => $unitSmp->id, 'tahun_ajaran_id' => $ta->id, 'kapasitas' => 30]);
    $kelasSma = Kelas::create(['kode_kelas' => 'KLS-10M', 'nama_kelas' => '10M', 'tingkat' => 10, 'unit_id' => $unitSma->id, 'tahun_ajaran_id' => $ta->id, 'kapasitas' => 30]);

    // Mapel di luar kurikulum aktif unit ditolak, sedangkan mapel sesuai kurikulum unit diterima
    $this->actingAs($admin)->post('/guru-mapel', [
        'kelas_id' => $kelasSmp->id,
        'mata_pelajaran_id' => $mapelSmpK13->id,
        'guru_id' => $guruSmp->id,
    ])->assertSessionHasErrors('mata_pelajaran_id');

    $this->actingAs($admin)->post('/guru-mapel', [
        'kelas_id' => $kelasSma->id,
        'mata_pelajaran_id' => $mapelSmaKumer->id,
        'guru_id' => $guruSma->id,
    ])->assertSessionHasErrors('mata_pelajaran_id');

    $this->actingAs($admin)->post('/guru-mapel', [
        'kelas_id' => $kelasSmp->id,
        'mata_pelajaran_id' => $mapelSmpKumer->id,
        'guru_id' => $guruSmp->id,
    ])->assertSessionHasNoErrors();

    $this->actingAs($admin)->post('/jadwal-pelajaran', [
        'kelas_id' => $kelasSma->id,
        'mata_pelajaran_id' => $mapelSmaK13->id,
        'guru_id' => $guruSma->id,
        'hari' => 'selasa',
        'jam_mulai' => '08:00',
        'jam_selesai' => '09:20',
    ])->assertSessionHasNoErrors();

    // Operator SMP melakukan sync-mapel untuk unitnya tanpa mengganggu mapel SMA pada kurikulum yang sama
    $this->actingAs($operatorSmp)->put("/kurikulum/{$kumer->id}/sync-mapel", [
        'mata_pelajaran_ids' => [$mapelSmpK13->id, $mapelSmpKumer->id],
    ])->assertRedirect();

    $kumer->refresh();
    expect($kumer->mataPelajaran()->where('mata_pelajaran.id', $mapelSmpK13->id)->exists())->toBeTrue()
        ->and($kumer->mataPelajaran()->where('mata_pelajaran.id', $mapelSmaKumer->id)->exists())->toBeTrue();
});

test('schedule conflict detection prevents overlap between jadwal pelajaran and ekstrakurikuler', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $unitSmp = Unit::factory()->create(['kode_unit' => 'SMP', 'jenjang' => 'SMP']);
    $ta = TahunAjaran::create([
        'kode' => 'TA-CONF-2026',
        'nama' => 'TA Konflik 2026',
        'semester' => 'ganjil',
        'tanggal_mulai' => '2026-07-13',
        'tanggal_selesai' => '2026-12-18',
        'is_aktif' => true,
    ]);
    $guru1 = Karyawan::factory()->create(['unit_id' => $unitSmp->id, 'role' => 'guru', 'is_aktif' => true]);
    $guru2 = Karyawan::factory()->create(['unit_id' => $unitSmp->id, 'role' => 'guru', 'is_aktif' => true]);
    $bangunan = \App\Models\Bangunan::factory()->create(['unit_id' => $unitSmp->id, 'kode_bangunan' => 'GDG-CNF']);
    $ruang1 = \App\Models\Ruang::factory()->create(['bangunan_id' => $bangunan->id, 'kode_ruang' => 'R-CNF-1']);
    $ruang2 = \App\Models\Ruang::factory()->create(['bangunan_id' => $bangunan->id, 'kode_ruang' => 'R-CNF-2']);
    $kelas = Kelas::create(['kode_kelas' => 'KLS-CNF', 'nama_kelas' => '7C', 'tingkat' => 7, 'unit_id' => $unitSmp->id, 'tahun_ajaran_id' => $ta->id, 'kapasitas' => 30]);
    $mapel = MataPelajaran::factory()->create(['unit_id' => $unitSmp->id]);

    // 1. Buat Jadwal Pelajaran aktif Jumat 14:00-15:30 memakai guru1 & ruang1
    $this->actingAs($admin)->post('/jadwal-pelajaran', [
        'kelas_id' => $kelas->id,
        'mata_pelajaran_id' => $mapel->id,
        'guru_id' => $guru1->id,
        'ruang_id' => $ruang1->id,
        'hari' => 'jumat',
        'jam_mulai' => '14:00',
        'jam_selesai' => '15:30',
        'is_aktif' => true,
    ])->assertSessionHasNoErrors();

    // 2. Ekskul bentrok pembina & ruang dengan Jadwal Pelajaran harus ditolak
    $this->actingAs($admin)->post('/ekstrakurikuler', [
        'kode_ekskul' => 'EKS-CNF-1',
        'nama_ekskul' => 'Musik Bentrok',
        'unit_id' => $unitSmp->id,
        'pembina_id' => $guru1->id,
        'ruang_id' => $ruang1->id,
        'hari' => 'jumat',
        'jam_mulai' => '15:00',
        'jam_selesai' => '16:30',
        'kategori' => 'pilihan',
        'is_aktif' => true,
    ])->assertSessionHasErrors(['pembina_id', 'ruang_id']);

    // 3. Slot tepat bersebelahan (15:30-16:30) diterima, lalu Ekskul tsb memblokir Jadwal Pelajaran baru yang tumpang tindih
    $this->actingAs($admin)->post('/ekstrakurikuler', [
        'kode_ekskul' => 'EKS-OK-1',
        'nama_ekskul' => 'Musik Sore',
        'unit_id' => $unitSmp->id,
        'pembina_id' => $guru2->id,
        'ruang_id' => $ruang2->id,
        'hari' => 'sabtu',
        'jam_mulai' => '09:00',
        'jam_selesai' => '10:30',
        'kategori' => 'pilihan',
        'is_aktif' => true,
    ])->assertSessionHasNoErrors();

    $this->actingAs($admin)->post('/jadwal-pelajaran', [
        'kelas_id' => $kelas->id,
        'mata_pelajaran_id' => $mapel->id,
        'guru_id' => $guru2->id,
        'ruang_id' => $ruang2->id,
        'hari' => 'sabtu',
        'jam_mulai' => '09:30',
        'jam_selesai' => '11:00',
        'is_aktif' => true,
    ])->assertSessionHasErrors(['guru_id', 'ruang_id']);
});

test('yayasan realistic command safely replaces dummy master data while preserving api tokens and admins and supports nullable bangunan unit', function () {
    $superadmin = User::factory()->create([
        'role' => 'superadmin',
        'email' => 'ketua.prod@putraharapan.sch.id',
        'password' => \Illuminate\Support\Facades\Hash::make('rahasia-prod'),
    ]);
    $oldTk = Unit::factory()->create(['kode_unit' => 'TK', 'nama_unit' => 'TK Lama', 'jenjang' => 'TK']);
    $oldPg = Unit::factory()->create(['kode_unit' => 'PG', 'nama_unit' => 'PG Lama', 'jenjang' => 'PG']);
    $operator = User::factory()->create(['role' => 'operator', 'unit_id' => $oldTk->id]);
    $plainToken = $superadmin->createToken('SIA Production Client')->plainTextToken;

    $oldDummySiswa = \App\Models\Siswa::factory()->create(['unit_id' => $oldTk->id, 'nama_lengkap' => 'John Doe Dummy']);
    $dummyUser = User::factory()->create(['role' => 'siswa', 'siswa_id' => $oldDummySiswa->id, 'unit_id' => $oldTk->id]);

    $this->artisan('yayasan:seed-realistic', [
        '--replace-master' => true,
        '--skip-user-sync' => true,
        '--force' => true,
    ])->assertExitCode(0);

    // Token API, superadmin custom password, dan operator tetap terjaga; operator TK dipindahkan aman ke PG
    expect(\Laravel\Sanctum\PersonalAccessToken::count())->toBe(1)
        ->and(\Illuminate\Support\Facades\Hash::check('rahasia-prod', $superadmin->fresh()->password))->toBeTrue()
        ->and((int) $operator->fresh()->unit_id)->toBe((int) $oldPg->id)
        ->and(User::whereKey($dummyUser->id)->exists())->toBeFalse()
        ->and(Unit::where('kode_unit', 'TK')->exists())->toBeFalse()
        ->and(\App\Models\Siswa::where('nama_lengkap', 'John Doe Dummy')->exists())->toBeFalse();

    // API tetap langsung bekerja memakai token sebelum reset master
    $this->withHeader('Authorization', "Bearer {$plainToken}")
        ->getJson('/api/v1/units')
        ->assertStatus(200);

    // Jumlah dataset Banyumas sesuai spesifikasi yayasan
    $unitMap = Unit::pluck('id', 'kode_unit');
    expect(\App\Models\Siswa::where('unit_id', $unitMap['TPA'])->where('status', 'aktif')->count())->toBe(32)
        ->and(\App\Models\Siswa::where('unit_id', $unitMap['PG'])->where('status', 'aktif')->count())->toBe(50)
        ->and(\App\Models\Siswa::where('unit_id', $unitMap['SD'])->where('status', 'aktif')->count())->toBe(200)
        ->and(\App\Models\Siswa::where('unit_id', $unitMap['SMP'])->where('status', 'aktif')->count())->toBe(100)
        ->and(\App\Models\Siswa::where('unit_id', $unitMap['SMA'])->where('status', 'aktif')->count())->toBe(100)
        ->and(Karyawan::where('unit_id', $unitMap['TPA'])->count())->toBe(10)
        ->and(Karyawan::where('unit_id', $unitMap['PG'])->count())->toBe(10)
        ->and(Karyawan::where('unit_id', $unitMap['SD'])->count())->toBe(20)
        ->and(Karyawan::where('unit_id', $unitMap['SMP'])->count())->toBe(20)
        ->and(Karyawan::where('unit_id', $unitMap['SMA'])->count())->toBe(20);

    // Superadmin dapat membuat gedung yayasan (unit_id null), operator ditolak 403
    $this->actingAs($superadmin)->post('/bangunan', [
        'kode_bangunan' => 'GDG-YYS-NEW',
        'nama_bangunan' => 'Gedung Arsip Yayasan',
        'unit_id' => null,
        'jumlah_lantai' => 1,
        'luas' => 200,
        'kondisi' => 'baik',
    ])->assertRedirect('/bangunan')->assertSessionHasNoErrors();

    $yayasanBldg = \App\Models\Bangunan::where('kode_bangunan', 'GDG-YYS-NEW')->sole();
    expect($yayasanBldg->unit_id)->toBeNull();

    $this->actingAs($operator)->put("/bangunan/{$yayasanBldg->id}", [
        'kode_bangunan' => 'GDG-YYS-NEW',
        'nama_bangunan' => 'Diubah Operator',
        'unit_id' => $oldPg->id,
        'jumlah_lantai' => 1,
        'kondisi' => 'baik',
    ])->assertStatus(403);
});
