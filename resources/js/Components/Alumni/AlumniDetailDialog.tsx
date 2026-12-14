import StatusBadge from '@/Components/StatusBadge';
import { Avatar, AvatarFallback, AvatarImage } from '@/Components/ui/avatar';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/dialog';
import { formatJenjangLabel } from '@/lib/utils';
import { Alumni } from '@/types';
import { Lock, MapPin, School, UserCheck } from 'lucide-react';

interface Props {
    alumni: Alumni | null;
    onClose: () => void;
}

export default function AlumniDetailDialog({ alumni, onClose }: Props) {
    return (
        <Dialog open={!!alumni} onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="sm:max-w-lg max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <div className="flex items-center gap-3 text-left">
                        <Avatar className="h-12 w-12 border border-border shrink-0">
                            {alumni?.siswa?.foto_url && (
                                <AvatarImage src={alumni.siswa.foto_url} alt={alumni.siswa.nama_lengkap} />
                            )}
                            <AvatarFallback className="text-sm font-semibold uppercase bg-muted">
                                {(alumni?.siswa?.nama_lengkap || 'AL').substring(0, 2)}
                            </AvatarFallback>
                        </Avatar>
                        <div>
                            <DialogTitle className="text-base">{alumni?.siswa?.nama_lengkap}</DialogTitle>
                            <DialogDescription className="text-xs">
                                NISN: {alumni?.siswa?.nisn} {alumni?.siswa?.nis ? `• NIS: ${alumni.siswa.nis}` : ''}
                            </DialogDescription>
                        </div>
                    </div>
                </DialogHeader>

                {alumni && (
                    <div className="space-y-4 py-2 text-sm">
                        <div className="flex items-center justify-between rounded-lg bg-muted p-3">
                            <div>
                                <div className="text-xs text-muted-foreground">Jenjang Terakhir</div>
                                <div className="font-semibold text-foreground">
                                    {alumni.siswa?.latest_alumni
                                        ? `${formatJenjangLabel(alumni.siswa.latest_alumni.jenjang_lulus)} (${alumni.siswa.latest_alumni.tahun_lulus})`
                                        : `${formatJenjangLabel(alumni.jenjang_lulus)} (${alumni.tahun_lulus})`}
                                </div>
                            </div>
                            <div className="text-right">
                                <div className="text-xs text-muted-foreground">Status Saat Ini</div>
                                <div className="mt-0.5">
                                    {alumni.siswa?.status && <StatusBadge status={alumni.siswa.status} />}
                                </div>
                            </div>
                        </div>

                        <div className="rounded-lg border p-3 space-y-2 text-xs">
                            <div className="flex items-center gap-2 font-semibold text-muted-foreground uppercase tracking-wider">
                                <School className="h-3.5 w-3.5" /> Detail Kelulusan
                            </div>
                            <div className="grid grid-cols-2 gap-2">
                                <div>
                                    <span className="text-muted-foreground">Unit Lulus:</span>
                                    <div className="font-medium text-foreground">
                                        {alumni.unit?.nama_unit} ({alumni.unit?.kode_unit})
                                    </div>
                                </div>
                                <div>
                                    <span className="text-muted-foreground">Jenjang & Tahun Lulus:</span>
                                    <div className="font-medium text-foreground">
                                        {formatJenjangLabel(alumni.jenjang_lulus)} • {alumni.tahun_lulus}
                                    </div>
                                </div>
                                {alumni.siswa?.status === 'aktif' && (
                                    <div className="col-span-2">
                                        <span className="text-muted-foreground">Status Aktif Jenjang Lanjut:</span>
                                        <div className="font-medium text-emerald-700 dark:text-emerald-400">
                                            Sedang aktif di {alumni.siswa.unit?.nama_unit} (
                                            {formatJenjangLabel(alumni.siswa.unit?.jenjang)})
                                        </div>
                                    </div>
                                )}
                            </div>
                            {alumni.catatan && (
                                <div className="pt-1 border-t">
                                    <span className="text-muted-foreground">Catatan:</span>
                                    <div className="text-foreground mt-0.5">{alumni.catatan}</div>
                                </div>
                            )}
                        </div>

                        <div className="rounded-lg border p-3 space-y-2 text-xs">
                            <div className="flex items-center gap-2 font-semibold text-muted-foreground uppercase tracking-wider">
                                <UserCheck className="h-3.5 w-3.5" /> Biodata & Kontak
                            </div>
                            <div className="grid grid-cols-2 gap-2">
                                <div>
                                    <span className="text-muted-foreground">Tempat, Tgl Lahir:</span>
                                    <div className="font-medium text-foreground">
                                        {alumni.siswa?.tempat_lahir},{' '}
                                        {alumni.siswa?.tanggal_lahir
                                            ? alumni.siswa.tanggal_lahir.substring(0, 10)
                                            : '-'}
                                    </div>
                                </div>
                                <div>
                                    <span className="text-muted-foreground">No. HP:</span>
                                    <div className="font-mono font-medium text-foreground">
                                        {alumni.siswa?.no_hp || '-'}
                                    </div>
                                </div>
                                {alumni.siswa?.nik && (
                                    <div className="col-span-2">
                                        <span className="text-muted-foreground">NIK:</span>
                                        <div className="font-mono font-medium text-foreground">{alumni.siswa.nik}</div>
                                    </div>
                                )}
                            </div>
                            {alumni.siswa?.alamat && (
                                <div className="pt-1 border-t flex items-start gap-1.5">
                                    <MapPin className="h-3.5 w-3.5 text-muted-foreground shrink-0 mt-0.5" />
                                    <span className="text-foreground">{alumni.siswa.alamat}</span>
                                </div>
                            )}
                        </div>

                        <div className="rounded-lg border p-3 space-y-2 text-xs">
                            <div className="flex items-center gap-2 font-semibold text-muted-foreground uppercase tracking-wider">
                                <Lock className="h-3.5 w-3.5" /> Akun Login SSO
                            </div>
                            {alumni.siswa?.user ? (
                                <div className="space-y-1.5">
                                    <div className="flex justify-between gap-2">
                                        <span className="text-muted-foreground">Username:</span>
                                        <span className="font-mono font-medium">{alumni.siswa.user.username || '-'}</span>
                                    </div>
                                    <div className="flex justify-between gap-2">
                                        <span className="text-muted-foreground">Email SSO:</span>
                                        <span className="font-mono font-medium break-all text-right">
                                            {alumni.siswa.user.email}
                                        </span>
                                    </div>
                                    <div className="flex justify-between gap-2">
                                        <span className="text-muted-foreground">Role & Status:</span>
                                        <div className="flex items-center gap-1.5">
                                            <Badge variant="outline" className="text-[10px] capitalize">
                                                {alumni.siswa.status === 'aktif'
                                                    ? 'siswa, alumni'
                                                    : (alumni.siswa.user.role || 'alumni')}
                                            </Badge>
                                            <StatusBadge status={Boolean(alumni.siswa.user.is_aktif)} />
                                        </div>
                                    </div>
                                </div>
                            ) : (
                                <div className="text-muted-foreground italic">Belum memiliki akun login.</div>
                            )}
                        </div>
                    </div>
                )}

                <DialogFooter>
                    <Button variant="outline" onClick={onClose}>
                        Tutup
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
