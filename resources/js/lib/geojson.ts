import type { GeoJsonPolygon } from '@/types';

/** Titik di peta Leaflet: [latitude, longitude]. */
export type TitikPeta = [number, number];

/** 7 angka desimal ≈ 1 cm, sama dengan presisi kolom latitude/longitude. */
export const bulatkan = (n: number) => Math.round(n * 1e7) / 1e7;

/**
 * GeoJSON Polygon -> daftar titik Leaflet. Urutan dibalik ([lng, lat] -> [lat, lng]) dan titik
 * penutup dibuang karena Leaflet menutup poligon sendiri.
 */
export function dariGeoJson(area: GeoJsonPolygon | null | undefined): TitikPeta[] {
    const ring = area?.coordinates?.[0] ?? [];
    const titik = ring.map(([lng, lat]) => [lat, lng] as TitikPeta);
    const awal = titik[0];
    const akhir = titik[titik.length - 1];

    if (titik.length > 1 && awal[0] === akhir[0] && awal[1] === akhir[1]) {
        titik.pop();
    }

    return titik;
}

/**
 * Daftar titik Leaflet -> GeoJSON Polygon (posisi [lng, lat], ring ditutup). Kurang dari 3 titik
 * berarti area kosong (null).
 */
export function keGeoJson(titik: TitikPeta[]): GeoJsonPolygon | null {
    if (titik.length < 3) {
        return null;
    }

    const ring = titik.map(([lat, lng]) => [bulatkan(lng), bulatkan(lat)] as [number, number]);

    return { type: 'Polygon', coordinates: [[...ring, ring[0]]] };
}
