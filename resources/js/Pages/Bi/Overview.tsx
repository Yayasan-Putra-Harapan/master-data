import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';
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
import {
    BookOpen,
    Building2,
    CalendarDays,
    Download,
    GraduationCap,
    School,
    ShieldCheck,
    Sparkles,
    TrendingUp,
    Users,
} from 'lucide-react';
import BiFilterBar from '@/Components/Bi/BiFilterBar';
import BiKpiCard from '@/Components/Bi/BiKpiCard';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { formatJenjangLabel } from '@/lib/utils';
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

interface OverviewProps extends BiBaseProps {
    kpis: {
        total_siswa: number;
        siswa_aktif: number;
        siswa_boarding?: number;
        siswa_reguler?: number;
        total_karyawan: number;
        pendidik_count: number;
        teacher_ratio: string;
        total_kelas: number;
        total_kapasitas_kelas: number;
        total_terisi_kelas: number;
        okupansi_persen: number;
        total_bangunan: number;
        total_ruang: number;
        total_kurikulum?: number;
        total_guru_mapel: number;
        total_jadwal: number;
        total_ekskul: number;
        data_quality_score: number;
    };
    unitDistribution: BiUnitDistributionItem[];
    angkatanTrend: { angkatan: string; jumlah: number }[];
    genderDistribution: { name: string; value: number }[];
    statusDistribution: { name: string; value: number }[];
    boardingDistribution?: { name: string; value: number }[];
}

const CHART_COLORS = [
    'var(--chart-1)',
    'var(--chart-2)',
    'var(--chart-3)',
    'var(--chart-4)',
    'var(--chart-5)',
];

const formatNumber = (val: number) => new Intl.NumberFormat('id-ID').format(val);

