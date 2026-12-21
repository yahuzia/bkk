<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Alumni;
use App\Models\Jurusan;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\LowonganRecommendation;
use App\Models\LowonganReport;
use App\Models\Penempatan;
use App\Models\Perusahaan;
use App\Models\User;
use App\Notifications\BkkNotification;
use App\Services\ImageService;
use App\Services\TalentMatcherService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LowonganController extends Controller
{
    public function __construct(private ImageService $images) {}

    // PUBLIC
    public function publik(Request $request)
    {
        $q = Lowongan::with(['perusahaan', 'jurusan'])->aktif()->latest();
        if ($request->filled('q')) {
            $term = $request->q;
            $q->where(function ($w) use ($term) {
                $w->where('judul', 'like', "%{$term}%")
                    ->orWhereHas('perusahaan', fn ($p) => $p->where('nama_perusahaan', 'like', "%{$term}%"));
            });
        }
        if ($request->filled('jurusan_id')) {
            $q->where('jurusan_id', $request->jurusan_id);
        }
        if ($request->filled('tipe')) {
            $q->where('tipe', $request->tipe);
        }
        if ($request->filled('lokasi')) {
            $q->where('lokasi', 'like', '%'.$request->lokasi.'%');
        }
        if ($request->input('penempatan') === 'luar_negeri') {
            $q->where('is_luar_negeri', true);
        } elseif ($request->input('penempatan') === 'dalam_negeri') {
            $q->where('is_luar_negeri', false);
        }
        $lowongans = $q->paginate(12)->withQueryString();
        $jurusans = Jurusan::orderBy('nama')->get();

        return view('pages.lowongan', compact('lowongans', 'jurusans'));
    }

    public function show(Lowongan $lowongan)
    {
        $lowongan->load(['perusahaan', 'jurusan']);
        $sudahLamar = false;
        if (Auth::check() && Auth::user()->alumni) {
            $sudahLamar = Lamaran::where('lowongan_id', $lowongan->id)
                ->where('alumni_id', Auth::user()->alumni->id)
                ->exists();
        }

        return view('pages.lowongan-show', compact('lowongan', 'sudahLamar'));
    }

    public function alumniIndex(Request $request, TalentMatcherService $matcher)
    {
        $alumni = Auth::user()->alumni()->with(['jurusan', 'sertifikats'])->first();
        abort_unless($alumni, 403);

        $q = Lowongan::with(['perusahaan', 'jurusan'])->aktif()->latest();
        if ($request->filled('q')) {
            $term = $request->q;
            $q->where(function ($w) use ($term) {
                $w->where('judul', 'like', "%{$term}%")
                    ->orWhereHas('perusahaan', fn ($p) => $p->where('nama_perusahaan', 'like', "%{$term}%"));
            });
        }
        if ($request->filled('jurusan_id')) {
            $q->where('jurusan_id', $request->jurusan_id);
        }
        if ($request->filled('tipe')) {
            $q->where('tipe', $request->tipe);
        }
        if ($request->input('penempatan') === 'luar_negeri') {
            $q->where('is_luar_negeri', true);
        } elseif ($request->input('penempatan') === 'dalam_negeri') {
            $q->where('is_luar_negeri', false);
        }

        $sort = $request->input('sort', 'cocok');
        $onlyMatched = $request->boolean('hanya_cocok');
        $hasEmptyCvProfile = trim((string) $alumni->keahlian_text) === ''
            && empty($alumni->pengalaman)
            && $alumni->sertifikats->isEmpty();

        $allJobs = $matcher->scoreJobsForAlumni($alumni, $q->get());

        if ($onlyMatched) {
            $allJobs = $allJobs->filter(fn ($job) => ($job->match_score ?? 0) >= 60)->values();
        }

        if ($sort !== 'terbaru') {
            $allJobs = $allJobs
                ->sort(fn ($a, $b) => ($b->match_score <=> $a->match_score) ?: ($b->id <=> $a->id))
                ->values();
        }

        $perPage = 12;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $lowongans = new LengthAwarePaginator(
            $allJobs->forPage($currentPage, $perPage)->values(),
            $allJobs->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $jurusans = Jurusan::orderBy('nama')->get();
        $appliedIds = Lamaran::where('alumni_id', $alumni->id)->pluck('lowongan_id')->all();

        return view('alumni.lowongan', compact(
            'lowongans',
            'jurusans',
            'alumni',
            'appliedIds',
            'sort',
            'onlyMatched',
            'hasEmptyCvProfile'
        ));
    }

    public function laporkan(Request $request, Lowongan $lowongan)
    {
        $data = $request->validate([
            'pelapor_nama' => ['nullable', 'string', 'max:120'],
            'pelapor_kontak' => ['nullable', 'string', 'max:120'],
            'alasan' => ['required', 'string', 'max:1500'],
        ]);

        $report = LowonganReport::create([
            'lowongan_id' => $lowongan->id,
            'user_id' => Auth::id(),
            'pelapor_nama' => $data['pelapor_nama'] ?? Auth::user()?->name,
            'pelapor_kontak' => $data['pelapor_kontak'] ?? Auth::user()?->email,
            'alasan' => $data['alasan'],
            'status' => 'baru',
        ]);

        ActivityLog::record('lapor_lowongan', "Lowongan '{$lowongan->judul}' dilaporkan.", $report);
        User::whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'staff_bkk']))
            ->each(fn (User $staff) => $staff->notify(new BkkNotification(
                'Laporan Lowongan Mencurigakan',
                "Lowongan '{$lowongan->judul}' dilaporkan oleh pelamar/pengunjung.",
                route('admin.lowongan-reports.index'),
                'warning'
            )));

        return back()->with('success', 'Laporan Anda telah dikirim ke staf BKK untuk segera ditinjau.');
    }

    // PERUSAHAAN
    public function perusahaanIndex(Request $request)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan, 404);
        $q = Lowongan::where('perusahaan_id', $perusahaan->id)
            ->where('is_job_fair_bridge', false)
            ->with('jurusan')
            ->withCount([
                'lamarans',
                'lamarans as baru_count' => fn ($w) => $w->where('status', 'dikirim'),
            ])
            ->latest();

        if ($request->filled('status')) {
            $q->where('status', $request->status);
        }
        if ($request->filled('q')) {
            $term = $request->q;
            $q->where(fn ($w) => $w->where('judul', 'like', "%{$term}%")->orWhere('lokasi', 'like', "%{$term}%"));
        }

        $lowongans = $q->get();

        return view('perusahaan.lowongan.index', compact('lowongans', 'perusahaan'));
    }

    public function perusahaanCreate()
    {
        abort_unless(Auth::user()->isPerusahaanAdmin(), 403, 'Peran Perekrut hanya dapat meninjau pelamar dan seleksi.');
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan, 404);
        $jurusans = Jurusan::orderBy('nama')->get();

        return view('perusahaan.lowongan.form', [
            'lowongan' => new Lowongan(),
            'jurusans' => $jurusans,
            'perusahaan' => $perusahaan,
        ]);
    }

    public function perusahaanStore(Request $r)
    {
        return $this->saveLowongan($r, new Lowongan());
    }

    public function perusahaanEdit(Lowongan $lowongan)
    {
        $this->authorizePerusahaan($lowongan);
        abort_unless(Auth::user()->isPerusahaanAdmin(), 403, 'Peran Perekrut hanya dapat meninjau pelamar dan seleksi.');
        $jurusans = Jurusan::orderBy('nama')->get();
        $perusahaan = Auth::user()->resolvePerusahaan();

        return view('perusahaan.lowongan.form', compact('lowongan', 'jurusans', 'perusahaan'));
    }

    public function perusahaanUpdate(Request $r, Lowongan $lowongan)
    {
        $this->authorizePerusahaan($lowongan);

        return $this->saveLowongan($r, $lowongan);
    }

    public function perusahaanDestroy(Lowongan $lowongan)
    {
        $this->authorizePerusahaan($lowongan);
        abort_unless(Auth::user()->isPerusahaanAdmin(), 403, 'Peran Perekrut tidak dapat menghapus lowongan.');
        $lowongan->delete();

        return back()->with('success', 'Lowongan dihapus.');
    }

    public function perusahaanDuplicate(Lowongan $lowongan)
    {
        $this->authorizePerusahaan($lowongan);
        abort_unless(Auth::user()->isPerusahaanAdmin(), 403, 'Peran Perekrut hanya dapat meninjau pelamar dan seleksi.');
        $copy = $lowongan->replicate(['created_at', 'updated_at', 'deleted_at']);
        $copy->judul = $lowongan->judul.' (Salinan)';
        $copy->status = 'draft';
        $copy->dibuat_oleh = Auth::id();
        $copy->save();

        ActivityLog::record('lowongan_salin', 'Menyalin lowongan: '.$copy->judul, $copy);

        return redirect()->route('perusahaan.lowongan.edit', $copy)->with('success', 'Lowongan berhasil disalin sebagai draft.');
    }

    public function perusahaanExtend(Lowongan $lowongan)
    {
        $this->authorizePerusahaan($lowongan);
        abort_unless(Auth::user()->isPerusahaanAdmin(), 403, 'Peran Perekrut hanya dapat meninjau pelamar dan seleksi.');
        $base = ($lowongan->batas_lamaran && $lowongan->batas_lamaran->isFuture()) ? $lowongan->batas_lamaran : now();
        $perusahaan = Auth::user()->resolvePerusahaan();
        $lowongan->update([
            'batas_lamaran' => $base->copy()->addDays(14)->toDateString(),
            'status' => ($perusahaan && $perusahaan->status_verifikasi === 'disetujui' && ! empty($perusahaan->logo_path)) ? 'aktif' : $lowongan->status,
        ]);

        return back()->with('success', 'Batas lamaran diperpanjang 14 hari.');
    }

    public function perusahaanToggleStatus(Lowongan $lowongan)
    {
        $this->authorizePerusahaan($lowongan);
        abort_unless(Auth::user()->isPerusahaanAdmin(), 403, 'Peran Perekrut hanya dapat meninjau pelamar dan seleksi.');
        $perusahaan = Auth::user()->resolvePerusahaan();
        if ($lowongan->status !== 'aktif') {
            if ($perusahaan && $perusahaan->status_verifikasi !== 'disetujui') {
                return back()->with('error', 'Perusahaan Anda belum diverifikasi staf BKK sehingga lowongan belum dapat ditayangkan.');
            }
            if ($perusahaan && empty($perusahaan->logo_path)) {
                return back()->with('error', 'Unggah logo perusahaan terlebih dahulu di Profil Perusahaan sebelum menayangkan lowongan.');
            }
            $lowongan->update(['status' => 'aktif']);
            $notifiedCount = $this->notifyMatchingAlumni($lowongan);
            $extra = $notifiedCount > 0 ? " {$notifiedCount} alumni dengan CV cocok telah dinotifikasikan." : '';

            return back()
                ->with('success', 'Lowongan berhasil ditayangkan ke halaman publik.' . $extra)
                ->with('matched_lowongan_id', $lowongan->id);
        }

        $lowongan->update(['status' => 'ditutup']);

        return back()->with('success', 'Lowongan ditutup.');
    }

    public function perusahaanPelamar(Request $request, Lowongan $lowongan, TalentMatcherService $matcher)
    {
        $this->authorizePerusahaan($lowongan);
        $lowongan->load(['recommendations.alumni.user', 'recommendations.alumni.jurusan']);

        $allLamarans = $lowongan->lamarans()
            ->with(['alumni.user', 'alumni.jurusan', 'alumni.sertifikats', 'documents'])
            ->latest()
            ->get();

        foreach ($allLamarans as $lam) {
            if ($lam->alumni) {
                $scored = $matcher->scoreAlumniAgainstLowongan($lam->alumni, $lowongan);
                $lam->match_score = $scored['score'];
                $lam->match_reasons = $scored['reasons'];
            } else {
                $lam->match_score = 0;
                $lam->match_reasons = [];
            }
        }

        $stageCounts = $allLamarans->countBy('status');
        $potentialCount = $allLamarans->filter(fn (Lamaran $l) => ($l->match_score ?? 0) >= 65)->count();
        $sort = $request->input('sort', 'cocok');
        $onlyPotential = $request->boolean('hanya_cocok');

        $lamarans = $allLamarans->filter(function (Lamaran $lam) use ($request, $onlyPotential) {
            if ($request->filled('status') && $lam->status !== $request->status) {
                return false;
            }
            if ($request->filled('jurusan_id') && (string) ($lam->alumni?->jurusan_id) !== (string) $request->jurusan_id) {
                return false;
            }
            if ($onlyPotential && ($lam->match_score ?? 0) < 65) {
                return false;
            }
            if ($request->filled('q')) {
                $needle = mb_strtolower(trim((string) $request->q));
                $haystack = mb_strtolower(implode(' ', [
                    $lam->alumni?->user?->name ?? '',
                    $lam->alumni?->user?->email ?? '',
                    $lam->alumni?->user?->phone ?? '',
                    $lam->catatan ?? '',
                ]));
                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        });

        if ($sort !== 'terbaru') {
            $lamarans = $lamarans->sort(fn (Lamaran $a, Lamaran $b) => ($b->match_score <=> $a->match_score) ?: ($b->id <=> $a->id));
        }

        $lamarans = $lamarans->values();

        $jurusans = Jurusan::orderBy('nama')->get();

        return view('perusahaan.lowongan.pelamar', compact(
            'lowongan',
            'lamarans',
            'stageCounts',
            'jurusans',
            'sort',
            'onlyPotential',
            'potentialCount'
        ));
    }

    public function perusahaanBulkStatus(Request $request, Lowongan $lowongan)
    {
        $this->authorizePerusahaan($lowongan);
        $data = $request->validate([
            'lamaran_ids' => ['required', 'array', 'min:1'],
            'lamaran_ids.*' => ['integer'],
            'status' => ['required', 'in:dikirim,seleksi_berkas,tes,wawancara,diterima,ditolak'],
            'dijadwalkan_wawancara' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $lamarans = Lamaran::where('lowongan_id', $lowongan->id)->whereIn('id', $data['lamaran_ids'])->get();
        foreach ($lamarans as $lam) {
            $lam->update([
                'status' => $data['status'],
                'dijadwalkan_wawancara' => $request->filled('dijadwalkan_wawancara') ? $data['dijadwalkan_wawancara'] : $lam->dijadwalkan_wawancara,
                'catatan' => $request->filled('catatan') ? $data['catatan'] : $lam->catatan,
                'diproses_oleh' => Auth::id(),
            ]);
            if ($data['status'] === 'diterima') {
                $this->syncAcceptedPlacement($lam->fresh(['alumni', 'lowongan.perusahaan']));
            }
            $this->notifyAlumniLamaran($lam->fresh(['lowongan', 'alumni.user']));
        }

        return back()->with('success', $lamarans->count().' pelamar berhasil diperbarui statusnya.');
    }

    public function perusahaanExportPelamar(Request $request, Lowongan $lowongan): StreamedResponse
    {
        $this->authorizePerusahaan($lowongan);
        return $this->streamPelamarExport($request, $lowongan);
    }

    public function perusahaanPelamarCv(Request $request, Lamaran $lamaran)
    {
        [$snapshot, $selectedSertifikats, $template] = $this->preparePelamarCvData($request, $lamaran);

        return view('perusahaan.lowongan.pelamar-cv', compact('lamaran', 'snapshot', 'selectedSertifikats', 'template'));
    }

    public function perusahaanPelamarCvDownload(Request $request, Lamaran $lamaran)
    {
        [, $selectedSertifikats, $template] = $this->preparePelamarCvData($request, $lamaran);
        $alumni = $lamaran->alumni;
        $safeName = preg_replace('/[^A-Za-z0-9\-]/', '-', Str::ascii($alumni->user->name ?? 'Pelamar'));

        return Pdf::loadView('alumni.cv-pdf', compact('alumni', 'selectedSertifikats', 'template'))
            ->setPaper('a4', 'portrait')
            ->download("CV-{$safeName}-{$template}.pdf");
    }

    private function preparePelamarCvData(Request $request, Lamaran $lamaran): array
    {
        $lowongan = $lamaran->lowongan;
        $this->authorizePerusahaan($lowongan);
        $lamaran->load(['alumni.user', 'alumni.jurusan', 'alumni.sertifikats', 'lowongan.perusahaan', 'documents']);

        $snapshot = is_array($lamaran->cv_snapshot) ? $lamaran->cv_snapshot : null;
        $snapshotCertIds = $snapshot && ! empty($snapshot['sertifikats'])
            ? collect($snapshot['sertifikats'])->pluck('id')->filter()->all()
            : null;
        $selectedSertifikats = is_array($snapshotCertIds)
            ? $lamaran->alumni->sertifikats->whereIn('id', $snapshotCertIds)->values()
            : $lamaran->alumni->sertifikats;
        $template = $request->query('template') === 'deskriptif' ? 'deskriptif' : 'profesional';

        return [$snapshot, $selectedSertifikats, $template];
    }

    public function perusahaanUpdateStatusLamaran(Request $r, Lamaran $lamaran)
    {
        $lowongan = $lamaran->lowongan;
        $this->authorizePerusahaan($lowongan);
        $data = $r->validate([
            'status' => ['required', 'in:dikirim,seleksi_berkas,tes,wawancara,diterima,ditolak'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'dijadwalkan_wawancara' => ['nullable', 'date'],
        ]);
        $data['diproses_oleh'] = Auth::id();
        $lamaran->update($data);
        if ($data['status'] === 'diterima') {
            $this->syncAcceptedPlacement($lamaran->fresh(['alumni', 'lowongan.perusahaan']));
        }
        $this->notifyAlumniLamaran($lamaran->fresh(['lowongan', 'alumni.user']));

        return back()->with('success', 'Status lamaran diperbarui.');
    }

    private function authorizePerusahaan(Lowongan $lowongan): void
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan && $lowongan->perusahaan_id === $perusahaan->id, 403);
    }

    private function saveLowongan(Request $r, Lowongan $lowongan)
    {
        abort_unless(Auth::user()->isPerusahaanAdmin(), 403, 'Peran Perekrut hanya dapat meninjau pelamar dan seleksi.');
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan, 404);
        $data = $r->validate([
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'kualifikasi' => ['nullable', 'string'],
            'jurusan_id' => ['nullable', 'exists:jurusans,id'],
            'tipe' => ['required', 'in:fulltime,parttime,magang,kontrak'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'is_luar_negeri' => ['nullable', 'boolean'],
            'negara_tujuan' => ['nullable', 'string', 'max:100'],
            'program_lpk' => ['nullable', 'string', 'max:120'],
            'durasi_pelatihan' => ['nullable', 'string', 'max:100'],
            'skema_biaya' => ['nullable', 'string', 'max:255'],
            'gaji_min' => ['nullable', 'numeric', 'min:0'],
            'gaji_max' => ['nullable', 'numeric', 'min:0'],
            'batas_lamaran' => ['nullable', 'date'],
            'status' => ['required', 'in:draft,aktif,ditutup'],
            'brosur' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
        $data['is_luar_negeri'] = $r->boolean('is_luar_negeri');
        if (! $data['is_luar_negeri']) {
            $data['negara_tujuan'] = null;
            $data['program_lpk'] = null;
            $data['durasi_pelatihan'] = null;
            $data['skema_biaya'] = null;
        }

        // Aturan bisnis PRD (PRS-01): perusahaan harus diverifikasi & punya logo sebelum menayangkan lowongan aktif
        if ($perusahaan->status_verifikasi !== 'disetujui' && $data['status'] === 'aktif') {
            $data['status'] = 'draft';
            $pendingNotice = ' Akun perusahaan belum diverifikasi, sehingga lowongan disimpan sebagai Draft.';
        } elseif (empty($perusahaan->logo_path) && $data['status'] === 'aktif') {
            $data['status'] = 'draft';
            $pendingNotice = ' Logo perusahaan belum diunggah, sehingga lowongan disimpan sebagai Draft. Unggah logo di Profil Perusahaan untuk menayangkan.';
        } else {
            $pendingNotice = '';
        }

        if ($r->boolean('remove_brosur') && $lowongan->brosur_path) {
            Storage::disk('public')->delete($lowongan->brosur_path);
            $data['brosur_path'] = null;
        }
        if ($r->hasFile('brosur')) {
            if ($lowongan->brosur_path) {
                Storage::disk('public')->delete($lowongan->brosur_path);
            }
            $stored = $this->images->storeAsWebp($r->file('brosur'), 'brosur', 'public', 1200, 82);
            $data['brosur_path'] = $stored['path'];
        }
        unset($data['brosur']);

        $wasActive = $lowongan->exists && $lowongan->status === 'aktif';
        $data['perusahaan_id'] = $perusahaan->id;
        $data['dibuat_oleh'] = Auth::id();
        $data['sumber'] = 'perusahaan';
        $lowongan->fill($data)->save();
        ActivityLog::record($lowongan->wasRecentlyCreated ? 'lowongan_buat' : 'lowongan_update', 'Lowongan: '.$lowongan->judul, $lowongan);

        $matchNotice = '';
        $matchedLowonganId = null;
        if ($lowongan->status === 'aktif' && ! $wasActive) {
            $notifiedCount = $this->notifyMatchingAlumni($lowongan);
            $matchedLowonganId = $lowongan->id;
            if ($notifiedCount > 0) {
                $matchNotice = " Sistem otomatis memberitahu {$notifiedCount} alumni yang CV-nya cocok.";
            }
        }

        $redirect = redirect()->route('perusahaan.lowongan.index')
            ->with('success', 'Lowongan disimpan.'.$pendingNotice.$matchNotice);

        return $matchedLowonganId ? $redirect->with('matched_lowongan_id', $matchedLowonganId) : $redirect;
    }

    private function notifyMatchingAlumni(Lowongan $lowongan): int
    {
        $lowongan->loadMissing('perusahaan:id,nama_perusahaan');
        $matcher = app(TalentMatcherService::class);
        $appliedIds = Lamaran::where('lowongan_id', $lowongan->id)->pluck('alumni_id')->flip();

        $candidates = $matcher->match(['lowongan' => $lowongan])
            ->filter(function (Alumni $a) use ($appliedIds) {
                return ($a->match_score ?? 0) >= 65
                    && ($a->status === 'belum_bekerja' || $a->is_siswa_kelas_12)
                    && $a->user_id
                    && ! $appliedIds->has($a->id);
            })
            ->take(50);

        if ($candidates->isEmpty()) {
            return 0;
        }

        $now = now();
        $userMorph = (new User())->getMorphClass();
        $companyName = $lowongan->perusahaan?->nama_perusahaan ?? 'Mitra BKK';
        $targetUrl = route('lowongan.show', $lowongan);

        $rows = [];
        foreach ($candidates as $a) {
            $rows[] = [
                'id' => \Illuminate\Support\Str::uuid()->toString(),
                'type' => BkkNotification::class,
                'notifiable_type' => $userMorph,
                'notifiable_id' => $a->user_id,
                'data' => json_encode([
                    'title' => "Lowongan Cocok dengan CV Anda ({$a->match_score}%)",
                    'message' => "{$companyName} membuka posisi '{$lowongan->judul}' yang sesuai dengan profil & CV Anda.",
                    'url' => $targetUrl,
                    'category' => 'info',
                ]),
                'read_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        \Illuminate\Support\Facades\DB::table('notifications')->insert($rows);

        return count($rows);
    }

    // ADMIN
    public function adminIndex(Request $request)
    {
        $this->authorizeAdmin();
        $q = Lowongan::with(['perusahaan', 'jurusan'])
            ->where('is_job_fair_bridge', false)
            ->withCount('lamarans')
            ->latest();
        if ($request->filled('status')) {
            $q->where('status', $request->status);
        }
        $lowongans = $q->paginate(20)->withQueryString();

        return view('admin.lowongan.index', compact('lowongans'));
    }

    public function adminCreate()
    {
        $this->authorizeAdminManage();
        $jurusans = Jurusan::orderBy('nama')->get();
        $perusahaans = Perusahaan::orderBy('nama_perusahaan')->get();

        return view('admin.lowongan.form', ['lowongan' => new Lowongan(), 'jurusans' => $jurusans, 'perusahaans' => $perusahaans]);
    }

    public function adminStore(Request $r)
    {
        $this->authorizeAdminManage();
        $data = $this->validateAdmin($r);
        if ($r->boolean('remove_brosur') && $lowongan->brosur_path) {
            Storage::disk('public')->delete($lowongan->brosur_path);
            $data['brosur_path'] = null;
        }
        if ($r->hasFile('brosur')) {
            if ($lowongan->brosur_path) {
                Storage::disk('public')->delete($lowongan->brosur_path);
            }
            $stored = $this->images->storeAsWebp($r->file('brosur'), 'brosur', 'public', 1200, 82);
            $data['brosur_path'] = $stored['path'];
        }
        unset($data['brosur']);
        $data['dibuat_oleh'] = Auth::id();
        $data['sumber'] = 'admin';
        $l = Lowongan::create($data);
        ActivityLog::record('lowongan_buat', 'Admin membuat lowongan: '.$l->judul, $l);

        return redirect()->route('admin.lowongan.index')->with('success', 'Lowongan dibuat.');
    }

    public function adminEdit(Lowongan $lowongan)
    {
        $this->authorizeAdminManage();
        $jurusans = Jurusan::orderBy('nama')->get();
        $perusahaans = Perusahaan::orderBy('nama_perusahaan')->get();

        return view('admin.lowongan.form', compact('lowongan', 'jurusans', 'perusahaans'));
    }

    public function adminUpdate(Request $r, Lowongan $lowongan)
    {
        $this->authorizeAdminManage();
        $data = $this->validateAdmin($r);
        if ($r->boolean('remove_brosur') && $lowongan->brosur_path) {
            Storage::disk('public')->delete($lowongan->brosur_path);
            $data['brosur_path'] = null;
        }
        if ($r->hasFile('brosur')) {
            if ($lowongan->brosur_path) {
                Storage::disk('public')->delete($lowongan->brosur_path);
            }
            $stored = $this->images->storeAsWebp($r->file('brosur'), 'brosur', 'public', 1200, 82);
            $data['brosur_path'] = $stored['path'];
        }
        unset($data['brosur']);
        $lowongan->update($data);

        return redirect()->route('admin.lowongan.index')->with('success', 'Lowongan diperbarui.');
    }

    public function adminDestroy(Lowongan $lowongan)
    {
        $this->authorizeAdminManage();
        $lowongan->delete();

        return back()->with('success', 'Lowongan dihapus.');
    }

    public function adminToggleStatus(Lowongan $lowongan)
    {
        $this->authorizeAdminManage();
        $newStatus = $lowongan->status === 'aktif' ? 'ditutup' : 'aktif';
        $lowongan->update(['status' => $newStatus]);

        return back()->with('success', $newStatus === 'aktif' ? 'Lowongan berhasil ditayangkan ke publik.' : 'Lowongan ditutup.');
    }

    public function adminPelamar(Request $request, Lowongan $lowongan, TalentMatcherService $matcher)
    {
        $this->authorizeAdmin();
        $lowongan->load(['lamarans.alumni.user', 'lamarans.alumni.jurusan', 'perusahaan', 'recommendations.alumni.user', 'recommendations.alumni.jurusan']);

        $user = Auth::user();
        $kaprogJurusanId = ($user && $user->hasRole('guru_kaprog') && ! $user->hasAnyRole(['admin', 'staff_bkk', 'kepala_sekolah']))
            ? $user->jurusan_id
            : null;
        $prioritizeUnplaced = $request->boolean('prioritas_belum_tersalurkan');

        $kandidats = $matcher->match([
            'lowongan' => $lowongan,
            'jurusan_id' => $kaprogJurusanId,
            'prioritize_unplaced' => $prioritizeUnplaced,
        ])->take(200);

        return view('admin.lowongan.pelamar', compact('lowongan', 'kandidats', 'prioritizeUnplaced'));
    }

    public function adminRecommendCandidate(Request $request, Lowongan $lowongan)
    {
        $user = Auth::user();
        abort_unless($user && $user->hasAnyRole(['admin', 'staff_bkk', 'guru_kaprog']), 403);

        $data = $request->validate([
            'alumni_id' => ['required', 'exists:alumnis,id'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $alumni = Alumni::with('user')->findOrFail($data['alumni_id']);
        $isKaprogOnly = $user->hasRole('guru_kaprog') && ! $user->hasAnyRole(['admin', 'staff_bkk', 'kepala_sekolah']);
        if ($isKaprogOnly && $user->jurusan_id) {
            abort_unless($alumni->jurusan_id === $user->jurusan_id, 403, 'Kaprog hanya dapat merekomendasikan alumni dari jurusan binaannya.');
        }

        $rec = LowonganRecommendation::updateOrCreate(
            ['lowongan_id' => $lowongan->id, 'alumni_id' => $data['alumni_id']],
            ['rekomendasi_oleh' => Auth::id(), 'catatan' => $data['catatan'] ?? null]
        );
        if ($alumni->user) {
            $senderLabel = $isKaprogOnly ? 'Kaprog Jurusan' : 'Staf BKK';
            $alumni->user->notify(new BkkNotification(
                'Rekomendasi Lowongan dari ' . $senderLabel,
                "{$senderLabel} merekomendasikan Anda untuk melamar lowongan '{$lowongan->judul}'.",
                route('lowongan.show', $lowongan),
                'info'
            ));
        }
        if ($lowongan->perusahaan?->user) {
            $lowongan->perusahaan->user->notify(new BkkNotification(
                'Rekomendasi Kandidat dari Sekolah',
                "Sekolah merekomendasikan {$alumni->user?->name} untuk posisi '{$lowongan->judul}'.",
                route('perusahaan.lowongan.pelamar', $lowongan),
                'info'
            ));
        }
        ActivityLog::record('rekomendasi_kandidat', "Merekomendasikan alumni #{$data['alumni_id']} ke lowongan {$lowongan->judul}.", $rec);

        return back()->with('success', 'Kandidat berhasil direkomendasikan ke perusahaan.');
    }

    public function adminExportPelamar(Request $request, Lowongan $lowongan): StreamedResponse
    {
        $this->authorizeAdmin();
        return $this->streamPelamarExport($request, $lowongan);
    }

    private function streamPelamarExport(Request $request, Lowongan $lowongan): StreamedResponse
    {
        $lowongan->load(['lamarans.alumni.user', 'lamarans.alumni.jurusan']);
        $base = 'pelamar-'.preg_replace('/[^A-Za-z0-9\-]/', '_', $lowongan->judul);
        $columns = ['Nama', 'Email', 'Telepon', 'Jurusan', 'Tahun Lulus', 'Status Seleksi', 'Jadwal Seleksi', 'Catatan', 'Tanggal Lamar'];

        if ($request->query('format') === 'xls') {
            return response()->streamDownload(function () use ($lowongan, $columns) {
                echo "\xEF\xBB\xBF<html><head><meta charset='UTF-8'></head><body><table border='1'><thead><tr>";
                foreach ($columns as $c) echo '<th>'.e($c).'</th>';
                echo '</tr></thead><tbody>';
                foreach ($lowongan->lamarans as $lam) {
                    echo '<tr>';
                    foreach ([
                        $lam->alumni->user->name ?? '', $lam->alumni->user->email ?? '', $lam->alumni->user->phone ?? '',
                        $lam->alumni->jurusan->nama ?? '', $lam->alumni->tahun_lulus ?? '', $lam->status_label,
                        optional($lam->dijadwalkan_wawancara)->format('Y-m-d H:i') ?? '', $lam->catatan ?? '',
                        $lam->created_at->format('Y-m-d H:i'),
                    ] as $v) echo '<td>'.e($v).'</td>';
                    echo '</tr>';
                }
                echo '</tbody></table></body></html>';
            }, "{$base}.xls", ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8']);
        }

        return response()->streamDownload(function () use ($lowongan, $columns) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, $columns);
            foreach ($lowongan->lamarans as $lam) {
                fputcsv($out, [
                    $lam->alumni->user->name ?? '', $lam->alumni->user->email ?? '', $lam->alumni->user->phone ?? '',
                    $lam->alumni->jurusan->nama ?? '', $lam->alumni->tahun_lulus ?? '', $lam->status_label,
                    optional($lam->dijadwalkan_wawancara)->format('Y-m-d H:i') ?? '', $lam->catatan ?? '',
                    $lam->created_at->format('Y-m-d H:i'),
                ]);
            }
            fclose($out);
        }, "{$base}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function adminUpdateStatusLamaran(Request $r, Lamaran $lamaran)
    {
        $this->authorizeAdminManage();
        $data = $r->validate([
            'status' => ['required', 'in:dikirim,seleksi_berkas,tes,wawancara,diterima,ditolak'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'dijadwalkan_wawancara' => ['nullable', 'date'],
        ]);
        $data['diproses_oleh'] = Auth::id();
        $lamaran->update($data);
        if ($data['status'] === 'diterima') {
            $this->syncAcceptedPlacement($lamaran->fresh(['alumni', 'lowongan.perusahaan']));
        }
        $this->notifyAlumniLamaran($lamaran->fresh(['lowongan', 'alumni.user']));

        return back()->with('success', 'Status lamaran diperbarui.');
    }

    private function syncAcceptedPlacement(Lamaran $lamaran): void
    {
        $alumni = $lamaran->alumni;
        $low = $lamaran->lowongan;
        if (! $alumni || ! $low) {
            return;
        }
        $companyName = $low->perusahaan->nama_perusahaan ?? $alumni->nama_perusahaan;
        $alumni->update([
            'status' => 'bekerja',
            'nama_perusahaan' => $companyName,
            'pekerjaan' => $low->judul,
            'posisi' => $low->judul,
            'tanggal_mulai_kerja' => $alumni->tanggal_mulai_kerja ?? now()->toDateString(),
        ]);

        Penempatan::firstOrCreate(
            ['alumni_id' => $alumni->id, 'lowongan_id' => $low->id],
            [
                'perusahaan_id' => $low->perusahaan_id,
                'nama_perusahaan' => $companyName,
                'posisi' => $low->judul,
                'tanggal_mulai' => now()->toDateString(),
                'sumber' => 'bkk',
                'catatan' => 'Otomatis dicatat dari lamaran diterima.',
            ]
        );
    }

    private function notifyAlumniLamaran(Lamaran $lamaran): void
    {
        $user = $lamaran->alumni?->user;
        if (! $user) {
            return;
        }
        $jadwal = $lamaran->dijadwalkan_wawancara
            ? ' '.$lamaran->jadwal_label.': '.$lamaran->dijadwalkan_wawancara->format('d/m/Y H:i').'.'
            : '';
        $user->notify(new BkkNotification(
            'Pembaruan Status Lamaran',
            "Lamaran '{$lamaran->lowongan->judul}' berstatus: {$lamaran->status_label}.{$jadwal}",
            route('alumni.lamaran'),
            $lamaran->status === 'diterima' ? 'success' : ($lamaran->status === 'ditolak' ? 'warning' : 'info')
        ));
    }

    private function validateAdmin(Request $r): array
    {
        $data = $r->validate([
            'perusahaan_id' => ['nullable', 'exists:perusahaans,id'],
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'kualifikasi' => ['nullable', 'string'],
            'jurusan_id' => ['nullable', 'exists:jurusans,id'],
            'tipe' => ['required', 'in:fulltime,parttime,magang,kontrak'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'is_luar_negeri' => ['nullable', 'boolean'],
            'negara_tujuan' => ['nullable', 'string', 'max:100'],
            'program_lpk' => ['nullable', 'string', 'max:120'],
            'durasi_pelatihan' => ['nullable', 'string', 'max:100'],
            'skema_biaya' => ['nullable', 'string', 'max:255'],
            'gaji_min' => ['nullable', 'numeric', 'min:0'],
            'gaji_max' => ['nullable', 'numeric', 'min:0'],
            'batas_lamaran' => ['nullable', 'date'],
            'status' => ['required', 'in:draft,aktif,ditutup'],
            'brosur' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
        $data['is_luar_negeri'] = $r->boolean('is_luar_negeri');
        if (! $data['is_luar_negeri']) {
            $data['negara_tujuan'] = null;
            $data['program_lpk'] = null;
            $data['durasi_pelatihan'] = null;
            $data['skema_biaya'] = null;
        }

        return $data;
    }

    private function authorizeAdmin(): void
    {
        abort_unless(Auth::user() && Auth::user()->hasAnyRole(['admin', 'staff_bkk', 'kepala_sekolah', 'guru_kaprog']), 403);
    }

    private function authorizeAdminManage(): void
    {
        abort_unless(Auth::user() && Auth::user()->hasAnyRole(['admin', 'staff_bkk']), 403);
    }
}
