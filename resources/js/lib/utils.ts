export { cn } from "cn"

const JENJANG_LABELS: Record<string, string> = {
    TPA: 'TPA',
    PG: 'PG',
    TK: 'TK',
    SD: 'SD',
    SMP: 'SMP',
    SMA: 'SMA',
    SMP_BOARDING: 'SMP Boarding',
    SMA_BOARDING: 'SMA Boarding',
};

export function formatJenjangLabel(jenjang?: string | null): string {
    if (!jenjang) {
        return '-';
    }

    return JENJANG_LABELS[jenjang] ?? jenjang.replace(/_/g, ' ');
}
