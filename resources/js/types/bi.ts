export interface BiUnitOption {
    id: number;
    kode_unit: string;
    nama_unit: string;
    jenjang: string;
    jenjang_label?: string;
}

export interface BiTahunAjaranOption {
    id: number;
    kode: string;
    nama: string;
    semester: string;
    is_aktif: boolean;
}

export interface BiFilterState {
    unit_id: string;
    tahun_ajaran_id: string;
    angkatan: string;
    is_unit_locked: boolean;
}

export interface BiUnitDistributionItem {
    id: number;
    kode_unit: string;
    jenjang: string;
    jenjang_label?: string;
    nama_unit: string;
    siswa: number;
    karyawan: number;
    kelas: number;
    kapasitas: number;
    terisi: number;
    okupansi: number;
}

export interface BiBaseProps extends Record<string, unknown> {
    units: BiUnitOption[];
    tahunAjaran: BiTahunAjaranOption[];
    angkatanOptions: string[];
    filters: BiFilterState;
}
