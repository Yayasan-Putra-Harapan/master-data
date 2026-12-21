<?php

use App\Models\Alumni;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Unit;
use App\Models\User;
use App\Services\AnggotaKelasService;
use App\Services\DataQualityEvaluatorService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

test('authenticated admin can view alumni web page via inertia', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $unit = Unit::factory()->create(['kode_unit' => 'SMP', 'jenjang' => 'SMP']);
    $alumni = Alumni::factory()->create([
        'unit_id' => $unit->id,
        'jenjang_lulus' => 'SMP',
        'tahun_lulus' => 2024,
    ]);

    $this->actingAs($admin)
        ->get('/alumni')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Alumni/Index')
            ->has('alumni.data', 1)
            ->where('alumni.data.0.id', $alumni->id)
        );
});

test('graduating a student via siswa form keeps SSO account active with alumni role', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $unit = Unit::factory()->create(['kode_unit' => 'SMA', 'jenjang' => 'SMA']);

    $siswa = Siswa::create([
        'nisn' => '0088776601',
        'nama_lengkap' => 'Nadia Lulus SMA',
        'jenis_kelamin' => 'P',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => now()->subYears(18)->format('Y-m-d'),
        'unit_id' => $unit->id,
        'alamat' => 'Jl. Gerilya No. 1',
        'angkatan' => 2022,
        'status' => 'aktif',
    ]);

    $this->actingAs($admin)->put("/siswa/{$siswa->id}", [
        'nisn' => $siswa->nisn,
        'nama_lengkap' => $siswa->nama_lengkap,
        'jenis_kelamin' => 'P',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => $siswa->tanggal_lahir->format('Y-m-d'),
        'unit_id' => $unit->id,
        'alamat' => 'Jl. Gerilya No. 1',
        'angkatan' => 2022,
        'status' => 'lulus',
        'tahun_lulus' => 2025,
    ])->assertRedirect('/siswa');

    $user = User::where('siswa_id', $siswa->id)->firstOrFail();
    expect($user->is_aktif)->toBeTrue()
        ->and($user->role)->toBe('alumni')
        ->and($user->unit_id)->toBe($unit->id);

    $alumni = Alumni::where('siswa_id', $siswa->id)->where('unit_id', $unit->id)->first();
    expect($alumni)->not->toBeNull()
        ->and($alumni->tahun_lulus)->toBe(2025)
        ->and($alumni->jenjang_lulus)->toBe('SMA');

    $defaultPassword = $siswa->tanggal_lahir->format('dmY');
    $loginRes = $this->postJson('/api/v1/auth/login', [
        'login' => $user->email,
        'password' => $defaultPassword,
    ]);

    $loginRes->assertStatus(200)
        ->assertJsonPath('data.user.role', 'alumni')
        ->assertJsonPath('data.user.roles.0', 'alumni')
        ->assertJsonPath('data.user.siswa.jenjang_lulus_terakhir', 'SMA')
        ->assertJsonPath('data.user.siswa.tahun_lulus_terakhir', 2025);
});

