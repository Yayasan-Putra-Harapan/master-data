<?php

use App\Models\Bangunan;
use App\Models\Karyawan;
use App\Models\OrangTua;
use App\Models\Ruang;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Unit;
use App\Models\User;

test('authenticated user can view master data dashboard', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/dashboard');

    $response->assertStatus(200);
});

test('authenticated user can view units web page via inertia', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/units');

    $response->assertStatus(200);
});

test('authenticated user can view orang-tua web page via inertia', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/orang-tua');

    $response->assertStatus(200);
});

test('authenticated user can view karyawan web page via inertia', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/karyawan');

    $response->assertStatus(200);
});

test('authenticated user can view siswa web page via inertia', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/siswa');

    $response->assertStatus(200);
});

test('authenticated user can view data quality audit page via inertia', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/data-quality');

    $response->assertStatus(200);
});

test('unauthenticated api request is rejected with 401', function () {
    $response = $this->getJson('/api/v1/units');

    $response->assertStatus(401);
});

test('authenticated api request with sanctum token can fetch units listing', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/units');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'data' => [
                '*' => ['id', 'kode_unit', 'nama_unit', 'jenjang', 'is_aktif']
            ]
        ]);
});

test('api can fetch data quality audit metrics with token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/data-quality');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'status',
            'data' => [
                'completeness',
                'uniqueness',
                'consistency',
                'validity',
                'accuracy',
                'summary'
            ],
            'timestamp'
        ]);
});

test('siswa validation enforces validity: rejects non-10 digit nisn', function () {
    $user = User::factory()->create();
    $unit = Unit::first() ?? Unit::factory()->create();

    $response = $this->actingAs($user)->post('/siswa', [
        'nisn' => '12345', // Invalid: only 5 digits
        'nama_lengkap' => 'Budi Santoso',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => '2015-05-10',
        'unit_id' => $unit->id,
        'alamat' => 'Jl. Merdeka No. 1',
        'angkatan' => 2024,
        'status' => 'aktif',
    ]);

    $response->assertSessionHasErrors('nisn');
});

test('siswa validation enforces accuracy: rejects illogical age for PG', function () {
    $user = User::factory()->create();
    $pgUnit = Unit::where('jenjang', 'PG')->first() ?? Unit::factory()->create(['jenjang' => 'PG', 'kode_unit' => 'PG_TEST']);

    $response = $this->actingAs($user)->post('/siswa', [
        'nisn' => '9999888877',
        'nama_lengkap' => 'Dewasa Masuk PG',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => '2005-01-01', // 21 years old for Playgroup!
        'unit_id' => $pgUnit->id,
        'alamat' => 'Jl. Sudirman',
        'angkatan' => 2024,
        'status' => 'aktif',
    ]);

    $response->assertSessionHasErrors('tanggal_lahir');
});

// Increment 2 Tests
test('authenticated user can view tahun ajaran web page via inertia', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/tahun-ajaran');

    $response->assertStatus(200);
});

test('authenticated user can view kelas web page via inertia', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/kelas');

    $response->assertStatus(200);
});

test('authenticated user can view bangunan web page via inertia', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/bangunan');

    $response->assertStatus(200);
});

test('authenticated user can view ruang web page via inertia', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/ruang');

    $response->assertStatus(200);
});

test('authenticated user can view mata pelajaran web page via inertia', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/mata-pelajaran');

    $response->assertStatus(200);
});

test('authenticated user can view vendor web page via inertia', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/vendor');

    $response->assertStatus(200);
});

test('api can fetch all increment 2 endpoints listing with token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test-token')->plainTextToken;

    $client = $this->withHeader('Authorization', "Bearer {$token}");
    $client->getJson('/api/v1/tahun-ajaran')->assertStatus(200)->assertJsonStructure(['data']);
    $client->getJson('/api/v1/kelas')->assertStatus(200)->assertJsonStructure(['data']);
    $client->getJson('/api/v1/bangunan')->assertStatus(200)->assertJsonStructure(['data']);
    $client->getJson('/api/v1/ruang')->assertStatus(200)->assertJsonStructure(['data']);
    $client->getJson('/api/v1/mata-pelajaran')->assertStatus(200)->assertJsonStructure(['data']);
    $client->getJson('/api/v1/vendor')->assertStatus(200)->assertJsonStructure(['data']);
});

// Master Data Bulk Import & Export Tests
test('authenticated user can export siswa to csv', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/siswa/export');

    $response->assertStatus(200)
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');
});

test('authenticated user can download siswa import template', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/siswa/template');

    $response->assertStatus(200)
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');
});

test('authenticated user can export karyawan to csv', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/karyawan/export');

    $response->assertStatus(200)
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');
});

test('authenticated user can download karyawan import template', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/karyawan/template');

    $response->assertStatus(200)
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');
});

test('authenticated user can export orang tua to csv', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/orang-tua/export');

    $response->assertStatus(200)
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');
});

test('authenticated user can import siswa from valid csv', function () {
    $user = User::factory()->create();
    $unit = Unit::where('jenjang', 'SD')->first() ?? Unit::factory()->create(['kode_unit' => 'SD', 'jenjang' => 'SD']);

    $csvContent = "nisn,nis,nik,nama_lengkap,nama_panggilan,jenis_kelamin,tempat_lahir,tanggal_lahir,agama,kode_unit,no_hp,alamat,angkatan,status\n";
    $csvContent .= "0011223344,20251111,3302010101159999,Siswa Impor Uji,Uji,L,Purwokerto,2015-01-01,Islam,{$unit->kode_unit},081234567890,Jl. Raya No. 1,2025,aktif\n";

    $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('siswa_test.csv', $csvContent);

    $response = $this->actingAs($user)->post('/siswa/import', [
        'file' => $file,
    ]);

    $response->assertRedirect('/siswa');
    $this->assertDatabaseHas('siswa', [
        'nisn' => '0011223344',
        'nama_lengkap' => 'Siswa Impor Uji',
        'no_hp' => '081234567890',
    ]);
});

test('authenticated user can export and import kelas', function () {
    $user = User::factory()->create();
    $unit = Unit::where('jenjang', 'SD')->first() ?? Unit::factory()->create(['kode_unit' => 'SD', 'jenjang' => 'SD']);
    $ta = \App\Models\TahunAjaran::first() ?? \App\Models\TahunAjaran::factory()->create();

    $this->actingAs($user)->get('/kelas/export')->assertStatus(200)->assertHeader('content-type', 'text/csv; charset=UTF-8');
    $this->actingAs($user)->get('/kelas/template')->assertStatus(200)->assertHeader('content-type', 'text/csv; charset=UTF-8');

    $csv = "kode_kelas,nama_kelas,tingkat,kode_unit,kode_tahun_ajaran,nip_wali_kelas,kapasitas\n";
    $csv .= "KLS-TEST-1X,Kelas 1X Test,1,{$unit->kode_unit},{$ta->kode},,30\n";
    $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('kelas_test.csv', $csv);

    $this->actingAs($user)->post('/kelas/import', ['file' => $file])->assertRedirect('/kelas');
    $this->assertDatabaseHas('kelas', ['kode_kelas' => 'KLS-TEST-1X']);
});

test('authenticated user can export and import mata pelajaran', function () {
    $user = User::factory()->create();
    $unit = Unit::where('jenjang', 'SD')->first() ?? Unit::factory()->create(['kode_unit' => 'SD', 'jenjang' => 'SD']);

    $this->actingAs($user)->get('/mata-pelajaran/export')->assertStatus(200);
    $this->actingAs($user)->get('/mata-pelajaran/template')->assertStatus(200);

    $csv = "kode_mapel,nama_mapel,kode_unit,kelompok,beban_jam,keterangan\n";
    $csv .= "MAPEL-TEST,Mapel Test Impor,{$unit->kode_unit},wajib,2,Kurikulum Test\n";
    $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('mapel_test.csv', $csv);

    $this->actingAs($user)->post('/mata-pelajaran/import', ['file' => $file])->assertRedirect('/mata-pelajaran');
    $this->assertDatabaseHas('mata_pelajaran', ['kode_mapel' => 'MAPEL-TEST']);
});

test('authenticated user can export and import bangunan', function () {
    $user = User::factory()->create();
    $unit = Unit::where('jenjang', 'SD')->first() ?? Unit::factory()->create(['kode_unit' => 'SD', 'jenjang' => 'SD']);

    $this->actingAs($user)->get('/bangunan/export')->assertStatus(200);
    $this->actingAs($user)->get('/bangunan/template')->assertStatus(200);

    $csv = "kode_bangunan,nama_bangunan,kode_unit,jumlah_lantai,luas,latitude,longitude,kondisi,keterangan\n";
    $csv .= "GDG-TEST-1,Gedung Uji Impor,{$unit->kode_unit},2,500,-7.4243,109.2396,baik,Catatan Uji\n";
    $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('bangunan_test.csv', $csv);

    $this->actingAs($user)->post('/bangunan/import', ['file' => $file])->assertRedirect('/bangunan');
    $bangunan = \App\Models\Bangunan::where('kode_bangunan', 'GDG-TEST-1')->sole();
    expect($bangunan->latitude)->toBe(-7.4243)
        ->and($bangunan->longitude)->toBe(109.2396);
});

