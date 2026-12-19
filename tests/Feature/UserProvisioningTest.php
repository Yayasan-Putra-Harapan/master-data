<?php

use App\Models\Karyawan;
use App\Models\OrangTua;
use App\Models\Siswa;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

test('creating a siswa automatically provisions a linked user account', function () {
    $unit = Unit::factory()->create(['kode_unit' => 'SMA']);

    $siswa = Siswa::create([
        'nisn' => '0098765432',
        'nama_lengkap' => 'Renggo Siswa',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => '2008-05-15',
        'unit_id' => $unit->id,
        'alamat' => 'Jl. Jenderal Sudirman No. 10',
        'angkatan' => 2024,
        'status' => 'aktif',
    ]);

    $user = User::where('siswa_id', $siswa->id)->first();
    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Renggo Siswa')
        ->and($user->username)->toBe('0098765432')
        ->and($user->email)->toBe('renggo.siswa@siswa.putraharapan.my.id')
        ->and($user->role)->toBe('siswa')
        ->and($user->unit_id)->toBe($unit->id)
        ->and($user->is_aktif)->toBeTrue();

    // Default password is birthdate: 15052008
    expect(Hash::check('15052008', $user->password))->toBeTrue();
});

test('updating siswa status to lulus records alumni and keeps linked user active with alumni role', function () {
    $unit = Unit::factory()->create(['kode_unit' => 'SMA', 'jenjang' => 'SMA']);

    $siswa = Siswa::create([
        'nisn' => '0011223344',
        'nama_lengkap' => 'Alumni Hebat',
        'jenis_kelamin' => 'P',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => '2007-01-10',
        'unit_id' => $unit->id,
        'alamat' => 'Jl. Merdeka',
        'angkatan' => 2023,
        'status' => 'aktif',
    ]);

    $user = User::where('siswa_id', $siswa->id)->first();
    expect($user->is_aktif)->toBeTrue();

    $siswa->update(['status' => 'lulus']);

    $freshUser = $user->fresh();
    expect($freshUser->is_aktif)->toBeTrue()
        ->and($freshUser->role)->toBe('alumni')
        ->and($siswa->alumni()->where('unit_id', $unit->id)->exists())->toBeTrue();
});

test('updating non-alumni siswa status to mutasi deactivates the linked user account', function () {
    $unit = Unit::factory()->create();

    $siswa = Siswa::create([
        'nisn' => '0011223355',
        'nama_lengkap' => 'Siswa Mutasi',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => '2010-01-10',
        'unit_id' => $unit->id,
        'alamat' => 'Jl. Merdeka',
        'angkatan' => 2024,
        'status' => 'aktif',
    ]);

    $user = User::where('siswa_id', $siswa->id)->first();
    $siswa->update(['status' => 'mutasi']);

    expect($user->fresh()->is_aktif)->toBeFalse();
});

test('creating a karyawan automatically provisions a linked user account with appropriate role', function () {
    $unit = Unit::factory()->create(['kode_unit' => 'SD']);

    $karyawan = Karyawan::create([
        'nip' => '198801012015011001',
        'nik' => '3302010101880001',
        'nama' => 'Sri Wahyuni, S.Pd.',
        'jenis_kelamin' => 'P',
        'tempat_lahir' => 'Banyumas',
        'tanggal_lahir' => '1988-01-01',
        'unit_id' => $unit->id,
        'role' => 'guru',
        'status_kepegawaian' => 'tetap',
        'telepon' => '081234567890',
        'email' => 'sri.wahyuni@yayasan.ac.id',
        'tanggal_masuk' => '2015-01-01',
        'is_aktif' => true,
    ]);

    $user = User::where('karyawan_id', $karyawan->id)->first();
    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Sri Wahyuni, S.Pd.')
        ->and($user->username)->toBe('198801012015011001')
        ->and($user->email)->toBe('sri.wahyuni@yayasan.ac.id')
        ->and($user->role)->toBe('guru')
        ->and($user->unit_id)->toBe($unit->id)
        ->and($user->is_aktif)->toBeTrue();

    // Default password is birthdate: 01011988
    expect(Hash::check('01011988', $user->password))->toBeTrue();
});

