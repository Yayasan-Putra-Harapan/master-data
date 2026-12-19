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
