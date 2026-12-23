<?php

use App\Models\AnggotaKelas;
use App\Models\Bangunan;
use App\Models\Karyawan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Ruang;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Support\Facades\Hash;

test('superadmin can access all business intelligence routes', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    $this->actingAs($superadmin)->get('/bi')->assertStatus(200);
    $this->actingAs($superadmin)->get('/bi/akademik')->assertStatus(200);
    $this->actingAs($superadmin)->get('/bi/sdm')->assertStatus(200);
    $this->actingAs($superadmin)->get('/bi/sarpras')->assertStatus(200);
    $this->actingAs($superadmin)->get('/data-quality')->assertStatus(200);
    $this->actingAs($superadmin)->get('/bi/export')->assertStatus(200);
});

test('ketua_yayasan and kepala_sekolah redirect to bi overview on login and can view profile', function () {
    $unit = Unit::factory()->create(['kode_unit' => 'SD', 'jenjang' => 'SD']);

    $ketua = User::factory()->create([
        'role' => 'ketua_yayasan',
        'unit_id' => null,
        'password' => Hash::make('secret123'),
    ]);

    $kepsek = User::factory()->create([
        'role' => 'kepala_sekolah',
        'unit_id' => $unit->id,
        'password' => Hash::make('secret123'),
    ]);

    $this->post('/login', ['email' => $ketua->email, 'password' => 'secret123'])
        ->assertRedirect('/bi');
    $this->actingAs($ketua)->get('/profile')->assertStatus(200);
    $this->post('/logout');

    $this->post('/login', ['email' => $kepsek->email, 'password' => 'secret123'])
        ->assertRedirect('/bi');
    $this->actingAs($kepsek)->get('/profile')->assertStatus(200);
});

test('executive bi roles are blocked from backoffice crud routes with 403 while staying authenticated', function () {
    $unit = Unit::factory()->create(['kode_unit' => 'SMP', 'jenjang' => 'SMP']);
    $ketua = User::factory()->create(['role' => 'ketua_yayasan']);
    $kepsek = User::factory()->create(['role' => 'kepala_sekolah', 'unit_id' => $unit->id]);

    $this->actingAs($ketua)->get('/dashboard')->assertStatus(403);
    $this->actingAs($ketua)->get('/siswa')->assertStatus(403);
    $this->assertAuthenticatedAs($ketua);

    $this->actingAs($kepsek)->get('/dashboard')->assertStatus(403);
    $this->actingAs($kepsek)->get('/users')->assertStatus(403);
    $this->assertAuthenticatedAs($kepsek);
});

test('operator and non-portal roles cannot access business intelligence module', function () {
    $operator = User::factory()->operator()->create();
    $siswa = User::factory()->create(['role' => 'siswa']);

    $this->actingAs($operator)->get('/bi')->assertStatus(403);
    $this->actingAs($operator)->get('/data-quality')->assertStatus(403);

    $this->actingAs($siswa)->get('/bi')->assertRedirect('/login');
    $this->assertGuest();
});

test('kepala_sekolah analytics are strictly scoped to their assigned unit even with unit_id override', function () {
    $unitSd = Unit::factory()->create(['kode_unit' => 'SD', 'jenjang' => 'SD']);
    $unitSmp = Unit::factory()->create(['kode_unit' => 'SMP', 'jenjang' => 'SMP']);

    Siswa::factory()->count(3)->create(['unit_id' => $unitSd->id, 'status' => 'aktif', 'angkatan' => 2025]);
    Siswa::factory()->count(5)->create(['unit_id' => $unitSmp->id, 'status' => 'aktif', 'angkatan' => 2025]);

    $kepsekSd = User::factory()->create([
        'role' => 'kepala_sekolah',
        'unit_id' => $unitSd->id,
    ]);

    $response = $this->actingAs($kepsekSd)->get('/bi?unit_id='.$unitSmp->id);
    $response->assertStatus(200);

    $page = $response->viewData('page');
    expect($page['component'])->toBe('Bi/Overview')
        ->and($page['props']['kpis']['total_siswa'])->toBe(3)
        ->and($page['props']['filters']['is_unit_locked'])->toBeTrue()
        ->and($page['props']['filters']['unit_id'])->toBe((string) $unitSd->id)
        ->and($page['props']['units'])->toHaveCount(1);
});

