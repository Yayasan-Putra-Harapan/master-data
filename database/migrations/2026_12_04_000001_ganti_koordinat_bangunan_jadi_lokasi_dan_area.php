<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lokasi bangunan dipisah menjadi:
 *  - latitude & longitude (DECIMAL 10,7 ≈ presisi 1 cm): titik penanda bangunan (peta, tautan Google Maps).
 *  - area (JSON): batas bangunan sebagai GeoJSON Polygon (RFC 7946), dipakai aplikasi lain untuk
 *    geofencing presensi. Urutan posisi [longitude, latitude], ring tertutup (titik akhir = titik awal).
 *
 * Isi kolom lama `koordinat` ("lat, lng") dipindah ke latitude/longitude, lalu kolomnya dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bangunan', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('luas');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->json('area')->nullable()->after('longitude')
                ->comment('GeoJSON Polygon (RFC 7946): {"type":"Polygon","coordinates":[[[lng,lat],...]]}');
        });

        if (Schema::hasColumn('bangunan', 'koordinat')) {
            foreach (DB::table('bangunan')->whereNotNull('koordinat')->where('koordinat', '!=', '')->select('id', 'koordinat', 'keterangan')->lazyById() as $b) {
                $titik = self::pisahKoordinat((string) $b->koordinat);

                if ($titik !== null) {
                    DB::table('bangunan')->where('id', $b->id)->update(['latitude' => $titik[0], 'longitude' => $titik[1]]);

                    continue;
                }

                // Isi yang bukan "lat, lng" (mis. alamat, atau urutan tertukar) tidak dibuang diam-diam:
                // dipindah ke keterangan agar bisa diperbaiki manual.
                $catatan = '(Koordinat lama: '.$b->koordinat.')';
                $keterangan = trim((string) $b->keterangan);
                DB::table('bangunan')->where('id', $b->id)->update([
                    'keterangan' => mb_substr($keterangan === '' ? $catatan : $keterangan.' '.$catatan, 0, 500),
                ]);
            }

            Schema::table('bangunan', function (Blueprint $table) {
                $table->dropColumn('koordinat');
            });
        }
    }

    public function down(): void
    {
        Schema::table('bangunan', function (Blueprint $table) {
            $table->string('koordinat', 100)->nullable()->after('luas');
        });

        foreach (DB::table('bangunan')->whereNotNull('latitude')->whereNotNull('longitude')->select('id', 'latitude', 'longitude')->lazyById() as $b) {
            DB::table('bangunan')->where('id', $b->id)->update([
                'koordinat' => rtrim(rtrim((string) $b->latitude, '0'), '.').', '.rtrim(rtrim((string) $b->longitude, '0'), '.'),
            ]);
        }

        Schema::table('bangunan', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'area']);
        });
    }

    /**
     * "-7.4243, 109.2396" -> [-7.4243, 109.2396]. Teks lain (mis. alamat) diabaikan.
     *
     * @return array{0: float, 1: float}|null
     */
    private static function pisahKoordinat(string $teks): ?array
    {
        if (! preg_match('/^\s*(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)\s*$/', $teks, $m)) {
            return null;
        }

        $lat = round((float) $m[1], 7);
        $lng = round((float) $m[2], 7);

        return abs($lat) <= 90 && abs($lng) <= 180 ? [$lat, $lng] : null;
    }
};
