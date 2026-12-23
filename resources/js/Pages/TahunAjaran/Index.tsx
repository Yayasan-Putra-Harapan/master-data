import { useState, useEffect, useRef } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { Kurikulum, PaginatedData, TahunAjaran, Unit } from '@/types';
import { formatTanggalIndonesia, toDateInputValue } from '@/lib/utils';
import Pagination from '@/Components/Pagination';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Badge } from '@/Components/ui/badge';
import StatusBadge from '@/Components/StatusBadge';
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
import { Plus, Search, Edit2, Trash2, CalendarDays, CheckCircle2, BookOpenCheck } from 'lucide-react';

interface UnitOption {
    id: number;
    kode_unit: string;
    nama_unit: string;
    jenjang: Unit['jenjang'];
}

interface KurikulumOption {
    id: number;
    kode_kurikulum: string;
    nama_kurikulum: string;
    is_aktif: boolean;
}

interface Props {
    tahunAjaran: PaginatedData<TahunAjaran>;
    kurikulumList: KurikulumOption[];
    units: UnitOption[];
    filters: {
        search?: string;
        semester?: string;
        is_aktif?: string;
    };
}

export default function TahunAjaranIndex({ tahunAjaran, kurikulumList, units, filters }: Props) {
    const [search, setSearch] = useState(filters.search || '');
    const [semesterFilter, setSemesterFilter] = useState(filters.semester || 'all');
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [showUnitOverrides, setShowUnitOverrides] = useState(false);
    const [editingItem, setEditingItem] = useState<TahunAjaran | null>(null);
    const [deletingItem, setDeletingItem] = useState<TahunAjaran | null>(null);

    const isInitialSearch = useRef(true);

    useEffect(() => {
        if (isInitialSearch.current) {
            isInitialSearch.current = false;
            return;
        }

        const timer = setTimeout(() => {
            router.get(
                route('tahun-ajaran.index'),
                {
                    search: search || undefined,
                    semester: semesterFilter !== 'all' ? semesterFilter : undefined,
                },
                { preserveState: true, preserveScroll: true, replace: true }
            );
        }, 300);

        return () => clearTimeout(timer);
    }, [search]);

    const { data, setData, post, put, processing, errors, reset, clearErrors, transform } = useForm({
        kode: '',
        nama: '',
        semester: 'ganjil' as TahunAjaran['semester'],
        tanggal_mulai: '',
        tanggal_selesai: '',
        is_aktif: false,
        kurikulum_id: '' as string,
        unit_kurikulum: {} as Record<string, string>,
    });

    const handleSemesterChange = (val: string) => {
        setSemesterFilter(val);
        router.get(
            route('tahun-ajaran.index'),
            {
                search: search || undefined,
                semester: val !== 'all' ? val : undefined,
            },
            { preserveState: true, replace: true }
        );
    };

    const openCreateModal = () => {
        setEditingItem(null);
        setShowUnitOverrides(false);
        reset();
        clearErrors();
        setIsFormOpen(true);
    };

    const openEditModal = (item: TahunAjaran) => {
        setEditingItem(item);
        clearErrors();
        const overridesMap: Record<string, string> = {};
        if (item.unit_kurikulum && item.unit_kurikulum.length > 0) {
            item.unit_kurikulum.forEach((uk) => {
                overridesMap[uk.unit_id.toString()] = uk.kurikulum_id.toString();
            });
        }
        setShowUnitOverrides(Object.keys(overridesMap).length > 0);
        setData({
            kode: item.kode,
            nama: item.nama,
            semester: item.semester,
            tanggal_mulai: toDateInputValue(item.tanggal_mulai),
            tanggal_selesai: toDateInputValue(item.tanggal_selesai),
            is_aktif: item.is_aktif,
            kurikulum_id: item.kurikulum_id ? item.kurikulum_id.toString() : '',
            unit_kurikulum: overridesMap,
        });
        setIsFormOpen(true);
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        transform((current) => ({
            kode: current.kode,
            nama: current.nama,
            semester: current.semester,
            tanggal_mulai: current.tanggal_mulai,
            tanggal_selesai: current.tanggal_selesai,
            is_aktif: current.is_aktif,
            kurikulum_id: current.kurikulum_id ? parseInt(current.kurikulum_id, 10) : null,
            unit_kurikulum: Object.entries(current.unit_kurikulum)
                .filter(([, kurId]) => kurId !== '' && kurId !== 'default')
                .map(([unitId, kurId]) => ({
                    unit_id: parseInt(unitId, 10),
                    kurikulum_id: parseInt(kurId, 10),
                })),
        }));

        if (editingItem) {
            put(route('tahun-ajaran.update', editingItem.id), {
                onSuccess: () => setIsFormOpen(false),
            });
        } else {
            post(route('tahun-ajaran.store'), {
                onSuccess: () => {
                    setIsFormOpen(false);
                    reset();
                },
            });
        }
    };

    const handleDelete = () => {
        if (!deletingItem) return;
        router.delete(route('tahun-ajaran.destroy', deletingItem.id), {
            onSuccess: () => setDeletingItem(null),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center gap-2">
                    <CalendarDays className="h-5 w-5 text-muted-foreground" />
                    <h2 className="text-lg font-semibold tracking-tight text-foreground">
                        Master Data Tahun Ajaran
                    </h2>
                </div>
            }
        >
            <Head title="Master Data Tahun Ajaran" />

            <div className="space-y-6">
                <Card className="shadow-xs">
                    <CardHeader className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <CardTitle className="text-base font-semibold">
                                Periode Kalender Akademik
                            </CardTitle>
                            <p className="text-xs text-muted-foreground">
                                Mengatur siklus semester dan periode tahun akademik seluruh unit yayasan
                            </p>
                        </div>
                        <Button onClick={openCreateModal} size="sm" className="gap-2">
                            <Plus className="h-4 w-4" /> Tambah Tahun Ajaran
                        </Button>
                    </CardHeader>

                    <CardContent className="space-y-4">
                        {/* Filters */}
                        <div className="flex flex-col sm:flex-row sm:flex-wrap gap-3">
                            <div className="relative flex-1 min-w-0 sm:min-w-[220px]">
                                <Search className="absolute left-3 top-2.5 h-4 w-4 text-muted-foreground" />
                                <Input
                                    placeholder="Cari kode atau nama tahun ajaran..."
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    className="pl-9"
                                />
                            </div>
                            <div className="w-full sm:w-48">
                                <Select value={semesterFilter} onValueChange={handleSemesterChange}>
                                    <SelectTrigger>
                                        <SelectValue placeholder="Pilih Semester" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Semua Semester</SelectItem>
                                        <SelectItem value="ganjil">Ganjil</SelectItem>
                                        <SelectItem value="genap">Genap</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        {/* Table */}
                        <div className="rounded-md border overflow-hidden">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="w-40">Kode</TableHead>
                                        <TableHead>Nama Periode</TableHead>
                                        <TableHead>Semester</TableHead>
                                        <TableHead>Kurikulum</TableHead>
                                        <TableHead>Rentang Tanggal</TableHead>
                                        <TableHead className="text-center">Jumlah Kelas</TableHead>
                                        <TableHead>Status Aktif</TableHead>
                                        <TableHead className="text-right">Aksi</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {tahunAjaran.data.length === 0 ? (
                                        <TableRow>
                                            <TableCell colSpan={8} className="h-24 text-center text-muted-foreground">
                                                Tidak ada data tahun ajaran ditemukan.
                                            </TableCell>
                                        </TableRow>
                                    ) : (
                                        tahunAjaran.data.map((item) => (
                                            <TableRow key={item.id}>
                                                <TableCell className="font-mono font-medium text-xs">
                                                    {item.kode}
                                                </TableCell>
                                                <TableCell className="font-medium">
                                                    {item.nama}
                                                </TableCell>
                                                <TableCell className="capitalize">
                                                    <Badge variant="outline">{item.semester}</Badge>
                                                </TableCell>
                                                <TableCell className="text-xs">
                                                    {item.kurikulum ? (
                                                        <div className="space-y-0.5">
                                                            <Badge variant="secondary" className="font-mono text-[11px]">
                                                                {item.kurikulum.kode_kurikulum}
                                                            </Badge>
                                                            {item.unit_kurikulum && item.unit_kurikulum.length > 0 && (
                                                                <div className="text-[11px] text-amber-600 dark:text-amber-400">
                                                                    +{item.unit_kurikulum.length} pengecualian unit
                                                                </div>
                                                            )}
                                                        </div>
                                                    ) : (
                                                        <span className="text-muted-foreground">-</span>
                                                    )}
                                                </TableCell>
                                                <TableCell className="text-xs text-muted-foreground whitespace-nowrap">
                                                    {formatTanggalIndonesia(item.tanggal_mulai)} s/d {formatTanggalIndonesia(item.tanggal_selesai)}
                                                </TableCell>
                                                <TableCell className="text-center font-medium">
                                                    {item.kelas_count ?? 0}
                                                </TableCell>
                                                <TableCell>
                                                    <StatusBadge
                                                        status={item.is_aktif}
                                                        label={item.is_aktif ? 'Aktif' : 'Tidak Aktif'}
                                                        icon={item.is_aktif ? <CheckCircle2 className="h-3 w-3" /> : undefined}
                                                    />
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
                            links={tahunAjaran.links}
                            from={tahunAjaran.from}
                            to={tahunAjaran.to}
                            total={tahunAjaran.total}
                        />
                    </CardContent>
                </Card>
            </div>

            {/* Dialog Form */}
            <Dialog open={isFormOpen} onOpenChange={setIsFormOpen}>
                <DialogContent className="sm:max-w-lg max-h-[90vh] overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle>
                            {editingItem ? 'Ubah Tahun Ajaran' : 'Tambah Tahun Ajaran Baru'}
                        </DialogTitle>
                        <DialogDescription>
                            Tahun ajaran aktif hanya boleh satu periode pada satu waktu.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div className="space-y-1">
                            <Label htmlFor="kode">Kode Tahun Ajaran *</Label>
                            <Input
                                id="kode"
                                placeholder="Contoh: TA-2025/2026-GANJIL"
                                value={data.kode}
                                onChange={(e) => setData('kode', e.target.value.toUpperCase())}
                            />
                            {errors.kode && <p className="text-xs text-destructive">{errors.kode}</p>}
                        </div>

                        <div className="space-y-1">
                            <Label htmlFor="nama">Nama Tahun Ajaran *</Label>
                            <Input
                                id="nama"
                                placeholder="Contoh: Tahun Ajaran 2025/2026 Semester Ganjil"
                                value={data.nama}
                                onChange={(e) => setData('nama', e.target.value)}
                            />
                            {errors.nama && <p className="text-xs text-destructive">{errors.nama}</p>}
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 *:min-w-0">
                            <div className="space-y-1">
                                <Label htmlFor="semester">Semester *</Label>
                                <Select
                                    value={data.semester}
                                    onValueChange={(val: TahunAjaran['semester']) => setData('semester', val)}
                                >
                                    <SelectTrigger id="semester">
                                        <SelectValue placeholder="Pilih Semester" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="ganjil">Ganjil</SelectItem>
                                        <SelectItem value="genap">Genap</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="space-y-1">
                                <Label htmlFor="is_aktif">Status Aktif</Label>
                                <Select
                                    value={data.is_aktif ? '1' : '0'}
                                    onValueChange={(val) => setData('is_aktif', val === '1')}
                                >
                                    <SelectTrigger id="is_aktif">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="1">Aktif (Utama)</SelectItem>
                                        <SelectItem value="0">Tidak Aktif</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 *:min-w-0">
                            <div className="space-y-1">
                                <Label htmlFor="tanggal_mulai">Tanggal Mulai *</Label>
                                <Input
                                    id="tanggal_mulai"
                                    type="date"
                                    value={data.tanggal_mulai}
                                    onChange={(e) => setData('tanggal_mulai', e.target.value)}
                                />
                                {errors.tanggal_mulai && (
                                    <p className="text-xs text-destructive">{errors.tanggal_mulai}</p>
                                )}
                            </div>

                            <div className="space-y-1">
                                <Label htmlFor="tanggal_selesai">Tanggal Selesai *</Label>
                                <Input
                                    id="tanggal_selesai"
                                    type="date"
                                    value={data.tanggal_selesai}
                                    onChange={(e) => setData('tanggal_selesai', e.target.value)}
                                />
                                {errors.tanggal_selesai && (
                                    <p className="text-xs text-destructive">{errors.tanggal_selesai}</p>
                                )}
                            </div>
                        </div>

                        <div className="space-y-2 rounded-md border p-3 bg-muted/20">
                            <div className="flex items-center justify-between gap-2">
                                <Label htmlFor="ta-kurikulum" className="flex items-center gap-1.5 text-xs font-semibold">
                                    <BookOpenCheck className="h-3.5 w-3.5 text-primary" />
                                    Kurikulum Default Tahun Ajaran
                                </Label>
                            </div>
                            <Select
                                value={data.kurikulum_id || 'none'}
                                onValueChange={(val) => setData('kurikulum_id', val === 'none' ? '' : val)}
                            >
                                <SelectTrigger id="ta-kurikulum">
                                    <SelectValue placeholder="Pilih Kurikulum Default" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none">Belum ditentukan (semua mapel)</SelectItem>
                                    {kurikulumList.map((k) => (
                                        <SelectItem key={k.id} value={k.id.toString()}>
                                            {k.kode_kurikulum} — {k.nama_kurikulum}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {errors.kurikulum_id && (
                                <p className="text-xs text-destructive">{errors.kurikulum_id}</p>
                            )}

                            <div className="pt-1">
                                <button
                                    type="button"
                                    className="text-xs font-medium text-primary hover:underline"
                                    onClick={() => setShowUnitOverrides((prev) => !prev)}
                                >
                                    {showUnitOverrides
                                        ? 'Sembunyikan Pengecualian Kurikulum per Unit'
                                        : 'Atur Kurikulum Khusus per Unit (Opsional)'}
                                </button>
                            </div>

                            {showUnitOverrides && (
                                <div className="space-y-2 pt-2 border-t">
                                    <p className="text-[11px] text-muted-foreground">
                                        Biarkan pada &ldquo;Ikuti Default TA&rdquo; jika unit menggunakan kurikulum bawaan di atas.
                                    </p>
                                    <div className="space-y-2 max-h-44 overflow-y-auto pr-1">
                                        {units.map((u) => (
                                            <div key={u.id} className="grid grid-cols-12 items-center gap-2 text-xs">
                                                <span className="col-span-5 font-medium truncate">
                                                    {u.kode_unit} — {u.nama_unit}
                                                </span>
                                                <div className="col-span-7">
                                                    <Select
                                                        value={data.unit_kurikulum[u.id.toString()] || 'default'}
                                                        onValueChange={(val) =>
                                                            setData((prev) => ({
                                                                ...prev,
                                                                unit_kurikulum: {
                                                                    ...prev.unit_kurikulum,
                                                                    [u.id.toString()]: val,
                                                                },
                                                            }))
                                                        }
                                                    >
                                                        <SelectTrigger className="h-8 text-xs">
                                                            <SelectValue />
                                                        </SelectTrigger>
                                                        <SelectContent>
                                                            <SelectItem value="default">Ikuti Default TA</SelectItem>
                                                            {kurikulumList.map((k) => (
                                                                <SelectItem key={k.id} value={k.id.toString()}>
                                                                    {k.kode_kurikulum} — {k.nama_kurikulum}
                                                                </SelectItem>
                                                            ))}
                                                        </SelectContent>
                                                    </Select>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}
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
                        <AlertDialogTitle>Hapus Tahun Ajaran?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Tindakan ini akan menghapus periode{' '}
                            <span className="font-semibold text-foreground">
                                {deletingItem?.nama}
                            </span>
                            . Pastikan tidak ada data kelas yang sedang aktif bergantung pada tahun ajaran ini.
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
