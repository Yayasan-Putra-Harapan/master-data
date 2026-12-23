import { useEffect, useMemo, useRef, useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { GuruMapel, PaginatedData } from '@/types';
import Pagination from '@/Components/Pagination';
import CsvImportModal from '@/Components/CsvImportModal';
import StatusBadge from '@/Components/StatusBadge';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Badge } from '@/Components/ui/badge';
import { Checkbox } from '@/Components/ui/checkbox';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card';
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
    ClipboardList,
    Plus,
    Search,
    Edit2,
    Trash2,
    Download,
    Upload,
    CalendarDays,
} from 'lucide-react';
import { toast } from 'sonner';

interface UnitOption {
    id: number;
    kode_unit: string;
    nama_unit: string;
    jenjang: string;
}

interface TahunAjaranOption {
    id: number;
    kode: string;
    nama: string;
    semester: string;
    is_aktif: boolean;
    kurikulum_id?: number | null;
    kurikulum?: { id: number; kode_kurikulum: string; nama_kurikulum: string } | null;
    unit_kurikulum?: {
        unit_id: number;
        kurikulum_id: number;
        kurikulum?: { id: number; kode_kurikulum: string; nama_kurikulum: string } | null;
    }[];
}

interface KelasOption {
    id: number;
    kode_kelas: string;
    nama_kelas: string;
    tingkat: number;
    unit_id: number;
    tahun_ajaran_id: number;
    unit?: { id: number; kode_unit: string };
    tahun_ajaran?: { id: number; kode: string; nama: string; semester: string; is_aktif: boolean };
}

interface MapelOption {
    id: number;
    kode_mapel: string;
    nama_mapel: string;
    unit_id: number;
    kelompok: string;
    beban_jam: number;
    unit?: { id: number; kode_unit: string };
    kurikulum?: { id: number; kode_kurikulum: string; nama_kurikulum: string }[];
}

interface GuruOption {
    id: number;
    nip?: string | null;
    nama: string;
    unit_id: number;
    unit?: { id: number; kode_unit: string };
}

interface Props {
    assignments: PaginatedData<GuruMapel>;
    units: UnitOption[];
    tahunAjaranList: TahunAjaranOption[];
    kelasList: KelasOption[];
    mapelList: MapelOption[];
    guruList: GuruOption[];
    filters: {
        search?: string;
        unit_id?: string;
        tahun_ajaran_id?: string;
        kelas_id?: string;
        mata_pelajaran_id?: string;
        guru_id?: string;
        per_page?: string;
    };
    isOperator?: boolean;
}

