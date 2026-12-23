import { useState, useEffect, useRef, useMemo } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { Ekstrakurikuler, HariJadwal, PaginatedData } from '@/types';
import Pagination from '@/Components/Pagination';
import CsvImportModal from '@/Components/CsvImportModal';
import StatusBadge from '@/Components/StatusBadge';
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
    Trophy,
    Download,
    Upload,
} from 'lucide-react';

interface KurikulumOption {
    id: number;
    kode_kurikulum: string;
    nama_kurikulum: string;
    is_aktif: boolean;
}

interface PembinaOption {
    id: number;
    nip?: string | null;
    nama: string;
    unit_id: number;
    role: string;
}

interface RuangOption {
    id: number;
    kode_ruang: string;
    nama_ruang: string;
    kapasitas: number;
    bangunan?: {
        id: number;
        unit_id: number;
        nama_bangunan: string;
    } | null;
}

interface Props {
    ekstrakurikuler: PaginatedData<Ekstrakurikuler>;
    units: { id: number; kode_unit: string; nama_unit: string }[];
    kurikulumList: KurikulumOption[];
    pembinaList: PembinaOption[];
    ruangList: RuangOption[];
    hariOptions: Record<string, string>;
    filters: {
        search?: string;
        unit_id?: string;
        kurikulum_id?: string;
        pembina_id?: string;
        hari?: string;
        kategori?: string;
        is_aktif?: string;
        per_page?: string;
    };
}

