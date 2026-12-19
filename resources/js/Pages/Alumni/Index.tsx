import { useEffect, useRef, useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { toast } from 'sonner';
import { Alumni, PaginatedData, Siswa } from '@/types';
import Pagination from '@/Components/Pagination';
import CsvFileDropzone from '@/Components/CsvFileDropzone';
import StatusBadge from '@/Components/StatusBadge';
import AlumniDetailDialog from '@/Components/Alumni/AlumniDetailDialog';
import AlumniBiodataSection from '@/Components/Alumni/AlumniBiodataSection';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Badge } from '@/Components/ui/badge';
import { Textarea } from '@/Components/ui/textarea';
import { Checkbox } from '@/Components/ui/checkbox';
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card';
import { checkAlumniSelectOption, formatJenjangLabel } from '@/lib/utils';
import {
    Tabs,
    TabsContent,
    TabsList,
    TabsTrigger,
} from '@/Components/ui/tabs';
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
    Award,
    CheckCircle2,
    Download,
    Edit2,
    Eye,
    Phone,
    Plus,
    Search,
    Trash2,
    Upload,
    X,
} from 'lucide-react';

interface UnitOption {
    id: number;
    kode_unit: string;
    nama_unit: string;
    jenjang: string;
}

interface OrangTuaOption {
    id: number;
    nama_ayah?: string;
    nama_ibu?: string;
    nama_wali?: string;
    telepon: string;
}

interface SiswaOption extends Siswa {
    alumni?: Alumni[];
}

interface Props {
    alumni: PaginatedData<Alumni>;
    units: UnitOption[];
    jenjangOptions: Record<string, string>;
    tahunLulusOptions: number[];
    orangTuaList: OrangTuaOption[];
    siswaOptions: SiswaOption[];
    filters: {
        search?: string;
        unit_id?: string;
        jenjang_lulus?: string;
        tahun_lulus?: string;
        status_siswa?: string;
        latest_only?: string | boolean;
        per_page?: string;
    };
    isOperator?: boolean;
}