test('authenticated user can export and import ruang', function () {
    $user = User::factory()->create();
    $bangunan = \App\Models\Bangunan::first() ?? \App\Models\Bangunan::factory()->create();

    $this->actingAs($user)->get('/ruang/export')->assertStatus(200);
    $this->actingAs($user)->get('/ruang/template')->assertStatus(200);

    $csv = "kode_ruang,nama_ruang,kode_bangunan,lantai,fungsi,kapasitas,kondisi,keterangan\n";
    $csv .= "R-TEST-99,Ruang Uji Impor,{$bangunan->kode_bangunan},1,kelas,30,baik,Uji Fasilitas\n";
    $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('ruang_test.csv', $csv);

    $this->actingAs($user)->post('/ruang/import', ['file' => $file])->assertRedirect('/ruang');
    $this->assertDatabaseHas('ruang', ['kode_ruang' => 'R-TEST-99']);
});

test('authenticated user can export and import vendor', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/vendor/export')->assertStatus(200);
    $this->actingAs($user)->get('/vendor/template')->assertStatus(200);

    $csv = "kode_vendor,nama_vendor,kategori,nama_kontak,telepon,email,alamat,status\n";
    $csv .= "VND-TEST-9,Vendor Test Impor,teknologi,Agus,081234567890,agus@test.com,Jl. Uji,aktif\n";
    $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('vendor_test.csv', $csv);

    $this->actingAs($user)->post('/vendor/import', ['file' => $file])->assertRedirect('/vendor');
    $this->assertDatabaseHas('vendor', ['kode_vendor' => 'VND-TEST-9']);
});

// Anggota Rombel / Penempatan Kelas Tests
test('authenticated user can view kelas anggota web page via inertia', function () {
    $user = User::factory()->create();
    $kelas = \App\Models\Kelas::first() ?? \App\Models\Kelas::factory()->create();

    $response = $this->actingAs($user)->get("/kelas/{$kelas->id}/anggota");

    $response->assertStatus(200);
});

test('authenticated user can plot students into a class', function () {
    $user = User::factory()->create();
    $kelas = \App\Models\Kelas::first() ?? \App\Models\Kelas::factory()->create();
    $siswa = \App\Models\Siswa::factory()->create(['unit_id' => $kelas->unit_id]);

    $response = $this->actingAs($user)->post("/kelas/{$kelas->id}/anggota", [
        'siswa_ids' => [$siswa->id],
        'tanggal_masuk' => now()->format('Y-m-d'),
        'keterangan' => 'Uji coba plotting',
    ]);

    $response->assertRedirect("/kelas/{$kelas->id}/anggota");
    $this->assertDatabaseHas('anggota_kelas', [
        'kelas_id' => $kelas->id,
        'siswa_id' => $siswa->id,
        'status' => 'aktif',
    ]);
});

test('api can fetch students enrolled in a class with token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test-token')->plainTextToken;
    $kelas = \App\Models\Kelas::first() ?? \App\Models\Kelas::factory()->create();

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson("/api/v1/kelas/{$kelas->id}/siswa");

    $response->assertStatus(200)
        ->assertJsonStructure(['data']);
});

test('api can enroll student to a class and remove them with token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test-token')->plainTextToken;
    $kelas = \App\Models\Kelas::first() ?? \App\Models\Kelas::factory()->create();
    $siswa = \App\Models\Siswa::factory()->create(['unit_id' => $kelas->unit_id]);

    $client = $this->withHeader('Authorization', "Bearer {$token}");

    // Enroll
    $enrollResponse = $client->postJson("/api/v1/kelas/{$kelas->id}/siswa", [
        'siswa_ids' => [$siswa->id],
    ]);
    $enrollResponse->assertStatus(201);

    // Remove
    $removeResponse = $client->deleteJson("/api/v1/kelas/{$kelas->id}/siswa/{$siswa->id}");
    $removeResponse->assertStatus(200);
});

// REST API Documentation Access Control Tests
test('unauthenticated guest cannot view api documentation (403 forbidden)', function () {
    $this->get('/docs/api')->assertStatus(403);
    $this->get('/docs/api.json')->assertStatus(403);
});

test('authenticated user can view api documentation and openapi schema', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/docs/api')->assertStatus(200);
    $this->actingAs($user)->get('/docs/api.json')
        ->assertStatus(200)
        ->assertJsonStructure([
            'openapi',
            'info' => ['title', 'version'],
            'paths',
        ]);
});

// Web API Token Management Tests
test('authenticated user can view api tokens page via inertia', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/api-tokens')->assertStatus(200);
});

test('authenticated user can generate new personal access token with sk-yayasan-ph- prefix', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/api-tokens', [
        'name' => 'Token Tim Frontend',
    ]);

    $response->assertRedirect('/api-tokens');
    $response->assertSessionHas('plainTextToken');

    $generatedToken = session('plainTextToken');
    expect($generatedToken)->toStartWith('sk-yayasan-ph-');

    $this->assertDatabaseHas('personal_access_tokens', [
        'name' => 'Token Tim Frontend',
        'tokenable_id' => $user->id,
    ]);

    // Test that this generated token authenticates successfully against API
    $apiResponse = $this->withHeader('Authorization', "Bearer {$generatedToken}")
        ->getJson('/api/v1/units');
    $apiResponse->assertStatus(200);
});

test('authenticated user can revoke personal access token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('Token Segera Dicabut');

    $response = $this->actingAs($user)->delete("/api-tokens/{$token->accessToken->id}");

    $response->assertRedirect('/api-tokens');
    $this->assertDatabaseMissing('personal_access_tokens', [
        'id' => $token->accessToken->id,
    ]);
});

test('api tokens display created_at in Asia/Jakarta WIB timezone', function () {
    expect(config('app.timezone'))->toBe('Asia/Jakarta');

    $user = User::factory()->create();
    $token = $user->createToken('Token Uji Zona Waktu');
    $expectedWib = $token->accessToken->created_at
        ->copy()
        ->timezone('Asia/Jakarta')
        ->locale('id')
        ->translatedFormat('d M Y, H:i') . ' WIB';

    $response = $this->actingAs($user)->get('/api-tokens');
    $response->assertStatus(200);

    $tokens = $response->viewData('page')['props']['tokens'];
    expect($tokens['data'][0]['created_at'])->toBe($expectedWib);
});

test('api tokens page supports pagination, per_page, and search filtering', function () {
    $user = User::factory()->create();

    for ($i = 1; $i <= 11; $i++) {
        $user->createToken("Token Mitra {$i}");
    }
    $user->createToken('Token Khusus SiBoard');

    // Page 1 (default 10 per page)
    $page1 = $this->actingAs($user)->get('/api-tokens')->assertStatus(200)->viewData('page')['props']['tokens'];
    expect($page1['total'])->toBe(12)
        ->and($page1['per_page'])->toBe(10)
        ->and($page1['current_page'])->toBe(1)
        ->and($page1['last_page'])->toBe(2)
        ->and($page1['data'])->toHaveCount(10);

    // Page 2
    $page2 = $this->actingAs($user)->get('/api-tokens?page=2')->assertStatus(200)->viewData('page')['props']['tokens'];
    expect($page2['current_page'])->toBe(2)
        ->and($page2['data'])->toHaveCount(2);

    // Custom per_page=25
    $pageAll = $this->actingAs($user)->get('/api-tokens?per_page=25')->assertStatus(200)->viewData('page')['props']['tokens'];
    expect($pageAll['per_page'])->toBe(25)
        ->and($pageAll['data'])->toHaveCount(12);

    // Search filter + preserves query string
    $filtered = $this->actingAs($user)->get('/api-tokens?search=Khusus&per_page=25')->assertStatus(200)->viewData('page')['props']['tokens'];
    expect($filtered['total'])->toBe(1)
        ->and($filtered['data'][0]['name'])->toBe('Token Khusus SiBoard');
});

test('api documentation renders branded scalar ui with foundation logo and blue accent', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/docs/api');
    $response->assertStatus(200)
        ->assertSee('/logo-yayasan.jpg')
        ->assertSee('@scalar/api-reference')
        ->assertSee('#0095da')
        ->assertSee('REST API Docs')
        ->assertSee('"proxyUrl":""', false);
});

// Print / PDF Official Documents Tests
test('authenticated user can view cetak buku induk siswa document', function () {
    $user = User::factory()->create();
    $siswa = \App\Models\Siswa::first() ?? \App\Models\Siswa::factory()->create();

    $response = $this->actingAs($user)->get("/siswa/{$siswa->id}/cetak");

    $response->assertStatus(200);
});

test('authenticated user can view cetak biodata karyawan document', function () {
    $user = User::factory()->create();
    $karyawan = \App\Models\Karyawan::first() ?? \App\Models\Karyawan::factory()->create();

    $response = $this->actingAs($user)->get("/karyawan/{$karyawan->id}/cetak");

    $response->assertStatus(200);
});

test('authenticated user can view cetak presensi rombel kelas document', function () {
    $user = User::factory()->create();
    $kelas = \App\Models\Kelas::first() ?? \App\Models\Kelas::factory()->create();

    $response = $this->actingAs($user)->get("/kelas/{$kelas->id}/cetak");

    $response->assertStatus(200);
});

// RBAC (Role-Based Access Control) Tests
test('superadmin can access user management page', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    $response = $this->actingAs($superadmin)->get('/users');

    $response->assertStatus(200);
});

test('operator cannot access user management page (403 forbidden)', function () {
    $unit = Unit::first() ?? Unit::factory()->create();
    $operator = User::factory()->operator($unit)->create();

    $response = $this->actingAs($operator)->get('/users');

    $response->assertStatus(403);
});

