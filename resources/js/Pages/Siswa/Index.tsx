import { useState, useEffect, useRef } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { toast } from 'sonner';
import { PaginatedData, Siswa, Unit } from '@/types';
import Pagination from '@/Components/Pagination';
import CsvImportModal from '@/Components/CsvImportModal';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Badge } from '@/Components/ui/badge';
import { Checkbox } from '@/Components/ui/checkbox';
import StatusBadge from '@/Components/StatusBadge';
import { formatJenjangLabel, formatSiswaDefaultEmail } from '@/lib/utils';
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/Components/ui/table';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/dialog';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/Components/ui/alert-dialog';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/Components/ui/select';
import {
    Avatar,
    AvatarFallback,
    AvatarImage,
} from '@/Components/ui/avatar';
import {
    Plus,
    Search,
    Edit2,
    Trash2,
    GraduationCap,
    Award,
    Download,
    Upload,
    Eye,
    UserCheck,
    Calendar,
    MapPin,
    School,
    Printer,
    Camera,
    Lock,
    Phone,
} from 'lucide-react';

interface Props {
    siswa: PaginatedData<Siswa>;
    units: { id: number; kode_unit: string; nama_unit: string; jenjang: string }[];
    orangTuaList: { id: number; nama_ayah?: string; nama_ibu?: string; nama_wali?: string; telepon: string }[];
    filters: {
        search?: string;
        unit_id?: string;
        status?: string;
        is_boarding?: string;
        angkatan?: string;
        per_page?: string;
    };
}