test('student who graduated SMP and continues to active SMA counts as both SMP alumni and active SMA student', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $unitSmp = Unit::factory()->create(['kode_unit' => 'SMP', 'nama_unit' => 'SMP Putra Harapan', 'jenjang' => 'SMP']);
    $unitSma = Unit::factory()->create(['kode_unit' => 'SMA', 'nama_unit' => 'SMA Putra Harapan', 'jenjang' => 'SMA']);
    $ta = TahunAjaran::factory()->create(['is_aktif' => true]);
    $kelasSma = Kelas::factory()->create(['unit_id' => $unitSma->id, 'tahun_ajaran_id' => $ta->id]);

    $siswa = Siswa::create([
        'nisn' => '0088776602',
        'nama_lengkap' => 'Budi Berjenjang',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Banyumas',
        'tanggal_lahir' => now()->subYears(16)->format('Y-m-d'),
        'unit_id' => $unitSma->id,
        'alamat' => 'Jl. Sudirman No. 9',
        'angkatan' => 2024,
        'status' => 'aktif',
    ]);

    // Catat sebagai Alumni SMP lewat form /alumni tanpa mengubah status aktif SMA
    $this->actingAs($admin)->post('/alumni', [
        'siswa_id' => $siswa->id,
        'unit_id' => $unitSmp->id,
        'tahun_lulus' => 2024,
        'catatan' => 'Lanjut ke SMA yayasan',
    ])->assertRedirect('/alumni');

    $siswa->refresh();
    $user = User::where('siswa_id', $siswa->id)->firstOrFail();

    expect($siswa->status)->toBe('aktif')
        ->and($siswa->unit_id)->toBe($unitSma->id)
        ->and($user->role)->toBe('siswa')
        ->and($user->is_aktif)->toBeTrue();

    // Tetap bisa masuk rombel kelas SMA
    $availableIds = app(AnggotaKelasService::class)->getAvailableSiswaForKelas($kelasSma)->pluck('id')->all();
    expect($availableIds)->toContain($siswa->id);

    // Duplikat (siswa_id, unit_id SMP) ditolak
    $this->actingAs($admin)->post('/alumni', [
        'siswa_id' => $siswa->id,
        'unit_id' => $unitSmp->id,
        'tahun_lulus' => 2024,
    ])->assertSessionHasErrors('unit_id');

    $token = $admin->createToken('portal-alumni')->plainTextToken;

    // User API & Auth Me menampilkan multi-role ['siswa', 'alumni'] + jenjang terakhir SMP
    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson("/api/v1/users/{$user->id}")
        ->assertOk()
        ->assertJsonPath('data.role', 'siswa')
        ->assertJsonPath('data.roles', ['siswa', 'alumni'])
        ->assertJsonPath('data.siswa.jenjang_lulus_terakhir', 'SMP')
        ->assertJsonPath('data.siswa.tahun_lulus_terakhir', 2024);

    // Filter users?role=alumni menemukan siswa berjenjang juga
    $filteredUsers = $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/users?role=alumni')
        ->assertOk();
    expect(collect($filteredUsers->json('data'))->pluck('id')->all())->toContain($user->id);

    // Nanti ketika lulus SMA 2027, latestAlumni & jenjang terakhir berubah menjadi SMA
    $siswa->pendingTahunLulus = 2027;
    $siswa->update(['status' => 'lulus']);

    $allAlumni = $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/alumni')
        ->assertOk();
    expect($allAlumni->json('data'))->toHaveCount(2);

    $latestOnly = $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/alumni?latest_only=1')
        ->assertOk();
    expect($latestOnly->json('data'))->toHaveCount(1)
        ->and($latestOnly->json('data.0.jenjang_lulus'))->toBe('SMA')
        ->and($latestOnly->json('data.0.tahun_lulus'))->toBe(2027);
});

test('historical adult alumnus bypasses active student age validation and preserves BI accuracy score', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $unitSmp = Unit::factory()->create(['kode_unit' => 'SMP', 'jenjang' => 'SMP']);
    $unitSma = Unit::factory()->create(['kode_unit' => 'SMA', 'jenjang' => 'SMA']);

    // Siswa aktif SMA berumur 16 tahun (akurat)
    Siswa::create([
        'nisn' => '0088776603',
        'nama_lengkap' => 'Siswa Aktif Akurat',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => now()->subYears(16)->format('Y-m-d'),
        'unit_id' => $unitSma->id,
        'alamat' => 'Jl. Aktif',
        'angkatan' => 2025,
        'status' => 'aktif',
    ]);

    // Input alumni angkatan lama kelahiran 1995 (usia ~31 tahun) melalui halaman /alumni
    $this->actingAs($admin)->post('/alumni', [
        'nisn' => '0095001122',
        'nik' => '3302010101950001',
        'nama_lengkap' => 'Alumni Angkatan Lama',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => '1995-01-01',
        'unit_id' => $unitSmp->id,
        'tahun_lulus' => 2010,
        'no_hp' => '081234567890',
        'alamat' => 'Jl. Veteran No. 12',
    ])->assertRedirect('/alumni')
        ->assertSessionHasNoErrors();

    $siswa = Siswa::where('nisn', '0095001122')->firstOrFail();
    $user = User::where('siswa_id', $siswa->id)->firstOrFail();

    expect($siswa->status)->toBe('lulus')
        ->and($siswa->angkatan)->toBe(2010)
        ->and($user->role)->toBe('alumni')
        ->and($user->email)->toBe('alumni.lama@siswa.putraharapan.my.id')
        ->and($user->is_aktif)->toBeTrue();

    // Update alumni dewasa langsung via /siswa (status lulus) tidak ditolak aturan usia SMP
    $this->actingAs($admin)->put("/siswa/{$siswa->id}", [
        'nisn' => $siswa->nisn,
        'nama_lengkap' => 'Alumni Angkatan Lama Revisi',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => '1995-01-01',
        'unit_id' => $unitSmp->id,
        'alamat' => 'Jl. Veteran No. 15',
        'angkatan' => 2010,
        'status' => 'lulus',
    ])->assertSessionHasNoErrors();

    // DataQualityEvaluatorService::evaluateAccuracy hanya menghitung siswa aktif untuk entitas siswa
    $accuracy = app(DataQualityEvaluatorService::class)->evaluateAccuracy();
    expect($accuracy['inaccurate_records'])->toBe(0)
        ->and($accuracy['score'])->toBe(100.0)
        ->and($accuracy['by_entity']['siswa']['passed'])->toBe(1)
        ->and($accuracy['by_entity']['siswa']['failed'])->toBe(0)
        ->and($accuracy['by_entity']['siswa']['score'])->toBe(100.0);
});