test('superadmin can create operator account assigned to unit', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);
    $unit = Unit::first() ?? Unit::factory()->create();

    $response = $this->actingAs($superadmin)->post('/users', [
        'name' => 'Operator SD Baru',
        'email' => 'operator.sd@yayasan.ac.id',
        'password' => 'password123',
        'role' => 'operator',
        'unit_id' => $unit->id,
    ]);

    $response->assertRedirect('/users');
    $this->assertDatabaseHas('users', [
        'email' => 'operator.sd@yayasan.ac.id',
        'role' => 'operator',
        'unit_id' => $unit->id,
    ]);
});

test('operator is scoped to their unit on siswa index', function () {
    $unitA = Unit::first() ?? Unit::factory()->create();
    $unitB = Unit::where('id', '!=', $unitA->id)->first() ?? Unit::factory()->create();

    $operatorA = User::factory()->operator($unitA)->create();

    $siswaA = \App\Models\Siswa::factory()->create(['unit_id' => $unitA->id]);
    $siswaB = \App\Models\Siswa::factory()->create(['unit_id' => $unitB->id]);

    $response = $this->actingAs($operatorA)->get('/siswa');

    $response->assertStatus(200);
    $response->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
        ->component('Siswa/Index')
        ->where('isOperator', true)
        ->has('siswa.data', fn ($assert) => $assert
            ->each(fn ($item) => $item->where('unit_id', $unitA->id)->etc())
        )
    );
});

test('operator cannot modify student from another unit (403 forbidden)', function () {
    $unitA = Unit::first() ?? Unit::factory()->create();
    $unitB = Unit::where('id', '!=', $unitA->id)->first() ?? Unit::factory()->create();

    $operatorA = User::factory()->operator($unitA)->create();
    $siswaB = \App\Models\Siswa::factory()->create(['unit_id' => $unitB->id]);

    // Update attempt
    $updateResponse = $this->actingAs($operatorA)->put("/siswa/{$siswaB->id}", [
        'nisn' => $siswaB->nisn,
        'nama_lengkap' => 'Nama Ubah Ilegal',
        'jenis_kelamin' => $siswaB->jenis_kelamin,
        'tempat_lahir' => $siswaB->tempat_lahir,
        'tanggal_lahir' => $siswaB->tanggal_lahir->format('Y-m-d'),
        'unit_id' => $unitB->id,
        'alamat' => $siswaB->alamat,
        'angkatan' => $siswaB->angkatan,
        'status' => $siswaB->status,
    ]);
    $updateResponse->assertStatus(403);

    // Delete attempt
    $deleteResponse = $this->actingAs($operatorA)->delete("/siswa/{$siswaB->id}");
    $deleteResponse->assertStatus(403);
});

test('operator cannot create unit (403 forbidden)', function () {
    $unit = Unit::first() ?? Unit::factory()->create();
    $operator = User::factory()->operator($unit)->create();

    $response = $this->actingAs($operator)->post('/units', [
        'kode_unit' => 'XYZ',
        'nama_unit' => 'Unit Ilegal',
        'jenjang' => 'SD',
    ]);

    $response->assertStatus(403);
});

test('superadmin cannot delete their own account', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    $response = $this->actingAs($superadmin)->delete("/users/{$superadmin->id}");

    $response->assertRedirect('/users');
    $response->assertSessionHas('error');
    $this->assertDatabaseHas('users', ['id' => $superadmin->id]);
});

test('superadmin can update user and preserve password when empty', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);
    $user = User::factory()->create(['password' => 'original_password']);
    $oldHash = $user->password;

    $response = $this->actingAs($superadmin)->put("/users/{$user->id}", [
        'name' => 'Nama Baru Diperbarui',
        'email' => $user->email,
        'role' => 'superadmin',
        'password' => '',
    ]);

    $response->assertRedirect('/users');
    $user->refresh();
    expect($user->name)->toBe('Nama Baru Diperbarui');
    expect($user->password)->toBe($oldHash);
});

// Photo Upload Tests
test('authenticated user can upload student photo and view foto_url', function () {
    \Illuminate\Support\Facades\Storage::fake('public');

    $user = User::factory()->create();
    $unit = Unit::where('jenjang', 'SD')->first() ?? Unit::factory()->create(['jenjang' => 'SD']);
    $photo = \Illuminate\Http\UploadedFile::fake()->image('pas_foto_siswa.jpg', 300, 400);

    $response = $this->actingAs($user)->post('/siswa', [
        'nisn' => '0091827364',
        'nama_lengkap' => 'Siswa Berfoto',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => '2015-02-10',
        'unit_id' => $unit->id,
        'alamat' => 'Jl. Pahlawan',
        'angkatan' => 2025,
        'status' => 'aktif',
        'foto' => $photo,
    ]);

    $response->assertRedirect('/siswa');
    $siswa = \App\Models\Siswa::where('nisn', '0091827364')->first();
    expect($siswa)->not->toBeNull();
    expect($siswa->foto)->not->toBeNull();
    expect($siswa->foto_url)->toContain('storage/' . $siswa->foto);
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists($siswa->foto);
});

test('authenticated user can update student with photo', function () {
    \Illuminate\Support\Facades\Storage::fake('public');

    $user = User::factory()->create();
    $unit = Unit::where('jenjang', 'SD')->first() ?? Unit::factory()->create(['jenjang' => 'SD']);
    $siswa = \App\Models\Siswa::factory()->create([
        'unit_id' => $unit->id,
        'tanggal_lahir' => '2016-01-01',
    ]);
    $photo = \Illuminate\Http\UploadedFile::fake()->image('update_foto.jpg', 300, 400);

    $response = $this->actingAs($user)->post("/siswa/{$siswa->id}", [
        '_method' => 'put',
        'nisn' => $siswa->nisn,
        'nis' => $siswa->nis,
        'nik' => $siswa->nik,
        'nama_lengkap' => 'Nama Terupdate',
        'jenis_kelamin' => $siswa->jenis_kelamin,
        'tempat_lahir' => $siswa->tempat_lahir,
        'tanggal_lahir' => $siswa->tanggal_lahir->format('Y-m-d'),
        'unit_id' => $siswa->unit_id,
        'alamat' => $siswa->alamat,
        'angkatan' => $siswa->angkatan,
        'status' => $siswa->status,
        'foto' => $photo,
    ]);

    $response->assertRedirect('/siswa');
    $siswa->refresh();
    expect($siswa->nama_lengkap)->toBe('Nama Terupdate');
    expect($siswa->foto)->not->toBeNull();
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists($siswa->foto);
});

test('authenticated user can upload employee photo and view foto_url', function () {
    \Illuminate\Support\Facades\Storage::fake('public');

    $user = User::factory()->create();
    $unit = Unit::first() ?? Unit::factory()->create(['jenjang' => 'SMP']);
    $photo = \Illuminate\Http\UploadedFile::fake()->image('pas_foto_guru.jpg', 300, 400);

    $response = $this->actingAs($user)->post('/karyawan', [
        'nik' => '3302112233445566',
        'nama' => 'Guru Berfoto, S.Pd.',
        'jenis_kelamin' => 'P',
        'tempat_lahir' => 'Banyumas',
        'tanggal_lahir' => '1990-08-17',
        'unit_id' => $unit->id,
        'role' => 'guru',
        'status_kepegawaian' => 'tetap',
        'telepon' => '081234567890',
        'email' => 'guru.foto@yayasan.ac.id',
        'tanggal_masuk' => '2020-01-01',
        'password' => 'password123',
        'foto' => $photo,
    ]);

    $response->assertRedirect('/karyawan');
    $karyawan = \App\Models\Karyawan::where('nik', '3302112233445566')->first();
    expect($karyawan)->not->toBeNull();
    expect($karyawan->foto)->not->toBeNull();
    expect($karyawan->foto_url)->toContain('storage/' . $karyawan->foto);
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists($karyawan->foto);
});

// Activity Log & Audit Trail Tests
test('master data operations automatically record activity logs', function () {
    $user = User::factory()->create(['name' => 'Operator Pengetes', 'role' => 'superadmin']);
    $unit = Unit::first() ?? Unit::factory()->create();

    $yearOffset = match ($unit->jenjang) {
        'TPA' => 3,
        'PG' => 4,
        'TK' => 5,
        'SD' => 8,
        'SMP' => 13,
        'SMA' => 16,
        default => 10,
    };
    $tanggalLahir = now()->subYears($yearOffset)->format('Y-m-d');

    // Create student
    $response = $this->actingAs($user)->post('/siswa', [
        'nisn' => '0088776655',
        'nama_lengkap' => 'Siswa Pelacak Log',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => $tanggalLahir,
        'unit_id' => $unit->id,
        'alamat' => 'Jl. Logika No. 1',
        'angkatan' => 2024,
        'status' => 'aktif',
    ]);

    $response->assertSessionHasNoErrors();

    $this->assertDatabaseHas('activity_logs', [
        'user_id' => $user->id,
        'action' => 'create',
        'subject_type' => 'Siswa',
    ]);

    $log = \App\Models\ActivityLog::latest('id')->first();
    expect($log->description)->toContain('Siswa Pelacak Log');
});

test('authenticated user can view activity logs page via inertia', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/activity-logs');

    $response->assertStatus(200);
});