test('student account cannot log in via web backoffice login screen', function () {
    $studentUser = User::factory()->create([
        'email' => 'siswa@siswa.yayasan.sch.id',
        'password' => Hash::make('password123'),
        'role' => 'siswa',
        'is_aktif' => true,
    ]);

    $response = $this->post('/login', [
        'email' => 'siswa@siswa.yayasan.sch.id',
        'password' => 'password123',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('email');
});

test('non-backoffice user cannot access web dashboard and is redirected to login', function () {
    $studentUser = User::factory()->create([
        'role' => 'siswa',
        'is_aktif' => true,
    ]);

    $response = $this->actingAs($studentUser)->get('/dashboard');

    $response->assertRedirect('/login');
    $this->assertGuest();
});

test('superadmin and operator can log in and access web dashboard', function () {
    $operator = User::factory()->create([
        'role' => 'operator',
        'password' => Hash::make('password123'),
    ]);

    $response = $this->post('/login', [
        'email' => $operator->email,
        'password' => 'password123',
    ]);

    $this->assertAuthenticatedAs($operator);
    $response->assertRedirect('/dashboard');
});

test('artisan users:sync-master command provisions all existing entities', function () {
    $unit = Unit::factory()->create();

    // Directly insert records if any
    $exitCode = Artisan::call('users:sync-master');
    expect($exitCode)->toBe(0);
});

test('creating siswa with custom username and password uses them instead of defaults', function () {
    $unit = Unit::factory()->create(['kode_unit' => 'SMP', 'jenjang' => 'SMP']);
    $admin = User::factory()->create();

    $response = $this->actingAs($admin)->post('/siswa', [
        'nisn' => '0077889900',
        'nama_lengkap' => 'Siswa Kustom',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => '2010-03-20',
        'unit_id' => $unit->id,
        'alamat' => 'Jl. Kustom No. 1',
        'angkatan' => 2024,
        'status' => 'aktif',
        'username' => 'siswa_kustom',
        'password' => 'rahasiaSiswa',
    ]);

    $response->assertSessionHasNoErrors();

    $siswa = Siswa::where('nisn', '0077889900')->firstOrFail();
    $user = User::where('siswa_id', $siswa->id)->firstOrFail();

    expect($user->username)->toBe('siswa_kustom')
        ->and(Hash::check('rahasiaSiswa', $user->password))->toBeTrue();
});

test('creating karyawan requires password and uses karyawan email for account', function () {
    $unit = Unit::factory()->create();
    $admin = User::factory()->create();

    // Without password -> validation error
    $this->actingAs($admin)->post('/karyawan', [
        'nik' => '3302010101900002',
        'nama' => 'Guru Tanpa Sandi',
        'jenis_kelamin' => 'L',
        'tanggal_lahir' => '1990-01-01',
        'unit_id' => $unit->id,
        'role' => 'guru',
        'status_kepegawaian' => 'tetap',
        'telepon' => '081234567891',
        'email' => 'guru.tanpa.sandi@putraharapan.my.id',
        'tanggal_masuk' => '2020-01-01',
    ])->assertSessionHasErrors('password');

    // With password -> account created with karyawan email
    $this->actingAs($admin)->post('/karyawan', [
        'nik' => '3302010101900003',
        'nama' => 'Guru Bersandi',
        'jenis_kelamin' => 'L',
        'tanggal_lahir' => '1990-01-01',
        'unit_id' => $unit->id,
        'role' => 'guru',
        'status_kepegawaian' => 'tetap',
        'telepon' => '081234567892',
        'email' => 'guru.bersandi@putraharapan.my.id',
        'tanggal_masuk' => '2020-01-01',
        'password' => 'sandiGuru123',
    ])->assertSessionHasNoErrors();

    $karyawan = Karyawan::where('nik', '3302010101900003')->firstOrFail();
    $user = User::where('karyawan_id', $karyawan->id)->firstOrFail();

    expect($user->email)->toBe('guru.bersandi@putraharapan.my.id')
        ->and($user->role)->toBe('guru')
        ->and(Hash::check('sandiGuru123', $user->password))->toBeTrue();
});

test('creating orang tua requires email and password for login account', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)->post('/orang-tua', [
        'telepon' => '081234567893',
        'alamat' => 'Jl. Ortu No. 1',
    ])->assertSessionHasErrors(['email', 'password']);

    $this->actingAs($admin)->post('/orang-tua', [
        'nama_ayah' => 'Ayah Kustom',
        'telepon' => '081234567894',
        'email' => 'ayah.kustom@putraharapan.my.id',
        'alamat' => 'Jl. Ortu No. 2',
        'password' => 'sandiOrtu123',
    ])->assertSessionHasNoErrors();

    $ortu = OrangTua::where('telepon', '081234567894')->firstOrFail();
    $user = User::where('orang_tua_id', $ortu->id)->firstOrFail();

    expect($user->email)->toBe('ayah.kustom@putraharapan.my.id')
        ->and($user->role)->toBe('orang_tua')
        ->and(Hash::check('sandiOrtu123', $user->password))->toBeTrue();
});

