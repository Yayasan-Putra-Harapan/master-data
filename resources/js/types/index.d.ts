export type PegawaiRole =
    | 'guru'
    | 'pustakawan'
    | 'musyrif'
    | 'ketua_yayasan'
    | 'kepala_sekolah'
    | 'staf';

export interface User {
    id: number;
    name: string;
    username?: string | null;
    email: string;
    role: string;
    roles?: string[];
    unit_id?: number | null;
    unit?: Unit | null;
    is_aktif?: boolean;
    karyawan_id?: number | null;
    siswa_id?: number | null;
    orang_tua_id?: number | null;
    email_verified_at?: string;
}

export interface Unit {
    id: number;
    kode_unit: string;
    nama_unit: string;
    jenjang: 'TPA' | 'PG' | 'TK' | 'SD' | 'SMP' | 'SMA';
    alamat?: string;
    telepon?: string;
    email?: string;
    kepala_sekolah?: string;
    is_aktif: boolean;
    siswa_count?: number;
    karyawan_count?: number;
}

export interface UserAccount {
    id: number;
    username: string | null;
    email: string;
    is_aktif: boolean;
}

export interface OrangTua {
    id: number;
    no_kk?: string;
    nik_ayah?: string;
    nama_ayah?: string;
    pekerjaan_ayah?: string;
    penghasilan_ayah?: string;
    nik_ibu?: string;
    nama_ibu?: string;
    pekerjaan_ibu?: string;
    penghasilan_ibu?: string;
    nama_wali?: string;
    nik_wali?: string;
    hubungan_wali?: string;
    telepon: string;
    email?: string;
    alamat: string;
    siswa_count?: number;
    siswa?: Siswa[];
    user?: UserAccount | null;
}

export interface Karyawan {
    id: number;
    nip?: string;
    nuptk?: string;
    nik: string;
    nama: string;
    jenis_kelamin: 'L' | 'P';
    tempat_lahir?: string;
    tanggal_lahir: string;
    unit_id: number;
    unit?: Unit;
    role: PegawaiRole;
    roles?: PegawaiRole[];
    role_list?: PegawaiRole[];
    status_kepegawaian: 'tetap' | 'kontrak' | 'honorer';
    telepon: string;
    email: string;
    alamat?: string;
    pendidikan_terakhir?: string;
    tanggal_masuk: string;
    is_aktif: boolean;
    foto?: string | null;
    foto_url?: string | null;
    user?: UserAccount | null;
}

export interface Alumni {
    id: number;
    siswa_id: number;
    unit_id: number;
    unit?: Unit;
    jenjang_lulus: Unit['jenjang'] | string;
    jenjang_lulus_label?: string;
    tahun_lulus: number;
    catatan?: string | null;
    siswa?: Siswa;
    created_at?: string;
    updated_at?: string;
}

export interface Siswa {
    id: number;
    nisn: string;
    nis?: string;
    nik?: string;
    nama_lengkap: string;
    nama_panggilan?: string;
    jenis_kelamin: 'L' | 'P';
    tempat_lahir: string;
    tanggal_lahir: string;
    agama?: string;
    unit_id: number;
    unit?: Unit;
    is_boarding: boolean;
    orang_tua_id?: number;
    orang_tua?: OrangTua;
    no_hp?: string | null;
    alamat: string;
    angkatan: number;
    status: 'aktif' | 'lulus' | 'mutasi' | 'keluar';
    foto?: string | null;
    foto_url?: string | null;
    jenjang_lulus_terakhir?: string | null;
    tahun_lulus_terakhir?: number | null;
    latest_alumni?: Alumni | null;
    alumni?: Alumni[];
    user?: (UserAccount & { role?: string }) | null;
}