test('editing alumni updates shared biodata and deleting alumni keeps shared siswa and supports clean restore', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $unitSmp = Unit::factory()->create(['kode_unit' => 'SMP', 'jenjang' => 'SMP']);
    $unitSma = Unit::factory()->create(['kode_unit' => 'SMA', 'jenjang' => 'SMA']);

    $siswa = Siswa::create([
        'nisn' => '0088776604',
        'nama_lengkap' => 'Citra Alumni',
        'jenis_kelamin' => 'P',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => now()->subYears(16)->format('Y-m-d'),
        'unit_id' => $unitSma->id,
        'alamat' => 'Jl. Lama No. 1',
        'angkatan' => 2025,
        'status' => 'aktif',
    ]);

    $this->actingAs($admin)->post('/alumni', [
        'siswa_id' => $siswa->id,
        'unit_id' => $unitSmp->id,
        'tahun_lulus' => 2024,
    ])->assertRedirect('/alumni');

    $alumni = Alumni::where('siswa_id', $siswa->id)->firstOrFail();

    // Edit no_hp dan alamat melalui endpoint alumni tanpa mengganggu unit aktif SMA
    $this->actingAs($admin)->put("/alumni/{$alumni->id}", [
        'nisn' => $siswa->nisn,
        'nama_lengkap' => 'Citra Alumni Updated',
        'jenis_kelamin' => 'P',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => $siswa->tanggal_lahir->format('Y-m-d'),
        'no_hp' => '081399887766',
        'alamat' => 'Jl. Baru No. 99',
        'unit_id' => $unitSmp->id,
        'tahun_lulus' => 2024,
        'catatan' => 'Ketua OSIS SMP',
    ])->assertRedirect('/alumni');

    $siswa->refresh();
    expect($siswa->nama_lengkap)->toBe('Citra Alumni Updated')
        ->and($siswa->no_hp)->toBe('081399887766')
        ->and($siswa->unit_id)->toBe($unitSma->id)
        ->and($siswa->status)->toBe('aktif')
        ->and($siswa->user->fresh()->email)->toBe('citra.updated@siswa.putraharapan.my.id');

    // Hapus catatan alumni -> siswa induk tetap ada, user roles kembali tanpa alumni
    $this->actingAs($admin)->delete("/alumni/{$alumni->id}")
        ->assertRedirect('/alumni');

    expect(Siswa::find($siswa->id))->not->toBeNull()
        ->and(Alumni::find($alumni->id))->toBeNull();

    // Tambahkan ulang (siswa_id, unit_id) setelah soft delete -> restore bersih tanpa error duplikasi SQL
    $this->actingAs($admin)->post('/alumni', [
        'siswa_id' => $siswa->id,
        'unit_id' => $unitSmp->id,
        'tahun_lulus' => 2024,
    ])->assertRedirect('/alumni')
        ->assertSessionHasNoErrors();

    expect(Alumni::where('siswa_id', $siswa->id)->where('unit_id', $unitSmp->id)->exists())->toBeTrue();
});

