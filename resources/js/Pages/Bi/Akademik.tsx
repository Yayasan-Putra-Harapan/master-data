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
import { BookOpen, CalendarDays, School, Users } from 'lucide-react';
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
import type { BiBaseProps, BiUnitDistributionItem } from '@/types/bi';

interface AkademikProps extends BiBaseProps {
    kpis: {
        total_kelas: number;
        total_kapasitas: number;
        total_terisi: number;
        avg_kapasitas: number;
        okupansi_persen: number;
        total_mapel: number;
        active_tahun_ajaran: string;
    };
    kelasByUnit: BiUnitDistributionItem[];
    mapelByKelompok: { name: string; value: number; total_jam: number }[];
    kelasList: {
        id: number;
        kode_kelas: string;
        nama_kelas: string;
        tingkat: number;
        jenjang: string;
        nama_unit: string;
        tahun_ajaran: string;
        wali_kelas: string;
        kapasitas: number;
        terisi: number;
        okupansi: number;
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

export default function BiAkademik({
    units,
    tahunAjaran,
    angkatanOptions,
    filters,
    kpis,
    kelasByUnit,
    mapelByKelompok,
    kelasList,
}: AkademikProps) {
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-lg font-semibold tracking-tight text-foreground">
                    Business Intelligence — Akademik & Rombel
                </h2>
            }
        >
            <Head title="BI — Akademik & Rombel" />

            <div className="space-y-6">
                <div>
                    <h3 className="text-xl font-semibold tracking-tight text-foreground">
                        Analitik Akademik & Rombongan Belajar
                    </h3>
                    <p className="text-sm text-muted-foreground">
                        Distribusi rombongan belajar, okupansi kursi aktual dari anggota kelas, dan komposisi mata pelajaran.
                    </p>
                </div>

                <BiFilterBar
                    routeName="bi.akademik"
                    units={units}
                    tahunAjaran={tahunAjaran}
                    angkatanOptions={angkatanOptions}
                    filters={filters}
                    showAngkatan={false}
                />

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <BiKpiCard
                        title="Total Rombongan Belajar"
                        value={formatNumber(kpis.total_kelas)}
                        description="Kelas pada filter aktif"
                        icon={School}
                    />
                    <BiKpiCard
                        title="Terisi / Kapasitas Kursi"
                        value={`${formatNumber(kpis.total_terisi)} / ${formatNumber(kpis.total_kapasitas)}`}
                        description={`Okupansi ${kpis.okupansi_persen}% (rata-rata ${kpis.avg_kapasitas} kursi/kelas)`}
                        icon={Users}
                    />
                    <BiKpiCard
                        title="Katalog Mata Pelajaran"
                        value={formatNumber(kpis.total_mapel)}
                        description="Total kurikulum lintas unit"
                        icon={BookOpen}
                    />
                    <BiKpiCard
                        title="Tahun Ajaran Aktif"
                        value={kpis.active_tahun_ajaran}
                        description="Periode kalender berjalan"
                        icon={CalendarDays}
                    />
                </div>

                <div className="grid gap-4 lg:grid-cols-7">
                    <Card className="shadow-xs lg:col-span-4">
                        <CardHeader>
                            <CardTitle className="text-base">
                                Keterisian vs Kapasitas Rombel per Jenjang
                            </CardTitle>
                            <CardDescription>
                                Perbandingan jumlah siswa terdaftar di rombel terhadap kapasitas maksimal tiap unit.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="h-[300px]">
                            <ResponsiveContainer width="100%" height="100%">
                                <BarChart data={kelasByUnit}>
                                    <CartesianGrid strokeDasharray="3 3" className="stroke-border" />
                                    <XAxis dataKey="jenjang" fontSize={12} />
                                    <YAxis fontSize={12} />
                                    <Tooltip />
                                    <Legend />
                                    <Bar dataKey="kapasitas" name="Kapasitas Kursi" fill="var(--chart-2)" radius={[4, 4, 0, 0]} />
                                    <Bar dataKey="terisi" name="Kursi Terisi" fill="var(--chart-1)" radius={[4, 4, 0, 0]} />
                                </BarChart>
                            </ResponsiveContainer>
                        </CardContent>
                    </Card>

                    <Card className="shadow-xs lg:col-span-3">
                        <CardHeader>
                            <CardTitle className="text-base">Kelompok Mata Pelajaran</CardTitle>
                            <CardDescription>
                                Proporsi jumlah mata pelajaran berdasarkan kategori kurikulum.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="h-[300px]">
                            <ResponsiveContainer width="100%" height="100%">
                                <PieChart>
                                    <Pie
                                        data={mapelByKelompok}
                                        dataKey="value"
                                        nameKey="name"
                                        cx="50%"
                                        cy="50%"
                                        innerRadius={55}
                                        outerRadius={88}
                                        paddingAngle={4}
                                        label
                                    >
                                        {mapelByKelompok.map((_, idx) => (
                                            <Cell key={`m-${idx}`} fill={COLORS[idx % COLORS.length]} />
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
                        <CardTitle className="text-base">Daftar Rombongan Belajar & Okupansi</CardTitle>
                        <CardDescription>
                            Menampilkan hingga 30 rombongan belajar sesuai filter aktif.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div className="rounded-md border overflow-hidden">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Kode</TableHead>
                                        <TableHead>Nama Kelas</TableHead>
                                        <TableHead>Unit</TableHead>
                                        <TableHead>Tahun Ajaran</TableHead>
                                        <TableHead>Wali Kelas</TableHead>
                                        <TableHead className="text-right">Terisi / Kapasitas</TableHead>
                                        <TableHead className="text-right">Okupansi</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {kelasList.map((k) => (
                                        <TableRow key={k.id}>
                                            <TableCell className="font-mono text-xs">{k.kode_kelas}</TableCell>
                                            <TableCell className="font-medium">{k.nama_kelas}</TableCell>
                                            <TableCell>
                                                <Badge variant="outline">{k.jenjang}</Badge>
                                            </TableCell>
                                            <TableCell className="text-xs text-muted-foreground">{k.tahun_ajaran}</TableCell>
                                            <TableCell>{k.wali_kelas}</TableCell>
                                            <TableCell className="text-right">
                                                {formatNumber(k.terisi)} / {formatNumber(k.kapasitas)}
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <Badge variant={k.okupansi > 90 ? 'destructive' : 'secondary'}>
                                                    {k.okupansi}%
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