export interface TahunAjaran {
    id: number;
    kode: string;
    nama: string;
    semester: 'ganjil' | 'genap';
    tanggal_mulai: string;
    tanggal_selesai: string;
    is_aktif: boolean;
    kurikulum_id?: number | null;
    kurikulum?: Pick<Kurikulum, 'id' | 'kode_kurikulum' | 'nama_kurikulum'> | null;
    unit_kurikulum?: TahunAjaranKurikulum[];
    kelas_count?: number;
}

export interface Kelas {
    id: number;
    kode_kelas: string;
    nama_kelas: string;
    tingkat: number;
    unit_id: number;
    unit?: Unit;
    tahun_ajaran_id: number;
    tahun_ajaran?: TahunAjaran;
    wali_kelas_id?: number;
    wali_kelas?: Karyawan;
    kapasitas: number;
}

/**
 * GeoJSON Polygon (RFC 7946) dengan satu ring. Posisi [longitude, latitude], titik terakhir sama dengan
 * titik pertama. Format kolom bangunan.area dan field `area` di API.
 */
export interface GeoJsonPolygon {
    type: 'Polygon';
    coordinates: [number, number][][];
}

export interface Bangunan {
    id: number;
    kode_bangunan: string;
    nama_bangunan: string;
    unit_id: number | null;
    unit?: Unit | null;
    jumlah_lantai: number;
    luas?: number;
    /** Titik penanda bangunan. */
    latitude?: number | null;
    longitude?: number | null;
    /** Batas bangunan (GeoJSON Polygon, posisi [lng, lat], ring tertutup). */
    area?: GeoJsonPolygon | null;
    kondisi: 'baik' | 'rusak_ringan' | 'rusak_berat';
    keterangan?: string;
    ruang_count?: number;
}

export interface Ruang {
    id: number;
    kode_ruang: string;
    nama_ruang: string;
    bangunan_id: number;
    bangunan?: Bangunan;
    lantai: number;
    fungsi: 'kelas' | 'laboratorium' | 'perpustakaan' | 'kantor' | 'aula' | 'ibadah' | 'lainnya';
    kapasitas: number;
    kondisi: 'baik' | 'rusak_ringan' | 'rusak_berat';
    keterangan?: string;
}

export interface MataPelajaran {
    id: number;
    kode_mapel: string;
    nama_mapel: string;
    unit_id: number;
    unit?: Unit;
    kelompok: 'wajib' | 'peminatan' | 'muatan_lokal' | 'ekstrakurikuler';
    beban_jam: number;
    keterangan?: string;
    kurikulum?: Pick<Kurikulum, 'id' | 'kode_kurikulum' | 'nama_kurikulum'>[];
}

export type HariJadwal =
    | 'senin'
    | 'selasa'
    | 'rabu'
    | 'kamis'
    | 'jumat'
    | 'sabtu'
    | 'minggu';

export interface GuruMapel {
    id: number;
    kelas_id: number;
    kelas?: Kelas;
    mata_pelajaran_id: number;
    mata_pelajaran?: MataPelajaran;
    guru_id: number;
    guru?: Karyawan;
    tahun_ajaran_id: number;
    tahun_ajaran?: TahunAjaran;
    is_aktif: boolean;
    keterangan?: string | null;
}

export interface JadwalPelajaran {
    id: number;
    kelas_id: number;
    kelas?: Kelas;
    tahun_ajaran_id: number;
    tahun_ajaran?: TahunAjaran;
    mata_pelajaran_id: number;
    mata_pelajaran?: MataPelajaran;
    guru_id: number;
    guru?: Karyawan;
    guru_mapel_id?: number | null;
    ruang_id?: number | null;
    ruang?: Ruang | null;
    hari: HariJadwal;
    jam_ke?: number | null;
    jam_mulai: string;
    jam_selesai: string;
    is_aktif: boolean;
    keterangan?: string | null;
}

export interface EkstrakurikulerKurikulumSummary {
    id: number;
    kode_kurikulum: string;
    nama_kurikulum: string;
    is_aktif: boolean;
    pivot?: {
        is_wajib: boolean;
    };
}

