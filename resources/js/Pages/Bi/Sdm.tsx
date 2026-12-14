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
import { Award, Briefcase, UserCheck, Users } from 'lucide-react';
import BiFilterBar from '@/Components/Bi/BiFilterBar';
import BiKpiCard from '@/Components/Bi/BiKpiCard';
import { Badge } from '@/Components/ui/badge';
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
import type { BiBaseProps } from '@/types/bi';

interface SdmProps extends BiBaseProps {
    kpis: {
        total_karyawan: number;
        aktif_karyawan: number;
        pendidik_count: number;
        tendik_count: number;
        teacher_ratio: string;
    };
    sdmByUnit: {
        id: number;
        jenjang: string;
        jenjang_label?: string;
        nama_unit: string;
        pendidik: number;
        tendik: number;
        total: number;
        siswa: number;
        rasio: number;
    }[];
    statusKepegawaian: { name: string; value: number }[];
    pendidikanDistribution: { name: string; value: number }[];
    roleDistribution?: { role: string; name: string; value: number }[];
}

const COLORS = [
    'var(--chart-1)',
    'var(--chart-2)',
    'var(--chart-3)',
    'var(--chart-4)',
    'var(--chart-5)',
];

const formatNumber = (val: number) => new Intl.NumberFormat('id-ID').format(val);

