<?php

namespace App\Services;

use App\Models\Alumni;
use App\Models\Bangunan;
use App\Models\Ekstrakurikuler;
use App\Models\GuruMapel;
use App\Models\JadwalPelajaran;
use App\Models\Karyawan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\OrangTua;
use App\Models\Ruang;
use App\Models\Siswa;
use App\Models\Vendor;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MasterDataExportService
{
    // ================= SISWA =================
    public function exportSiswa(array $filters = []): StreamedResponse
    {
        $query = Siswa::query()->with(['unit', 'orangTua']);

        if (!empty($filters['unit_id'])) {
            $query->where('unit_id', $filters['unit_id']);
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (isset($filters['is_boarding']) && $filters['is_boarding'] !== '') {
            $query->where('is_boarding', filter_var($filters['is_boarding'], FILTER_VALIDATE_BOOLEAN));
        }
        if (!empty($filters['search'])) {
            $s = $filters['search'];
            $query->where(function ($q) use ($s) {
                $q->where('nama_lengkap', 'like', "%{$s}%")
                  ->orWhere('nisn', 'like', "%{$s}%");
            });
        }

        $filename = 'data-siswa-' . date('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'ID', 'NISN', 'NIS', 'NIK', 'Nama Lengkap', 'Gender',
                'Tempat Lahir', 'Tanggal Lahir', 'Agama', 'Kode Unit', 'Unit Sekolah', 'Boarding',
                'Nama Wali', 'Kontak Wali', 'No HP Siswa', 'Alamat', 'Angkatan', 'Status'
            ]);

            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $s) {
                    $wali = $s->orangTua ? ($s->orangTua->nama_ayah ?: $s->orangTua->nama_ibu ?: $s->orangTua->nama_wali) : '';
                    fputcsv($out, [
                        $s->id,
                        $s->nisn,
                        $s->nis ?: '',
                        $s->nik ?: '',
                        $s->nama_lengkap,
                        $s->jenis_kelamin,
                        $s->tempat_lahir,
                        $s->tanggal_lahir?->format('Y-m-d') ?: '',
                        $s->agama ?: '',
                        $s->unit?->kode_unit ?: '',
                        $s->unit?->nama_unit ?: '',
                        $s->is_boarding ? 'Ya' : 'Tidak',
                        $wali,
                        $s->orangTua?->telepon ?: '',
                        $s->no_hp ?: '',
                        $s->alamat,
                        $s->angkatan,
                        $s->status,
                    ]);
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public function templateSiswa(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'nisn', 'nis', 'nik', 'nama_lengkap', 'nama_panggilan', 'jenis_kelamin',
                'tempat_lahir', 'tanggal_lahir', 'agama', 'kode_unit', 'is_boarding', 'no_hp', 'alamat', 'angkatan', 'status'
            ]);
            fputcsv($out, [
                '0098765432', '20250001', '3302010101150001', 'Ahmad Dani Pratama', 'Ahmad', 'L',
                'Purwokerto', '2015-05-12', 'Islam', 'SD', '0', '081234567890', 'Jl. Merdeka No. 10, Purwokerto', '2025', 'aktif'
            ]);
            fclose($out);
        }, 'template-impor-siswa.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    // ================= KARYAWAN =================
    public function exportKaryawan(array $filters = []): StreamedResponse
    {
        $query = Karyawan::query()->with(['unit', 'roles:id,karyawan_id,role']);

        if (!empty($filters['unit_id'])) {
            $query->where('unit_id', $filters['unit_id']);
        }
        if (!empty($filters['scope'])) {
            if ($filters['scope'] === 'guru') {
                $query->withRole('guru');
            } elseif ($filters['scope'] === 'karyawan') {
                $query->withAnyRole(Karyawan::NON_GURU_ROLES);
            }
        }
        if (!empty($filters['role'])) {
            $query->withRole($filters['role']);
        }
        if (!empty($filters['search'])) {
            $s = $filters['search'];
            $query->where(function ($q) use ($s) {
                $q->where('nama', 'like', "%{$s}%")
                  ->orWhere('nip', 'like', "%{$s}%")
                  ->orWhere('nuptk', 'like', "%{$s}%")
                  ->orWhere('nik', 'like', "%{$s}%");
            });
        }

        $prefix = ($filters['scope'] ?? '') === 'guru' ? 'data-guru-' : 'data-karyawan-';
        $filename = $prefix . date('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'ID', 'NIK', 'NIP', 'NUPTK', 'Nama Lengkap', 'Gender',
                'Tempat Lahir', 'Tanggal Lahir', 'Kode Unit', 'Unit Sekolah',
                'Peran', 'Semua Peran', 'Status Kerja', 'Telepon', 'Email', 'Pendidikan', 'Tanggal Masuk', 'Status Aktif'
            ]);

            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $k) {
                    fputcsv($out, [
                        $k->id,
                        $k->nik,
                        $k->nip ?: '',
                        $k->nuptk ?: '',
                        $k->nama,
                        $k->jenis_kelamin,
                        $k->tempat_lahir ?: '',
                        $k->tanggal_lahir?->format('Y-m-d') ?: '',
                        $k->unit?->kode_unit ?: '',
                        $k->unit?->nama_unit ?: '',
                        $k->role,
                        implode(',', $k->role_list),
                        $k->status_kepegawaian,
                        $k->telepon,
                        $k->email,
                        $k->pendidikan_terakhir ?: '',
                        $k->tanggal_masuk?->format('Y-m-d') ?: '',
                        $k->is_aktif ? 'Aktif' : 'Non-aktif',
                    ]);
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function templateKaryawan(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'nik', 'nip', 'nuptk', 'nama', 'jenis_kelamin', 'tempat_lahir',
                'tanggal_lahir', 'kode_unit', 'role', 'roles', 'status_kepegawaian', 'telepon', 'email',
                'pendidikan_terakhir', 'tanggal_masuk', 'alamat'
            ]);
            fputcsv($out, [
                '3302010101850002', '198501012010011002', '', 'Budi Santoso, S.Sos.', 'L', 'Banyumas',
                '1985-04-15', 'SMP', 'pustakawan', 'pustakawan', 'tetap', '081234567891', 'budi.pustakawan@yayasan.ac.id',
                'S1 Ilmu Perpustakaan', '2018-08-01', 'Jl. Suparno No. 45, Purwokerto'
            ]);
            fclose($out);
        }, 'template-impor-karyawan.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportGuru(array $filters = []): StreamedResponse
    {
        $filters['scope'] = 'guru';

        return $this->exportKaryawan($filters);
    }

    public function templateGuru(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'nik', 'nip', 'nuptk', 'nama', 'jenis_kelamin', 'tempat_lahir',
                'tanggal_lahir', 'kode_unit', 'roles', 'status_kepegawaian', 'telepon', 'email',
                'pendidikan_terakhir', 'tanggal_masuk', 'alamat'
            ]);
            fputcsv($out, [
                '3302010101850001', '198501012010011001', '1234567890123456', 'Siti Rahmawati, S.Pd.', 'P', 'Banyumas',
                '1985-04-15', 'SMP', 'guru', 'tetap', '081234567890', 'siti.rahma@yayasan.ac.id',
                'S1 Pendidikan Matematika', '2015-08-01', 'Jl. Suparno No. 45, Purwokerto'
            ]);
            fclose($out);
        }, 'template-impor-guru.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    // ================= ORANG TUA =================
    public function exportOrangTua(array $filters = []): StreamedResponse
    {
        $query = OrangTua::query()->withCount('siswa');

        if (!empty($filters['search'])) {
            $s = $filters['search'];
            $query->where(function ($q) use ($s) {
                $q->where('nama_ayah', 'like', "%{$s}%")
                  ->orWhere('nama_ibu', 'like', "%{$s}%")
                  ->orWhere('no_kk', 'like', "%{$s}%");
            });
        }

        $filename = 'data-orang-tua-' . date('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'ID', 'No. KK', 'Nama Ayah', 'NIK Ayah', 'Pekerjaan Ayah', 'Penghasilan Ayah',
                'Nama Ibu', 'NIK Ibu', 'Pekerjaan Ibu', 'Penghasilan Ibu', 'Nama Wali', 'Telepon', 'Email', 'Alamat', 'Jumlah Siswa'
            ]);

            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $o) {
                    fputcsv($out, [
                        $o->id,
                        $o->no_kk ?: '',
                        $o->nama_ayah ?: '',
                        $o->nik_ayah ?: '',
                        $o->pekerjaan_ayah ?: '',
                        $o->penghasilan_ayah ?: '',
                        $o->nama_ibu ?: '',
                        $o->nik_ibu ?: '',
                        $o->pekerjaan_ibu ?: '',
                        $o->penghasilan_ibu ?: '',
                        $o->nama_wali ?: '',
                        $o->telepon,
                        $o->email ?: '',
                        $o->alamat,
                        $o->siswa_count ?? 0,
                    ]);
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function templateOrangTua(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'no_kk', 'nama_ayah', 'nik_ayah', 'pekerjaan_ayah', 'penghasilan_ayah',
                'nama_ibu', 'nik_ibu', 'pekerjaan_ibu', 'penghasilan_ibu',
                'nama_wali', 'nik_wali', 'hubungan_wali', 'telepon', 'email', 'alamat', 'username'
            ]);
            fputcsv($out, [
                '3302010101150001', 'Budi Santoso', '3302010101800001', 'Wiraswasta', 'Rp 2.000.000 - Rp 4.999.999',
                'Siti Aminah', '3302014502820002', 'Ibu Rumah Tangga', 'Tidak Berpenghasilan',
                '', '', '', '081234567890', 'keluarga.budi@putraharapan.my.id', 'Jl. Kompol Sumarto No. 15, Purwokerto', ''
            ]);
            fclose($out);
        }, 'template-impor-orang-tua.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    // ================= KELAS =================
    public function exportKelas(array $filters = []): StreamedResponse
    {
        $query = Kelas::query()->with(['unit', 'tahunAjaran', 'waliKelas'])->withCount(['anggotaKelas' => fn($q) => $q->where('status', 'aktif')]);

        if (!empty($filters['unit_id'])) {
            $query->where('unit_id', $filters['unit_id']);
        }
        if (!empty($filters['tahun_ajaran_id'])) {
            $query->where('tahun_ajaran_id', $filters['tahun_ajaran_id']);
        }
        if (!empty($filters['search'])) {
            $s = $filters['search'];
            $query->where(function ($q) use ($s) {
                $q->where('nama_kelas', 'like', "%{$s}%")
                  ->orWhere('kode_kelas', 'like', "%{$s}%");
            });
        }

        $filename = 'data-kelas-' . date('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'ID', 'Kode Kelas', 'Nama Kelas', 'Tingkat', 'Kode Unit', 'Unit Sekolah',
                'Kode TA', 'Wali Kelas', 'NIP Wali', 'Kapasitas', 'Jumlah Siswa Aktif'
            ]);

            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $k) {
                    fputcsv($out, [
                        $k->id,
                        $k->kode_kelas,
                        $k->nama_kelas,
                        $k->tingkat,
                        $k->unit?->kode_unit ?: '',
                        $k->unit?->nama_unit ?: '',
                        $k->tahunAjaran?->kode ?: '',
                        $k->waliKelas?->nama ?: '',
                        $k->waliKelas?->nip ?: '',
                        $k->kapasitas,
                        $k->anggota_kelas_count ?? 0,
                    ]);
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function templateKelas(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'kode_kelas', 'nama_kelas', 'tingkat', 'kode_unit', 'kode_tahun_ajaran', 'nip_wali_kelas', 'kapasitas'
            ]);
            fputcsv($out, [
                'KLS-SD-1C', 'Kelas 1C Al-Battani', '1', 'SD', 'TA-2025/2026-GANJIL', '', '30'
            ]);
            fclose($out);
        }, 'template-impor-kelas.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    // ================= MATA PELAJARAN =================
    public function exportMataPelajaran(array $filters = []): StreamedResponse
    {
        $query = MataPelajaran::query()->with(['unit', 'kurikulum:id,kode_kurikulum']);

        if (!empty($filters['unit_id'])) {
            $query->where('unit_id', $filters['unit_id']);
        }
        if (!empty($filters['kurikulum_id'])) {
            $query->whereHas('kurikulum', fn ($q) => $q->where('kurikulum.id', $filters['kurikulum_id']));
        }
        if (!empty($filters['kelompok'])) {
            $query->where('kelompok', $filters['kelompok']);
        }
        if (!empty($filters['search'])) {
            $s = $filters['search'];
            $query->where(function ($q) use ($s) {
                $q->where('nama_mapel', 'like', "%{$s}%")
                  ->orWhere('kode_mapel', 'like', "%{$s}%");
            });
        }

        $filename = 'data-mata-pelajaran-' . date('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'ID', 'Kode Mapel', 'Nama Mata Pelajaran', 'Kode Unit', 'Unit Sekolah',
                'Kelompok', 'Beban Jam (JP)', 'Kurikulum', 'Keterangan'
            ]);

            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $m) {
                    fputcsv($out, [
                        $m->id,
                        $m->kode_mapel,
                        $m->nama_mapel,
                        $m->unit?->kode_unit ?: '',
                        $m->unit?->nama_unit ?: '',
                        $m->kelompok,
                        $m->beban_jam,
                        $m->kurikulum->pluck('kode_kurikulum')->implode('; '),
                        $m->keterangan ?: '',
                    ]);
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function templateMataPelajaran(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'kode_mapel', 'nama_mapel', 'kode_unit', 'kelompok', 'beban_jam', 'kode_kurikulum', 'keterangan'
            ]);
            fputcsv($out, [
                'ROB-SMP', 'Robotika & Kecerdasan Buatan', 'SMP', 'ekstrakurikuler', '2', 'KUMER-2026', 'Kurikulum Tambahan'
            ]);
            fclose($out);
        }, 'template-impor-mata-pelajaran.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    // ================= BANGUNAN =================
    public function exportBangunan(array $filters = []): StreamedResponse
    {
        $query = Bangunan::query()->with('unit')->withCount('ruang');

        if (!empty($filters['unit_id'])) {
            $query->where('unit_id', $filters['unit_id']);
        }
        if (!empty($filters['kondisi'])) {
            $query->where('kondisi', $filters['kondisi']);
        }
        if (!empty($filters['search'])) {
            $s = $filters['search'];
            $query->where(function ($q) use ($s) {
                $q->where('nama_bangunan', 'like', "%{$s}%")
                  ->orWhere('kode_bangunan', 'like', "%{$s}%");
            });
        }

        $filename = 'data-bangunan-' . date('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'ID', 'Kode Bangunan', 'Nama Bangunan', 'Kode Unit', 'Unit Sekolah',
                'Jumlah Lantai', 'Luas (m2)', 'Latitude', 'Longitude', 'Area (GeoJSON)', 'Kondisi', 'Jumlah Ruang', 'Keterangan'
            ]);

            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $b) {
                    fputcsv($out, [
                        $b->id,
                        $b->kode_bangunan,
                        $b->nama_bangunan,
                        $b->unit?->kode_unit ?: ($b->unit_id === null ? 'YAYASAN' : ''),
                        $b->unit?->nama_unit ?: ($b->unit_id === null ? 'Yayasan Putra Harapan' : ''),
                        $b->jumlah_lantai,
                        $b->luas ?: '',
                        $b->latitude ?? '',
                        $b->longitude ?? '',
                        $b->area ? json_encode($b->area) : '',
                        $b->kondisi,
                        $b->ruang_count ?? 0,
                        $b->keterangan ?: '',
                    ]);
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function templateBangunan(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'kode_bangunan', 'nama_bangunan', 'kode_unit', 'jumlah_lantai', 'luas', 'latitude', 'longitude', 'area', 'kondisi', 'keterangan'
            ]);
            // area opsional: GeoJSON Polygon, posisi [longitude, latitude], titik akhir = titik awal.
            fputcsv($out, [
                'GDG-SMP-B', 'Gedung Olahraga & Serbaguna', 'SMP', '2', '850', '-7.4243', '109.2396',
                '{"type":"Polygon","coordinates":[[[109.2394,-7.4245],[109.2398,-7.4245],[109.2398,-7.4241],[109.2394,-7.4241],[109.2394,-7.4245]]]}',
                'baik', 'Fasilitas Indoor'
            ]);
            fclose($out);
        }, 'template-impor-bangunan.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    // ================= RUANG =================
    public function exportRuang(array $filters = []): StreamedResponse
    {
        $query = Ruang::query()->with('bangunan.unit');

        if (!empty($filters['bangunan_id'])) {
            $query->where('bangunan_id', $filters['bangunan_id']);
        }
        if (!empty($filters['fungsi'])) {
            $query->where('fungsi', $filters['fungsi']);
        }
        if (!empty($filters['search'])) {
            $s = $filters['search'];
            $query->where(function ($q) use ($s) {
                $q->where('nama_ruang', 'like', "%{$s}%")
                  ->orWhere('kode_ruang', 'like', "%{$s}%");
            });
        }

        $filename = 'data-ruang-' . date('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'ID', 'Kode Ruang', 'Nama Ruangan', 'Kode Bangunan', 'Nama Gedung',
                'Unit Sekolah', 'Lantai', 'Fungsi', 'Kapasitas', 'Kondisi', 'Keterangan'
            ]);

            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->id,
                        $r->kode_ruang,
                        $r->nama_ruang,
                        $r->bangunan?->kode_bangunan ?: '',
                        $r->bangunan?->nama_bangunan ?: '',
                        $r->bangunan?->unit?->nama_unit ?: '',
                        $r->lantai,
                        $r->fungsi,
                        $r->kapasitas,
                        $r->kondisi,
                        $r->keterangan ?: '',
                    ]);
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function templateRuang(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'kode_ruang', 'nama_ruang', 'kode_bangunan', 'lantai', 'fungsi', 'kapasitas', 'kondisi', 'keterangan'
            ]);
            fputcsv($out, [
                'R-SD-205', 'Ruang Multimedia & Podcast', 'GDG-SD-A', '2', 'laboratorium', '25', 'baik', 'Perangkat Audio Visual'
            ]);
            fclose($out);
        }, 'template-impor-ruang.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    // ================= VENDOR =================
    public function exportVendor(array $filters = []): StreamedResponse
    {
        $query = Vendor::query();

        if (!empty($filters['kategori'])) {
            $query->where('kategori', $filters['kategori']);
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['search'])) {
            $s = $filters['search'];
            $query->where(function ($q) use ($s) {
                $q->where('nama_vendor', 'like', "%{$s}%")
                  ->orWhere('kode_vendor', 'like', "%{$s}%");
            });
        }

        $filename = 'data-vendor-' . date('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'ID', 'Kode Vendor', 'Nama Perusahaan', 'Kategori',
                'Nama Kontak PIC', 'Telepon', 'Email', 'Alamat', 'Status'
            ]);

            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $v) {
                    fputcsv($out, [
                        $v->id,
                        $v->kode_vendor,
                        $v->nama_vendor,
                        $v->kategori,
                        $v->nama_kontak ?: '',
                        $v->telepon,
                        $v->email ?: '',
                        $v->alamat ?: '',
                        $v->status,
                    ]);
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function templateVendor(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'kode_vendor', 'nama_vendor', 'kategori', 'nama_kontak', 'telepon', 'email', 'alamat', 'status'
            ]);
            fputcsv($out, [
                'VND-006', 'CV Berkah Alat Tulis', 'sarana_prasarana', 'Bambang Supriyanto', '081234567890', 'sales@berkahat.com', 'Jl. Masjid No. 20, Purwokerto', 'aktif'
            ]);
            fclose($out);
        }, 'template-impor-vendor.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    // ================= EKSTRAKURIKULER =================
    public function exportEkstrakurikuler(array $filters = []): StreamedResponse
    {
        $query = Ekstrakurikuler::query()->with(['unit', 'kurikulum:id,kode_kurikulum,nama_kurikulum', 'pembina', 'ruang']);

        if (!empty($filters['unit_id'])) {
            $query->where('unit_id', $filters['unit_id']);
        }
        if (!empty($filters['kurikulum_id'])) {
            $kurId = (int) $filters['kurikulum_id'];
            $query->whereHas('kurikulum', fn ($q) => $q->where('kurikulum.id', $kurId));
        } elseif (!empty($filters['tahun_ajaran_id'])) {
            $taId = (int) $filters['tahun_ajaran_id'];
            $query->whereHas('kurikulum.tahunAjaran', fn ($q) => $q->where('tahun_ajaran.id', $taId));
        }
        if (!empty($filters['pembina_id'])) {
            $query->where('pembina_id', $filters['pembina_id']);
        }
        if (!empty($filters['hari'])) {
            $query->where('hari', strtolower((string) $filters['hari']));
        }
        if (!empty($filters['kategori'])) {
            $query->where('kategori', $filters['kategori']);
        }
        if (isset($filters['is_aktif']) && $filters['is_aktif'] !== '') {
            $query->where('is_aktif', filter_var($filters['is_aktif'], FILTER_VALIDATE_BOOLEAN));
        }
        if (!empty($filters['search'])) {
            $s = $filters['search'];
            $query->where(function ($q) use ($s) {
                $q->where('nama_ekskul', 'like', "%{$s}%")
                  ->orWhere('kode_ekskul', 'like', "%{$s}%")
                  ->orWhere('lokasi', 'like', "%{$s}%");
            });
        }

        $filename = 'data-ekstrakurikuler-' . date('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'ID', 'Kode Ekskul', 'Nama Ekstrakurikuler', 'Kode Unit', 'Unit Sekolah',
                'Kurikulum', 'Pembina', 'Hari', 'Jam Mulai', 'Jam Selesai',
                'Ruang', 'Lokasi', 'Kategori', 'Kuota Default', 'Status', 'Deskripsi'
            ]);

            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $e) {
                    $kurikulumLabel = $e->kurikulum
                        ->map(fn ($k) => $k->kode_kurikulum . ($k->pivot?->is_wajib ? ':wajib' : ':pilihan'))
                        ->implode('; ');

                    fputcsv($out, [
                        $e->id,
                        $e->kode_ekskul,
                        $e->nama_ekskul,
                        $e->unit?->kode_unit ?: '',
                        $e->unit?->nama_unit ?: '',
                        $kurikulumLabel,
                        $e->pembina?->nama ?: '',
                        $e->hari ? (JadwalPelajaran::HARI_LABELS[$e->hari] ?? ucfirst($e->hari)) : '',
                        JadwalPelajaran::formatTimeShort($e->jam_mulai) ?: '',
                        JadwalPelajaran::formatTimeShort($e->jam_selesai) ?: '',
                        $e->ruang?->nama_ruang ?: '',
                        $e->lokasi ?: '',
                        $e->kategori,
                        $e->kuota_default ?? '',
                        $e->is_aktif ? 'aktif' : 'non_aktif',
                        $e->deskripsi ?: '',
                    ]);
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function templateEkstrakurikuler(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'kode_ekskul', 'nama_ekskul', 'kode_unit', 'kode_kurikulum', 'nip_pembina',
                'hari', 'jam_mulai', 'jam_selesai', 'kode_ruang', 'lokasi',
                'kategori', 'kuota_default', 'is_aktif', 'deskripsi'
            ]);
            fputcsv($out, [
                'PRM-SD', 'Pramuka Penggalang', 'SD', 'K13-2013:wajib; KUMER-2026:pilihan', '',
                'jumat', '15:00', '16:30', '', 'Lapangan Utama Sekolah',
                'wajib', '40', '1', 'Kegiatan kepramukaan siswa'
            ]);
            fclose($out);
        }, 'template-impor-ekstrakurikuler.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    // ================= GURU MAPEL =================
    public function exportGuruMapel(array $filters = []): StreamedResponse
    {
        $query = GuruMapel::query()->with([
            'kelas.unit',
            'tahunAjaran',
            'mataPelajaran',
            'guru',
        ]);

        if (!empty($filters['unit_id'])) {
            $unitId = (int) $filters['unit_id'];
            $query->whereHas('kelas', fn ($q) => $q->where('unit_id', $unitId));
        }
        if (!empty($filters['tahun_ajaran_id'])) {
            $query->where('tahun_ajaran_id', (int) $filters['tahun_ajaran_id']);
        }
        if (!empty($filters['kelas_id'])) {
            $query->where('kelas_id', (int) $filters['kelas_id']);
        }
        if (!empty($filters['guru_id'])) {
            $query->where('guru_id', (int) $filters['guru_id']);
        }
        if (!empty($filters['mata_pelajaran_id'])) {
            $query->where('mata_pelajaran_id', (int) $filters['mata_pelajaran_id']);
        }

        $filename = 'data-guru-mapel-' . date('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'ID', 'Kode Unit', 'Kode TA', 'Kode Kelas', 'Nama Kelas',
                'Kode Mapel', 'Nama Mata Pelajaran', 'NIP Guru', 'NIK Guru', 'Nama Guru', 'Status', 'Keterangan'
            ]);

            $query->latest('id')->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $gm) {
                    fputcsv($out, [
                        $gm->id,
                        $gm->kelas?->unit?->kode_unit ?: '',
                        $gm->tahunAjaran?->kode ?: '',
                        $gm->kelas?->kode_kelas ?: '',
                        $gm->kelas?->nama_kelas ?: '',
                        $gm->mataPelajaran?->kode_mapel ?: '',
                        $gm->mataPelajaran?->nama_mapel ?: '',
                        $gm->guru?->nip ?: '',
                        $gm->guru?->nik ?: '',
                        $gm->guru?->nama ?: '',
                        $gm->is_aktif ? 'Aktif' : 'Non-aktif',
                        $gm->keterangan ?: '',
                    ]);
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function templateGuruMapel(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'kode_kelas', 'kode_mapel', 'nip_guru', 'keterangan'
            ]);
            fputcsv($out, [
                'KLS-SMP-7A-2026', 'MAT-SMP', '198501012010011001', 'Pengampu Utama (boleh pakai NIP atau NIK guru)'
            ]);
            fclose($out);
        }, 'template-impor-guru-mapel.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    // ================= JADWAL PELAJARAN =================
    public function exportJadwalPelajaran(array $filters = []): StreamedResponse
    {
        $query = JadwalPelajaran::query()->with([
            'kelas.unit',
            'tahunAjaran',
            'mataPelajaran',
            'guru',
            'ruang',
        ]);

        if (!empty($filters['unit_id'])) {
            $unitId = (int) $filters['unit_id'];
            $query->whereHas('kelas', fn ($q) => $q->where('unit_id', $unitId));
        }
        if (!empty($filters['tahun_ajaran_id'])) {
            $query->where('tahun_ajaran_id', (int) $filters['tahun_ajaran_id']);
        }
        if (!empty($filters['kelas_id'])) {
            $query->where('kelas_id', (int) $filters['kelas_id']);
        }
        if (!empty($filters['guru_id'])) {
            $query->where('guru_id', (int) $filters['guru_id']);
        }
        if (!empty($filters['ruang_id'])) {
            $query->where('ruang_id', (int) $filters['ruang_id']);
        }
        if (!empty($filters['hari'])) {
            $query->where('hari', strtolower((string) $filters['hari']));
        }

        $filename = 'data-jadwal-pelajaran-' . date('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'ID', 'Kode Unit', 'Kode TA', 'Hari', 'Jam Ke', 'Jam Mulai', 'Jam Selesai',
                'Kode Kelas', 'Nama Kelas', 'Kode Mapel', 'Mata Pelajaran', 'NIP Guru', 'Nama Guru',
                'Kode Ruang', 'Nama Ruang', 'Status', 'Keterangan'
            ]);

            $query->orderByRaw("CASE hari
                WHEN 'senin' THEN 1
                WHEN 'selasa' THEN 2
                WHEN 'rabu' THEN 3
                WHEN 'kamis' THEN 4
                WHEN 'jumat' THEN 5
                WHEN 'sabtu' THEN 6
                WHEN 'minggu' THEN 7
                ELSE 8 END")
                ->orderBy('jam_mulai')
                ->chunk(500, function ($rows) use ($out) {
                    foreach ($rows as $j) {
                        fputcsv($out, [
                            $j->id,
                            $j->kelas?->unit?->kode_unit ?: '',
                            $j->tahunAjaran?->kode ?: '',
                            JadwalPelajaran::HARI_LABELS[$j->hari] ?? $j->hari,
                            $j->jam_ke ?? '',
                            JadwalPelajaran::formatTimeShort($j->jam_mulai) ?: '',
                            JadwalPelajaran::formatTimeShort($j->jam_selesai) ?: '',
                            $j->kelas?->kode_kelas ?: '',
                            $j->kelas?->nama_kelas ?: '',
                            $j->mataPelajaran?->kode_mapel ?: '',
                            $j->mataPelajaran?->nama_mapel ?: '',
                            $j->guru?->nip ?: '',
                            $j->guru?->nama ?: '',
                            $j->ruang?->kode_ruang ?: '',
                            $j->ruang?->nama_ruang ?: '',
                            $j->is_aktif ? 'Aktif' : 'Non-aktif',
                            $j->keterangan ?: '',
                        ]);
                    }
                });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    // ================= ALUMNI =================
    public function exportAlumni(array $filters = []): StreamedResponse
    {
        $query = app(AlumniService::class)->buildFilteredQuery($filters);

        $filename = 'data-alumni-' . date('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'ID Alumni', 'NISN', 'NIS', 'NIK', 'Nama Lengkap', 'Gender',
                'Tempat Lahir', 'Tanggal Lahir', 'No HP', 'Alamat',
                'Kode Unit Lulus', 'Unit Lulus', 'Jenjang Lulus', 'Tahun Lulus',
                'Jenjang Terakhir', 'Status Siswa Terkini', 'Unit Terkini',
                'Email SSO', 'Role SSO', 'Catatan',
            ]);

            $query->orderByDesc('tahun_lulus')->orderByDesc('id')->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $a) {
                    $s = $a->siswa;
                    fputcsv($out, [
                        $a->id,
                        $s?->nisn ?: '',
                        $s?->nis ?: '',
                        $s?->nik ?: '',
                        $s?->nama_lengkap ?: '',
                        $s?->jenis_kelamin ?: '',
                        $s?->tempat_lahir ?: '',
                        $s?->tanggal_lahir?->format('Y-m-d') ?: '',
                        $s?->no_hp ?: '',
                        $s?->alamat ?: '',
                        $a->unit?->kode_unit ?: '',
                        $a->unit?->nama_unit ?: '',
                        $a->jenjang_lulus,
                        $a->tahun_lulus,
                        $s?->latestAlumni?->jenjang_lulus ?: $a->jenjang_lulus,
                        $s?->status ?: '',
                        $s?->unit?->nama_unit ?: '',
                        $s?->user?->email ?: '',
                        $s?->user?->role ?: '',
                        $a->catatan ?: '',
                    ]);
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public function templateAlumni(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'nisn', 'nis', 'nik', 'nama_lengkap', 'nama_panggilan', 'jenis_kelamin',
                'tempat_lahir', 'tanggal_lahir', 'agama', 'kode_unit', 'tahun_lulus',
                'no_hp', 'alamat', 'angkatan', 'catatan',
            ]);
            fputcsv($out, [
                '0091234567', '20210001', '3302010101090001', 'Fauzan Ramadhan', 'Fauzan', 'L',
                'Purwokerto', '2009-04-12', 'Islam', 'SMP', '2024',
                '081234567890', 'Jl. Jend. Sudirman No. 50, Purwokerto', '2021', 'Lulus angkatan 2024',
            ]);
            fclose($out);
        }, 'template-impor-alumni.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