// Foto Upload Tests for Siswa and Karyawan
test('can create and update siswa with photo upload and delete photo', function () {
    \Illuminate\Support\Facades\Storage::fake('public');
    $user = User::factory()->create(['role' => 'superadmin']);
    $unit = Unit::first() ?? Unit::factory()->create();

    $yearOffset = match ($unit->jenjang) {
        'TPA' => 3,
        'PG' => 4,
        'TK' => 5,
        'SD' => 8,
        'SMP' => 13,
        'SMA' => 16,
        default => 10,
    };
    $tanggalLahir = now()->subYears($yearOffset)->format('Y-m-d');

    $foto1 = \Illuminate\Http\UploadedFile::fake()->image('foto_siswa_1.jpg');

    // 1. Create with photo
    $res = $this->actingAs($user)->post('/siswa', [
        'nisn' => '0099112233',
        'nama_lengkap' => 'Siswa Berfoto',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => $tanggalLahir,
        'unit_id' => $unit->id,
        'alamat' => 'Jl. Foto Siswa',
        'angkatan' => 2025,
        'status' => 'aktif',
        'foto' => $foto1,
    ]);

    $res->assertSessionHasNoErrors();
    $siswa = \App\Models\Siswa::where('nisn', '0099112233')->firstOrFail();
    expect($siswa->foto)->not->toBeNull();
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists($siswa->foto);
    $oldPath = $siswa->foto;

    // 2. Update with new photo (HTTP POST with X-HTTP-Method-Override: PUT)
    $foto2 = \Illuminate\Http\UploadedFile::fake()->image('foto_siswa_2.png');
    $res2 = $this->actingAs($user)->post("/siswa/{$siswa->id}", [
        'nisn' => '0099112233',
        'nama_lengkap' => 'Siswa Berfoto Update',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => $tanggalLahir,
        'unit_id' => $unit->id,
        'alamat' => 'Jl. Foto Siswa Update',
        'angkatan' => 2025,
        'status' => 'aktif',
        'foto' => $foto2,
    ], [
        'X-HTTP-Method-Override' => 'PUT',
    ]);

    $res2->assertSessionHasNoErrors();
    $siswa->refresh();
    expect($siswa->foto)->not->toBe($oldPath);
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists($siswa->foto);
    \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($oldPath);

    // 3. Delete photo via hapus_foto
    $res3 = $this->actingAs($user)->post("/siswa/{$siswa->id}", [
        'nisn' => '0099112233',
        'nama_lengkap' => 'Siswa Berfoto Update',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => $tanggalLahir,
        'unit_id' => $unit->id,
        'alamat' => 'Jl. Foto Siswa Update',
        'angkatan' => 2025,
        'status' => 'aktif',
        'hapus_foto' => 1,
    ], [
        'X-HTTP-Method-Override' => 'PUT',
    ]);

    $res3->assertSessionHasNoErrors();
    $siswa->refresh();
    expect($siswa->foto)->toBeNull();
});

test('can create and update karyawan with photo upload and delete photo', function () {
    \Illuminate\Support\Facades\Storage::fake('public');
    $user = User::factory()->create(['role' => 'superadmin']);
    $unit = Unit::first() ?? Unit::factory()->create();

    $foto1 = \Illuminate\Http\UploadedFile::fake()->image('foto_guru_1.jpg');

    // 1. Create with photo
    $res = $this->actingAs($user)->post('/karyawan', [
        'nik' => '3302001122334455',
        'nama' => 'Guru Berfoto',
        'jenis_kelamin' => 'L',
        'tanggal_lahir' => '1995-01-01',
        'unit_id' => $unit->id,
        'role' => 'guru',
        'status_kepegawaian' => 'tetap',
        'telepon' => '081234567890',
        'email' => 'guru.foto@sekolah.sch.id',
        'tanggal_masuk' => '2023-01-01',
        'is_aktif' => 1,
        'password' => 'password123',
        'foto' => $foto1,
    ]);

    $res->assertSessionHasNoErrors();
    $karyawan = \App\Models\Karyawan::where('nik', '3302001122334455')->firstOrFail();
    expect($karyawan->foto)->not->toBeNull();
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists($karyawan->foto);
    $oldPath = $karyawan->foto;

    // 2. Update with new photo
    $foto2 = \Illuminate\Http\UploadedFile::fake()->image('foto_guru_2.png');
    $res2 = $this->actingAs($user)->post("/karyawan/{$karyawan->id}", [
        'nik' => '3302001122334455',
        'nama' => 'Guru Berfoto Update',
        'jenis_kelamin' => 'L',
        'tanggal_lahir' => '1995-01-01',
        'unit_id' => $unit->id,
        'role' => 'guru',
        'status_kepegawaian' => 'tetap',
        'telepon' => '081234567890',
        'email' => 'guru.foto@sekolah.sch.id',
        'tanggal_masuk' => '2023-01-01',
        'is_aktif' => 1,
        'foto' => $foto2,
    ], [
        'X-HTTP-Method-Override' => 'PUT',
    ]);

    $res2->assertSessionHasNoErrors();
    $karyawan->refresh();
    expect($karyawan->foto)->not->toBe($oldPath);
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists($karyawan->foto);
    \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($oldPath);

    // 3. Delete photo via hapus_foto
    $res3 = $this->actingAs($user)->post("/karyawan/{$karyawan->id}", [
        'nik' => '3302001122334455',
        'nama' => 'Guru Berfoto Update',
        'jenis_kelamin' => 'L',
        'tanggal_lahir' => '1995-01-01',
        'unit_id' => $unit->id,
        'role' => 'guru',
        'status_kepegawaian' => 'tetap',
        'telepon' => '081234567890',
        'email' => 'guru.foto@sekolah.sch.id',
        'tanggal_masuk' => '2023-01-01',
        'is_aktif' => 1,
        'hapus_foto' => 1,
    ], [
        'X-HTTP-Method-Override' => 'PUT',
    ]);

    $res3->assertSessionHasNoErrors();
    $karyawan->refresh();
    expect($karyawan->foto)->toBeNull();
});

test('authenticated user can export, import, and crud ekstrakurikuler', function () {
    $user = User::factory()->create();
    $unit = Unit::where('jenjang', 'SD')->first() ?? Unit::factory()->create(['kode_unit' => 'SD', 'jenjang' => 'SD']);
    Karyawan::factory()->create(['unit_id' => $unit->id, 'role' => 'guru', 'is_aktif' => true]);

    $this->actingAs($user)->get('/ekstrakurikuler')->assertStatus(200);
    $this->actingAs($user)->get('/ekstrakurikuler/export')->assertStatus(200);
    $this->actingAs($user)->get('/ekstrakurikuler/template')->assertStatus(200);

    $csv = "kode_ekskul,nama_ekskul,kode_unit,kategori,kuota_default,is_aktif,deskripsi\n";
    $csv .= "PRM-TEST,Pramuka Uji,{$unit->kode_unit},wajib,40,1,Ekskul wajib uji\n";
    $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('ekskul_test.csv', $csv);

    $this->actingAs($user)->post('/ekstrakurikuler/import', ['file' => $file])->assertRedirect('/ekstrakurikuler');
    $this->assertDatabaseHas('ekstrakurikuler', ['kode_ekskul' => 'PRM-TEST', 'nama_ekskul' => 'Pramuka Uji']);

    $this->actingAs($user)->post('/ekstrakurikuler', [
        'kode_ekskul' => 'fts-test',
        'nama_ekskul' => 'Futsal Uji',
        'unit_id' => $unit->id,
        'kategori' => 'olahraga',
        'kuota_default' => 25,
        'is_aktif' => true,
        'deskripsi' => 'Latihan futsal',
    ])->assertRedirect('/ekstrakurikuler');

    $this->assertDatabaseHas('ekstrakurikuler', [
        'kode_ekskul' => 'FTS-TEST',
        'nama_ekskul' => 'Futsal Uji',
    ]);
});

test('guru and karyawan separation with pustakawan and multi-role works cleanly', function () {
    $user = User::factory()->create(['role' => 'superadmin']);
    $unit = Unit::where('jenjang', 'SD')->first() ?? Unit::factory()->create(['kode_unit' => 'SD', 'jenjang' => 'SD']);

    $this->actingAs($user)->get('/guru')->assertStatus(200);
    $this->actingAs($user)->get('/guru/export')->assertStatus(200);
    $this->actingAs($user)->get('/guru/template')->assertStatus(200);

    // 1. Guru merangkap Pustakawan
    $this->actingAs($user)->post('/guru', [
        'nik' => '3302010101850099',
        'nip' => '198501012020011099',
        'nuptk' => '1234567890123499',
        'nama' => 'Ahmad Guru Pustakawan',
        'jenis_kelamin' => 'L',
        'tanggal_lahir' => '1985-05-10',
        'unit_id' => $unit->id,
        'role' => 'guru',
        'roles' => ['guru', 'pustakawan'],
        'status_kepegawaian' => 'tetap',
        'telepon' => '081234567899',
        'email' => 'ahmad.rangkap@putraharapan.my.id',
        'tanggal_masuk' => '2020-01-01',
        'password' => 'rahasia123',
    ])->assertRedirect('/guru');

    $pegawai = Karyawan::where('nik', '3302010101850099')->firstOrFail();
    expect($pegawai->hasRole('guru'))->toBeTrue();
    expect($pegawai->hasRole('pustakawan'))->toBeTrue();
    expect(User::where('karyawan_id', $pegawai->id)->count())->toBe(1);

    // 2. Karyawan khusus Pustakawan
    $this->actingAs($user)->post('/karyawan', [
        'nik' => '3302010101880077',
        'nama' => 'Siti Pustakawan',
        'jenis_kelamin' => 'P',
        'tanggal_lahir' => '1988-08-12',
        'unit_id' => $unit->id,
        'role' => 'pustakawan',
        'roles' => ['pustakawan'],
        'status_kepegawaian' => 'tetap',
        'telepon' => '081234567877',
        'email' => 'siti.pustakawan@putraharapan.my.id',
        'tanggal_masuk' => '2022-01-01',
        'password' => 'rahasia123',
    ])->assertRedirect('/karyawan');

    $token = $user->createToken('test-token')->plainTextToken;
    $client = $this->withHeader('Authorization', "Bearer {$token}");

    $guruApi = $client->getJson('/api/v1/guru')->assertStatus(200)->json('data');
    $karyawanApi = $client->getJson('/api/v1/karyawan')->assertStatus(200)->json('data');

    expect(collect($guruApi)->pluck('nik'))->toContain('3302010101850099');
    expect(collect($guruApi)->pluck('nik'))->not->toContain('3302010101880077');
    expect(collect($karyawanApi)->pluck('nik'))->toContain('3302010101850099');
    expect(collect($karyawanApi)->pluck('nik'))->toContain('3302010101880077');
});

