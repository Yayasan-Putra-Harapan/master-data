import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { useState } from 'react';
import {
    CircleMarker,
    MapContainer,
    Marker,
    Polygon,
    TileLayer,
    Tooltip,
    useMapEvents,
} from 'react-leaflet';
import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    Crosshair,
    Eraser,
    Loader2,
    Map as IkonPeta,
    Save,
    Trash2,
    Undo2,
} from 'lucide-react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import { Button } from '@/Components/ui/button';
import { Badge } from '@/Components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/Components/ui/card';
import {
    bulatkan,
    dariGeoJson,
    keGeoJson,
    type TitikPeta,
} from '@/lib/geojson';
import type { GeoJsonPolygon } from '@/types';

type BangunanArea = {
    id: number;
    kode_bangunan: string;
    nama_bangunan: string;
    latitude: number | null;
    longitude: number | null;
    area: GeoJsonPolygon | null;
    unit?: { id: number; kode_unit: string; nama_unit: string } | null;
};

type Props = {
    bangunan: BangunanArea;
    bangunanLain: Pick<
        BangunanArea,
        'id' | 'kode_bangunan' | 'nama_bangunan' | 'area'
    >[];
};

const TILE = {
    satelit: {
        url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
        attribution: 'Tiles &copy; Esri',
    },
    peta: {
        url: 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        attribution:
            '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    },
} as const;

// Posisi awal peta bila bangunan belum punya titik maupun area (contoh: sekitar Purwokerto).
const TENGAH_BAWAAN: TitikPeta = [-7.4245, 109.2396];

function ikonTitik(terpilih: boolean, nomor: number) {
    return L.divIcon({
        className: '',
        iconSize: [22, 22],
        iconAnchor: [11, 11],
        html: `<div style="display:flex;width:22px;height:22px;align-items:center;justify-content:center;border-radius:9999px;border:2px solid #fff;font-size:10px;font-weight:600;color:#fff;box-shadow:0 1px 3px rgba(0,0,0,.4);background:${
            terpilih ? '#f59e0b' : '#2563eb'
        }">${nomor}</div>`,
    });
}

function KlikPeta({ onKlik }: { onKlik: (t: TitikPeta) => void }) {
    useMapEvents({
        click: (e) => onKlik([bulatkan(e.latlng.lat), bulatkan(e.latlng.lng)]),
    });

    return null;
}

export default function AreaBangunan({ bangunan, bangunanLain }: Props) {
    const awal = dariGeoJson(bangunan.area);
    const [titik, setTitik] = useState<TitikPeta[]>(awal);
    const [riwayat, setRiwayat] = useState<TitikPeta[][]>([]);
    const [terpilih, setTerpilih] = useState<number | null>(null);
    const [lapisan, setLapisan] = useState<keyof typeof TILE>('satelit');
    const [gps, setGps] = useState<{ memuat: boolean; pesan: string | null }>({
        memuat: false,
        pesan: null,
    });
    const form = useForm<{ area: GeoJsonPolygon | null }>({
        area: bangunan.area,
    });

    const lain = bangunanLain
        .map((b) => ({ ...b, titik: dariGeoJson(b.area) }))
        .filter((b) => b.titik.length >= 3);

    const penanda: TitikPeta | null =
        bangunan.latitude !== null && bangunan.longitude !== null
            ? [bangunan.latitude, bangunan.longitude]
            : null;

    const batasAwal = awal.length >= 3 ? L.latLngBounds(awal) : undefined;
    const tengah = penanda ?? lain[0]?.titik[0] ?? TENGAH_BAWAAN;

    const ubah = (baru: TitikPeta[]) => {
        setRiwayat((r) => [...r, titik]);
        setTitik(baru);
    };

    /** Titik baru disisipkan setelah titik terpilih, atau di akhir bila tidak ada yang dipilih. */
    const tambah = (t: TitikPeta) => {
        const posisi = terpilih === null ? titik.length : terpilih + 1;
        ubah([...titik.slice(0, posisi), t, ...titik.slice(posisi)]);
        setTerpilih(posisi);
    };

    const geser = (indeks: number, t: TitikPeta) =>
        ubah(titik.map((lama, i) => (i === indeks ? t : lama)));

    const hapus = (indeks: number) => {
        ubah(titik.filter((_, i) => i !== indeks));
        setTerpilih(null);
    };

    const urungkan = () => {
        const sebelumnya = riwayat.at(-1);
        if (sebelumnya === undefined) {
            return;
        }
        setRiwayat((r) => r.slice(0, -1));
        setTitik(sebelumnya);
        setTerpilih(null);
    };

    const dariGps = () => {
        if (!('geolocation' in navigator)) {
            setGps({ memuat: false, pesan: 'Browser tidak mendukung GPS.' });
            return;
        }
        setGps({ memuat: true, pesan: null });
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                tambah([
                    bulatkan(pos.coords.latitude),
                    bulatkan(pos.coords.longitude),
                ]);
                setGps({
                    memuat: false,
                    pesan: `Titik ditambahkan dari GPS (akurasi ±${Math.round(pos.coords.accuracy)} m).`,
                });
            },
            (err) =>
                setGps({
                    memuat: false,
                    pesan:
                        err.code === err.PERMISSION_DENIED
                            ? 'Izin lokasi ditolak browser.'
                            : 'Gagal mengambil lokasi GPS. Coba di area terbuka.',
                }),
            { enableHighAccuracy: true, timeout: 20_000, maximumAge: 0 },
        );
    };

    const simpan = () => {
        form.transform(() => ({ area: keGeoJson(titik) }));
        form.put(route('bangunan.area.update', bangunan.id), {
            preserveScroll: true,
            onSuccess: () => setRiwayat([]),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center gap-2">
                    <IkonPeta className="h-5 w-5 text-muted-foreground" />
                    <h2 className="text-lg font-semibold tracking-tight text-foreground">
                        Area {bangunan.nama_bangunan}
                    </h2>
                    <Badge variant="outline" className="font-mono">
                        {bangunan.kode_bangunan}
                    </Badge>
                    {bangunan.unit && (
                        <Badge variant="secondary">
                            {bangunan.unit.kode_unit}
                        </Badge>
                    )}
                </div>
            }
        >
            <Head title={`Area ${bangunan.nama_bangunan}`} />

            <div className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <p className="text-sm text-muted-foreground">
                        Klik peta untuk menambah titik mengelilingi bangunan.
                        Seret titik untuk menggeser, klik titik untuk
                        memilihnya. Area dipakai aplikasi lain (mis. SiBoard)
                        untuk memeriksa lokasi presensi.
                    </p>
                    <Button asChild variant="outline" size="sm">
                        <Link href={route('bangunan.index')}>
                            <ArrowLeft className="h-4 w-4" /> Kembali
                        </Link>
                    </Button>
                </div>

                <div className="grid gap-4 lg:grid-cols-[1fr_320px]">
                    <div className="relative h-[65vh] min-h-96 overflow-hidden rounded-lg border">
                        <MapContainer
                            bounds={batasAwal}
                            boundsOptions={{ padding: [40, 40] }}
                            center={batasAwal ? undefined : tengah}
                            zoom={batasAwal ? undefined : 18}
                            maxZoom={21}
                            className="size-full"
                        >
                            <TileLayer
                                key={lapisan}
                                url={TILE[lapisan].url}
                                attribution={TILE[lapisan].attribution}
                                maxNativeZoom={19}
                                maxZoom={21}
                            />
                            <KlikPeta onKlik={tambah} />

                            {lain.map((b) => (
                                <Polygon
                                    key={b.id}
                                    positions={b.titik}
                                    pathOptions={{
                                        color: '#94a3b8',
                                        weight: 1,
                                        fillOpacity: 0.1,
                                        dashArray: '4',
                                    }}
                                >
                                    <Tooltip sticky>{b.nama_bangunan}</Tooltip>
                                </Polygon>
                            ))}

                            {penanda && (
                                <CircleMarker
                                    center={penanda}
                                    radius={6}
                                    pathOptions={{
                                        color: '#dc2626',
                                        fillOpacity: 0.8,
                                    }}
                                >
                                    <Tooltip>Titik penanda bangunan</Tooltip>
                                </CircleMarker>
                            )}

                            {titik.length >= 2 && (
                                <Polygon
                                    positions={titik}
                                    pathOptions={{
                                        color: '#2563eb',
                                        weight: 2,
                                        fillOpacity:
                                            titik.length >= 3 ? 0.2 : 0,
                                    }}
                                />
                            )}

                            {titik.map((t, i) => (
                                <Marker
                                    key={`${i}-${t[0]}-${t[1]}`}
                                    position={t}
                                    draggable
                                    icon={ikonTitik(i === terpilih, i + 1)}
                                    eventHandlers={{
                                        click: () =>
                                            setTerpilih(
                                                i === terpilih ? null : i,
                                            ),
                                        dragend: (e) => {
                                            const ll = (
                                                e.target as L.Marker
                                            ).getLatLng();
                                            geser(i, [
                                                bulatkan(ll.lat),
                                                bulatkan(ll.lng),
                                            ]);
                                        },
                                    }}
                                />
                            ))}
                        </MapContainer>

                        <div className="absolute top-3 right-3 z-[1000] flex overflow-hidden rounded-md border bg-background shadow">
                            {(['satelit', 'peta'] as const).map((l) => (
                                <button
                                    key={l}
                                    type="button"
                                    onClick={() => setLapisan(l)}
                                    className={`px-3 py-1.5 text-xs capitalize ${
                                        lapisan === l
                                            ? 'bg-primary text-primary-foreground'
                                            : 'hover:bg-accent'
                                    }`}
                                >
                                    {l}
                                </button>
                            ))}
                        </div>
                    </div>

                    <Card className="shadow-xs">
                        <CardHeader>
                            <CardTitle className="text-base">
                                {titik.length} titik
                            </CardTitle>
                            <CardDescription>
                                {titik.length < 3
                                    ? 'Minimal 3 titik agar area bisa disimpan.'
                                    : terpilih !== null
                                      ? `Titik ${terpilih + 1} dipilih: klik peta untuk menyisipkan titik setelahnya.`
                                      : 'Titik baru ditambahkan di akhir.'}
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="grid grid-cols-2 gap-2">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={dariGps}
                                    disabled={gps.memuat}
                                >
                                    {gps.memuat ? (
                                        <Loader2 className="h-4 w-4 animate-spin" />
                                    ) : (
                                        <Crosshair className="h-4 w-4" />
                                    )}
                                    Titik dari GPS
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={urungkan}
                                    disabled={riwayat.length === 0}
                                >
                                    <Undo2 className="h-4 w-4" /> Urungkan
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() =>
                                        terpilih !== null && hapus(terpilih)
                                    }
                                    disabled={terpilih === null}
                                >
                                    <Trash2 className="h-4 w-4" /> Hapus titik
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() => {
                                        ubah([]);
                                        setTerpilih(null);
                                    }}
                                    disabled={titik.length === 0}
                                >
                                    <Eraser className="h-4 w-4" /> Kosongkan
                                </Button>
                            </div>
                            {gps.pesan && (
                                <p className="text-xs text-muted-foreground">
                                    {gps.pesan}
                                </p>
                            )}

                            <ol className="max-h-64 space-y-1 overflow-y-auto text-xs">
                                {titik.map((t, i) => (
                                    <li key={`${i}-${t[0]}-${t[1]}`}>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setTerpilih(
                                                    i === terpilih ? null : i,
                                                )
                                            }
                                            className={`flex w-full justify-between rounded px-2 py-1 font-mono hover:bg-accent ${
                                                i === terpilih
                                                    ? 'bg-amber-100 dark:bg-amber-950'
                                                    : ''
                                            }`}
                                        >
                                            <span>{i + 1}.</span>
                                            <span>
                                                {t[0].toFixed(7)},{' '}
                                                {t[1].toFixed(7)}
                                            </span>
                                        </button>
                                    </li>
                                ))}
                            </ol>

                            <InputError message={form.errors.area} />

                            <Button
                                className="w-full"
                                onClick={simpan}
                                disabled={
                                    form.processing ||
                                    (titik.length > 0 && titik.length < 3)
                                }
                            >
                                {form.processing ? (
                                    <Loader2 className="h-4 w-4 animate-spin" />
                                ) : (
                                    <Save className="h-4 w-4" />
                                )}
                                {titik.length === 0
                                    ? 'Simpan (hapus area)'
                                    : 'Simpan area'}
                            </Button>
                            <p className="text-xs text-muted-foreground">
                                Tips: untuk akurasi terbaik, berjalanlah ke tiap
                                sudut bangunan dan gunakan “Titik dari GPS”,
                                lalu rapikan di peta satelit. Data disimpan
                                sebagai GeoJSON Polygon.
                            </p>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