export default function GuruMapelIndex({
    assignments,
    units,
    tahunAjaranList,
    kelasList,
    mapelList,
    guruList,
    filters,
}: Props) {
    const [search, setSearch] = useState(filters.search || '');
    const [unitFilter, setUnitFilter] = useState(filters.unit_id || 'all');
    const [taFilter, setTaFilter] = useState(filters.tahun_ajaran_id || 'all');
    const [kelasFilter, setKelasFilter] = useState(filters.kelas_id || 'all');
    const [mapelFilter, setMapelFilter] = useState(filters.mata_pelajaran_id || 'all');
    const [guruFilter, setGuruFilter] = useState(filters.guru_id || 'all');
    const [perPage, setPerPage] = useState(filters.per_page || '10');

    const [isFormOpen, setIsFormOpen] = useState(false);
    const [isImportOpen, setIsImportOpen] = useState(false);
    const [showInactiveTaKelas, setShowInactiveTaKelas] = useState(false);
    const [editingItem, setEditingItem] = useState<GuruMapel | null>(null);
    const [deletingItem, setDeletingItem] = useState<GuruMapel | null>(null);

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
        kelas_id: kelasList[0]?.id?.toString() || '',
        mata_pelajaran_id: '',
        guru_id: '',
        guru_ids: [] as number[],
        is_aktif: true,
        keterangan: '',
    });

    const applyFilter = (params: Record<string, string | undefined>) => {
        router.get(
            route('guru-mapel.index'),
            {
                search: search || undefined,
                unit_id: unitFilter !== 'all' ? unitFilter : undefined,
                tahun_ajaran_id: taFilter !== 'all' ? taFilter : undefined,
                kelas_id: kelasFilter !== 'all' ? kelasFilter : undefined,
                mata_pelajaran_id: mapelFilter !== 'all' ? mapelFilter : undefined,
                guru_id: guruFilter !== 'all' ? guruFilter : undefined,
                per_page: perPage !== '10' ? perPage : undefined,
                ...params,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const isKelasActiveTa = (kelas: KelasOption): boolean => {
        if (kelas.tahun_ajaran) {
            return Boolean(kelas.tahun_ajaran.is_aktif);
        }
        return Boolean(tahunAjaranList.find((t) => t.id === kelas.tahun_ajaran_id)?.is_aktif);
    };

    const activeTaKelas = useMemo(
        () => kelasList.filter((k) => isKelasActiveTa(k)),
        [kelasList, tahunAjaranList]
    );

    const hasInactiveTaKelas = activeTaKelas.length < kelasList.length;

    const formKelasOptions = useMemo(() => {
        if (editingItem) {
            if (showInactiveTaKelas) return kelasList;
            return kelasList.filter((k) => isKelasActiveTa(k) || k.id === editingItem.kelas_id);
        }
        if (showInactiveTaKelas || activeTaKelas.length === 0) {
            return kelasList;
        }
        return activeTaKelas;
    }, [kelasList, activeTaKelas, editingItem, showInactiveTaKelas, tahunAjaranList]);

    const selectedFilterKelas = useMemo(
        () => (kelasFilter !== 'all' ? kelasList.find((k) => k.id.toString() === kelasFilter) || null : null),
        [kelasList, kelasFilter]
    );

    const effectiveFilterUnitId = selectedFilterKelas
        ? selectedFilterKelas.unit_id.toString()
        : unitFilter;

    const duplicateSameUnitGuruKeys = useMemo(() => {
        const counts = new Map<string, number>();
        guruList.forEach((g) => {
            const key = `${g.unit_id}::${g.nama.trim().toLowerCase()}`;
            counts.set(key, (counts.get(key) ?? 0) + 1);
        });
        return new Set(
            Array.from(counts.entries())
                .filter(([, count]) => count > 1)
                .map(([key]) => key)
        );
    }, [guruList]);

    const filteredKelasForFilter = useMemo(() => {
        return kelasList.filter((k) => {
            if (unitFilter !== 'all' && k.unit_id.toString() !== unitFilter) return false;
            if (taFilter !== 'all' && k.tahun_ajaran_id.toString() !== taFilter) return false;
            return true;
        });
    }, [kelasList, unitFilter, taFilter]);

    const filteredMapelForFilter = useMemo(() => {
        if (effectiveFilterUnitId === 'all') return mapelList;
        return mapelList.filter((m) => m.unit_id.toString() === effectiveFilterUnitId);
    }, [mapelList, effectiveFilterUnitId]);

    const filteredGuruForFilter = useMemo(() => {
        if (effectiveFilterUnitId === 'all') return guruList;
        return guruList.filter((g) => g.unit_id.toString() === effectiveFilterUnitId);
    }, [guruList, effectiveFilterUnitId]);

    const selectedFormKelas = useMemo(
        () => kelasList.find((k) => k.id.toString() === data.kelas_id) || null,
        [kelasList, data.kelas_id]
    );

    const resolveKurikulumForKelas = (kelas: KelasOption | null) => {
        if (!kelas) return null;
        const ta = tahunAjaranList.find((t) => t.id === kelas.tahun_ajaran_id);
        if (!ta) return null;
        const override = ta.unit_kurikulum?.find((uk) => uk.unit_id === kelas.unit_id);
        if (override) {
            return override.kurikulum || { id: override.kurikulum_id, kode_kurikulum: '', nama_kurikulum: 'Kurikulum Unit' };
        }
        if (ta.kurikulum_id) {
            return ta.kurikulum || { id: ta.kurikulum_id, kode_kurikulum: '', nama_kurikulum: 'Kurikulum TA' };
        }
        return null;
    };

    const resolveMapelForKelas = (kelas: KelasOption | null) => {
        if (!kelas) return [];
        const unitMapels = mapelList.filter((m) => m.unit_id === kelas.unit_id);
        const activeKur = resolveKurikulumForKelas(kelas);
        if (!activeKur) return unitMapels;
        return unitMapels.filter((m) => m.kurikulum?.some((k) => k.id === activeKur.id));
    };

    const activeFormKurikulum = useMemo(
        () => resolveKurikulumForKelas(selectedFormKelas),
        [selectedFormKelas, tahunAjaranList]
    );

    const formMapelOptions = useMemo(
        () => resolveMapelForKelas(selectedFormKelas),
        [mapelList, selectedFormKelas, tahunAjaranList]
    );

    const formGuruOptions = useMemo(() => {
        if (!selectedFormKelas) return [];
        return guruList.filter((g) => g.unit_id === selectedFormKelas.unit_id);
    }, [guruList, selectedFormKelas]);

    const openCreateModal = () => {
        setEditingItem(null);
        setShowInactiveTaKelas(false);
        clearErrors();
        const candidatePool = activeTaKelas.length > 0 ? activeTaKelas : kelasList;
        const filteredInPool =
            kelasFilter !== 'all'
                ? candidatePool.find((k) => k.id.toString() === kelasFilter)
                : null;
        const defaultKelas =
            filteredInPool ||
            filteredKelasForFilter.find((k) => candidatePool.some((p) => p.id === k.id)) ||
            candidatePool[0] ||
            null;
        const unitMapels = resolveMapelForKelas(defaultKelas);

        setData({
            kelas_id: defaultKelas?.id?.toString() || '',
            mata_pelajaran_id: unitMapels[0]?.id?.toString() || '',
            guru_id: '',
            guru_ids: [],
            is_aktif: true,
            keterangan: '',
        });
        setIsFormOpen(true);
    };

    const openEditModal = (item: GuruMapel) => {
        setEditingItem(item);
        setShowInactiveTaKelas(false);
        clearErrors();
        setData({
            kelas_id: item.kelas_id.toString(),
            mata_pelajaran_id: item.mata_pelajaran_id.toString(),
            guru_id: item.guru_id.toString(),
            guru_ids: [item.guru_id],
            is_aktif: Boolean(item.is_aktif),
            keterangan: item.keterangan || '',
        });
        setIsFormOpen(true);
    };

    const handleToggleShowInactiveTaKelas = (checked: boolean) => {
        setShowInactiveTaKelas(checked);
        if (!checked && activeTaKelas.length > 0) {
            const currentKelas = kelasList.find((k) => k.id.toString() === data.kelas_id) || null;
            const stillVisible =
                currentKelas &&
                (isKelasActiveTa(currentKelas) ||
                    (editingItem !== null && currentKelas.id === editingItem.kelas_id));
            if (!stillVisible) {
                handleFormKelasChange(activeTaKelas[0].id.toString());
            }
        }
    };

    const handleFormKelasChange = (newKelasId: string) => {
        const kelas = kelasList.find((k) => k.id.toString() === newKelasId) || null;
        const unitMapels = resolveMapelForKelas(kelas);
        const unitGurus = kelas ? guruList.filter((g) => g.unit_id === kelas.unit_id) : [];
        const keepMapel = unitMapels.some((m) => m.id.toString() === data.mata_pelajaran_id);
        const keepGuru = unitGurus.some((g) => g.id.toString() === data.guru_id);
        const validGuruIds = data.guru_ids.filter((id) => unitGurus.some((g) => g.id === id));

        setData((prev) => ({
            ...prev,
            kelas_id: newKelasId,
            mata_pelajaran_id: keepMapel
                ? prev.mata_pelajaran_id
                : unitMapels[0]?.id?.toString() || '',
            guru_id: keepGuru ? prev.guru_id : unitGurus[0]?.id?.toString() || '',
            guru_ids: validGuruIds,
        }));
    };

    const toggleGuruSelection = (guruId: number, checked: boolean) => {
        setData((prev) => ({
            ...prev,
            guru_ids: checked
                ? Array.from(new Set([...prev.guru_ids, guruId]))
                : prev.guru_ids.filter((id) => id !== guruId),
        }));
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (editingItem) {
            put(route('guru-mapel.update', editingItem.id), {
                preserveScroll: true,
                onSuccess: () => {
                    setIsFormOpen(false);
                    reset();
                },
                onError: (errs) => {
                    const firstMsg = Object.values(errs)[0];
                    if (firstMsg) toast.error(String(firstMsg));
                },
            });
        } else {
            post(route('guru-mapel.bulk'), {
                preserveScroll: true,
                onSuccess: () => {
                    setIsFormOpen(false);
                    reset();
                },
                onError: (errs) => {
                    const firstMsg = Object.values(errs)[0];
                    if (firstMsg) toast.error(String(firstMsg));
                },
            });
        }
    };

    const handleDelete = () => {
        if (!deletingItem) return;
        router.delete(route('guru-mapel.destroy', deletingItem.id), {
            preserveScroll: true,
            onSuccess: () => setDeletingItem(null),
        });
    };

    const handleExport = () => {
        const queryParams = new URLSearchParams();
        if (unitFilter !== 'all') queryParams.append('unit_id', unitFilter);
        if (taFilter !== 'all') queryParams.append('tahun_ajaran_id', taFilter);
        if (kelasFilter !== 'all') queryParams.append('kelas_id', kelasFilter);
        if (mapelFilter !== 'all') queryParams.append('mata_pelajaran_id', mapelFilter);
        if (guruFilter !== 'all') queryParams.append('guru_id', guruFilter);

        window.location.href = `${route('guru-mapel.export')}?${queryParams.toString()}`;
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center gap-2">
                    <ClipboardList className="h-5 w-5 text-muted-foreground" />
                    <h2 className="text-lg font-semibold tracking-tight text-foreground">
                        Plotting Guru Pengampu Mata Pelajaran
                    </h2>
                </div>
            }
        >
            <Head title="Plotting Guru Mapel" />

            <div className="space-y-6">
                <Card className="shadow-xs">
                    <CardHeader className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <CardTitle className="text-base font-semibold">
                                Penugasan Guru Mapel per Rombel Kelas
                            </CardTitle>
                            <CardDescription>
                                Penugasan resmi pengampu mata pelajaran (mendukung <em>team teaching</em> dan multi-mapel dalam satu unit) sebagai sumber data LMS &amp; Akademik.
                            </CardDescription>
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
                                <Plus className="h-4 w-4" /> Plot Guru Mapel
                            </Button>
                        </div>
                    </CardHeader>

                    <CardContent className="space-y-4">
                        {/* Filters */}
                        <div className="flex flex-col sm:flex-row sm:flex-wrap gap-3">
                            <div className="relative flex-1 min-w-0 sm:min-w-[200px]">
                                <Search className="absolute left-3 top-2.5 h-4 w-4 text-muted-foreground" />
                                <Input
                                    placeholder="Cari kelas, kode/nama mapel, atau nama guru..."
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    className="pl-9"
                                />
                            </div>

                            <div className="w-full sm:w-40">
                                <Select
                                    value={unitFilter}
                                    onValueChange={(val) => {
                                        setUnitFilter(val);
                                        setKelasFilter('all');
                                        setMapelFilter('all');
                                        setGuruFilter('all');
                                        applyFilter({
                                            unit_id: val !== 'all' ? val : undefined,
                                            kelas_id: undefined,
                                            mata_pelajaran_id: undefined,
                                            guru_id: undefined,
                                        });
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
                                    value={taFilter}
                                    onValueChange={(val) => {
                                        setTaFilter(val);
                                        const keepKelas =
                                            val === 'all' ||
                                            kelasList.some(
                                                (k) =>
                                                    k.id.toString() === kelasFilter &&
                                                    k.tahun_ajaran_id.toString() === val
                                            );
                                        if (!keepKelas) {
                                            setKelasFilter('all');
                                        }
                                        applyFilter({
                                            tahun_ajaran_id: val !== 'all' ? val : undefined,
                                            kelas_id: keepKelas && kelasFilter !== 'all' ? kelasFilter : undefined,
                                        });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Tahun Ajaran" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Semua Tahun Ajaran</SelectItem>
                                        {tahunAjaranList.map((ta) => (
                                            <SelectItem key={ta.id} value={ta.id.toString()}>
                                                {ta.kode} {ta.is_aktif ? '(Aktif)' : ''}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="w-full sm:w-52">
                                <Select
                                    value={kelasFilter}
                                    onValueChange={(val) => {
                                        setKelasFilter(val);
                                        applyFilter({ kelas_id: val !== 'all' ? val : undefined });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Pilih Kelas" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Semua Kelas</SelectItem>
                                        {filteredKelasForFilter.map((k) => (
                                            <SelectItem key={k.id} value={k.id.toString()}>
                                                {unitFilter === 'all' && k.unit?.kode_unit
                                                    ? `[${k.unit.kode_unit}] `
                                                    : ''}
                                                {k.nama_kelas}
                                                {taFilter === 'all' && k.tahun_ajaran?.kode
                                                    ? ` (${k.tahun_ajaran.kode})`
                                                    : ''}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="w-full sm:w-52">
                                <Select
                                    value={mapelFilter}
                                    onValueChange={(val) => {
                                        setMapelFilter(val);
                                        applyFilter({ mata_pelajaran_id: val !== 'all' ? val : undefined });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Pilih Mapel" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Semua Mapel</SelectItem>
                                        {filteredMapelForFilter.map((m) => (
                                            <SelectItem key={m.id} value={m.id.toString()}>
                                                {effectiveFilterUnitId === 'all' && m.unit?.kode_unit
                                                    ? `[${m.unit.kode_unit}] `
                                                    : ''}
                                                {m.kode_mapel} - {m.nama_mapel}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="w-full sm:w-48">
                                <Select
                                    value={guruFilter}
                                    onValueChange={(val) => {
                                        setGuruFilter(val);
                                        applyFilter({ guru_id: val !== 'all' ? val : undefined });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Pilih Guru" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Semua Guru</SelectItem>
                                        {filteredGuruForFilter.map((g) => {
                                            const dupKey = `${g.unit_id}::${g.nama.trim().toLowerCase()}`;
                                            const showNip = duplicateSameUnitGuruKeys.has(dupKey) && g.nip;
                                            return (
                                                <SelectItem key={g.id} value={g.id.toString()}>
                                                    {effectiveFilterUnitId === 'all' && g.unit?.kode_unit
                                                        ? `[${g.unit.kode_unit}] `
                                                        : ''}
                                                    {g.nama}
                                                    {showNip ? ` (${g.nip})` : ''}
                                                </SelectItem>
                                            );
                                        })}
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
                                        <TableHead>Rombel / Kelas</TableHead>
                                        <TableHead>Unit &amp; TA</TableHead>
                                        <TableHead>Mata Pelajaran</TableHead>
                                        <TableHead>Guru Pengampu</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead className="text-right">Aksi</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {assignments.data.length === 0 ? (
                                        <TableRow>
                                            <TableCell colSpan={6} className="h-24 text-center text-muted-foreground">
                                                Belum ada data plotting guru mata pelajaran.
                                            </TableCell>
                                        </TableRow>
                                    ) : (
                                        assignments.data.map((item) => (
                                            <TableRow key={item.id}>
                                                <TableCell>
                                                    <div className="font-medium text-foreground">
                                                        {item.kelas?.nama_kelas || `Kelas #${item.kelas_id}`}
                                                    </div>
                                                    <div className="text-[11px] font-mono text-muted-foreground">
                                                        {item.kelas?.kode_kelas}
                                                    </div>
                                                </TableCell>
                                                <TableCell>
                                                    <div className="flex flex-wrap items-center gap-1.5">
                                                        <Badge variant="outline">
                                                            {item.kelas?.unit?.kode_unit || '-'}
                                                        </Badge>
                                                        <span className="text-xs text-muted-foreground">
                                                            {item.tahun_ajaran?.kode || item.kelas?.tahun_ajaran?.kode || '-'}
                                                        </span>
                                                    </div>
                                                </TableCell>
                                                <TableCell>
                                                    <div className="font-medium text-foreground">
                                                        {item.mata_pelajaran?.nama_mapel || '-'}
                                                    </div>
                                                    <div className="text-[11px] text-muted-foreground">
                                                        <span className="font-mono">{item.mata_pelajaran?.kode_mapel}</span>
                                                        {item.mata_pelajaran?.beban_jam
                                                            ? ` • ${item.mata_pelajaran.beban_jam} JP/minggu`
                                                            : ''}
                                                    </div>
                                                </TableCell>
                                                <TableCell>
                                                    <div className="font-medium text-foreground">
                                                        {item.guru?.nama || '-'}
                                                    </div>
                                                    {item.guru?.nip && (
                                                        <div className="text-[11px] font-mono text-muted-foreground">
                                                            NIP: {item.guru.nip}
                                                        </div>
                                                    )}
                                                </TableCell>
                                                <TableCell>
                                                    <StatusBadge status={Boolean(item.is_aktif)} />
                                                </TableCell>
                                                <TableCell className="text-right">
                                                    <div className="flex justify-end gap-1">
                                                        <Link
                                                            href={route('jadwal-pelajaran.index', {
                                                                kelas_id: item.kelas_id,
                                                                unit_id: item.kelas?.unit_id,
                                                                tahun_ajaran_id: item.tahun_ajaran_id,
                                                            })}
                                                        >
                                                            <Button
                                                                variant="ghost"
                                                                size="icon"
                                                                className="h-8 w-8 text-muted-foreground hover:text-foreground"
                                                                title="Lihat / Atur Jadwal Kelas"
                                                            >
                                                                <CalendarDays className="h-4 w-4" />
                                                            </Button>
                                                        </Link>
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

                        <Pagination
                            links={assignments.links}
                            from={assignments.from}
                            to={assignments.to}
                            total={assignments.total}
                        />
                    </CardContent>
                </Card>
            </div>

            {/* Import Dialog */}
            <CsvImportModal
                open={isImportOpen}
                onOpenChange={setIsImportOpen}
                title="Impor Plotting Guru Mapel"
                description="Unggah berkas CSV dengan kolom kode_kelas, kode_mapel, nip_guru (bisa NIP atau NIK), dan keterangan."
                templateUrl={route('guru-mapel.template')}
                previewUrl={route('guru-mapel.import.preview')}
                importUrl={route('guru-mapel.import')}
            />

            {/* Form Dialog */}
            <Dialog open={isFormOpen} onOpenChange={setIsFormOpen}>
                <DialogContent className="sm:max-w-lg max-h-[90vh] overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle>
                            {editingItem ? 'Ubah Plotting Guru Mapel' : 'Plot Guru Pengampu Mapel'}
                        </DialogTitle>
                        <DialogDescription>
                            Pilih kelas terlebih dahulu. Daftar mata pelajaran dan guru otomatis difilter sesuai unit kelas yang dipilih.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div className="space-y-1">
                            <div className="flex items-center justify-between gap-2">
                                <Label htmlFor="gm-kelas">Rombel / Kelas *</Label>
                                {hasInactiveTaKelas && (
                                    <label className="relative flex items-center gap-1.5 text-[11px] font-normal text-muted-foreground cursor-pointer select-none overflow-hidden">
                                        <Checkbox
                                            checked={showInactiveTaKelas}
                                            onCheckedChange={(v) => handleToggleShowInactiveTaKelas(v === true)}
                                        />
                                        <span>Sertakan TA non-aktif</span>
                                    </label>
                                )}
                            </div>
                            <Select value={data.kelas_id} onValueChange={handleFormKelasChange}>
                                <SelectTrigger id="gm-kelas">
                                    <SelectValue placeholder="Pilih Kelas" />
                                </SelectTrigger>
                                <SelectContent>
                                    {formKelasOptions.map((k) => (
                                        <SelectItem key={k.id} value={k.id.toString()}>
                                            {k.unit?.kode_unit ? `[${k.unit.kode_unit}] ` : ''}
                                            {k.nama_kelas} ({k.tahun_ajaran?.kode || '-'}
                                            {k.tahun_ajaran?.is_aktif ? ' · Aktif' : ''})
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {errors.kelas_id && <p className="text-xs text-destructive">{errors.kelas_id}</p>}
                        </div>

                        <div className="space-y-1">
                            <div className="flex items-center justify-between gap-2">
                                <Label htmlFor="gm-mapel">Mata Pelajaran (Satu Unit) *</Label>
                                {activeFormKurikulum && (
                                    <Badge variant="secondary" className="text-[10px] font-mono">
                                        {activeFormKurikulum.kode_kurikulum || activeFormKurikulum.nama_kurikulum}
                                    </Badge>
                                )}
                            </div>
                            <Select
                                value={data.mata_pelajaran_id}
                                onValueChange={(val) => setData('mata_pelajaran_id', val)}
                            >
                                <SelectTrigger id="gm-mapel">
                                    <SelectValue placeholder="Pilih Mata Pelajaran" />
                                </SelectTrigger>
                                <SelectContent>
                                    {formMapelOptions.map((m) => (
                                        <SelectItem key={m.id} value={m.id.toString()}>
                                            {m.kode_mapel} - {m.nama_mapel} ({m.beban_jam} JP)
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {errors.mata_pelajaran_id && (
                                <p className="text-xs text-destructive">{errors.mata_pelajaran_id}</p>
                            )}
                        </div>

                        {editingItem ? (
                            <div className="space-y-1">
                                <Label htmlFor="gm-guru">Guru Pengampu (Satu Unit) *</Label>
                                <Select
                                    value={data.guru_id}
                                    onValueChange={(val) => setData('guru_id', val)}
                                >
                                    <SelectTrigger id="gm-guru">
                                        <SelectValue placeholder="Pilih Guru" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {formGuruOptions.map((g) => (
                                            <SelectItem key={g.id} value={g.id.toString()}>
                                                {g.nama} {g.nip ? `(${g.nip})` : ''}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {errors.guru_id && (
                                    <p className="text-xs text-destructive">{errors.guru_id}</p>
                                )}
                            </div>
                        ) : (
                            <div className="space-y-2">
                                <Label>Guru Pengampu (Satu Unit, boleh &gt;1 untuk Team Teaching) *</Label>
                                <div className="relative rounded-md border p-3 max-h-48 overflow-y-auto overflow-x-hidden space-y-2 bg-muted/20">
                                    {formGuruOptions.length === 0 ? (
                                        <p className="text-xs text-muted-foreground italic">
                                            Belum ada guru aktif pada unit kelas ini.
                                        </p>
                                    ) : (
                                        formGuruOptions.map((g) => {
                                            const checked = data.guru_ids.includes(g.id);
                                            return (
                                                <label
                                                    key={g.id}
                                                    className="relative flex items-center gap-2.5 text-xs cursor-pointer select-none overflow-hidden"
                                                >
                                                    <Checkbox
                                                        checked={checked}
                                                        onCheckedChange={(val) =>
                                                            toggleGuruSelection(g.id, val === true)
                                                        }
                                                    />
                                                    <span className="font-medium text-foreground">
                                                        {g.nama}
                                                    </span>
                                                    {g.nip && (
                                                        <span className="text-[11px] font-mono text-muted-foreground">
                                                            ({g.nip})
                                                        </span>
                                                    )}
                                                </label>
                                            );
                                        })
                                    )}
                                </div>
                                {errors.guru_ids && (
                                    <p className="text-xs text-destructive">{errors.guru_ids}</p>
                                )}
                                {errors.guru_id && (
                                    <p className="text-xs text-destructive">{errors.guru_id}</p>
                                )}
                            </div>
                        )}

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div className="space-y-1">
                                <Label htmlFor="gm-status">Status Penugasan</Label>
                                <Select
                                    value={data.is_aktif ? '1' : '0'}
                                    onValueChange={(val) => setData('is_aktif', val === '1')}
                                >
                                    <SelectTrigger id="gm-status">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="1">Aktif</SelectItem>
                                        <SelectItem value="0">Non-Aktif</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-1">
                                <Label htmlFor="gm-ket">Keterangan (Opsional)</Label>
                                <Input
                                    id="gm-ket"
                                    placeholder="Misal: Pengampu Teori / Praktikum"
                                    value={data.keterangan}
                                    onChange={(e) => setData('keterangan', e.target.value)}
                                />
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
                        <AlertDialogTitle>Hapus Plotting Guru Mapel?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Penugasan{' '}
                            <span className="font-semibold text-foreground">
                                {deletingItem?.guru?.nama}
                            </span>{' '}
                            untuk mapel{' '}
                            <span className="font-semibold text-foreground">
                                {deletingItem?.mata_pelajaran?.nama_mapel}
                            </span>{' '}
                            di kelas{' '}
                            <span className="font-semibold text-foreground">
                                {deletingItem?.kelas?.nama_kelas}
                            </span>{' '}
                            akan dihapus.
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
