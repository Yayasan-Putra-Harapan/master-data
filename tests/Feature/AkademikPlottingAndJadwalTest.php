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
    $unit = Unit::factory()->create(['kode_unit' => 'BOARDING', 'jenjang' => 'BOARDING']);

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
