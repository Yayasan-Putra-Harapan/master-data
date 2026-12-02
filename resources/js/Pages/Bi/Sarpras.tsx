import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    Cell,
    Legend,
    Pie,
    PieChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import { Building2, DoorOpen, PackageCheck, Truck } from 'lucide-react';
import BiFilterBar from '@/Components/Bi/BiFilterBar';
import BiKpiCard from '@/Components/Bi/BiKpiCard';
import { Badge } from '@/Components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/Components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/Components/ui/table';
import type { BiBaseProps } from '@/types/bi';

interface SarprasProps extends BiBaseProps {
    kpis: {
        total_bangunan: number;
        total_ruang: number;
        total_kapasitas_ruang: number;
        total_vendor: number;
        active_vendor: number;
    };
    kondisiRuangChart: { kondisi: string; jumlah: number }[];
    fungsiRuangChart: { name: string; value: number }[];
    vendorByKategori: { name: string; value: number }[];
    bangunanList: {
        id: number;
        kode_bangunan: string;
        nama_bangunan: string;
        jenjang: string;
        nama_unit: string;
        jumlah_lantai: number;
        ruang_count: number;
        kondisi: string;
        kondisi_label: string;
    }[];
}

const COLORS = [
    'var(--chart-1)',
    'var(--chart-2)',
    'var(--chart-3)',
    'var(--chart-4)',
    'var(--chart-5)',
];

const formatNumber = (val: number) => new Intl.NumberFormat('id-ID').format(val);

