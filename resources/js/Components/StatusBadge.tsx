import { ReactNode } from 'react';
import { Badge } from '@/Components/ui/badge';
import { cn } from '@/lib/utils';

export type StatusTone = 'success' | 'neutral' | 'info' | 'warning' | 'danger';

const TONE_CLASSES: Record<StatusTone, string> = {
    success:
        'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800/60 dark:bg-emerald-950/40 dark:text-emerald-400',
    neutral:
        'border-neutral-200 bg-neutral-100 text-neutral-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-400',
    info:
        'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-800/60 dark:bg-sky-950/40 dark:text-sky-400',
    warning:
        'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-400',
    danger:
        'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-800/60 dark:bg-rose-950/40 dark:text-rose-400',
};

const STATUS_MAP: Record<string, { label: string; tone: StatusTone }> = {
    aktif: { label: 'Aktif', tone: 'success' },
    non_aktif: { label: 'Non-Aktif', tone: 'neutral' },
    'non-aktif': { label: 'Non-Aktif', tone: 'neutral' },
    nonaktif: { label: 'Non-Aktif', tone: 'neutral' },
    tidak_aktif: { label: 'Tidak Aktif', tone: 'neutral' },
    lulus: { label: 'Lulus', tone: 'info' },
    mutasi: { label: 'Mutasi', tone: 'warning' },
    pindah: { label: 'Pindah', tone: 'warning' },
    keluar: { label: 'Keluar', tone: 'danger' },
    baik: { label: 'Baik', tone: 'success' },
    rusak_ringan: { label: 'Rusak Ringan', tone: 'warning' },
    rusak_berat: { label: 'Rusak Berat', tone: 'danger' },
};

interface StatusBadgeProps {
    status: string | boolean;
    label?: string;
    tone?: StatusTone;
    icon?: ReactNode;
    className?: string;
}

export default function StatusBadge({
    status,
    label,
    tone,
    icon,
    className,
}: StatusBadgeProps) {
    const key =
        typeof status === 'boolean'
            ? status
                ? 'aktif'
                : 'non_aktif'
            : status.toLowerCase();

    const mapped = STATUS_MAP[key];
    const resolvedTone = tone ?? mapped?.tone ?? 'neutral';
    const resolvedLabel = label ?? mapped?.label ?? status.toString();

    return (
        <Badge
            variant="outline"
            className={cn(TONE_CLASSES[resolvedTone], icon ? 'gap-1' : '', className)}
        >
            {icon}
            {resolvedLabel}
        </Badge>
    );
}
