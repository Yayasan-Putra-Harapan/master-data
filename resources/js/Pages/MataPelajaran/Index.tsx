import { useState, useEffect, useRef } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { Kurikulum, MataPelajaran, PaginatedData } from '@/types';
import Pagination from '@/Components/Pagination';
import CsvImportModal from '@/Components/CsvImportModal';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Badge } from '@/Components/ui/badge';
import { Checkbox } from '@/Components/ui/checkbox';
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
    BookOpen,
    Download,
    Upload,
} from 'lucide-react';

interface Props {
    mataPelajaran: PaginatedData<MataPelajaran>;
    units: { id: number; kode_unit: string; nama_unit: string }[];
    kurikulumList: Pick<Kurikulum, 'id' | 'kode_kurikulum' | 'nama_kurikulum' | 'is_aktif'>[];
    filters: {
        search?: string;
        unit_id?: string;
        kelompok?: string;
        kurikulum_id?: string;
        per_page?: string;
    };
}

export default function MataPelajaranIndex({ mataPelajaran, units, kurikulumList, filters }: Props) {
    const [search, setSearch] = useState(filters.search || '');
    const [unitFilter, setUnitFilter] = useState(filters.unit_id || 'all');
    const [kelompokFilter, setKelompokFilter] = useState(filters.kelompok || 'all');
    const [kurikulumFilter, setKurikulumFilter] = useState(filters.kurikulum_id || 'all');
    const [perPage, setPerPage] = useState(filters.per_page || '10');

    const [isFormOpen, setIsFormOpen] = useState(false);
    const [isImportOpen, setIsImportOpen] = useState(false);
    const [editingItem, setEditingItem] = useState<MataPelajaran | null>(null);
    const [deletingItem, setDeletingItem] = useState<MataPelajaran | null>(null);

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
        kode_mapel: '',
        nama_mapel: '',
        unit_id: units[0]?.id?.toString() || '',
        kelompok: 'wajib' as MataPelajaran['kelompok'],
        beban_jam: 2,
        keterangan: '',
        kurikulum_ids: [] as number[],
    });

    const applyFilter = (params: Record<string, string | undefined>) => {
        router.get(
            route('mata-pelajaran.index'),
            {
                search: search || undefined,
                unit_id: unitFilter !== 'all' ? unitFilter : undefined,
                kelompok: kelompokFilter !== 'all' ? kelompokFilter : undefined,
                kurikulum_id: kurikulumFilter !== 'all' ? kurikulumFilter : undefined,
                per_page: perPage !== '10' ? perPage : undefined,
                ...params,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const toggleKurikulum = (kurId: number, checked: boolean) => {
        setData((prev) => ({
            ...prev,
            kurikulum_ids: checked
                ? Array.from(new Set([...prev.kurikulum_ids, kurId]))
                : prev.kurikulum_ids.filter((id) => id !== kurId),
        }));
    };

    const openCreateModal = () => {
        setEditingItem(null);
        reset();
        clearErrors();
        setIsFormOpen(true);
    };

    const openEditModal = (item: MataPelajaran) => {
        setEditingItem(item);
        clearErrors();
        setData({
            kode_mapel: item.kode_mapel,
            nama_mapel: item.nama_mapel,
            unit_id: item.unit_id.toString(),
            kelompok: item.kelompok,
            beban_jam: item.beban_jam,
            keterangan: item.keterangan || '',
            kurikulum_ids: item.kurikulum ? item.kurikulum.map((k) => k.id) : [],
        });
        setIsFormOpen(true);
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (editingItem) {
            put(route('mata-pelajaran.update', editingItem.id), {
                onSuccess: () => setIsFormOpen(false),
            });
        } else {
            post(route('mata-pelajaran.store'), {
                onSuccess: () => {
                    setIsFormOpen(false);
                    reset();
                },
            });
        }
    };

    const handleDelete = () => {
        if (!deletingItem) return;
        router.delete(route('mata-pelajaran.destroy', deletingItem.id), {
            onSuccess: () => setDeletingItem(null),
        });
    };

    const handleExport = () => {
        const queryParams = new URLSearchParams();
        if (search) queryParams.append('search', search);
        if (unitFilter !== 'all') queryParams.append('unit_id', unitFilter);
        if (kelompokFilter !== 'all') queryParams.append('kelompok', kelompokFilter);
        if (kurikulumFilter !== 'all') queryParams.append('kurikulum_id', kurikulumFilter);

        window.location.href = `${route('mata-pelajaran.export')}?${queryParams.toString()}`;
    };

    const getKelompokBadge = (kelompok: MataPelajaran['kelompok']) => {
        switch (kelompok) {
            case 'wajib':
                return <Badge className="bg-blue-600 hover:bg-blue-700 text-white">Wajib</Badge>;
            case 'peminatan':
                return <Badge className="bg-purple-600 hover:bg-purple-700 text-white">Peminatan</Badge>;
            case 'muatan_lokal':
                return <Badge variant="outline">Muatan Lokal</Badge>;
            case 'ekstrakurikuler':
                return <Badge variant="secondary">Ekstrakurikuler</Badge>;
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center gap-2">
                    <BookOpen className="h-5 w-5 text-muted-foreground" />
                    <h2 className="text-lg font-semibold tracking-tight text-foreground">
                        Master Data Mata Pelajaran (Kurikulum)
                    </h2>
                </div>
            }
        >
            <Head title="Master Data Mata Pelajaran" />

            <div className="space-y-6">
                <Card className="shadow-xs">
                    <CardHeader className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <CardTitle className="text-base font-semibold">
                                Daftar Mata Pelajaran & Kurikulum
                            </CardTitle>
                            <p className="text-xs text-muted-foreground">
                                Standar kurikulum mata pelajaran per jenjang satuan pendidikan yayasan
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
                                <Plus className="h-4 w-4" /> Tambah Mata Pelajaran
                            </Button>
                        </div>
                    </CardHeader>

                    <CardContent className="space-y-4">
                        {/* Filters */}
                        <div className="flex flex-col sm:flex-row sm:flex-wrap gap-3">
                            <div className="relative flex-1 min-w-0 sm:min-w-[220px]">
                                <Search className="absolute left-3 top-2.5 h-4 w-4 text-muted-foreground" />
                                <Input
                                    placeholder="Cari kode atau nama mata pelajaran..."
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
                                    value={kelompokFilter}
                                    onValueChange={(val) => {
                                        setKelompokFilter(val);
                                        applyFilter({ kelompok: val !== 'all' ? val : undefined });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Kelompok Mapel" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Semua Kelompok</SelectItem>
                                        <SelectItem value="wajib">Wajib</SelectItem>
                                        <SelectItem value="peminatan">Peminatan</SelectItem>
                                        <SelectItem value="muatan_lokal">Muatan Lokal</SelectItem>
                                        <SelectItem value="ekstrakurikuler">Ekstrakurikuler</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="w-full sm:w-44">
                                <Select
                                    value={kurikulumFilter}
                                    onValueChange={(val) => {
                                        setKurikulumFilter(val);
                                        applyFilter({ kurikulum_id: val !== 'all' ? val : undefined });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Filter Kurikulum" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Semua Kurikulum</SelectItem>
                                        {kurikulumList.map((k) => (
                                            <SelectItem key={k.id} value={k.id.toString()}>
                                                {k.kode_kurikulum}
                                            </SelectItem>
                                        ))}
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
                                        <TableHead>Nama Mata Pelajaran</TableHead>
                                        <TableHead>Unit</TableHead>
                                        <TableHead>Kelompok</TableHead>
                                        <TableHead className="text-center">Beban Jam</TableHead>
                                        <TableHead>Kurikulum</TableHead>
                                        <TableHead>Keterangan</TableHead>
                                        <TableHead className="text-right">Aksi</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {mataPelajaran.data.length === 0 ? (
                                        <TableRow>
                                            <TableCell colSpan={8} className="h-24 text-center text-muted-foreground">
                                                Tidak ada data mata pelajaran ditemukan.
                                            </TableCell>
                                        </TableRow>
                                    ) : (
                                        mataPelajaran.data.map((item) => (
                                            <TableRow key={item.id}>
                                                <TableCell className="font-mono font-medium text-xs">
                                                    {item.kode_mapel}
                                                </TableCell>
                                                <TableCell className="font-medium">
                                                    {item.nama_mapel}
                                                </TableCell>
                                                <TableCell>
                                                    <Badge variant="outline">
                                                        {item.unit?.kode_unit}
                                                    </Badge>
                                                </TableCell>
                                                <TableCell>{getKelompokBadge(item.kelompok)}</TableCell>
                                                <TableCell className="text-center font-medium">
                                                    {item.beban_jam} JP / Minggu
                                                </TableCell>
                                                <TableCell>
                                                    <div className="flex flex-wrap gap-1">
                                                        {item.kurikulum && item.kurikulum.length > 0 ? (
                                                            item.kurikulum.map((k) => (
                                                                <Badge key={k.id} variant="secondary" className="font-mono text-[10px]">
                                                                    {k.kode_kurikulum}
                                                                </Badge>
                                                            ))
                                                        ) : (
                                                            <span className="text-xs text-muted-foreground">-</span>
                                                        )}
                                                    </div>
                                                </TableCell>
                                                <TableCell className="text-xs text-muted-foreground">
                                                    {item.keterangan || '-'}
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
                            links={mataPelajaran.links}
                            from={mataPelajaran.from}
                            to={mataPelajaran.to}
                            total={mataPelajaran.total}
                        />
                    </CardContent>
                </Card>
            </div>

            {/* Import Dialog */}
            <CsvImportModal
                open={isImportOpen}
                onOpenChange={setIsImportOpen}
                title="Impor Mata Pelajaran (Masal)"
                description="Unggah berkas CSV mata pelajaran sesuai template."
                templateUrl={route('mata-pelajaran.template')}
                previewUrl={route('mata-pelajaran.import.preview')}
                importUrl={route('mata-pelajaran.import')}
            />

            {/* Dialog Form */}
            <Dialog open={isFormOpen} onOpenChange={setIsFormOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>
                            {editingItem ? 'Ubah Mata Pelajaran' : 'Tambah Mata Pelajaran Baru'}
                        </DialogTitle>
                        <DialogDescription>
                            Tentukan kode kurikulum dan beban jam pelajaran per minggu.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 *:min-w-0">
                            <div className="space-y-1">
                                <Label htmlFor="kode_mapel">Kode Mapel *</Label>
                                <Input
                                    id="kode_mapel"
                                    placeholder="Contoh: MAT-SD"
                                    value={data.kode_mapel}
                                    onChange={(e) => setData('kode_mapel', e.target.value.toUpperCase())}
                                />
                                {errors.kode_mapel && (
                                    <p className="text-xs text-destructive">{errors.kode_mapel}</p>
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
                            <Label htmlFor="nama_mapel">Nama Mata Pelajaran *</Label>
                            <Input
                                id="nama_mapel"
                                placeholder="Contoh: Matematika Dasar"
                                value={data.nama_mapel}
                                onChange={(e) => setData('nama_mapel', e.target.value)}
                            />
                            {errors.nama_mapel && (
                                <p className="text-xs text-destructive">{errors.nama_mapel}</p>
                            )}
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 *:min-w-0">
                            <div className="space-y-1">
                                <Label htmlFor="kelompok">Kelompok Mapel *</Label>
                                <Select
                                    value={data.kelompok}
                                    onValueChange={(val: MataPelajaran['kelompok']) => setData('kelompok', val)}
                                >
                                    <SelectTrigger id="kelompok">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="wajib">Wajib</SelectItem>
                                        <SelectItem value="peminatan">Peminatan</SelectItem>
                                        <SelectItem value="muatan_lokal">Muatan Lokal</SelectItem>
                                        <SelectItem value="ekstrakurikuler">Ekstrakurikuler</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="space-y-1">
                                <Label htmlFor="beban_jam">Beban Jam (JP) *</Label>
                                <Input
                                    id="beban_jam"
                                    type="number"
                                    min={1}
                                    max={10}
                                    value={data.beban_jam}
                                    onChange={(e) => setData('beban_jam', parseInt(e.target.value) || 2)}
                                />
                            </div>
                        </div>

                        <div className="space-y-1">
                            <Label htmlFor="keterangan">Keterangan / Silabus</Label>
                            <Input
                                id="keterangan"
                                placeholder="Contoh: Kurikulum Merdeka"
                                value={data.keterangan}
                                onChange={(e) => setData('keterangan', e.target.value)}
                            />
                        </div>

                        {kurikulumList.length > 0 && (
                            <div className="space-y-2">
                                <Label>Termasuk dalam Kurikulum</Label>
                                <div className="relative rounded-md border p-2.5 max-h-32 overflow-y-auto overflow-x-hidden space-y-1.5 bg-muted/20">
                                    {kurikulumList.map((k) => {
                                        const checked = data.kurikulum_ids.includes(k.id);
                                        return (
                                            <label
                                                key={k.id}
                                                className="relative flex items-center gap-2 text-xs cursor-pointer select-none overflow-hidden"
                                            >
                                                <Checkbox
                                                    checked={checked}
                                                    onCheckedChange={(val) => toggleKurikulum(k.id, val === true)}
                                                />
                                                <span className="font-mono text-[11px] text-muted-foreground">
                                                    {k.kode_kurikulum}
                                                </span>
                                                <span className="font-medium text-foreground">
                                                    {k.nama_kurikulum}
                                                </span>
                                            </label>
                                        );
                                    })}
                                </div>
                            </div>
                        )}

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
                        <AlertDialogTitle>Hapus Mata Pelajaran?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Tindakan ini akan menghapus mata pelajaran{' '}
                            <span className="font-semibold text-foreground">
                                {deletingItem?.nama_mapel}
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
