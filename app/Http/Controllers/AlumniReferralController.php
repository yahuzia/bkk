<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AlumniReferral;
use App\Models\Jurusan;
use App\Models\Lowongan;
use App\Models\Perusahaan;
use App\Models\User;
use App\Notifications\BkkNotification;
use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AlumniReferralController extends Controller
{
    public function __construct(private ImageService $images) {}

    private function kaprogJurusanId(): ?int
    {
        $user = Auth::user();
        if ($user && $user->hasRole('guru_kaprog') && ! $user->hasAnyRole(['admin', 'staff_bkk', 'kepala_sekolah'])) {
            return $user->jurusan_id;
        }

        return null;
    }

    private function authorizeAdminView(): void
    {
        $user = Auth::user();
        abort_unless($user && $user->hasAnyRole(['admin', 'staff_bkk', 'kepala_sekolah', 'guru_kaprog']), 403);
    }

    private function authorizeBkkOrKaprog(AlumniReferral $referral): void
    {
        $user = Auth::user();
        abort_unless($user && $user->hasAnyRole(['admin', 'staff_bkk', 'guru_kaprog']), 403);
        if ($kaprogJurusan = $this->kaprogJurusanId()) {
            abort_unless(
                $referral->jurusan_id === $kaprogJurusan || is_null($referral->jurusan_id),
                403,
                'Anda hanya dapat memproses rekomendasi jurusan Anda.'
            );
        }
    }

    // ==================== PORTAL ALUMNI ====================

    public function alumniIndex()
    {
        $alumni = Auth::user()?->alumni;
        abort_unless($alumni, 403, 'Hanya akun alumni / siswa yang dapat mengakses halaman ini.');

        $referrals = AlumniReferral::with(['jurusan', 'perusahaan', 'lowongan', 'processor'])
            ->where('alumni_id', $alumni->id)
            ->latest()
            ->paginate(10);

        $jurusans = Jurusan::orderBy('nama')->get();

        return view('alumni.referrals.index', compact('alumni', 'referrals', 'jurusans'));
    }

    public function alumniStore(Request $request)
    {
        $alumni = Auth::user()?->alumni;
        abort_unless($alumni, 403);

        $data = $request->validate([
            'jenis' => ['required', 'in:kerja,pkl,kerja_dan_pkl'],
            'nama_instansi' => ['required', 'string', 'max:180'],
            'bidang_usaha' => ['nullable', 'string', 'max:150'],
            'kota' => ['nullable', 'string', 'max:100'],
            'alamat_instansi' => ['nullable', 'string', 'max:500'],
            'posisi' => ['required', 'string', 'max:180'],
            'kuota' => ['nullable', 'integer', 'min:1', 'max:500'],
            'jurusan_id' => ['nullable', 'exists:jurusans,id'],
            'jabatan_alumni' => ['nullable', 'string', 'max:150'],
            'kontak_hrd_nama' => ['nullable', 'string', 'max:120'],
            'kontak_hrd_jabatan' => ['nullable', 'string', 'max:100'],
            'kontak_hrd_telepon' => ['nullable', 'string', 'max:50'],
            'kontak_hrd_email' => ['nullable', 'email', 'max:150'],
            'deskripsi' => ['required', 'string', 'max:3000'],
            'batas_tanggal' => ['nullable', 'date'],
            'lampiran' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $lampiranPath = null;
        if ($request->hasFile('lampiran')) {
            $lampiranPath = $this->images->storeAsWebp($request->file('lampiran'), 'referrals', 'public', 1200, 82)['path'];
        }

        $referral = AlumniReferral::create([
            'alumni_id' => $alumni->id,
            'jurusan_id' => $data['jurusan_id'] ?? null,
            'jenis' => $data['jenis'],
            'nama_instansi' => $data['nama_instansi'],
            'bidang_usaha' => $data['bidang_usaha'] ?? null,
            'kota' => $data['kota'] ?? null,
            'alamat_instansi' => $data['alamat_instansi'] ?? null,
            'posisi' => $data['posisi'],
            'kuota' => $data['kuota'] ?? null,
            'jabatan_alumni' => $data['jabatan_alumni'] ?? ($alumni->posisi ?: null),
            'kontak_hrd_nama' => $data['kontak_hrd_nama'] ?? null,
            'kontak_hrd_jabatan' => $data['kontak_hrd_jabatan'] ?? null,
            'kontak_hrd_telepon' => $data['kontak_hrd_telepon'] ?? null,
            'kontak_hrd_email' => $data['kontak_hrd_email'] ?? null,
            'deskripsi' => $data['deskripsi'],
            'batas_tanggal' => $data['batas_tanggal'] ?? null,
            'bersedia_penghubung' => $request->boolean('bersedia_penghubung', true),
            'lampiran_path' => $lampiranPath,
            'status' => 'menunggu',
        ]);

        $this->notifyStaffOnNewReferral($referral);
        ActivityLog::record(
            'rekomendasi_alumni_create',
            'Alumni mengirim rekomendasi ' . $referral->jenis_label . ' di ' . $referral->nama_instansi,
            $referral
        );

        return redirect()->route('alumni.rekomendasi.index')
            ->with('success', 'Rekomendasi Anda berhasil dikirim ke BKK untuk diverifikasi dan ditindaklanjuti.');
    }

    public function alumniDestroy(AlumniReferral $referral)
    {
        $alumni = Auth::user()?->alumni;
        abort_unless($alumni && $referral->alumni_id === $alumni->id, 403);

        if ($referral->status !== 'menunggu') {
            return back()->with('error', 'Rekomendasi yang sudah diproses BKK tidak dapat dihapus.');
        }

        if ($referral->lampiran_path && Storage::disk('public')->exists($referral->lampiran_path)) {
            Storage::disk('public')->delete($referral->lampiran_path);
        }

        $referral->delete();

        return back()->with('success', 'Pengajuan rekomendasi berhasil dibatalkan.');
    }

    // ==================== PANEL BKK & KAPROG ====================

    public function adminIndex(Request $request)
    {
        $this->authorizeAdminView();
        $kaprogJurusan = $this->kaprogJurusanId();

        $baseQ = AlumniReferral::query()
            ->when($kaprogJurusan, function ($q) use ($kaprogJurusan) {
                $q->where(function ($w) use ($kaprogJurusan) {
                    $w->where('jurusan_id', $kaprogJurusan)->orWhereNull('jurusan_id');
                });
            });

        $counts = [
            'menunggu' => (clone $baseQ)->where('status', 'menunggu')->count(),
            'diproses' => (clone $baseQ)->where('status', 'diproses')->count(),
            'disetujui_tayang' => (clone $baseQ)->where('status', 'disetujui_tayang')->count(),
            'diteruskan_pkl' => (clone $baseQ)->where('status', 'diteruskan_pkl')->count(),
        ];

        $q = (clone $baseQ)->with(['alumni.user', 'alumni.jurusan', 'jurusan', 'perusahaan', 'lowongan', 'processor'])->latest();

        if ($request->filled('status')) {
            $q->where('status', $request->status);
        }
        if ($request->filled('jenis')) {
            $q->where('jenis', $request->jenis);
        }
        if ($request->filled('jurusan_id') && ! $kaprogJurusan) {
            $q->where('jurusan_id', $request->jurusan_id);
        }
        if ($request->filled('q')) {
            $term = trim($request->q);
            $q->where(function ($w) use ($term) {
                $w->where('nama_instansi', 'like', "%{$term}%")
                    ->orWhere('posisi', 'like', "%{$term}%")
                    ->orWhere('kota', 'like', "%{$term}%")
                    ->orWhereHas('alumni.user', fn ($u) => $u->where('name', 'like', "%{$term}%"));
            });
        }

        $referrals = $q->paginate(15)->withQueryString();
        $jurusans = Jurusan::orderBy('nama')->get();
        $perusahaans = Perusahaan::orderBy('nama_perusahaan')->get(['id', 'nama_perusahaan']);

        return view('admin.referrals.index', compact('referrals', 'jurusans', 'perusahaans', 'counts'));
    }

    public function adminUpdateStatus(Request $request, AlumniReferral $referral)
    {
        $this->authorizeBkkOrKaprog($referral);

        $data = $request->validate([
            'status' => ['required', 'in:menunggu,diproses,diteruskan_pkl,ditutup,ditolak'],
            'catatan_bkk' => ['nullable', 'string', 'max:2000'],
            'perusahaan_id' => ['nullable', 'exists:perusahaans,id'],
        ]);

        $referral->update([
            'status' => $data['status'],
            'catatan_bkk' => $data['catatan_bkk'] ?? $referral->catatan_bkk,
            'perusahaan_id' => array_key_exists('perusahaan_id', $data) ? $data['perusahaan_id'] : $referral->perusahaan_id,
            'diproses_oleh' => Auth::id(),
            'diproses_pada' => now(),
        ]);

        $this->notifyAlumniStatus($referral);
        ActivityLog::record(
            'rekomendasi_alumni_status',
            'Memperbarui status rekomendasi ' . $referral->nama_instansi . ' -> ' . $referral->status_label,
            $referral
        );

        return back()->with('success', 'Status rekomendasi berhasil diperbarui menjadi: ' . $referral->status_label . '.');
    }

    public function adminPublishLowongan(Request $request, AlumniReferral $referral)
    {
        $user = Auth::user();
        abort_unless($user && $user->hasAnyRole(['admin', 'staff_bkk']), 403, 'Hanya Admin / Staf BKK yang dapat menayangkan lowongan.');

        if ($referral->lowongan_id && $referral->lowongan) {
            return back()->with('error', 'Rekomendasi ini sudah ditayangkan sebagai lowongan.');
        }

        $data = $request->validate([
            'perusahaan_id' => ['nullable', 'exists:perusahaans,id'],
            'tipe' => ['nullable', 'in:fulltime,parttime,magang,kontrak'],
            'judul' => ['nullable', 'string', 'max:200'],
        ]);

        $referral->loadMissing('alumni.user');
        $alumniName = $referral->alumni?->user?->name ?? 'Alumni';
        $tahunLulus = $referral->alumni?->tahun_lulus;
        $perusahaanId = $data['perusahaan_id'] ?? $referral->perusahaan_id;

        $defaultTipe = $referral->jenis === 'pkl' ? 'magang' : 'fulltime';
        $tipe = $data['tipe'] ?? $defaultTipe;

        $judul = ! empty($data['judul'])
            ? $data['judul']
            : ($perusahaanId ? $referral->posisi : "{$referral->posisi} — {$referral->nama_instansi}");

        $brosurPath = null;
        if ($referral->lampiran_path && Storage::disk('public')->exists($referral->lampiran_path)) {
            $ext = pathinfo($referral->lampiran_path, PATHINFO_EXTENSION) ?: 'webp';
            $copyTarget = 'lowongans/ref-' . $referral->id . '-' . Str::random(6) . '.' . $ext;
            Storage::disk('public')->copy($referral->lampiran_path, $copyTarget);
            $brosurPath = $copyTarget;
        }

        $kualifikasiLines = [];
        if ($referral->kuota) {
            $kualifikasiLines[] = 'Perkiraan Kuota: ' . $referral->kuota . ' orang.';
        }
        $kualifikasiLines[] = 'Sumber Terverifikasi BKK: Rekomendasi alumni (' . $alumniName . ($tahunLulus ? ', Angkatan ' . $tahunLulus : '') . ').';
        if ($referral->bersedia_penghubung) {
            $kualifikasiLines[] = 'Alumni pengirim bersedia menjadi penghubung informasi dengan pihak instansi melalui koordinasi BKK.';
        }

        $deskripsi = "Instansi / Perusahaan: {$referral->nama_instansi}\n"
            . ($referral->bidang_usaha ? "Bidang Usaha: {$referral->bidang_usaha}\n" : '')
            . "\n{$referral->deskripsi}";

        $lowongan = DB::transaction(function () use ($referral, $perusahaanId, $judul, $tipe, $deskripsi, $kualifikasiLines, $brosurPath) {
            $created = Lowongan::create([
                'perusahaan_id' => $perusahaanId ?: null,
                'dibuat_oleh' => Auth::id(),
                'judul' => $judul,
                'deskripsi' => $deskripsi,
                'kualifikasi' => implode("\n", $kualifikasiLines),
                'jurusan_id' => $referral->jurusan_id,
                'tipe' => $tipe,
                'lokasi' => $referral->kota ?: $referral->alamat_instansi,
                'batas_lamaran' => $referral->batas_tanggal,
                'status' => 'aktif',
                'sumber' => 'admin',
                'brosur_path' => $brosurPath,
            ]);

            $referral->update([
                'status' => 'disetujui_tayang',
                'perusahaan_id' => $perusahaanId ?: null,
                'lowongan_id' => $created->id,
                'diproses_oleh' => Auth::id(),
                'diproses_pada' => now(),
            ]);

            return $created;
        });

        $this->notifyAlumniStatus($referral->fresh());
        ActivityLog::record(
            'rekomendasi_alumni_tayang',
            'Menayangkan lowongan dari rekomendasi alumni: ' . $lowongan->judul,
            $lowongan
        );

        return back()->with('success', 'Lowongan "' . $lowongan->judul . '" berhasil ditayangkan ke portal Siswa & Alumni.');
    }

    private function notifyStaffOnNewReferral(AlumniReferral $referral): void
    {
        $recipients = User::whereHas('roles', fn ($r) => $r->whereIn('name', ['admin', 'staff_bkk']))->get();

        if (in_array($referral->jenis, ['pkl', 'kerja_dan_pkl'], true)) {
            $kaprogs = User::whereHas('roles', fn ($r) => $r->where('name', 'guru_kaprog'))
                ->when($referral->jurusan_id, fn ($q) => $q->where('jurusan_id', $referral->jurusan_id))
                ->get();
            $recipients = $recipients->merge($kaprogs)->unique('id');
        }

        $alumniName = $referral->alumni?->user?->name ?? 'Alumni';
        foreach ($recipients as $staff) {
            $staff->notify(new BkkNotification(
                'Rekomendasi Kerja / PKL Baru dari Alumni',
                "{$alumniName} merekomendasikan {$referral->jenis_label} di {$referral->nama_instansi} ({$referral->posisi}).",
                route('admin.rekomendasi.index'),
                'info'
            ));
        }
    }

    private function notifyAlumniStatus(AlumniReferral $referral): void
    {
        $user = $referral->alumni?->user;
        if (! $user) {
            return;
        }

        $type = match ($referral->status) {
            'disetujui_tayang', 'diteruskan_pkl' => 'success',
            'ditolak' => 'warning',
            default => 'info',
        };

        $user->notify(new BkkNotification(
            'Update Rekomendasi: ' . $referral->nama_instansi,
            'Status rekomendasi Anda (' . $referral->posisi . ') diperbarui menjadi: ' . $referral->status_label . '.',
            route('alumni.rekomendasi.index'),
            $type
        ));
    }
}