test('operator unit scoping and CSV import work properly for alumni', function () {
    $unitA = Unit::factory()->create(['kode_unit' => 'SMP', 'jenjang' => 'SMP']);
    $unitB = Unit::factory()->create(['kode_unit' => 'SMA', 'jenjang' => 'SMA']);
    $operatorA = User::factory()->operator($unitA)->create();
    $admin = User::factory()->create(['role' => 'superadmin']);

    // Siswa yang sudah ada di unit SMA
    $activeSma = Siswa::create([
        'nisn' => '0088776610',
        'nama_lengkap' => 'Siti Lanjut SMA',
        'jenis_kelamin' => 'P',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => now()->subYears(16)->format('Y-m-d'),
        'unit_id' => $unitB->id,
        'alamat' => 'Jl. Ahmad Yani',
        'angkatan' => 2025,
        'status' => 'aktif',
    ]);

    // Alumni dari unit B tidak boleh diedit/dihapus operator unit A
    $alumniB = Alumni::factory()->create([
        'unit_id' => $unitB->id,
        'jenjang_lulus' => 'SMA',
        'tahun_lulus' => 2024,
    ]);

    $this->actingAs($operatorA)
        ->delete("/alumni/{$alumniB->id}")
        ->assertForbidden();

    // Operator A mengimpor CSV berisi 1 siswa existing (Siti) lulus SMP 2025, 1 alumni lama SMP 2018, dan 1 baris unit SMA (dilewati)
    $csvContent = "nisn,nis,nik,nama_lengkap,nama_panggilan,jenis_kelamin,tempat_lahir,tanggal_lahir,agama,kode_unit,tahun_lulus,no_hp,alamat,angkatan,catatan\n"
        ."0088776610,,,,,,,,,SMP,2025,,,,Lulus SMP lanjut SMA\n"
        ."0098112233,20150009,3302010101030009,Reza Alumni Lama,Reza,L,Purwokerto,2003-07-15,Islam,SMP,2018,081234560001,Jl. Kampus No. 5,2015,Angkatan 2015\n"
        ."0098112244,20220001,3302010101060008,Bukan Unit A,Bukan,L,Purwokerto,2006-05-01,Islam,SMA,2024,081234560002,Jl. Lain,2021,Harus dilewati\n";

    $file = UploadedFile::fake()->createWithContent('alumni.csv', $csvContent);

    $this->actingAs($operatorA)->post('/alumni/import', ['file' => $file])
        ->assertRedirect('/alumni');

    expect(Alumni::where('siswa_id', $activeSma->id)->where('unit_id', $unitA->id)->exists())->toBeTrue()
        ->and($activeSma->fresh()->status)->toBe('aktif')
        ->and($activeSma->fresh()->unit_id)->toBe($unitB->id);

    $reza = Siswa::where('nisn', '0098112233')->firstOrFail();
    expect($reza->status)->toBe('lulus')
        ->and(Alumni::where('siswa_id', $reza->id)->where('tahun_lulus', 2018)->exists())->toBeTrue();

    expect(Siswa::where('nisn', '0098112244')->exists())->toBeFalse();

    // Pastikan route export & template bisa diakses admin
    $this->actingAs($admin)->get('/alumni/template')->assertOk();
    $this->actingAs($admin)->get('/alumni/export')->assertOk();
});

test('updating graduated alumni unit_id succeeds without observer unique collision or soft-delete trap', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $unitSmp = Unit::factory()->create(['kode_unit' => 'SMP', 'jenjang' => 'SMP']);
    $unitSma = Unit::factory()->create(['kode_unit' => 'SMA', 'jenjang' => 'SMA']);

    $siswa = Siswa::create([
        'nisn' => '0088776620',
        'nama_lengkap' => 'Ubah Unit Lulus',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => '2006-05-01',
        'unit_id' => $unitSmp->id,
        'alamat' => 'Jl. Sudirman',
        'angkatan' => 2021,
        'status' => 'lulus',
    ]);

    $alumni = Alumni::where('siswa_id', $siswa->id)->where('unit_id', $unitSmp->id)->firstOrFail();

    // Simulasikan pernah ada catatan soft-deleted untuk SMA agar menguji forceDelete konflik
    $trashedTarget = Alumni::create([
        'siswa_id' => $siswa->id,
        'unit_id' => $unitSma->id,
        'jenjang_lulus' => 'SMA',
        'tahun_lulus' => 2024,
    ]);
    $trashedTarget->delete();

    $this->actingAs($admin)->put("/alumni/{$alumni->id}", [
        'nisn' => $siswa->nisn,
        'nama_lengkap' => 'Ubah Unit Lulus',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => '2006-05-01',
        'alamat' => 'Jl. Sudirman',
        'unit_id' => $unitSma->id,
        'tahun_lulus' => 2025,
    ])->assertRedirect('/alumni')->assertSessionHasNoErrors();

    expect($alumni->fresh()->unit_id)->toBe($unitSma->id)
        ->and($alumni->fresh()->jenjang_lulus)->toBe('SMA')
        ->and($alumni->fresh()->tahun_lulus)->toBe(2025)
        ->and($siswa->fresh()->unit_id)->toBe($unitSma->id);
});

