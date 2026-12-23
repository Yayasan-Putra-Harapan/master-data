import { useEffect, useMemo, useRef, useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { HariJadwal, JadwalPelajaran, PaginatedData } from '@/types';
import Pagination from '@/Components/Pagination';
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
    Clock,
    Plus,
    Search,
    Edit2,
    Trash2,
    Download,
    Printer,
    LayoutGrid,
    List,
    AlertTriangle,
    MapPin,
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

interface RuangOption {
    id: number;
    kode_ruang: string;
    nama_ruang: string;
    bangunan_id: number;
    fungsi: string;
    kapasitas: number;
    bangunan?: { id: number; unit_id: number; nama_bangunan: string; unit?: { id: number; kode_unit: string } };
}

interface GuruMapelOption {
    id: number;
    kelas_id: number;
    mata_pelajaran_id: number;
    guru_id: number;
    tahun_ajaran_id: number;
    mata_pelajaran?: { id: number; kode_mapel: string; nama_mapel: string };
    guru?: { id: number; nip?: string | null; nama: string };
}

interface Props {
    jadwal: PaginatedData<JadwalPelajaran>;
    weeklyJadwal: JadwalPelajaran[];
    units: UnitOption[];
    tahunAjaranList: TahunAjaranOption[];
    kelasList: KelasOption[];
    mapelList: MapelOption[];
    guruList: GuruOption[];
    ruangList: RuangOption[];
    guruMapelList: GuruMapelOption[];
    filters: {
        search?: string;
        unit_id?: string;
        tahun_ajaran_id?: string;
        kelas_id?: string;
        guru_id?: string;
        ruang_id?: string;
        hari?: string;
        per_page?: string;
        view?: string;
    };
}

const HARI_OPTIONS: { value: HariJadwal; label: string }[] = [
    { value: 'senin', label: 'Senin' },
    { value: 'selasa', label: 'Selasa' },
    { value: 'rabu', label: 'Rabu' },
    { value: 'kamis', label: 'Kamis' },
    { value: 'jumat', label: 'Jumat' },
    { value: 'sabtu', label: 'Sabtu' },
    { value: 'minggu', label: 'Minggu' },
];

const formatShortTime = (t?: string | null) => (t ? t.substring(0, 5) : '-');

export default function JadwalPelajaranIndex({
    jadwal,
    weeklyJadwal,
    units,
    tahunAjaranList,
    kelasList,
    mapelList,
    guruList,
    ruangList,
    guruMapelList,
    filters,
}: Props) {
    const [search, setSearch] = useState(filters.search || '');
    const [unitFilter, setUnitFilter] = useState(filters.unit_id || 'all');
    const [taFilter, setTaFilter] = useState(filters.tahun_ajaran_id || 'all');
    const [kelasFilter, setKelasFilter] = useState(filters.kelas_id || 'all');
    const [guruFilter, setGuruFilter] = useState(filters.guru_id || 'all');
    const [ruangFilter, setRuangFilter] = useState(filters.ruang_id || 'all');
    const [hariFilter, setHariFilter] = useState(filters.hari || 'all');
    const [perPage, setPerPage] = useState(filters.per_page || '15');
    const [viewMode, setViewMode] = useState<'list' | 'grid'>(
        filters.view === 'grid' || !!filters.kelas_id ? 'grid' : 'list'
    );

    const [isFormOpen, setIsFormOpen] = useState(false);
    const [showInactiveTaKelas, setShowInactiveTaKelas] = useState(false);
    const [editingItem, setEditingItem] = useState<JadwalPelajaran | null>(null);
    const [deletingItem, setDeletingItem] = useState<JadwalPelajaran | null>(null);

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
        guru_mapel_id: 'none',
        kelas_id: kelasList[0]?.id?.toString() || '',
        mata_pelajaran_id: '',
        guru_id: '',
        ruang_id: 'none',
        hari: 'senin' as HariJadwal,
        jam_ke: '',
        jam_mulai: '07:00',
        jam_selesai: '08:20',
        is_aktif: true,
        keterangan: '',
    });

    const applyFilter = (params: Record<string, string | undefined>) => {
        router.get(
            route('jadwal-pelajaran.index'),
            {
                search: search || undefined,
                unit_id: unitFilter !== 'all' ? unitFilter : undefined,
                tahun_ajaran_id: taFilter !== 'all' ? taFilter : undefined,
                kelas_id: kelasFilter !== 'all' ? kelasFilter : undefined,
                guru_id: guruFilter !== 'all' ? guruFilter : undefined,
                ruang_id: ruangFilter !== 'all' ? ruangFilter : undefined,
                hari: hariFilter !== 'all' ? hariFilter : undefined,
                per_page: perPage !== '15' ? perPage : undefined,
                view: viewMode === 'grid' ? 'grid' : undefined,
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

    const filteredGuruForFilter = useMemo(() => {
        if (effectiveFilterUnitId === 'all') return guruList;
        return guruList.filter((g) => g.unit_id.toString() === effectiveFilterUnitId);
    }, [guruList, effectiveFilterUnitId]);

    const filteredRuangForFilter = useMemo(() => {
        if (effectiveFilterUnitId === 'all') return ruangList;
        return ruangList.filter((r) => r.bangunan?.unit_id?.toString() === effectiveFilterUnitId);
    }, [ruangList, effectiveFilterUnitId]);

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

    const formGuruMapelOptions = useMemo(() => {
        if (!selectedFormKelas) return [];
        return guruMapelList.filter((gm) => gm.kelas_id === selectedFormKelas.id);
    }, [guruMapelList, selectedFormKelas]);

    const formMapelOptions = useMemo(
        () => resolveMapelForKelas(selectedFormKelas),
        [mapelList, selectedFormKelas, tahunAjaranList]
    );

    const formGuruOptions = useMemo(() => {
        if (!selectedFormKelas) return [];
        return guruList.filter((g) => g.unit_id === selectedFormKelas.unit_id);
    }, [guruList, selectedFormKelas]);

    const formRuangOptions = useMemo(() => {
        if (!selectedFormKelas) return [];
        return ruangList.filter((r) => r.bangunan?.unit_id === selectedFormKelas.unit_id);
    }, [ruangList, selectedFormKelas]);

    const openCreateModal = (presetHari?: HariJadwal) => {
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
        const kelasPlotted = defaultKelas
            ? guruMapelList.filter((gm) => gm.kelas_id === defaultKelas.id)
            : [];
        const unitMapels = resolveMapelForKelas(defaultKelas);
        const unitGurus = defaultKelas
            ? guruList.filter((g) => g.unit_id === defaultKelas.unit_id)
            : [];

        const firstPlot = kelasPlotted[0];

        setData({
            guru_mapel_id: firstPlot ? firstPlot.id.toString() : 'none',
            kelas_id: defaultKelas?.id?.toString() || '',
            mata_pelajaran_id: firstPlot
                ? firstPlot.mata_pelajaran_id.toString()
                : unitMapels[0]?.id?.toString() || '',
            guru_id: firstPlot
                ? firstPlot.guru_id.toString()
                : unitGurus[0]?.id?.toString() || '',
            ruang_id: 'none',
            hari: presetHari || (hariFilter !== 'all' ? (hariFilter as HariJadwal) : 'senin'),
            jam_ke: '',
            jam_mulai: '07:00',
            jam_selesai: '08:20',
            is_aktif: true,
            keterangan: '',
        });
        setIsFormOpen(true);
    };

    const openEditModal = (item: JadwalPelajaran) => {
        setEditingItem(item);
        setShowInactiveTaKelas(false);
        clearErrors();
        setData({
            guru_mapel_id: item.guru_mapel_id ? item.guru_mapel_id.toString() : 'none',
            kelas_id: item.kelas_id.toString(),
            mata_pelajaran_id: item.mata_pelajaran_id.toString(),
            guru_id: item.guru_id.toString(),
            ruang_id: item.ruang_id ? item.ruang_id.toString() : 'none',
            hari: item.hari,
            jam_ke: item.jam_ke ? item.jam_ke.toString() : '',
            jam_mulai: formatShortTime(item.jam_mulai),
            jam_selesai: formatShortTime(item.jam_selesai),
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
        const kelasPlotted = kelas ? guruMapelList.filter((gm) => gm.kelas_id === kelas.id) : [];
        const unitMapels = resolveMapelForKelas(kelas);
        const unitGurus = kelas ? guruList.filter((g) => g.unit_id === kelas.unit_id) : [];
        const unitRuangs = kelas
            ? ruangList.filter((r) => r.bangunan?.unit_id === kelas.unit_id)
            : [];

        const firstPlot = kelasPlotted[0];
        const keepRuang = unitRuangs.some((r) => r.id.toString() === data.ruang_id);

        setData((prev) => ({
            ...prev,
            kelas_id: newKelasId,
            guru_mapel_id: firstPlot ? firstPlot.id.toString() : 'none',
            mata_pelajaran_id: firstPlot
                ? firstPlot.mata_pelajaran_id.toString()
                : unitMapels[0]?.id?.toString() || '',
            guru_id: firstPlot
                ? firstPlot.guru_id.toString()
                : unitGurus[0]?.id?.toString() || '',
            ruang_id: keepRuang ? prev.ruang_id : 'none',
        }));
    };

    const handleGuruMapelPick = (gmId: string) => {
        if (gmId === 'none') {
            setData('guru_mapel_id', 'none');
            return;
        }
        const gm = guruMapelList.find((x) => x.id.toString() === gmId);
        if (!gm) return;
        setData((prev) => ({
            ...prev,
            guru_mapel_id: gmId,
            mata_pelajaran_id: gm.mata_pelajaran_id.toString(),
            guru_id: gm.guru_id.toString(),
        }));
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        const onError = (errs: Record<string, string>) => {
            const firstMsg = Object.values(errs)[0];
            if (firstMsg) toast.error(String(firstMsg));
        };

        if (editingItem) {
            put(route('jadwal-pelajaran.update', editingItem.id), {
                preserveScroll: true,
                onSuccess: () => {
                    setIsFormOpen(false);
                    reset();
                },
                onError,
            });
        } else {
            post(route('jadwal-pelajaran.store'), {
                preserveScroll: true,
                onSuccess: () => {
                    setIsFormOpen(false);
                    reset();
                },
                onError,
            });
        }
    };

    const handleDelete = () => {
        if (!deletingItem) return;
        router.delete(route('jadwal-pelajaran.destroy', deletingItem.id), {
            preserveScroll: true,
            onSuccess: () => setDeletingItem(null),
        });
    };

    const buildQueryParams = () => {
        const queryParams = new URLSearchParams();
        if (unitFilter !== 'all') queryParams.append('unit_id', unitFilter);
        if (taFilter !== 'all') queryParams.append('tahun_ajaran_id', taFilter);
        if (kelasFilter !== 'all') queryParams.append('kelas_id', kelasFilter);
        if (guruFilter !== 'all') queryParams.append('guru_id', guruFilter);
        if (ruangFilter !== 'all') queryParams.append('ruang_id', ruangFilter);
        if (hariFilter !== 'all') queryParams.append('hari', hariFilter);
        return queryParams.toString();
    };

    const handleExport = () => {
        window.location.href = `${route('jadwal-pelajaran.export')}?${buildQueryParams()}`;
    };

    const handleCetak = () => {
        window.open(`${route('jadwal-pelajaran.cetak')}?${buildQueryParams()}`, '_blank');
    };

    const formErrorsList = Object.values(errors).filter(Boolean);

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center gap-2">
                    <Clock className="h-5 w-5 text-muted-foreground" />
                    <h2 className="text-lg font-semibold tracking-tight text-foreground">
                        Jadwal Pelajaran Induk
                    </h2>
                </div>
            }
        >
            <Head title="Jadwal Pelajaran Induk" />

            <div className="space-y-6">
                <Card className="shadow-xs">
                    <CardHeader className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <CardTitle className="text-base font-semibold">
                                Pengaturan Jadwal Pelajaran &amp; Ruang (Senin–Minggu)
                            </CardTitle>
                            <CardDescription>
                                Validasi anti-bentrok otomatis untuk jadwal kelas, jam mengajar guru, dan pemakaian ruangan dalam tahun ajaran aktif.
                            </CardDescription>
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <div className="inline-flex rounded-md border bg-muted/40 p-0.5">
                                <Button
                                    type="button"
                                    variant={viewMode === 'list' ? 'secondary' : 'ghost'}
                                    size="sm"
                                    className="h-7 px-2.5 text-xs gap-1"
                                    onClick={() => {
                                        setViewMode('list');
                                        applyFilter({ view: undefined });
                                    }}
                                >
                                    <List className="h-3.5 w-3.5" /> Tabel
                                </Button>
                                <Button
                                    type="button"
                                    variant={viewMode === 'grid' ? 'secondary' : 'ghost'}
                                    size="sm"
                                    className="h-7 px-2.5 text-xs gap-1"
                                    onClick={() => {
                                        setViewMode('grid');
                                        applyFilter({ view: 'grid' });
                                    }}
                                >
                                    <LayoutGrid className="h-3.5 w-3.5" /> Grid Mingguan
                                </Button>
                            </div>
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={handleCetak}
                                className="gap-1.5"
                            >
                                <Printer className="h-4 w-4" /> Cetak
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={handleExport}
                                className="gap-1.5"
                            >
                                <Download className="h-4 w-4" /> Ekspor CSV
                            </Button>
                            <Button onClick={() => openCreateModal()} size="sm" className="gap-1.5">
                                <Plus className="h-4 w-4" /> Tambah Jadwal
                            </Button>
                        </div>
                    </CardHeader>

                    <CardContent className="space-y-4">
                        {/* Filters */}
                        <div className="flex flex-col sm:flex-row sm:flex-wrap gap-3">
                            <div className="relative flex-1 min-w-0 sm:min-w-[200px]">
                                <Search className="absolute left-3 top-2.5 h-4 w-4 text-muted-foreground" />
                                <Input
                                    placeholder="Cari kelas, mapel, guru, atau ruang..."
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
                                        setGuruFilter('all');
                                        setRuangFilter('all');
                                        applyFilter({
                                            unit_id: val !== 'all' ? val : undefined,
                                            kelas_id: undefined,
                                            guru_id: undefined,
                                            ruang_id: undefined,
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

                            <div className="w-full sm:w-44">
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

                            <div className="w-full sm:w-44">
                                <Select
                                    value={ruangFilter}
                                    onValueChange={(val) => {
                                        setRuangFilter(val);
                                        applyFilter({ ruang_id: val !== 'all' ? val : undefined });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Pilih Ruang" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Semua Ruang</SelectItem>
                                        {filteredRuangForFilter.map((r) => (
                                            <SelectItem key={r.id} value={r.id.toString()}>
                                                {effectiveFilterUnitId === 'all' && r.bangunan?.unit?.kode_unit
                                                    ? `[${r.bangunan.unit.kode_unit}] `
                                                    : ''}
                                                {r.kode_ruang} - {r.nama_ruang}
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
                                        <SelectValue placeholder="Pilih Hari" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Semua Hari</SelectItem>
                                        {HARI_OPTIONS.map((h) => (
                                            <SelectItem key={h.value} value={h.value}>
                                                {h.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            {viewMode === 'list' && (
                                <div className="w-full sm:w-32">
                                    <Select
                                        value={perPage}
                                        onValueChange={(val) => {
                                            setPerPage(val);
                                            applyFilter({ per_page: val !== '15' ? val : undefined });
                                        }}
                                    >
                                        <SelectTrigger>
                                            <SelectValue placeholder="Tampilkan" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="15">15 Baris</SelectItem>
                                            <SelectItem value="25">25 Baris</SelectItem>
                                            <SelectItem value="50">50 Baris</SelectItem>
                                            <SelectItem value="100">100 Baris</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                            )}
                        </div>

                        {viewMode === 'grid' ? (
                            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                                {HARI_OPTIONS.filter(
                                    (h) => hariFilter === 'all' || h.value === hariFilter
                                ).map((day) => {
                                    const dayItems = weeklyJadwal.filter((j) => j.hari === day.value);
                                    return (
                                        <Card key={day.value} className="shadow-none border bg-muted/10">
                                            <CardHeader className="p-3 pb-2 flex flex-row items-center justify-between border-b bg-muted/30">
                                                <div className="flex items-center gap-2">
                                                    <CardTitle className="text-sm font-semibold">
                                                        {day.label}
                                                    </CardTitle>
                                                    <Badge variant="outline" className="text-[10px]">
                                                        {dayItems.length}
                                                    </Badge>
                                                </div>
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    className="h-7 w-7"
                                                    title={`Tambah jadwal hari ${day.label}`}
                                                    onClick={() => openCreateModal(day.value)}
                                                >
                                                    <Plus className="h-3.5 w-3.5" />
                                                </Button>
                                            </CardHeader>
                                            <CardContent className="p-2.5 space-y-2">
                                                {dayItems.length === 0 ? (
                                                    <div className="py-6 text-center text-xs text-muted-foreground italic">
                                                        Belum ada jadwal
                                                    </div>
                                                ) : (
                                                    dayItems.map((item) => (
                                                        <div
                                                            key={item.id}
                                                            className="rounded-md border bg-card p-2.5 space-y-1.5 text-xs shadow-2xs"
                                                        >
                                                            <div className="flex items-center justify-between gap-1">
                                                                <span className="font-mono font-semibold text-primary">
                                                                    {formatShortTime(item.jam_mulai)} -{' '}
                                                                    {formatShortTime(item.jam_selesai)}
                                                                    {item.jam_ke ? ` (Jam ${item.jam_ke})` : ''}
                                                                </span>
                                                                <div className="flex items-center gap-0.5">
                                                                    <Button
                                                                        variant="ghost"
                                                                        size="icon"
                                                                        className="h-6 w-6"
                                                                        onClick={() => openEditModal(item)}
                                                                    >
                                                                        <Edit2 className="h-3 w-3" />
                                                                    </Button>
                                                                    <Button
                                                                        variant="ghost"
                                                                        size="icon"
                                                                        className="h-6 w-6 text-destructive hover:text-destructive"
                                                                        onClick={() => setDeletingItem(item)}
                                                                    >
                                                                        <Trash2 className="h-3 w-3" />
                                                                    </Button>
                                                                </div>
                                                            </div>
                                                            <div className="font-semibold text-foreground leading-tight">
                                                                {item.mata_pelajaran?.nama_mapel}
                                                            </div>
                                                            <div className="text-muted-foreground">
                                                                {item.guru?.nama}
                                                            </div>
                                                            <div className="flex flex-wrap items-center justify-between gap-1 pt-1 border-t border-border/50 text-[11px] text-muted-foreground">
                                                                <Badge variant="outline" className="text-[10px]">
                                                                    {item.kelas?.nama_kelas}
                                                                </Badge>
                                                                {item.ruang ? (
                                                                    <span className="inline-flex items-center gap-1">
                                                                        <MapPin className="h-3 w-3" />
                                                                        {item.ruang.kode_ruang}
                                                                    </span>
                                                                ) : (
                                                                    <span className="italic">Tanpa ruang</span>
                                                                )}
                                                            </div>
                                                        </div>
                                                    ))
                                                )}
                                            </CardContent>
                                        </Card>
                                    );
                                })}
                            </div>
                        ) : (
                            <>
                                <div className="rounded-md border overflow-hidden">
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead>Hari &amp; Jam</TableHead>
                                                <TableHead>Kelas &amp; Unit</TableHead>
                                                <TableHead>Mata Pelajaran</TableHead>
                                                <TableHead>Guru Pengajar</TableHead>
                                                <TableHead>Ruangan</TableHead>
                                                <TableHead>Status</TableHead>
                                                <TableHead className="text-right">Aksi</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {jadwal.data.length === 0 ? (
                                                <TableRow>
                                                    <TableCell colSpan={7} className="h-24 text-center text-muted-foreground">
                                                        Belum ada jadwal pelajaran yang sesuai filter.
                                                    </TableCell>
                                                </TableRow>
                                            ) : (
                                                jadwal.data.map((item) => (
                                                    <TableRow key={item.id}>
                                                        <TableCell>
                                                            <div className="font-semibold capitalize text-foreground">
                                                                {item.hari}
                                                                {item.jam_ke ? ` • Jam ke-${item.jam_ke}` : ''}
                                                            </div>
                                                            <div className="text-xs font-mono text-muted-foreground">
                                                                {formatShortTime(item.jam_mulai)} -{' '}
                                                                {formatShortTime(item.jam_selesai)}
                                                            </div>
                                                        </TableCell>
                                                        <TableCell>
                                                            <div className="font-medium text-foreground">
                                                                {item.kelas?.nama_kelas}
                                                            </div>
                                                            <div className="flex items-center gap-1.5 mt-0.5">
                                                                <Badge variant="outline" className="text-[10px]">
                                                                    {item.kelas?.unit?.kode_unit}
                                                                </Badge>
                                                                <span className="text-[11px] text-muted-foreground">
                                                                    {item.tahun_ajaran?.kode}
                                                                </span>
                                                            </div>
                                                        </TableCell>
                                                        <TableCell>
                                                            <div className="font-medium text-foreground">
                                                                {item.mata_pelajaran?.nama_mapel}
                                                            </div>
                                                            <div className="text-[11px] font-mono text-muted-foreground">
                                                                {item.mata_pelajaran?.kode_mapel}
                                                            </div>
                                                        </TableCell>
                                                        <TableCell>
                                                            <div className="font-medium text-foreground">
                                                                {item.guru?.nama}
                                                            </div>
                                                            {item.guru?.nip && (
                                                                <div className="text-[11px] font-mono text-muted-foreground">
                                                                    NIP: {item.guru.nip}
                                                                </div>
                                                            )}
                                                        </TableCell>
                                                        <TableCell className="text-xs">
                                                            {item.ruang ? (
                                                                <div>
                                                                    <div className="font-medium text-foreground">
                                                                        {item.ruang.nama_ruang}
                                                                    </div>
                                                                    <div className="text-[11px] font-mono text-muted-foreground">
                                                                        {item.ruang.kode_ruang}
                                                                    </div>
                                                                </div>
                                                            ) : (
                                                                <span className="text-muted-foreground italic">
                                                                    Belum ditentukan
                                                                </span>
                                                            )}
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

                                <Pagination
                                    links={jadwal.links}
                                    from={jadwal.from}
                                    to={jadwal.to}
                                    total={jadwal.total}
                                />
                            </>
                        )}
                    </CardContent>
                </Card>
            </div>

            {/* Form Dialog */}
            <Dialog open={isFormOpen} onOpenChange={setIsFormOpen}>
                <DialogContent className="sm:max-w-lg max-h-[90vh] overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle>
                            {editingItem ? 'Ubah Jadwal Pelajaran' : 'Tambah Jadwal Pelajaran'}
                        </DialogTitle>
                        <DialogDescription>
                            Sistem akan memvalidasi bentrok kelas, bentrok guru, dan bentrok ruangan secara otomatis.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        {formErrorsList.length > 0 && (
                            <div className="rounded-md border border-destructive/40 bg-destructive/10 p-3 text-xs text-destructive flex items-start gap-2">
                                <AlertTriangle className="h-4 w-4 shrink-0 mt-0.5" />
                                <div className="space-y-0.5">
                                    {formErrorsList.map((msg, i) => (
                                        <div key={i}>{msg}</div>
                                    ))}
                                </div>
                            </div>
                        )}

                        <div className="space-y-1">
                            <div className="flex items-center justify-between gap-2">
                                <Label htmlFor="jp-kelas">Rombel / Kelas *</Label>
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
                                <SelectTrigger id="jp-kelas">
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

                        {formGuruMapelOptions.length > 0 && (
                            <div className="space-y-1">
                                <Label htmlFor="jp-gm">Ambil Cepat dari Plotting Guru Mapel (Opsional)</Label>
                                <Select value={data.guru_mapel_id} onValueChange={handleGuruMapelPick}>
                                    <SelectTrigger id="jp-gm">
                                        <SelectValue placeholder="Pilih plotting atau isi manual di bawah" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">-- Pilih Manual Mapel &amp; Guru --</SelectItem>
                                        {formGuruMapelOptions.map((gm) => (
                                            <SelectItem key={gm.id} value={gm.id.toString()}>
                                                {gm.mata_pelajaran?.nama_mapel} — {gm.guru?.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        )}

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div className="space-y-1">
                                <div className="flex items-center justify-between gap-2">
                                    <Label htmlFor="jp-mapel">Mata Pelajaran *</Label>
                                    {activeFormKurikulum && (
                                        <Badge variant="secondary" className="text-[10px] font-mono">
                                            {activeFormKurikulum.kode_kurikulum || activeFormKurikulum.nama_kurikulum}
                                        </Badge>
                                    )}
                                </div>
                                <Select
                                    value={data.mata_pelajaran_id}
                                    onValueChange={(val) =>
                                        setData((prev) => ({
                                            ...prev,
                                            mata_pelajaran_id: val,
                                            guru_mapel_id: 'none',
                                        }))
                                    }
                                >
                                    <SelectTrigger id="jp-mapel">
                                        <SelectValue placeholder="Pilih Mapel" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {formMapelOptions.map((m) => (
                                            <SelectItem key={m.id} value={m.id.toString()}>
                                                {m.kode_mapel} - {m.nama_mapel}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {errors.mata_pelajaran_id && (
                                    <p className="text-xs text-destructive">{errors.mata_pelajaran_id}</p>
                                )}
                            </div>

                            <div className="space-y-1">
                                <Label htmlFor="jp-guru">Guru Pengajar *</Label>
                                <Select
                                    value={data.guru_id}
                                    onValueChange={(val) =>
                                        setData((prev) => ({
                                            ...prev,
                                            guru_id: val,
                                            guru_mapel_id: 'none',
                                        }))
                                    }
                                >
                                    <SelectTrigger id="jp-guru">
                                        <SelectValue placeholder="Pilih Guru" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {formGuruOptions.map((g) => {
                                            const dupKey = `${g.unit_id}::${g.nama.trim().toLowerCase()}`;
                                            const showNip = duplicateSameUnitGuruKeys.has(dupKey) && g.nip;
                                            return (
                                                <SelectItem key={g.id} value={g.id.toString()}>
                                                    {g.nama}
                                                    {showNip ? ` (${g.nip})` : ''}
                                                </SelectItem>
                                            );
                                        })}
                                    </SelectContent>
                                </Select>
                                {errors.guru_id && (
                                    <p className="text-xs text-destructive">{errors.guru_id}</p>
                                )}
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div className="space-y-1">
                                <Label htmlFor="jp-hari">Hari *</Label>
                                <Select
                                    value={data.hari}
                                    onValueChange={(val: HariJadwal) => setData('hari', val)}
                                >
                                    <SelectTrigger id="jp-hari">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {HARI_OPTIONS.map((h) => (
                                            <SelectItem key={h.value} value={h.value}>
                                                {h.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {errors.hari && <p className="text-xs text-destructive">{errors.hari}</p>}
                            </div>

                            <div className="space-y-1">
                                <Label htmlFor="jp-ruang">Ruangan (Opsional)</Label>
                                <Select
                                    value={data.ruang_id}
                                    onValueChange={(val) => setData('ruang_id', val)}
                                >
                                    <SelectTrigger id="jp-ruang">
                                        <SelectValue placeholder="Pilih Ruang" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">Tanpa Ruang Khusus</SelectItem>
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
                        </div>

                        <div className="grid grid-cols-3 gap-3">
                            <div className="space-y-1">
                                <Label htmlFor="jp-jam-ke">Jam Ke</Label>
                                <Input
                                    id="jp-jam-ke"
                                    type="number"
                                    min={1}
                                    max={20}
                                    placeholder="Opsional"
                                    value={data.jam_ke}
                                    onChange={(e) => setData('jam_ke', e.target.value)}
                                />
                                {errors.jam_ke && <p className="text-xs text-destructive">{errors.jam_ke}</p>}
                            </div>

                            <div className="space-y-1">
                                <Label htmlFor="jp-mulai">Jam Mulai *</Label>
                                <Input
                                    id="jp-mulai"
                                    type="time"
                                    value={data.jam_mulai}
                                    onChange={(e) => setData('jam_mulai', e.target.value)}
                                />
                                {errors.jam_mulai && (
                                    <p className="text-xs text-destructive">{errors.jam_mulai}</p>
                                )}
                            </div>

                            <div className="space-y-1">
                                <Label htmlFor="jp-selesai">Jam Selesai *</Label>
                                <Input
                                    id="jp-selesai"
                                    type="time"
                                    value={data.jam_selesai}
                                    onChange={(e) => setData('jam_selesai', e.target.value)}
                                />
                                {errors.jam_selesai && (
                                    <p className="text-xs text-destructive">{errors.jam_selesai}</p>
                                )}
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div className="space-y-1">
                                <Label htmlFor="jp-status">Status Jadwal</Label>
                                <Select
                                    value={data.is_aktif ? '1' : '0'}
                                    onValueChange={(val) => setData('is_aktif', val === '1')}
                                >
                                    <SelectTrigger id="jp-status">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="1">Aktif</SelectItem>
                                        <SelectItem value="0">Non-Aktif</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-1">
                                <Label htmlFor="jp-ket">Keterangan (Opsional)</Label>
                                <Input
                                    id="jp-ket"
                                    placeholder="Catatan sesi / praktikum"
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
                                {processing ? 'Menyimpan...' : 'Simpan Jadwal'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Delete Alert Dialog */}
            <AlertDialog open={!!deletingItem} onOpenChange={() => setDeletingItem(null)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Hapus Jadwal Pelajaran?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Sesi{' '}
                            <span className="font-semibold text-foreground capitalize">
                                {deletingItem?.hari} {formatShortTime(deletingItem?.jam_mulai)}-
                                {formatShortTime(deletingItem?.jam_selesai)}
                            </span>{' '}
                            ({deletingItem?.mata_pelajaran?.nama_mapel} — {deletingItem?.kelas?.nama_kelas}) akan dihapus.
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
