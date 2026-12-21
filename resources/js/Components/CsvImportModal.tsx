import { useEffect, useState } from 'react';
import axios from 'axios';
import { router } from '@inertiajs/react';
import CsvFileDropzone from '@/Components/CsvFileDropzone';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Progress } from '@/Components/ui/progress';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/dialog';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/Components/ui/table';
import {
    AlertTriangle,
    CheckCircle2,
    Download,
    FileSearch,
    RotateCcw,
    ShieldAlert,
    ShieldCheck,
    Upload,
} from 'lucide-react';

type DimensionKey = 'completeness' | 'uniqueness' | 'consistency' | 'validity' | 'accuracy';

interface DimensionAudit {
    key: DimensionKey;
    label: string;
    passed: number;
    failed: number;
    score: number;
}

interface RowIssue {
    row: number;
    identifier: string;
    dimensions: DimensionKey[];
    messages: string[];
}

interface AuditSummary {
    dry_run: boolean;
    entity: string;
    total_rows: number;
    valid_rows: number;
    invalid_rows: number;
    clean_percentage: number;
    dirty_percentage: number;
    overall_score: number;
    dimensions: Record<DimensionKey, DimensionAudit>;
    row_issues: RowIssue[];
}

interface PreviewResponse {
    success: boolean;
    message?: string;
    audit?: AuditSummary;
}

interface CsvImportModalProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description: string;
    templateUrl: string;
    previewUrl: string;
    importUrl: string;
}

const DIMENSION_SHORT_LABELS: Record<DimensionKey, string> = {
    completeness: 'Completeness',
    uniqueness: 'Uniqueness',
    consistency: 'Consistency',
    validity: 'Validity',
    accuracy: 'Accuracy',
};

const DIMENSION_KEYS: DimensionKey[] = [
    'completeness',
    'uniqueness',
    'consistency',
    'validity',
    'accuracy',
];

