<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Alumni;
use App\Models\JobFairApplication;
use App\Models\Jurusan;
use App\Models\Lamaran;
use App\Models\TracerInvitation;
use App\Models\User;
use App\Notifications\BkkNotification;
use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AlumniController extends Controller
{
    public function __construct(private ImageService $images) {}
    public function tracerIndex()
    {
        $alumni = Auth::user()->alumni;
        abort_unless($alumni, 403);

        TracerInvitation::syncActiveForAlumni($alumni);

        $invitations = $alumni->tracerInvitations()
            ->with(['period', 'responses'])
            ->latest('id')
            ->get();

        $pendingInvitations = $invitations
            ->filter(fn (TracerInvitation $inv) => is_null($inv->filled_at) && $inv->period?->is_active)
            ->values();

        $historyInvitations = $invitations
            ->filter(fn (TracerInvitation $inv) => ! is_null($inv->filled_at) || ! $inv->period?->is_active)
            ->values();

        return view('alumni.tracer', compact('alumni', 'pendingInvitations', 'historyInvitations'));
    }

    public function editProfil()
    {
        $user = Auth::user();
        $alumni = $user->alumni;
        abort_unless($alumni, 404);
        $jurusans = Jurusan::where('is_active', true)->orderBy('nama')->get();

        return view('alumni.profil', compact('alumni', 'jurusans'));
    }

    public function updateProfil(Request $request)
    {
        $user = Auth::user();
        $alumni = $user->alumni;
        abort_unless($alumni, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'jurusan_id' => ['required', 'exists:jurusans,id'],
            'tahun_lulus' => ['required', 'integer', 'min:2000', 'max:'.(date('Y') + 1)],
            'is_siswa_kelas_12' => ['nullable', 'boolean'],
            'wali_kelas' => ['nullable', 'string', 'max:100'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'kabupaten_kota' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kelurahan' => ['nullable', 'string', 'max:100'],
            'kode_pos' => ['nullable', 'string', 'max:10'],
            'status' => ['required', 'in:bekerja,kuliah,wirausaha,belum_bekerja,lainnya'],
            'pekerjaan' => ['nullable', 'string', 'max:255'],
            'nama_perusahaan' => ['nullable', 'string', 'max:255'],
            'posisi' => ['nullable', 'string', 'max:255'],
            'penghasilan' => ['nullable', 'numeric', 'min:0'],
            'nama_pt' => ['nullable', 'string', 'max:255'],
            'jurusan_pt' => ['nullable', 'string', 'max:255'],
            'keahlian' => ['nullable', 'string', 'max:500'],
            'pengalaman' => ['nullable', 'string', 'max:2000'],
            'kontak_darurat_nama' => ['nullable', 'string', 'max:100'],
            'kontak_darurat_hubungan' => ['nullable', 'string', 'max:50'],
            'kontak_darurat_telepon' => ['nullable', 'string', 'max:20'],
            'izin_penghasilan' => ['nullable', 'boolean'],
            'portofolio' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        $user->update(['name' => $validated['name'], 'phone' => $validated['phone'] ?? null]);

        $keahlian = collect(explode(',', (string) ($validated['keahlian'] ?? '')))
            ->map(fn ($s) => trim($s))->filter()->values()->all();

        $pengalaman = collect(preg_split('/\r\n|\r|\n/', (string) ($validated['pengalaman'] ?? '')))
            ->map(fn ($s) => trim($s))->filter()->values()->all();

        $portofolioData = [];
        if ($request->hasFile('portofolio')) {
            if ($alumni->portofolio_path && Storage::disk('local')->exists($alumni->portofolio_path)) {
                Storage::disk('local')->delete($alumni->portofolio_path);
            }
            $file = $request->file('portofolio');
            $stored = $this->images->storePdfCompressed($file, 'portofolio/'.$alumni->id, 'local');
            $portofolioData = [
                'portofolio_path' => $stored['path'],
                'portofolio_asli' => $file->getClientOriginalName(),
            ];
        }

        $alumni->update(array_merge([
            'jurusan_id' => $validated['jurusan_id'],
            'tahun_lulus' => $validated['tahun_lulus'],
            'is_siswa_kelas_12' => $request->boolean('is_siswa_kelas_12'),
            'wali_kelas' => $validated['wali_kelas'] ?? null,
            'tempat_lahir' => $validated['tempat_lahir'] ?? null,
            'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
            'jenis_kelamin' => $validated['jenis_kelamin'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
            'provinsi' => $validated['provinsi'] ?? null,
            'kabupaten_kota' => $validated['kabupaten_kota'] ?? null,
            'kecamatan' => $validated['kecamatan'] ?? null,
            'kelurahan' => $validated['kelurahan'] ?? null,
            'kode_pos' => $validated['kode_pos'] ?? null,
            'status' => $validated['status'],
            'pekerjaan' => $validated['pekerjaan'] ?? null,
            'nama_perusahaan' => $validated['nama_perusahaan'] ?? null,
            'posisi' => $validated['posisi'] ?? null,
            'penghasilan' => $validated['penghasilan'] ?? null,
            'nama_pt' => $validated['nama_pt'] ?? null,
            'jurusan_pt' => $validated['jurusan_pt'] ?? null,
            'keahlian' => $keahlian ?: null,
            'pengalaman' => $pengalaman ?: null,
            'kontak_darurat_nama' => $validated['kontak_darurat_nama'] ?? null,
            'kontak_darurat_hubungan' => $validated['kontak_darurat_hubungan'] ?? null,
            'kontak_darurat_telepon' => $validated['kontak_darurat_telepon'] ?? null,
            'izin_penghasilan' => $request->boolean('izin_penghasilan'),
        ], $portofolioData));

        return redirect()->route('alumni.dashboard')->with('success', 'Profil alumni berhasil diperbarui.');
    }

    public function previewPortofolio(Alumni $alumni)
    {
        $user = Auth::user();
        $isOwner = $user->alumni && (int) $alumni->id === (int) $user->alumni->id;
        $isStaff = $user->hasAnyRole(['admin', 'staff_bkk', 'kepala_sekolah', 'guru_kaprog']);
        $isCompanyAllowed = false;
        if ($perusahaan = $user->resolvePerusahaan()) {
            $isCompanyAllowed = $perusahaan->status_verifikasi === 'disetujui'
                || Lamaran::where('alumni_id', $alumni->id)
                    ->whereHas('lowongan', fn ($q) => $q->where('perusahaan_id', $perusahaan->id))
                    ->exists()
                || JobFairApplication::where('alumni_id', $alumni->id)
                    ->whereHas('company', fn ($q) => $q->where('perusahaan_id', $perusahaan->id))
                    ->exists();
        }

        abort_unless($isOwner || $isStaff || $isCompanyAllowed, 403);
        abort_unless($alumni->portofolio_path && Storage::disk('local')->exists($alumni->portofolio_path), 404, 'Portofolio tidak ditemukan.');

        $safeName = $alumni->portofolio_asli ?: 'Portofolio-'.($alumni->user?->name ?? 'Alumni').'.pdf';

        return Storage::disk('local')->response($alumni->portofolio_path, $safeName, [
            'Content-Disposition' => 'inline; filename="'.addslashes($safeName).'"',
        ]);
    }

    public function destroyPortofolio()
    {
        $alumni = Auth::user()->alumni;
        abort_unless($alumni, 404);

        if ($alumni->portofolio_path && Storage::disk('local')->exists($alumni->portofolio_path)) {
            Storage::disk('local')->delete($alumni->portofolio_path);
        }

        $alumni->update([
            'portofolio_path' => null,
            'portofolio_asli' => null,
        ]);

        ActivityLog::record('hapus_portofolio', 'Menghapus file portofolio PDF.', $alumni);

        return back()->with('success', 'Portofolio berhasil dihapus.');
    }

    public function requestDeletion()
    {
        $user = Auth::user();
        $alumni = $user->alumni;
        abort_unless($alumni, 404);

        $alumni->update(['deletion_requested_at' => now()]);
        ActivityLog::record('minta_hapus_data', "Alumni {$user->name} mengajukan penghapusan/koreksi data.", $alumni);

        User::whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'staff_bkk']))
            ->each(fn (User $staff) => $staff->notify(new BkkNotification(
                'Permintaan Penghapusan Data Alumni',
                "{$user->name} ({$alumni->nisn}) mengajukan peninjauan/penghapusan data pribadi.",
                route('admin.alumni.show', $alumni),
                'warning'
            )));

        return back()->with('success', 'Permintaan penghapusan data telah dicatat dan diteruskan ke staf BKK.');
    }

    public function publicContactForm(string $token)
    {
        $alumni = Alumni::with(['user', 'jurusan'])->where('contact_update_token', $token)->firstOrFail();

        return view('alumni.contact-update', compact('alumni', 'token'));
    }

    public function publicContactUpdate(Request $request, string $token)
    {
        $alumni = Alumni::with('user')->where('contact_update_token', $token)->firstOrFail();
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:bekerja,kuliah,wirausaha,belum_bekerja,lainnya'],
            'nama_perusahaan' => ['nullable', 'string', 'max:255'],
            'posisi' => ['nullable', 'string', 'max:255'],
        ]);

        if ($alumni->user) {
            $emailConflict = User::where('email', $data['email'])->where('id', '!=', $alumni->user->id)->exists();
            if ($emailConflict) {
                return back()->withErrors(['email' => 'Email sudah dipakai akun lain.'])->withInput();
            }
            $alumni->user->update([
                'phone' => $data['phone'],
                'email' => $data['email'],
            ]);
        }

        $alumni->update([
            'alamat' => $data['alamat'] ?? $alumni->alamat,
            'status' => $data['status'],
            'nama_perusahaan' => $data['nama_perusahaan'] ?? $alumni->nama_perusahaan,
            'posisi' => $data['posisi'] ?? $alumni->posisi,
        ]);

        return back()->with('success', 'Data kontak dan status Anda berhasil diperbarui. Terima kasih!');
    }
}
