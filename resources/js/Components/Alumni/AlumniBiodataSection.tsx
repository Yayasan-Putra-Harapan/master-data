import { RefObject } from 'react';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/Components/ui/select';
import { formatSiswaDefaultEmail } from '@/lib/utils';
import { Camera, Lock } from 'lucide-react';

export interface AlumniBiodataValues {
    tahun_lulus: number;
    nisn: string;
    nis: string;
    nik: string;
    nama_lengkap: string;
    jenis_kelamin: 'L' | 'P';
    tempat_lahir: string;
    tanggal_lahir: string;
    orang_tua_id: string;
    no_hp: string;
    alamat: string;
    angkatan: string | number;
    foto: File | null;
    username: string;
    password: string;
}

interface OrangTuaOption {
    id: number;
    nama_ayah?: string;
    nama_ibu?: string;
    nama_wali?: string;
    telepon: string;
}

interface Props {
    data: AlumniBiodataValues;
    errors: Partial<Record<keyof AlumniBiodataValues, string>>;
    setData: <K extends keyof AlumniBiodataValues>(key: K, value: AlumniBiodataValues[K]) => void;
    orangTuaList: OrangTuaOption[];
    isEditing: boolean;
    existingUserEmail?: string | null;
    originalNamaLengkap?: string | null;
    photoPreview: string | null;
    fileInputRef: RefObject<HTMLInputElement | null>;
    onPhotoPreviewChange: (url: string | null) => void;
    onHapusFotoChange: (hapus: boolean) => void;
}

