<?php

use App\Models\Bangunan;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/** GeoJSON Polygon persegi kecil di sekitar (lat, lng): posisi [lng, lat], ring tertutup. */
function areaPersegi(float $lat = -6.99, float $lng = 110.42, float $d = 0.0002): array
{
    return [
        'type' => 'Polygon',
        'coordinates' => [[
            [$lng - $d, $lat - $d],
            [$lng + $d, $lat - $d],
            [$lng + $d, $lat + $d],
            [$lng - $d, $lat + $d],
            [$lng - $d, $lat - $d],
        ]],
    ];
}

function dataBangunan(Unit $unit, array $ubah = []): array
{
    return array_replace([
        'kode_bangunan' => 'GDG-LOK-1',
        'nama_bangunan' => 'Asrama Putra',
        'unit_id' => $unit->id,
        'jumlah_lantai' => 2,
        'kondisi' => 'baik',
    ], $ubah);
}

test('bangunan menyimpan titik lokasi dan area geojson', function () {
    $user = User::factory()->create();
    $unit = Unit::factory()->create();

    $this->actingAs($user)
        ->post('/bangunan', dataBangunan($unit, ['latitude' => -6.99, 'longitude' => 110.42, 'area' => areaPersegi()]))
        ->assertRedirect('/bangunan')
        ->assertSessionHasNoErrors();

    $bangunan = Bangunan::where('kode_bangunan', 'GDG-LOK-1')->sole();
    expect($bangunan->latitude)->toBe(-6.99)
        ->and($bangunan->longitude)->toBe(110.42)
        ->and($bangunan->area['type'])->toBe('Polygon')
        ->and($bangunan->area['coordinates'][0])->toHaveCount(5)
        ->and($bangunan->area['coordinates'][0][0])->toBe([110.4198, -6.9902]);
});

test('area yang tidak valid ditolak', function (array $area, string $pesan) {
    $user = User::factory()->create();
    $unit = Unit::factory()->create();

    $this->actingAs($user)
        ->post('/bangunan', dataBangunan($unit, ['area' => $area]))
        ->assertSessionHasErrors('area');

    expect(session('errors')->first('area'))->toContain($pesan)
        ->and(Bangunan::count())->toBe(0);
})->with([
    'ring tidak tertutup' => [['type' => 'Polygon', 'coordinates' => [[[0, 0], [1, 0], [1, 1], [0, 1]]]], 'tertutup'],
    'sisi saling memotong' => [['type' => 'Polygon', 'coordinates' => [[[0, 0], [1, 1], [1, 0], [0, 1], [0, 0]]]], 'saling memotong'],
    'urutan lat/lng tertukar' => [['type' => 'Polygon', 'coordinates' => [[[-6.99, 110.42], [-6.99, 110.43], [-6.98, 110.43], [-6.99, 110.42]]]], 'longitude, latitude'],
    'kurang dari 3 titik' => [['type' => 'Polygon', 'coordinates' => [[[0, 0], [1, 0], [0, 0]]]], 'minimal 3'],
    'format [[lat, lng]] tanpa GeoJSON' => [[[-6.99, 110.42], [-6.99, 110.43], [-6.98, 110.43]], 'GeoJSON Polygon'],
]);

test('latitude dan longitude harus diisi berpasangan dan dalam rentang', function () {
    $user = User::factory()->create();
    $unit = Unit::factory()->create();

    $this->actingAs($user)
        ->post('/bangunan', dataBangunan($unit, ['latitude' => -6.99]))
        ->assertSessionHasErrors('longitude');

    $this->actingAs($user)
        ->post('/bangunan', dataBangunan($unit, ['latitude' => 110.42, 'longitude' => -6.99]))
        ->assertSessionHasErrors('latitude');
});

test('mengubah data bangunan tanpa mengirim area tidak menghapus area', function () {
    $user = User::factory()->create();
    $bangunan = Bangunan::factory()->denganArea()->create();

    $this->actingAs($user)
        ->put("/bangunan/{$bangunan->id}", dataBangunan($bangunan->unit, [
            'kode_bangunan' => $bangunan->kode_bangunan,
            'nama_bangunan' => 'Nama Baru',
        ]))
        ->assertRedirect('/bangunan');

    expect($bangunan->fresh()->nama_bangunan)->toBe('Nama Baru')
        ->and($bangunan->fresh()->area)->not->toBeNull();
});