test('musyrif role works across karyawan, guru multi-role, api, import, and user provisioning', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $unit = Unit::first() ?? Unit::factory()->create(['kode_unit' => 'SMP', 'jenjang' => 'SMP']);

    // 1. Karyawan khusus Musyrif
    $this->actingAs($admin)->post('/karyawan', [
        'nik' => '3302010101900088',
        'nama' => 'Ustadz Hasan Musyrif',
        'jenis_kelamin' => 'L',
        'tanggal_lahir' => '1990-02-14',
        'unit_id' => $unit->id,
        'role' => 'musyrif',
        'roles' => ['musyrif'],
        'status_kepegawaian' => 'tetap',
        'telepon' => '081234567888',
        'email' => 'hasan.musyrif@putraharapan.my.id',
        'tanggal_masuk' => '2023-07-01',
        'password' => 'rahasia123',
    ])->assertRedirect('/karyawan');

    $musyrif = Karyawan::where('nik', '3302010101900088')->firstOrFail();
    $musyrifUser = User::where('karyawan_id', $musyrif->id)->firstOrFail();

    expect($musyrif->role)->toBe('musyrif')
        ->and($musyrif->hasRole('musyrif'))->toBeTrue()
        ->and($musyrifUser->role)->toBe('musyrif');

    // 2. Guru merangkap Musyrif
    $this->actingAs($admin)->post('/guru', [
        'nik' => '3302010101910099',
        'nip' => '199103152020011099',
        'nuptk' => '1234567890123488',
        'nama' => 'Ustadz Faruq Guru Musyrif',
        'jenis_kelamin' => 'L',
        'tanggal_lahir' => '1991-03-15',
        'unit_id' => $unit->id,
        'role' => 'guru',
        'roles' => ['guru', 'musyrif'],
        'status_kepegawaian' => 'tetap',
        'telepon' => '081234567889',
        'email' => 'faruq.gurumusyrif@putraharapan.my.id',
        'tanggal_masuk' => '2021-07-01',
        'password' => 'rahasia123',
    ])->assertRedirect('/guru');

    $guruMusyrif = Karyawan::where('nik', '3302010101910099')->firstOrFail();
    expect($guruMusyrif->hasRole('guru'))->toBeTrue()
        ->and($guruMusyrif->hasRole('musyrif'))->toBeTrue();

    // 3. Filter Web & API
    $karyawanPage = $this->actingAs($admin)->get('/karyawan?role=musyrif')->assertStatus(200)->viewData('page');
    $karyawanNiks = collect($karyawanPage['props']['karyawan']['data'])->pluck('nik');
    expect($karyawanNiks)->toContain('3302010101900088')
        ->and($karyawanNiks)->toContain('3302010101910099');

    $token = $admin->createToken('test-token')->plainTextToken;
    $client = $this->withHeader('Authorization', "Bearer {$token}");

    $guruApi = $client->getJson('/api/v1/guru')->assertStatus(200)->json('data');
    $musyrifApi = $client->getJson('/api/v1/karyawan?role=musyrif')->assertStatus(200)->json('data');

    expect(collect($guruApi)->pluck('nik'))->toContain('3302010101910099')
        ->and(collect($guruApi)->pluck('nik'))->not->toContain('3302010101900088')
        ->and(collect($musyrifApi)->pluck('nik'))->toContain('3302010101900088')
        ->and(collect($musyrifApi)->pluck('nik'))->toContain('3302010101910099');

    // 4. Impor CSV dengan role musyrif
    $csvContent = "nik,nip,nuptk,nama,jenis_kelamin,tempat_lahir,tanggal_lahir,kode_unit,role,roles,status_kepegawaian,telepon,email,pendidikan_terakhir,tanggal_masuk,alamat\n";
    $csvContent .= "3302010101920077,,,Ustadzah Aisyah Musyrifah,P,Purwokerto,1992-06-20,{$unit->kode_unit},musyrif,musyrif,tetap,081234567876,aisyah.musyrif@putraharapan.my.id,S1 PAI,2024-01-10,Jl. Asrama Putri\n";
    $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('musyrif_import.csv', $csvContent);

    $this->actingAs($admin)->post('/karyawan/import', ['file' => $file])->assertRedirect('/karyawan');
    $this->assertDatabaseHas('karyawan', [
        'nik' => '3302010101920077',
        'role' => 'musyrif',
    ]);
});

test('primary role is resolved by priority regardless of guru or karyawan entry point and import', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $unit = Unit::first() ?? Unit::factory()->create(['kode_unit' => 'SMP', 'jenjang' => 'SMP']);

    // 1. Kepala Sekolah merangkap Guru diinput lewat halaman Guru -> tetap kepala_sekolah & bisa akses BI
    $this->actingAs($admin)->post('/guru', [
        'nik' => '3302010101800101',
        'nip' => '198001012010011101',
        'nuptk' => '1234567890123101',
        'nama' => 'Kepala Sekolah Pengajar',
        'jenis_kelamin' => 'L',
        'tanggal_lahir' => '1980-01-01',
        'unit_id' => $unit->id,
        'role' => 'guru',
        'roles' => ['guru', 'kepala_sekolah'],
        'status_kepegawaian' => 'tetap',
        'telepon' => '081234567101',
        'email' => 'kepsek.guru@putraharapan.my.id',
        'tanggal_masuk' => '2015-07-01',
        'password' => 'rahasia123',
    ])->assertRedirect('/guru');

    $kepsek = Karyawan::where('nik', '3302010101800101')->firstOrFail();
    $kepsekUser = User::where('karyawan_id', $kepsek->id)->firstOrFail();

    expect($kepsek->role)->toBe('kepala_sekolah')
        ->and($kepsek->role_list)->toBe(['kepala_sekolah', 'guru'])
        ->and($kepsekUser->role)->toBe('kepala_sekolah');

    $this->actingAs($kepsekUser)->get('/bi')->assertStatus(200);

    // 2. Edit lewat halaman Guru (tambah musyrif) tidak menurunkan jabatan utama ke guru
    $this->actingAs($admin)->put("/guru/{$kepsek->id}", [
        'nik' => $kepsek->nik,
        'nip' => $kepsek->nip,
        'nuptk' => $kepsek->nuptk,
        'nama' => 'Kepala Sekolah Pengajar Update',
        'jenis_kelamin' => 'L',
        'tanggal_lahir' => '1980-01-01',
        'unit_id' => $unit->id,
        'role' => 'guru',
        'roles' => ['guru', 'kepala_sekolah', 'musyrif'],
        'status_kepegawaian' => 'tetap',
        'telepon' => '081234567101',
        'email' => 'kepsek.guru@putraharapan.my.id',
        'tanggal_masuk' => '2015-07-01',
    ])->assertRedirect('/guru');

    $kepsek->refresh();
    $kepsekUser->refresh();
    expect($kepsek->role)->toBe('kepala_sekolah')
        ->and($kepsek->role_list)->toBe(['kepala_sekolah', 'guru', 'musyrif'])
        ->and($kepsekUser->role)->toBe('kepala_sekolah');

    // 3. Impor Guru dengan roles berisi ketua_yayasan -> jabatan utama otomatis ketua_yayasan
    $csvContent = "nik,nip,nuptk,nama,jenis_kelamin,tempat_lahir,tanggal_lahir,kode_unit,roles,status_kepegawaian,telepon,email,pendidikan_terakhir,tanggal_masuk,alamat\n";
    $csvContent .= "3302010101750102,197501012005011102,1234567890123102,Ketua Yayasan Mengajar,L,Purwokerto,1975-05-05,{$unit->kode_unit},\"guru,ketua_yayasan\",tetap,081234567102,ketua.guru@putraharapan.my.id,S2 Pendidikan,2010-07-01,Jl. Yayasan\n";
    $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('guru_ketua_import.csv', $csvContent);

    $this->actingAs($admin)->post('/guru/import', ['file' => $file])->assertRedirect('/guru');

    $ketua = Karyawan::where('nik', '3302010101750102')->firstOrFail();
    $ketuaUser = User::where('karyawan_id', $ketua->id)->firstOrFail();

    expect($ketua->role)->toBe('ketua_yayasan')
        ->and($ketua->role_list)->toBe(['ketua_yayasan', 'guru'])
        ->and($ketuaUser->role)->toBe('ketua_yayasan');

    $this->actingAs($ketuaUser)->get('/bi')->assertStatus(200);

    // 4. Multi-role musyrif + staf + guru lewat endpoint Karyawan
    $this->actingAs($admin)->post('/karyawan', [
        'nik' => '3302010101930103',
        'nama' => 'Pegawai Tiga Peran',
        'jenis_kelamin' => 'L',
        'tanggal_lahir' => '1993-04-04',
        'unit_id' => $unit->id,
        'role' => 'musyrif',
        'roles' => ['musyrif', 'staf', 'guru'],
        'status_kepegawaian' => 'tetap',
        'telepon' => '081234567103',
        'email' => 'tiga.peran@putraharapan.my.id',
        'tanggal_masuk' => '2024-01-01',
        'password' => 'rahasia123',
    ])->assertRedirect('/karyawan');

    $multi = Karyawan::where('nik', '3302010101930103')->firstOrFail();
    expect($multi->role)->toBe('guru')
        ->and($multi->role_list)->toBe(['guru', 'musyrif', 'staf']);
});

