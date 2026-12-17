<?php

namespace App\Http\Controllers;

use App\Models\Jurusan;
use App\Models\Perusahaan;
use App\Models\SiteSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MouController extends Controller
{
    public function builder(Request $request)
    {
        $this->authorizeAdminOrStaff();

        $perusahaanId = $request->query('perusahaan_id');
        $perusahaan = $perusahaanId ? Perusahaan::find($perusahaanId) : null;
        $mou = $this->buildMouData($request, $perusahaan);

        $perusahaans = Perusahaan::orderBy('nama_perusahaan')->get(['id', 'nama_perusahaan', 'kota', 'status_verifikasi']);
        $jurusans = Jurusan::where('is_active', true)->orderBy('nama')->get(['id', 'kode', 'nama']);

        return view('admin.mou.template', compact('mou', 'perusahaan', 'perusahaans', 'jurusans'));
    }

    public function downloadTemplate(Request $request)
    {
        $this->authorizeAdminOrStaff();

        $perusahaanId = $request->query('perusahaan_id');
        $perusahaan = $perusahaanId ? Perusahaan::find($perusahaanId) : null;
        $mou = $this->buildMouData($request, $perusahaan);

        return $this->streamMouPdf($request, $mou);
    }

    public function downloadSignedFile(Perusahaan $perusahaan, string $type)
    {
        $this->authorizeAdminOrStaff();

        return $this->serveSignedFile($perusahaan, $type);
    }

    public function perusahaanDownloadSignedFile(string $type)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan, 403);

        return $this->serveSignedFile($perusahaan, $type);
    }

    public function perusahaanDownloadTemplate(Request $request, string $type)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan, 403);
        abort_unless(in_array($type, ['bkk', 'pkl', 'lpk'], true), 404);

        $request->merge(['jenis' => $type]);
        $mou = $this->buildMouData($request, $perusahaan);

        return $this->streamMouPdf($request, $mou);
    }

    private function streamMouPdf(Request $request, array $mou)
    {
        $logoSekolah = SiteSetting::logoDataUri('logo_path');
        $logoBkk = SiteSetting::logoDataUri('bkk_logo_path');

        if ($request->query('format') === 'html') {
            return view('admin.mou.pdf', compact('mou', 'logoSekolah', 'logoBkk'));
        }

        $safePartner = preg_replace('/[^A-Za-z0-9\-]/', '-', Str::ascii($mou['pihak_kedua_perusahaan'] ?: 'Mitra-Industri'));
        $prefix = match ($mou['jenis']) {
            'pkl' => 'Template-MoU-PKL',
            'lpk' => 'Template-MoU-LPK',
            default => 'Template-MoU-BKK',
        };

        return Pdf::loadView('admin.mou.pdf', compact('mou', 'logoSekolah', 'logoBkk'))
            ->setPaper('a4', 'portrait')
            ->download("{$prefix}-{$safePartner}.pdf");
    }

    private function serveSignedFile(Perusahaan $perusahaan, string $type)
    {
        abort_unless(in_array($type, ['bkk', 'pkl', 'lpk'], true), 404);
        $path = match ($type) {
            'pkl' => $perusahaan->mou_pkl_file_path,
            'lpk' => $perusahaan->mou_lpk_file_path,
            default => $perusahaan->mou_file_path,
        };
        abort_unless($path && Storage::disk('local')->exists($path), 404, 'Berkas MoU tidak ditemukan.');

        $fullPath = Storage::disk('local')->path($path);
        return response()->file($fullPath);
    }

    private function buildMouData(Request $request, ?Perusahaan $perusahaan): array
    {
        $rawJenis = $request->query('jenis');
        $jenis = in_array($rawJenis, ['bkk', 'pkl', 'lpk'], true) ? $rawJenis : 'bkk';
        $isPkl = $jenis === 'pkl';
        $isLpk = $jenis === 'lpk';

        $defaults = $this->extractSchoolSignatoryDefaults($jenis);

        $rawDate = (string) $request->query('tanggal_ttd', '');
        $tanggalTtd = $rawDate && strtotime($rawDate) ? Carbon::parse($rawDate) : now();

        $durasiTahun = max(1, min(10, (int) $request->query('durasi_tahun', 2)));
        $mulaiDefault = match ($jenis) {
            'pkl' => $perusahaan?->mou_pkl_mulai,
            'lpk' => $perusahaan?->mou_lpk_mulai,
            default => $perusahaan?->mou_mulai,
        };
        $berakhirDefault = match ($jenis) {
            'pkl' => $perusahaan?->mou_pkl_berakhir,
            'lpk' => $perusahaan?->mou_lpk_berakhir,
            default => $perusahaan?->mou_berakhir,
        };

        $tanggalMulai = $mulaiDefault ?: $tanggalTtd->copy();
        $tanggalBerakhir = $berakhirDefault ?: $tanggalMulai->copy()->addYears($durasiTahun);

        $defaultNomor = match ($jenis) {
            'pkl' => $perusahaan?->mou_pkl_nomor ?: '421.5/MoU-PKL/'.config('school.tahun_ajaran', date('Y')).'/____',
            'lpk' => $perusahaan?->mou_lpk_nomor ?: '421.5/MoU-LPK/'.config('school.tahun_ajaran', date('Y')).'/____',
            default => $perusahaan?->mou_nomor ?: '421.5/MoU-BKK/'.config('school.tahun_ajaran', date('Y')).'/____',
        };

        $alamatPerusahaan = collect([
            $perusahaan?->alamat,
            $perusahaan?->kota,
            $perusahaan?->provinsi,
        ])->filter()->implode(', ');

        $kompetensi = trim((string) $request->query('kompetensi_keahlian', ''));
        if ($kompetensi === '') {
            $jurusanNames = Jurusan::where('is_active', true)->orderBy('nama')->pluck('nama')->all();
            $kompetensi = count($jurusanNames) ? implode(', ', $jurusanNames) : 'Semua Kompetensi Keahlian';
        }

        return [
            'jenis' => $jenis,
            'judul_dokumen' => 'NOTA KESEPAHAMAN KERJA SAMA (MEMORANDUM OF UNDERSTANDING)',
            'subjudul_dokumen' => match ($jenis) {
                'pkl' => 'PENYELENGGARAAN PRAKTIK KERJA LAPANGAN (PKL) DAN SINKRONISASI KOMPETENSI INDUSTRI',
                'lpk' => 'PELATIHAN BAHASA, PEMAGANGAN, DAN PENYALURAN TENAGA KERJA KE LUAR NEGERI MELALUI LPK / SO TERAKREDITASI',
                default => 'PENYALURAN LULUSAN, REKRUTMEN TENAGA KERJA, DAN PENGEMBANGAN KARIER MELALUI BURSA KERJA KHUSUS (BKK)',
            },
            'nomor_mou' => trim((string) $request->query('nomor_mou', $defaultNomor)) ?: $defaultNomor,
            'tanggal_ttd' => $tanggalTtd,
            'tanggal_ttd_label' => $this->formatIndonesianDate($tanggalTtd),
            'hari_ttd' => $this->formatIndonesianDay($tanggalTtd),
            'durasi_tahun' => $durasiTahun,
            'tanggal_mulai_label' => $tanggalMulai->format('d/m/Y'),
            'tanggal_berakhir_label' => $tanggalBerakhir->format('d/m/Y'),
            'tempat_ttd' => trim((string) $request->query('tempat_ttd', $this->extractCityFromAddress())) ?: 'Kota/Kabupaten',
            'pihak_pertama_nama' => trim((string) $request->query('pihak_pertama_nama', $defaults['nama'])) ?: '___________________________',
            'pihak_pertama_jabatan' => trim((string) $request->query('pihak_pertama_jabatan', $defaults['jabatan'])) ?: $defaults['jabatan'],
            'pihak_pertama_nip' => trim((string) $request->query('pihak_pertama_nip', '')),
            'pihak_kedua_perusahaan' => trim((string) $request->query('pihak_kedua_perusahaan', $perusahaan?->nama_perusahaan ?? ($isLpk ? 'LPK ____________________________' : 'PT / CV ____________________________'))),
            'pihak_kedua_nib' => trim((string) $request->query('pihak_kedua_nib', $perusahaan?->nib ?? '')),
            'pihak_kedua_izin_lpk' => trim((string) $request->query('pihak_kedua_izin_lpk', $perusahaan?->nomor_izin_lpk ?? '')),
            'pihak_kedua_negara_tujuan' => trim((string) $request->query('pihak_kedua_negara_tujuan', $perusahaan?->negara_tujuan ?: 'Jepang / Luar Negeri')),
            'pihak_kedua_bidang' => trim((string) $request->query('pihak_kedua_bidang', $perusahaan?->bidang_usaha ?? ($isLpk ? 'Lembaga Pelatihan Kerja & Penyaluran Luar Negeri' : 'Industri / Dunia Usaha / Dunia Kerja'))),
            'pihak_kedua_alamat' => trim((string) $request->query('pihak_kedua_alamat', $alamatPerusahaan ?: 'Alamat Mitra')),
            'pihak_kedua_nama' => trim((string) $request->query('pihak_kedua_nama', $perusahaan?->nama_pic ?? '___________________________')),
            'pihak_kedua_jabatan' => trim((string) $request->query('pihak_kedua_jabatan', $perusahaan?->jabatan_pic ?? ($isLpk ? 'Direktur / Pimpinan LPK' : 'Pimpinan / HRD Perusahaan'))),
            'kompetensi_keahlian' => $kompetensi,
            'ruang_lingkup_tambahan' => trim((string) $request->query('ruang_lingkup_tambahan', $perusahaan?->mou_catatan ?? '')),
        ];
    }

    private function extractSchoolSignatoryDefaults(string $jenis): array
    {
        $lines = preg_split('/\r\n|\r|\n/', (string) config('school.struktur_pengurus', ''));
        $kepsek = null;
        $hubin = null;
        $bkk = null;

        foreach ($lines as $line) {
            if (! str_contains($line, '|')) {
                continue;
            }
            [$jabatan, $nama] = array_map('trim', explode('|', $line, 2));
            $low = Str::lower($jabatan);
            if (! $kepsek && str_contains($low, 'kepala sekolah')) {
                $kepsek = ['jabatan' => $jabatan, 'nama' => $nama];
            } elseif (! $hubin && (str_contains($low, 'hubin') || str_contains($low, 'hubungan industri'))) {
                $hubin = ['jabatan' => $jabatan, 'nama' => $nama];
            } elseif (! $bkk && str_contains($low, 'ketua bkk')) {
                $bkk = ['jabatan' => $jabatan, 'nama' => $nama];
            }
        }

        if ($kepsek) {
            return $kepsek;
        }
        if ($jenis === 'pkl' && $hubin) {
            return $hubin;
        }
        if ($jenis === 'bkk' && $bkk) {
            return $bkk;
        }

        return [
            'jabatan' => $jenis === 'pkl' ? 'Kepala Sekolah / Waka Hubin' : 'Kepala Sekolah / Penanggung Jawab BKK',
            'nama' => '___________________________',
        ];
    }

    private function extractCityFromAddress(): string
    {
        $addr = (string) config('school.address', '');
        $parts = array_values(array_filter(array_map('trim', explode(',', $addr))));
        return count($parts) ? end($parts) : 'Bandung';
    }

    private function formatIndonesianDay(Carbon $date): string
    {
        return match ((int) $date->dayOfWeek) {
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            default => 'Sabtu',
        };
    }

    private function formatIndonesianDate(Carbon $date): string
    {
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        return $date->day.' '.($months[$date->month] ?? $date->format('F')).' '.$date->year;
    }

    private function authorizeAdminOrStaff(): void
    {
        $u = Auth::user();
        if (! $u || ! $u->hasAnyRole(['admin', 'staff_bkk', 'kepala_sekolah', 'guru_kaprog'])) {
            abort(403, 'Akses ditolak.');
        }
    }
}
