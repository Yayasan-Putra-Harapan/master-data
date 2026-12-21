import { useState, useEffect, useRef } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { OrangTua, PaginatedData } from '@/types';
import Pagination from '@/Components/Pagination';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Badge } from '@/Components/ui/badge';
import StatusBadge from '@/Components/StatusBadge';
import CsvImportModal from '@/Components/CsvImportModal';
import { DAPODIK_PENGHASILAN_OPTIONS, formatJenjangLabel } from '@/lib/utils';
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
import { Plus, Search, Edit2, Trash2, UserCheck, Phone, MapPin, Download, Upload, Lock, Eye, Users, Mail } from 'lucide-react';

interface Props {
    orangTua: PaginatedData<OrangTua>;
    filters: {
        search?: string;
        per_page?: string;
    };
    penghasilanOptions?: string[];
}

export default function OrangTuaIndex({ orangTua, filters, penghasilanOptions }: Props) {
    const [search, setSearch] = useState(filters.search || '');
    const [perPage, setPerPage] = useState(filters.per_page || '10');
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [isImportOpen, setIsImportOpen] = useState(false);
    const [editingOrtu, setEditingOrtu] = useState<OrangTua | null>(null);
    const [viewingOrtu, setViewingOrtu] = useState<OrangTua | null>(null);
    const [deletingOrtu, setDeletingOrtu] = useState<OrangTua | null>(null);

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

    const applyFilter = (params: Record<string, string | undefined>) => {
        router.get(
            route('orang-tua.index'),
            {
                search: search || undefined,
                per_page: perPage !== '10' ? perPage : undefined,
                ...params,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const handleExport = () => {
        const queryParams = new URLSearchParams();
        if (search) queryParams.append('search', search);

        window.location.href = `${route('orang-tua.export')}?${queryParams.toString()}`;
    };

    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm({
        no_kk: '',
        nik_ayah: '',
        nama_ayah: '',
        pekerjaan_ayah: '',
        penghasilan_ayah: '',
        nik_ibu: '',
        nama_ibu: '',
        pekerjaan_ibu: '',
        penghasilan_ibu: '',
        nama_wali: '',
        nik_wali: '',
        hubungan_wali: '',
        telepon: '',
        email: '',
        alamat: '',
        username: '',
        password: '',
    });

    const handleSearch = (e: React.FormEvent) => {
        e.preventDefault();
        router.get(
            route('orang-tua.index'),
            { search: search || undefined },
            { preserveState: true, replace: true }
        );
    };

    const openCreateModal = () => {
        setEditingOrtu(null);
        reset();
        clearErrors();
        setIsFormOpen(true);
    };

    const openEditModal = (item: OrangTua) => {
        setEditingOrtu(item);
        clearErrors();
        setData({
            no_kk: item.no_kk || '',
            nik_ayah: item.nik_ayah || '',
            nama_ayah: item.nama_ayah || '',
            pekerjaan_ayah: item.pekerjaan_ayah || '',
            penghasilan_ayah: item.penghasilan_ayah || '',
            nik_ibu: item.nik_ibu || '',
            nama_ibu: item.nama_ibu || '',
            pekerjaan_ibu: item.pekerjaan_ibu || '',
            penghasilan_ibu: item.penghasilan_ibu || '',
            nama_wali: item.nama_wali || '',
            nik_wali: item.nik_wali || '',
            hubungan_wali: item.hubungan_wali || '',
            telepon: item.telepon || '',
            email: item.email || '',
            alamat: item.alamat || '',
            username: '',
            password: '',
        });
        setIsFormOpen(true);
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (editingOrtu) {
            put(route('orang-tua.update', editingOrtu.id), {
                onSuccess: () => setIsFormOpen(false),
            });
        } else {
            post(route('orang-tua.store'), {
                onSuccess: () => {
                    setIsFormOpen(false);
                    reset();
                },
            });
        }
    };

    const penghasilanRanges = penghasilanOptions?.length
        ? penghasilanOptions
        : DAPODIK_PENGHASILAN_OPTIONS;

    const renderPenghasilanField = (
        field: 'penghasilan_ayah' | 'penghasilan_ibu',
        legacyValue?: string | null,
    ) => {
        const trimmedLegacy = legacyValue?.trim() || null;
        const hasLegacyValue = Boolean(
            trimmedLegacy && !penghasilanRanges.includes(trimmedLegacy),
        );

        return (
            <div className="space-y-1">
                <Label htmlFor={field}>Penghasilan</Label>
                <Select
                    value={data[field].trim() || '__none__'}
                    onValueChange={(val) => setData(field, val === '__none__' ? '' : val)}
                >
                    <SelectTrigger id={field}>
                        <SelectValue placeholder="Pilih rentang penghasilan" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="__none__">Belum Diisi</SelectItem>
                        {hasLegacyValue && trimmedLegacy && (
                            <SelectItem value={trimmedLegacy}>
                                {trimmedLegacy} (Data lama)
                            </SelectItem>
                        )}
                        {penghasilanRanges.map((opt) => (
                            <SelectItem key={opt} value={opt}>
                                {opt}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                {errors[field] && (
                    <p className="text-xs text-red-500">{errors[field]}</p>
                )}
            </div>
        );
    };

    const handleDelete = () => {
        if (!deletingOrtu) return;
        router.delete(route('orang-tua.destroy', deletingOrtu.id), {
            onSuccess: () => setDeletingOrtu(null),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center gap-2">
                    <UserCheck className="h-5 w-5 text-neutral-700 dark:text-neutral-300" />
                    <h2 className="text-lg font-semibold tracking-tight text-neutral-900 dark:text-neutral-100">
                        Master Data Orang Tua / Wali
                    </h2>
                </div>
            }
        >
            <Head title="Master Data Orang Tua / Wali" />

            <div className="space-y-6">
                <Card className="shadow-sm">
                    <CardHeader className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <CardTitle className="text-base font-semibold">
                                Daftar Orang Tua & Wali Siswa
                            </CardTitle>
                            <p className="text-xs text-muted-foreground">
                                Kontak wali dan data keluarga untuk keperluan administrasi kesiswaan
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
                                <Plus className="h-4 w-4" /> Tambah Orang Tua / Wali
                            </Button>
                        </div>
                    </CardHeader>

                    <CardContent className="space-y-4">
                        {/* Search & Per Page */}
                        <div className="flex flex-col sm:flex-row sm:flex-wrap gap-3">
                            <div className="relative flex-1 min-w-0 sm:min-w-[220px]">
                                <Search className="absolute left-3 top-2.5 h-4 w-4 text-muted-foreground" />
                                <Input
                                    placeholder="Cari nama orang tua, no KK, telepon..."
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    className="pl-9"
                                />
                            </div>

                            <div className="w-full sm:w-36">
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
                                        <TableHead>Nama Ayah</TableHead>
                                        <TableHead>Nama Ibu</TableHead>
                                        <TableHead>No. KK</TableHead>
                                        <TableHead>Kontak Telepon</TableHead>
                                        <TableHead>Alamat</TableHead>
                                        <TableHead className="text-center">Siswa</TableHead>
                                        <TableHead className="text-right">Aksi</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {orangTua.data.length === 0 ? (
                                        <TableRow>
                                            <TableCell colSpan={7} className="h-24 text-center text-neutral-500">
                                                Tidak ada data orang tua ditemukan.
                                            </TableCell>
                                        </TableRow>
                                    ) : (
                                        orangTua.data.map((item) => (
                                            <TableRow key={item.id}>
                                                <TableCell className="font-medium">
                                                    <div>{item.nama_ayah || '-'}</div>
                                                    {item.nik_ayah && (
                                                        <div className="text-[11px] text-neutral-400 font-mono">
                                                            NIK: {item.nik_ayah}
                                                        </div>
                                                    )}
                                                </TableCell>
                                                <TableCell>
                                                    <div>{item.nama_ibu || '-'}</div>
                                                    {item.nik_ibu && (
                                                        <div className="text-[11px] text-neutral-400 font-mono">
                                                            NIK: {item.nik_ibu}
                                                        </div>
                                                    )}
                                                </TableCell>
                                                <TableCell className="font-mono text-xs">
                                                    {item.no_kk || '-'}
                                                </TableCell>
                                                <TableCell>
                                                    <div className="flex items-center gap-1 text-xs">
                                                        <Phone className="h-3.5 w-3.5 text-neutral-400" />
                                                        <span>{item.telepon}</span>
                                                    </div>
                                                </TableCell>
                                                <TableCell className="max-w-[220px] truncate text-xs text-neutral-600 dark:text-neutral-400">
                                                    <div className="flex items-center gap-1 truncate">
                                                        <MapPin className="h-3.5 w-3.5 shrink-0 text-neutral-400" />
                                                        <span className="truncate">{item.alamat}</span>
                                                    </div>
                                                </TableCell>
                                                <TableCell className="text-center font-semibold">
                                                    {item.siswa_count ?? 0}
                                                </TableCell>
                                                <TableCell className="text-right">
                                                    <div className="flex justify-end gap-1">
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            className="h-8 w-8 text-neutral-600 hover:text-neutral-900"
                                                            title="Lihat Detail"
                                                            onClick={() => setViewingOrtu(item)}
                                                        >
                                                            <Eye className="h-4 w-4" />
                                                        </Button>
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            className="h-8 w-8 text-neutral-600 hover:text-neutral-900"
                                                            onClick={() => openEditModal(item)}
                                                        >
                                                            <Edit2 className="h-4 w-4" />
                                                        </Button>
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            className="h-8 w-8 text-red-600 hover:text-red-700"
                                                            onClick={() => setDeletingOrtu(item)}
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
                            links={orangTua.links}
                            from={orangTua.from}
                            to={orangTua.to}
                            total={orangTua.total}
                        />
                    </CardContent>
                </Card>
            </div>

            {/* Detail Dialog */}
            <Dialog open={!!viewingOrtu} onOpenChange={() => setViewingOrtu(null)}>
                <DialogContent className="sm:max-w-lg max-h-[90vh] overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2">
                            <UserCheck className="h-4 w-4 text-primary" />
                            Detail Orang Tua / Wali
                        </DialogTitle>
                        <DialogDescription>
                            {viewingOrtu?.nama_ayah ||
                                viewingOrtu?.nama_ibu ||
                                viewingOrtu?.nama_wali ||
                                'Data keluarga'}
                        </DialogDescription>
                    </DialogHeader>

                    {viewingOrtu && (
                        <div className="space-y-4 py-2 text-sm">
                            <div className="flex items-center justify-between rounded-lg bg-muted p-3">
                                <div>
                                    <div className="text-xs text-muted-foreground">Nomor Kartu Keluarga</div>
                                    <div className="mt-0.5 font-mono text-sm font-semibold text-foreground">
                                        {viewingOrtu.no_kk || '-'}
                                    </div>
                                </div>
                                <div className="text-right">
                                    <div className="text-xs text-muted-foreground">Siswa Terhubung</div>
                                    <Badge variant="secondary" className="mt-0.5">
                                        {viewingOrtu.siswa?.length ?? viewingOrtu.siswa_count ?? 0} siswa
                                    </Badge>
                                </div>
                            </div>

                            <div className="rounded-lg border p-3 space-y-2.5">
                                <div className="flex items-center gap-2 text-xs font-semibold text-muted-foreground uppercase tracking-wider">
                                    <Phone className="h-3.5 w-3.5" /> Kontak &amp; Alamat
                                </div>
                                <div className="space-y-1.5 text-xs">
                                    <div className="flex items-center gap-2 text-foreground">
                                        <Phone className="h-3.5 w-3.5 text-muted-foreground" />
                                        <span>{viewingOrtu.telepon || '-'}</span>
                                    </div>
                                    <div className="flex items-center gap-2 text-foreground">
                                        <Mail className="h-3.5 w-3.5 text-muted-foreground" />
                                        <span className="break-all">{viewingOrtu.email || '-'}</span>
                                    </div>
                                    <div className="flex items-start gap-2 text-foreground pt-1">
                                        <MapPin className="h-3.5 w-3.5 shrink-0 mt-0.5 text-muted-foreground" />
                                        <span>{viewingOrtu.alamat || '-'}</span>
                                    </div>
                                </div>
                            </div>

                            <div className="rounded-lg border p-3 space-y-2.5">
                                <div className="flex items-center gap-2 text-xs font-semibold text-muted-foreground uppercase tracking-wider">
                                    <Lock className="h-3.5 w-3.5" /> Akun Login
                                </div>
                                {viewingOrtu.user ? (
                                    <div className="space-y-1.5 text-xs">
                                        <div className="flex justify-between gap-3">
                                            <span className="text-muted-foreground">Username:</span>
                                            <span className="font-mono font-medium text-foreground break-all text-right">
                                                {viewingOrtu.user.username || '-'}
                                            </span>
                                        </div>
                                        <div className="flex justify-between gap-3">
                                            <span className="text-muted-foreground">Email:</span>
                                            <span className="font-medium text-foreground break-all text-right">
                                                {viewingOrtu.user.email}
                                            </span>
                                        </div>
                                        <div className="flex justify-between gap-3">
                                            <span className="text-muted-foreground">Status Akun:</span>
                                            <StatusBadge status={Boolean(viewingOrtu.user.is_aktif)} />
                                        </div>
                                    </div>
                                ) : (
                                    <div className="text-xs text-muted-foreground italic">
                                        Belum memiliki akun login.
                                    </div>
                                )}
                            </div>

                            <div className="rounded-lg border p-3 space-y-3">
                                <div className="text-xs font-semibold text-muted-foreground uppercase tracking-wider">
                                    Data Keluarga
                                </div>
                                <div className="space-y-1.5 text-xs">
                                    <div className="flex justify-between gap-3">
                                        <span className="text-muted-foreground">Ayah:</span>
                                        <span className="font-medium text-foreground text-right">
                                            {viewingOrtu.nama_ayah || '-'}
                                        </span>
                                    </div>
                                    {viewingOrtu.nik_ayah && (
                                        <div className="flex justify-between gap-3">
                                            <span className="text-muted-foreground">NIK Ayah:</span>
                                            <span className="font-mono text-foreground">{viewingOrtu.nik_ayah}</span>
                                        </div>
                                    )}
                                    {viewingOrtu.pekerjaan_ayah && (
                                        <div className="flex justify-between gap-3">
                                            <span className="text-muted-foreground">Pekerjaan Ayah:</span>
                                            <span className="text-foreground text-right">{viewingOrtu.pekerjaan_ayah}</span>
                                        </div>
                                    )}
                                    {viewingOrtu.penghasilan_ayah && (
                                        <div className="flex justify-between gap-3">
                                            <span className="text-muted-foreground">Penghasilan Ayah:</span>
                                            <span className="text-foreground text-right">{viewingOrtu.penghasilan_ayah}</span>
                                        </div>
                                    )}
                                    <div className="flex justify-between gap-3 border-t pt-1.5">
                                        <span className="text-muted-foreground">Ibu:</span>
                                        <span className="font-medium text-foreground text-right">
                                            {viewingOrtu.nama_ibu || '-'}
                                        </span>
                                    </div>
                                    {viewingOrtu.nik_ibu && (
                                        <div className="flex justify-between gap-3">
                                            <span className="text-muted-foreground">NIK Ibu:</span>
                                            <span className="font-mono text-foreground">{viewingOrtu.nik_ibu}</span>
                                        </div>
                                    )}
                                    {viewingOrtu.pekerjaan_ibu && (
                                        <div className="flex justify-between gap-3">
                                            <span className="text-muted-foreground">Pekerjaan Ibu:</span>
                                            <span className="text-foreground text-right">{viewingOrtu.pekerjaan_ibu}</span>
                                        </div>
                                    )}
                                    {viewingOrtu.penghasilan_ibu && (
                                        <div className="flex justify-between gap-3">
                                            <span className="text-muted-foreground">Penghasilan Ibu:</span>
                                            <span className="text-foreground text-right">{viewingOrtu.penghasilan_ibu}</span>
                                        </div>
                                    )}
                                    {(viewingOrtu.nama_wali || viewingOrtu.nik_wali) && (
                                        <>
                                            <div className="flex justify-between gap-3 border-t pt-1.5">
                                                <span className="text-muted-foreground">Wali:</span>
                                                <span className="font-medium text-foreground text-right">
                                                    {viewingOrtu.nama_wali || '-'}
                                                </span>
                                            </div>
                                            {viewingOrtu.hubungan_wali && (
                                                <div className="flex justify-between gap-3">
                                                    <span className="text-muted-foreground">Hubungan:</span>
                                                    <span className="text-foreground">{viewingOrtu.hubungan_wali}</span>
                                                </div>
                                            )}
                                        </>
                                    )}
                                </div>
                            </div>

                            <div className="rounded-lg border p-3 space-y-2.5">
                                <div className="flex items-center gap-2 text-xs font-semibold text-muted-foreground uppercase tracking-wider">
                                    <Users className="h-3.5 w-3.5" /> Daftar Siswa
                                </div>
                                {viewingOrtu.siswa && viewingOrtu.siswa.length > 0 ? (
                                    <div className="divide-y">
                                        {viewingOrtu.siswa.map((s) => (
                                            <div key={s.id} className="flex items-start justify-between gap-3 py-2 first:pt-0 last:pb-0">
                                                <div className="min-w-0">
                                                    <div className="truncate text-xs font-medium text-foreground">
                                                        {s.nama_lengkap}
                                                    </div>
                                                    <div className="text-[11px] text-muted-foreground">
                                                        NISN: {s.nisn}
                                                        {s.unit ? ` • ${s.unit.nama_unit} (${formatJenjangLabel(s.unit.jenjang)})` : ''}
                                                    </div>
                                                </div>
                                                <StatusBadge status={s.status} className="shrink-0" />
                                            </div>
                                        ))}
                                    </div>
                                ) : (
                                    <div className="text-xs text-muted-foreground italic">
                                        Belum ada siswa yang terhubung dengan data ini.
                                    </div>
                                )}
                            </div>
                        </div>
                    )}

                    <DialogFooter>
                        <Button variant="outline" onClick={() => setViewingOrtu(null)}>
                            Tutup
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            {/* Form Dialog */}
            <Dialog open={isFormOpen} onOpenChange={setIsFormOpen}>
                <DialogContent className="sm:max-w-lg max-h-[90vh] overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle>
                            {editingOrtu ? 'Ubah Data Orang Tua / Wali' : 'Tambah Orang Tua / Wali'}
                        </DialogTitle>
                        <DialogDescription>
                            Validitas NIK dan Nomor KK diperiksa dengan format 16 digit angka.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div className="space-y-1">
                            <Label htmlFor="no_kk">Nomor Kartu Keluarga (KK)</Label>
                            <Input
                                id="no_kk"
                                placeholder="16 digit nomor KK"
                                maxLength={16}
                                value={data.no_kk}
                                onChange={(e) => setData('no_kk', e.target.value)}
                            />
                            {errors.no_kk && <p className="text-xs text-red-500">{errors.no_kk}</p>}
                        </div>

                        <div className="rounded-lg border p-3 space-y-3">
                            <h4 className="text-xs font-semibold text-neutral-500 uppercase tracking-wider">
                                Data Ayah
                            </h4>
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 *:min-w-0">
                                <div className="space-y-1">
                                    <Label htmlFor="nama_ayah">Nama Ayah</Label>
                                    <Input
                                        id="nama_ayah"
                                        placeholder="Nama lengkap ayah"
                                        value={data.nama_ayah}
                                        onChange={(e) => setData('nama_ayah', e.target.value)}
                                    />
                                </div>
                                <div className="space-y-1">
                                    <Label htmlFor="nik_ayah">NIK Ayah</Label>
                                    <Input
                                        id="nik_ayah"
                                        placeholder="16 digit NIK"
                                        maxLength={16}
                                        value={data.nik_ayah}
                                        onChange={(e) => setData('nik_ayah', e.target.value)}
                                    />
                                    {errors.nik_ayah && (
                                        <p className="text-xs text-red-500">{errors.nik_ayah}</p>
                                    )}
                                </div>
                            </div>
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 *:min-w-0">
                                <div className="space-y-1">
                                    <Label htmlFor="pekerjaan_ayah">Pekerjaan</Label>
                                    <Input
                                        id="pekerjaan_ayah"
                                        placeholder="Contoh: PNS, Wiraswasta"
                                        value={data.pekerjaan_ayah}
                                        onChange={(e) => setData('pekerjaan_ayah', e.target.value)}
                                    />
                                </div>
                                {renderPenghasilanField('penghasilan_ayah', editingOrtu?.penghasilan_ayah)}
                            </div>
                        </div>

                        <div className="rounded-lg border p-3 space-y-3">
                            <h4 className="text-xs font-semibold text-neutral-500 uppercase tracking-wider">
                                Data Ibu
                            </h4>
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 *:min-w-0">
                                <div className="space-y-1">
                                    <Label htmlFor="nama_ibu">Nama Ibu</Label>
                                    <Input
                                        id="nama_ibu"
                                        placeholder="Nama lengkap ibu"
                                        value={data.nama_ibu}
                                        onChange={(e) => setData('nama_ibu', e.target.value)}
                                    />
                                </div>
                                <div className="space-y-1">
                                    <Label htmlFor="nik_ibu">NIK Ibu</Label>
                                    <Input
                                        id="nik_ibu"
                                        placeholder="16 digit NIK"
                                        maxLength={16}
                                        value={data.nik_ibu}
                                        onChange={(e) => setData('nik_ibu', e.target.value)}
                                    />
                                    {errors.nik_ibu && (
                                        <p className="text-xs text-red-500">{errors.nik_ibu}</p>
                                    )}
                                </div>
                            </div>
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 *:min-w-0">
                                <div className="space-y-1">
                                    <Label htmlFor="pekerjaan_ibu">Pekerjaan</Label>
                                    <Input
                                        id="pekerjaan_ibu"
                                        placeholder="Contoh: Ibu Rumah Tangga"
                                        value={data.pekerjaan_ibu}
                                        onChange={(e) => setData('pekerjaan_ibu', e.target.value)}
                                    />
                                </div>
                                {renderPenghasilanField('penghasilan_ibu', editingOrtu?.penghasilan_ibu)}
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 *:min-w-0">
                            <div className="space-y-1">
                                <Label htmlFor="telepon">No. Telepon / WhatsApp *</Label>
                                <Input
                                    id="telepon"
                                    placeholder="Contoh: 081234567890"
                                    value={data.telepon}
                                    onChange={(e) => setData('telepon', e.target.value)}
                                />
                                {errors.telepon && (
                                    <p className="text-xs text-red-500">{errors.telepon}</p>
                                )}
                            </div>
                            <div className="space-y-1">
                                <Label htmlFor="email">Alamat Email Login *</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    placeholder="ortu@email.com"
                                    value={data.email}
                                    onChange={(e) => setData('email', e.target.value)}
                                />
                                {errors.email && (
                                    <p className="text-xs text-red-500">{errors.email}</p>
                                )}
                            </div>
                        </div>

                        <div className="space-y-1">
                            <Label htmlFor="alamat">Alamat Tinggal *</Label>
                            <Input
                                id="alamat"
                                placeholder="Alamat domisili lengkap"
                                value={data.alamat}
                                onChange={(e) => setData('alamat', e.target.value)}
                            />
                            {errors.alamat && (
                                <p className="text-xs text-red-500">{errors.alamat}</p>
                            )}
                        </div>

                        {/* Akun Login Orang Tua */}
                        <div className="rounded-md border border-dashed border-primary/40 bg-primary/5 p-3 space-y-3">
                            <div className="flex items-center gap-1.5 text-xs font-semibold text-primary">
                                <Lock className="h-3.5 w-3.5" />
                                <span>Kredensial Akun Login Orang Tua / Wali</span>
                            </div>
                            <p className="text-[11px] text-muted-foreground leading-relaxed">
                                Email login wajib diisi (gunakan field <strong>Alamat Email Login</strong> di atas).
                                {editingOrtu
                                    ? ' Kosongkan kata sandi jika tidak ingin mengubahnya.'
                                    : ' Kata sandi wajib diisi untuk akun orang tua baru.'}
                            </p>
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 *:min-w-0">
                                <div className="space-y-1">
                                    <Label htmlFor="ortu-username" className="text-xs">
                                        Username Khusus (Opsional)
                                    </Label>
                                    <Input
                                        id="ortu-username"
                                        placeholder="Kosongkan = NIK / No. KK"
                                        value={data.username}
                                        onChange={(e) => setData('username', e.target.value)}
                                        className="text-xs h-8"
                                    />
                                    {errors.username && <p className="text-xs text-destructive">{errors.username}</p>}
                                </div>
                                <div className="space-y-1">
                                    <Label htmlFor="ortu-password" className="text-xs">
                                        {editingOrtu ? 'Kata Sandi Baru (Opsional)' : 'Kata Sandi Akun *'}
                                    </Label>
                                    <Input
                                        id="ortu-password"
                                        type="password"
                                        placeholder={editingOrtu ? 'Kosongkan jika tidak diubah' : 'Minimal 6 karakter'}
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
                            <Button type="submit" disabled={processing}>
                                {processing ? 'Menyimpan...' : 'Simpan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Import Dialog */}
            <CsvImportModal
                open={isImportOpen}
                onOpenChange={setIsImportOpen}
                title="Impor Data Orang Tua / Wali (Masal)"
                description="Unggah berkas CSV data keluarga dan wali murid (otomatis membuat akun login orang tua)."
                templateUrl={route('orang-tua.template')}
                previewUrl={route('orang-tua.import.preview')}
                importUrl={route('orang-tua.import')}
            />

            {/* Delete Alert Dialog */}
            <AlertDialog open={!!deletingOrtu} onOpenChange={() => setDeletingOrtu(null)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Hapus Data Orang Tua?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Tindakan ini akan menghapus data keluarga{' '}
                            <span className="font-semibold text-neutral-900 dark:text-neutral-100">
                                {deletingOrtu?.nama_ayah || deletingOrtu?.nama_ibu || deletingOrtu?.nama_wali}
                            </span>
                            . Hubungan dengan siswa terkait akan dilepas.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Batal</AlertDialogCancel>
                        <AlertDialogAction
                            onClick={handleDelete}
                            className="bg-red-600 hover:bg-red-700"
                        >
                            Hapus
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </AuthenticatedLayout>
    );
}