export default function CsvImportModal({
    open,
    onOpenChange,
    title,
    description,
    templateUrl,
    previewUrl,
    importUrl,
}: CsvImportModalProps) {
    const [file, setFile] = useState<File | null>(null);
    const [previewError, setPreviewError] = useState<string | undefined>(undefined);
    const [auditing, setAuditing] = useState(false);
    const [committing, setCommitting] = useState(false);
    const [audit, setAudit] = useState<AuditSummary | null>(null);
    const [dimensionFilter, setDimensionFilter] = useState<'all' | DimensionKey>('all');

    useEffect(() => {
        if (!open) {
            setFile(null);
            setPreviewError(undefined);
            setAudit(null);
            setDimensionFilter('all');
            setAuditing(false);
            setCommitting(false);
        }
    }, [open]);

    const handleFileChange = (nextFile: File | null) => {
        setFile(nextFile);
        setPreviewError(undefined);
        setAudit(null);
        setDimensionFilter('all');
    };

    const handleAuditPreview = async (e: React.FormEvent) => {
        e.preventDefault();
        if (!file || auditing || committing) return;

        setAuditing(true);
        setPreviewError(undefined);

        try {
            const formData = new FormData();
            formData.append('file', file);

            const response = await axios.post<PreviewResponse>(previewUrl, formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });

            if (!response.data.success || !response.data.audit) {
                setPreviewError(response.data.message || 'Gagal melakukan audit berkas CSV.');
                return;
            }

            setAudit(response.data.audit);
            setDimensionFilter('all');
        } catch (err: unknown) {
            if (axios.isAxiosError(err)) {
                const msg =
                    err.response?.data?.errors?.file?.[0] ||
                    err.response?.data?.message ||
                    'Berkas CSV gagal divalidasi.';
                setPreviewError(String(msg));
            } else {
                setPreviewError('Terjadi kesalahan saat mengaudit berkas CSV.');
            }
        } finally {
            setAuditing(false);
        }
    };

    const handleCommitImport = () => {
        if (!file || !audit || audit.valid_rows === 0 || committing) return;

        setCommitting(true);
        router.post(
            importUrl,
            { file },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    onOpenChange(false);
                },
                onError: (errors) => {
                    setPreviewError(errors.file || 'Gagal menyimpan data CSV ke sistem.');
                },
                onFinish: () => {
                    setCommitting(false);
                },
            }
        );
    };

    const filteredIssues = audit
        ? dimensionFilter === 'all'
            ? audit.row_issues
            : audit.row_issues.filter((issue) => issue.dimensions.includes(dimensionFilter))
        : [];

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                className={
                    audit
                        ? 'sm:max-w-4xl max-h-[90vh] overflow-y-auto'
                        : 'sm:max-w-md max-h-[90vh] overflow-y-auto'
                }
            >
                <DialogHeader>
                    <DialogTitle className="flex items-center gap-2">
                        <Upload className="h-4 w-4 text-primary" />
                        <span>{title}</span>
                    </DialogTitle>
                    <DialogDescription>
                        {audit
                            ? 'Hasil audit kualitas data pra-impor (dry-run). Belum ada baris yang disimpan ke database hingga Anda melakukan konfirmasi.'
                            : description}
                    </DialogDescription>
                </DialogHeader>

                {!audit ? (
                    <form onSubmit={handleAuditPreview} className="space-y-4">
                        <CsvFileDropzone
                            file={file}
                            onFileChange={handleFileChange}
                            error={previewError}
                        />

                        <div className="rounded-md border bg-muted/40 p-3 text-xs text-muted-foreground leading-relaxed">
                            Berkas CSV akan diaudit terlebih dahulu menggunakan 5 dimensi ISO/IEC 25012 untuk mendeteksi baris cacat dan persentasenya sebelum disimpan ke basis data master.
                        </div>

                        <div className="flex items-center justify-between text-xs pt-1">
                            <span className="text-muted-foreground">Belum punya format?</span>
                            <a
                                href={templateUrl}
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
                                onClick={() => onOpenChange(false)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                disabled={!file || auditing}
                                className="gap-1.5"
                            >
                                <FileSearch className="h-4 w-4" />
                                {auditing ? 'Mengaudit CSV...' : 'Audit Pra-Impor (Pratinjau)'}
                            </Button>
                        </DialogFooter>
                    </form>
                ) : (
                    <div className="space-y-4">
                        {/* Summary KPI Cards */}
                        <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div className="rounded-lg border p-3 bg-muted/20">
                                <div className="text-[11px] text-muted-foreground">Total Baris CSV</div>
                                <div className="text-xl font-bold font-mono text-foreground mt-0.5">
                                    {audit.total_rows}
                                </div>
                                <div className="text-[11px] text-muted-foreground truncate" title={file?.name}>
                                    {file?.name}
                                </div>
                            </div>
                            <div className="rounded-lg border border-emerald-200 dark:border-emerald-900/60 p-3 bg-emerald-50/50 dark:bg-emerald-950/20">
                                <div className="text-[11px] text-emerald-700 dark:text-emerald-400">
                                    Data Bersih (Lolos)
                                </div>
                                <div className="text-xl font-bold font-mono text-emerald-700 dark:text-emerald-300 mt-0.5">
                                    {audit.valid_rows}{' '}
                                    <span className="text-xs font-semibold">
                                        ({audit.clean_percentage}%)
                                    </span>
                                </div>
                                <div className="text-[11px] text-emerald-600/80 dark:text-emerald-400/80">
                                    Siap disimpan
                                </div>
                            </div>
                            <div className="rounded-lg border border-amber-200 dark:border-amber-900/60 p-3 bg-amber-50/50 dark:bg-amber-950/20">
                                <div className="text-[11px] text-amber-800 dark:text-amber-400">
                                    Data Cacat (Ditolak)
                                </div>
                                <div className="text-xl font-bold font-mono text-amber-700 dark:text-amber-300 mt-0.5">
                                    {audit.invalid_rows}{' '}
                                    <span className="text-xs font-semibold">
                                        ({audit.dirty_percentage}%)
                                    </span>
                                </div>
                                <div className="text-[11px] text-amber-700/80 dark:text-amber-400/80">
                                    Tertahan Pre-Validation
                                </div>
                            </div>
                            <div className="rounded-lg border p-3 bg-muted/20">
                                <div className="text-[11px] text-muted-foreground">Skor Kualitas Data</div>
                                <div className="text-xl font-bold font-mono text-foreground mt-0.5">
                                    {audit.overall_score}%
                                </div>
                                <div className="text-[11px] text-muted-foreground">
                                    Rata-rata 5 Dimensi
                                </div>
                            </div>
                        </div>

                        {/* 5 ISO/IEC 25012 Dimension Scores */}
                        <div className="rounded-lg border p-3 space-y-2.5">
                            <div className="flex items-center justify-between">
                                <span className="text-xs font-semibold text-foreground">
                                    Rincian Skor Pre-Validation 5 Dimensi ISO/IEC 25012
                                </span>
                                <Badge variant={audit.overall_score >= 95 ? 'default' : 'secondary'}>
                                    {audit.overall_score >= 95 ? 'Bersih / Layak' : 'Terdeteksi Anomali'}
                                </Badge>
                            </div>
                            <div className="grid grid-cols-1 sm:grid-cols-5 gap-2.5">
                                {DIMENSION_KEYS.map((key) => {
                                    const dim = audit.dimensions[key];
                                    return (
                                        <div key={key} className="rounded-md border bg-background p-2.5 space-y-1.5">
                                            <div className="flex items-center justify-between text-[11px]">
                                                <span className="font-medium text-foreground">
                                                    {DIMENSION_SHORT_LABELS[key]}
                                                </span>
                                                <span className="font-mono font-semibold">
                                                    {dim?.score ?? 100}%
                                                </span>
                                            </div>
                                            <Progress value={dim?.score ?? 100} />
                                            <div className="flex justify-between text-[10px] text-muted-foreground">
                                                <span>Lolos: {dim?.passed ?? 0}</span>
                                                <span className={(dim?.failed ?? 0) > 0 ? 'text-destructive font-medium' : ''}>
                                                    Cacat: {dim?.failed ?? 0}
                                                </span>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        </div>

                        {/* Clean Banner or Issue Log Table */}
                        {audit.row_issues.length === 0 ? (
                            <div className="rounded-lg border border-emerald-200 bg-emerald-50/70 dark:border-emerald-900 dark:bg-emerald-950/30 p-4 flex items-center gap-3">
                                <ShieldCheck className="h-5 w-5 text-emerald-600 shrink-0" />
                                <div className="text-xs text-emerald-800 dark:text-emerald-200">
                                    <strong>100% Data Valid:</strong> Seluruh {audit.total_rows} baris pada berkas CSV memenuhi seluruh dimensi validasi dan siap disimpan ke database.
                                </div>
                            </div>
                        ) : (
                            <div className="space-y-2.5">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div className="flex items-center gap-1.5 text-xs font-semibold text-foreground">
                                        <ShieldAlert className="h-4 w-4 text-amber-600" />
                                        <span>Daftar Baris Cacat yang Ditolak Sebelum Simpan ({filteredIssues.length})</span>
                                    </div>
                                    <div className="flex flex-wrap gap-1">
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant={dimensionFilter === 'all' ? 'default' : 'outline'}
                                            className="h-7 px-2 text-[11px]"
                                            onClick={() => setDimensionFilter('all')}
                                        >
                                            Semua ({audit.row_issues.length})
                                        </Button>
                                        {DIMENSION_KEYS.map((key) => {
                                            const failCount = audit.dimensions[key]?.failed ?? 0;
                                            if (failCount === 0) return null;
                                            return (
                                                <Button
                                                    key={key}
                                                    type="button"
                                                    size="sm"
                                                    variant={dimensionFilter === key ? 'default' : 'outline'}
                                                    className="h-7 px-2 text-[11px]"
                                                    onClick={() => setDimensionFilter(key)}
                                                >
                                                    {DIMENSION_SHORT_LABELS[key]} ({failCount})
                                                </Button>
                                            );
                                        })}
                                    </div>
                                </div>

                                <div className="rounded-md border max-h-64 overflow-y-auto">
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead className="w-16">Baris</TableHead>
                                                <TableHead className="w-40">Identitas</TableHead>
                                                <TableHead className="w-44">Dimensi Pelanggaran</TableHead>
                                                <TableHead>Alasan Validasi</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {filteredIssues.map((issue) => (
                                                <TableRow key={issue.row}>
                                                    <TableCell className="font-mono text-xs font-semibold">
                                                        #{issue.row}
                                                    </TableCell>
                                                    <TableCell className="text-xs font-medium break-words">
                                                        {issue.identifier}
                                                    </TableCell>
                                                    <TableCell>
                                                        <div className="flex flex-wrap gap-1">
                                                            {issue.dimensions.map((d) => (
                                                                <Badge
                                                                    key={d}
                                                                    variant="destructive"
                                                                    className="text-[10px] px-1.5 py-0"
                                                                >
                                                                    {DIMENSION_SHORT_LABELS[d]}
                                                                </Badge>
                                                            ))}
                                                        </div>
                                                    </TableCell>
                                                    <TableCell className="text-xs text-muted-foreground">
                                                        {issue.messages.join('; ')}
                                                    </TableCell>
                                                </TableRow>
                                            ))}
                                        </TableBody>
                                    </Table>
                                </div>
                            </div>
                        )}

                        {previewError && (
                            <div className="rounded-md border border-destructive/40 bg-destructive/10 p-2.5 text-xs text-destructive flex items-center gap-2">
                                <AlertTriangle className="h-4 w-4 shrink-0" />
                                <span>{previewError}</span>
                            </div>
                        )}

                        <DialogFooter className="flex flex-col sm:flex-row sm:justify-between gap-2 pt-2">
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={() => handleFileChange(null)}
                                disabled={committing}
                                className="gap-1.5 sm:mr-auto"
                            >
                                <RotateCcw className="h-3.5 w-3.5" />
                                Pilih Berkas Lain
                            </Button>
                            <div className="flex items-center justify-end gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => onOpenChange(false)}
                                    disabled={committing}
                                >
                                    Tutup
                                </Button>
                                <Button
                                    type="button"
                                    onClick={handleCommitImport}
                                    disabled={audit.valid_rows === 0 || committing}
                                    className="gap-1.5"
                                >
                                    <CheckCircle2 className="h-4 w-4" />
                                    {committing
                                        ? 'Menyimpan Data Valid...'
                                        : audit.valid_rows === 0
                                            ? 'Tidak Ada Baris Valid untuk Disimpan'
                                            : `Simpan ${audit.valid_rows} Data Valid ke Sistem`}
                                </Button>
                            </div>
                        </DialogFooter>
                    </div>
                )}
            </DialogContent>
        </Dialog>
    );
}
