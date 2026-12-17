<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\JobFairApplication;
use App\Models\Lamaran;
use App\Models\Sertifikat;
use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class SertifikatController extends Controller
{
    public const MAX_QUOTA_BYTES = 26214400; // 25 MB per akun (UPL-02)

    public function __construct(private ImageService $images) {}

    public function index()
    {
        $alumni = Auth::user()->alumni;
        abort_unless($alumni, 404);
        $sertifikats = $alumni->sertifikats()->latest()->get();
        $usedBytes = $this->calculateUsedBytes($sertifikats);

        return view('alumni.sertifikat', [
            'alumni' => $alumni,
            'sertifikats' => $sertifikats,
            'usedBytes' => $usedBytes,
            'quotaBytes' => self::MAX_QUOTA_BYTES,
        ]);
    }

    public function store(Request $request)
    {
        $alumni = Auth::user()->alumni;
        abort_unless($alumni, 404);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'penerbit' => ['nullable', 'string', 'max:255'],
            'jenis' => ['nullable', 'string', 'max:100'],
            'nomor' => ['nullable', 'string', 'max:100'],
            'tahun' => ['nullable', 'integer', 'min:1990', 'max:'.(date('Y') + 1)],
            'berlaku_sampai' => ['nullable', 'date'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $usedBytes = $this->calculateUsedBytes($alumni->sertifikats()->get());
        if ($usedBytes >= self::MAX_QUOTA_BYTES) {
            return back()->with('error', 'Kuota penyimpanan sertifikat akun Anda (25 MB) penuh. Hapus berkas lama terlebih dahulu.');
        }

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $stored = $this->images->storeAsWebp(
                $file,
                'sertifikat/'.$alumni->id,
                'local',
                maxWidth: 1400,
                quality: 78,
                targetMaxBytes: 358400, // Target maks ~350 KB per sertifikat gambar
                maxHeight: 1400
            );
            $path = $stored['path'];
            $downloadName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME).'.webp';
        } else {
            $stored = $this->images->storePdfCompressed($file, 'sertifikat/'.$alumni->id, 'local');
            $path = $stored['path'];
            $downloadName = $file->getClientOriginalName();
        }

        $finalSize = $stored['compressed_size'];
        if ($usedBytes + $finalSize > self::MAX_QUOTA_BYTES) {
            Storage::disk('local')->delete($path);

            return back()->with('error', 'Kuota penyimpanan sertifikat akun Anda (25 MB) penuh setelah kompresi. Hapus berkas lama terlebih dahulu.');
        }

        $sertifikat = $alumni->sertifikats()->create([
            'nama' => $validated['nama'],
            'penerbit' => $validated['penerbit'] ?? null,
            'jenis' => $validated['jenis'] ?? null,
            'nomor' => $validated['nomor'] ?? null,
            'tahun' => $validated['tahun'] ?? null,
            'berlaku_sampai' => $validated['berlaku_sampai'] ?? null,
            'file_path' => $path,
            'file_asli' => $downloadName,
        ]);
        ActivityLog::record('upload_sertifikat', 'Sertifikat diunggah: '.$sertifikat->nama, $sertifikat);

        $origSize = $stored['original_size'];
        $msg = 'Sertifikat berhasil diunggah';
        if ($origSize > $finalSize && $finalSize > 0) {
            $pct = (int) round((1 - ($finalSize / $origSize)) * 100);
            $msg .= ' dan dikompresi ('.$this->formatBytes($origSize).' -> '.$this->formatBytes($finalSize).", hemat {$pct}%).";
        } else {
            $msg .= ' ('.$this->formatBytes($finalSize).').';
        }

        return back()->with('success', $msg);
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.').' MB';
        }

        return max(1, (int) round($bytes / 1024)).' KB';
    }

    public function download(Sertifikat $sertifikat)
    {
        $this->authorizeRead($sertifikat);

        return Storage::disk('local')->download($sertifikat->file_path, $sertifikat->file_asli ?: 'sertifikat');
    }

    public function preview(Sertifikat $sertifikat)
    {
        $this->authorizeRead($sertifikat);

        return Storage::disk('local')->response($sertifikat->file_path, $sertifikat->file_asli ?: 'sertifikat', [
            'Content-Disposition' => 'inline; filename="'.addslashes($sertifikat->file_asli ?: basename($sertifikat->file_path)).'"',
        ]);
    }

    private function authorizeRead(Sertifikat $sertifikat): void
    {
        $user = Auth::user();
        $isOwner = $user->alumni && $sertifikat->alumni_id === $user->alumni->id;
        $isAdmin = $user->hasAnyRole(['admin', 'staff_bkk']);
        $isApplicantCompany = false;
        if ($perusahaan = $user->resolvePerusahaan()) {
            $isTalentPoolAllowed = $perusahaan->status_verifikasi === 'disetujui'
                && (bool) ($sertifikat->alumni?->izin_tampil_perusahaan);
            $isApplicantCompany = $isTalentPoolAllowed
                || Lamaran::where('alumni_id', $sertifikat->alumni_id)
                    ->whereHas('lowongan', fn ($q) => $q->where('perusahaan_id', $perusahaan->id))
                    ->exists()
                || JobFairApplication::where('alumni_id', $sertifikat->alumni_id)
                    ->whereHas('company', fn ($q) => $q->where('perusahaan_id', $perusahaan->id))
                    ->exists();
        }

        abort_unless($isOwner || $isAdmin || $isApplicantCompany, 403);
        abort_unless(Storage::disk('local')->exists($sertifikat->file_path), 404);
    }

    public function destroy(Sertifikat $sertifikat)
    {
        $user = Auth::user();
        $isOwner = $user->alumni && $sertifikat->alumni_id === $user->alumni->id;
        $isAdmin = $user->hasAnyRole(['admin', 'staff_bkk']);
        abort_unless($isOwner || $isAdmin, 403);
        if (Storage::disk('local')->exists($sertifikat->file_path)) {
            Storage::disk('local')->delete($sertifikat->file_path);
        }
        ActivityLog::record('hapus_sertifikat', 'Sertifikat dihapus: '.$sertifikat->nama, $sertifikat);
        $sertifikat->delete();

        return back()->with('success', 'Sertifikat dihapus.');
    }

    private function calculateUsedBytes($sertifikats): int
    {
        $total = 0;
        foreach ($sertifikats as $s) {
            if (Storage::disk('local')->exists($s->file_path)) {
                $total += Storage::disk('local')->size($s->file_path);
            }
        }

        return $total;
    }
}
