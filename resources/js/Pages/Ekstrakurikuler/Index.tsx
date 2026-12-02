import { useState, useEffect, useRef } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { Ekstrakurikuler, PaginatedData } from '@/types';
import Pagination from '@/Components/Pagination';
import CsvFileDropzone from '@/Components/CsvFileDropzone';
import StatusBadge from '@/Components/StatusBadge';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Badge } from '@/Components/ui/badge';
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
    Plus,
    Search,
    Edit2,
    Trash2,
    Trophy,
    Download,
    Upload,
} from 'lucide-react';

interface Props {
    ekstrakurikuler: PaginatedData<Ekstrakurikuler>;
    units: { id: number; kode_unit: string; nama_unit: string }[];
    filters: {
        search?: string;
        unit_id?: string;
        kategori?: string;
        is_aktif?: string;
        per_page?: string;
    };
}

export default function EkstrakurikulerIndex({ ekstrakurikuler, units, filters }: Props) {
    const [search, setSearch] = useState(filters.search || '');
    const [unitFilter, setUnitFilter] = useState(filters.unit_id || 'all');
    const [kategoriFilter, setKategoriFilter] = useState(filters.kategori || 'all');
    const [statusFilter, setStatusFilter] = useState(filters.is_aktif ?? 'all');
    const [perPage, setPerPage] = useState(filters.per_page || '10');

    const [isFormOpen, setIsFormOpen] = useState(false);
    const [isImportOpen, setIsImportOpen] = useState(false);
    const [editingItem, setEditingItem] = useState<Ekstrakurikuler | null>(null);
    const [deletingItem, setDeletingItem] = useState<Ekstrakurikuler | null>(null);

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

    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm({
        kode_ekskul: '',
        nama_ekskul: '',
        unit_id: units[0]?.id?.toString() || '',
        kategori: 'pilihan' as Ekstrakurikuler['kategori'],
        kuota_default: '' as string | number,
        is_aktif: true,
        deskripsi: '',
    });

    const importForm = useForm({
        file: null as File | null,
    });

    const applyFilter = (params: Record<string, string | undefined>) => {
        router.get(
            route('ekstrakurikuler.index'),
            {
                search: search || undefined,
                unit_id: unitFilter !== 'all' ? unitFilter : undefined,
                kategori: kategoriFilter !== 'all' ? kategoriFilter : undefined,
                is_aktif: statusFilter !== 'all' ? statusFilter : undefined,
                per_page: perPage !== '10' ? perPage : undefined,
                ...params,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const openCreateModal = () => {
        setEditingItem(null);
        reset();
        setData({
            kode_ekskul: '',
            nama_ekskul: '',
            unit_id: units[0]?.id?.toString() || '',
            kategori: 'pilihan',
            kuota_default: '',
            is_aktif: true,
            deskripsi: '',
        });
        clearErrors();
        setIsFormOpen(true);
    };

    const openEditModal = (item: Ekstrakurikuler) => {
        setEditingItem(item);
        clearErrors();
        setData({
            kode_ekskul: item.kode_ekskul,
            nama_ekskul: item.nama_ekskul,
            unit_id: item.unit_id.toString(),
            kategori: item.kategori,
            kuota_default: item.kuota_default ?? '',
            is_aktif: item.is_aktif,
            deskripsi: item.deskripsi || '',
        });
        setIsFormOpen(true);
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (editingItem) {
            put(route('ekstrakurikuler.update', editingItem.id), {
                onSuccess: () => setIsFormOpen(false),
            });
        } else {
            post(route('ekstrakurikuler.store'), {
                onSuccess: () => {
                    setIsFormOpen(false);
                    reset();
                },
            });
        }
    };

    const handleImportSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!importForm.data.file) return;

        importForm.post(route('ekstrakurikuler.import'), {
            onSuccess: () => {
                setIsImportOpen(false);
                importForm.reset();
            },
        });
    };

    const handleDelete = () => {
        if (!deletingItem) return;
        router.delete(route('ekstrakurikuler.destroy', deletingItem.id), {
            onSuccess: () => setDeletingItem(null),
        });
    };

    const handleExport = () => {
        const queryParams = new URLSearchParams();
        if (search) queryParams.append('search', search);
        if (unitFilter !== 'all') queryParams.append('unit_id', unitFilter);
        if (kategoriFilter !== 'all') queryParams.append('kategori', kategoriFilter);
        if (statusFilter !== 'all') queryParams.append('is_aktif', statusFilter);

        window.location.href = `${route('ekstrakurikuler.export')}?${queryParams.toString()}`;
    };

    const getKategoriBadge = (kategori: Ekstrakurikuler['kategori']) => {
        switch (kategori) {
            case 'wajib':
                return <Badge className="bg-blue-600 hover:bg-blue-700 text-white">Wajib</Badge>;
            case 'pilihan':
                return <Badge variant="secondary">Pilihan</Badge>;
            case 'olahraga':
                return <Badge className="bg-emerald-600 hover:bg-emerald-700 text-white">Olahraga</Badge>;
            case 'seni_budaya':
                return <Badge className="bg-purple-600 hover:bg-purple-700 text-white">Seni & Budaya</Badge>;
            case 'akademik_ilmiah':
                return <Badge className="bg-amber-600 hover:bg-amber-700 text-white">Akademik & Ilmiah</Badge>;
            case 'keagamaan':
                return <Badge className="bg-teal-600 hover:bg-teal-700 text-white">Keagamaan</Badge>;
            default:
                return <Badge variant="outline">Lainnya</Badge>;
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center gap-2">
                    <Trophy className="h-5 w-5 text-muted-foreground" />
                    <h2 className="text-lg font-semibold tracking-tight text-foreground">
                        Master Data Ekstrakurikuler
                    </h2>
                </div>
            }
        >
            <Head title="Master Data Ekstrakurikuler" />

            <div className="space-y-6">
                <Card className="shadow-xs">
                    <CardHeader className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <CardTitle className="text-base font-semibold">
                                Daftar Referensi Ekstrakurikuler
                            </CardTitle>
                            <p className="text-xs text-muted-foreground">
                                Master jenis kegiatan ekstrakurikuler per unit satuan pendidikan untuk referensi SIA dan PPDB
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
                                <Plus className="h-4 w-4" /> Tambah Ekstrakurikuler
                            </Button>
                        </div>
                    </CardHeader>

                    <CardContent className="space-y-4">
                        {/* Filters */}
                        <div className="flex flex-col sm:flex-row sm:flex-wrap gap-3">
                            <div className="relative flex-1 min-w-0 sm:min-w-[220px]">
                                <Search className="absolute left-3 top-2.5 h-4 w-4 text-muted-foreground" />
                                <Input
                                    placeholder="Cari kode atau nama ekstrakurikuler..."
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

                            <div className="w-full sm:w-44">
                                <Select
                                    value={kategoriFilter}
                                    onValueChange={(val) => {
                                        setKategoriFilter(val);
                                        applyFilter({ kategori: val !== 'all' ? val : undefined });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Kategori" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Semua Kategori</SelectItem>
                                        <SelectItem value="wajib">Wajib</SelectItem>
                                        <SelectItem value="pilihan">Pilihan</SelectItem>
                                        <SelectItem value="olahraga">Olahraga</SelectItem>
                                        <SelectItem value="seni_budaya">Seni & Budaya</SelectItem>
                                        <SelectItem value="akademik_ilmiah">Akademik & Ilmiah</SelectItem>
                                        <SelectItem value="keagamaan">Keagamaan</SelectItem>
                                        <SelectItem value="lainnya">Lainnya</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="w-full sm:w-36">
                                <Select
                                    value={statusFilter}
                                    onValueChange={(val) => {
                                        setStatusFilter(val);
                                        applyFilter({ is_aktif: val !== 'all' ? val : undefined });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Status" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Semua Status</SelectItem>
                                        <SelectItem value="1">Aktif</SelectItem>
                                        <SelectItem value="0">Non-aktif</SelectItem>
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
                                        <TableHead className="w-32">Kode</TableHead>
                                        <TableHead>Nama Ekstrakurikuler</TableHead>
                                        <TableHead>Unit</TableHead>
                                        <TableHead>Kategori</TableHead>
                                        <TableHead className="text-center">Kuota Default</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead>Deskripsi</TableHead>
                                        <TableHead className="text-right">Aksi</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {ekstrakurikuler.data.length === 0 ? (
                                        <TableRow>
                                            <TableCell colSpan={8} className="h-24 text-center text-muted-foreground">
                                                Tidak ada data ekstrakurikuler ditemukan.
                                            </TableCell>
                                        </TableRow>
                                    ) : (
                                        ekstrakurikuler.data.map((item) => (
                                            <TableRow key={item.id}>
                                                <TableCell className="font-mono font-medium text-xs">
                                                    {item.kode_ekskul}
                                                </TableCell>
                                                <TableCell className="font-medium">
                                                    {item.nama_ekskul}
                                                </TableCell>
                                                <TableCell>
                                                    <Badge variant="outline">
                                                        {item.unit?.kode_unit || `Unit #${item.unit_id}`}
                                                    </Badge>
                                                </TableCell>
                                                <TableCell>{getKategoriBadge(item.kategori)}</TableCell>
                                                <TableCell className="text-center text-xs font-medium">
                                                    {item.kuota_default ? `${item.kuota_default} Siswa` : '-'}
                                                </TableCell>
                                                <TableCell>
                                                    <StatusBadge status={Boolean(item.is_aktif)} />
                                                </TableCell>
                                                <TableCell className="text-xs text-muted-foreground max-w-[220px] truncate">
                                                    {item.deskripsi || '-'}
                                                </TableCell>
                                                <TableCell className="text-right">
                                                    <div className="flex justify-end gap-1">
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
                                                            onClick={() => setDeletingItem(item)}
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
                            links={ekstrakurikuler.links}
                            from={ekstrakurikuler.from}
                            to={ekstrakurikuler.to}
                            total={ekstrakurikuler.total}
                        />
                    </CardContent>
                </Card>
            </div>

            {/* Import Dialog */}
            <Dialog open={isImportOpen} onOpenChange={setIsImportOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Impor Ekstrakurikuler (Masal)</DialogTitle>
                        <DialogDescription>
                            Unggah berkas CSV data master ekstrakurikuler sesuai template.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleImportSubmit} className="space-y-4">
                        <CsvFileDropzone
                            file={importForm.data.file}
                            onFileChange={(file) => importForm.setData('file', file)}
                            error={importForm.errors.file}
                        />

                        <div className="flex items-center justify-between text-xs pt-1">
                            <span className="text-muted-foreground">Belum punya format?</span>
                            <a
                                href={route('ekstrakurikuler.template')}
                                download
                                className="font-medium text-primary hover:underline inline-flex items-center gap-1"
                            >
                                <Download className="h-3.5 w-3.5" /> Unduh Template CSV
                            </a>
                        </div>

                        <DialogFooter className="pt-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setIsImportOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                disabled={!importForm.data.file || importForm.processing}
                            >
                                {importForm.processing ? 'Mengimpor...' : 'Mulai Impor'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Dialog Form */}
            <Dialog open={isFormOpen} onOpenChange={setIsFormOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>
                            {editingItem ? 'Ubah Ekstrakurikuler' : 'Tambah Ekstrakurikuler Baru'}
                        </DialogTitle>
                        <DialogDescription>
                            Kelola master jenis kegiatan ekstrakurikuler per unit pendidikan.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 *:min-w-0">
                            <div className="space-y-1">
                                <Label htmlFor="kode_ekskul">Kode Ekskul *</Label>
                                <Input
                                    id="kode_ekskul"
                                    placeholder="Contoh: PRM-SD"
                                    value={data.kode_ekskul}
                                    onChange={(e) => setData('kode_ekskul', e.target.value.toUpperCase())}
                                />
                                {errors.kode_ekskul && (
                                    <p className="text-xs text-destructive">{errors.kode_ekskul}</p>
                                )}
                            </div>

                            <div className="space-y-1">
                                <Label htmlFor="unit_id">Unit Pendidikan *</Label>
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
                                                {u.kode_unit} - {u.nama_unit}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {errors.unit_id && <p className="text-xs text-destructive">{errors.unit_id}</p>}
                            </div>
                        </div>

                        <div className="space-y-1">
                            <Label htmlFor="nama_ekskul">Nama Ekstrakurikuler *</Label>
                            <Input
                                id="nama_ekskul"
                                placeholder="Contoh: Pramuka Penggalang"
                                value={data.nama_ekskul}
                                onChange={(e) => setData('nama_ekskul', e.target.value)}
                            />
                            {errors.nama_ekskul && (
                                <p className="text-xs text-destructive">{errors.nama_ekskul}</p>
                            )}
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 *:min-w-0">
                            <div className="space-y-1">
                                <Label htmlFor="kategori">Kategori *</Label>
                                <Select
                                    value={data.kategori}
                                    onValueChange={(val: Ekstrakurikuler['kategori']) => setData('kategori', val)}
                                >
                                    <SelectTrigger id="kategori">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="wajib">Wajib</SelectItem>
                                        <SelectItem value="pilihan">Pilihan</SelectItem>
                                        <SelectItem value="olahraga">Olahraga</SelectItem>
                                        <SelectItem value="seni_budaya">Seni & Budaya</SelectItem>
                                        <SelectItem value="akademik_ilmiah">Akademik & Ilmiah</SelectItem>
                                        <SelectItem value="keagamaan">Keagamaan</SelectItem>
                                        <SelectItem value="lainnya">Lainnya</SelectItem>
                                    </SelectContent>
                                </Select>
                                {errors.kategori && (
                                    <p className="text-xs text-destructive">{errors.kategori}</p>
                                )}
                            </div>

                            <div className="space-y-1">
                                <Label htmlFor="kuota_default">Kuota Default</Label>
                                <Input
                                    id="kuota_default"
                                    type="number"
                                    min={1}
                                    max={500}
                                    placeholder="Opsional (misal: 30)"
                                    value={data.kuota_default}
                                    onChange={(e) => setData('kuota_default', e.target.value === '' ? '' : parseInt(e.target.value, 10))}
                                />
                                {errors.kuota_default && (
                                    <p className="text-xs text-destructive">{errors.kuota_default}</p>
                                )}
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 *:min-w-0">
                            <div className="space-y-1">
                                <Label htmlFor="is_aktif">Status *</Label>
                                <Select
                                    value={data.is_aktif ? '1' : '0'}
                                    onValueChange={(val) => setData('is_aktif', val === '1')}
                                >
                                    <SelectTrigger id="is_aktif">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="1">Aktif</SelectItem>
                                        <SelectItem value="0">Non-aktif</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="space-y-1">
                                <Label htmlFor="deskripsi">Deskripsi</Label>
                                <Input
                                    id="deskripsi"
                                    placeholder="Keterangan singkat kegiatan"
                                    value={data.deskripsi}
                                    onChange={(e) => setData('deskripsi', e.target.value)}
                                />
                                {errors.deskripsi && (
                                    <p className="text-xs text-destructive">{errors.deskripsi}</p>
                                )}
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

            {/* Delete Alert Dialog */}
            <AlertDialog open={!!deletingItem} onOpenChange={() => setDeletingItem(null)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Hapus Ekstrakurikuler?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Tindakan ini akan menghapus master ekstrakurikuler{' '}
                            <span className="font-semibold text-foreground">
                                {deletingItem?.nama_ekskul}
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