test('api v1 alumni enforces backoffice write guard and operator unit scoping', function () {
    $unitA = Unit::factory()->create(['kode_unit' => 'SMP', 'jenjang' => 'SMP']);
    $unitB = Unit::factory()->create(['kode_unit' => 'SMA', 'jenjang' => 'SMA']);

    $admin = User::factory()->create(['role' => 'superadmin']);
    $operatorA = User::factory()->operator($unitA)->create();

    $alumniA = Alumni::factory()->create(['unit_id' => $unitA->id, 'jenjang_lulus' => 'SMP', 'tahun_lulus' => 2024]);
    $alumniB = Alumni::factory()->create(['unit_id' => $unitB->id, 'jenjang_lulus' => 'SMA', 'tahun_lulus' => 2024]);

    $alumniUser = User::where('siswa_id', $alumniA->siswa_id)->firstOrFail();
    $alumniToken = $alumniUser->createToken('alumni-mobile')->plainTextToken;
    $operatorToken = $operatorA->createToken('op-token')->plainTextToken;
    $adminToken = $admin->createToken('portal-alumni')->plainTextToken;

    // Non-backoffice token (alumni sendiri) tidak boleh baca daftar PII alumni atau mutate/hapus
    $this->withHeader('Authorization', "Bearer {$alumniToken}")
        ->getJson('/api/v1/alumni')
        ->assertForbidden();
    $this->withHeader('Authorization', "Bearer {$alumniToken}")
        ->putJson("/api/v1/alumni/{$alumniA->id}", ['tahun_lulus' => 2020])
        ->assertForbidden();
    $this->withHeader('Authorization', "Bearer {$alumniToken}")
        ->deleteJson("/api/v1/alumni/{$alumniA->id}")
        ->assertForbidden();

    // Operator hanya melihat dan mengelola unit sendiri di API
    app('auth')->forgetGuards();
    $opList = $this->withHeader('Authorization', "Bearer {$operatorToken}")
        ->getJson('/api/v1/alumni')
        ->assertOk();
    expect(collect($opList->json('data'))->pluck('id')->all())->toBe([$alumniA->id]);

    app('auth')->forgetGuards();
    $this->withHeader('Authorization', "Bearer {$operatorToken}")
        ->getJson("/api/v1/alumni/{$alumniB->id}")
        ->assertForbidden();
    app('auth')->forgetGuards();
    $this->withHeader('Authorization', "Bearer {$operatorToken}")
        ->deleteJson("/api/v1/alumni/{$alumniB->id}")
        ->assertForbidden();

    // Superadmin token mengakses lintas unit secara penuh
    app('auth')->forgetGuards();
    $this->withHeader('Authorization', "Bearer {$adminToken}")
        ->getJson('/api/v1/alumni')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

test('soft deleting siswa cascades to alumni and rejects soft-deleted siswa_id cleanly', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $unit = Unit::factory()->create(['kode_unit' => 'SMP', 'jenjang' => 'SMP']);
    $unitOther = Unit::factory()->create(['kode_unit' => 'SMA', 'jenjang' => 'SMA']);

    $siswa = Siswa::create([
        'nisn' => '0088776630',
        'nis' => 'NIS-UNIQ-1',
        'nik' => '3302010101050099',
        'nama_lengkap' => 'Siswa Akan Dihapus',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => '2005-08-17',
        'unit_id' => $unit->id,
        'alamat' => 'Jl. Merdeka',
        'angkatan' => 2019,
        'status' => 'lulus',
    ]);

    $alumni = Alumni::where('siswa_id', $siswa->id)->firstOrFail();

    // Hapus siswa -> alumni ikut ter-soft-delete
    $siswa->delete();
    expect(Alumni::find($alumni->id))->toBeNull();

    // Memilih siswa yang terhapus saat tambah alumni gagal validasi (422/session error, bukan 404)
    $this->actingAs($admin)->post('/alumni', [
        'siswa_id' => $siswa->id,
        'unit_id' => $unitOther->id,
        'tahun_lulus' => 2025,
    ])->assertSessionHasErrors('siswa_id');

    // Duplicate NIS pada import CSV dilewati sebagai error baris (tidak men-crash transaksi)
    $csvContent = "nisn,nis,nik,nama_lengkap,nama_panggilan,jenis_kelamin,tempat_lahir,tanggal_lahir,agama,kode_unit,tahun_lulus,no_hp,alamat,angkatan,catatan\n"
        ."0088776631,NIS-UNIQ-1,3302010101050088,Duplikat NIS,Dup,L,Purwokerto,2005-01-01,Islam,SMP,2021,081234560009,Jl. Test,2018,Test\n";
    $file = UploadedFile::fake()->createWithContent('dup-nis.csv', $csvContent);

    $this->actingAs($admin)->post('/alumni/import', ['file' => $file])
        ->assertRedirect('/alumni');

    expect(Siswa::where('nisn', '0088776631')->exists())->toBeFalse();
});

test('alumni enforces jenjang hierarchy including SMP_BOARDING == SMP and SMA_BOARDING == SMA', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $unitSd = Unit::factory()->create(['kode_unit' => 'SD', 'jenjang' => 'SD']);
    $unitSmp = Unit::factory()->create(['kode_unit' => 'SMP', 'jenjang' => 'SMP']);
    $unitSmpBoarding = Unit::factory()->create(['kode_unit' => 'SMP-BRD', 'jenjang' => 'SMP_BOARDING']);
    $unitSma = Unit::factory()->create(['kode_unit' => 'SMA', 'jenjang' => 'SMA']);
    $unitSmaBoarding = Unit::factory()->create(['kode_unit' => 'SMA-BRD', 'jenjang' => 'SMA_BOARDING']);

    // 1. Siswa SD tidak boleh tercatat sebagai alumni SMP, SMP Boarding, SMA, atau SMA Boarding
    $siswaSd = Siswa::create([
        'nisn' => '0088779001',
        'nama_lengkap' => 'Anak SD Aktif',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => now()->subYears(10)->format('Y-m-d'),
        'unit_id' => $unitSd->id,
        'alamat' => 'Jl. SD',
        'angkatan' => 2024,
        'status' => 'aktif',
    ]);

    foreach ([$unitSmp, $unitSmpBoarding, $unitSma, $unitSmaBoarding] as $higherUnit) {
        $this->actingAs($admin)->post('/alumni', [
            'siswa_id' => $siswaSd->id,
            'unit_id' => $higherUnit->id,
            'tahun_lulus' => 2026,
        ])->assertSessionHasErrors('unit_id');
    }

    // Siswa SD yang masih aktif pada SD wajib mark_siswa_lulus = true bila dicatat alumni SD
    $this->actingAs($admin)->post('/alumni', [
        'siswa_id' => $siswaSd->id,
        'unit_id' => $unitSd->id,
        'tahun_lulus' => 2026,
        'mark_siswa_lulus' => false,
    ])->assertSessionHasErrors('unit_id');

    $this->actingAs($admin)->post('/alumni', [
        'siswa_id' => $siswaSd->id,
        'unit_id' => $unitSd->id,
        'tahun_lulus' => 2026,
        'mark_siswa_lulus' => true,
    ])->assertRedirect('/alumni')->assertSessionHasNoErrors();

    expect($siswaSd->fresh()->status)->toBe('lulus');

    // Sudah lulus SD -> tetap ditolak bila dicoba tambah sebagai alumni SMA
    $this->actingAs($admin)->post('/alumni', [
        'siswa_id' => $siswaSd->id,
        'unit_id' => $unitSma->id,
        'tahun_lulus' => 2026,
    ])->assertSessionHasErrors('unit_id');

    // 2. Siswa SMP Reguler ditolak sebagai alumni SMP Boarding (setara beda unit)
    $siswaSmp = Siswa::create([
        'nisn' => '0088779002',
        'nama_lengkap' => 'Anak SMP Aktif',
        'jenis_kelamin' => 'P',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => now()->subYears(13)->format('Y-m-d'),
        'unit_id' => $unitSmp->id,
        'alamat' => 'Jl. SMP',
        'angkatan' => 2024,
        'status' => 'aktif',
    ]);

    $this->actingAs($admin)->post('/alumni', [
        'siswa_id' => $siswaSmp->id,
        'unit_id' => $unitSmpBoarding->id,
        'tahun_lulus' => 2026,
    ])->assertSessionHasErrors('unit_id');

    // 3. Siswa SMA Boarding boleh dicatat sebagai alumni SMP / SD (jenjang di bawahnya)
    $siswaSmaBoarding = Siswa::create([
        'nisn' => '0088779003',
        'nama_lengkap' => 'Santri SMA Boarding',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => now()->subYears(16)->format('Y-m-d'),
        'unit_id' => $unitSmaBoarding->id,
        'alamat' => 'Asrama SMA',
        'angkatan' => 2025,
        'status' => 'aktif',
    ]);

    $this->actingAs($admin)->post('/alumni', [
        'siswa_id' => $siswaSmaBoarding->id,
        'unit_id' => $unitSmp->id,
        'tahun_lulus' => 2025,
    ])->assertRedirect('/alumni')->assertSessionHasNoErrors();

    $alumniRec = Alumni::where('siswa_id', $siswaSmaBoarding->id)->where('unit_id', $unitSmp->id)->firstOrFail();

    // Edit catatan alumni siswa aktif SMA Boarding ke SMA Reguler (setara beda unit) ditolak
    $this->actingAs($admin)->put("/alumni/{$alumniRec->id}", [
        'unit_id' => $unitSma->id,
        'tahun_lulus' => 2025,
    ])->assertSessionHasErrors('unit_id');

    // 4. Siswa aktif SMA Reguler boleh dicatat alumni SMP Boarding (5 < 6)
    $siswaSmaReg = Siswa::create([
        'nisn' => '0088779004',
        'nama_lengkap' => 'Siswa SMA Dari Boarding',
        'jenis_kelamin' => 'P',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => now()->subYears(16)->format('Y-m-d'),
        'unit_id' => $unitSma->id,
        'alamat' => 'Jl. SMA',
        'angkatan' => 2025,
        'status' => 'aktif',
    ]);

    $this->actingAs($admin)->post('/alumni', [
        'siswa_id' => $siswaSmaReg->id,
        'unit_id' => $unitSmpBoarding->id,
        'tahun_lulus' => 2025,
    ])->assertRedirect('/alumni')->assertSessionHasNoErrors();

    // 5. Uji simetri setara (SMA <-> SMA_BOARDING, SMP_BOARDING <-> SMP) dan SMA_BOARDING -> SMP_BOARDING (diizinkan)
    $this->actingAs($admin)->post('/alumni', [
        'siswa_id' => $siswaSmaReg->id,
        'unit_id' => $unitSmaBoarding->id,
        'tahun_lulus' => 2026,
    ])->assertSessionHasErrors('unit_id');

    $this->actingAs($admin)->post('/alumni', [
        'siswa_id' => $siswaSmaBoarding->id,
        'unit_id' => $unitSmpBoarding->id,
        'tahun_lulus' => 2025,
    ])->assertRedirect('/alumni')->assertSessionHasNoErrors();

    $this->actingAs($admin)->post('/alumni', [
        'siswa_id' => $siswaSmaBoarding->id,
        'unit_id' => $unitSma->id,
        'tahun_lulus' => 2026,
    ])->assertSessionHasErrors('unit_id');

    $siswaSmpBoarding = Siswa::create([
        'nisn' => '0088779005',
        'nama_lengkap' => 'Santri SMP Boarding',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => now()->subYears(13)->format('Y-m-d'),
        'unit_id' => $unitSmpBoarding->id,
        'alamat' => 'Asrama SMP',
        'angkatan' => 2025,
        'status' => 'aktif',
    ]);

    $this->actingAs($admin)->post('/alumni', [
        'siswa_id' => $siswaSmpBoarding->id,
        'unit_id' => $unitSmp->id,
        'tahun_lulus' => 2026,
    ])->assertSessionHasErrors('unit_id');

    // Edit catatan alumni lama milik siswa aktif SMA Boarding ke unit aktifnya (tanpa proses lulus) ditolak
    $this->actingAs($admin)->put("/alumni/{$alumniRec->id}", [
        'unit_id' => $unitSmaBoarding->id,
        'tahun_lulus' => 2025,
    ])->assertSessionHasErrors('unit_id');

    // 6. Status mutasi/keluar pada SD tidak boleh melewati validasi hierarki saat edit alumni
    $siswaMutasiSd = Siswa::create([
        'nisn' => '0088779006',
        'nama_lengkap' => 'Siswa Mutasi SD',
        'jenis_kelamin' => 'P',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => now()->subYears(11)->format('Y-m-d'),
        'unit_id' => $unitSd->id,
        'alamat' => 'Jl. Mutasi',
        'angkatan' => 2023,
        'status' => 'mutasi',
    ]);
    $alumniMutasiSd = Alumni::syncForGraduation($siswaMutasiSd, $unitSd, 2025, true);

    $this->actingAs($admin)->put("/alumni/{$alumniMutasiSd->id}", [
        'unit_id' => $unitSma->id,
        'tahun_lulus' => 2025,
    ])->assertSessionHasErrors('unit_id');
    expect($alumniMutasiSd->fresh()->unit_id)->toBe($unitSd->id);

    // 7. Siswa lulus multi-jenjang (SMP 2022 + SMA 2025): edit terbaru tidak boleh turun di bawah/konflik SMP, edit lama tidak boleh konflik SMA
    $siswaMultiLulus = Siswa::create([
        'nisn' => '0088779007',
        'nama_lengkap' => 'Alumni Berjenjang',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => now()->subYears(18)->format('Y-m-d'),
        'unit_id' => $unitSma->id,
        'alamat' => 'Jl. Lulus',
        'angkatan' => 2022,
        'status' => 'lulus',
    ]);
    $alumniMultiSmp = Alumni::syncForGraduation($siswaMultiLulus, $unitSmp, 2022, true);
    $alumniMultiSma = Alumni::syncForGraduation($siswaMultiLulus, $unitSma, 2025, true);

    // Tidak boleh menurunkan catatan SMA (2025) ke SD maupun menyetarakan ke SMP Boarding (konflik dgn SMP 2022)
    $this->actingAs($admin)->put("/alumni/{$alumniMultiSma->id}", [
        'unit_id' => $unitSd->id,
        'tahun_lulus' => 2025,
    ])->assertSessionHasErrors('unit_id');

    $this->actingAs($admin)->put("/alumni/{$alumniMultiSma->id}", [
        'unit_id' => $unitSmpBoarding->id,
        'tahun_lulus' => 2025,
    ])->assertSessionHasErrors('unit_id');

    // Koreksi SMA (2025) -> SMA Boarding (2025) diperbolehkan dan ikut memperbarui siswa.unit_id
    $this->actingAs($admin)->put("/alumni/{$alumniMultiSma->id}", [
        'unit_id' => $unitSmaBoarding->id,
        'tahun_lulus' => 2025,
    ])->assertRedirect('/alumni')->assertSessionHasNoErrors();
    expect($siswaMultiLulus->fresh()->unit_id)->toBe($unitSmaBoarding->id);

    // Edit catatan lama SMP (2022) ke SMA Reguler ditolak (setara beda unit dgn unit_id terkini SMA Boarding)
    $this->actingAs($admin)->put("/alumni/{$alumniMultiSmp->id}", [
        'unit_id' => $unitSma->id,
        'tahun_lulus' => 2022,
    ])->assertSessionHasErrors('unit_id');

    // 8. Impor CSV tidak boleh mencatat siswa AKTIF SD sebagai alumni SMA maupun alumni SD (tanpa proses lulus)
    $siswaAktifSdCsv = Siswa::create([
        'nisn' => '0088779008',
        'nama_lengkap' => 'Anak SD Aktif CSV',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => now()->subYears(10)->format('Y-m-d'),
        'unit_id' => $unitSd->id,
        'alamat' => 'Jl. SD CSV',
        'angkatan' => 2024,
        'status' => 'aktif',
    ]);

    $csvContent = "nisn,kode_unit,tahun_lulus\n"
        ."0088779008,SMA,2026\n"
        ."0088779008,SD,2026\n";
    $file = UploadedFile::fake()->createWithContent('invalid-hierarchy.csv', $csvContent);

    $this->actingAs($admin)->post('/alumni/import', ['file' => $file])
        ->assertRedirect('/alumni');

    expect(Alumni::where('siswa_id', $siswaAktifSdCsv->id)->count())->toBe(0)
        ->and($siswaAktifSdCsv->fresh()->status)->toBe('aktif');
});