test('bi analytics service accurately aggregates occupancy, sdm, and sarpras across units', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);
    $unit = Unit::factory()->create(['kode_unit' => 'SMA', 'jenjang' => 'SMA']);
    $ta = TahunAjaran::create([
        'kode' => '2025/2026-GJL',
        'nama' => '2025/2026',
        'semester' => 'ganjil',
        'tanggal_mulai' => '2025-07-15',
        'tanggal_selesai' => '2025-12-20',
        'is_aktif' => true,
    ]);

    $guru = Karyawan::factory()->create([
        'unit_id' => $unit->id,
        'role' => 'guru',
        'status_kepegawaian' => 'tetap',
        'pendidikan_terakhir' => 'S1',
        'is_aktif' => true,
    ]);
    Karyawan::factory()->create([
        'unit_id' => $unit->id,
        'role' => 'staf',
        'status_kepegawaian' => 'kontrak',
        'pendidikan_terakhir' => 'D3',
        'is_aktif' => true,
    ]);

    $siswaList = Siswa::factory()->count(4)->create([
        'unit_id' => $unit->id,
        'status' => 'aktif',
        'angkatan' => 2025,
    ]);

    $kelas = Kelas::create([
        'kode_kelas' => 'X-A',
        'nama_kelas' => 'Kelas X A',
        'tingkat' => 10,
        'unit_id' => $unit->id,
        'tahun_ajaran_id' => $ta->id,
        'wali_kelas_id' => $guru->id,
        'kapasitas' => 20,
    ]);

    foreach ($siswaList->take(2) as $siswa) {
        AnggotaKelas::create([
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $ta->id,
            'tanggal_masuk' => '2025-07-15',
            'status' => 'aktif',
        ]);
    }

    MataPelajaran::create([
        'kode_mapel' => 'MAT-X',
        'nama_mapel' => 'Matematika',
        'unit_id' => $unit->id,
        'kelompok' => 'wajib',
        'beban_jam' => 4,
    ]);

    $bangunan = Bangunan::create([
        'kode_bangunan' => 'GD-A',
        'nama_bangunan' => 'Gedung Utama',
        'unit_id' => $unit->id,
        'jumlah_lantai' => 2,
        'kondisi' => 'baik',
    ]);

    Ruang::create([
        'kode_ruang' => 'R-101',
        'nama_ruang' => 'Ruang X A',
        'bangunan_id' => $bangunan->id,
        'lantai' => 1,
        'fungsi' => 'kelas',
        'kapasitas' => 32,
        'kondisi' => 'baik',
    ]);

    Vendor::create([
        'kode_vendor' => 'VND-01',
        'nama_vendor' => 'Mitra Buku',
        'kategori' => 'buku_pelajaran',
        'telepon' => '081234567890',
        'status' => 'aktif',
    ]);

    $overview = $this->actingAs($superadmin)->get('/bi')->viewData('page')['props'];
    expect($overview['kpis']['total_siswa'])->toBe(4)
        ->and($overview['kpis']['total_terisi_kelas'])->toBe(2)
        ->and($overview['kpis']['total_kapasitas_kelas'])->toBe(20)
        ->and($overview['kpis']['okupansi_persen'])->toBe(10.0)
        ->and($overview['kpis']['teacher_ratio'])->toBe('1 : 4');

    $akademik = $this->actingAs($superadmin)->get('/bi/akademik')->viewData('page')['props'];
    expect($akademik['kpis']['total_kelas'])->toBe(1)
        ->and($akademik['kpis']['total_terisi'])->toBe(2)
        ->and($akademik['kpis']['total_mapel'])->toBe(1);

    $sdm = $this->actingAs($superadmin)->get('/bi/sdm')->viewData('page')['props'];
    expect($sdm['kpis']['pendidik_count'])->toBe(1)
        ->and($sdm['kpis']['tendik_count'])->toBe(1);

    $sarpras = $this->actingAs($superadmin)->get('/bi/sarpras')->viewData('page')['props'];
    expect($sarpras['kpis']['total_bangunan'])->toBe(1)
        ->and($sarpras['kpis']['total_ruang'])->toBe(1)
        ->and($sarpras['kpis']['total_kapasitas_ruang'])->toBe(32)
        ->and($sarpras['kpis']['active_vendor'])->toBe(1);
});