export default function BiSarpras({
    units,
    tahunAjaran,
    angkatanOptions,
    filters,
    kpis,
    kondisiRuangChart,
    fungsiRuangChart,
    vendorByKategori,
    bangunanList,
}: SarprasProps) {
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-lg font-semibold tracking-tight text-foreground">
                    Business Intelligence — Sarpras & Vendor
                </h2>
            }
        >
            <Head title="BI — Sarpras & Vendor" />

            <div className="space-y-6">
                <div>
                    <h3 className="text-xl font-semibold tracking-tight text-foreground">
                        Analitik Sarana Prasarana & Mitra Vendor
                    </h3>
                    <p className="text-sm text-muted-foreground">
                        Pemantauan kondisi aset gedung, fungsi ruangan, daya tampung fasilitas, dan jaringan mitra pengadaan.
                    </p>
                </div>

                <BiFilterBar
                    routeName="bi.sarpras"
                    units={units}
                    tahunAjaran={tahunAjaran}
                    angkatanOptions={angkatanOptions}
                    filters={filters}
                    showTahunAjaran={false}
                    showAngkatan={false}
                />

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <BiKpiCard
                        title="Total Bangunan"
                        value={formatNumber(kpis.total_bangunan)}
                        description="Gedung fisik terdaftar"
                        icon={Building2}
                    />
                    <BiKpiCard
                        title="Total Ruangan"
                        value={formatNumber(kpis.total_ruang)}
                        description="Kelas, lab, kantor, & asrama"
                        icon={DoorOpen}
                    />
                    <BiKpiCard
                        title="Kapasitas Total Ruang"
                        value={formatNumber(kpis.total_kapasitas_ruang)}
                        description="Daya tampung fisik gabungan"
                        icon={PackageCheck}
                    />
                    <BiKpiCard
                        title="Mitra Vendor Aktif"
                        value={formatNumber(kpis.active_vendor)}
                        description={`Dari ${formatNumber(kpis.total_vendor)} total rekanan`}
                        icon={Truck}
                    />
                </div>

                <div className="grid gap-4 lg:grid-cols-3">
                    <Card className="shadow-xs">
                        <CardHeader>
                            <CardTitle className="text-base">Kondisi Fisik Ruangan</CardTitle>
                            <CardDescription>
                                Pemetaan kondisi ruang untuk prioritas pemeliharaan.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="h-[280px]">
                            <ResponsiveContainer width="100%" height="100%">
                                <BarChart data={kondisiRuangChart}>
                                    <CartesianGrid strokeDasharray="3 3" className="stroke-border" />
                                    <XAxis dataKey="kondisi" fontSize={12} />
                                    <YAxis fontSize={12} />
                                    <Tooltip />
                                    <Bar dataKey="jumlah" name="Jumlah Ruang" fill="var(--chart-1)" radius={[4, 4, 0, 0]} />
                                </BarChart>
                            </ResponsiveContainer>
                        </CardContent>
                    </Card>

                    <Card className="shadow-xs">
                        <CardHeader>
                            <CardTitle className="text-base">Fungsi Ruangan</CardTitle>
                            <CardDescription>
                                Proporsi peruntukan ruangan di lingkungan yayasan.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="h-[280px]">
                            <ResponsiveContainer width="100%" height="100%">
                                <PieChart>
                                    <Pie
                                        data={fungsiRuangChart}
                                        dataKey="value"
                                        nameKey="name"
                                        cx="50%"
                                        cy="50%"
                                        innerRadius={50}
                                        outerRadius={82}
                                        paddingAngle={4}
                                        label
                                    >
                                        {fungsiRuangChart.map((_, idx) => (
                                            <Cell key={`fr-${idx}`} fill={COLORS[idx % COLORS.length]} />
                                        ))}
                                    </Pie>
                                    <Tooltip />
                                    <Legend />
                                </PieChart>
                            </ResponsiveContainer>
                        </CardContent>
                    </Card>

                    <Card className="shadow-xs">
                        <CardHeader>
                            <CardTitle className="text-base">Kategori Mitra Vendor</CardTitle>
                            <CardDescription>
                                Sebaran penyedia sarpras, buku, teknologi, & katering.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="h-[280px]">
                            <ResponsiveContainer width="100%" height="100%">
                                <PieChart>
                                    <Pie
                                        data={vendorByKategori}
                                        dataKey="value"
                                        nameKey="name"
                                        cx="50%"
                                        cy="50%"
                                        innerRadius={50}
                                        outerRadius={82}
                                        paddingAngle={4}
                                        label
                                    >
                                        {vendorByKategori.map((_, idx) => (
                                            <Cell key={`vk-${idx}`} fill={COLORS[idx % COLORS.length]} />
                                        ))}
                                    </Pie>
                                    <Tooltip />
                                    <Legend />
                                </PieChart>
                            </ResponsiveContainer>
                        </CardContent>
                    </Card>
                </div>

                <Card className="shadow-xs">
                    <CardHeader>
                        <CardTitle className="text-base">Daftar Bangunan & Kondisi Aset</CardTitle>
                        <CardDescription>
                            Ringkasan gedung fisik dan jumlah ruangan per satuan pendidikan.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div className="rounded-md border overflow-hidden">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Kode</TableHead>
                                        <TableHead>Nama Bangunan</TableHead>
                                        <TableHead>Unit</TableHead>
                                        <TableHead className="text-right">Lantai</TableHead>
                                        <TableHead className="text-right">Ruangan</TableHead>
                                        <TableHead>Kondisi</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {bangunanList.map((b) => (
                                        <TableRow key={b.id}>
                                            <TableCell className="font-mono text-xs">{b.kode_bangunan}</TableCell>
                                            <TableCell className="font-medium">{b.nama_bangunan}</TableCell>
                                            <TableCell>
                                                <Badge variant="outline">{b.jenjang}</Badge>
                                            </TableCell>
                                            <TableCell className="text-right">{b.jumlah_lantai}</TableCell>
                                            <TableCell className="text-right">{b.ruang_count}</TableCell>
                                            <TableCell>
                                                <Badge
                                                    variant={b.kondisi === 'rusak_berat' ? 'destructive' : 'outline'}
                                                    className={
                                                        b.kondisi === 'baik'
                                                            ? 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400'
                                                            : b.kondisi === 'rusak_ringan'
                                                              ? 'border-amber-300 bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400'
                                                              : ''
                                                    }
                                                >
                                                    {b.kondisi_label}
                                                </Badge>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </AuthenticatedLayout>
    );
}
