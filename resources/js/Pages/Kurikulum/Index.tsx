import { useEffect, useMemo, useRef, useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Ekstrakurikuler, Kurikulum, MataPelajaran, PaginatedData, Unit } from '@/types';
import { formatJenjangLabel } from '@/lib/utils';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Badge } from '@/Components/ui/badge';
import { Checkbox } from '@/Components/ui/checkbox';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/Components/ui/tabs';
import StatusBadge from '@/Components/StatusBadge';
import Pagination from '@/Components/Pagination';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/Components/ui/select';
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
import { BookOpenCheck, CheckCircle2, Edit2, ListChecks, Plus, Search, Trash2 } from 'lucide-react';

interface UnitOption {
    id: number;
    kode_unit: string;
    nama_unit: string;
    jenjang: Unit['jenjang'];
}

interface MapelOption {
    id: number;
    kode_mapel: string;
    nama_mapel: string;
    unit_id: number;
    kelompok: MataPelajaran['kelompok'];
    beban_jam: number;
}

interface EkskulOption {
    id: number;
    kode_ekskul: string;
    nama_ekskul: string;
    unit_id: number;
    kategori: Ekstrakurikuler['kategori'];
    is_aktif: boolean;
}

interface EkskulPivotSelection {
    id: number;
    is_wajib: boolean;
}

interface Props {
    kurikulum: PaginatedData<Kurikulum>;
    units: UnitOption[];
    mapelList: MapelOption[];
    ekskulList?: EkskulOption[];
    filters: {
        search?: string;
        is_aktif?: string;
    };
    isOperator?: boolean;
}