test('editing karyawan does not overwrite superadmin or operator user role', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $unit = Unit::factory()->create(['kode_unit' => 'SD', 'jenjang' => 'SD']);

    // 1. Staf dijadikan operator, lalu data pegawainya diedit -> role user tetap operator
    $this->actingAs($admin)->post('/karyawan', [
        'nik' => '3302010101890201',
        'nama' => 'Operator Dari Staf',
        'jenis_kelamin' => 'L',
        'tanggal_lahir' => '1989-02-01',
        'unit_id' => $unit->id,
        'role' => 'staf',
        'roles' => ['staf'],
        'status_kepegawaian' => 'tetap',
        'telepon' => '081234567201',
        'email' => 'operator.staf@putraharapan.my.id',
        'tanggal_masuk' => '2022-01-01',
        'password' => 'rahasia123',
    ])->assertRedirect('/karyawan');

    $karyawanOp = Karyawan::where('nik', '3302010101890201')->firstOrFail();
    $operatorUser = User::where('karyawan_id', $karyawanOp->id)->firstOrFail();

    $this->actingAs($admin)->put("/users/{$operatorUser->id}", [
        'name' => $operatorUser->name,
        'email' => $operatorUser->email,
        'role' => 'operator',
        'unit_id' => $unit->id,
        'is_aktif' => true,
    ])->assertRedirect('/users');

    expect($operatorUser->fresh()->role)->toBe('operator');

    $this->actingAs($admin)->put("/karyawan/{$karyawanOp->id}", [
        'nik' => $karyawanOp->nik,
        'nama' => 'Operator Dari Staf Diperbarui',
        'jenis_kelamin' => 'L',
        'tanggal_lahir' => '1989-02-01',
        'unit_id' => $unit->id,
        'role' => 'musyrif',
        'roles' => ['musyrif', 'staf'],
        'status_kepegawaian' => 'tetap',
        'telepon' => '081234567299',
        'email' => 'operator.staf@putraharapan.my.id',
        'tanggal_masuk' => '2022-01-01',
    ])->assertRedirect('/karyawan');

    expect($operatorUser->fresh()->role)->toBe('operator')
        ->and($operatorUser->fresh()->name)->toBe('Operator Dari Staf Diperbarui')
        ->and($karyawanOp->fresh()->role)->toBe('musyrif');

    // 2. Superadmin yang terhubung ke data karyawan tetap superadmin dengan unit_id null
    $superUser = User::factory()->create([
        'role' => 'superadmin',
        'unit_id' => null,
        'email' => 'super.pegawai@putraharapan.my.id',
    ]);

    $this->actingAs($admin)->post('/karyawan', [
        'nik' => '3302010101870202',
        'nama' => 'Superadmin Pegawai',
        'jenis_kelamin' => 'P',
        'tanggal_lahir' => '1987-03-01',
        'unit_id' => $unit->id,
        'role' => 'staf',
        'roles' => ['staf'],
        'status_kepegawaian' => 'tetap',
        'telepon' => '081234567202',
        'email' => 'super.pegawai@putraharapan.my.id',
        'tanggal_masuk' => '2020-01-01',
        'password' => 'rahasia123',
    ])->assertRedirect('/karyawan');

    $superUser->refresh();
    expect($superUser->role)->toBe('superadmin')
        ->and($superUser->unit_id)->toBeNull()
        ->and($superUser->karyawan_id)->not->toBeNull();
});

