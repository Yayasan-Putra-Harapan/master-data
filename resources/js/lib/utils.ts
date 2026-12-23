export { cn } from "cn"

const JENJANG_LABELS: Record<string, string> = {
    TPA: 'TPA',
    PG: 'PG',
    TK: 'TK',
    SD: 'SD',
    SMP: 'SMP',
    SMA: 'SMA',
};

export const JENJANG_LEVELS: Record<string, number> = {
    TPA: 1,
    PG: 2,
    TK: 3,
    SD: 4,
    SMP: 5,
    SMA: 6,
};

export function getJenjangLevel(jenjang?: string | null): number | null {
    if (!jenjang) {
        return null;
    }

    return JENJANG_LEVELS[jenjang] ?? null;
}

export const DAPODIK_PENGHASILAN_OPTIONS: readonly string[] = [
    'Tidak Berpenghasilan',
    '< Rp 500.000',
    'Rp 500.000 - Rp 999.999',
    'Rp 1.000.000 - Rp 1.999.999',
    'Rp 2.000.000 - Rp 4.999.999',
    'Rp 5.000.000 - Rp 20.000.000',
    '> Rp 20.000.000',
];

export function formatJenjangLabel(jenjang?: string | null): string {
    if (!jenjang) {
        return '-';
    }

    return JENJANG_LABELS[jenjang] ?? jenjang.replace(/_/g, ' ');
}

export function checkAlumniUnitEligibility(
    siswaUnit?: { id: number; kode_unit?: string; jenjang: string } | null,
    alumniUnit?: { id: number; kode_unit?: string; jenjang: string } | null,
): { eligible: boolean; reason?: string } {
    if (!siswaUnit || !alumniUnit) {
        return { eligible: true };
    }

    const siswaLevel = getJenjangLevel(siswaUnit.jenjang);
    const alumniLevel = getJenjangLevel(alumniUnit.jenjang);

    if (siswaLevel !== null && alumniLevel !== null) {
        if (alumniLevel > siswaLevel) {
            return {
                eligible: false,
                reason: `Di atas jenjang ${siswaUnit.kode_unit || formatJenjangLabel(siswaUnit.jenjang)}`,
            };
        }

        if (alumniLevel === siswaLevel && siswaUnit.id !== alumniUnit.id) {
            return {
                eligible: false,
                reason: `Setara unit ${siswaUnit.kode_unit || formatJenjangLabel(siswaUnit.jenjang)}`,
            };
        }
    }

    return { eligible: true };
}

export interface UnitEligibilityTarget {
    id: number;
    kode_unit?: string;
    jenjang: string;
}

export interface AlumniHistoryEntry {
    id: number;
    unit_id: number;
    unit?: UnitEligibilityTarget | null;
}

export interface SiswaEligibilityContext {
    unit_id: number;
    status: string;
    unit?: UnitEligibilityTarget | null;
    latest_alumni?: { id: number } | null;
    alumni?: AlumniHistoryEntry[] | null;
}

export function checkAlumniSelectOption(
    siswa: SiswaEligibilityContext | null | undefined,
    candidateUnit: UnitEligibilityTarget,
    editingAlumni?: AlumniHistoryEntry | null,
): { disabled: boolean; reason?: string } {
    if (!siswa) {
        return { disabled: false };
    }

    const otherAlumni = (siswa.alumni ?? []).filter(
        (entry) => !editingAlumni || entry.id !== editingAlumni.id,
    );

    if (otherAlumni.some((entry) => entry.unit_id === candidateUnit.id)) {
        return { disabled: true, reason: 'Sudah tercatat' };
    }

    if (editingAlumni) {
        const isEditingLatestLulus =
            siswa.status === 'lulus' &&
            siswa.unit_id === editingAlumni.unit_id &&
            (!siswa.latest_alumni || siswa.latest_alumni.id === editingAlumni.id);

        if (isEditingLatestLulus) {
            const candidateLevel = getJenjangLevel(candidateUnit.jenjang);
            for (const other of otherAlumni) {
                const otherUnit = other.unit;
                if (!otherUnit || candidateLevel === null) {
                    continue;
                }
                const otherLevel = getJenjangLevel(otherUnit.jenjang);
                if (otherLevel === null) {
                    continue;
                }

                const otherLabel = otherUnit.kode_unit || formatJenjangLabel(otherUnit.jenjang);
                if (candidateLevel < otherLevel) {
                    return {
                        disabled: true,
                        reason: `Di bawah riwayat ${otherLabel}`,
                    };
                }
                if (candidateLevel === otherLevel && candidateUnit.id !== otherUnit.id) {
                    return {
                        disabled: true,
                        reason: `Setara riwayat ${otherLabel}`,
                    };
                }
            }

            return { disabled: false };
        }

        const eligibility = checkAlumniUnitEligibility(siswa.unit ?? null, candidateUnit);
        if (!eligibility.eligible) {
            return { disabled: true, reason: eligibility.reason };
        }

        if (
            siswa.status === 'aktif' &&
            candidateUnit.id === siswa.unit_id &&
            candidateUnit.id !== editingAlumni.unit_id
        ) {
            return { disabled: true, reason: 'Siswa masih aktif' };
        }

        return { disabled: false };
    }

    const eligibility = checkAlumniUnitEligibility(siswa.unit ?? null, candidateUnit);
    if (!eligibility.eligible) {
        return { disabled: true, reason: eligibility.reason };
    }

    return { disabled: false };
}