export default function BiOverview({
    units,
    tahunAjaran,
    angkatanOptions,
    filters,
    kpis,
    unitDistribution,
    angkatanTrend,
    genderDistribution,
    statusDistribution,
    boardingDistribution = [],
}: OverviewProps) {
    const exportUrl = route('bi.export', {
        ...(filters.unit_id !== 'all' ? { unit_id: filters.unit_id } : {}),
        ...(filters.tahun_ajaran_id !== 'all'
            ? { tahun_ajaran_id: filters.tahun_ajaran_id }
            : {}),
        ...(filters.angkatan !== 'all' ? { angkatan: filters.angkatan } : {}),
    });

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center gap-2">
                    <h2 className="text-lg font-semibold tracking-tight text-foreground">
                        Business Intelligence — Ringkasan Eksekutif
                    </h2>
                </div>
            }
        >
            <Head title="BI — Ringkasan Eksekutif" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 className="text-xl font-semibold tracking-tight text-foreground">
                            Ringkasan Eksekutif Lintas Satuan Pendidikan
                        </h3>
                        <p className="text-sm text-muted-foreground">
                            Pemantauan indikator kinerja utama (KPI) seluruh jenjang dari sumber data acuan tunggal MDM.
                        </p>
                    </div>
                    <a href={exportUrl}>
                        <Button variant="outline" size="sm" className="gap-2 cursor-pointer">
                            <Download className="h-4 w-4" />
                            Ekspor Ringkasan CSV
                        </Button>
                    </a>
                </div>

                <BiFilterBar
                    routeName="bi.overview"
                    units={units}
                    tahunAjaran={tahunAjaran}
                    angkatanOptions={angkatanOptions}
                    filters={filters}
                />

                {/* 6 KPI Cards */}
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                    <BiKpiCard
                        title="Total Peserta Didik"
                        value={formatNumber(kpis.total_siswa)}
                        description={`${formatNumber(kpis.siswa_aktif)} aktif • ${formatNumber(kpis.siswa_boarding ?? 0)} boarding`}
                        icon={GraduationCap}
                    />
                    <BiKpiCard
                        title="Pendidik & Tendik"
                        value={formatNumber(kpis.total_karyawan)}
                        description={`${formatNumber(kpis.pendidik_count)} tenaga pendidik`}
                        icon={Users}
                    />
                    <BiKpiCard
                        title="Rasio Guru : Siswa"
                        value={kpis.teacher_ratio}
                        description="Proporsi beban bimbingan"
                        icon={TrendingUp}
                        badgeText="Rasio"
                    />
                    <BiKpiCard
                        title="Rombel & Okupansi"
                        value={formatNumber(kpis.total_kelas)}
                        description={`${formatNumber(kpis.total_terisi_kelas)} / ${formatNumber(kpis.total_kapasitas_kelas)} kursi (${kpis.okupansi_persen}%)`}
                        icon={School}
                    />
                    <BiKpiCard
                        title="Bangunan & Ruang"
                        value={`${formatNumber(kpis.total_bangunan)} / ${formatNumber(kpis.total_ruang)}`}
                        description="Gedung fisik & ruang aktif"
                        icon={Building2}
                    />
                    <Link href={route('data-quality.index')} className="block">
                        <BiKpiCard
                            title="Skor Kualitas MDM"
                            value={`${kpis.data_quality_score.toFixed(1)}%`}
                            description="Standar 5 dimensi ISO/IEC 25012"
                            icon={ShieldCheck}
                            badgeText={kpis.data_quality_score >= 90 ? 'Optimal' : 'Perlu Audit'}
                            badgeClassName={
                                kpis.data_quality_score >= 90
                                    ? 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400'
                                    : 'border-amber-300 bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400'
                            }
                            className="h-full transition-colors hover:border-primary/50"
                        />
                    </Link>
                </div>

                {/* Operational Academic Readiness Summary */}
                <div className="grid gap-4 sm:grid-cols-3">
                    <Link href={route('bi.akademik')} className="block">
                        <BiKpiCard
                            title="Plotting Guru Mapel"
                            value={formatNumber(kpis.total_guru_mapel ?? 0)}
                            description="Penugasan pengampu aktif per rombel"
                            icon={BookOpen}
                            className="h-full transition-colors hover:border-primary/50"
                        />
                    </Link>
                    <Link href={route('bi.akademik')} className="block">
                        <BiKpiCard
                            title="Jadwal Pelajaran Induk"
                            value={formatNumber(kpis.total_jadwal ?? 0)}
                            description="Sesi mingguan terjadwal bebas bentrok"
                            icon={CalendarDays}
                            className="h-full transition-colors hover:border-primary/50"
                        />
                    </Link>
                    <Link href={route('bi.akademik')} className="block">
                        <BiKpiCard
                            title="Ekstrakurikuler Aktif"
                            value={formatNumber(kpis.total_ekskul ?? 0)}
                            description="Program pengembangan minat & bakat"
                            icon={Sparkles}
                            className="h-full transition-colors hover:border-primary/50"
                        />
                    </Link>
                </div>

                {/* Charts Row 1 */}
                <div className="grid gap-4 lg:grid-cols-7">
                    <Card className="shadow-xs lg:col-span-4">
                        <CardHeader>
                            <CardTitle className="text-base">
                                Distribusi Siswa, Kapasitas Rombel & SDM per Jenjang
                            </CardTitle>
                            <CardDescription>
                                Perbandingan jumlah peserta didik, daya tampung kursi rombel, dan SDM antar unit.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="h-[320px]">
                            <ResponsiveContainer width="100%" height="100%">
                                <BarChart data={unitDistribution}>
                                    <CartesianGrid strokeDasharray="3 3" className="stroke-border" />
                                    <XAxis dataKey="jenjang_label" fontSize={11} />
                                    <YAxis fontSize={12} />
                                    <Tooltip />
                                    <Legend />
                                    <Bar dataKey="siswa" name="Siswa" fill="var(--chart-1)" radius={[4, 4, 0, 0]} />
                                    <Bar dataKey="kapasitas" name="Kapasitas Kelas" fill="var(--chart-2)" radius={[4, 4, 0, 0]} />
                                    <Bar dataKey="karyawan" name="SDM" fill="var(--chart-3)" radius={[4, 4, 0, 0]} />
                                </BarChart>
                            </ResponsiveContainer>
                        </CardContent>
                    </Card>

                    <Card className="shadow-xs lg:col-span-3">
                        <CardHeader>
                            <CardTitle className="text-base">
                                Tren Siswa per Angkatan
                            </CardTitle>
                            <CardDescription>
                                Pertumbuhan jumlah peserta didik berdasarkan tahun angkatan masuk.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="h-[320px]">
                            <ResponsiveContainer width="100%" height="100%">
                                <BarChart data={angkatanTrend}>
                                    <CartesianGrid strokeDasharray="3 3" className="stroke-border" />
                                    <XAxis dataKey="angkatan" fontSize={12} />
                                    <YAxis fontSize={12} />
                                    <Tooltip />
                                    <Bar dataKey="jumlah" name="Jumlah Siswa" fill="var(--chart-1)" radius={[4, 4, 0, 0]} />
                                </BarChart>
                            </ResponsiveContainer>
                        </CardContent>
                    </Card>
                </div>

                {/* Charts Row 2 */}
                <div className="grid gap-4 md:grid-cols-3">
                    <Card className="shadow-xs">
                        <CardHeader>
                            <CardTitle className="text-base">Demografi Jenis Kelamin Siswa</CardTitle>
                            <CardDescription>
                                Proporsi peserta didik laki-laki dan perempuan.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="h-[260px]">
                            <ResponsiveContainer width="100%" height="100%">
                                <PieChart>
                                    <Pie
                                        data={genderDistribution}
                                        dataKey="value"
                                        nameKey="name"
                                        cx="50%"
                                        cy="50%"
                                        innerRadius={55}
                                        outerRadius={88}
                                        paddingAngle={4}
                                        label
                                    >
                                        {genderDistribution.map((_, idx) => (
                                            <Cell key={`g-${idx}`} fill={CHART_COLORS[idx % CHART_COLORS.length]} />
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
                            <CardTitle className="text-base">Komposisi Status Peserta Didik</CardTitle>
                            <CardDescription>
                                Distribusi status keaktifan peserta didik pada repositori MDM.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="h-[260px]">
                            <ResponsiveContainer width="100%" height="100%">
                                <PieChart>
                                    <Pie
                                        data={statusDistribution}
                                        dataKey="value"
                                        nameKey="name"
                                        cx="50%"
                                        cy="50%"
                                        innerRadius={55}
                                        outerRadius={88}
                                        paddingAngle={4}
                                        label
                                    >
                                        {statusDistribution.map((_, idx) => (
                                            <Cell key={`s-${idx}`} fill={CHART_COLORS[idx % CHART_COLORS.length]} />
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
                            <CardTitle className="text-base">Program Reguler vs Boarding</CardTitle>
                            <CardDescription>
                                Proporsi siswa penghuni asrama (boarding) dan reguler.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="h-[260px]">
                            <ResponsiveContainer width="100%" height="100%">
                                <PieChart>
                                    <Pie
                                        data={boardingDistribution}
                                        dataKey="value"
                                        nameKey="name"
                                        cx="50%"
                                        cy="50%"
                                        innerRadius={55}
                                        outerRadius={88}
                                        paddingAngle={4}
                                        label
                                    >
                                        {boardingDistribution.map((_, idx) => (
                                            <Cell key={`b-${idx}`} fill={CHART_COLORS[(idx + 2) % CHART_COLORS.length]} />
                                        ))}
                                    </Pie>
                                    <Tooltip />
                                    <Legend />
                                </PieChart>
                            </ResponsiveContainer>
                        </CardContent>
                    </Card>
                </div>

                {/* Executive Summary Table */}
                <Card className="shadow-xs">
                    <CardHeader>
                        <CardTitle className="text-base">
                            Ikhtisar Kinerja Operasional per Satuan Pendidikan
                        </CardTitle>
                        <CardDescription>
                            Rekapitulasi kapasitas rombel dan okupansi aktual anggota kelas tiap unit untuk mendukung keputusan pimpinan.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div className="rounded-md border overflow-hidden">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Jenjang</TableHead>
                                        <TableHead>Nama Unit Pendidikan</TableHead>
                                        <TableHead className="text-right">Siswa</TableHead>
                                        <TableHead className="text-right">SDM</TableHead>
                                        <TableHead className="text-right">Rombel</TableHead>
                                        <TableHead className="text-right">Terisi / Kapasitas</TableHead>
                                        <TableHead className="text-right">Okupansi</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {unitDistribution.map((u) => (
                                        <TableRow key={u.id}>
                                            <TableCell>
                                                <Badge variant="outline">
                                                    {u.jenjang_label || formatJenjangLabel(u.jenjang)}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="font-medium">{u.nama_unit}</TableCell>
                                            <TableCell className="text-right">{formatNumber(u.siswa)}</TableCell>
                                            <TableCell className="text-right">{formatNumber(u.karyawan)}</TableCell>
                                            <TableCell className="text-right">{formatNumber(u.kelas)}</TableCell>
                                            <TableCell className="text-right">
                                                {formatNumber(u.terisi)} / {formatNumber(u.kapasitas)}
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <Badge
                                                    variant={u.okupansi > 90 ? 'destructive' : 'outline'}
                                                    className={
                                                        u.okupansi <= 90 && u.okupansi >= 60
                                                            ? 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400'
                                                            : ''
                                                    }
                                                >
                                                    {u.okupansi}%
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