test('siswa default email normalizes first and last name and disambiguates collisions sequentially', function () {
    $unit = Unit::factory()->create(['kode_unit' => 'SMP', 'jenjang' => 'SMP']);

    // 1. Tiga kata -> depan.belakang
    $siswa1 = Siswa::create([
        'nisn' => '0010000001',
        'nama_lengkap' => 'Ahmad Dani Pratama',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => '2011-01-01',
        'unit_id' => $unit->id,
        'alamat' => 'Jl. 1',
        'angkatan' => 2024,
        'status' => 'aktif',
    ]);

    // 2. Nama depan & belakang sama -> ahmad.pratama2
    $siswa2 = Siswa::create([
        'nisn' => '0010000002',
        'nama_lengkap' => 'Ahmad Rizky Pratama',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => '2011-02-01',
        'unit_id' => $unit->id,
        'alamat' => 'Jl. 2',
        'angkatan' => 2024,
        'status' => 'aktif',
    ]);

    // 3. Kembar ketiga -> ahmad.pratama3
    $siswa3 = Siswa::create([
        'nisn' => '0010000003',
        'nama_lengkap' => 'Ahmad Pratama',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => '2011-03-01',
        'unit_id' => $unit->id,
        'alamat' => 'Jl. 3',
        'angkatan' => 2024,
        'status' => 'aktif',
    ]);

    // 4. Nama tunggal 1 kata -> sudirman
    $siswaSingle = Siswa::create([
        'nisn' => '0010000004',
        'nama_lengkap' => 'Sudirman',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => '2011-04-01',
        'unit_id' => $unit->id,
        'alamat' => 'Jl. 4',
        'angkatan' => 2024,
        'status' => 'aktif',
    ]);

    // 5. Nama dengan tanda baca & apostrof
    $siswaPunct = Siswa::create([
        'nisn' => '0010000005',
        'nama_lengkap' => "Mu'adz   Al-Ghazali",
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => '2011-05-01',
        'unit_id' => $unit->id,
        'alamat' => 'Jl. 5',
        'angkatan' => 2024,
        'status' => 'aktif',
    ]);

    expect($siswa1->user->email)->toBe('ahmad.pratama@siswa.putraharapan.my.id')
        ->and($siswa2->user->email)->toBe('ahmad.pratama2@siswa.putraharapan.my.id')
        ->and($siswa3->user->email)->toBe('ahmad.pratama3@siswa.putraharapan.my.id')
        ->and($siswaSingle->user->email)->toBe('sudirman@siswa.putraharapan.my.id')
        ->and($siswaPunct->user->email)->toBe('muadz.alghazali@siswa.putraharapan.my.id');

    // Update non-name field on siswa2 keeps sequential slot stable even after siswa1 renames away
    $siswa1->update(['nama_lengkap' => 'Deni Kusuma']);
    $siswa2->update(['alamat' => 'Jl. Baru No. 2']);
    expect($siswa1->user->fresh()->email)->toBe('deni.kusuma@siswa.putraharapan.my.id')
        ->and($siswa2->user->fresh()->email)->toBe('ahmad.pratama2@siswa.putraharapan.my.id');

    // Updating nama_lengkap recalculates email automatically (and falls back cleanly on >55 char names)
    $siswa3->update(['nama_lengkap' => 'Budi Hartono']);
    expect($siswa3->user->fresh()->email)->toBe('budi.hartono@siswa.putraharapan.my.id');

    $longNameSiswa = Siswa::create([
        'nisn' => '0010000006',
        'nama_lengkap' => str_repeat('a', 60).' Pratama',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => '2011-06-01',
        'unit_id' => $unit->id,
        'alamat' => 'Jl. 6',
        'angkatan' => 2024,
        'status' => 'aktif',
    ]);
    $localPart = explode('@', $longNameSiswa->user->email)[0];
    expect(strlen($localPart))->toBeLessThanOrEqual(55)
        ->and(str_ends_with($localPart, '.'))->toBeFalse();
});