export default function AlumniBiodataSection({
    data,
    errors,
    setData,
    orangTuaList,
    isEditing,
    existingUserEmail,
    originalNamaLengkap,
    photoPreview,
    fileInputRef,
    onPhotoPreviewChange,
    onHapusFotoChange,
}: Props) {
    return (
        <div className="space-y-4 pt-2 border-t">
            <div className="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                Biodata Induk Alumni
            </div>

            <div className="flex items-center gap-4 rounded-lg border p-3 bg-muted/20">
                <div className="relative h-16 w-12 shrink-0 overflow-hidden rounded border border-border bg-muted flex items-center justify-center">
                    {photoPreview ? (
                        <img src={photoPreview} alt="Preview" className="h-full w-full object-cover" />
                    ) : (
                        <Camera className="h-5 w-5 text-muted-foreground" />
                    )}
                </div>
                <div className="flex-1 space-y-1">
                    <div className="flex items-center justify-between">
                        <Label htmlFor="alumni-foto" className="text-xs">
                            Pas Foto (Opsional, Maks 2MB)
                        </Label>
                        {photoPreview && (
                            <button
                                type="button"
                                onClick={() => {
                                    if (isEditing) onHapusFotoChange(true);
                                    setData('foto', null);
                                    onPhotoPreviewChange(null);
                                    if (fileInputRef.current) fileInputRef.current.value = '';
                                }}
                                className="text-[11px] text-destructive hover:underline cursor-pointer"
                            >
                                Hapus Foto
                            </button>
                        )}
                    </div>
                    <Input
                        ref={fileInputRef}
                        id="alumni-foto"
                        type="file"
                        accept="image/png,image/jpeg,image/jpg,image/webp"
                        onChange={(e) => {
                            const file = e.target.files?.[0] || null;
                            setData('foto', file);
                            onHapusFotoChange(false);
                            if (file) onPhotoPreviewChange(URL.createObjectURL(file));
                        }}
                        className="text-xs cursor-pointer"
                    />
                    {errors.foto && <p className="text-xs text-destructive">{errors.foto}</p>}
                </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div className="space-y-1">
                    <Label htmlFor="alumni-nisn">NISN (10 Digit) *</Label>
                    <Input
                        id="alumni-nisn"
                        maxLength={10}
                        placeholder="0081234567"
                        value={data.nisn}
                        onChange={(e) => setData('nisn', e.target.value)}
                    />
                    {errors.nisn && <p className="text-xs text-destructive">{errors.nisn}</p>}
                </div>
                <div className="space-y-1">
                    <Label htmlFor="alumni-nis">NIS Sekolah</Label>
                    <Input
                        id="alumni-nis"
                        placeholder="Nomor induk lokal"
                        value={data.nis}
                        onChange={(e) => setData('nis', e.target.value)}
                    />
                    {errors.nis && <p className="text-xs text-destructive">{errors.nis}</p>}
                </div>
                <div className="space-y-1">
                    <Label htmlFor="alumni-nik">NIK (16 Digit)</Label>
                    <Input
                        id="alumni-nik"
                        maxLength={16}
                        placeholder="330201..."
                        value={data.nik}
                        onChange={(e) => setData('nik', e.target.value)}
                    />
                    {errors.nik && <p className="text-xs text-destructive">{errors.nik}</p>}
                </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 *:min-w-0">
                <div className="sm:col-span-2 space-y-1">
                    <Label htmlFor="alumni-nama">Nama Lengkap *</Label>
                    <Input
                        id="alumni-nama"
                        placeholder="Nama lengkap sesuai ijazah/akta"
                        value={data.nama_lengkap}
                        onChange={(e) => setData('nama_lengkap', e.target.value)}
                    />
                    {errors.nama_lengkap && <p className="text-xs text-destructive">{errors.nama_lengkap}</p>}
                </div>
                <div className="space-y-1">
                    <Label htmlFor="alumni-gender">Gender *</Label>
                    <Select
                        value={data.jenis_kelamin}
                        onValueChange={(val: 'L' | 'P') => setData('jenis_kelamin', val)}
                    >
                        <SelectTrigger id="alumni-gender">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="L">Laki-laki</SelectItem>
                            <SelectItem value="P">Perempuan</SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 *:min-w-0">
                <div className="space-y-1">
                    <Label htmlFor="alumni-tempat-lahir">Tempat Lahir *</Label>
                    <Input
                        id="alumni-tempat-lahir"
                        value={data.tempat_lahir}
                        onChange={(e) => setData('tempat_lahir', e.target.value)}
                    />
                    {errors.tempat_lahir && <p className="text-xs text-destructive">{errors.tempat_lahir}</p>}
                </div>
                <div className="space-y-1">
                    <Label htmlFor="alumni-tanggal-lahir">Tanggal Lahir *</Label>
                    <Input
                        id="alumni-tanggal-lahir"
                        type="date"
                        value={data.tanggal_lahir}
                        onChange={(e) => setData('tanggal_lahir', e.target.value)}
                    />
                    {errors.tanggal_lahir && <p className="text-xs text-destructive">{errors.tanggal_lahir}</p>}
                </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 *:min-w-0">
                <div className="space-y-1">
                    <Label htmlFor="alumni-angkatan">Tahun Angkatan</Label>
                    <Input
                        id="alumni-angkatan"
                        type="number"
                        placeholder={data.tahun_lulus.toString()}
                        value={data.angkatan}
                        onChange={(e) => setData('angkatan', e.target.value ? parseInt(e.target.value) : '')}
                    />
                    {errors.angkatan && <p className="text-xs text-destructive">{errors.angkatan}</p>}
                </div>
                <div className="space-y-1">
                    <Label htmlFor="alumni-no-hp">No. HP / WhatsApp</Label>
                    <Input
                        id="alumni-no-hp"
                        placeholder="081234567890"
                        value={data.no_hp}
                        onChange={(e) => setData('no_hp', e.target.value)}
                    />
                    {errors.no_hp && <p className="text-xs text-destructive">{errors.no_hp}</p>}
                </div>
                <div className="space-y-1">
                    <Label htmlFor="alumni-ortu">Orang Tua / Wali</Label>
                    <Select
                        value={data.orang_tua_id || 'none'}
                        onValueChange={(val) => setData('orang_tua_id', val === 'none' ? '' : val)}
                    >
                        <SelectTrigger id="alumni-ortu">
                            <SelectValue placeholder="Pilih Orang Tua" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="none">Belum Ditautkan</SelectItem>
                            {orangTuaList.map((ortu) => (
                                <SelectItem key={ortu.id} value={ortu.id.toString()}>
                                    {ortu.nama_ayah || ortu.nama_ibu || ortu.nama_wali} ({ortu.telepon})
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
            </div>

            <div className="space-y-1">
                <Label htmlFor="alumni-alamat">Alamat Domisili *</Label>
                <Input
                    id="alumni-alamat"
                    placeholder="Alamat lengkap saat ini"
                    value={data.alamat}
                    onChange={(e) => setData('alamat', e.target.value)}
                />
                {errors.alamat && <p className="text-xs text-destructive">{errors.alamat}</p>}
            </div>

            <div className="rounded-md border border-dashed border-primary/40 bg-primary/5 p-3 space-y-3">
                <div className="flex items-center justify-between">
                    <div className="flex items-center gap-1.5 text-xs font-semibold text-primary">
                        <Lock className="h-3.5 w-3.5" />
                        <span>Kredensial Akun Login SSO Alumni (Opsional)</span>
                    </div>
                    <span className="text-[10px] text-muted-foreground bg-background px-1.5 py-0.5 rounded border">
                        Auto-generate jika kosong
                    </span>
                </div>
                <p className="text-[11px] text-muted-foreground leading-relaxed">
                    Username default <strong>NISN</strong>, email{' '}
                    {isEditing && existingUserEmail && data.nama_lengkap === (originalNamaLengkap ?? '')
                        ? <>terdaftar <strong>{existingUserEmail}</strong></>
                        : <>otomatis <strong>{formatSiswaDefaultEmail(data.nama_lengkap, data.nisn)}</strong> (ditambah angka urut jika nama depan &amp; belakang sama)</>}
                    , dan kata sandi default <strong>Tanggal Lahir (DDMMYYYY)</strong>.
                </p>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 *:min-w-0">
                    <div className="space-y-1">
                        <Label htmlFor="alumni-username" className="text-xs">
                            Username Khusus
                        </Label>
                        <Input
                            id="alumni-username"
                            placeholder="Kosongkan = NISN"
                            value={data.username}
                            onChange={(e) => setData('username', e.target.value)}
                            className="text-xs h-8"
                        />
                        {errors.username && <p className="text-xs text-destructive">{errors.username}</p>}
                    </div>
                    <div className="space-y-1">
                        <Label htmlFor="alumni-password" className="text-xs">
                            Kata Sandi Khusus
                        </Label>
                        <Input
                            id="alumni-password"
                            type="password"
                            placeholder="Kosongkan = Tanggal Lahir"
                            value={data.password}
                            onChange={(e) => setData('password', e.target.value)}
                            className="text-xs h-8"
                        />
                        {errors.password && <p className="text-xs text-destructive">{errors.password}</p>}
                    </div>
                </div>
            </div>
        </div>
    );
}