test('can create, update, replace, and delete vendor logo via web and cleans up on destroy', function () {
    \Illuminate\Support\Facades\Storage::fake('public');
    $user = User::factory()->create(['role' => 'superadmin']);

    $logo1 = \Illuminate\Http\UploadedFile::fake()->image('vendor_logo_1.png');

    // 1. Create vendor with logo
    $res = $this->actingAs($user)->post('/vendor', [
        'kode_vendor' => 'VND-LOGO-01',
        'nama_vendor' => 'PT Mitra Berlogo',
        'kategori' => 'teknologi',
        'nama_kontak' => 'Rudi Hartono',
        'telepon' => '081234567890',
        'email' => 'rudi@mitralogo.id',
        'alamat' => 'Jl. Sudirman No. 1',
        'status' => 'aktif',
        'logo' => $logo1,
    ]);

    $res->assertRedirect('/vendor');
    $res->assertSessionHasNoErrors();

    $vendor = \App\Models\Vendor::where('kode_vendor', 'VND-LOGO-01')->firstOrFail();
    expect($vendor->logo)->not->toBeNull()
        ->and($vendor->logo_url)->toBe(asset('storage/' . $vendor->logo));
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists($vendor->logo);
    $firstLogoPath = $vendor->logo;

    // 2. Update metadata without logo keeps existing logo intact
    $resKeep = $this->actingAs($user)->post("/vendor/{$vendor->id}", [
        'kode_vendor' => 'VND-LOGO-01',
        'nama_vendor' => 'PT Mitra Berlogo Nusantara',
        'kategori' => 'teknologi',
        'nama_kontak' => 'Rudi Hartono',
        'telepon' => '081234567890',
        'email' => 'rudi@mitralogo.id',
        'alamat' => 'Jl. Sudirman No. 2',
        'status' => 'aktif',
        'hapus_logo' => 0,
    ], [
        'X-HTTP-Method-Override' => 'PUT',
    ]);

    $resKeep->assertSessionHasNoErrors();
    $vendor->refresh();
    expect($vendor->nama_vendor)->toBe('PT Mitra Berlogo Nusantara')
        ->and($vendor->logo)->toBe($firstLogoPath);
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists($firstLogoPath);

    // 3. Replace logo with new file removes the old file
    $logo2 = \Illuminate\Http\UploadedFile::fake()->image('vendor_logo_2.jpg');
    $resReplace = $this->actingAs($user)->post("/vendor/{$vendor->id}", [
        'kode_vendor' => 'VND-LOGO-01',
        'nama_vendor' => 'PT Mitra Berlogo Nusantara',
        'kategori' => 'teknologi',
        'telepon' => '081234567890',
        'status' => 'aktif',
        'logo' => $logo2,
    ], [
        'X-HTTP-Method-Override' => 'PUT',
    ]);

    $resReplace->assertSessionHasNoErrors();
    $vendor->refresh();
    expect($vendor->logo)->not->toBe($firstLogoPath);
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists($vendor->logo);
    \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($firstLogoPath);
    $secondLogoPath = $vendor->logo;

    // 4. Reject invalid non-image upload
    $invalidFile = \Illuminate\Http\UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');
    $resInvalid = $this->actingAs($user)->post("/vendor/{$vendor->id}", [
        'kode_vendor' => 'VND-LOGO-01',
        'nama_vendor' => 'PT Mitra Berlogo Nusantara',
        'kategori' => 'teknologi',
        'telepon' => '081234567890',
        'status' => 'aktif',
        'logo' => $invalidFile,
    ], [
        'X-HTTP-Method-Override' => 'PUT',
    ]);
    $resInvalid->assertSessionHasErrors(['logo']);

    // 5. Remove logo via hapus_logo
    $resDeleteLogo = $this->actingAs($user)->post("/vendor/{$vendor->id}", [
        'kode_vendor' => 'VND-LOGO-01',
        'nama_vendor' => 'PT Mitra Berlogo Nusantara',
        'kategori' => 'teknologi',
        'telepon' => '081234567890',
        'status' => 'aktif',
        'hapus_logo' => 1,
    ], [
        'X-HTTP-Method-Override' => 'PUT',
    ]);

    $resDeleteLogo->assertSessionHasNoErrors();
    $vendor->refresh();
    expect($vendor->logo)->toBeNull()
        ->and($vendor->logo_url)->toBeNull();
    \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($secondLogoPath);

    // 6. Re-upload logo and verify vendor destroy deletes logo file
    $logo3 = \Illuminate\Http\UploadedFile::fake()->image('vendor_logo_3.webp');
    $this->actingAs($user)->post("/vendor/{$vendor->id}", [
        'kode_vendor' => 'VND-LOGO-01',
        'nama_vendor' => 'PT Mitra Berlogo Nusantara',
        'kategori' => 'teknologi',
        'telepon' => '081234567890',
        'status' => 'aktif',
        'logo' => $logo3,
    ], [
        'X-HTTP-Method-Override' => 'PUT',
    ])->assertSessionHasNoErrors();

    $vendor->refresh();
    $thirdLogoPath = $vendor->logo;
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists($thirdLogoPath);

    $this->actingAs($user)->delete("/vendor/{$vendor->id}")->assertRedirect('/vendor');
    $this->assertSoftDeleted('vendor', ['id' => $vendor->id]);
    \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($thirdLogoPath);
});

test('vendor api v1 supports logo upload, preserves logo on json update, and deletes via hapus_logo', function () {
    \Illuminate\Support\Facades\Storage::fake('public');
    $user = User::factory()->create(['role' => 'superadmin']);
    \Laravel\Sanctum\Sanctum::actingAs($user);

    $logo = \Illuminate\Http\UploadedFile::fake()->image('api_vendor_logo.png');

    $createRes = $this->postJson('/api/v1/vendor', [
        'kode_vendor' => 'VND-API-LOGO',
        'nama_vendor' => 'PT API Partner',
        'kategori' => 'sarana_prasarana',
        'telepon' => '081299998888',
        'status' => 'aktif',
        'logo' => $logo,
    ]);

    $createRes->assertStatus(201);
    $vendorId = $createRes->json('data.id');
    $vendor = \App\Models\Vendor::findOrFail($vendorId);
    expect($vendor->logo)->not->toBeNull()
        ->and($createRes->json('data.logo_url'))->toBe(asset('storage/' . $vendor->logo));
    $storedPath = $vendor->logo;
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists($storedPath);

    // JSON update without logo or hapus_logo must preserve existing logo
    $updateRes = $this->putJson("/api/v1/vendor/{$vendorId}", [
        'kode_vendor' => 'VND-API-LOGO',
        'nama_vendor' => 'PT API Partner Updated',
        'kategori' => 'sarana_prasarana',
        'telepon' => '081299998888',
        'status' => 'non_aktif',
    ]);

    $updateRes->assertStatus(200)
        ->assertJsonPath('data.nama_vendor', 'PT API Partner Updated')
        ->assertJsonPath('data.logo_url', asset('storage/' . $storedPath));

    // Delete logo via API hapus_logo=true
    $clearRes = $this->putJson("/api/v1/vendor/{$vendorId}", [
        'kode_vendor' => 'VND-API-LOGO',
        'nama_vendor' => 'PT API Partner Updated',
        'kategori' => 'sarana_prasarana',
        'telepon' => '081299998888',
        'status' => 'non_aktif',
        'hapus_logo' => true,
    ]);

    $clearRes->assertStatus(200)
        ->assertJsonPath('data.logo_url', null);
    \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($storedPath);
});

