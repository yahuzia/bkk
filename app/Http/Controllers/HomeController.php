<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Alumni;
use App\Models\ContactMessage;
use App\Models\JobFair;
use App\Models\JobFairCompany;
use App\Models\Jurusan;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\LowonganReport;
use App\Models\Perusahaan;
use App\Models\Pkl;
use App\Models\Post;
use App\Models\Role;
use App\Models\TracerPeriod;
use App\Models\User;
use App\Notifications\BkkNotification;
use App\Services\TalentMatcherService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $latestTracer = TracerPeriod::withCount([
            'invitations',
            'invitations as filled_count' => fn ($q) => $q->whereNotNull('filled_at'),
        ])->latest()->first();

        $tracerPercent = ($latestTracer && $latestTracer->invitations_count > 0)
            ? (int) round(($latestTracer->filled_count / $latestTracer->invitations_count) * 100)
            : 0;

        $stats = [
            'alumni' => Alumni::count(),
            'perusahaan' => Perusahaan::where('status_verifikasi', 'disetujui')->count(),
            'lowongan' => Lowongan::aktif()->count(),
            'tracer_percent' => $tracerPercent,
        ];

        $lowonganTerbaru = Lowongan::with(['perusahaan', 'jurusan'])
            ->withCount('lamarans')
            ->aktif()
            ->latest()
            ->take(6)
            ->get();

        $jobFairTerdekat = JobFair::withCount(['companies', 'participants'])
            ->whereIn('status', ['dibuka', 'ditutup'])
            ->latest('tanggal_mulai')
            ->take(10)
            ->get()
            ->filter(fn (JobFair $e) => $e->isVisibleToViewer(null))
            ->take(2)
            ->values();

        $beritaTerbaru = Post::where('is_published', true)->latest()->take(3)->get();

        return view('home', compact('stats', 'lowonganTerbaru', 'jobFairTerdekat', 'beritaTerbaru'));
    }

    public function tentang()
    {
        $jurusans = Jurusan::where('is_active', true)->orderBy('nama')->get();
        $mitras = Perusahaan::where('status_verifikasi', 'disetujui')
            ->withCount(['lowongans as aktif_lowongans_count' => fn ($q) => $q->aktif()])
            ->orderBy('nama_perusahaan')
            ->get();

        return view('pages.tentang', compact('jurusans', 'mitras'));
    }

    public function submitKontak(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'subjek' => ['required', 'string', 'max:255'],
            'pesan' => ['required', 'string', 'max:2000'],
        ]);

        $msg = ContactMessage::create($data);
        User::whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'staff_bkk']))
            ->each(fn (User $staff) => $staff->notify(new BkkNotification(
                'Pesan Kontak Baru',
                "{$msg->nama}: {$msg->subjek}",
                route('admin.pesan-kontak.index'),
                'info'
            )));

        return back()->with('success', 'Pesan Anda telah terkirim ke staf BKK. Terima kasih.');
    }

    public function dashboard()
    {
        $user = Auth::user();
        if ($user->hasAnyRole(['admin', 'staff_bkk', 'kepala_sekolah', 'guru_kaprog'])) {
            return redirect()->route('admin.dashboard');
        }
        if ($user->hasRole('perusahaan')) {
            return redirect()->route('perusahaan.dashboard');
        }
        if ($user->hasRole('alumni')) {
            return redirect()->route('alumni.dashboard');
        }

        return view('dashboard');
    }

    public function adminDashboard(Request $request)
    {
        $user = Auth::user();
        if (! $user->hasAnyRole(['admin', 'staff_bkk', 'kepala_sekolah', 'guru_kaprog'])) {
            abort(403, 'Akses ditolak.');
        }

        $isKaprogOnly = $user->hasRole('guru_kaprog')
            && ! $user->hasAnyRole(['admin', 'staff_bkk', 'kepala_sekolah'])
            && $user->jurusan_id;

        $selectedTahun = $request->filled('tahun_lulus') ? (int) $request->input('tahun_lulus') : null;
        $availableYears = Alumni::when($isKaprogOnly, fn ($q) => $q->where('jurusan_id', $user->jurusan_id))
            ->whereNotNull('tahun_lulus')
            ->distinct()
            ->orderByDesc('tahun_lulus')
            ->pluck('tahun_lulus');

        $alumniQuery = Alumni::query();
        if ($isKaprogOnly) {
            $alumniQuery->where('jurusan_id', $user->jurusan_id);
        }
        if ($selectedTahun) {
            $alumniQuery->where('tahun_lulus', $selectedTahun);
        }

        $activeTracer = TracerPeriod::where('is_active', true)
            ->withCount(['invitations', 'invitations as filled_count' => fn ($q) => $q->whereNotNull('filled_at')])
            ->latest()
            ->first();

        $tracerPercent = ($activeTracer && $activeTracer->invitations_count > 0)
            ? (int) round(($activeTracer->filled_count / $activeTracer->invitations_count) * 100)
            : 0;

        $todayStr = now()->toDateString();
        $limitStr = now()->addDays(60)->toDateString();

        $mouAlerts = collect();
        Perusahaan::where(function ($q) use ($limitStr) {
            $q->where(fn ($w) => $w->whereNotNull('mou_berakhir')->where('mou_berakhir', '<=', $limitStr))
              ->orWhere(fn ($w) => $w->whereNotNull('mou_pkl_berakhir')->where('mou_pkl_berakhir', '<=', $limitStr))
              ->orWhere(fn ($w) => $w->whereNotNull('mou_lpk_berakhir')->where('mou_lpk_berakhir', '<=', $limitStr));
        })->get()->each(function (Perusahaan $p) use ($mouAlerts, $limitStr) {
            if ($p->mou_berakhir && $p->mou_berakhir->toDateString() <= $limitStr) {
                $mouAlerts->push((object) [
                    'nama_perusahaan' => $p->nama_perusahaan,
                    'jenis' => 'MoU BKK',
                    'nomor' => $p->mou_nomor,
                    'berakhir' => $p->mou_berakhir,
                ]);
            }
            if ($p->mou_pkl_berakhir && $p->mou_pkl_berakhir->toDateString() <= $limitStr) {
                $mouAlerts->push((object) [
                    'nama_perusahaan' => $p->nama_perusahaan,
                    'jenis' => 'MoU PKL',
                    'nomor' => $p->mou_pkl_nomor,
                    'berakhir' => $p->mou_pkl_berakhir,
                ]);
            }
            if ($p->mou_lpk_berakhir && $p->mou_lpk_berakhir->toDateString() <= $limitStr) {
                $mouAlerts->push((object) [
                    'nama_perusahaan' => $p->nama_perusahaan,
                    'jenis' => 'MoU LPK',
                    'nomor' => $p->mou_lpk_nomor,
                    'berakhir' => $p->mou_lpk_berakhir,
                ]);
            }
        });

        $mouExpiringList = $mouAlerts->sortBy('berakhir')->take(6)->values();
        $mouExpiringCount = $mouAlerts->filter(fn ($m) => $m->berakhir->toDateString() >= $todayStr)->count();

        $groupedStatuses = (clone $alumniQuery)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = [
            'bekerja' => (int) ($groupedStatuses['bekerja'] ?? 0),
            'kuliah' => (int) ($groupedStatuses['kuliah'] ?? 0),
            'wirausaha' => (int) ($groupedStatuses['wirausaha'] ?? 0),
            'belum_bekerja' => (int) ($groupedStatuses['belum_bekerja'] ?? 0),
            'lainnya' => (int) ($groupedStatuses['lainnya'] ?? 0),
        ];

        $stats = [
            'alumni' => (int) $groupedStatuses->sum(),
            'perusahaan' => Perusahaan::count(),
            'perusahaan_pending' => Perusahaan::where('status_verifikasi', 'pending')->count(),
            'mou_expiring' => $mouExpiringCount,
            'lowongan_aktif' => Lowongan::aktif()->count(),
            'alumni_bekerja' => $statusCounts['bekerja'],
            'tracer_percent' => $tracerPercent,
            'tracer_name' => $activeTracer?->nama,
            'pesan_baru' => ContactMessage::where('status', 'baru')->count(),
            'laporan_lowongan_baru' => LowonganReport::where('status', 'baru')->count(),
            'hapus_data_pending' => Alumni::whereNotNull('deletion_requested_at')->count(),
            'alumni_perlu_verifikasi' => (clone $alumniQuery)->where('perlu_verifikasi_bkk', true)->count(),
            'jobfair_company_pending' => JobFairCompany::where('status', '!=', 'batal')
                ->where(function ($q) {
                    $q->whereNull('booth_kode')->orWhere('booth_kode', '')
                        ->orWhere(function ($q2) {
                            $q2->where('butuh_ruang_interview', true)
                                ->where(fn ($q3) => $q3->whereNull('ruang_interview')->orWhere('ruang_interview', ''));
                        });
                })
                ->count(),
        ];

        $roleView = match (true) {
            $user->hasRole('admin') => 'admin',
            $user->hasRole('staff_bkk') => 'staff_bkk',
            $user->hasRole('kepala_sekolah') => 'kepala_sekolah',
            default => 'guru_kaprog',
        };

        $recentLogs = $roleView === 'admin'
            ? ActivityLog::with('user')->latest()->take(8)->get()
            : collect();

        $adminSummary = [];
        if ($roleView === 'admin') {
            $userAgg = User::selectRaw('count(*) as total, sum(case when is_active = 1 then 1 else 0 end) as active_total')->first();
            $jurusanAgg = Jurusan::selectRaw('count(*) as total, sum(case when is_active = 1 then 1 else 0 end) as active_total')->first();
            $adminSummary = [
                'total_users' => (int) ($userAgg->total ?? 0),
                'active_users' => (int) ($userAgg->active_total ?? 0),
                'jurusans_active' => (int) ($jurusanAgg->active_total ?? 0),
                'jurusans_total' => (int) ($jurusanAgg->total ?? 0),
                'logs_today' => ActivityLog::whereDate('created_at', today())->count(),
                'db_size_kb' => round(\App\Support\DatabaseInfo::sizeBytes() / 1024, 1),
                'role_breakdown' => Role::withCount('users')->orderBy('id')->get(),
            ];
        }

        $staffQueue = [];
        if ($roleView === 'staff_bkk') {
            $staffQueue = [
                'perusahaan_pending_list' => Perusahaan::where('status_verifikasi', 'pending')->latest()->take(5)->get(),
                'recent_lowongans' => Lowongan::with('perusahaan')->latest()->take(5)->get(),
                'recent_messages' => ContactMessage::where('status', 'baru')->latest()->take(5)->get(),
                'jobfair_upcoming' => JobFair::where('status', 'dibuka')->count(),
                'pkl_berjalan' => Pkl::where('status', 'berjalan')->count(),
            ];
        }

        return view('admin.dashboard', compact(
            'stats',
            'statusCounts',
            'mouExpiringList',
            'recentLogs',
            'isKaprogOnly',
            'roleView',
            'adminSummary',
            'staffQueue',
            'selectedTahun',
            'availableYears'
        ));
    }

    public function alumniDashboard(TalentMatcherService $matcher)
    {
        $user = Auth::user();
        if (! $user->hasRole('alumni')) {
            abort(403, 'Akses ditolak.');
        }

        $alumni = $user->alumni()->with(['jurusan', 'sertifikats'])->first();
        $sertifikatCount = $alumni ? $alumni->sertifikats->count() : 0;
        $lamaranCount = $alumni ? $alumni->lamarans()->count() : 0;
        $pendingOnboardingCount = $alumni
            ? \App\Models\LamaranDocument::whereHas('lamaran', fn ($q) => $q->where('alumni_id', $alumni->id)->where('status', 'diterima'))
                ->whereIn('status', ['diminta', 'revisi'])
                ->count()
            : 0;

        if ($alumni && ! $alumni->is_siswa_kelas_12) {
            \App\Models\TracerInvitation::syncActiveForAlumni($alumni);
        }

        $pendingTracer = ($alumni && ! $alumni->is_siswa_kelas_12)
            ? $alumni->tracerInvitations()
                ->with('period')
                ->whereNull('filled_at')
                ->whereHas('period', fn ($q) => $q->where('is_active', true))
                ->first()
            : null;

        $pkls = ($alumni && $alumni->nis)
            ? Pkl::with(['jurusan', 'perusahaan'])->where('nis', $alumni->nis)->latest()->get()
            : collect();

        $candidateJobs = Lowongan::with(['perusahaan', 'jurusan'])
            ->withCount('lamarans')
            ->aktif()
            ->latest()
            ->take(60)
            ->get();

        $hasEmptyCvProfile = $alumni
            ? (trim((string) $alumni->keahlian_text) === '' && empty($alumni->pengalaman) && $sertifikatCount === 0)
            : false;

        if ($alumni && $candidateJobs->isNotEmpty()) {
            $matcher->scoreJobsForAlumni($alumni, $candidateJobs);
            $recommendedJobs = $candidateJobs
                ->sort(fn ($a, $b) => ($b->match_score <=> $a->match_score) ?: ($b->id <=> $a->id))
                ->take(6)
                ->values();
        } else {
            $recommendedJobs = $candidateJobs->take(6);
        }

        $allActiveJobs = $candidateJobs->take(8);

        $activeLowonganCount = Lowongan::aktif()->count();
        $cvAdvisor = $alumni ? $matcher->adviseCv($alumni) : null;

        return view('alumni.dashboard', compact(
            'alumni',
            'sertifikatCount',
            'lamaranCount',
            'pendingTracer',
            'pkls',
            'recommendedJobs',
            'allActiveJobs',
            'activeLowonganCount',
            'pendingOnboardingCount',
            'hasEmptyCvProfile',
            'cvAdvisor'
        ));
    }

    public function perusahaanDashboard()
    {
        $user = Auth::user();
        if (! $user->hasRole('perusahaan')) {
            abort(403, 'Akses ditolak.');
        }

        $perusahaan = $user->resolvePerusahaan();
        $lowonganIds = $perusahaan ? Lowongan::where('perusahaan_id', $perusahaan->id)->pluck('id') : collect();

        $stats = [
            'lowongan_aktif' => $perusahaan ? Lowongan::where('perusahaan_id', $perusahaan->id)->aktif()->count() : 0,
            'pelamar_baru' => Lamaran::whereIn('lowongan_id', $lowonganIds)->where('status', 'dikirim')->count(),
            'wawancara' => Lamaran::whereIn('lowongan_id', $lowonganIds)->whereIn('status', ['tes', 'wawancara'])->count(),
            'total_pelamar' => Lamaran::whereIn('lowongan_id', $lowonganIds)->count(),
            'onboarding_pending' => \App\Models\LamaranDocument::whereHas('lamaran', fn ($q) => $q->whereIn('lowongan_id', $lowonganIds))
                ->where('status', 'diunggah')
                ->count(),
        ];

        $recentApplicants = Lamaran::with(['alumni.user', 'lowongan'])
            ->whereIn('lowongan_id', $lowonganIds)
            ->latest()
            ->take(5)
            ->get();

        $pendingOnboardingDocs = \App\Models\LamaranDocument::with(['lamaran.alumni.user', 'lamaran.lowongan'])
            ->whereHas('lamaran', fn ($q) => $q->whereIn('lowongan_id', $lowonganIds))
            ->where('status', 'diunggah')
            ->latest('uploaded_at')
            ->take(5)
            ->get();

        $upcomingSchedules = Lamaran::with(['alumni.user', 'lowongan'])
            ->whereIn('lowongan_id', $lowonganIds)
            ->whereNotNull('dijadwalkan_wawancara')
            ->where('dijadwalkan_wawancara', '>=', now()->subHours(2))
            ->orderBy('dijadwalkan_wawancara')
            ->take(5)
            ->get();

        $expiringLowongans = $perusahaan
            ? Lowongan::where('perusahaan_id', $perusahaan->id)
                ->aktif()
                ->whereNotNull('batas_lamaran')
                ->whereBetween('batas_lamaran', [now()->startOfDay(), now()->addDays(7)->endOfDay()])
                ->orderBy('batas_lamaran')
                ->take(5)
                ->get()
            : collect();

        return view('perusahaan.dashboard', compact(
            'perusahaan',
            'stats',
            'recentApplicants',
            'pendingOnboardingDocs',
            'upcomingSchedules',
            'expiringLowongans'
        ));
    }
}