test('halaman editor area bisa menyimpan dan menghapus area', function () {
    $user = User::factory()->create();
    $bangunan = Bangunan::factory()->create();
    $lain = Bangunan::factory()->denganArea()->create();

    $this->actingAs($user)->get("/bangunan/{$bangunan->id}/area")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Bangunan/Area')
            ->where('bangunan.id', $bangunan->id)
            ->has('bangunanLain', 1)
            ->where('bangunanLain.0.id', $lain->id));

    $this->actingAs($user)
        ->put("/bangunan/{$bangunan->id}/area", ['area' => areaPersegi()])
        ->assertRedirect("/bangunan/{$bangunan->id}/area")
        ->assertSessionHasNoErrors();
    expect($bangunan->fresh()->area['type'])->toBe('Polygon');

    $this->actingAs($user)
        ->put("/bangunan/{$bangunan->id}/area", ['area' => null])
        ->assertRedirect("/bangunan/{$bangunan->id}/area");
    expect($bangunan->fresh()->area)->toBeNull();
});

test('operator tidak bisa mengubah area bangunan unit lain', function () {
    $unitSendiri = Unit::factory()->create();
    $operator = User::factory()->operator($unitSendiri)->create();
    $bangunanLain = Bangunan::factory()->create(['unit_id' => Unit::factory()->create()->id]);

    $this->actingAs($operator)->get("/bangunan/{$bangunanLain->id}/area")->assertForbidden();
    $this->actingAs($operator)
        ->put("/bangunan/{$bangunanLain->id}/area", ['area' => areaPersegi()])
        ->assertForbidden();

    expect($bangunanLain->fresh()->area)->toBeNull();
});

test('api bangunan mengirim latitude, longitude, dan area geojson', function () {
    $user = User::factory()->create();
    $bangunan = Bangunan::factory()->denganArea()->create();
    $token = $user->createToken('test-token')->plainTextToken;

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson("/api/v1/bangunan/{$bangunan->id}")
        ->assertOk()
        ->assertJsonPath('data.latitude', $bangunan->latitude)
        ->assertJsonPath('data.longitude', $bangunan->longitude)
        ->assertJsonPath('data.area.type', 'Polygon')
        ->assertJsonCount(5, 'data.area.coordinates.0')
        ->assertJsonMissingPath('data.koordinat');
});

test('impor csv menerima area geojson dan kolom koordinat dari template lama', function () {
    $user = User::factory()->create();
    $unit = Unit::factory()->create();
    $area = str_replace('"', '""', json_encode(areaPersegi(-7.4243, 109.2396)));

    $csv = "kode_bangunan,nama_bangunan,kode_unit,jumlah_lantai,latitude,longitude,area,kondisi\n";
    $csv .= "GDG-AREA-1,Gedung Berarea,{$unit->kode_unit},1,-7.4243,109.2396,\"{$area}\",baik\n";
    $csv .= "GDG-AREA-2,Gedung Area Salah,{$unit->kode_unit},1,,,\"{\"\"type\"\":\"\"Polygon\"\"}\",baik\n";
    $this->actingAs($user)
        ->post('/bangunan/import', ['file' => UploadedFile::fake()->createWithContent('area.csv', $csv)])
        ->assertRedirect('/bangunan');

    expect(Bangunan::where('kode_bangunan', 'GDG-AREA-1')->sole()->area['coordinates'][0])->toHaveCount(5)
        ->and(Bangunan::where('kode_bangunan', 'GDG-AREA-2')->exists())->toBeFalse();

    $csvLama = "kode_bangunan,nama_bangunan,kode_unit,jumlah_lantai,koordinat,kondisi\n";
    $csvLama .= "GDG-LAMA-1,Gedung Template Lama,{$unit->kode_unit},1,\"-7.4243, 109.2396\",baik\n";
    $this->actingAs($user)
        ->post('/bangunan/import', ['file' => UploadedFile::fake()->createWithContent('lama.csv', $csvLama)])
        ->assertRedirect('/bangunan');

    $lama = Bangunan::where('kode_bangunan', 'GDG-LAMA-1')->sole();
    expect($lama->latitude)->toBe(-7.4243)
        ->and($lama->longitude)->toBe(109.2396);
});

test('ekspor csv menyertakan latitude, longitude, dan area', function () {
    $user = User::factory()->create();
    Bangunan::factory()->denganArea()->create(['kode_bangunan' => 'GDG-EKS-1']);

    $isi = $this->actingAs($user)->get('/bangunan/export')->assertOk()->streamedContent();

    expect($isi)->toContain('Latitude,Longitude,"Area (GeoJSON)"')
        ->and($isi)->toContain('GDG-EKS-1')
        ->and($isi)->toContain('Polygon');
});
