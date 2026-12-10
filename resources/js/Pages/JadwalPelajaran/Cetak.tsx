import { Head } from '@inertiajs/react';
import KopSurat from '@/Components/KopSurat';
import { HariJadwal, JadwalPelajaran, Kelas, Karyawan, Unit } from '@/types';

interface Props {
    jadwal: JadwalPelajaran[];
    kelas?: (Kelas & {
        unit?: Unit;
        tahun_ajaran?: { kode: string; nama: string; semester: string };
        wali_kelas?: { nama: string };
    }) | null;
    guru?: (Karyawan & { unit?: Unit }) | null;
    unit?: Unit | null;
}

const HARI_ORDER: { value: HariJadwal; label: string }[] = [
    { value: 'senin', label: 'Senin' },
    { value: 'selasa', label: 'Selasa' },
    { value: 'rabu', label: 'Rabu' },
    { value: 'kamis', label: 'Kamis' },
    { value: 'jumat', label: 'Jumat' },
    { value: 'sabtu', label: 'Sabtu' },
    { value: 'minggu', label: 'Minggu' },
];

const formatShortTime = (t?: string | null) => (t ? t.substring(0, 5) : '-');

export default function JadwalPelajaranCetak({ jadwal, kelas, guru, unit }: Props) {
    const todayFormatted = new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(new Date());

    const subtitle = kelas
        ? `Jadwal Rombel ${kelas.nama_kelas} (${kelas.tahun_ajaran?.nama || '-'})`
        : guru
          ? `Jadwal Mengajar ${guru.nama}`
          : 'Rekap Jadwal Pelajaran Yayasan';

    return (
        <div className="min-h-screen bg-white p-4 sm:p-8 text-neutral-900 font-sans print:p-0">
            <Head title={`Cetak Jadwal Pelajaran - ${subtitle}`} />

            <div className="mx-auto max-w-5xl border border-neutral-200 p-6 sm:p-8 shadow-sm print:border-0 print:p-0 print:shadow-none">
                <KopSurat
                    unitName={unit?.nama_unit}
                    unitJenjang={unit?.jenjang}
                    alamat={unit?.alamat}
                    telepon={unit?.telepon}
                    email={unit?.email}
                    judulDokumen="JADWAL PELAJARAN RESMI"
                    nomorDokumen={`JDW-${unit?.kode_unit || 'YYS'}/${new Date().getFullYear()}`}
                    backUrl={route('jadwal-pelajaran.index')}
                />

                <div className="mb-4 text-xs border rounded-md p-3 bg-neutral-50/50 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span className="text-neutral-500">Keterangan: </span>
                        <span className="font-semibold text-neutral-900">{subtitle}</span>
                    </div>
                    {kelas?.wali_kelas?.nama && (
                        <div>
                            <span className="text-neutral-500">Wali Kelas: </span>
                            <span className="font-semibold">{kelas.wali_kelas.nama}</span>
                        </div>
                    )}
                    <div>
                        <span className="text-neutral-500">Total Sesi: </span>
                        <span className="font-semibold">{jadwal.length} Pertemuan</span>
                    </div>
                </div>

                <div className="overflow-hidden border border-neutral-300 rounded-sm">
                    <table className="w-full text-xs text-left border-collapse">
                        <thead>
                            <tr className="bg-neutral-100 border-b border-neutral-300 text-neutral-700">
                                <th className="p-2 w-24 border-r border-neutral-300">Hari</th>
                                <th className="p-2 w-28 border-r border-neutral-300">Waktu</th>
                                <th className="p-2 w-16 text-center border-r border-neutral-300">Jam Ke</th>
                                <th className="p-2 border-r border-neutral-300">Kelas</th>
                                <th className="p-2 border-r border-neutral-300">Mata Pelajaran</th>
                                <th className="p-2 border-r border-neutral-300">Guru Pengajar</th>
                                <th className="p-2">Ruangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            {jadwal.length === 0 ? (
                                <tr>
                                    <td colSpan={7} className="p-6 text-center text-neutral-500 italic">
                                        Tidak ada data jadwal pelajaran aktif.
                                    </td>
                                </tr>
                            ) : (
                                HARI_ORDER.flatMap((day) =>
                                    jadwal
                                        .filter((item) => item.hari === day.value)
                                        .map((item) => (
                                            <tr
                                                key={item.id}
                                                className="border-b border-neutral-200 hover:bg-neutral-50/50"
                                            >
                                                <td className="p-2 border-r border-neutral-300 font-semibold">
                                                    {day.label}
                                                </td>
                                                <td className="p-2 border-r border-neutral-300 font-mono">
                                                    {formatShortTime(item.jam_mulai)} -{' '}
                                                    {formatShortTime(item.jam_selesai)}
                                                </td>
                                                <td className="p-2 border-r border-neutral-300 text-center">
                                                    {item.jam_ke ?? '-'}
                                                </td>
                                                <td className="p-2 border-r border-neutral-300">
                                                    {item.kelas?.nama_kelas || '-'}
                                                </td>
                                                <td className="p-2 border-r border-neutral-300 font-medium">
                                                    {item.mata_pelajaran?.nama_mapel || '-'}
                                                </td>
                                                <td className="p-2 border-r border-neutral-300">
                                                    {item.guru?.nama || '-'}
                                                </td>
                                                <td className="p-2">
                                                    {item.ruang
                                                        ? `${item.ruang.kode_ruang} - ${item.ruang.nama_ruang}`
                                                        : '-'}
                                                </td>
                                            </tr>
                                        ))
                                )
                            )}
                        </tbody>
                    </table>
                </div>

                <div className="mt-8 flex justify-end text-xs">
                    <div className="text-center w-64">
                        <p className="text-neutral-500">Purwokerto, {todayFormatted}</p>
                        <p className="font-semibold text-neutral-800 mt-0.5">
                            {unit?.kepala_sekolah ? 'Kepala Satuan Pendidikan' : 'Bagian Akademik Yayasan'}
                        </p>
                        <div className="h-16" />
                        <p className="border-t border-neutral-400 pt-1 font-bold underline">
                            {unit?.kepala_sekolah || 'Koordinator Akademik'}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    );
}
