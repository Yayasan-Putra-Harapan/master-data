<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validasi area bangunan berbentuk GeoJSON Polygon (RFC 7946):
 *
 *   {"type": "Polygon", "coordinates": [[[lng, lat], [lng, lat], ..., [lng, lat]]]}
 *
 * Aturan: satu ring saja (tanpa lubang), posisi [longitude, latitude], ring tertutup (titik akhir sama
 * dengan titik awal), minimal 3 titik berbeda, maksimal MAKS_TITIK, dan sisi-sisinya tidak saling
 * memotong (poligon "terpelintir" tidak bisa dipakai untuk cek titik di dalam area).
 */
class PoligonGeoJson implements ValidationRule
{
    public const MAKS_TITIK = 200;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $pesan = self::periksa($value);

        if ($pesan !== null) {
            $fail($pesan);
        }
    }

    /**
     * Pesan galat, atau null bila valid. Dipakai juga oleh impor CSV.
     */
    public static function periksa(mixed $nilai): ?string
    {
        if (! is_array($nilai) || ($nilai['type'] ?? null) !== 'Polygon' || ! isset($nilai['coordinates']) || ! is_array($nilai['coordinates'])) {
            return 'Area harus berupa GeoJSON Polygon: {"type": "Polygon", "coordinates": [[[lng, lat], ...]]}.';
        }

        if (count($nilai['coordinates']) !== 1 || ! is_array($nilai['coordinates'][0] ?? null)) {
            return 'Area harus terdiri dari tepat satu batas (tanpa lubang).';
        }

        $ring = array_values($nilai['coordinates'][0]);

        foreach ($ring as $i => $posisi) {
            if (! is_array($posisi) || count($posisi) !== 2 || ! is_numeric($posisi[0] ?? null) || ! is_numeric($posisi[1] ?? null)) {
                return 'Titik ke-'.($i + 1).' harus berbentuk [longitude, latitude].';
            }

            [$lng, $lat] = [(float) $posisi[0], (float) $posisi[1]];

            if ($lng < -180 || $lng > 180 || $lat < -90 || $lat > 90) {
                return 'Titik ke-'.($i + 1).' di luar rentang. Urutan GeoJSON adalah [longitude, latitude].';
            }
        }

        $n = count($ring);

        if ($n < 4) {
            return 'Area minimal 3 titik (4 posisi termasuk titik penutup).';
        }

        if ($n - 1 > self::MAKS_TITIK) {
            return 'Area maksimal '.self::MAKS_TITIK.' titik.';
        }

        $titik = array_map(fn (array $p) => [(float) $p[0], (float) $p[1]], $ring);

        if ($titik[0] !== $titik[$n - 1]) {
            return 'Batas area harus tertutup: titik terakhir sama dengan titik pertama.';
        }

        array_pop($titik);

        if (count(array_unique(array_map(fn (array $p) => $p[0].','.$p[1], $titik))) < 3) {
            return 'Area minimal 3 titik yang berbeda.';
        }

        if (self::berpotonganSendiri($titik)) {
            return 'Sisi-sisi area saling memotong. Urutkan titik mengelilingi bangunan.';
        }

        return null;
    }

    /**
     * Bentuk simpan untuk area yang SUDAH lolos validasi: angka float dibulatkan 7 desimal (≈ 1 cm)
     * dan hanya kunci `type` & `coordinates` yang disimpan.
     *
     * @param  array<mixed>|null  $area
     * @return array{type: 'Polygon', coordinates: list<list<array{0: float, 1: float}>>}|null
     */
    public static function normalisasi(?array $area): ?array
    {
        if ($area === null) {
            return null;
        }

        $ring = array_map(
            fn (array $p) => [round((float) $p[0], 7), round((float) $p[1], 7)],
            array_values($area['coordinates'][0]),
        );

        return ['type' => 'Polygon', 'coordinates' => [$ring]];
    }

    /**
     * True bila ada dua sisi tidak bersebelahan yang saling memotong. O(n²), cukup untuk ≤ 200 titik.
     *
     * @param  list<array{0: float, 1: float}>  $titik  ring tanpa titik penutup
     */
    private static function berpotonganSendiri(array $titik): bool
    {
        $n = count($titik);

        if ($n < 4) {
            return false;
        }

        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                // Sisi bersebelahan berbagi satu titik, wajar bersentuhan.
                if (($i + 1) % $n === $j || ($j + 1) % $n === $i) {
                    continue;
                }

                if (self::segmenBerpotongan($titik[$i], $titik[($i + 1) % $n], $titik[$j], $titik[($j + 1) % $n])) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  array{0: float, 1: float}  $p1
     * @param  array{0: float, 1: float}  $p2
     * @param  array{0: float, 1: float}  $q1
     * @param  array{0: float, 1: float}  $q2
     */
    private static function segmenBerpotongan(array $p1, array $p2, array $q1, array $q2): bool
    {
        $d1 = self::arah($q1, $q2, $p1);
        $d2 = self::arah($q1, $q2, $p2);
        $d3 = self::arah($p1, $p2, $q1);
        $d4 = self::arah($p1, $p2, $q2);

        if ((($d1 > 0 && $d2 < 0) || ($d1 < 0 && $d2 > 0)) && (($d3 > 0 && $d4 < 0) || ($d3 < 0 && $d4 > 0))) {
            return true;
        }

        return ($d1 == 0 && self::diSegmen($q1, $q2, $p1))
            || ($d2 == 0 && self::diSegmen($q1, $q2, $p2))
            || ($d3 == 0 && self::diSegmen($p1, $p2, $q1))
            || ($d4 == 0 && self::diSegmen($p1, $p2, $q2));
    }

    /**
     * @param  array{0: float, 1: float}  $a
     * @param  array{0: float, 1: float}  $b
     * @param  array{0: float, 1: float}  $c
     */
    private static function arah(array $a, array $b, array $c): float
    {
        return ($c[0] - $a[0]) * ($b[1] - $a[1]) - ($b[0] - $a[0]) * ($c[1] - $a[1]);
    }

    /**
     * Titik c (kolinear dengan a-b) berada di dalam kotak pembatas segmen a-b.
     *
     * @param  array{0: float, 1: float}  $a
     * @param  array{0: float, 1: float}  $b
     * @param  array{0: float, 1: float}  $c
     */
    private static function diSegmen(array $a, array $b, array $c): bool
    {
        return min($a[0], $b[0]) <= $c[0] && $c[0] <= max($a[0], $b[0])
            && min($a[1], $b[1]) <= $c[1] && $c[1] <= max($a[1], $b[1]);
    }
}