export default function KurikulumIndex({
    kurikulum,
    units,
    mapelList,
    ekskulList = [],
    filters,
    isOperator = false,
}: Props) {
    const [search, setSearch] = useState(filters.search || '');
    const [statusFilter, setStatusFilter] = useState(filters.is_aktif ?? 'all');

    const [isFormOpen, setIsFormOpen] = useState(false);
    const [isSyncOpen, setIsSyncOpen] = useState(false);
    const [editingItem, setEditingItem] = useState<Kurikulum | null>(null);
    const [syncingItem, setSyncingItem] = useState<Kurikulum | null>(null);
    const [deletingItem, setDeletingItem] = useState<Kurikulum | null>(null);
    const [mapelSearch, setMapelSearch] = useState('');
    const [ekskulSearch, setEkskulSearch] = useState('');
    const [formTab, setFormTab] = useState<'mapel' | 'ekskul'>('mapel');
    const [syncTab, setSyncTab] = useState<'mapel' | 'ekskul'>('mapel');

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
        kode_kurikulum: '',
        nama_kurikulum: '',
        is_aktif: true,
        deskripsi: '',
        mata_pelajaran_ids: [] as number[],
        ekstrakurikuler_items: [] as EkskulPivotSelection[],
    });

    const syncForm = useForm({
        mata_pelajaran_ids: [] as number[],
    });

    const syncEkskulForm = useForm({
        ekstrakurikuler_items: [] as EkskulPivotSelection[],
    });

    const applyFilter = (params: Record<string, string | undefined>) => {
        router.get(
            route('kurikulum.index'),
            {
                search: search || undefined,
                is_aktif: statusFilter !== 'all' ? statusFilter : undefined,
                ...params,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const mapelByUnit = useMemo(() => {
        const keyword = mapelSearch.trim().toLowerCase();
        return units.map((unit) => {
            const items = mapelList.filter((m) => {
                if (m.unit_id !== unit.id) return false;
                if (!keyword) return true;
                return (
                    m.nama_mapel.toLowerCase().includes(keyword) ||
                    m.kode_mapel.toLowerCase().includes(keyword)
                );
            });
            return { unit, items };
        }).filter((group) => group.items.length > 0);
    }, [units, mapelList, mapelSearch]);

    const ekskulByUnit = useMemo(() => {
        const keyword = ekskulSearch.trim().toLowerCase();
        return units.map((unit) => {
            const items = ekskulList.filter((e) => {
                if (e.unit_id !== unit.id) return false;
                if (!keyword) return true;
                return (
                    e.nama_ekskul.toLowerCase().includes(keyword) ||
                    e.kode_ekskul.toLowerCase().includes(keyword)
                );
            });
            return { unit, items };
        }).filter((group) => group.items.length > 0);
    }, [units, ekskulList, ekskulSearch]);

    const openCreateModal = () => {
        setEditingItem(null);
        clearErrors();
        setMapelSearch('');
        setEkskulSearch('');
        setFormTab('mapel');
        setData({
            kode_kurikulum: '',
            nama_kurikulum: '',
            is_aktif: true,
            deskripsi: '',
            mata_pelajaran_ids: [],
            ekstrakurikuler_items: [],
        });
        setIsFormOpen(true);
    };

    const openEditModal = (item: Kurikulum) => {
        setEditingItem(item);
        clearErrors();
        setMapelSearch('');
        setEkskulSearch('');
        setFormTab('mapel');
        setData({
            kode_kurikulum: item.kode_kurikulum,
            nama_kurikulum: item.nama_kurikulum,
            is_aktif: Boolean(item.is_aktif),
            deskripsi: item.deskripsi || '',
            mata_pelajaran_ids: item.mata_pelajaran ? item.mata_pelajaran.map((m) => m.id) : [],
            ekstrakurikuler_items: item.ekstrakurikuler
                ? item.ekstrakurikuler.map((e) => ({
                      id: e.id,
                      is_wajib: Boolean(e.pivot?.is_wajib),
                  }))
                : [],
        });
        setIsFormOpen(true);
    };

    const openSyncModal = (item: Kurikulum, initialTab: 'mapel' | 'ekskul' = 'mapel') => {
        setSyncingItem(item);
        syncForm.clearErrors();
        syncEkskulForm.clearErrors();
        setMapelSearch('');
        setEkskulSearch('');
        setSyncTab(initialTab);
        syncForm.setData(
            'mata_pelajaran_ids',
            item.mata_pelajaran ? item.mata_pelajaran.map((m) => m.id) : []
        );
        syncEkskulForm.setData(
            'ekstrakurikuler_items',
            item.ekstrakurikuler
                ? item.ekstrakurikuler.map((e) => ({
                      id: e.id,
                      is_wajib: Boolean(e.pivot?.is_wajib),
                  }))
                : []
        );
        setIsSyncOpen(true);
    };

    const toggleFormMapel = (mapelId: number, checked: boolean) => {
        setData((prev) => ({
            ...prev,
            mata_pelajaran_ids: checked
                ? Array.from(new Set([...prev.mata_pelajaran_ids, mapelId]))
                : prev.mata_pelajaran_ids.filter((id) => id !== mapelId),
        }));
    };

    const toggleUnitGroupMapel = (unitItems: MapelOption[], checked: boolean, forSync = false) => {
        const ids = unitItems.map((m) => m.id);
        if (forSync) {
            const current = syncForm.data.mata_pelajaran_ids;
            syncForm.setData(
                'mata_pelajaran_ids',
                checked
                    ? Array.from(new Set([...current, ...ids]))
                    : current.filter((id) => !ids.includes(id))
            );
            return;
        }
        setData((prev) => ({
            ...prev,
            mata_pelajaran_ids: checked
                ? Array.from(new Set([...prev.mata_pelajaran_ids, ...ids]))
                : prev.mata_pelajaran_ids.filter((id) => !ids.includes(id)),
        }));
    };

    const toggleSyncMapel = (mapelId: number, checked: boolean) => {
        const current = syncForm.data.mata_pelajaran_ids;
        syncForm.setData(
            'mata_pelajaran_ids',
            checked
                ? Array.from(new Set([...current, mapelId]))
                : current.filter((id) => id !== mapelId)
        );
    };

    const toggleFormEkskul = (ekskul: EkskulOption, checked: boolean) => {
        setData((prev) => ({
            ...prev,
            ekstrakurikuler_items: checked
                ? prev.ekstrakurikuler_items.some((e) => e.id === ekskul.id)
                    ? prev.ekstrakurikuler_items
                    : [...prev.ekstrakurikuler_items, { id: ekskul.id, is_wajib: ekskul.kategori === 'wajib' }]
                : prev.ekstrakurikuler_items.filter((e) => e.id !== ekskul.id),
        }));
    };

    const toggleFormEkskulWajib = (ekskulId: number) => {
        setData((prev) => ({
            ...prev,
            ekstrakurikuler_items: prev.ekstrakurikuler_items.map((item) =>
                item.id === ekskulId ? { ...item, is_wajib: !item.is_wajib } : item
            ),
        }));
    };

    const toggleSyncEkskul = (ekskul: EkskulOption, checked: boolean) => {
        const current = syncEkskulForm.data.ekstrakurikuler_items;
        syncEkskulForm.setData(
            'ekstrakurikuler_items',
            checked
                ? current.some((e) => e.id === ekskul.id)
                    ? current
                    : [...current, { id: ekskul.id, is_wajib: ekskul.kategori === 'wajib' }]
                : current.filter((e) => e.id !== ekskul.id)
        );
    };

    const toggleSyncEkskulWajib = (ekskulId: number) => {
        syncEkskulForm.setData(
            'ekstrakurikuler_items',
            syncEkskulForm.data.ekstrakurikuler_items.map((item) =>
                item.id === ekskulId ? { ...item, is_wajib: !item.is_wajib } : item
            )
        );
    };

    const toggleUnitGroupEkskul = (unitItems: EkskulOption[], checked: boolean, forSync = false) => {
        const unitIds = unitItems.map((e) => e.id);
        if (forSync) {
            const current = syncEkskulForm.data.ekstrakurikuler_items;
            if (checked) {
                const existingMap = new Map(current.map((e) => [e.id, e]));
                unitItems.forEach((e) => {
                    if (!existingMap.has(e.id)) {
                        existingMap.set(e.id, { id: e.id, is_wajib: e.kategori === 'wajib' });
                    }
                });
                syncEkskulForm.setData('ekstrakurikuler_items', Array.from(existingMap.values()));
            } else {
                syncEkskulForm.setData(
                    'ekstrakurikuler_items',
                    current.filter((e) => !unitIds.includes(e.id))
                );
            }
            return;
        }
        setData((prev) => {
            if (checked) {
                const existingMap = new Map(prev.ekstrakurikuler_items.map((e) => [e.id, e]));
                unitItems.forEach((e) => {
                    if (!existingMap.has(e.id)) {
                        existingMap.set(e.id, { id: e.id, is_wajib: e.kategori === 'wajib' });
                    }
                });
                return { ...prev, ekstrakurikuler_items: Array.from(existingMap.values()) };
            }
            return {
                ...prev,
                ekstrakurikuler_items: prev.ekstrakurikuler_items.filter((e) => !unitIds.includes(e.id)),
            };
        });
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (editingItem) {
            put(route('kurikulum.update', editingItem.id), {
                onSuccess: () => setIsFormOpen(false),
            });
        } else {
            post(route('kurikulum.store'), {
                onSuccess: () => {
                    setIsFormOpen(false);
                    reset();
                },
            });
        }
    };

    const handleSyncSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!syncingItem) return;
        syncForm.put(route('kurikulum.sync-mapel', syncingItem.id), {
            onSuccess: () => setIsSyncOpen(false),
        });
    };

    const handleSyncEkskulSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!syncingItem) return;
        syncEkskulForm.put(route('kurikulum.sync-ekskul', syncingItem.id), {
            onSuccess: () => setIsSyncOpen(false),
        });
    };

    const handleDelete = () => {
        if (!deletingItem) return;
        router.delete(route('kurikulum.destroy', deletingItem.id), {
            onSuccess: () => setDeletingItem(null),
        });
    };

    const renderMapelChecklist = (selectedIds: number[], onToggle: (id: number, checked: boolean) => void, forSync = false) => (
        <div className="space-y-3">
            <Input
                placeholder="Filter nama atau kode mata pelajaran..."
                value={mapelSearch}
                onChange={(e) => setMapelSearch(e.target.value)}
                className="h-8 text-xs"
            />
            <div className="relative max-h-[45vh] overflow-y-auto overflow-x-hidden rounded-md border p-3 space-y-4 bg-muted/20">
                {mapelByUnit.length === 0 ? (
                    <p className="text-xs text-muted-foreground italic text-center py-4">
                        Tidak ada mata pelajaran yang sesuai filter.
                    </p>
                ) : (
                    mapelByUnit.map(({ unit, items }) => {
                        const allSelected = items.every((m) => selectedIds.includes(m.id));
                        return (
                            <div key={unit.id} className="space-y-2">
                                <div className="flex items-center justify-between border-b pb-1">
                                    <span className="text-xs font-semibold text-foreground">
                                        {unit.kode_unit} — {unit.nama_unit} ({formatJenjangLabel(unit.jenjang)})
                                    </span>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        className="h-6 px-2 text-[11px]"
                                        onClick={() => toggleUnitGroupMapel(items, !allSelected, forSync)}
                                    >
                                        {allSelected ? 'Kosongkan' : 'Pilih Semua'}
                                    </Button>
                                </div>
                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                                    {items.map((m) => {
                                        const checked = selectedIds.includes(m.id);
                                        return (
                                            <label
                                                key={m.id}
                                                className="relative flex items-center gap-2 rounded px-2 py-1 text-xs hover:bg-muted/60 cursor-pointer select-none overflow-hidden"
                                            >
                                                <Checkbox
                                                    checked={checked}
                                                    onCheckedChange={(val) => onToggle(m.id, val === true)}
                                                />
                                                <span className="font-mono text-[11px] text-muted-foreground">
                                                    {m.kode_mapel}
                                                </span>
                                                <span className="truncate font-medium text-foreground">
                                                    {m.nama_mapel}
                                                </span>
                                            </label>
                                        );
                                    })}
                                </div>
                            </div>
                        );
                    })
                )}
            </div>
            <p className="text-[11px] text-muted-foreground">
                Terpilih: <strong>{selectedIds.length}</strong> mata pelajaran
            </p>
        </div>
    );

    const renderEkskulChecklist = (
        selectedItems: EkskulPivotSelection[],
        onToggle: (ekskul: EkskulOption, checked: boolean) => void,
        onToggleWajib: (ekskulId: number) => void,
        forSync = false
    ) => {
        const selectedMap = new Map(selectedItems.map((s) => [s.id, s]));
        return (
            <div className="space-y-3">
                <Input
                    placeholder="Filter nama atau kode ekstrakurikuler..."
                    value={ekskulSearch}
                    onChange={(e) => setEkskulSearch(e.target.value)}
                    className="h-8 text-xs"
                />
                <div className="relative max-h-[45vh] overflow-y-auto overflow-x-hidden rounded-md border p-3 space-y-4 bg-muted/20">
                    {ekskulByUnit.length === 0 ? (
                        <p className="text-xs text-muted-foreground italic text-center py-4">
                            Tidak ada ekstrakurikuler yang sesuai filter.
                        </p>
                    ) : (
                        ekskulByUnit.map(({ unit, items }) => {
                            const allSelected = items.every((e) => selectedMap.has(e.id));
                            return (
                                <div key={unit.id} className="space-y-2">
                                    <div className="flex items-center justify-between border-b pb-1">
                                        <span className="text-xs font-semibold text-foreground">
                                            {unit.kode_unit} — {unit.nama_unit} ({formatJenjangLabel(unit.jenjang)})
                                        </span>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            className="h-6 px-2 text-[11px]"
                                            onClick={() => toggleUnitGroupEkskul(items, !allSelected, forSync)}
                                        >
                                            {allSelected ? 'Kosongkan' : 'Pilih Semua'}
                                        </Button>
                                    </div>
                                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                                        {items.map((ekskul) => {
                                            const selection = selectedMap.get(ekskul.id);
                                            const checked = Boolean(selection);
                                            const isWajib = Boolean(selection?.is_wajib);
                                            return (
                                                <div
                                                    key={ekskul.id}
                                                    className="relative flex items-center justify-between gap-2 rounded px-2 py-1 text-xs hover:bg-muted/60 overflow-hidden"
                                                >
                                                    <label className="relative flex flex-1 items-center gap-2 min-w-0 cursor-pointer select-none overflow-hidden">
                                                        <Checkbox
                                                            checked={checked}
                                                            onCheckedChange={(val) => onToggle(ekskul, val === true)}
                                                        />
                                                        <span className="font-mono text-[11px] text-muted-foreground shrink-0">
                                                            {ekskul.kode_ekskul}
                                                        </span>
                                                        <span className="truncate font-medium text-foreground">
                                                            {ekskul.nama_ekskul}
                                                        </span>
                                                    </label>
                                                    {checked && (
                                                        <Button
                                                            type="button"
                                                            variant={isWajib ? 'default' : 'outline'}
                                                            size="sm"
                                                            className="h-5 px-2 text-[10px] shrink-0"
                                                            onClick={() => onToggleWajib(ekskul.id)}
                                                            title="Atur apakah ekskul ini wajib diikuti seluruh siswa di SIA"
                                                        >
                                                            {isWajib ? 'Wajib' : 'Pilihan'}
                                                        </Button>
                                                    )}
                                                </div>
                                            );
                                        })}
                                    </div>
                                </div>
                            );
                        })
                    )}
                </div>
                <p className="text-[11px] text-muted-foreground">
                    Terpilih: <strong>{selectedItems.length}</strong> ekstrakurikuler ({selectedItems.filter((s) => s.is_wajib).length} wajib di SIA)
                </p>
            </div>
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center gap-2">
                    <BookOpenCheck className="h-5 w-5 text-muted-foreground" />
                    <h2 className="text-lg font-semibold tracking-tight text-foreground">
                        Master Data Kurikulum
                    </h2>
                </div>
            }
        >
            <Head title="Master Data Kurikulum" />

            <div className="space-y-6">
                <Card className="shadow-xs">
                    <CardHeader className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <CardTitle className="text-base font-semibold">
                                Daftar Paket Kurikulum & Pemetaan Mata Pelajaran
                            </CardTitle>
                            <CardDescription>
                                Kelompokkan daftar mata pelajaran dan ekstrakurikuler ke dalam paket kurikulum (mis. Kurikulum Merdeka, K13) untuk dipilih per Tahun Ajaran maupun per Unit Pendidikan.
                            </CardDescription>
                        </div>
                        {!isOperator && (
                            <Button onClick={openCreateModal} size="sm" className="gap-2">
                                <Plus className="h-4 w-4" /> Tambah Kurikulum
                            </Button>
                        )}
                    </CardHeader>

                    <CardContent className="space-y-4">
                        {/* Filters */}
                        <div className="flex flex-col sm:flex-row sm:flex-wrap gap-3">
                            <div className="relative flex-1 min-w-0 sm:min-w-[220px]">
                                <Search className="absolute left-3 top-2.5 h-4 w-4 text-muted-foreground" />
                                <Input
                                    placeholder="Cari kode, nama, atau deskripsi kurikulum..."
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    className="pl-9"
                                />
                            </div>
                            <div className="w-full sm:w-44">
                                <Select
                                    value={statusFilter}
                                    onValueChange={(val) => {
                                        setStatusFilter(val);
                                        applyFilter({ is_aktif: val !== 'all' ? val : undefined });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Status Aktif" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Semua Status</SelectItem>
                                        <SelectItem value="1">Aktif</SelectItem>
                                        <SelectItem value="0">Non-aktif</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        {/* Table */}
                        <div className="rounded-md border overflow-hidden">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="w-36">Kode</TableHead>
                                        <TableHead>Nama Kurikulum</TableHead>
                                        <TableHead className="text-center">Mapel Terdaftar</TableHead>
                                        <TableHead className="text-center">Ekskul Terdaftar</TableHead>
                                        <TableHead className="text-center">Dipakai TA</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead>Deskripsi</TableHead>
                                        <TableHead className="text-right">Aksi</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {kurikulum.data.length === 0 ? (
                                        <TableRow>
                                            <TableCell colSpan={8} className="h-24 text-center text-muted-foreground">
                                                Belum ada data kurikulum.
                                            </TableCell>
                                        </TableRow>
                                    ) : (
                                        kurikulum.data.map((item) => (
                                            <TableRow key={item.id}>
                                                <TableCell className="font-mono font-medium text-xs">
                                                    {item.kode_kurikulum}
                                                </TableCell>
                                                <TableCell className="font-medium">
                                                    {item.nama_kurikulum}
                                                </TableCell>
                                                <TableCell className="text-center">
                                                    <Badge variant="secondary">
                                                        {item.mata_pelajaran_count ?? item.mata_pelajaran?.length ?? 0} Mapel
                                                    </Badge>
                                                </TableCell>
                                                <TableCell className="text-center">
                                                    <Badge variant="outline">
                                                        {item.ekstrakurikuler_count ?? item.ekstrakurikuler?.length ?? 0} Ekskul
                                                    </Badge>
                                                </TableCell>
                                                <TableCell className="text-center text-xs font-medium">
                                                    {item.tahun_ajaran_count ?? 0} TA
                                                </TableCell>
                                                <TableCell>
                                                    <StatusBadge
                                                        status={Boolean(item.is_aktif)}
                                                        label={item.is_aktif ? 'Aktif' : 'Non-aktif'}
                                                        icon={item.is_aktif ? <CheckCircle2 className="h-3 w-3" /> : undefined}
                                                    />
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
                                                            title="Atur Mapel & Ekskul Kurikulum"
                                                            onClick={() => openSyncModal(item)}
                                                        >
                                                            <ListChecks className="h-4 w-4" />
                                                        </Button>
                                                        {!isOperator && (
                                                            <>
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
                                                            </>
                                                        )}
                                                    </div>
                                                </TableCell>
                                            </TableRow>
                                        ))
                                    )}
                                </TableBody>
                            </Table>
                        </div>

                        <Pagination
                            links={kurikulum.links}
                            from={kurikulum.from}
                            to={kurikulum.to}
                            total={kurikulum.total}
                        />
                    </CardContent>
                </Card>
            </div>

            {/* Create/Edit Kurikulum Dialog */}
            <Dialog open={isFormOpen} onOpenChange={setIsFormOpen}>
                <DialogContent className="sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>
                            {editingItem ? 'Ubah Kurikulum' : 'Tambah Kurikulum Baru'}
                        </DialogTitle>
                        <DialogDescription>
                            Isi identitas kurikulum lalu pilih mata pelajaran dan ekstrakurikuler dari unit terkait yang termasuk dalam paket ini.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 *:min-w-0">
                            <div className="space-y-1">
                                <Label htmlFor="kode_kurikulum">Kode Kurikulum *</Label>
                                <Input
                                    id="kode_kurikulum"
                                    placeholder="Contoh: KUMER-2026"
                                    value={data.kode_kurikulum}
                                    onChange={(e) => setData('kode_kurikulum', e.target.value.toUpperCase())}
                                />
                                {errors.kode_kurikulum && (
                                    <p className="text-xs text-destructive">{errors.kode_kurikulum}</p>
                                )}
                            </div>

                            <div className="space-y-1">
                                <Label htmlFor="kur-aktif">Status Aktif</Label>
                                <Select
                                    value={data.is_aktif ? '1' : '0'}
                                    onValueChange={(val) => setData('is_aktif', val === '1')}
                                >
                                    <SelectTrigger id="kur-aktif">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="1">Aktif</SelectItem>
                                        <SelectItem value="0">Non-aktif</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="space-y-1">
                            <Label htmlFor="nama_kurikulum">Nama Kurikulum *</Label>
                            <Input
                                id="nama_kurikulum"
                                placeholder="Contoh: Kurikulum Merdeka 2026"
                                value={data.nama_kurikulum}
                                onChange={(e) => setData('nama_kurikulum', e.target.value)}
                            />
                            {errors.nama_kurikulum && (
                                <p className="text-xs text-destructive">{errors.nama_kurikulum}</p>
                            )}
                        </div>

                        <div className="space-y-1">
                            <Label htmlFor="kur-deskripsi">Deskripsi</Label>
                            <Input
                                id="kur-deskripsi"
                                placeholder="Catatan penerapan kurikulum"
                                value={data.deskripsi}
                                onChange={(e) => setData('deskripsi', e.target.value)}
                            />
                        </div>

                        <div className="space-y-2">
                            <Label>Isi Paket Kurikulum</Label>
                            <Tabs value={formTab} onValueChange={(v) => setFormTab(v as 'mapel' | 'ekskul')}>
                                <TabsList className="grid w-full grid-cols-2">
                                    <TabsTrigger value="mapel">
                                        Mata Pelajaran ({data.mata_pelajaran_ids.length})
                                    </TabsTrigger>
                                    <TabsTrigger value="ekskul">
                                        Ekstrakurikuler ({data.ekstrakurikuler_items.length})
                                    </TabsTrigger>
                                </TabsList>
                                <TabsContent value="mapel" className="mt-2">
                                    {renderMapelChecklist(data.mata_pelajaran_ids, toggleFormMapel, false)}
                                </TabsContent>
                                <TabsContent value="ekskul" className="mt-2">
                                    {renderEkskulChecklist(data.ekstrakurikuler_items, toggleFormEkskul, toggleFormEkskulWajib, false)}
                                </TabsContent>
                            </Tabs>
                        </div>

                        <DialogFooter className="pt-2">
                            <Button type="button" variant="outline" onClick={() => setIsFormOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={processing}>
                                {processing ? 'Menyimpan...' : 'Simpan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Sync Mapel & Ekskul Dialog (accessible for Operator & Superadmin) */}
            <Dialog open={isSyncOpen} onOpenChange={setIsSyncOpen}>
                <DialogContent className="sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>
                            Kelola Isi Kurikulum — {syncingItem?.nama_kurikulum}
                        </DialogTitle>
                        <DialogDescription>
                            {isOperator
                                ? 'Pilih mata pelajaran dan ekstrakurikuler unit Anda (beserta status Wajib/Pilihan di SIA) dalam paket kurikulum ini.'
                                : 'Centang mata pelajaran dan ekstrakurikuler dari seluruh unit (beserta status Wajib/Pilihan di SIA) dalam paket kurikulum ini.'}
                        </DialogDescription>
                    </DialogHeader>

                    <Tabs value={syncTab} onValueChange={(v) => setSyncTab(v as 'mapel' | 'ekskul')}>
                        <TabsList className="grid w-full grid-cols-2">
                            <TabsTrigger value="mapel">
                                Mata Pelajaran ({syncForm.data.mata_pelajaran_ids.length})
                            </TabsTrigger>
                            <TabsTrigger value="ekskul">
                                Ekstrakurikuler ({syncEkskulForm.data.ekstrakurikuler_items.length})
                            </TabsTrigger>
                        </TabsList>
                        <TabsContent value="mapel" className="mt-3">
                            <form onSubmit={handleSyncSubmit} className="space-y-4">
                                {renderMapelChecklist(syncForm.data.mata_pelajaran_ids, toggleSyncMapel, true)}

                                <DialogFooter className="pt-2">
                                    <Button type="button" variant="outline" onClick={() => setIsSyncOpen(false)}>
                                        Batal
                                    </Button>
                                    <Button type="submit" disabled={syncForm.processing}>
                                        {syncForm.processing ? 'Menyimpan...' : 'Simpan Pemetaan Mapel'}
                                    </Button>
                                </DialogFooter>
                            </form>
                        </TabsContent>
                        <TabsContent value="ekskul" className="mt-3">
                            <form onSubmit={handleSyncEkskulSubmit} className="space-y-4">
                                {renderEkskulChecklist(
                                    syncEkskulForm.data.ekstrakurikuler_items,
                                    toggleSyncEkskul,
                                    toggleSyncEkskulWajib,
                                    true
                                )}

                                <DialogFooter className="pt-2">
                                    <Button type="button" variant="outline" onClick={() => setIsSyncOpen(false)}>
                                        Batal
                                    </Button>
                                    <Button type="submit" disabled={syncEkskulForm.processing}>
                                        {syncEkskulForm.processing ? 'Menyimpan...' : 'Simpan Pemetaan Ekskul'}
                                    </Button>
                                </DialogFooter>
                            </form>
                        </TabsContent>
                    </Tabs>
                </DialogContent>
            </Dialog>

            {/* Delete Alert Dialog */}
            <AlertDialog open={!!deletingItem} onOpenChange={() => setDeletingItem(null)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Hapus Kurikulum?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Tindakan ini akan menghapus paket kurikulum{' '}
                            <span className="font-semibold text-foreground">
                                {deletingItem?.nama_kurikulum}
                            </span>
                            . Pastikan tidak sedang dipakai oleh Tahun Ajaran.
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