test('units reject boarding jenjang and siswa tracks is_boarding flag across web, api, filter, and csv', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);

    // 1. Legacy BOARDING / SMP_BOARDING / SMA_BOARDING rejected; SMP & SMA accepted
    foreach (['BOARDING', 'SMP_BOARDING', 'SMA_BOARDING'] as $deprecatedJenjang) {
        $this->actingAs($admin)->post('/units', [
            'kode_unit' => 'OLD-' . substr($deprecatedJenjang, 0, 5),
            'nama_unit' => "Unit {$deprecatedJenjang}",
            'jenjang' => $deprecatedJenjang,
            'is_aktif' => true,
        ])->assertSessionHasErrors('jenjang');
    }

    $this->actingAs($admin)->post('/units', [
        'kode_unit' => 'SMP',
        'nama_unit' => 'SMP Putra Harapan',
        'jenjang' => 'SMP',
        'is_aktif' => true,
    ])->assertRedirect('/units');

    $this->actingAs($admin)->post('/units', [
        'kode_unit' => 'SMA',
        'nama_unit' => 'SMA Putra Harapan',
        'jenjang' => 'SMA',
        'is_aktif' => true,
    ])->assertRedirect('/units');

    $smpUnit = Unit::where('kode_unit', 'SMP')->firstOrFail();
    $smaUnit = Unit::where('kode_unit', 'SMA')->firstOrFail();

    // 2. Age 11 accepted in SMP (10-20), rejected in SMA (13-22); is_boarding stored directly on Siswa
    $dob11 = now()->subYears(11)->format('Y-m-d');

    $this->actingAs($admin)->post('/siswa', [
        'nisn' => '0099881101',
        'nama_lengkap' => 'Santri SMP Boarding',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => $dob11,
        'unit_id' => $smpUnit->id,
        'is_boarding' => '1',
        'alamat' => 'Asrama SMP',
        'angkatan' => 2026,
        'status' => 'aktif',
    ])->assertSessionHasNoErrors();

    $this->actingAs($admin)->post('/siswa', [
        'nisn' => '0099881102',
        'nama_lengkap' => 'Calon SMA Terlalu Muda',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => $dob11,
        'unit_id' => $smaUnit->id,
        'is_boarding' => true,
        'alamat' => 'Asrama SMA',
        'angkatan' => 2026,
        'status' => 'aktif',
    ])->assertSessionHasErrors('tanggal_lahir');

    // 3. Siswa Reguler di SMA (is_boarding = false) & filter Web/API is_boarding
    $this->actingAs($admin)->post('/siswa', [
        'nisn' => '0099881103',
        'nama_lengkap' => 'Siswa SMA Reguler',
        'jenis_kelamin' => 'P',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => now()->subYears(16)->format('Y-m-d'),
        'unit_id' => $smaUnit->id,
        'is_boarding' => '0',
        'alamat' => 'Jl. Reguler',
        'angkatan' => 2026,
        'status' => 'aktif',
    ])->assertSessionHasNoErrors();

    expect(Siswa::where('nisn', '0099881101')->firstOrFail()->is_boarding)->toBeTrue()
        ->and(Siswa::where('nisn', '0099881103')->firstOrFail()->is_boarding)->toBeFalse();

    $boardingFilterPage = $this->actingAs($admin)->get('/siswa?is_boarding=1')->assertOk()->viewData('page')['props'];
    expect(collect($boardingFilterPage['siswa']['data'])->pluck('nisn')->all())->toBe(['0099881101']);

    $exportCsv = $this->actingAs($admin)->get('/siswa/export?is_boarding=1')->streamedContent();
    expect($exportCsv)->toContain('0099881101')
        ->and($exportCsv)->toContain('Ya')
        ->and($exportCsv)->not->toContain('0099881103');

    $accuracy = app(\App\Services\DataQualityEvaluatorService::class)->evaluateAccuracy();
    expect($accuracy['inaccurate_records'])->toBe(0)
        ->and($accuracy['by_entity']['siswa']['passed'])->toBe(2)
        ->and($accuracy['by_entity']['siswa']['failed'])->toBe(0);
});

test('orang tua enforces dapodik income ranges across web, api, legacy edit, and csv export', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);

    // 1. Web Inertia prop menyediakan daftar standar Dapodik
    $this->actingAs($admin)->get('/orang-tua')
        ->assertStatus(200)
        ->assertInertia(fn ($page) => $page
            ->component('OrangTua/Index')
            ->where('penghasilanOptions', OrangTua::PENGHASILAN_OPTIONS)
        );

    // 2. Web POST menolak input teks bebas dan menerima rentang Dapodik
    $this->actingAs($admin)->post('/orang-tua', [
        'nama_ayah' => 'Budi Santoso',
        'penghasilan_ayah' => '5jt',
        'nama_ibu' => 'Siti Aminah',
        'penghasilan_ibu' => 'Rp 3.000.000',
        'telepon' => '081234560001',
        'email' => 'ortu.dapodik.fail@putraharapan.my.id',
        'password' => 'rahasia123',
        'alamat' => 'Jl. Melati No. 1',
    ])->assertSessionHasErrors(['penghasilan_ayah', 'penghasilan_ibu']);

    $this->actingAs($admin)->post('/orang-tua', [
        'nama_ayah' => 'Budi Santoso',
        'penghasilan_ayah' => 'Rp 5.000.000 - Rp 20.000.000',
        'nama_ibu' => 'Siti Aminah',
        'penghasilan_ibu' => 'Tidak Berpenghasilan',
        'telepon' => '081234560002',
        'email' => 'ortu.dapodik.ok@putraharapan.my.id',
        'password' => 'rahasia123',
        'alamat' => 'Jl. Melati No. 2',
    ])->assertRedirect('/orang-tua')->assertSessionHasNoErrors();

    $ortuWeb = OrangTua::where('telepon', '081234560002')->firstOrFail();
    expect($ortuWeb->penghasilan_ayah)->toBe('Rp 5.000.000 - Rp 20.000.000')
        ->and($ortuWeb->penghasilan_ibu)->toBe('Tidak Berpenghasilan');

    // 3. API V1 juga menegakkan standar Dapodik
    \Laravel\Sanctum\Sanctum::actingAs($admin);

    $this->postJson('/api/v1/orang-tua', [
        'nama_ayah' => 'Ayah API Invalid',
        'penghasilan_ayah' => '< Rp 3.000.000',
        'telepon' => '081234560003',
        'email' => 'ortu.api.fail@putraharapan.my.id',
        'password' => 'rahasia123',
        'alamat' => 'Jl. Anggrek No. 3',
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['penghasilan_ayah']);

    $this->postJson('/api/v1/orang-tua', [
        'nama_ayah' => 'Ayah API Valid',
        'penghasilan_ayah' => '> Rp 20.000.000',
        'nama_ibu' => 'Ibu API Valid',
        'penghasilan_ibu' => 'Rp 1.000.000 - Rp 1.999.999',
        'telepon' => '081234560004',
        'email' => 'ortu.api.ok@putraharapan.my.id',
        'password' => 'rahasia123',
        'alamat' => 'Jl. Anggrek No. 4',
    ])->assertStatus(201)
        ->assertJsonPath('data.penghasilan_ayah', '> Rp 20.000.000')
        ->assertJsonPath('data.penghasilan_ibu', 'Rp 1.000.000 - Rp 1.999.999');

    // 4. Data lama di database tetap bisa diedit field lain tanpa gagal, tetapi menolak perubahan ke teks bebas baru
    $legacyOrtu = OrangTua::create([
        'nama_ayah' => 'Ayah Lama',
        'penghasilan_ayah' => 'Rp 4.500.000',
        'nama_ibu' => 'Ibu Lama',
        'penghasilan_ibu' => 'Tidak Ada',
        'telepon' => '081234560005',
        'email' => 'ortu.legacy@putraharapan.my.id',
        'alamat' => 'Jl. Lama No. 5',
    ]);

    $this->putJson("/api/v1/orang-tua/{$legacyOrtu->id}", [
        'nama_ayah' => 'Ayah Lama',
        'penghasilan_ayah' => 'Rp 4.500.000',
        'nama_ibu' => 'Ibu Lama',
        'penghasilan_ibu' => 'Tidak Ada',
        'telepon' => '081234560005',
        'email' => 'ortu.legacy@putraharapan.my.id',
        'alamat' => 'Jl. Lama No. 5 Diperbarui',
    ])->assertStatus(200);

    $this->putJson("/api/v1/orang-tua/{$legacyOrtu->id}", [
        'nama_ayah' => 'Ayah Lama',
        'penghasilan_ayah' => 'Rp 7.000.000 bebas',
        'penghasilan_ibu' => '3jt bebas',
        'telepon' => '081234560005',
        'email' => 'ortu.legacy@putraharapan.my.id',
        'alamat' => 'Jl. Lama No. 5',
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['penghasilan_ayah', 'penghasilan_ibu']);

    $this->actingAs($admin)->put("/orang-tua/{$legacyOrtu->id}", [
        'nama_ayah' => 'Ayah Lama',
        'penghasilan_ayah' => 'Rp 2.000.000 - Rp 4.999.999',
        'penghasilan_ibu' => '',
        'telepon' => '081234560005',
        'email' => 'ortu.legacy@putraharapan.my.id',
        'alamat' => 'Jl. Lama No. 5 Web',
    ])->assertRedirect('/orang-tua')->assertSessionHasNoErrors();

    expect($legacyOrtu->fresh()->penghasilan_ayah)->toBe('Rp 2.000.000 - Rp 4.999.999')
        ->and($legacyOrtu->fresh()->penghasilan_ibu)->toBeNull();

    // 5. Ekspor CSV Orang Tua menyertakan kolom Penghasilan Ayah & Ibu pada posisi yang selaras
    $exportRes = $this->actingAs($admin)->get('/orang-tua/export');
    $exportRes->assertStatus(200);
    $csvLines = preg_split('/\r\n|\n|\r/', trim(ltrim($exportRes->streamedContent(), "\xEF\xBB\xBF")));
    $headers = str_getcsv($csvLines[0]);
    $ayahIncomeIdx = array_search('Penghasilan Ayah', $headers, true);
    $ibuIncomeIdx = array_search('Penghasilan Ibu', $headers, true);

    expect($ayahIncomeIdx)->not->toBeFalse()
        ->and($ibuIncomeIdx)->not->toBeFalse();

    $parsedRows = array_map(fn ($line) => str_getcsv($line), array_slice($csvLines, 1));
    $webRow = collect($parsedRows)->first(fn ($row) => (int) ($row[0] ?? 0) === $ortuWeb->id);

    expect($webRow[$ayahIncomeIdx] ?? null)->toBe('Rp 5.000.000 - Rp 20.000.000')
        ->and($webRow[$ibuIncomeIdx] ?? null)->toBe('Tidak Berpenghasilan');
});