export default function SiswaIndex({ siswa, units, orangTuaList, filters }: Props) {
    const [search, setSearch] = useState(filters.search || '');
    const [unitFilter, setUnitFilter] = useState(filters.unit_id || 'all');
    const [statusFilter, setStatusFilter] = useState(filters.status || 'all');
    const [boardingFilter, setBoardingFilter] = useState(filters.is_boarding ?? 'all');
    const [perPage, setPerPage] = useState(filters.per_page || '10');

    const [isFormOpen, setIsFormOpen] = useState(false);
    const [isImportOpen, setIsImportOpen] = useState(false);
    const [editingSiswa, setEditingSiswa] = useState<Siswa | null>(null);
    const [deletingSiswa, setDeletingSiswa] = useState<Siswa | null>(null);
    const [viewingSiswa, setViewingSiswa] = useState<Siswa | null>(null);
    const [photoPreview, setPhotoPreview] = useState<string | null>(null);
    const [hapusFoto, setHapusFoto] = useState(false);
    const fileInputRef = useRef<HTMLInputElement>(null);

    const isInitialSearch = useRef(true);

    useEffect(() => {
        if (isInitialSearch.current) {
            isInitialSearch.current = false;
            return;
        }

        const timer = setTimeout(() => {
            applyFilter({ search: search || undefined });
        }, 300);

        return () => clearTimeout(timer);
    }, [search]);

    const currentYear = new Date().getFullYear();

    const { data, setData, post, processing, errors, reset, clearErrors, transform } = useForm({
        nisn: '',
        nis: '',
        nik: '',
        nama_lengkap: '',
        nama_panggilan: '',
        jenis_kelamin: 'L' as 'L' | 'P',
        tempat_lahir: 'Purwokerto',
        tanggal_lahir: '',
        agama: 'Islam',
        unit_id: units[0]?.id?.toString() || '',
        is_boarding: false,
        orang_tua_id: '',
        no_hp: '',
        alamat: '',
        angkatan: currentYear,
        status: 'aktif' as Siswa['status'],
        tahun_lulus: currentYear,
        foto: null as File | null,
        username: '',
        password: '',
    });

    const applyFilter = (params: Record<string, string | undefined>) => {
        router.get(
            route('siswa.index'),
            {
                search: search || undefined,
                unit_id: unitFilter !== 'all' ? unitFilter : undefined,
                status: statusFilter !== 'all' ? statusFilter : undefined,
                is_boarding: boardingFilter !== 'all' ? boardingFilter : undefined,
                per_page: perPage !== '10' ? perPage : undefined,
                ...params,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const openCreateModal = () => {
        setEditingSiswa(null);
        setPhotoPreview(null);
        setHapusFoto(false);
        if (fileInputRef.current) fileInputRef.current.value = '';
        reset();
        clearErrors();
        setIsFormOpen(true);
    };

    const openEditModal = (item: Siswa) => {
        setEditingSiswa(item);
        setPhotoPreview(item.foto_url || null);
        setHapusFoto(false);
        if (fileInputRef.current) fileInputRef.current.value = '';
        clearErrors();
        setData({
            nisn: item.nisn,
            nis: item.nis || '',
            nik: item.nik || '',
            nama_lengkap: item.nama_lengkap,
            nama_panggilan: item.nama_panggilan || '',
            jenis_kelamin: item.jenis_kelamin,
            tempat_lahir: item.tempat_lahir,
            tanggal_lahir: item.tanggal_lahir ? item.tanggal_lahir.substring(0, 10) : '',
            agama: item.agama || 'Islam',
            unit_id: item.unit_id.toString(),
            is_boarding: Boolean(item.is_boarding),
            orang_tua_id: item.orang_tua_id ? item.orang_tua_id.toString() : '',
            no_hp: item.no_hp || '',
            alamat: item.alamat,
            angkatan: item.angkatan,
            status: item.status,
            tahun_lulus: item.status === 'lulus' ? (item.latest_alumni?.tahun_lulus || currentYear) : currentYear,
            foto: null,
            username: '',
            password: '',
        });
        setIsFormOpen(true);
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        if (editingSiswa) {
            transform((currentData) => ({
                ...currentData,
                is_boarding: currentData.is_boarding ? 1 : 0,
                tahun_lulus: currentData.status === 'lulus' ? currentData.tahun_lulus : null,
                _method: 'put',
                hapus_foto: hapusFoto ? 1 : 0,
            }));

            post(route('siswa.update', editingSiswa.id), {
                forceFormData: true,
                preserveScroll: true,
                headers: {
                    'X-HTTP-Method-Override': 'PUT',
                },
                onSuccess: () => {
                    setIsFormOpen(false);
                    setPhotoPreview(null);
                    setHapusFoto(false);
                    reset();
                },
                onError: (errs) => {
                    const firstMsg = Object.values(errs)[0];
                    if (firstMsg) {
                        toast.error(String(firstMsg));
                    }
                },
            });
        } else {
            transform((currentData) => ({
                ...currentData,
                is_boarding: currentData.is_boarding ? 1 : 0,
                tahun_lulus: currentData.status === 'lulus' ? currentData.tahun_lulus : null,
                hapus_foto: 0,
            }));

            post(route('siswa.store'), {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    setIsFormOpen(false);
                    setPhotoPreview(null);
                    setHapusFoto(false);
                    reset();
                },
                onError: (errs) => {
                    const firstMsg = Object.values(errs)[0];
                    if (firstMsg) {
                        toast.error(String(firstMsg));
                    }
                },
            });
        }
    };

    const handleDelete = () => {
        if (!deletingSiswa) return;
        router.delete(route('siswa.destroy', deletingSiswa.id), {
            onSuccess: () => setDeletingSiswa(null),
        });
    };

    const handleExport = () => {
        const queryParams = new URLSearchParams();
        if (search) queryParams.append('search', search);
        if (unitFilter !== 'all') queryParams.append('unit_id', unitFilter);
        if (statusFilter !== 'all') queryParams.append('status', statusFilter);
        if (boardingFilter !== 'all') queryParams.append('is_boarding', boardingFilter);

        window.location.href = `${route('siswa.export')}?${queryParams.toString()}`;
    };

    const getStatusBadge = (status: Siswa['status']) => {
        return <StatusBadge status={status} />;
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center gap-2">
                    <GraduationCap className="h-5 w-5 text-muted-foreground" />
                    <h2 className="text-lg font-semibold tracking-tight text-foreground">
                        Master Data Siswa
                    </h2>
                </div>
            }
        >
            <Head title="Master Data Siswa" />

            <div className="space-y-6">
                <Card className="shadow-xs">
                    <CardHeader className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <CardTitle className="text-base font-semibold">
                                Buku Induk Siswa Terpusat
                            </CardTitle>
                            <p className="text-xs text-muted-foreground">
                                Single Source of Truth data siswa lintas jenjang TPA, PG, TK, SD, SMP, dan SMA (Reguler &amp; Boarding)
                            </p>
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={handleExport}
                                className="gap-2"
                            >
                                <Download className="h-4 w-4" /> Ekspor CSV
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() => setIsImportOpen(true)}
                                className="gap-2"
                            >
                                <Upload className="h-4 w-4" /> Impor Masal
                            </Button>
                            <Button onClick={openCreateModal} size="sm" className="gap-2">
                                <Plus className="h-4 w-4" /> Tambah Siswa
                            </Button>
                        </div>
                    </CardHeader>

                    <CardContent className="space-y-4">
                        {/* Search & Filters */}
                        <div className="flex flex-col sm:flex-row sm:flex-wrap gap-3">
                            <div className="relative flex-1 min-w-0 sm:min-w-[220px]">
                                <Search className="absolute left-3 top-2.5 h-4 w-4 text-muted-foreground" />
                                <Input
                                    placeholder="Cari NISN, NIK, NIS, nama, atau no. HP..."
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    className="pl-9"
                                />
                            </div>

                            <div className="w-full sm:w-44">
                                <Select
                                    value={unitFilter}
                                    onValueChange={(val) => {
                                        setUnitFilter(val);
                                        applyFilter({ unit_id: val !== 'all' ? val : undefined });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Pilih Unit" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Semua Unit</SelectItem>
                                        {units.map((u) => (
                                            <SelectItem key={u.id} value={u.id.toString()}>
                                                {u.kode_unit} - {u.nama_unit}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="w-full sm:w-36">
                                <Select
                                    value={statusFilter}
                                    onValueChange={(val) => {
                                        setStatusFilter(val);
                                        applyFilter({ status: val !== 'all' ? val : undefined });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Status" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Semua Status</SelectItem>
                                        <SelectItem value="aktif">Aktif</SelectItem>
                                        <SelectItem value="lulus">Lulus</SelectItem>
                                        <SelectItem value="mutasi">Mutasi</SelectItem>
                                        <SelectItem value="keluar">Keluar</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="w-full sm:w-40">
                                <Select
                                    value={boardingFilter}
                                    onValueChange={(val) => {
                                        setBoardingFilter(val);
                                        applyFilter({ is_boarding: val !== 'all' ? val : undefined });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Program" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Semua Program</SelectItem>
                                        <SelectItem value="1">Boarding (Asrama)</SelectItem>
                                        <SelectItem value="0">Reguler</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="w-full sm:w-32">
                                <Select
                                    value={perPage}
                                    onValueChange={(val) => {
                                        setPerPage(val);
                                        applyFilter({ per_page: val !== '10' ? val : undefined });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Tampilkan" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="10">10 Baris</SelectItem>
                                        <SelectItem value="25">25 Baris</SelectItem>
                                        <SelectItem value="50">50 Baris</SelectItem>
                                        <SelectItem value="100">100 Baris</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        {/* Table */}
                        <div className="rounded-md border overflow-hidden">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Identitas Siswa</TableHead>
                                        <TableHead>Unit</TableHead>
                                        <TableHead className="text-center">Angkatan</TableHead>
                                        <TableHead>Tgl Lahir</TableHead>
                                        <TableHead>Orang Tua / Wali</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead className="text-right">Aksi</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {siswa.data.length === 0 ? (
                                        <TableRow>
                                            <TableCell colSpan={7} className="h-24 text-center text-muted-foreground">
                                                Tidak ada data siswa ditemukan.
                                            </TableCell>
                                        </TableRow>
                                    ) : (
                                        siswa.data.map((item) => (
                                            <TableRow key={item.id}>
                                                <TableCell>
                                                    <div className="flex items-center gap-3">
                                                        <Avatar className="h-9 w-9 border border-border shrink-0">
                                                            {item.foto_url && <AvatarImage src={item.foto_url} alt={item.nama_lengkap} />}
                                                            <AvatarFallback className="text-xs font-semibold uppercase bg-muted">
                                                                {item.nama_lengkap.substring(0, 2)}
                                                            </AvatarFallback>
                                                        </Avatar>
                                                        <div>
                                                            <div className="font-medium text-foreground">
                                                                {item.nama_lengkap} ({item.jenis_kelamin})
                                                            </div>
                                                            <div className="text-[11px] text-muted-foreground font-mono">
                                                                NISN: {item.nisn} {item.nis ? `• NIS: ${item.nis}` : ''}
                                                            </div>
                                                            {item.nik && (
                                                                <div className="text-[11px] text-muted-foreground font-mono">
                                                                    NIK: {item.nik}
                                                                </div>
                                                            )}
                                                            {item.no_hp && (
                                                                <div className="text-[11px] text-muted-foreground font-mono flex items-center gap-1">
                                                                    <Phone className="h-3 w-3 shrink-0" />
                                                                    <span>{item.no_hp}</span>
                                                                </div>
                                                            )}
                                                        </div>
                                                    </div>
                                                </TableCell>
                                                <TableCell>
                                                    <div className="flex flex-col items-start gap-1">
                                                        <Badge variant="outline">
                                                            {item.unit?.kode_unit || `Unit #${item.unit_id}`}
                                                        </Badge>
                                                        {item.is_boarding && (
                                                            <Badge className="bg-amber-600 hover:bg-amber-700 text-white text-[10px]">
                                                                Boarding
                                                            </Badge>
                                                        )}
                                                    </div>
                                                </TableCell>
                                                <TableCell className="text-center font-medium text-xs">
                                                    {item.angkatan}
                                                </TableCell>
                                                <TableCell className="text-xs text-muted-foreground">
                                                    {item.tanggal_lahir ? item.tanggal_lahir.substring(0, 10) : '-'}
                                                </TableCell>
                                                <TableCell className="text-xs">
                                                    <div>
                                                        {item.orang_tua?.nama_ayah ||
                                                         item.orang_tua?.nama_ibu ||
                                                         item.orang_tua?.nama_wali ||
                                                         '-'}
                                                    </div>
                                                    {item.orang_tua?.telepon && (
                                                        <div className="text-[11px] text-muted-foreground">
                                                            {item.orang_tua.telepon}
                                                        </div>
                                                    )}
                                                </TableCell>
                                                <TableCell>
                                                    {getStatusBadge(item.status)}
                                                    {item.latest_alumni && item.status === 'aktif' && (
                                                        <div className="mt-1 text-[10px] text-sky-600 dark:text-sky-400 font-medium">
                                                            Alumni {formatJenjangLabel(item.latest_alumni.jenjang_lulus)} ({item.latest_alumni.tahun_lulus})
                                                        </div>
                                                    )}
                                                </TableCell>
                                                <TableCell className="text-right">
                                                    <div className="flex justify-end gap-1">
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            className="h-8 w-8 text-muted-foreground hover:text-foreground"
                                                            title="Lihat Detail Profil"
                                                            onClick={() => setViewingSiswa(item)}
                                                        >
                                                            <Eye className="h-4 w-4" />
                                                        </Button>
                                                        <a
                                                            href={route('siswa.cetak', item.id)}
                                                            target="_blank"
                                                            rel="noreferrer"
                                                        >
                                                            <Button
                                                                variant="ghost"
                                                                size="icon"
                                                                className="h-8 w-8 text-muted-foreground hover:text-foreground"
                                                                title="Cetak Lembar Buku Induk"
                                                            >
                                                                <Printer className="h-4 w-4" />
                                                            </Button>
                                                        </a>
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            className="h-8 w-8 text-muted-foreground hover:text-foreground"
                                                            onClick={() => openEditModal(item)}
                                                        >
                                                            <Edit2 className="h-4 w-4" />
                                                        </Button>
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            className="h-8 w-8 text-destructive hover:text-destructive"
                                                            onClick={() => setDeletingSiswa(item)}
                                                        >
                                                            <Trash2 className="h-4 w-4" />
                                                        </Button>
                                                    </div>
                                                </TableCell>
                                            </TableRow>
                                        ))
                                    )}
                                </TableBody>
                            </Table>
                        </div>

                        {/* Pagination */}
                        <Pagination
                            links={siswa.links}
                            from={siswa.from}
                            to={siswa.to}
                            total={siswa.total}
                        />
                    </CardContent>
                </Card>
            </div>

            {/* Detail Dialog */}
            <Dialog open={!!viewingSiswa} onOpenChange={() => setViewingSiswa(null)}>
                <DialogContent className="sm:max-w-lg max-h-[90vh] overflow-y-auto">
                    <DialogHeader>
                        <div className="flex items-center gap-3 text-left">
                            <Avatar className="h-12 w-12 border border-border shrink-0">
                                {viewingSiswa?.foto_url && <AvatarImage src={viewingSiswa.foto_url} alt={viewingSiswa.nama_lengkap} />}
                                <AvatarFallback className="text-sm font-semibold uppercase bg-muted">
                                    {viewingSiswa?.nama_lengkap?.substring(0, 2)}
                                </AvatarFallback>
                            </Avatar>
                            <div>
                                <DialogTitle className="text-base">{viewingSiswa?.nama_lengkap}</DialogTitle>
                                <DialogDescription className="text-xs">
                                    NISN: {viewingSiswa?.nisn} {viewingSiswa?.nis ? `• NIS: ${viewingSiswa.nis}` : ''}
                                </DialogDescription>
                            </div>
                        </div>
                    </DialogHeader>

                    {viewingSiswa && (
                        <div className="space-y-4 py-4 text-sm">
                            <div className="flex items-center justify-between rounded-lg bg-muted p-3">
                                <div>
                                    <div className="text-xs text-muted-foreground">Status Kesiswaan</div>
                                    <div className="mt-0.5">{getStatusBadge(viewingSiswa.status)}</div>
                                </div>
                                <div className="text-right">
                                    <div className="text-xs text-muted-foreground">Angkatan</div>
                                    <div className="font-semibold text-foreground">{viewingSiswa.angkatan}</div>
                                </div>
                            </div>

                            <div className="rounded-lg border p-3 space-y-2.5">
                                <div className="flex items-center gap-2 text-xs font-semibold text-muted-foreground uppercase tracking-wider">
                                    <School className="h-3.5 w-3.5" /> Unit Sekolah
                                </div>
                                <div className="flex items-center justify-between gap-2">
                                    <div className="text-foreground font-medium">
                                        {viewingSiswa.unit?.nama_unit} ({formatJenjangLabel(viewingSiswa.unit?.jenjang)})
                                    </div>
                                    <Badge variant={viewingSiswa.is_boarding ? 'default' : 'secondary'}>
                                        {viewingSiswa.is_boarding ? 'Boarding (Asrama)' : 'Reguler'}
                                    </Badge>
                                </div>
                                <div className="text-xs text-muted-foreground">
                                    Kode: {viewingSiswa.unit?.kode_unit}
                                </div>
                            </div>

                            <div className="rounded-lg border p-3 space-y-2.5">
                                <div className="flex items-center gap-2 text-xs font-semibold text-muted-foreground uppercase tracking-wider">
                                    <Calendar className="h-3.5 w-3.5" /> Biodata Siswa
                                </div>
                                <div className="grid grid-cols-2 gap-2 text-xs">
                                    <div>
                                        <span className="text-muted-foreground">Jenis Kelamin:</span>
                                        <div className="font-medium text-foreground">
                                            {viewingSiswa.jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan'}
                                        </div>
                                    </div>
                                    <div>
                                        <span className="text-muted-foreground">Agama:</span>
                                        <div className="font-medium text-foreground">{viewingSiswa.agama || 'Islam'}</div>
                                    </div>
                                    <div className="col-span-2">
                                        <span className="text-muted-foreground">Tempat, Tgl Lahir:</span>
                                        <div className="font-medium text-foreground">
                                            {viewingSiswa.tempat_lahir}, {viewingSiswa.tanggal_lahir ? viewingSiswa.tanggal_lahir.substring(0, 10) : '-'}
                                        </div>
                                    </div>
                                    {viewingSiswa.nik && (
                                        <div className="col-span-2">
                                            <span className="text-muted-foreground">NIK KTP/Akta:</span>
                                            <div className="font-mono font-medium text-foreground">{viewingSiswa.nik}</div>
                                        </div>
                                    )}
                                    {viewingSiswa.no_hp && (
                                        <div className="col-span-2">
                                            <span className="text-muted-foreground">No. HP Siswa:</span>
                                            <div className="font-mono font-medium text-foreground">{viewingSiswa.no_hp}</div>
                                        </div>
                                    )}
                                </div>
                            </div>

                            <div className="rounded-lg border p-3 space-y-2.5">
                                <div className="flex items-center gap-2 text-xs font-semibold text-muted-foreground uppercase tracking-wider">
                                    <MapPin className="h-3.5 w-3.5" /> Alamat Domisili
                                </div>
                                <div className="text-xs text-foreground leading-relaxed">
                                    {viewingSiswa.alamat}
                                </div>
                            </div>

                            <div className="rounded-lg border p-3 space-y-2.5">
                                <div className="flex items-center gap-2 text-xs font-semibold text-muted-foreground uppercase tracking-wider">
                                    <Lock className="h-3.5 w-3.5" /> Akun Login Siswa
                                </div>
                                {viewingSiswa.user ? (
                                    <div className="space-y-1.5 text-xs">
                                        <div className="flex justify-between gap-3">
                                            <span className="text-muted-foreground">Username:</span>
                                            <span className="font-mono font-medium text-foreground break-all text-right">
                                                {viewingSiswa.user.username || '-'}
                                            </span>
                                        </div>
                                        <div className="flex justify-between gap-3">
                                            <span className="text-muted-foreground">Email:</span>
                                            <span className="font-medium text-foreground break-all text-right">
                                                {viewingSiswa.user.email}
                                            </span>
                                        </div>
                                        <div className="flex justify-between gap-3">
                                            <span className="text-muted-foreground">Status Akun:</span>
                                            <StatusBadge status={Boolean(viewingSiswa.user.is_aktif)} />
                                        </div>
                                        <p className="pt-1 text-[11px] text-muted-foreground leading-relaxed">
                                            Password default = tanggal lahir siswa (DDMMYYYY), kecuali sudah diubah.
                                        </p>
                                    </div>
                                ) : (
                                    <div className="text-xs text-muted-foreground italic">
                                        Belum memiliki akun login.
                                    </div>
                                )}
                            </div>

                            <div className="rounded-lg border p-3 space-y-2.5">
                                <div className="flex items-center gap-2 text-xs font-semibold text-muted-foreground uppercase tracking-wider">
                                    <UserCheck className="h-3.5 w-3.5" /> Data Orang Tua / Wali
                                </div>
                                {viewingSiswa.orang_tua ? (
                                    <div className="space-y-1.5 text-xs">
                                        <div className="flex justify-between">
                                            <span className="text-muted-foreground">Ayah:</span>
                                            <span className="font-medium text-foreground">{viewingSiswa.orang_tua.nama_ayah || '-'}</span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-muted-foreground">Ibu:</span>
                                            <span className="font-medium text-foreground">{viewingSiswa.orang_tua.nama_ibu || '-'}</span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-muted-foreground">Telepon/WA:</span>
                                            <span className="font-medium text-foreground">{viewingSiswa.orang_tua.telepon}</span>
                                        </div>
                                    </div>
                                ) : (
                                    <div className="text-xs text-muted-foreground italic">
                                        Belum ditautkan dengan data orang tua/wali.
                                    </div>
                                )}
                            </div>

                            {viewingSiswa.alumni && viewingSiswa.alumni.length > 0 && (
                                <div className="rounded-lg border p-3 space-y-2.5">
                                    <div className="flex items-center justify-between">
                                        <div className="flex items-center gap-2 text-xs font-semibold text-muted-foreground uppercase tracking-wider">
                                            <Award className="h-3.5 w-3.5" /> Riwayat Kelulusan (Alumni)
                                        </div>
                                        <Link
                                            href={route('alumni.index', { search: viewingSiswa.nisn })}
                                            className="text-[11px] font-medium text-primary hover:underline"
                                        >
                                            Buka di Data Alumni
                                        </Link>
                                    </div>
                                    <div className="space-y-1.5 text-xs">
                                        {viewingSiswa.alumni.map((al, idx) => (
                                            <div key={al.id} className="flex items-center justify-between gap-2 rounded bg-muted/50 px-2.5 py-1.5">
                                                <span className="font-medium text-foreground">
                                                    {al.unit?.nama_unit || `Unit #${al.unit_id}`} ({formatJenjangLabel(al.jenjang_lulus)})
                                                </span>
                                                <div className="flex items-center gap-1.5">
                                                    <Badge variant="outline" className="text-[10px]">Lulus {al.tahun_lulus}</Badge>
                                                    {idx === 0 && (
                                                        <Badge variant="secondary" className="text-[10px]">Terakhir</Badge>
                                                    )}
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}

                            <div className="pt-2">
                                <a
                                    href={route('siswa.cetak', viewingSiswa.id)}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="block"
                                >
                                    <Button variant="outline" className="w-full gap-2 cursor-pointer">
                                        <Printer className="h-4 w-4" /> Cetak Buku Induk Siswa (PDF)
                                    </Button>
                                </a>
                            </div>
                        </div>
                    )}

                    <DialogFooter>
                        <Button variant="outline" onClick={() => setViewingSiswa(null)}>
                            Tutup
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            {/* Import Dialog */}
            <CsvImportModal
                open={isImportOpen}
                onOpenChange={setIsImportOpen}
                title="Impor Data Siswa (Masal)"
                description="Unggah berkas CSV data siswa sesuai format yang ditentukan."
                templateUrl={route('siswa.template')}
                previewUrl={route('siswa.import.preview')}
                importUrl={route('siswa.import')}
            />

            {/* Create/Edit Form Dialog */}
            <Dialog
                open={isFormOpen}
                onOpenChange={(open) => {
                    setIsFormOpen(open);
                    if (!open) {
                        setPhotoPreview(null);
                        setHapusFoto(false);
                        if (fileInputRef.current) fileInputRef.current.value = '';
                        clearErrors();
                    }
                }}
            >
                <DialogContent className="sm:max-w-xl max-h-[90vh] overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle>
                            {editingSiswa ? 'Ubah Data Siswa' : 'Registrasi Siswa Baru'}
                        </DialogTitle>
                        <DialogDescription>
                            Isi formulir biodata siswa secara lengkap untuk buku induk yayasan.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        {/* Pas Foto Siswa */}
                        <div className="flex items-center gap-4 rounded-lg border p-3 bg-muted/20">
                            <div className="relative h-16 w-12 shrink-0 overflow-hidden rounded border border-border bg-muted flex items-center justify-center">
                                {photoPreview ? (
                                    <img src={photoPreview} alt="Preview" className="h-full w-full object-cover" />
                                ) : (
                                    <Camera className="h-5 w-5 text-muted-foreground" />
                                )}
                            </div>
                            <div className="flex-1 space-y-1">
                                <div className="flex items-center justify-between">
                                    <Label htmlFor="siswa-foto" className="text-xs">Pas Foto Siswa (Opsional, Maks 2MB)</Label>
                                    {photoPreview && (
                                        <button
                                            type="button"
                                            onClick={() => {
                                                if (editingSiswa) setHapusFoto(true);
                                                setData('foto', null);
                                                setPhotoPreview(null);
                                                if (fileInputRef.current) fileInputRef.current.value = '';
                                            }}
                                            className="text-[11px] text-destructive hover:underline cursor-pointer"
                                        >
                                            Hapus Foto
                                        </button>
                                    )}
                                </div>
                                <Input
                                    ref={fileInputRef}
                                    id="siswa-foto"
                                    type="file"
                                    accept="image/png,image/jpeg,image/jpg,image/webp"
                                    onChange={(e) => {
                                        const file = e.target.files?.[0] || null;
                                        setData('foto', file);
                                        setHapusFoto(false);
                                        if (file) {
                                            setPhotoPreview(URL.createObjectURL(file));
                                        }
                                    }}
                                    className="text-xs cursor-pointer"
                                />
                                {errors.foto && <p className="text-xs text-destructive">{errors.foto}</p>}
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div className="space-y-1">
                                <Label htmlFor="nisn">NISN (10 Digit) *</Label>
                                <Input
                                    id="nisn"
                                    maxLength={10}
                                    placeholder="Contoh: 0081234567"
                                    value={data.nisn}
                                    onChange={(e) => setData('nisn', e.target.value)}
                                />
                                {errors.nisn && <p className="text-xs text-destructive">{errors.nisn}</p>}
                            </div>
                            <div className="space-y-1">
                                <Label htmlFor="nis">NIS Sekolah</Label>
                                <Input
                                    id="nis"
                                    placeholder="Nomor induk lokal"
                                    value={data.nis}
                                    onChange={(e) => setData('nis', e.target.value)}
                                />
                                {errors.nis && <p className="text-xs text-destructive">{errors.nis}</p>}
                            </div>
                            <div className="space-y-1">
                                <Label htmlFor="nik">NIK (16 Digit)</Label>
                                <Input
                                    id="nik"
                                    maxLength={16}
                                    placeholder="Contoh: 330201..."
                                    value={data.nik}
                                    onChange={(e) => setData('nik', e.target.value)}
                                />
                                {errors.nik && <p className="text-xs text-destructive">{errors.nik}</p>}
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 *:min-w-0">
                            <div className="sm:col-span-2 space-y-1">
                                <Label htmlFor="nama_lengkap">Nama Lengkap Siswa *</Label>
                                <Input
                                    id="nama_lengkap"
                                    placeholder="Nama lengkap sesuai akta"
                                    value={data.nama_lengkap}
                                    onChange={(e) => setData('nama_lengkap', e.target.value)}
                                />
                                {errors.nama_lengkap && (
                                    <p className="text-xs text-destructive">{errors.nama_lengkap}</p>
                                )}
                            </div>
                            <div className="space-y-1">
                                <Label htmlFor="jenis_kelamin">Gender *</Label>
                                <Select
                                    value={data.jenis_kelamin}
                                    onValueChange={(val: 'L' | 'P') => setData('jenis_kelamin', val)}
                                >
                                    <SelectTrigger id="jenis_kelamin">
                                        <SelectValue placeholder="Gender" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="L">Laki-laki</SelectItem>
                                        <SelectItem value="P">Perempuan</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 *:min-w-0">
                            <div className="space-y-1">
                                <Label htmlFor="unit_id">Unit Satuan Pendidikan *</Label>
                                <Select
                                    value={data.unit_id}
                                    onValueChange={(val) => setData('unit_id', val)}
                                >
                                    <SelectTrigger id="unit_id">
                                        <SelectValue placeholder="Pilih Unit" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {units.map((u) => (
                                            <SelectItem key={u.id} value={u.id.toString()}>
                                                {u.kode_unit} - {u.nama_unit} ({formatJenjangLabel(u.jenjang)})
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {errors.unit_id && (
                                    <p className="text-xs text-destructive">{errors.unit_id}</p>
                                )}
                            </div>

                            <div className="space-y-1">
                                <Label htmlFor="angkatan">Tahun Angkatan *</Label>
                                <Input
                                    id="angkatan"
                                    type="number"
                                    value={data.angkatan}
                                    onChange={(e) => setData('angkatan', parseInt(e.target.value) || currentYear)}
                                />
                                {errors.angkatan && (
                                    <p className="text-xs text-destructive">{errors.angkatan}</p>
                                )}
                            </div>
                        </div>

                        <label className="flex items-center justify-between gap-3 rounded-md border p-3 bg-muted/20 cursor-pointer select-none">
                            <div>
                                <div className="text-xs font-semibold text-foreground">
                                    Program Boarding (Penghuni Asrama)
                                </div>
                                <div className="text-[11px] text-muted-foreground">
                                    Aktifkan jika siswa tinggal di asrama yayasan sambil mengikuti kelas reguler di unitnya.
                                </div>
                            </div>
                            <Checkbox
                                id="is_boarding"
                                checked={Boolean(data.is_boarding)}
                                onCheckedChange={(val) => setData('is_boarding', val === true)}
                            />
                        </label>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 *:min-w-0">
                            <div className="space-y-1">
                                <Label htmlFor="tempat_lahir">Tempat Lahir *</Label>
                                <Input
                                    id="tempat_lahir"
                                    placeholder="Kota kelahiran"
                                    value={data.tempat_lahir}
                                    onChange={(e) => setData('tempat_lahir', e.target.value)}
                                />
                                {errors.tempat_lahir && (
                                    <p className="text-xs text-destructive">{errors.tempat_lahir}</p>
                                )}
                            </div>
                            <div className="space-y-1">
                                <Label htmlFor="tanggal_lahir">Tanggal Lahir *</Label>
                                <Input
                                    id="tanggal_lahir"
                                    type="date"
                                    value={data.tanggal_lahir}
                                    onChange={(e) => setData('tanggal_lahir', e.target.value)}
                                />
                                {errors.tanggal_lahir && (
                                    <p className="text-xs text-destructive">{errors.tanggal_lahir}</p>
                                )}
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 *:min-w-0">
                            <div className="space-y-1">
                                <Label htmlFor="orang_tua_id">Orang Tua / Wali</Label>
                                <Select
                                    value={data.orang_tua_id || 'none'}
                                    onValueChange={(val) => setData('orang_tua_id', val === 'none' ? '' : val)}
                                >
                                    <SelectTrigger id="orang_tua_id">
                                        <SelectValue placeholder="Pilih Orang Tua/Wali" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">Belum Ditautkan</SelectItem>
                                        {orangTuaList.map((ortu) => (
                                            <SelectItem key={ortu.id} value={ortu.id.toString()}>
                                                {ortu.nama_ayah || ortu.nama_ibu || ortu.nama_wali} ({ortu.telepon})
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="space-y-1">
                                <Label htmlFor="status">Status Kesiswaan *</Label>
                                <Select
                                    value={data.status}
                                    onValueChange={(val: Siswa['status']) => setData('status', val)}
                                >
                                    <SelectTrigger id="status">
                                        <SelectValue placeholder="Pilih Status" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="aktif">Aktif</SelectItem>
                                        <SelectItem value="lulus">Lulus</SelectItem>
                                        <SelectItem value="mutasi">Mutasi</SelectItem>
                                        <SelectItem value="keluar">Keluar</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        {data.status === 'lulus' && (
                            <div className="rounded-lg border border-sky-200 bg-sky-50/70 dark:border-sky-800/60 dark:bg-sky-950/30 p-3 space-y-2">
                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                                    <div className="space-y-1">
                                        <Label htmlFor="tahun_lulus" className="text-xs font-semibold">
                                            Tahun Lulus (Otomatis ke Data Alumni)
                                        </Label>
                                        <Input
                                            id="tahun_lulus"
                                            type="number"
                                            min={1950}
                                            max={2035}
                                            value={data.tahun_lulus}
                                            onChange={(e) => setData('tahun_lulus', parseInt(e.target.value) || currentYear)}
                                            className="h-8 text-xs bg-background"
                                        />
                                        {errors.tahun_lulus && (
                                            <p className="text-xs text-destructive">{errors.tahun_lulus}</p>
                                        )}
                                    </div>
                                    <p className="text-[11px] text-muted-foreground leading-relaxed">
                                        Siswa berstatus <strong>Lulus</strong> otomatis dicatat ke modul Data Alumni dan akun SSO tetap aktif dengan peran <strong>alumni</strong>.
                                    </p>
                                </div>
                            </div>
                        )}

                        <div className="space-y-1">
                            <Label htmlFor="no_hp">No. HP Siswa (Opsional)</Label>
                            <Input
                                id="no_hp"
                                placeholder="Contoh: 081234567890"
                                value={data.no_hp}
                                onChange={(e) => setData('no_hp', e.target.value)}
                            />
                            {errors.no_hp && (
                                <p className="text-xs text-destructive">{errors.no_hp}</p>
                            )}
                        </div>

                        <div className="space-y-1">
                            <Label htmlFor="alamat">Alamat Tempat Tinggal *</Label>
                            <Input
                                id="alamat"
                                placeholder="Alamat domisili lengkap siswa"
                                value={data.alamat}
                                onChange={(e) => setData('alamat', e.target.value)}
                            />
                            {errors.alamat && (
                                <p className="text-xs text-destructive">{errors.alamat}</p>
                            )}
                        </div>

                        {/* Pengaturan Akun Login Siswa (Opsional) */}
                        <div className="rounded-md border border-dashed border-primary/40 bg-primary/5 p-3 space-y-3">
                            <div className="flex items-center justify-between">
                                <div className="flex items-center gap-1.5 text-xs font-semibold text-primary">
                                    <Lock className="h-3.5 w-3.5" />
                                    <span>Kredensial Akun Login Siswa (Opsional)</span>
                                </div>
                                <span className="text-[10px] text-muted-foreground bg-background px-1.5 py-0.5 rounded border">
                                    Auto-generate jika kosong
                                </span>
                            </div>
                            <p className="text-[11px] text-muted-foreground leading-relaxed">
                                Username default menggunakan <strong>NISN</strong>, email{' '}
                                {editingSiswa?.user?.email && data.nama_lengkap === editingSiswa.nama_lengkap
                                    ? <>terdaftar <strong>{editingSiswa.user.email}</strong></>
                                    : <>otomatis <strong>{formatSiswaDefaultEmail(data.nama_lengkap, data.nisn)}</strong> (ditambah angka urut jika nama depan &amp; belakang sama)</>}
                                , dan kata sandi default dari <strong>Tanggal Lahir (DDMMYYYY)</strong>.
                            </p>
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 *:min-w-0">
                                <div className="space-y-1">
                                    <Label htmlFor="siswa-username" className="text-xs">
                                        Username Khusus (Opsional)
                                    </Label>
                                    <Input
                                        id="siswa-username"
                                        placeholder="Kosongkan = NISN"
                                        value={data.username}
                                        onChange={(e) => setData('username', e.target.value)}
                                        className="text-xs h-8"
                                    />
                                    {errors.username && <p className="text-xs text-destructive">{errors.username}</p>}
                                </div>
                                <div className="space-y-1">
                                    <Label htmlFor="siswa-password" className="text-xs">
                                        Kata Sandi Khusus (Opsional)
                                    </Label>
                                    <Input
                                        id="siswa-password"
                                        type="password"
                                        placeholder="Kosongkan = Tanggal Lahir"
                                        value={data.password}
                                        onChange={(e) => setData('password', e.target.value)}
                                        className="text-xs h-8"
                                    />
                                    {errors.password && <p className="text-xs text-destructive">{errors.password}</p>}
                                </div>
                            </div>
                        </div>

                        <DialogFooter className="pt-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setIsFormOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={processing} className="cursor-pointer">
                                {processing ? 'Menyimpan...' : 'Simpan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Delete Alert Dialog */}
            <AlertDialog open={!!deletingSiswa} onOpenChange={() => setDeletingSiswa(null)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Hapus Data Siswa?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Tindakan ini akan menghapus data siswa{' '}
                            <span className="font-semibold text-foreground">
                                {deletingSiswa?.nama_lengkap} (NISN: {deletingSiswa?.nisn})
                            </span>
                            .
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Batal</AlertDialogCancel>
                        <AlertDialogAction
                            onClick={handleDelete}
                            className="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                        >
                            Hapus
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </AuthenticatedLayout>
    );
}