export default function BiSdm({
    units,
    tahunAjaran,
    angkatanOptions,
    filters,
    kpis,
    sdmByUnit,
    statusKepegawaian,
    pendidikanDistribution,
    roleDistribution = [],
}: SdmProps) {
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-lg font-semibold tracking-tight text-foreground">
                    Business Intelligence — SDM & Kepegawaian
                </h2>
            }
        >
            <Head title="BI — SDM & Kepegawaian" />

            <div className="space-y-6">
                <div>
                    <h3 className="text-xl font-semibold tracking-tight text-foreground">
                        Analitik SDM & Rasio Tenaga Pendidik
                    </h3>
                    <p className="text-sm text-muted-foreground">
                        Komposisi tenaga pendidik, tenaga kependidikan, kualifikasi pendidikan, dan kecukupan rasio siswa per guru.
                    </p>
                </div>

                <BiFilterBar
                    routeName="bi.sdm"
                    units={units}
                    tahunAjaran={tahunAjaran}
                    angkatanOptions={angkatanOptions}
                    filters={filters}
                    showTahunAjaran={false}
                    showAngkatan={false}
                />

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <BiKpiCard
                        title="Total SDM Terdaftar"
                        value={formatNumber(kpis.total_karyawan)}
                        description={`${formatNumber(kpis.aktif_karyawan)} berstatus aktif`}
                        icon={Users}
                    />
                    <BiKpiCard
                        title="Tenaga Pendidik (Guru)"
                        value={formatNumber(kpis.pendidik_count)}
                        description="Guru & kepala sekolah"
                        icon={UserCheck}
                    />
                    <BiKpiCard
                        title="Tenaga Kependidikan"
                        value={formatNumber(kpis.tendik_count)}
                        description="Pustakawan, musyrif, ketua yayasan, & staf"
                        icon={Briefcase}
                    />
                    <BiKpiCard
                        title="Rata-rata Rasio Siswa/Guru"
                        value={kpis.teacher_ratio}
                        description="Pada filter unit aktif"
                        icon={Award}
                    />
                </div>

                <div className="grid gap-4 lg:grid-cols-7">
                    <Card className="shadow-xs lg:col-span-4">
                        <CardHeader>
                            <CardTitle className="text-base">Sebaran Pendidik & Tendik per Unit</CardTitle>
                            <CardDescription>
                                Perbandingan jumlah guru dan tenaga kependidikan di setiap satuan pendidikan.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="h-[300px]">
                            <ResponsiveContainer width="100%" height="100%">
                                <BarChart data={sdmByUnit}>
                                    <CartesianGrid strokeDasharray="3 3" className="stroke-border" />
                                    <XAxis dataKey="jenjang_label" fontSize={11} />
                                    <YAxis fontSize={12} />
                                    <Tooltip />
                                    <Legend />
                                    <Bar dataKey="pendidik" name="Pendidik" stackId="a" fill="var(--chart-1)" />
                                    <Bar dataKey="tendik" name="Tendik" stackId="a" fill="var(--chart-2)" radius={[4, 4, 0, 0]} />
                                </BarChart>
                            </ResponsiveContainer>
                        </CardContent>
                    </Card>

                    <Card className="shadow-xs lg:col-span-3">
                        <CardHeader>
                            <CardTitle className="text-base">Status Kepegawaian</CardTitle>
                            <CardDescription>
                                Distribusi ikatan kerja karyawan yayasan.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="h-[300px]">
                            <ResponsiveContainer width="100%" height="100%">
                                <PieChart>
                                    <Pie
                                        data={statusKepegawaian}
                                        dataKey="value"
                                        nameKey="name"
                                        cx="50%"
                                        cy="50%"
                                        innerRadius={55}
                                        outerRadius={88}
                                        paddingAngle={4}
                                        label
                                    >
                                        {statusKepegawaian.map((_, idx) => (
                                            <Cell key={`sk-${idx}`} fill={COLORS[idx % COLORS.length]} />
                                        ))}
                                    </Pie>
                                    <Tooltip />
                                    <Legend />
                                </PieChart>
                            </ResponsiveContainer>
                        </CardContent>
                    </Card>
                </div>

                <div className="grid gap-4 lg:grid-cols-2">
                    <Card className="shadow-xs">
                        <CardHeader>
                            <CardTitle className="text-base">Komposisi Peran SDM (Termasuk Multi-Role)</CardTitle>
                            <CardDescription>
                                Sebaran penugasan peran pegawai (Guru, Musyrif, Kepala Sekolah, Pustakawan, & Staf).
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="h-[260px]">
                            <ResponsiveContainer width="100%" height="100%">
                                <BarChart data={roleDistribution} layout="vertical">
                                    <CartesianGrid strokeDasharray="3 3" className="stroke-border" />
                                    <XAxis type="number" fontSize={12} allowDecimals={false} />
                                    <YAxis type="category" dataKey="name" width={115} fontSize={12} />
                                    <Tooltip />
                                    <Bar dataKey="value" name="Jumlah Penugasan" fill="var(--chart-1)" radius={[0, 4, 4, 0]} />
                                </BarChart>
                            </ResponsiveContainer>
                        </CardContent>
                    </Card>

                    <Card className="shadow-xs">
                        <CardHeader>
                            <CardTitle className="text-base">Kualifikasi Pendidikan Terakhir</CardTitle>
                            <CardDescription>
                                Sebaran jenjang pendidikan terakhir seluruh SDM.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="h-[260px]">
                            <ResponsiveContainer width="100%" height="100%">
                                <BarChart data={pendidikanDistribution} layout="vertical">
                                    <CartesianGrid strokeDasharray="3 3" className="stroke-border" />
                                    <XAxis type="number" fontSize={12} />
                                    <YAxis type="category" dataKey="name" width={100} fontSize={12} />
                                    <Tooltip />
                                    <Bar dataKey="value" name="Jumlah SDM" fill="var(--chart-3)" radius={[0, 4, 4, 0]} />
                                </BarChart>
                            </ResponsiveContainer>
                        </CardContent>
                    </Card>
                </div>

                <Card className="shadow-xs">
                        <CardHeader>
                            <CardTitle className="text-base">Rasio Bimbingan Siswa per Unit</CardTitle>
                            <CardDescription>
                                Evaluasi beban pengajaran guru terhadap jumlah siswa per jenjang.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <div className="rounded-md border overflow-hidden">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Jenjang</TableHead>
                                            <TableHead className="text-right">Pendidik</TableHead>
                                            <TableHead className="text-right">Tendik</TableHead>
                                            <TableHead className="text-right">Siswa</TableHead>
                                            <TableHead className="text-right">Rasio Siswa:Guru</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {sdmByUnit.map((row) => (
                                            <TableRow key={row.id}>
                                                <TableCell>
                                                    <Badge variant="outline">
                                                        {row.jenjang_label || formatJenjangLabel(row.jenjang)}
                                                    </Badge>
                                                </TableCell>
                                                <TableCell className="text-right">{formatNumber(row.pendidik)}</TableCell>
                                                <TableCell className="text-right">{formatNumber(row.tendik)}</TableCell>
                                                <TableCell className="text-right">{formatNumber(row.siswa)}</TableCell>
                                                <TableCell className="text-right">
                                                    <Badge
                                                        variant="outline"
                                                        className={
                                                            row.rasio > 25
                                                                ? 'border-amber-300 bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400'
                                                                : ''
                                                        }
                                                    >
                                                        1 : {row.rasio}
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