test('ekstrakurikuler supports kurikulum mapping with is_wajib flag, same-unit pembina, ruang, conflict checks, and csv import/export', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $unitSmp = Unit::factory()->create(['kode_unit' => 'SMP', 'jenjang' => 'SMP']);
    $unitSma = Unit::factory()->create(['kode_unit' => 'SMA', 'jenjang' => 'SMA']);
    $operatorSmp = User::factory()->create(['role' => 'operator', 'unit_id' => $unitSmp->id]);

    $k13 = \App\Models\Kurikulum::create(['kode_kurikulum' => 'K13-2013', 'nama_kurikulum' => 'Kurikulum 2013', 'is_aktif' => true]);
    $kumer = \App\Models\Kurikulum::create(['kode_kurikulum' => 'KUMER-2026', 'nama_kurikulum' => 'Kurikulum Merdeka 2026', 'is_aktif' => true]);
    $ta = TahunAjaran::factory()->create([
        'kode' => 'TA-EKS-2026',
        'tanggal_mulai' => '2027-01-04',
        'tanggal_selesai' => '2027-06-18',
        'is_aktif' => true,
        'kurikulum_id' => $kumer->id,
    ]);
    $ta->unitKurikulum()->create(['unit_id' => $unitSma->id, 'kurikulum_id' => $k13->id]);

    $pembinaSmp = Karyawan::factory()->create([
        'unit_id' => $unitSmp->id,
        'nip' => '199001012026011001',
        'role' => 'guru',
        'is_aktif' => true,
    ]);
    $pembinaSma = Karyawan::factory()->create([
        'unit_id' => $unitSma->id,
        'nip' => '199001012026011002',
        'role' => 'staf',
        'is_aktif' => true,
    ]);
    $gedungSma = Bangunan::factory()->create(['unit_id' => $unitSma->id, 'kode_bangunan' => 'GDG-SMA']);
    $ruangSma = Ruang::factory()->create(['bangunan_id' => $gedungSma->id, 'kode_ruang' => 'R-SMA-01']);

    // Tolak pembina lintas unit & ruang lintas unit & jam_selesai <= jam_mulai
    $this->actingAs($admin)->post('/ekstrakurikuler', [
        'kode_ekskul' => 'ERR-CROSS',
        'nama_ekskul' => 'Robotika Error',
        'unit_id' => $unitSmp->id,
        'pembina_id' => $pembinaSma->id,
        'ruang_id' => $ruangSma->id,
        'hari' => 'jumat',
        'jam_mulai' => '16:00',
        'jam_selesai' => '15:00',
        'kategori' => 'pilihan',
        'is_aktif' => true,
    ])->assertSessionHasErrors(['pembina_id', 'ruang_id', 'jam_selesai']);

    // Terima payload lengkap dengan status Wajib berbeda per kurikulum (Pramuka wajib di K13, pilihan di KUMER)
    $this->actingAs($admin)->post('/ekstrakurikuler', [
        'kode_ekskul' => 'PRM-SMP',
        'nama_ekskul' => 'Pramuka Penggalang SMP',
        'unit_id' => $unitSmp->id,
        'kurikulum_ids' => [$k13->id, $kumer->id],
        'wajib_kurikulum_ids' => [$k13->id],
        'pembina_id' => $pembinaSmp->id,
        'hari' => 'sabtu',
        'jam_mulai' => '14:30',
        'jam_selesai' => '16:00',
        'lokasi' => 'Lapangan Tengah',
        'kategori' => 'wajib',
        'kuota_default' => 40,
        'is_aktif' => true,
    ])->assertRedirect('/ekstrakurikuler')->assertSessionHasNoErrors();

    $ekskulSmp = \App\Models\Ekstrakurikuler::where('kode_ekskul', 'PRM-SMP')->firstOrFail();
    expect($ekskulSmp->pembina_id)->toBe($pembinaSmp->id)
        ->and($ekskulSmp->hari)->toBe('sabtu')
        ->and($ekskulSmp->jam_mulai)->toBe('14:30:00')
        ->and($ekskulSmp->jam_selesai)->toBe('16:00:00')
        ->and((bool) $ekskulSmp->kurikulum()->where('kurikulum.id', $k13->id)->firstOrFail()->pivot->is_wajib)->toBeTrue()
        ->and((bool) $ekskulSmp->kurikulum()->where('kurikulum.id', $kumer->id)->firstOrFail()->pivot->is_wajib)->toBeFalse();

    // Bentrok pembina sesama Ekstrakurikuler pada jam yang tumpang tindih ditolak
    $this->actingAs($admin)->post('/ekstrakurikuler', [
        'kode_ekskul' => 'ROB-CNF',
        'nama_ekskul' => 'Robotika Bentrok',
        'unit_id' => $unitSmp->id,
        'pembina_id' => $pembinaSmp->id,
        'hari' => 'sabtu',
        'jam_mulai' => '15:00',
        'jam_selesai' => '16:30',
        'kategori' => 'akademik_ilmiah',
        'is_aktif' => true,
    ])->assertSessionHasErrors(['pembina_id']);

    // CSV Export & Import with kode_kurikulum column
    $csvContent = "kode_ekskul,nama_ekskul,kode_unit,kode_kurikulum,nip_pembina,hari,jam_mulai,jam_selesai,kode_ruang,lokasi,kategori,kuota_default,is_aktif,deskripsi\n";
    $csvContent .= "FUT-SMP,Futsal SMP,SMP,K13-2013:pilihan; KUMER-2026:pilihan,199001012026011001,minggu,08:00,09:30,,Lapangan Futsal,olahraga,30,1,Latihan rutin\n";
    $csvContent .= "PRM-SMA,Pramuka Penegak SMA,SMA,K13-2013:wajib,199001012026011002,jumat,15:00,16:30,R-SMA-01,Lapangan SMA,wajib,45,1,Wajib di K13 SMA\n";
    $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('ekskul.csv', $csvContent);

    $this->actingAs($admin)->post('/ekstrakurikuler/import', ['file' => $file])
        ->assertRedirect('/ekstrakurikuler');

    $importedSmp = \App\Models\Ekstrakurikuler::where('kode_ekskul', 'FUT-SMP')->firstOrFail();
    $importedSma = \App\Models\Ekstrakurikuler::where('kode_ekskul', 'PRM-SMA')->firstOrFail();
    expect($importedSmp->pembina_id)->toBe($pembinaSmp->id)
        ->and($importedSmp->kurikulum->pluck('id')->all())->toContain($k13->id, $kumer->id);

    // Operator SMP melakukan sync-ekskul hanya untuk unitnya, ekskul SMA pada K13 tetap utuh
    $this->actingAs($operatorSmp)->put("/kurikulum/{$k13->id}/sync-ekskul", [
        'ekstrakurikuler_items' => [
            ['id' => $ekskulSmp->id, 'is_wajib' => true],
        ],
    ])->assertRedirect();

    expect($k13->ekstrakurikuler()->where('ekstrakurikuler.id', $importedSma->id)->exists())->toBeTrue()
        ->and($k13->ekstrakurikuler()->where('ekstrakurikuler.id', $importedSmp->id)->exists())->toBeFalse();

    // SIA API: resolusi is_wajib per kurikulum_id & tahun_ajaran_id + unit_id, plus format Y-m-d TahunAjaran
    $token = $admin->createToken('sia-consumer')->plainTextToken;
    $headers = ['Authorization' => "Bearer {$token}"];

    $resKumer = $this->withHeaders($headers)
        ->getJson("/api/v1/ekstrakurikuler?kurikulum_id={$kumer->id}")
        ->assertStatus(200);
    $prmKumer = collect($resKumer->json('data'))->firstWhere('kode_ekskul', 'PRM-SMP');
    expect($prmKumer['is_wajib'])->toBeFalse();

    $resTaSma = $this->withHeaders($headers)
        ->getJson("/api/v1/ekstrakurikuler?tahun_ajaran_id={$ta->id}&unit_id={$unitSma->id}")
        ->assertStatus(200);
    $prmSma = collect($resTaSma->json('data'))->firstWhere('kode_ekskul', 'PRM-SMA');
    expect($prmSma['is_wajib'])->toBeTrue();

    // TahunAjaran date serialization preserves Y-m-d without UTC shift under Asia/Jakarta
    $taApiRes = $this->withHeaders($headers)->getJson('/api/v1/tahun-ajaran')->assertStatus(200);
    $taPayload = collect($taApiRes->json('data'))->firstWhere('kode', 'TA-EKS-2026');
    expect($taPayload['tanggal_mulai'])->toBe('2027-01-04')
        ->and($taPayload['tanggal_selesai'])->toBe('2027-06-18');

    $taWebProps = $this->actingAs($admin)->get('/tahun-ajaran')->viewData('page')['props'];
    $taWebRow = collect($taWebProps['tahunAjaran']['data'])->firstWhere('kode', 'TA-EKS-2026');
    expect($taWebRow['tanggal_mulai'])->toBe('2027-01-04')
        ->and($taWebRow['tanggal_selesai'])->toBe('2027-06-18');

    $exportRes = $this->actingAs($admin)->get('/ekstrakurikuler/export');
    $exportRes->assertStatus(200);
    expect($exportRes->streamedContent())->toContain('PRM-SMP')
        ->and($exportRes->streamedContent())->toContain('KUMER-2026')
        ->and($exportRes->streamedContent())->toContain('Lapangan Futsal');
});