test('musyrif is counted as tendik by default and pendidik when dual-roled with guru in bi sdm', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);
    $unit = Unit::factory()->create(['kode_unit' => 'SMP', 'jenjang' => 'SMP']);

    Karyawan::factory()->create([
        'unit_id' => $unit->id,
        'role' => 'musyrif',
        'is_aktif' => true,
    ]);

    $guruMusyrif = Karyawan::factory()->create([
        'unit_id' => $unit->id,
        'role' => 'guru',
        'is_aktif' => true,
    ]);
    $guruMusyrif->syncRoles(['guru', 'musyrif']);

    $sdm = $this->actingAs($superadmin)->get('/bi/sdm')->viewData('page')['props'];
    expect($sdm['kpis']['total_karyawan'])->toBe(2)
        ->and($sdm['kpis']['pendidik_count'])->toBe(1)
        ->and($sdm['kpis']['tendik_count'])->toBe(1)
        ->and($sdm['sdmByUnit'][0]['jenjang_label'])->toBe('SMP');

    $roles = collect($sdm['roleDistribution'])->keyBy('role');
    expect($roles['guru']['value'])->toBe(1)
        ->and($roles['musyrif']['value'])->toBe(2);
});

test('bi analytics includes boarding students, kurikulum, plotting guru mapel, jadwal by day, ekskul with pembina/jadwal, and vendor logo metrics', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);
    $smpUnit = Unit::factory()->create(['kode_unit' => 'SMP', 'nama_unit' => 'SMP Putra Harapan', 'jenjang' => 'SMP']);
    $smaUnit = Unit::factory()->create(['kode_unit' => 'SMA', 'nama_unit' => 'SMA Putra Harapan', 'jenjang' => 'SMA']);

    $kurikulum = \App\Models\Kurikulum::create([
        'kode_kurikulum' => 'KUMER-2026',
        'nama_kurikulum' => 'Kurikulum Merdeka 2026',
        'is_aktif' => true,
    ]);

    $ta = TahunAjaran::create([
        'kode' => 'TA-2026-BI',
        'nama' => '2026/2027',
        'semester' => 'ganjil',
        'tanggal_mulai' => '2026-07-13',
        'tanggal_selesai' => '2026-12-18',
        'is_aktif' => true,
        'kurikulum_id' => $kurikulum->id,
    ]);

    Siswa::factory()->create(['unit_id' => $smpUnit->id, 'is_boarding' => true, 'status' => 'aktif']);
    Siswa::factory()->create(['unit_id' => $smaUnit->id, 'is_boarding' => false, 'status' => 'aktif']);

    $guruSmp = Karyawan::factory()->create(['unit_id' => $smpUnit->id, 'role' => 'guru', 'is_aktif' => true]);
    $kelas7 = Kelas::create([
        'kode_kelas' => 'KLS-SMP-7A',
        'nama_kelas' => 'Kelas 7A',
        'tingkat' => 7,
        'unit_id' => $smpUnit->id,
        'tahun_ajaran_id' => $ta->id,
        'wali_kelas_id' => $guruSmp->id,
        'kapasitas' => 25,
    ]);
    $mapel = MataPelajaran::create([
        'kode_mapel' => 'THZ-SMP',
        'nama_mapel' => 'Tahfidz',
        'unit_id' => $smpUnit->id,
        'kelompok' => 'muatan_lokal',
        'beban_jam' => 3,
    ]);
    $kurikulum->mataPelajaran()->sync([$mapel->id]);

    $gm = \App\Models\GuruMapel::create([
        'kelas_id' => $kelas7->id,
        'mata_pelajaran_id' => $mapel->id,
        'guru_id' => $guruSmp->id,
        'tahun_ajaran_id' => $ta->id,
        'is_aktif' => true,
    ]);
    \App\Models\JadwalPelajaran::create([
        'kelas_id' => $kelas7->id,
        'tahun_ajaran_id' => $ta->id,
        'mata_pelajaran_id' => $mapel->id,
        'guru_id' => $guruSmp->id,
        'guru_mapel_id' => $gm->id,
        'hari' => 'senin',
        'jam_ke' => 1,
        'jam_mulai' => '07:00:00',
        'jam_selesai' => '08:20:00',
        'is_aktif' => true,
    ]);
    $ekskul = \App\Models\Ekstrakurikuler::create([
        'kode_ekskul' => 'PAN-SMP',
        'nama_ekskul' => 'Panahan',
        'unit_id' => $smpUnit->id,
        'pembina_id' => $guruSmp->id,
        'hari' => 'sabtu',
        'jam_mulai' => '15:00:00',
        'jam_selesai' => '16:30:00',
        'lokasi' => 'Lapangan Panahan',
        'kategori' => 'olahraga',
        'kuota_default' => 20,
        'is_aktif' => true,
    ]);
    $ekskul->kurikulum()->sync([$kurikulum->id => ['is_wajib' => false]]);
    Vendor::create([
        'kode_vendor' => 'VND-BI-01',
        'nama_vendor' => 'Mitra Berlogo',
        'kategori' => 'teknologi',
        'telepon' => '081234567890',
        'status' => 'aktif',
        'logo' => 'vendor/sample.png',
    ]);
    Vendor::create([
        'kode_vendor' => 'VND-BI-02',
        'nama_vendor' => 'Mitra Tanpa Logo',
        'kategori' => 'katering',
        'telepon' => '081234567891',
        'status' => 'aktif',
        'logo' => null,
    ]);

    $overview = $this->actingAs($superadmin)->get('/bi')->viewData('page')['props'];
    expect($overview['kpis']['siswa_boarding'])->toBe(1)
        ->and($overview['kpis']['siswa_reguler'])->toBe(1)
        ->and($overview['kpis']['total_kurikulum'])->toBe(1)
        ->and($overview['kpis']['total_guru_mapel'])->toBe(1)
        ->and($overview['kpis']['total_jadwal'])->toBe(1)
        ->and($overview['kpis']['total_ekskul'])->toBe(1)
        ->and(collect($overview['boardingDistribution'])->firstWhere('name', 'Boarding (Asrama)')['value'])->toBe(1)
        ->and(collect($overview['unitDistribution'])->pluck('jenjang_label')->all())
        ->toContain('SMP', 'SMA');

    $akademik = $this->actingAs($superadmin)->get("/bi/akademik?unit_id={$smpUnit->id}&tahun_ajaran_id={$ta->id}")->viewData('page')['props'];
    expect($akademik['kpis']['total_kurikulum'])->toBe(1)
        ->and($akademik['kpis']['total_guru_mapel'])->toBe(1)
        ->and($akademik['kpis']['total_jadwal'])->toBe(1)
        ->and($akademik['kpis']['total_ekskul'])->toBe(1)
        ->and($akademik['kpis']['ekskul_with_pembina'])->toBe(1)
        ->and($akademik['kpis']['ekskul_with_jadwal'])->toBe(1)
        ->and($akademik['kelasList'][0]['jenjang_label'])->toBe('SMP')
        ->and($akademik['kelasList'][0]['guru_mapel_count'])->toBe(1)
        ->and($akademik['kelasList'][0]['jadwal_count'])->toBe(1)
        ->and(collect($akademik['jadwalByHari'])->firstWhere('hari', 'senin')['jumlah'])->toBe(1);

    $sarpras = $this->actingAs($superadmin)->get('/bi/sarpras')->viewData('page')['props'];
    expect($sarpras['kpis']['total_vendor'])->toBe(2)
        ->and($sarpras['kpis']['vendor_with_logo'])->toBe(1);

    $exportRes = $this->actingAs($superadmin)->get('/bi/export');
    $exportRes->assertStatus(200);
    $csvContent = $exportRes->streamedContent();
    expect($csvContent)->toContain('SMP')
        ->and($csvContent)->toContain('SMA');
});