test('creating siswa never hijacks unlinked or karyawan accounts by name-derived email', function () {
    $unit = Unit::factory()->create(['kode_unit' => 'SMP', 'jenjang' => 'SMP']);

    // Akun yatim (siswa_id null) kebetulan memegang budi.santoso@siswa.putraharapan.my.id
    $orphanUser = User::factory()->create([
        'name' => 'Orphan Budi',
        'username' => 'orphan_budi',
        'email' => 'budi.santoso@siswa.putraharapan.my.id',
        'role' => 'siswa',
        'siswa_id' => null,
        'password' => Hash::make('oldsecret123'),
    ]);

    $newSiswa = Siswa::create([
        'nisn' => '0030000001',
        'nama_lengkap' => 'Budi Santoso',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => '2011-08-17',
        'unit_id' => $unit->id,
        'alamat' => 'Jl. Merdeka',
        'angkatan' => 2024,
        'status' => 'aktif',
    ]);

    $siswaUser = User::where('siswa_id', $newSiswa->id)->firstOrFail();

    expect($orphanUser->fresh()->siswa_id)->toBeNull()
        ->and($siswaUser->id)->not->toBe($orphanUser->id)
        ->and($siswaUser->email)->toBe('budi.santoso2@siswa.putraharapan.my.id')
        ->and(Hash::check('17082011', $siswaUser->password))->toBeTrue();
});

test('soft deleted student holds email slot so subsequent student receives sequential number cleanly', function () {
    $unit = Unit::factory()->create(['kode_unit' => 'SMP', 'jenjang' => 'SMP']);

    $first = Siswa::create([
        'nisn' => '0030000010',
        'nama_lengkap' => 'Rina Wijaya',
        'jenis_kelamin' => 'P',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => '2011-01-01',
        'unit_id' => $unit->id,
        'alamat' => 'Jl. 1',
        'angkatan' => 2024,
        'status' => 'aktif',
    ]);
    $first->delete();

    $second = Siswa::create([
        'nisn' => '0030000011',
        'nama_lengkap' => 'Rina Wijaya',
        'jenis_kelamin' => 'P',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => '2011-02-02',
        'unit_id' => $unit->id,
        'alamat' => 'Jl. 2',
        'angkatan' => 2024,
        'status' => 'aktif',
    ]);

    expect($second->user->email)->toBe('rina.wijaya2@siswa.putraharapan.my.id');
});

test('sync-master migrates legacy nisn siswa emails to firstname.lastname format', function () {
    $unit = Unit::factory()->create(['kode_unit' => 'SMA', 'jenjang' => 'SMA']);

    $siswaA = Siswa::create([
        'nisn' => '0020000001',
        'nama_lengkap' => 'Siti Aminah',
        'jenis_kelamin' => 'P',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => '2008-06-10',
        'unit_id' => $unit->id,
        'alamat' => 'Jl. A',
        'angkatan' => 2024,
        'status' => 'aktif',
    ]);

    $siswaB = Siswa::create([
        'nisn' => '0020000002',
        'nama_lengkap' => 'Siti Nurhaliza Aminah',
        'jenis_kelamin' => 'P',
        'tempat_lahir' => 'Purwokerto',
        'tanggal_lahir' => '2008-07-10',
        'unit_id' => $unit->id,
        'alamat' => 'Jl. B',
        'angkatan' => 2024,
        'status' => 'aktif',
    ]);

    // Simulasikan akun lama sebelum migrasi format email
    $userA = User::where('siswa_id', $siswaA->id)->firstOrFail();
    $userB = User::where('siswa_id', $siswaB->id)->firstOrFail();
    $userA->update(['email' => '0020000001@siswa.putraharapan.my.id']);
    $userB->update(['email' => '0020000002@siswa.putraharapan.my.id']);

    Artisan::call('users:sync-master');
    Artisan::call('users:sync-master');

    expect($userA->fresh()->email)->toBe('siti.aminah@siswa.putraharapan.my.id')
        ->and($userB->fresh()->email)->toBe('siti.aminah2@siswa.putraharapan.my.id')
        ->and(User::where('siswa_id', $siswaA->id)->count())->toBe(1)
        ->and(User::where('siswa_id', $siswaB->id)->count())->toBe(1);
});