export default function AlumniIndex({
    alumni,
    units,
    jenjangOptions,
    tahunLulusOptions,
    orangTuaList,
    siswaOptions,
    filters,
    isOperator = false,
}: Props) {
    const currentYear = new Date().getFullYear();

    const [search, setSearch] = useState(filters.search || '');
    const [unitFilter, setUnitFilter] = useState(filters.unit_id || 'all');
    const [jenjangFilter, setJenjangFilter] = useState(filters.jenjang_lulus || 'all');
    const [tahunFilter, setTahunFilter] = useState(filters.tahun_lulus || 'all');
    const [statusSiswaFilter, setStatusSiswaFilter] = useState(filters.status_siswa || 'all');
    const [latestOnly, setLatestOnly] = useState(Boolean(filters.latest_only));
    const [perPage, setPerPage] = useState(filters.per_page || '10');

    const [isFormOpen, setIsFormOpen] = useState(false);
    const [isImportOpen, setIsImportOpen] = useState(false);
    const [editingAlumni, setEditingAlumni] = useState<Alumni | null>(null);
    const [deletingAlumni, setDeletingAlumni] = useState<Alumni | null>(null);
    const [viewingAlumni, setViewingAlumni] = useState<Alumni | null>(null);

    const [createMode, setCreateMode] = useState<'existing' | 'new'>('existing');
    const [siswaSearch, setSiswaSearch] = useState('');
    const [availableSiswa, setAvailableSiswa] = useState<SiswaOption[]>(siswaOptions);
    const [isSearchingSiswa, setIsSearchingSiswa] = useState(false);
    const [selectedSiswa, setSelectedSiswa] = useState<SiswaOption | null>(null);

    const [photoPreview, setPhotoPreview] = useState<string | null>(null);
    const [hapusFoto, setHapusFoto] = useState(false);
    const fileInputRef = useRef<HTMLInputElement>(null);
    const isInitialSearch = useRef(true);

    const { data, setData, post, processing, errors, reset, clearErrors, transform } = useForm({
        siswa_id: '',
        unit_id: units[0]?.id?.toString() || '',
        tahun_lulus: currentYear,
        mark_siswa_lulus: true,
        catatan: '',
        nisn: '',
        nis: '',
        nik: '',
        nama_lengkap: '',
        nama_panggilan: '',
        jenis_kelamin: 'L' as 'L' | 'P',
        tempat_lahir: 'Purwokerto',
        tanggal_lahir: '',
        agama: 'Islam',
        orang_tua_id: '',
        no_hp: '',
        alamat: '',
        angkatan: '' as string | number,
        foto: null as File | null,
        username: '',
        password: '',
    });

    const importForm = useForm({
        file: null as File | null,
    });

    const applyFilter = (params: Record<string, string | boolean | undefined>) => {
        const nextLatest = params.latest_only !== undefined ? Boolean(params.latest_only) : latestOnly;
        router.get(
            route('alumni.index'),
            {
                search: search || undefined,
                unit_id: unitFilter !== 'all' ? unitFilter : undefined,
                jenjang_lulus: jenjangFilter !== 'all' ? jenjangFilter : undefined,
                tahun_lulus: tahunFilter !== 'all' ? tahunFilter : undefined,
                status_siswa: statusSiswaFilter !== 'all' ? statusSiswaFilter : undefined,
                latest_only: nextLatest ? '1' : undefined,
                per_page: perPage !== '10' ? perPage : undefined,
                ...params,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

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

    useEffect(() => {
        if (!isFormOpen || editingAlumni || createMode !== 'existing') {
            return;
        }

        const trimmed = siswaSearch.trim();
        if (!trimmed) {
            setAvailableSiswa(siswaOptions);
            return;
        }

        const controller = new AbortController();
        const timer = setTimeout(async () => {
            setIsSearchingSiswa(true);
            try {
                const res = await fetch(
                    `${route('alumni.siswa-options')}?search=${encodeURIComponent(trimmed)}`,
                    { signal: controller.signal, headers: { Accept: 'application/json' } }
                );
                if (res.ok) {
                    const json = await res.json();
                    setAvailableSiswa(Array.isArray(json.data) ? json.data : []);
                }
            } catch (err) {
                if ((err as Error).name !== 'AbortError') {
                    setAvailableSiswa([]);
                }
            } finally {
                setIsSearchingSiswa(false);
            }
        }, 250);

        return () => {
            clearTimeout(timer);
            controller.abort();
        };
    }, [siswaSearch, isFormOpen, editingAlumni, createMode]);

    const openCreateModal = () => {
        setEditingAlumni(null);
        setCreateMode('existing');
        setSelectedSiswa(null);
        setSiswaSearch('');
        setAvailableSiswa(siswaOptions);
        setPhotoPreview(null);
        setHapusFoto(false);
        if (fileInputRef.current) fileInputRef.current.value = '';
        reset();
        clearErrors();
        setData('unit_id', units[0]?.id?.toString() || '');
        setIsFormOpen(true);
    };

    const openEditModal = (item: Alumni) => {
        const siswa = item.siswa;
        setEditingAlumni(item);
        setSelectedSiswa(null);
        setPhotoPreview(siswa?.foto_url || null);
        setHapusFoto(false);
        if (fileInputRef.current) fileInputRef.current.value = '';
        clearErrors();
        setData({
            siswa_id: item.siswa_id.toString(),
            unit_id: item.unit_id.toString(),
            tahun_lulus: item.tahun_lulus,
            mark_siswa_lulus: false,
            catatan: item.catatan || '',
            nisn: siswa?.nisn || '',
            nis: siswa?.nis || '',
            nik: siswa?.nik || '',
            nama_lengkap: siswa?.nama_lengkap || '',
            nama_panggilan: siswa?.nama_panggilan || '',
            jenis_kelamin: siswa?.jenis_kelamin || 'L',
            tempat_lahir: siswa?.tempat_lahir || 'Purwokerto',
            tanggal_lahir: siswa?.tanggal_lahir ? siswa.tanggal_lahir.substring(0, 10) : '',
            agama: siswa?.agama || 'Islam',
            orang_tua_id: siswa?.orang_tua_id ? siswa.orang_tua_id.toString() : '',
            no_hp: siswa?.no_hp || '',
            alamat: siswa?.alamat || '',
            angkatan: siswa?.angkatan ?? item.tahun_lulus,
            foto: null,
            username: '',
            password: '',
        });
        setIsFormOpen(true);
    };

    const buildBiodataPayload = (currentData: typeof data, isUpdate: boolean) => ({
        unit_id: currentData.unit_id,
        tahun_lulus: currentData.tahun_lulus,
        catatan: currentData.catatan,
        nisn: currentData.nisn,
        nis: currentData.nis,
        nik: currentData.nik,
        nama_lengkap: currentData.nama_lengkap,
        nama_panggilan: currentData.nama_panggilan,
        jenis_kelamin: currentData.jenis_kelamin,
        tempat_lahir: currentData.tempat_lahir,
        tanggal_lahir: currentData.tanggal_lahir,
        agama: currentData.agama,
        orang_tua_id: currentData.orang_tua_id,
        no_hp: currentData.no_hp,
        alamat: currentData.alamat,
        angkatan: currentData.angkatan || currentData.tahun_lulus,
        foto: currentData.foto,
        username: currentData.username,
        password: currentData.password,
        ...(isUpdate ? { _method: 'put', hapus_foto: hapusFoto ? 1 : 0 } : { hapus_foto: 0 }),
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        const onError = (errs: Record<string, string>) => {
            const firstMsg = Object.values(errs)[0];
            if (firstMsg) toast.error(String(firstMsg));
        };

        if (editingAlumni) {
            transform((currentData) => buildBiodataPayload(currentData, true));
            post(route('alumni.update', editingAlumni.id), {
                forceFormData: true,
                preserveScroll: true,
                headers: { 'X-HTTP-Method-Override': 'PUT' },
                onSuccess: () => {
                    setIsFormOpen(false);
                    setPhotoPreview(null);
                    setHapusFoto(false);
                    reset();
                },
                onError,
            });
            return;
        }

        if (createMode === 'existing') {
            transform((currentData) => ({
                siswa_id: currentData.siswa_id,
                unit_id: currentData.unit_id,
                tahun_lulus: currentData.tahun_lulus,
                mark_siswa_lulus: currentData.mark_siswa_lulus ? 1 : 0,
                catatan: currentData.catatan,
            }));
            post(route('alumni.store'), {
                preserveScroll: true,
                onSuccess: () => {
                    setIsFormOpen(false);
                    setSelectedSiswa(null);
                    reset();
                },
                onError,
            });
            return;
        }

        transform((currentData) => buildBiodataPayload(currentData, false));
        post(route('alumni.store'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setIsFormOpen(false);
                setPhotoPreview(null);
                reset();
            },
            onError,
        });
    };

    const handleImportSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!importForm.data.file) return;

        importForm.post(route('alumni.import'), {
            onSuccess: () => {
                setIsImportOpen(false);
                importForm.reset();
            },
        });
    };

    const handleDelete = () => {
        if (!deletingAlumni) return;
        router.delete(route('alumni.destroy', deletingAlumni.id), {
            onSuccess: () => setDeletingAlumni(null),
        });
    };

    const handleExport = () => {
        const queryParams = new URLSearchParams();
        if (search) queryParams.append('search', search);
        if (unitFilter !== 'all') queryParams.append('unit_id', unitFilter);
        if (jenjangFilter !== 'all') queryParams.append('jenjang_lulus', jenjangFilter);
        if (tahunFilter !== 'all') queryParams.append('tahun_lulus', tahunFilter);
        if (statusSiswaFilter !== 'all') queryParams.append('status_siswa', statusSiswaFilter);
        if (latestOnly) queryParams.append('latest_only', '1');

        window.location.href = `${route('alumni.export')}?${queryParams.toString()}`;
    };

    const showMarkLulusToggle =
        createMode === 'existing' &&
        selectedSiswa !== null &&
        selectedSiswa.status === 'aktif' &&
        selectedSiswa.unit_id.toString() === data.unit_id;

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center gap-2">
                    <Award className="h-5 w-5 text-muted-foreground" />
                    <h2 className="text-lg font-semibold tracking-tight text-foreground">
                        Master Data Alumni
                    </h2>
                </div>
            }
        >
            <Head title="Master Data Alumni" />

            <div className="space-y-6">
                <Card className="shadow-xs">
                    <CardHeader className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <CardTitle className="text-base font-semibold">
                                Buku Induk Alumni Terpusat
                            </CardTitle>
                            <p className="text-xs text-muted-foreground">
                                Terhubung ke identitas tunggal siswa, riwayat jenjang kelulusan terakhir, serta akun SSO Portal Alumni
                            </p>
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={handleExport}
                                className="gap-2 cursor-pointer"
                            >
                                <Download className="h-4 w-4" /> Ekspor CSV
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() => setIsImportOpen(true)}
                                className="gap-2 cursor-pointer"
                            >
                                <Upload className="h-4 w-4" /> Impor Masal
                            </Button>
                            <Button onClick={openCreateModal} size="sm" className="gap-2 cursor-pointer">
                                <Plus className="h-4 w-4" /> Tambah Alumni
                            </Button>
                        </div>
                    </CardHeader>

                    <CardContent className="space-y-4">
                        {/* Search & Filters */}
                        <div className="flex flex-col sm:flex-row sm:flex-wrap gap-3 items-stretch sm:items-center">
                            <div className="relative flex-1 min-w-0 sm:min-w-[220px]">
                                <Search className="absolute left-3 top-2.5 h-4 w-4 text-muted-foreground" />
                                <Input
                                    placeholder="Cari NISN, NIK, NIS, nama, no. HP, atau catatan..."
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    className="pl-9"
                                />
                            </div>

                            {!isOperator && (
                                <div className="w-full sm:w-44">
                                    <Select
                                        value={unitFilter}
                                        onValueChange={(val) => {
                                            setUnitFilter(val);
                                            applyFilter({ unit_id: val !== 'all' ? val : undefined });
                                        }}
                                    >
                                        <SelectTrigger>
                                            <SelectValue placeholder="Unit Lulus" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="all">Semua Unit Lulus</SelectItem>
                                            {units.map((u) => (
                                                <SelectItem key={u.id} value={u.id.toString()}>
                                                    {u.kode_unit} - {u.nama_unit}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            )}

                            <div className="w-full sm:w-36">
                                <Select
                                    value={jenjangFilter}
                                    onValueChange={(val) => {
                                        setJenjangFilter(val);
                                        applyFilter({ jenjang_lulus: val !== 'all' ? val : undefined });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Jenjang" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Semua Jenjang</SelectItem>
                                        {Object.entries(jenjangOptions).map(([key, label]) => (
                                            <SelectItem key={key} value={key}>
                                                {label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="w-full sm:w-32">
                                <Select
                                    value={tahunFilter}
                                    onValueChange={(val) => {
                                        setTahunFilter(val);
                                        applyFilter({ tahun_lulus: val !== 'all' ? val : undefined });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Tahun Lulus" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Semua Tahun</SelectItem>
                                        {tahunLulusOptions.map((year) => (
                                            <SelectItem key={year} value={year.toString()}>
                                                Lulus {year}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="w-full sm:w-44">
                                <Select
                                    value={statusSiswaFilter}
                                    onValueChange={(val) => {
                                        setStatusSiswaFilter(val);
                                        applyFilter({ status_siswa: val !== 'all' ? val : undefined });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Status Terkini" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Semua Status</SelectItem>
                                        <SelectItem value="lulus">Lulus Penuh</SelectItem>
                                        <SelectItem value="aktif">Masih Aktif Jenjang Lanjut</SelectItem>
                                        <SelectItem value="mutasi">Mutasi</SelectItem>
                                        <SelectItem value="keluar">Keluar</SelectItem>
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

                            <label className="flex items-center gap-2 rounded-md border px-3 py-2 text-xs font-medium cursor-pointer select-none">
                                <Checkbox
                                    checked={latestOnly}
                                    onCheckedChange={(checked) => {
                                        const next = checked === true;
                                        setLatestOnly(next);
                                        applyFilter({ latest_only: next ? '1' : undefined });
                                    }}
                                />
                                <span>Hanya Jenjang Terakhir</span>
                            </label>
                        </div>

                        {/* Table */}
                        <div className="rounded-md border overflow-hidden">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Identitas Alumni</TableHead>
                                        <TableHead>Unit & Jenjang Lulus</TableHead>
                                        <TableHead className="text-center">Tahun Lulus</TableHead>
                                        <TableHead>Jenjang Terakhir & Status</TableHead>
                                        <TableHead>Akun SSO</TableHead>
                                        <TableHead className="text-right">Aksi</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {alumni.data.length === 0 ? (
                                        <TableRow>
                                            <TableCell colSpan={6} className="h-24 text-center text-muted-foreground">
                                                Tidak ada data alumni ditemukan.
                                            </TableCell>
                                        </TableRow>
                                    ) : (
                                        alumni.data.map((item) => {
                                            const s = item.siswa;
                                            const latest = s?.latest_alumni;
                                            const isStillActiveNextJenjang = s?.status === 'aktif';

                                            return (
                                                <TableRow key={item.id}>
                                                    <TableCell>
                                                        <div className="flex items-center gap-3">
                                                            <Avatar className="h-9 w-9 border border-border shrink-0">
                                                                {s?.foto_url && (
                                                                    <AvatarImage src={s.foto_url} alt={s.nama_lengkap} />
                                                                )}
                                                                <AvatarFallback className="text-xs font-semibold uppercase bg-muted">
                                                                    {(s?.nama_lengkap || 'AL').substring(0, 2)}
                                                                </AvatarFallback>
                                                            </Avatar>
                                                            <div>
                                                                <div className="font-medium text-foreground">
                                                                    {s?.nama_lengkap || `Siswa #${item.siswa_id}`} ({s?.jenis_kelamin || '-'})
                                                                </div>
                                                                <div className="text-[11px] text-muted-foreground font-mono">
                                                                    NISN: {s?.nisn || '-'} {s?.nis ? `• NIS: ${s.nis}` : ''}
                                                                </div>
                                                                {s?.no_hp && (
                                                                    <div className="text-[11px] text-muted-foreground font-mono flex items-center gap-1">
                                                                        <Phone className="h-3 w-3 shrink-0" />
                                                                        <span>{s.no_hp}</span>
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
                                                            <span className="text-[11px] text-muted-foreground">
                                                                {item.jenjang_lulus_label || formatJenjangLabel(item.jenjang_lulus)}
                                                            </span>
                                                        </div>
                                                    </TableCell>
                                                    <TableCell className="text-center font-semibold text-xs">
                                                        {item.tahun_lulus}
                                                    </TableCell>
                                                    <TableCell>
                                                        <div className="space-y-1">
                                                            <div className="text-xs font-medium text-foreground">
                                                                {latest
                                                                    ? `${formatJenjangLabel(latest.jenjang_lulus)} (${latest.tahun_lulus})`
                                                                    : `${formatJenjangLabel(item.jenjang_lulus)} (${item.tahun_lulus})`}
                                                            </div>
                                                            {isStillActiveNextJenjang ? (
                                                                <Badge
                                                                    variant="outline"
                                                                    className="text-[10px] border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800/60 dark:bg-emerald-950/40 dark:text-emerald-400"
                                                                >
                                                                    Aktif Siswa: {s?.unit?.kode_unit || formatJenjangLabel(s?.unit?.jenjang)}
                                                                </Badge>
                                                            ) : s?.status ? (
                                                                <StatusBadge status={s.status} className="text-[10px]" />
                                                            ) : null}
                                                        </div>
                                                    </TableCell>
                                                    <TableCell>
                                                        {s?.user ? (
                                                            <div className="space-y-1">
                                                                <div className="text-[11px] font-mono text-muted-foreground">
                                                                    @{s.user.username || '-'}
                                                                </div>
                                                                <div className="flex flex-wrap items-center gap-1">
                                                                    <StatusBadge status={Boolean(s.user.is_aktif)} className="text-[10px]" />
                                                                    <Badge variant="secondary" className="text-[10px] capitalize">
                                                                        {isStillActiveNextJenjang ? 'siswa + alumni' : (s.user.role || 'alumni')}
                                                                    </Badge>
                                                                </div>
                                                            </div>
                                                        ) : (
                                                            <span className="text-xs text-muted-foreground italic">-</span>
                                                        )}
                                                    </TableCell>
                                                    <TableCell className="text-right">
                                                        <div className="flex justify-end gap-1">
                                                            <Button
                                                                variant="ghost"
                                                                size="icon"
                                                                className="h-8 w-8 text-muted-foreground hover:text-foreground"
                                                                title="Lihat Detail Alumni"
                                                                onClick={() => setViewingAlumni(item)}
                                                            >
                                                                <Eye className="h-4 w-4" />
                                                            </Button>
                                                            <Button
                                                                variant="ghost"
                                                                size="icon"
                                                                className="h-8 w-8 text-muted-foreground hover:text-foreground"
                                                                title="Ubah Data Alumni"
                                                                onClick={() => openEditModal(item)}
                                                            >
                                                                <Edit2 className="h-4 w-4" />
                                                            </Button>
                                                            <Button
                                                                variant="ghost"
                                                                size="icon"
                                                                className="h-8 w-8 text-destructive hover:text-destructive"
                                                                title="Hapus Catatan Alumni"
                                                                onClick={() => setDeletingAlumni(item)}
                                                            >
                                                                <Trash2 className="h-4 w-4" />
                                                            </Button>
                                                        </div>
                                                    </TableCell>
                                                </TableRow>
                                            );
                                        })
                                    )}
                                </TableBody>
                            </Table>
                        </div>

                        <Pagination
                            links={alumni.links}
                            from={alumni.from}
                            to={alumni.to}
                            total={alumni.total}
                        />
                    </CardContent>
                </Card>
            </div>

            <AlumniDetailDialog alumni={viewingAlumni} onClose={() => setViewingAlumni(null)} />

            {/* Import Dialog */}
            <Dialog open={isImportOpen} onOpenChange={setIsImportOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Impor Data Alumni (Masal)</DialogTitle>
                        <DialogDescription>
                            Unggah CSV berisi data alumni baru maupun siswa yang sudah terdaftar (dicocokkan via NISN).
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
                                href={route('alumni.template')}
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

            {/* Create / Edit Dialog */}
            <Dialog
                open={isFormOpen}
                onOpenChange={(open) => {
                    setIsFormOpen(open);
                    if (!open) {
                        setPhotoPreview(null);
                        setHapusFoto(false);
                        setSelectedSiswa(null);
                        if (fileInputRef.current) fileInputRef.current.value = '';
                        clearErrors();
                    }
                }}
            >
                <DialogContent className="sm:max-w-xl max-h-[90vh] overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle>
                            {editingAlumni ? 'Ubah Data Alumni' : 'Tambah Data Alumni'}
                        </DialogTitle>
                        <DialogDescription>
                            {editingAlumni
                                ? 'Perbarui informasi kelulusan serta biodata bersama yang terhubung ke identitas siswa.'
                                : 'Tautkan siswa yang sudah terdaftar di MDM atau daftarkan alumni angkatan lama secara lengkap.'}
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        {!editingAlumni && (
                            <Tabs
                                value={createMode}
                                onValueChange={(v) => {
                                    setCreateMode(v as 'existing' | 'new');
                                    clearErrors();
                                }}
                            >
                                <TabsList className="grid w-full grid-cols-2">
                                    <TabsTrigger value="existing">Pilih Siswa Terdaftar</TabsTrigger>
                                    <TabsTrigger value="new">Input Alumni Baru (Angkatan Lama)</TabsTrigger>
                                </TabsList>

                                <TabsContent value="existing" className="space-y-3 pt-2">
                                    {!selectedSiswa ? (
                                        <div className="space-y-2">
                                            <Label htmlFor="search-existing-siswa">Cari Siswa di MDM *</Label>
                                            <div className="relative">
                                                <Search className="absolute left-3 top-2.5 h-4 w-4 text-muted-foreground" />
                                                <Input
                                                    id="search-existing-siswa"
                                                    placeholder="Ketik nama, NISN, atau NIS siswa (misal alumni SMP yg kini aktif SMA)..."
                                                    value={siswaSearch}
                                                    onChange={(e) => setSiswaSearch(e.target.value)}
                                                    className="pl-9"
                                                />
                                            </div>
                                            {errors.siswa_id && (
                                                <p className="text-xs text-destructive">{errors.siswa_id}</p>
                                            )}
                                            <div className="max-h-48 overflow-y-auto rounded-md border divide-y">
                                                {isSearchingSiswa ? (
                                                    <div className="p-4 text-center text-xs text-muted-foreground">
                                                        Mencari siswa...
                                                    </div>
                                                ) : availableSiswa.length === 0 ? (
                                                    <div className="p-4 text-center text-xs text-muted-foreground">
                                                        Tidak ada siswa yang cocok. Gunakan tab "Input Alumni Baru" jika belum ada di MDM.
                                                    </div>
                                                ) : (
                                                    availableSiswa.map((s) => {
                                                        const alreadyInUnit = Boolean(
                                                            s.alumni?.some((a) => a.unit_id.toString() === data.unit_id)
                                                        );
                                                        return (
                                                            <button
                                                                key={s.id}
                                                                type="button"
                                                                disabled={alreadyInUnit}
                                                                onClick={() => {
                                                                    setSelectedSiswa(s);
                                                                    setData((prev) => {
                                                                        const currentTargetUnit = units.find(
                                                                            (u) => u.id.toString() === prev.unit_id
                                                                        );
                                                                        const isCurrentValid =
                                                                            currentTargetUnit !== undefined &&
                                                                            !checkAlumniSelectOption(s, currentTargetUnit).disabled;
                                                                        const studentCurrentUnit = units.find(
                                                                            (u) => u.id === s.unit_id
                                                                        );
                                                                        const fallbackUnit =
                                                                            studentCurrentUnit &&
                                                                            !checkAlumniSelectOption(s, studentCurrentUnit).disabled
                                                                                ? studentCurrentUnit
                                                                                : units.find(
                                                                                      (u) => !checkAlumniSelectOption(s, u).disabled
                                                                                  );
                                                                        const nextUnitId = isCurrentValid
                                                                            ? prev.unit_id
                                                                            : fallbackUnit
                                                                              ? fallbackUnit.id.toString()
                                                                              : isOperator
                                                                                ? prev.unit_id
                                                                                : '';

                                                                        return {
                                                                            ...prev,
                                                                            siswa_id: s.id.toString(),
                                                                            unit_id: nextUnitId,
                                                                            mark_siswa_lulus:
                                                                                Boolean(nextUnitId) &&
                                                                                s.status === 'aktif' &&
                                                                                s.unit_id.toString() === nextUnitId,
                                                                        };
                                                                    });
                                                                }}
                                                                className="w-full px-3 py-2 text-left text-xs hover:bg-muted/60 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-between gap-2"
                                                            >
                                                                <div>
                                                                    <div className="font-medium text-foreground">
                                                                        {s.nama_lengkap}
                                                                    </div>
                                                                    <div className="text-[11px] text-muted-foreground font-mono">
                                                                        NISN: {s.nisn} • Unit terkini: {s.unit?.kode_unit || '-'} ({s.status})
                                                                    </div>
                                                                </div>
                                                                {alreadyInUnit ? (
                                                                    <Badge variant="outline" className="text-[10px] shrink-0">
                                                                        Sudah Alumni Unit Ini
                                                                    </Badge>
                                                                ) : (
                                                                    <Badge variant="secondary" className="text-[10px] shrink-0">
                                                                        Pilih
                                                                    </Badge>
                                                                )}
                                                            </button>
                                                        );
                                                    })
                                                )}
                                            </div>
                                        </div>
                                    ) : (
                                        <div className="rounded-lg border border-primary/30 bg-primary/5 p-3 flex items-center justify-between gap-3">
                                            <div className="flex items-center gap-2.5">
                                                <CheckCircle2 className="h-4 w-4 text-primary shrink-0" />
                                                <div className="text-xs">
                                                    <div className="font-semibold text-foreground">
                                                        {selectedSiswa.nama_lengkap}
                                                    </div>
                                                    <div className="text-muted-foreground font-mono">
                                                        NISN: {selectedSiswa.nisn} • Unit Saat Ini: {selectedSiswa.unit?.kode_unit || '-'} ({selectedSiswa.status})
                                                    </div>
                                                </div>
                                            </div>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                className="h-7 px-2 text-xs gap-1"
                                                onClick={() => {
                                                    setSelectedSiswa(null);
                                                    setData('siswa_id', '');
                                                }}
                                            >
                                                <X className="h-3.5 w-3.5" /> Ganti
                                            </Button>
                                        </div>
                                    )}
                                </TabsContent>

                                <TabsContent value="new" className="pt-1">
                                    <p className="text-[11px] text-muted-foreground">
                                        Otomatis membuat identitas induk (status Lulus) sekaligus catatan alumni dan akun SSO aktif ber-role <strong>alumni</strong>.
                                    </p>
                                </TabsContent>
                            </Tabs>
                        )}

                        {/* Graduation Fields (Shared across create/edit modes) */}
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 *:min-w-0">
                            <div className="space-y-1">
                                <Label htmlFor="alumni-unit">Unit & Jenjang Kelulusan *</Label>
                                <Select
                                    value={data.unit_id}
                                    disabled={isOperator && units.length <= 1}
                                    onValueChange={(val) => {
                                        setData((prev) => ({
                                            ...prev,
                                            unit_id: val,
                                            mark_siswa_lulus:
                                                selectedSiswa !== null &&
                                                selectedSiswa.status === 'aktif' &&
                                                selectedSiswa.unit_id.toString() === val,
                                        }));
                                    }}
                                >
                                    <SelectTrigger id="alumni-unit">
                                        <SelectValue placeholder="Pilih Unit Kelulusan" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {units.map((u) => {
                                            const referenceSiswa = editingAlumni
                                                ? editingAlumni.siswa
                                                : createMode === 'existing'
                                                  ? selectedSiswa
                                                  : null;
                                            const optionState = checkAlumniSelectOption(
                                                referenceSiswa,
                                                u,
                                                editingAlumni,
                                            );

                                            return (
                                                <SelectItem
                                                    key={u.id}
                                                    value={u.id.toString()}
                                                    disabled={optionState.disabled}
                                                >
                                                    {u.kode_unit} - {u.nama_unit} ({formatJenjangLabel(u.jenjang)})
                                                    {optionState.disabled && optionState.reason
                                                        ? ` — ${optionState.reason}`
                                                        : ''}
                                                </SelectItem>
                                            );
                                        })}
                                    </SelectContent>
                                </Select>
                                {errors.unit_id && <p className="text-xs text-destructive">{errors.unit_id}</p>}
                            </div>

                            <div className="space-y-1">
                                <Label htmlFor="alumni-tahun-lulus">Tahun Lulus *</Label>
                                <Input
                                    id="alumni-tahun-lulus"
                                    type="number"
                                    min={1950}
                                    max={2035}
                                    value={data.tahun_lulus}
                                    onChange={(e) => setData('tahun_lulus', parseInt(e.target.value) || currentYear)}
                                />
                                {errors.tahun_lulus && (
                                    <p className="text-xs text-destructive">{errors.tahun_lulus}</p>
                                )}
                            </div>
                        </div>

                        {showMarkLulusToggle && (
                            <div className="flex items-start gap-2.5 rounded-md border border-sky-200 bg-sky-50/70 dark:border-sky-800/60 dark:bg-sky-950/30 p-3 text-xs">
                                <Checkbox
                                    checked={true}
                                    disabled={true}
                                    className="mt-0.5"
                                />
                                <span>
                                    Karena unit kelulusan sama dengan unit aktif siswa saat ini, status siswa pada unit ini akan otomatis diubah dari <strong>Aktif</strong> menjadi <strong>Lulus</strong>.
                                </span>
                            </div>
                        )}

                        <div className="space-y-1">
                            <Label htmlFor="alumni-catatan">Catatan Kelulusan (Opsional)</Label>
                            <Textarea
                                id="alumni-catatan"
                                rows={2}
                                placeholder="Catatan opsional terkait kelulusan..."
                                value={data.catatan}
                                onChange={(e) => setData('catatan', e.target.value)}
                            />
                            {errors.catatan && <p className="text-xs text-destructive">{errors.catatan}</p>}
                        </div>

                        {/* Biodata Fields for New Historical Alumni or Edit */}
                        {(editingAlumni || createMode === 'new') && (
                            <AlumniBiodataSection
                                data={data}
                                errors={errors}
                                setData={setData}
                                orangTuaList={orangTuaList}
                                isEditing={Boolean(editingAlumni)}
                                existingUserEmail={editingAlumni?.siswa?.user?.email}
                                originalNamaLengkap={editingAlumni?.siswa?.nama_lengkap}
                                photoPreview={photoPreview}
                                fileInputRef={fileInputRef}
                                onPhotoPreviewChange={setPhotoPreview}
                                onHapusFotoChange={setHapusFoto}
                            />
                        )}

                        <DialogFooter className="pt-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setIsFormOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                disabled={processing || (!editingAlumni && createMode === 'existing' && !data.siswa_id)}
                                className="cursor-pointer"
                            >
                                {processing ? 'Menyimpan...' : 'Simpan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Delete Confirmation */}
            <AlertDialog open={!!deletingAlumni} onOpenChange={() => setDeletingAlumni(null)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Hapus Catatan Alumni?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Tindakan ini akan menghapus catatan kelulusan{' '}
                            <span className="font-semibold text-foreground">
                                {deletingAlumni?.siswa?.nama_lengkap} ({deletingAlumni?.unit?.kode_unit}{' '}
                                {deletingAlumni?.tahun_lulus})
                            </span>
                            . Identitas induk siswa pada tabel Data Siswa tetap dipertahankan.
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