const LATIN_TRANSLITERATION_MAP: Record<string, string> = {
    ø: 'o',
    đ: 'd',
    ð: 'd',
    ł: 'l',
    ß: 'ss',
    æ: 'ae',
    œ: 'oe',
    ı: 'i',
    þ: 'th',
};

export function formatSiswaDefaultEmail(
    namaLengkap?: string | null,
    fallbackIdentifier?: string | null,
): string {
    const transliterated = (namaLengkap || '')
        .toLowerCase()
        .replace(/[øđðłßæœıþ]/g, (ch) => LATIN_TRANSLITERATION_MAP[ch] ?? ch);

    const ascii = transliterated
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase();

    const tokens = ascii
        .trim()
        .split(/\s+/)
        .map((t) => t.replace(/[^a-z0-9]/g, ''))
        .filter(Boolean);

    let base = '';
    if (tokens.length === 1) {
        base = tokens[0];
    } else if (tokens.length > 1) {
        base = `${tokens[0]}.${tokens[tokens.length - 1]}`;
    } else {
        base = (fallbackIdentifier || '').toLowerCase().replace(/[^a-z0-9]/g, '');
    }

    const trimmed = base.slice(0, 55).replace(/\.+$/, '');
    const local = trimmed || '{nama_depan.belakang}';

    return `${local}@siswa.putraharapan.my.id`;
}

function parseCalendarDate(value?: string | null): { year: number; month: number; day: number } | null {
    if (!value) {
        return null;
    }

    const trimmed = String(value).trim();
    const dateOnlyMatch = /^(\d{4})-(\d{2})-(\d{2})$/.exec(trimmed);
    if (dateOnlyMatch) {
        return {
            year: Number(dateOnlyMatch[1]),
            month: Number(dateOnlyMatch[2]),
            day: Number(dateOnlyMatch[3]),
        };
    }

    const parsed = new Date(trimmed);
    if (Number.isNaN(parsed.getTime())) {
        return null;
    }

    const parts = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Jakarta',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).formatToParts(parsed);

    const year = Number(parts.find((p) => p.type === 'year')?.value);
    const month = Number(parts.find((p) => p.type === 'month')?.value);
    const day = Number(parts.find((p) => p.type === 'day')?.value);
    if (!year || !month || !day) {
        return null;
    }

    return { year, month, day };
}

export function toDateInputValue(value?: string | null): string {
    const cal = parseCalendarDate(value);
    if (!cal) {
        return '';
    }
    return `${String(cal.year).padStart(4, '0')}-${String(cal.month).padStart(2, '0')}-${String(cal.day).padStart(2, '0')}`;
}

export function formatTanggalIndonesia(
    value?: string | null,
    monthStyle: 'short' | 'long' = 'short',
): string {
    const cal = parseCalendarDate(value);
    if (!cal) {
        return value || '-';
    }

    const date = new Date(Date.UTC(cal.year, cal.month - 1, cal.day, 12, 0, 0));
    return new Intl.DateTimeFormat('id-ID', {
        timeZone: 'UTC',
        day: 'numeric',
        month: monthStyle,
        year: 'numeric',
    }).format(date);
}