export default function EkstrakurikulerIndex({
    ekstrakurikuler,
    units,
    kurikulumList = [],
    pembinaList = [],
    ruangList = [],
    hariOptions = {},
    filters,
}: Props) {
    const [search, setSearch] = useState(filters.search || '');
    const [unitFilter, setUnitFilter] = useState(filters.unit_id || 'all');
    const [kurikulumFilter, setKurikulumFilter] = useState(filters.kurikulum_id || 'all');
    const [hariFilter, setHariFilter] = useState(filters.hari || 'all');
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

    const { data, setData, post, put, processing, errors, reset, clearErrors, transform } = useForm({
        kode_ekskul: '',
        nama_ekskul: '',
        unit_id: units[0]?.id?.toString() || '',
        kurikulum_ids: [] as number[],
        wajib_kurikulum_ids: [] as number[],
        pembina_id: '',
        ruang_id: '',
        hari: '' as HariJadwal | '',
        jam_mulai: '',
        jam_selesai: '',
        lokasi: '',
        kategori: 'pilihan' as Ekstrakurikuler['kategori'],
        kuota_default: '' as string | number,
        is_aktif: true,
        deskripsi: '',
    });

    const formPembinaOptions = useMemo(() => {
        if (!data.unit_id) return [];
        return pembinaList.filter((p) => p.unit_id.toString() === data.unit_id);
    }, [pembinaList, data.unit_id]);

    const formRuangOptions = useMemo(() => {
        if (!data.unit_id) return [];
        return ruangList.filter((r) => r.bangunan?.unit_id?.toString() === data.unit_id);
    }, [ruangList, data.unit_id]);

    const applyFilter = (params: Record<string, string | undefined>) => {
        router.get(
            route('ekstrakurikuler.index'),
            {
                search: search || undefined,
                unit_id: unitFilter !== 'all' ? unitFilter : undefined,
                kurikulum_id: kurikulumFilter !== 'all' ? kurikulumFilter : undefined,
                hari: hariFilter !== 'all' ? hariFilter : undefined,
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
            kurikulum_ids: [],
            wajib_kurikulum_ids: [],
            pembina_id: '',
            ruang_id: '',
            hari: '',
            jam_mulai: '',
            jam_selesai: '',
            lokasi: '',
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
            kurikulum_ids: item.kurikulum ? item.kurikulum.map((k) => k.id) : [],
            wajib_kurikulum_ids: item.kurikulum
                ? item.kurikulum.filter((k) => k.pivot?.is_wajib).map((k) => k.id)
                : [],
            pembina_id: item.pembina_id ? item.pembina_id.toString() : '',
            ruang_id: item.ruang_id ? item.ruang_id.toString() : '',
            hari: item.hari || '',
            jam_mulai: item.jam_mulai ? item.jam_mulai.substring(0, 5) : '',
            jam_selesai: item.jam_selesai ? item.jam_selesai.substring(0, 5) : '',
            lokasi: item.lokasi || '',
            kategori: item.kategori,
            kuota_default: item.kuota_default ?? '',
            is_aktif: item.is_aktif,
            deskripsi: item.deskripsi || '',
        });
        setIsFormOpen(true);
    };

    const toggleKurikulumSelection = (kurId: number, checked: boolean) => {
        setData((prev) => {
            const nextKurIds = checked
                ? Array.from(new Set([...prev.kurikulum_ids, kurId]))
                : prev.kurikulum_ids.filter((id) => id !== kurId);
            const nextWajibIds = checked
                ? prev.kategori === 'wajib'
                    ? Array.from(new Set([...prev.wajib_kurikulum_ids, kurId]))
                    : prev.wajib_kurikulum_ids
                : prev.wajib_kurikulum_ids.filter((id) => id !== kurId);

            return {
                ...prev,
                kurikulum_ids: nextKurIds,
                wajib_kurikulum_ids: nextWajibIds,
            };
        });
    };

    const toggleKurikulumWajib = (kurId: number) => {
        setData((prev) => ({
            ...prev,
            wajib_kurikulum_ids: prev.wajib_kurikulum_ids.includes(kurId)
                ? prev.wajib_kurikulum_ids.filter((id) => id !== kurId)
                : [...prev.wajib_kurikulum_ids, kurId],
        }));
    };

    const handleFormUnitChange = (newUnitId: string) => {
        const keepPembina = pembinaList.some(
            (p) => p.id.toString() === data.pembina_id && p.unit_id.toString() === newUnitId
        );
        const keepRuang = ruangList.some(
            (r) => r.id.toString() === data.ruang_id && r.bangunan?.unit_id?.toString() === newUnitId
        );
        setData((prev) => ({
            ...prev,
            unit_id: newUnitId,
            pembina_id: keepPembina ? prev.pembina_id : '',
            ruang_id: keepRuang ? prev.ruang_id : '',
        }));
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        transform((current) => ({
            ...current,
            pembina_id: current.pembina_id || null,
            ruang_id: current.ruang_id || null,
            hari: current.hari || null,
            jam_mulai: current.jam_mulai || null,
            jam_selesai: current.jam_selesai || null,
            lokasi: current.lokasi || null,
        }));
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
        if (kurikulumFilter !== 'all') queryParams.append('kurikulum_id', kurikulumFilter);
        if (hariFilter !== 'all') queryParams.append('hari', hariFilter);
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

                            <div className="w-full sm:w-48">
                                <Select
                                    value={kurikulumFilter}
                                    onValueChange={(val) => {
                                        setKurikulumFilter(val);
                                        applyFilter({ kurikulum_id: val !== 'all' ? val : undefined });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Semua Kurikulum" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Semua Kurikulum</SelectItem>
                                        {kurikulumList.map((kur) => (
                                            <SelectItem key={kur.id} value={kur.id.toString()}>
                                                {kur.kode_kurikulum} — {kur.nama_kurikulum}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="w-full sm:w-36">
                                <Select
                                    value={hariFilter}
                                    onValueChange={(val) => {
                                        setHariFilter(val);
                                        applyFilter({ hari: val !== 'all' ? val : undefined });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Hari" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Semua Hari</SelectItem>
                                        {Object.entries(hariOptions).map(([val, label]) => (
                                            <SelectItem key={val} value={val}>
                                                {label}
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
                                        <TableHead>Unit &amp; Kurikulum</TableHead>
                                        <TableHead>Pembina</TableHead>
                                        <TableHead>Jadwal &amp; Lokasi</TableHead>
                                        <TableHead>Kategori</TableHead>
                                        <TableHead className="text-center">Kuota</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead className="text-right">Aksi</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {ekstrakurikuler.data.length === 0 ? (
                                        <TableRow>
                                            <TableCell colSpan={9} className="h-24 text-center text-muted-foreground">
                                                Tidak ada data ekstrakurikuler ditemukan.
                                            </TableCell>
                                        </TableRow>
                                    ) : (
                                        ekstrakurikuler.data.map((item) => (
                                            <TableRow key={item.id}>
                                                <TableCell className="font-mono font-medium text-xs">
                                                    {item.kode_ekskul}
                                                </TableCell>
                                                <TableCell>
                                                    <div className="font-medium">{item.nama_ekskul}</div>
                                                    {item.deskripsi && (
                                                        <div className="text-[11px] text-muted-foreground max-w-[220px] truncate">
                                                            {item.deskripsi}
                                                        </div>
                                                    )}
                                                </TableCell>
                                                <TableCell>
                                                    <div className="space-y-1">
                                                        <Badge variant="outline">
                                                            {item.unit?.kode_unit || `Unit #${item.unit_id}`}
                                                        </Badge>
                                                        {item.kurikulum && item.kurikulum.length > 0 && (
                                                            <div className="flex flex-wrap gap-1">
                                                                {item.kurikulum.map((kur) => (
                                                                    <Badge
                                                                        key={kur.id}
                                                                        variant={kur.pivot?.is_wajib ? 'default' : 'secondary'}
                                                                        className="text-[10px] px-1.5 py-0 font-mono"
                                                                        title={kur.pivot?.is_wajib ? 'Wajib di kurikulum ini' : 'Pilihan di kurikulum ini'}
                                                                    >
                                                                        {kur.kode_kurikulum}
                                                                        {kur.pivot?.is_wajib ? ' · Wajib' : ''}
                                                                    </Badge>
                                                                ))}
                                                            </div>
                                                        )}
                                                    </div>
                                                </TableCell>
                                                <TableCell className="text-xs">
                                                    {item.pembina ? (
                                                        <div>
                                                            <div className="font-medium text-foreground">{item.pembina.nama}</div>
                                                            {item.pembina.nip && (
                                                                <div className="text-[10px] font-mono text-muted-foreground">
                                                                    {item.pembina.nip}
                                                                </div>
                                                            )}
                                                        </div>
                                                    ) : (
                                                        <span className="text-muted-foreground">-</span>
                                                    )}
                                                </TableCell>
                                                <TableCell className="text-xs">
                                                    <div className="space-y-0.5">
                                                        {item.hari ? (
                                                            <div className="font-medium text-foreground">
                                                                {hariOptions[item.hari] || item.hari}
                                                                {item.jam_mulai && item.jam_selesai
                                                                    ? ` • ${item.jam_mulai.substring(0, 5)}–${item.jam_selesai.substring(0, 5)}`
                                                                    : ''}
                                                            </div>
                                                        ) : (
                                                            <span className="text-muted-foreground">Belum terjadwal</span>
                                                        )}
                                                        {(item.ruang || item.lokasi) && (
                                                            <div className="text-[11px] text-muted-foreground">
                                                                {[item.ruang?.nama_ruang, item.lokasi].filter(Boolean).join(' • ')}
                                                            </div>
                                                        )}
                                                    </div>
                                                </TableCell>
                                                <TableCell>{getKategoriBadge(item.kategori)}</TableCell>
                                                <TableCell className="text-center text-xs font-medium">
                                                    {item.kuota_default ? `${item.kuota_default} Siswa` : '-'}
                                                </TableCell>
                                                <TableCell>
                                                    <StatusBadge status={Boolean(item.is_aktif)} />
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
            <CsvImportModal
                open={isImportOpen}
                onOpenChange={setIsImportOpen}
                title="Impor Ekstrakurikuler (Masal)"
                description="Unggah berkas CSV data master ekstrakurikuler sesuai template."
                templateUrl={route('ekstrakurikuler.template')}
                previewUrl={route('ekstrakurikuler.import.preview')}
                importUrl={route('ekstrakurikuler.import')}
            />

            {/* Dialog Form */}
            <Dialog open={isFormOpen} onOpenChange={setIsFormOpen}>
                <DialogContent className="sm:max-w-lg max-h-[90vh] overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle>
                            {editingItem ? 'Ubah Ekstrakurikuler' : 'Tambah Ekstrakurikuler Baru'}
                        </DialogTitle>
                        <DialogDescription>
                            Kelola jenis kegiatan ekstrakurikuler beserta pembina, pemetaan kurikulum, dan jadwal pelaksanaannya.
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
                                    onValueChange={handleFormUnitChange}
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

                        <div className="space-y-1.5">
                            <Label>Berlaku pada Kurikulum & Sifat (SIA)</Label>
                            <div className="relative max-h-40 overflow-y-auto overflow-x-hidden rounded-md border p-2 space-y-1.5 bg-muted/20">
                                {kurikulumList.length === 0 ? (
                                    <p className="text-xs text-muted-foreground italic text-center py-2">
                                        Belum ada data kurikulum.
                                    </p>
                                ) : (
                                    kurikulumList.map((kur) => {
                                        const isSelected = data.kurikulum_ids.includes(kur.id);
                                        const isWajib = data.wajib_kurikulum_ids.includes(kur.id);
                                        return (
                                            <div
                                                key={kur.id}
                                                className="relative flex items-center justify-between gap-2 rounded px-2 py-1 text-xs hover:bg-muted/60 overflow-hidden"
                                            >
                                                <label className="relative flex flex-1 items-center gap-2 min-w-0 cursor-pointer select-none overflow-hidden">
                                                    <Checkbox
                                                        checked={isSelected}
                                                        onCheckedChange={(val) =>
                                                            toggleKurikulumSelection(kur.id, val === true)
                                                        }
                                                    />
                                                    <span className="font-mono text-[11px] text-muted-foreground shrink-0">
                                                        {kur.kode_kurikulum}
                                                    </span>
                                                    <span className="truncate font-medium text-foreground">
                                                        {kur.nama_kurikulum}
                                                    </span>
                                                </label>
                                                {isSelected && (
                                                    <Button
                                                        type="button"
                                                        variant={isWajib ? 'default' : 'outline'}
                                                        size="sm"
                                                        className="h-5 px-2 text-[10px] shrink-0"
                                                        onClick={() => toggleKurikulumWajib(kur.id)}
                                                    >
                                                        {isWajib ? 'Wajib' : 'Pilihan'}
                                                    </Button>
                                                )}
                                            </div>
                                        );
                                    })
                                )}
                            </div>
                            <p className="text-[11px] text-muted-foreground">
                                Klik badge Wajib/Pilihan untuk mengatur apakah siswa di SIA otomatis mengambil ekskul ini pada kurikulum terpilih.
                            </p>
                            {errors.kurikulum_ids && (
                                <p className="text-xs text-destructive">{errors.kurikulum_ids}</p>
                            )}
                        </div>

                        <div className="space-y-1">
                            <Label htmlFor="eks-pembina">Pembina / Pelatih</Label>
                            <Select
                                value={data.pembina_id || 'none'}
                                onValueChange={(val) => setData('pembina_id', val === 'none' ? '' : val)}
                            >
                                <SelectTrigger id="eks-pembina">
                                    <SelectValue placeholder="Pilih Pembina" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none">Belum Ditentukan</SelectItem>
                                    {formPembinaOptions.map((p) => (
                                        <SelectItem key={p.id} value={p.id.toString()}>
                                            {p.nama} ({p.role})
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {errors.pembina_id && (
                                <p className="text-xs text-destructive">{errors.pembina_id}</p>
                            )}
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 *:min-w-0">
                            <div className="space-y-1">
                                <Label htmlFor="eks-hari">Hari Kegiatan</Label>
                                <Select
                                    value={data.hari || 'none'}
                                    onValueChange={(val) => setData('hari', val === 'none' ? '' : (val as HariJadwal))}
                                >
                                    <SelectTrigger id="eks-hari">
                                        <SelectValue placeholder="Pilih Hari" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">Belum Terjadwal</SelectItem>
                                        {Object.entries(hariOptions).map(([val, label]) => (
                                            <SelectItem key={val} value={val}>
                                                {label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {errors.hari && <p className="text-xs text-destructive">{errors.hari}</p>}
                            </div>

                            <div className="space-y-1">
                                <Label htmlFor="eks-jam-mulai">Jam Mulai</Label>
                                <Input
                                    id="eks-jam-mulai"
                                    type="time"
                                    value={data.jam_mulai}
                                    onChange={(e) => setData('jam_mulai', e.target.value)}
                                />
                                {errors.jam_mulai && (
                                    <p className="text-xs text-destructive">{errors.jam_mulai}</p>
                                )}
                            </div>

                            <div className="space-y-1">
                                <Label htmlFor="eks-jam-selesai">Jam Selesai</Label>
                                <Input
                                    id="eks-jam-selesai"
                                    type="time"
                                    value={data.jam_selesai}
                                    onChange={(e) => setData('jam_selesai', e.target.value)}
                                />
                                {errors.jam_selesai && (
                                    <p className="text-xs text-destructive">{errors.jam_selesai}</p>
                                )}
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 *:min-w-0">
                            <div className="space-y-1">
                                <Label htmlFor="eks-ruang">Ruangan (Opsional)</Label>
                                <Select
                                    value={data.ruang_id || 'none'}
                                    onValueChange={(val) => setData('ruang_id', val === 'none' ? '' : val)}
                                >
                                    <SelectTrigger id="eks-ruang">
                                        <SelectValue placeholder="Pilih Ruangan" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">Tanpa Ruang / Luar Ruangan</SelectItem>
                                        {formRuangOptions.map((r) => (
                                            <SelectItem key={r.id} value={r.id.toString()}>
                                                {r.kode_ruang} - {r.nama_ruang}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {errors.ruang_id && (
                                    <p className="text-xs text-destructive">{errors.ruang_id}</p>
                                )}
                            </div>

                            <div className="space-y-1">
                                <Label htmlFor="eks-lokasi">Lokasi Tambahan / Lapangan</Label>
                                <Input
                                    id="eks-lokasi"
                                    placeholder="Contoh: Lapangan Utama / Masjid"
                                    value={data.lokasi}
                                    onChange={(e) => setData('lokasi', e.target.value)}
                                />
                                {errors.lokasi && (
                                    <p className="text-xs text-destructive">{errors.lokasi}</p>
                                )}
                            </div>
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