export interface Ekstrakurikuler {
    id: number;
    kode_ekskul: string;
    nama_ekskul: string;
    unit_id: number;
    unit?: Unit;
    kurikulum?: EkstrakurikulerKurikulumSummary[];
    is_wajib?: boolean;
    pembina_id?: number | null;
    pembina?: {
        id: number;
        nip?: string | null;
        nama: string;
        role?: string;
    } | null;
    ruang_id?: number | null;
    ruang?: {
        id: number;
        kode_ruang: string;
        nama_ruang: string;
        bangunan?: {
            id: number;
            nama_bangunan: string;
        } | null;
    } | null;
    hari?: 'senin' | 'selasa' | 'rabu' | 'kamis' | 'jumat' | 'sabtu' | 'minggu' | null;
    hari_label?: string | null;
    jam_mulai?: string | null;
    jam_selesai?: string | null;
    lokasi?: string | null;
    kategori: 'wajib' | 'pilihan' | 'olahraga' | 'seni_budaya' | 'akademik_ilmiah' | 'keagamaan' | 'lainnya';
    kuota_default?: number | null;
    is_aktif: boolean;
    deskripsi?: string | null;
}

export interface KurikulumEkskulSummary {
    id: number;
    kode_ekskul: string;
    nama_ekskul: string;
    unit_id: number;
    kategori: Ekstrakurikuler['kategori'];
    is_aktif?: boolean;
    pivot?: {
        is_wajib: boolean;
    };
}

export interface Kurikulum {
    id: number;
    kode_kurikulum: string;
    nama_kurikulum: string;
    is_aktif: boolean;
    deskripsi?: string | null;
    mata_pelajaran_count?: number;
    ekstrakurikuler_count?: number;
    tahun_ajaran_count?: number;
    mata_pelajaran?: Pick<MataPelajaran, 'id' | 'kode_mapel' | 'nama_mapel' | 'unit_id' | 'kelompok'>[];
    ekstrakurikuler?: KurikulumEkskulSummary[];
}

export interface TahunAjaranKurikulum {
    id?: number;
    tahun_ajaran_id?: number;
    unit_id: number;
    kurikulum_id: number;
    unit?: Unit;
    kurikulum?: Pick<Kurikulum, 'id' | 'kode_kurikulum' | 'nama_kurikulum'>;
}

export interface Vendor {
    id: number;
    kode_vendor: string;
    nama_vendor: string;
    kategori: 'sarana_prasarana' | 'buku_pelajaran' | 'katering' | 'seragam' | 'teknologi' | 'kebersihan' | 'lainnya';
    nama_kontak?: string;
    telepon: string;
    email?: string;
    alamat?: string;
    status: 'aktif' | 'non_aktif';
    logo?: string | null;
    logo_url?: string | null;
}

export interface AnggotaKelas {
    id: number;
    siswa_id: number;
    siswa?: Siswa;
    kelas_id: number;
    kelas?: Kelas;
    tahun_ajaran_id: number;
    tahun_ajaran?: TahunAjaran;
    tanggal_masuk: string;
    status: 'aktif' | 'pindah' | 'keluar';
    keterangan?: string;
}

export interface ApiToken {
    id: number;
    name: string;
    last_used_at: string | null;
    created_at: string | null;
}

export interface ActivityLog {
    id: number;
    user_id: number | null;
    user_name: string | null;
    action: string;
    subject_type: string | null;
    subject_id: number | null;
    description: string;
    properties: Record<string, any> | null;
    ip_address: string | null;
    user_agent: string | null;
    created_at: string;
}

export interface PaginatedData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
    links: {
        url: string | null;
        label: string;
        active: boolean;
    }[];
}

export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    auth: {
        user: User;
    };
    flash?: {
        success?: string | null;
        error?: string | null;
        plainTextToken?: string | null;
    };
};
