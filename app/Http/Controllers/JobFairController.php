<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Alumni;
use App\Models\JobFair;
use App\Models\JobFairApplication;
use App\Models\JobFairCompany;
use App\Models\JobFairParticipant;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\User;
use App\Notifications\BkkNotification;
use App\Services\ImageService;
use App\Services\TalentMatcherService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class JobFairController extends Controller
{
    public function __construct(private ImageService $images) {}

    private function admin()
    {
        abort_unless(Auth::user() && Auth::user()->hasAnyRole(['admin', 'staff_bkk', 'kepala_sekolah', 'guru_kaprog']), 403);
    }

    private function manage()
    {
        abort_unless(Auth::user() && Auth::user()->hasAnyRole(['admin', 'staff_bkk']), 403);
    }

    public function index()
    {
        $this->admin();
        $events = JobFair::withCount([
            'participants',
            'participants as alumni_participants_count' => fn ($q) => $q->where('tipe_peserta', 'alumni'),
            'participants as umum_participants_count' => fn ($q) => $q->where('tipe_peserta', 'umum'),
            'participants as hadir_count' => fn ($q) => $q->where('status', 'hadir'),
            'companies',
        ])->latest('tanggal_mulai')->get();

        return view('admin.jobfair.index', compact('events'));
    }

    public function create()
    {
        $this->manage();

        return view('admin.jobfair.form', ['event' => new JobFair()]);
    }

    public function store(Request $r)
    {
        $this->manage();
        $data = $this->validateData($r);
        $data['dibuat_oleh'] = Auth::id();
        $e = JobFair::create($data);
        ActivityLog::record('jobfair_buat', 'Job fair dibuat: '.$e->nama, $e);

        return redirect()->route('admin.jobfair.show', $e)->with('success', 'Job fair dibuat.');
    }

    public function show(JobFair $jobfair)
    {
        $this->admin();
        $jobfair->ensureGateToken();
        $jobfair->load(['participants.alumni.user', 'participants.alumni.jurusan', 'companies.perusahaan', 'companies.applications']);
        $event = $jobfair;

        return view('admin.jobfair.show', compact('event'));
    }

    public function edit(JobFair $jobfair)
    {
        $this->manage();
        $event = $jobfair;

        return view('admin.jobfair.form', compact('event'));
    }

    public function update(Request $r, JobFair $jobfair)
    {
        $this->manage();
        $data = $this->validateData($r);
        $jobfair->update($data);

        return redirect()->route('admin.jobfair.show', $jobfair)->with('success', 'Job fair diperbarui.');
    }

    public function updateStatus(Request $r, JobFair $jobfair)
    {
        $this->manage();
        $data = $r->validate([
            'status' => ['required', 'in:draft,dibuka,ditutup,selesai'],
        ]);
        $jobfair->update(['status' => $data['status']]);
        ActivityLog::record('jobfair_status', "Status job fair '{$jobfair->nama}' diubah menjadi {$jobfair->status_label}.", $jobfair);

        return back()->with('success', "Status event \"{$jobfair->nama}\" diperbarui menjadi {$jobfair->status_label}.");
    }

    public function destroy(JobFair $jobfair)
    {
        $this->manage();
        $nama = $jobfair->nama;
        foreach ($jobfair->participants()->whereNotNull('umum_cv_path')->get() as $p) {
            if (Storage::disk('local')->exists($p->umum_cv_path)) {
                Storage::disk('local')->delete($p->umum_cv_path);
            }
        }
        ActivityLog::record('jobfair_hapus', "Job fair dihapus: {$nama}");
        $jobfair->delete();

        return redirect()->route('admin.jobfair.index')->with('success', "Event job fair \"{$nama}\" berhasil dihapus.");
    }

    public function duplicate(JobFair $jobfair)
    {
        $this->manage();
        $copy = $jobfair->replicate(['created_at', 'updated_at']);
        $copy->nama = $jobfair->nama.' (Salinan)';
        $copy->status = 'draft';
        $copy->tanggal_mulai = $jobfair->tanggal_mulai?->addYear() ?? now()->addMonth();
        $copy->tanggal_selesai = $jobfair->tanggal_selesai?->addYear();
        $copy->dibuat_oleh = Auth::id();
        $copy->save();
        ActivityLog::record('jobfair_salin', 'Job fair disalin: '.$copy->nama, $copy);

        return redirect()->route('admin.jobfair.edit', $copy)->with('success', 'Event job fair disalin sebagai draft. Sesuaikan tanggal dan buka pendaftaran.');
    }

    public function registerSelf(JobFair $jobfair)
    {
        $alumni = Auth::user()->alumni;
        abort_unless($alumni, 403);
        abort_unless(in_array($jobfair->status, ['dibuka']), 403, 'Pendaftaran job fair tidak dibuka.');
        abort_unless($jobfair->isEligibleForAlumni($alumni), 403, $jobfair->getIneligibleReasonForAlumni());
        $p = JobFairParticipant::firstOrCreate(
            ['job_fair_id' => $jobfair->id, 'alumni_id' => $alumni->id],
            ['token' => JobFairParticipant::generateToken(), 'registered_at' => now(), 'status' => 'terdaftar']
        );

        return back()->with('success', $p->wasRecentlyCreated ? 'Berhasil mendaftar job fair. Tunjukkan tiket QR saat check-in.' : 'Anda sudah terdaftar.');
    }

    public function registerCompany(Request $request, JobFair $jobfair)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan, 403, 'Hanya akun perusahaan yang dapat mendaftar stan.');
        abort_unless(Auth::user()->isPerusahaanAdmin(), 403, 'Pendaftaran stan Job Fair hanya dapat dilakukan oleh Admin Perusahaan / Owner.');
        abort_unless($perusahaan->status_verifikasi === 'disetujui', 403, 'Perusahaan Anda harus terverifikasi terlebih dahulu.');
        abort_unless($jobfair->status === 'dibuka', 403, 'Pendaftaran job fair tidak dibuka.');

        $data = $request->validate([
            'posisi_dibuka' => ['required', 'string', 'max:255'],
            'kebutuhan_stan' => ['nullable', 'string', 'max:255'],
            'butuh_ruang_interview' => ['nullable', 'boolean'],
        ]);

        $butuhInterview = $request->boolean('butuh_ruang_interview');

        $company = JobFairCompany::updateOrCreate(
            ['job_fair_id' => $jobfair->id, 'perusahaan_id' => $perusahaan->id],
            [
                'posisi_dibuka' => $data['posisi_dibuka'],
                'kebutuhan_stan' => ($data['kebutuhan_stan'] ?? null) ?: 'Standar (1 meja, 2 kursi)',
                'butuh_ruang_interview' => $butuhInterview,
                'status' => 'terdaftar',
            ]
        );

        $interviewNote = $butuhInterview ? ' serta ruangan Walk-In Interview' : '';
        $this->notifyBkkStaff(
            'Pendaftaran Tenant Job Fair',
            "{$perusahaan->nama_perusahaan} mendaftar di {$jobfair->nama}. Silakan tentukan nomor tenant/ruangan{$interviewNote}.",
            route('admin.jobfair.show', $jobfair)
        );

        ActivityLog::record('jobfair_perusahaan', "{$perusahaan->nama_perusahaan} mendaftar ke {$jobfair->nama}".($butuhInterview ? ' (dengan ruang interview).' : '.'), $company);

        return back()->with('success', 'Pendaftaran perusahaan ke Job Fair berhasil dikirim. Notifikasi telah dikirim ke tim BKK untuk penentuan tenant/ruangan.');
    }

    public function toggleCompanyInterview(JobFair $jobfair)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan, 403, 'Hanya akun perusahaan yang dapat mengakses.');
        abort_unless(Auth::user()->isPerusahaanAdmin(), 403, 'Pengaturan ruang Walk-In Interview hanya dapat dilakukan oleh Admin Perusahaan / Owner.');

        $company = JobFairCompany::where('job_fair_id', $jobfair->id)
            ->where('perusahaan_id', $perusahaan->id)
            ->firstOrFail();

        if (! $company->butuh_ruang_interview) {
            $company->update(['butuh_ruang_interview' => true]);
            $this->notifyBkkStaff(
                'Permintaan Ruang Walk-In Interview',
                "{$perusahaan->nama_perusahaan} mengajukan ruangan Walk-In Interview pada {$jobfair->nama}. Silakan atur ruangan & cetak tanda ruangan.",
                route('admin.jobfair.show', $jobfair)
            );
            ActivityLog::record('jobfair_interview_request', "{$perusahaan->nama_perusahaan} mengajukan ruang interview di {$jobfair->nama}.", $company);
        }

        return back()->with('success', 'Permintaan ruangan Walk-In Interview telah dikirim ke tim BKK.');
    }

    public function updateCompanyBooth(Request $request, JobFairCompany $company)
    {
        $this->manage();
        $data = $request->validate([
            'booth_kode' => ['nullable', 'string', 'max:60'],
            'ruang_interview' => ['nullable', 'string', 'max:60'],
            'butuh_ruang_interview' => ['nullable', 'boolean'],
            'status' => ['required', 'in:terdaftar,disetujui,batal'],
        ]);

        $ruangInterview = isset($data['ruang_interview']) ? trim($data['ruang_interview']) : null;
        $butuhInterview = $request->has('butuh_ruang_interview')
            ? $request->boolean('butuh_ruang_interview')
            : ($company->butuh_ruang_interview || filled($ruangInterview));

        $company->update([
            'booth_kode' => isset($data['booth_kode']) ? trim($data['booth_kode']) : null,
            'ruang_interview' => $ruangInterview ?: null,
            'butuh_ruang_interview' => $butuhInterview,
            'status' => $data['status'],
        ]);

        $company->load(['jobFair', 'perusahaan.user']);
        if ($company->perusahaan?->user) {
            $parts = [];
            if ($company->booth_kode) {
                $parts[] = "Tenant/Ruangan: {$company->booth_kode}";
            }
            if ($company->ruang_interview) {
                $parts[] = "Ruang Interview: {$company->ruang_interview}";
            }
            $detail = empty($parts) ? 'Status: '.ucfirst($company->status) : implode(' | ', $parts);
            $company->perusahaan->user->notify(new BkkNotification(
                'Penempatan Job Fair Diperbarui',
                "Penempatan Anda di {$company->jobFair->nama} telah diperbarui ({$detail}).",
                route('jobfair.publik'),
                'jobfair'
            ));
        }

        ActivityLog::record('jobfair_tenant_update', "Penempatan {$company->perusahaan?->nama_perusahaan} di {$company->jobFair?->nama} diperbarui (Tenant: ".($company->booth_kode ?: '-').").", $company);
        $this->forgetBoothQueueCache($company->id);

        return back()->with('success', 'Penempatan tenant dan ruangan perusahaan berhasil disimpan.');
    }

    public function printTenantSign(JobFairCompany $company)
    {
        $this->manage();
        $company->load(['jobFair', 'perusahaan']);

        return view('admin.jobfair.print-sign', [
            'company' => $company,
            'event' => $company->jobFair,
            'perusahaan' => $company->perusahaan,
            'mode' => 'tenant',
        ]);
    }

    public function printInterviewSign(JobFairCompany $company)
    {
        $this->manage();
        $company->load(['jobFair', 'perusahaan']);

        return view('admin.jobfair.print-sign', [
            'company' => $company,
            'event' => $company->jobFair,
            'perusahaan' => $company->perusahaan,
            'mode' => 'interview',
        ]);
    }

    private function notifyBkkStaff(string $title, string $message, string $url): void
    {
        User::whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'staff_bkk']))
            ->get()
            ->each(fn (User $u) => $u->notify(new BkkNotification($title, $message, $url, 'jobfair')));
    }

    public function myTicket(JobFair $jobfair)
    {
        $alumni = Auth::user()->alumni;
        abort_unless($alumni, 404);
        abort_unless($jobfair->isEligibleForAlumni($alumni), 403, $jobfair->getIneligibleReasonForAlumni());
        $p = JobFairParticipant::where('job_fair_id', $jobfair->id)->where('alumni_id', $alumni->id)->with(['jobFair', 'alumni.user'])->firstOrFail();

        return view('alumni.jobfair-ticket', ['participant' => $p, 'event' => $jobfair]);
    }

    public function scanPage(JobFair $jobfair)
    {
        $this->manage();
        $jobfair->ensureGateToken();
        $jobfair->loadCount([
            'participants',
            'participants as hadir_count' => fn ($q) => $q->where('status', 'hadir'),
        ]);
        $recentCheckins = $jobfair->participants()
            ->with(['alumni.user', 'alumni.jurusan'])
            ->whereNotNull('checked_in_at')
            ->latest('checked_in_at')
            ->take(10)
            ->get();

        return view('admin.jobfair.scan', [
            'event' => $jobfair,
            'recentCheckins' => $recentCheckins,
        ]);
    }

    public function scanSubmit(Request $request, JobFair $jobfair)
    {
        $this->manage();
        $data = $request->validate([
            'qr_input' => ['required', 'string', 'max:500'],
        ]);

        $raw = trim($data['qr_input']);
        // Support scanning full check-in URL (.../checkin/TOKEN) or raw 12-char token
        if (preg_match('~/checkin/([A-Za-z0-9]+)~', $raw, $m)) {
            $token = strtoupper($m[1]);
        } else {
            $token = strtoupper(preg_replace('/\s+/', '', $raw));
        }

        $participant = JobFairParticipant::where('token', $token)
            ->where('job_fair_id', $jobfair->id)
            ->with(['alumni.user', 'alumni.jurusan'])
            ->first();

        if (! $participant) {
            return back()->withErrors([
                'qr_input' => "Tiket dengan kode \"{$token}\" tidak ditemukan pada event {$jobfair->nama}.",
            ])->withInput();
        }

        $nama = $participant->nama_peserta;
        if (! $participant->is_umum && $participant->alumni && ! $jobfair->isEligibleForAlumni($participant->alumni)) {
            return back()->withErrors([
                'qr_input' => $jobfair->getIneligibleReasonForAlumni(),
            ])->withInput();
        }
        if ($participant->checked_in_at) {
            return back()->with('warning', "{$nama} ({$participant->kategori_label} · {$token}) sudah check-in sebelumnya pada {$participant->checked_in_at->format('d/m/Y H:i')}.");
        }

        $participant->update([
            'status' => 'hadir',
            'checked_in_at' => now(),
            'checked_in_by' => Auth::id(),
        ]);
        ActivityLog::record('jobfair_checkin', "Check-in job fair ({$jobfair->nama} - {$participant->kategori_label}): {$nama}", $participant);

        return back()->with('success', "Check-in berhasil! {$nama} ({$participant->kategori_label} · {$token}) tercatat HADIR.");
    }

    public function checkinForm(string $token)
    {
        $this->manage();
        $p = JobFairParticipant::where('token', $token)->with(['jobFair', 'alumni.user', 'alumni.jurusan'])->firstOrFail();

        return view('admin.jobfair.checkin', ['participant' => $p, 'event' => $p->jobFair]);
    }

    public function checkinConfirm(string $token)
    {
        $this->manage();
        $p = JobFairParticipant::with(['jobFair', 'alumni.user'])->where('token', $token)->firstOrFail();
        if (! $p->is_umum && $p->alumni && $p->jobFair && ! $p->jobFair->isEligibleForAlumni($p->alumni)) {
            return redirect()->route('admin.jobfair.checkin', $token)->with('error', $p->jobFair->getIneligibleReasonForAlumni());
        }
        if (! $p->checked_in_at) {
            $p->update(['status' => 'hadir', 'checked_in_at' => now(), 'checked_in_by' => Auth::id()]);
            ActivityLog::record('jobfair_checkin', 'Check-in job fair: '.$p->nama_peserta, $p);
        }

        return redirect()->route('admin.jobfair.checkin', $token)->with('success', 'Check-in berhasil.');
    }

    public function exportAttendance(Request $request, JobFair $jobfair)
    {
        $this->admin();
        $jobfair->load(['participants.alumni.user', 'participants.alumni.jurusan', 'participants.checkedInBy']);
        $kategori = $request->query('kategori');
        $participants = $jobfair->participants
            ->when(in_array($kategori, ['alumni', 'umum'], true), function ($col) use ($kategori) {
                return $col->filter(fn (JobFairParticipant $p) => $kategori === 'umum' ? $p->is_umum : ! $p->is_umum);
            })
            ->sortByDesc('checked_in_at')
            ->values();
        $format = $request->query('format', 'csv');
        $base = 'presensi-'.preg_replace('/[^A-Za-z0-9\-]/', '_', $jobfair->nama).($kategori ? '-'.$kategori : '').'-'.now()->format('Ymd');

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('admin.jobfair.attendance-pdf', [
                'event' => $jobfair,
                'participants' => $participants,
            ])->setPaper('a4', 'portrait');

            return $pdf->download($base.'.pdf');
        }

        if ($format === 'xls') {
            return response()->streamDownload(function () use ($jobfair, $participants) {
                echo "\xEF\xBB\xBF<html><head><meta charset='UTF-8'></head><body>";
                echo '<h3>Presensi Job Fair: '.e($jobfair->nama).'</h3>';
                echo '<table border="1"><thead><tr><th>No</th><th>Kategori</th><th>Nama</th><th>NISN / NIK</th><th>No. HP</th><th>Jurusan / Pendidikan</th><th>Kode Tiket</th><th>Status</th><th>Waktu Check-in</th><th>Petugas</th><th>Catatan</th></tr></thead><tbody>';
                foreach ($participants as $idx => $p) {
                    echo '<tr>';
                    echo '<td>'.($idx + 1).'</td>';
                    echo '<td>'.e($p->kategori_label).'</td>';
                    echo '<td>'.e($p->nama_peserta).'</td>';
                    echo '<td>'.e($p->identitas_utama).'</td>';
                    echo '<td>'.e($p->phone_peserta ?? '-').'</td>';
                    echo '<td>'.e($p->latar_label).'</td>';
                    echo '<td>'.e($p->token).'</td>';
                    echo '<td>'.e(ucfirst($p->status)).'</td>';
                    echo '<td>'.e(optional($p->checked_in_at)->format('d/m/Y H:i:s') ?? '-').'</td>';
                    echo '<td>'.e($p->checkedInBy->name ?? '-').'</td>';
                    echo '<td>'.e($p->catatan ?? '').'</td>';
                    echo '</tr>';
                }
                echo '</tbody></table></body></html>';
            }, $base.'.xls', ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8']);
        }

        return response()->streamDownload(function () use ($participants) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, ['no', 'kategori', 'nama', 'email', 'no_hp', 'nisn_atau_nik', 'jurusan_atau_pendidikan', 'kode_tiket', 'status', 'waktu_checkin', 'petugas', 'catatan']);
            foreach ($participants as $idx => $p) {
                fputcsv($out, [
                    $idx + 1,
                    $p->kategori_label,
                    $p->nama_peserta,
                    $p->email_peserta ?? '',
                    $p->phone_peserta ?? '',
                    $p->identitas_utama,
                    $p->latar_label,
                    $p->token,
                    $p->status,
                    optional($p->checked_in_at)->format('Y-m-d H:i:s') ?? '',
                    $p->checkedInBy->name ?? '',
                    $p->catatan ?? '',
                ]);
            }
            fclose($out);
        }, $base.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function sarprasPdf(Request $request, JobFair $jobfair)
    {
        $this->admin();
        $jobfair->load(['companies.perusahaan', 'creator']);
        $sarpras = $this->buildSarprasSummary($jobfair->companies);

        $pdf = Pdf::loadView('admin.jobfair.sarpras-pdf', [
            'event' => $jobfair,
            'activeCompanies' => $sarpras['active_companies'],
            'cancelledCompanies' => $sarpras['cancelled_companies'],
            'summary' => $sarpras['summary'],
            'specialItems' => $sarpras['special_items'],
        ])->setPaper('a4', 'landscape');

        $filename = 'laporan-sarpras-' . Str::slug($jobfair->nama) . '.pdf';
        if ($request->boolean('preview')) {
            return $pdf->stream($filename);
        }

        return $pdf->download($filename);
    }

    /**
     * Hitung estimasi kebutuhan meja, kursi, ruang wawancara, dan perlengkapan khusus untuk laporan Sarpras.
     */
    private function buildSarprasSummary(Collection $companies): array
    {
        $active = $companies
            ->where('status', '!=', 'batal')
            ->sortBy(fn (JobFairCompany $c) => ($c->booth_kode ?: 'ZZZ') . '-' . str_pad((string) $c->id, 6, '0', STR_PAD_LEFT))
            ->values();

        $cancelled = $companies->where('status', 'batal')->values();

        $totalMeja = 0;
        $totalKursi = 0;
        $specialGroups = [
            'Stop Kontak / Roll Kabel' => ['pattern' => '/stop\s*kontak|roll\s*kabel|kabel\s*listrik|colokan|listrik/i', 'companies' => []],
            'Taplak Meja' => ['pattern' => '/taplak|kain\s*meja/i', 'companies' => []],
            'Papan Nama / Banner Stan' => ['pattern' => '/papan\s*nama|spanduk|banner|signage/i', 'companies' => []],
            'Sound System / Mic' => ['pattern' => '/sound|mic|speaker|pengeras/i', 'companies' => []],
            'Wi-Fi / Kabel LAN' => ['pattern' => '/wifi|wi-fi|internet|\blan\b/i', 'companies' => []],
        ];

        foreach ($active as $comp) {
            $text = trim((string) ($comp->kebutuhan_stan ?? ''));
            $lower = Str::lower($text);
            $name = $comp->perusahaan?->nama_perusahaan ?? ('Stan #' . $comp->id);

            $mejaCount = 0;
            if (preg_match_all('/(\d+)\s*(?:buah|unit)?\s*meja\b/i', $lower, $mMeja)) {
                $mejaCount = array_sum(array_map('intval', $mMeja[1]));
            } elseif ($text === '' || str_contains($lower, 'standar')) {
                $mejaCount = 1;
            } elseif (str_contains($lower, 'meja')) {
                $mejaCount = 1;
            }

            $kursiCount = 0;
            if (preg_match_all('/(\d+)\s*(?:buah|unit)?\s*kursi\b/i', $lower, $mKursi)) {
                $kursiCount = array_sum(array_map('intval', $mKursi[1]));
            } elseif ($text === '' || str_contains($lower, 'standar')) {
                $kursiCount = 2;
            } elseif (str_contains($lower, 'kursi')) {
                $kursiCount = 2;
            }

            $totalMeja += $mejaCount;
            $totalKursi += $kursiCount;

            foreach ($specialGroups as $label => &$grp) {
                if ($text !== '' && preg_match($grp['pattern'], $text)) {
                    $grp['companies'][] = $name . ($comp->booth_kode ? " ({$comp->booth_kode})" : '');
                }
            }
            unset($grp);
        }

        $specialItems = [];
        foreach ($specialGroups as $label => $grp) {
            if (! empty($grp['companies'])) {
                $specialItems[] = [
                    'label' => $label,
                    'count' => count($grp['companies']),
                    'companies' => $grp['companies'],
                ];
            }
        }

        return [
            'active_companies' => $active,
            'cancelled_companies' => $cancelled,
            'summary' => [
                'total_stan' => $active->count(),
                'total_ruang_interview' => $active->where('butuh_ruang_interview', true)->count(),
                'ruang_belum_diisi' => $active->where('butuh_ruang_interview', true)->filter(fn ($c) => empty($c->ruang_interview))->count(),
                'estimasi_meja' => $totalMeja,
                'estimasi_kursi' => $totalKursi,
                'batal_count' => $cancelled->count(),
            ],
            'special_items' => $specialItems,
        ];
    }

    public function updateAttendance(Request $request, JobFairParticipant $participant)
    {
        $this->manage();
        $data = $request->validate([
            'status' => ['required', 'in:terdaftar,hadir,batal'],
            'checked_in_at' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $checkedInAt = $participant->checked_in_at;
        $checkedInBy = $participant->checked_in_by;
        if ($data['status'] === 'hadir') {
            $checkedInAt = ! empty($data['checked_in_at']) ? $data['checked_in_at'] : ($checkedInAt ?? now());
            $checkedInBy = $checkedInBy ?? Auth::id();
        } else {
            $checkedInAt = null;
            $checkedInBy = null;
        }

        $participant->update([
            'status' => $data['status'],
            'checked_in_at' => $checkedInAt,
            'checked_in_by' => $checkedInBy,
            'catatan' => $data['catatan'] ?? null,
        ]);

        $nama = $participant->nama_peserta ?: $participant->token;
        ActivityLog::record('jobfair_presensi_update', "Presensi {$nama} diperbarui menjadi {$data['status']}.", $participant);

        return back()->with('success', "Data presensi {$nama} berhasil diperbarui.");
    }

    public function destroyAttendance(JobFairParticipant $participant)
    {
        $this->manage();
        $nama = $participant->nama_peserta ?: $participant->token;
        ActivityLog::record('jobfair_presensi_hapus', "Data presensi peserta {$nama} ({$participant->token}) dihapus.");
        if ($participant->umum_cv_path && Storage::disk('local')->exists($participant->umum_cv_path)) {
            Storage::disk('local')->delete($participant->umum_cv_path);
        }
        $participant->delete();

        return back()->with('success', "Data presensi {$nama} berhasil dihapus.");
    }

    public function registerPublic(Request $request, JobFair $jobfair)
    {
        abort_unless($jobfair->status === 'dibuka' && $jobfair->terbuka_untuk_umum, 403, 'Event job fair ini belum dibuka untuk peserta umum.');

        $result = $this->createOrFindPublicParticipant($request, $jobfair, false);
        $participant = $result['participant'];
        $msg = $result['was_existing']
            ? 'Data pendaftaran Anda sudah tercatat sebelumnya. Berikut Tiket QR Anda.'
            : 'Pendaftaran peserta umum berhasil! Setibanya di lokasi Job Fair, tunjukkan Tiket QR ini (atau scan QR Gerbang Umum) agar tercatat HADIR sebelum masuk ke stan.';

        return redirect()->route('jobfair.public.ticket', $participant->token)->with('success', $msg);
    }

    public function gatePublicForm(string $gateToken)
    {
        $event = JobFair::where('gate_token', strtoupper(trim($gateToken)))->firstOrFail();

        return view('pages.jobfair-gate-form', compact('event'));
    }

    public function gatePublicStore(Request $request, string $gateToken)
    {
        $event = JobFair::where('gate_token', strtoupper(trim($gateToken)))->firstOrFail();
        abort_unless($event->status === 'dibuka' && $event->terbuka_untuk_umum, 403, 'Check-in gerbang peserta umum untuk event ini tidak aktif.');

        $result = $this->createOrFindPublicParticipant($request, $event, true);
        $participant = $result['participant'];

        return redirect()
            ->route('jobfair.public.ticket', $participant->token)
            ->with('success', 'Check-in gerbang berhasil! Status Anda sudah HADIR dan siap memindai QR Stan perusahaan.');
    }

    public function printGatePoster(JobFair $jobfair)
    {
        $this->manage();
        abort_unless($jobfair->terbuka_untuk_umum, 403, 'Event ini belum mengaktifkan pendaftaran untuk umum.');
        $jobfair->ensureGateToken();

        return view('admin.jobfair.print-gate', ['event' => $jobfair]);
    }

    public function regenerateGateToken(JobFair $jobfair)
    {
        $this->manage();
        $jobfair->update(['gate_token' => JobFair::generateGateToken()]);
        ActivityLog::record('jobfair_gate_token', "Token QR Gerbang {$jobfair->nama} diperbarui.", $jobfair);

        return back()->with('success', 'Token QR Gerbang Umum berhasil diperbarui. Cetak ulang poster QR gerbang jika diperlukan.');
    }

    public function adminRegisterPublic(Request $request, JobFair $jobfair)
    {
        $this->manage();
        abort_unless($jobfair->terbuka_untuk_umum, 403, 'Aktifkan opsi "Terbuka untuk Umum" pada event terlebih dahulu.');

        $result = $this->createOrFindPublicParticipant($request, $jobfair, $request->boolean('langsung_hadir'));
        $participant = $result['participant'];
        $ticketUrl = route('jobfair.public.ticket', $participant->token);

        return back()->with('success', "Peserta umum {$participant->nama_peserta} terdaftar (Kode Tiket: {$participant->token}). Tautan tiket: {$ticketUrl}");
    }

    public function lookupPublicTicket(Request $request)
    {
        $data = $request->validate([
            'kode_atau_hp' => ['required', 'string', 'max:100'],
        ]);

        $q = trim($data['kode_atau_hp']);
        $tokenCandidate = strtoupper(preg_replace('/\s+/', '', $q));
        if (preg_match('~tiket/([A-Za-z0-9]+)~', $q, $m)) {
            $tokenCandidate = strtoupper($m[1]);
        }

        $normPhone = $this->normalizePhoneDigits($q);

        $participant = JobFairParticipant::with('jobFair:id,status')
            ->where('tipe_peserta', 'umum')
            ->where(function ($query) use ($tokenCandidate, $q, $normPhone) {
                $query->where('token', $tokenCandidate)
                    ->orWhere('umum_phone', $q)
                    ->orWhere('umum_nik', $q);
                if (strlen($normPhone) >= 6) {
                    $query->orWhere('umum_phone', 'like', '%'.substr($normPhone, -6));
                }
            })
            ->latest()
            ->get()
            ->filter(function (JobFairParticipant $p) use ($tokenCandidate, $q, $normPhone) {
                if ($p->token === $tokenCandidate || $p->umum_nik === $q || $p->umum_phone === $q) {
                    return true;
                }

                return strlen($normPhone) >= 6 && $this->normalizePhoneDigits($p->umum_phone) === $normPhone;
            })
            ->sortByDesc(fn (JobFairParticipant $p) => ($p->jobFair?->status === 'dibuka' ? 1 : 0))
            ->first();

        if (! $participant) {
            return back()->withErrors(['kode_atau_hp' => 'Tiket peserta umum tidak ditemukan. Pastikan kode tiket 12 karakter atau nomor HP/NIK sudah sesuai.'])->withInput();
        }

        return redirect()->route('jobfair.public.ticket', $participant->token);
    }

    public function publicTicket(string $token)
    {
        $participant = JobFairParticipant::where('token', strtoupper(trim($token)))
            ->where('tipe_peserta', 'umum')
            ->with([
                'jobFair.companies.perusahaan',
                'jobFair.companies.applications',
                'applications.company.perusahaan',
            ])
            ->firstOrFail();

        $event = $participant->jobFair;
        $applications = $this->enrichWalkInQueueStats($participant->applications->sortByDesc('updated_at')->values());
        $companies = $event->companies->where('status', '!=', 'batal')->values();

        return view('pages.jobfair-public-ticket', compact('participant', 'event', 'applications', 'companies'));
    }

    public function publicTicketStatusJson(string $token)
    {
        $participant = JobFairParticipant::where('token', strtoupper(trim($token)))
            ->where('tipe_peserta', 'umum')
            ->firstOrFail(['id', 'job_fair_id', 'token']);

        $applications = $this->enrichWalkInQueueStats(
            JobFairApplication::with(['company.perusahaan'])
                ->where('job_fair_participant_id', $participant->id)
                ->latest('updated_at')
                ->get()
        );

        return response()
            ->json($this->formatWalkInQueuePayload($applications))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function publicPreApplyBooth(Request $request, string $token, JobFairCompany $company)
    {
        $participant = JobFairParticipant::where('token', strtoupper(trim($token)))
            ->where('tipe_peserta', 'umum')
            ->firstOrFail();

        $company->load(['jobFair', 'perusahaan.user']);
        abort_unless($company->job_fair_id === $participant->job_fair_id, 403);
        abort_unless($company->jobFair && $company->jobFair->status === 'dibuka' && $company->jobFair->terbuka_untuk_umum && $company->status !== 'batal', 403, 'Stan tidak menerima pendaftaran umum.');

        $data = $request->validate([
            'posisi_dilamar' => ['nullable', 'string', 'max:255'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $result = $this->recordBoothEntryForParticipant($company, $participant, 'pre_apply', $data['posisi_dilamar'] ?? null, $data['catatan'] ?? null);
        $app = $result['app'];

        $msg = $company->butuh_ruang_interview
            ? "Pre-apply berhasil & terdaftar di antrean Walk-In Interview (#{$app->nomor_antrean})."
            : "Pre-apply berhasil dikirim (#{$app->nomor_antrean}). Menunggu seleksi berkas dari stan.";

        return back()->with('success', $msg);
    }

    public function publicScanBooth(Request $request, string $token)
    {
        $participant = JobFairParticipant::where('token', strtoupper(trim($token)))
            ->where('tipe_peserta', 'umum')
            ->with('jobFair')
            ->firstOrFail();

        abort_unless(
            $participant->jobFair && $participant->jobFair->status === 'dibuka' && $participant->jobFair->terbuka_untuk_umum,
            403,
            'Event job fair ini sudah ditutup atau tidak dibuka untuk peserta umum.'
        );

        $data = $request->validate(['qr_input' => ['required', 'string', 'max:500']]);
        $company = $this->resolveCompanyFromQr($data['qr_input'], $participant->job_fair_id);

        if (! $company) {
            return back()->withErrors(['qr_input' => "Barcode / kode stan \"{$data['qr_input']}\" tidak ditemukan pada event {$participant->jobFair->nama}."])->withInput();
        }

        if (! $participant->checked_in_at) {
            return back()->withErrors(['qr_input' => 'Anda wajib check-in di gerbang BKK terlebih dahulu sebelum memindai QR Stan perusahaan. Tunjukkan Tiket QR Anda ke panitia gerbang atau scan QR Gerbang Umum di pintu masuk.'])->withInput();
        }

        $result = $this->recordBoothEntryForParticipant($company, $participant, 'public_scan');
        $app = $result['app'];
        $companyName = $company->perusahaan?->nama_perusahaan ?? 'Perusahaan Mitra';

        if ($result['is_walk_in']) {
            return back()->with('success', "Scan stan {$companyName} berhasil! Anda masuk antrean Walk-In Interview #{$app->nomor_antrean}.");
        }

        return back()->with('success', "Scan stan {$companyName} berhasil! Lamaran Anda tercatat (#{$app->nomor_antrean}) untuk seleksi berkas.");
    }

    public function publicTicketCvDownload(string $token)
    {
        $participant = JobFairParticipant::where('token', strtoupper(trim($token)))
            ->where('tipe_peserta', 'umum')
            ->firstOrFail();

        return $this->servePublicCvFile($participant);
    }

    public function publicTicketCvUpload(Request $request, string $token)
    {
        $participant = JobFairParticipant::where('token', strtoupper(trim($token)))
            ->where('tipe_peserta', 'umum')
            ->with('jobFair')
            ->firstOrFail();

        abort_unless($participant->jobFair && $participant->jobFair->status === 'dibuka', 403, 'Event job fair sudah ditutup.');

        $request->validate([
            'umum_cv' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($participant->umum_cv_path && Storage::disk('local')->exists($participant->umum_cv_path)) {
            Storage::disk('local')->delete($participant->umum_cv_path);
        }

        $stored = $this->images->storeDocument($request->file('umum_cv'), 'jobfair-umum-cv', 'local', asyncPdf: true);
        $participant->update(['umum_cv_path' => $stored['path']]);

        return back()->with('success', 'Berkas CV berhasil diunggah dan langsung terlihat oleh stan perusahaan yang Anda lamar.');
    }

    public function adminPublicCvDownload(Request $request, JobFairParticipant $participant)
    {
        $this->admin();

        return $this->servePublicCvFile($participant, $request->boolean('inline'));
    }

    public function publicList(?TalentMatcherService $matcher = null)
    {
        $matcher ??= app(TalentMatcherService::class);
        $viewer = Auth::user();
        $events = JobFair::with(['participants.alumni.user', 'companies.perusahaan', 'companies.lowongan', 'companies.applications'])
            ->whereIn('status', ['dibuka', 'ditutup', 'selesai'])
            ->latest('tanggal_mulai')
            ->get()
            ->filter(fn (JobFair $e) => $e->isVisibleToViewer($viewer))
            ->values();

        if ($viewer && $viewer->hasRole('alumni') && $viewer->alumni) {
            foreach ($events as $ev) {
                $matcher->scoreBoothsForAlumni($viewer->alumni, $ev->companies);
            }
        }

        return view('pages.jobfair', compact('events'));
    }

    public function preApplyBooth(Request $request, JobFairCompany $company)
    {
        $alumni = Auth::user()->alumni;
        abort_unless($alumni, 403, 'Hanya akun alumni yang dapat pre-apply CV ke stan.');
        $company->load(['jobFair', 'perusahaan.user']);
        abort_unless($company->jobFair && $company->jobFair->status === 'dibuka' && $company->status !== 'batal', 403, 'Stan tidak menerima pendaftaran.');
        abort_unless($company->jobFair->isEligibleForAlumni($alumni), 403, $company->jobFair->getIneligibleReasonForAlumni());

        $data = $request->validate([
            'posisi_dilamar' => ['nullable', 'string', 'max:255'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        // Pastikan alumni juga mendapat tiket QR Job Fair otomatis
        JobFairParticipant::firstOrCreate(
            ['job_fair_id' => $company->job_fair_id, 'alumni_id' => $alumni->id],
            ['token' => JobFairParticipant::generateToken(), 'registered_at' => now(), 'status' => 'terdaftar']
        );

        $entry = $this->recordBoothEntry($company, $alumni, 'pre_apply', $data['posisi_dilamar'] ?? null, $data['catatan'] ?? null);
        $app = $entry['app'];

        $targetMsg = $company->butuh_ruang_interview
            ? "Pre-apply berhasil & Anda terdaftar di Walk-In Interview (#{$app->nomor_antrean})."
            : "Pre-apply & lamaran CV berhasil dikirim (#{$app->nomor_antrean}). Menunggu seleksi berkas.";

        return back()->with('success', $targetMsg);
    }

    public function alumniWalkInIndex(?TalentMatcherService $matcher = null)
    {
        $matcher ??= app(TalentMatcherService::class);
        $alumni = Auth::user()->alumni;
        abort_unless($alumni, 403, 'Hanya akun alumni/siswa yang dapat mengakses menu Walk-In Interview.');

        $applications = $this->enrichWalkInQueueStats(
            JobFairApplication::with(['jobFair', 'company.perusahaan', 'lamaran'])
                ->where('alumni_id', $alumni->id)
                ->latest('updated_at')
                ->get()
        );

        $openWalkInCompanies = JobFairCompany::with(['jobFair', 'perusahaan', 'lowongan'])
            ->whereHas('jobFair', fn ($q) => $q->where('status', 'dibuka'))
            ->where('status', '!=', 'batal')
            ->get()
            ->filter(fn (JobFairCompany $c) => $c->jobFair && $c->jobFair->isEligibleForAlumni($alumni))
            ->values();

        $matcher->scoreBoothsForAlumni($alumni, $openWalkInCompanies);
        $openWalkInCompanies = $openWalkInCompanies
            ->sortByDesc(fn ($c) => (int) ($c->match_score ?? 0))
            ->values();

        $checkedInEventIds = JobFairParticipant::where('alumni_id', $alumni->id)
            ->whereNotNull('checked_in_at')
            ->pluck('job_fair_id')
            ->all();

        $unCheckedEvents = JobFair::where('status', 'dibuka')
            ->whereNotIn('id', $checkedInEventIds)
            ->get()
            ->filter(fn (JobFair $e) => $e->isEligibleForAlumni($alumni))
            ->values();

        return view('alumni.walk-in-interview', compact('alumni', 'applications', 'openWalkInCompanies', 'checkedInEventIds', 'unCheckedEvents'));
    }

    public function alumniWalkInStatusJson()
    {
        $alumni = Auth::user()->alumni;
        abort_unless($alumni, 403);

        $applications = $this->enrichWalkInQueueStats(
            JobFairApplication::with(['company.perusahaan'])
                ->where('alumni_id', $alumni->id)
                ->latest('updated_at')
                ->get()
        );

        return response()
            ->json($this->formatWalkInQueuePayload($applications))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function alumniScanBooth(Request $request)
    {
        $alumni = Auth::user()->alumni;
        abort_unless($alumni, 403, 'Hanya akun alumni/siswa yang dapat memindai barcode stan.');

        $data = $request->validate([
            'qr_input' => ['required', 'string', 'max:500'],
        ]);

        $raw = trim($data['qr_input']);
        $company = $this->resolveCompanyFromQr($raw);

        if (! $company) {
            return back()->withErrors(['qr_input' => "Barcode / kode stan \"{$raw}\" tidak ditemukan pada Job Fair yang sedang dibuka."])->withInput();
        }

        if (! $company->jobFair->isEligibleForAlumni($alumni)) {
            return back()->withErrors(['qr_input' => $company->jobFair->getIneligibleReasonForAlumni()])->withInput();
        }

        $participant = JobFairParticipant::where('job_fair_id', $company->job_fair_id)
            ->where('alumni_id', $alumni->id)
            ->first();

        if (! $participant || ! $participant->checked_in_at) {
            return back()->withErrors([
                'qr_input' => "Anda wajib check-in di gerbang BKK terlebih dahulu pada event {$company->jobFair->nama} sebelum memindai QR Stan perusahaan.",
            ])->withInput();
        }

        $result = $this->recordBoothEntry($company, $alumni, 'alumni_scan');
        $app = $result['app'];
        $companyName = $company->perusahaan?->nama_perusahaan ?? 'Perusahaan Mitra';

        if ($result['is_walk_in']) {
            return redirect()
                ->route('alumni.walk-in-interview')
                ->with('success', "Scan stan {$companyName} berhasil! Lamaran Anda otomatis tercatat dan Anda masuk antrean Walk-In Interview #{$app->nomor_antrean}.");
        }

        return redirect()
            ->route('alumni.lamaran')
            ->with('success', "Scan stan {$companyName} berhasil! Lamaran Anda otomatis dikirim. Menunggu hasil seleksi berkas dari perusahaan.");
    }

    public function companyBoothList()
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan, 403);

        $registrations = JobFairCompany::with(['jobFair'])
            ->withCount([
                'applications',
                'applications as queue_count' => fn ($q) => $q->whereIn('status', ['antre_interview', 'sedang_interview']),
            ])
            ->where('perusahaan_id', $perusahaan->id)
            ->latest()
            ->get();

        $openEvents = JobFair::where('status', 'dibuka')
            ->whereNotIn('id', $registrations->pluck('job_fair_id'))
            ->latest('tanggal_mulai')
            ->get();

        return view('perusahaan.jobfair-index', compact('perusahaan', 'registrations', 'openEvents'));
    }

    public function companyBoothShow(Request $request, JobFair $jobfair, ?TalentMatcherService $matcher = null)
    {
        $matcher ??= app(TalentMatcherService::class);
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan, 403);

        $company = JobFairCompany::with(['lowongan', 'perusahaan'])
            ->where('job_fair_id', $jobfair->id)
            ->where('perusahaan_id', $perusahaan->id)
            ->firstOrFail();

        $company->ensureQrToken();

        $allApplications = JobFairApplication::with(['alumni.user', 'alumni.jurusan', 'alumni.sertifikats', 'participant', 'lamaran', 'interviewer'])
            ->where('job_fair_company_id', $company->id)
            ->orderByRaw('COALESCE(nomor_antrean, 999999) ASC')
            ->latest()
            ->get();

        foreach ($allApplications as $boothApp) {
            $scored = $matcher->scoreBoothApplication($boothApp, $company);
            $boothApp->match_score = $scored['score'];
            $boothApp->match_reasons = $scored['reasons'];
        }

        $currentInterview = $allApplications->firstWhere('status', 'sedang_interview');
        $queueStats = [
            'menunggu' => $allApplications->where('status', 'menunggu')->count(),
            'antre' => $allApplications->where('status', 'antre_interview')->count(),
            'sedang' => $allApplications->where('status', 'sedang_interview')->count(),
            'selesai' => $allApplications->where('status', 'selesai')->count(),
            'direkomendasikan' => $allApplications->where('rekomendasi_hasil', 'direkomendasikan')->count(),
            'total' => $allApplications->count(),
        ];

        $applications = $allApplications->filter(function (JobFairApplication $app) use ($request) {
            if ($request->filled('status') && $app->status !== $request->status) {
                return false;
            }
            if ($request->filled('rekomendasi')) {
                if ($request->rekomendasi === 'belum_dinilai') {
                    if ($app->rekomendasi_hasil !== null) {
                        return false;
                    }
                } elseif ($app->rekomendasi_hasil !== $request->rekomendasi) {
                    return false;
                }
            }
            if ($request->filled('q')) {
                $term = mb_strtolower(trim($request->q));
                $haystack = mb_strtolower($app->nama_pelamar . ' ' . $app->sub_judul_pelamar . ' ' . ($app->posisi_dilamar ?? ''));
                if (! str_contains($haystack, $term)) {
                    return false;
                }
            }

            return true;
        });

        if ($request->query('sort') === 'skor') {
            $applications = $applications->sortByDesc(fn ($a) => (float) ($a->skor_rata_rata ?? -1))->values();
        } elseif ($request->query('sort') === 'cocok') {
            $applications = $applications->sort(function ($a, $b) {
                $aScore = $a->match_score !== null ? (int) $a->match_score : -1;
                $bScore = $b->match_score !== null ? (int) $b->match_score : -1;
                if ($aScore !== $bScore) {
                    return $bScore <=> $aScore;
                }

                $aCv = $a->participant?->umum_cv_path ? 1 : 0;
                $bCv = $b->participant?->umum_cv_path ? 1 : 0;

                return $bCv <=> $aCv;
            })->values();
        } else {
            $applications = $applications->values();
        }

        $boothVersion = implode(':', [
            $queueStats['total'],
            $queueStats['antre'],
            $queueStats['menunggu'],
            $currentInterview?->id ?? 0,
            optional($allApplications->max('updated_at'))->timestamp ?? 0,
        ]);

        return view('perusahaan.jobfair-stan', compact('perusahaan', 'jobfair', 'company', 'applications', 'currentInterview', 'queueStats', 'boothVersion'));
    }

    public function companyBoothStatusJson(JobFair $jobfair)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan, 403);

        $company = JobFairCompany::where('job_fair_id', $jobfair->id)
            ->where('perusahaan_id', $perusahaan->id)
            ->firstOrFail(['id']);

        $agg = JobFairApplication::where('job_fair_company_id', $company->id)
            ->selectRaw("count(*) as total, sum(case when status = 'antre_interview' then 1 else 0 end) as antre, sum(case when status = 'menunggu' then 1 else 0 end) as menunggu, max(updated_at) as max_updated")
            ->first();

        $currentId = JobFairApplication::where('job_fair_company_id', $company->id)
            ->where('status', 'sedang_interview')
            ->value('id');

        $maxTs = $agg?->max_updated ? \Illuminate\Support\Carbon::parse($agg->max_updated)->timestamp : 0;
        $version = implode(':', [
            (int) ($agg->total ?? 0),
            (int) ($agg->antre ?? 0),
            (int) ($agg->menunggu ?? 0),
            (int) ($currentId ?? 0),
            $maxTs,
        ]);

        return response()->json([
            'total' => (int) ($agg->total ?? 0),
            'version' => $version,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function companyBoothScan(Request $request, JobFair $jobfair)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan, 403);

        $company = JobFairCompany::with(['jobFair', 'perusahaan'])
            ->where('job_fair_id', $jobfair->id)
            ->where('perusahaan_id', $perusahaan->id)
            ->firstOrFail();

        $data = $request->validate(['qr_input' => ['required', 'string', 'max:500']]);
        $raw = trim($data['qr_input']);
        if (preg_match('~/checkin/([A-Za-z0-9]+)~', $raw, $m)) {
            $token = strtoupper($m[1]);
        } else {
            $token = strtoupper(preg_replace('/\s+/', '', $raw));
        }

        $participant = JobFairParticipant::where('token', $token)
            ->where('job_fair_id', $jobfair->id)
            ->with(['alumni.user'])
            ->first();

        if (! $participant || (! $participant->alumni && ! $participant->is_umum)) {
            return back()->withErrors(['qr_input' => "Tiket dengan kode \"{$token}\" tidak terdaftar pada event {$jobfair->nama}."]);
        }

        if (! $participant->checked_in_at) {
            return back()->withErrors(['qr_input' => "Peserta {$participant->nama_peserta} ({$token}) belum check-in di gerbang BKK. Arahkan peserta check-in di gerbang terlebih dahulu."]);
        }

        $result = $participant->alumni
            ? $this->recordBoothEntry($company, $participant->alumni, 'booth_scan')
            : $this->recordBoothEntryForParticipant($company, $participant, 'booth_scan');
        $app = $result['app'];
        $nama = $participant->nama_peserta;

        if ($result['is_walk_in']) {
            return back()->with('success', "Scan Stan Berhasil! {$nama} ({$participant->kategori_label}) otomatis melamar & masuk Antrean Walk-In Interview #{$app->nomor_antrean}.");
        }

        return back()->with('success', "Scan Stan Berhasil! {$nama} ({$participant->kategori_label}) tercatat melamar di stan Anda (#{$app->nomor_antrean}) untuk seleksi berkas.");
    }

    public function companyBoothCallNext(JobFair $jobfair)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan, 403);

        $company = JobFairCompany::with(['jobFair', 'perusahaan'])
            ->where('job_fair_id', $jobfair->id)
            ->where('perusahaan_id', $perusahaan->id)
            ->firstOrFail();

        $next = DB::transaction(function () use ($company) {
            JobFairCompany::whereKey($company->id)->lockForUpdate()->first();

            JobFairApplication::where('job_fair_company_id', $company->id)
                ->where('status', 'sedang_interview')
                ->update(['status' => 'selesai']);

            $candidate = JobFairApplication::with(['alumni.user', 'participant', 'lamaran'])
                ->where('job_fair_company_id', $company->id)
                ->where('status', 'antre_interview')
                ->orderByRaw('COALESCE(nomor_antrean, 999999) ASC')
                ->orderBy('id')
                ->first();

            if ($candidate) {
                $candidate->update(['status' => 'sedang_interview']);
            }

            return $candidate;
        });

        $this->forgetBoothQueueCache($company->id);

        if (! $next) {
            return back()->with('warning', 'Tidak ada peserta berstatus Antre Interview untuk dipanggil.');
        }

        $this->syncBoothLamaranStatus($next, 'wawancara');

        $ruang = $company->ruang_interview ? " di {$company->ruang_interview}" : '';
        if ($next->alumni?->user) {
            $next->alumni->user->notify(new BkkNotification(
                'Giliran Walk-In Interview Sekarang!',
                "Antrean Anda (#{$next->nomor_antrean}) dipanggil sekarang oleh {$perusahaan->nama_perusahaan}{$ruang}.",
                route('alumni.walk-in-interview'),
                'success'
            ));
        }

        $this->notifyUpcomingWalkInQueue($company);

        $nama = $next->nama_pelamar;
        return back()->with('success', "Memanggil antrean #{$next->nomor_antrean} ({$nama}) ke Sedang Interview.");
    }

    public function companyBoothPassStage(Request $request, JobFairApplication $application)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        $application->load(['company.jobFair', 'company.perusahaan', 'alumni.user', 'participant', 'lamaran']);
        abort_unless($perusahaan && $application->company?->perusahaan_id === $perusahaan->id, 403);

        $data = $request->validate([
            'action' => ['required', 'in:tes,walk_in,ditolak'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $company = $application->company;
        $nama = $application->nama_pelamar;

        if ($data['action'] === 'walk_in') {
            DB::transaction(function () use ($application, $company, $data) {
                JobFairCompany::whereKey($company->id)->lockForUpdate()->first();
                $fresh = JobFairApplication::whereKey($application->id)->firstOrFail();

                if (! $fresh->nomor_antrean) {
                    $fresh->nomor_antrean = (int) JobFairApplication::where('job_fair_company_id', $company->id)->max('nomor_antrean') + 1;
                }
                $fresh->status = 'antre_interview';
                if (! empty($data['catatan'])) {
                    $fresh->catatan = $data['catatan'];
                }
                $fresh->save();
                $application->nomor_antrean = $fresh->nomor_antrean;
                $application->status = $fresh->status;
                $application->catatan = $fresh->catatan;
            });

            $this->forgetBoothQueueCache($company->id);
            $this->syncBoothLamaranStatus($application, 'wawancara');

            if ($application->alumni?->user) {
                $ruang = $company->ruang_interview ? " ({$company->ruang_interview})" : '';
                $application->alumni->user->notify(new BkkNotification(
                    'Masuk Antrean Walk-In Interview',
                    "Berkas Anda diloloskan {$perusahaan->nama_perusahaan}! Nomor antrean Walk-In Interview Anda: #{$application->nomor_antrean}{$ruang}.",
                    route('alumni.walk-in-interview'),
                    'info'
                ));
            }

            $this->notifyUpcomingWalkInQueue($company);
            return back()->with('success', "{$nama} diloloskan ke Antrean Walk-In Interview (#{$application->nomor_antrean}).");
        }

        if ($data['action'] === 'tes') {
            $application->update([
                'status' => 'selesai',
                'catatan' => $data['catatan'] ?? 'Lolos berkas stan, lanjut tahap Tes.',
            ]);
            $this->forgetBoothQueueCache($company->id);
            $this->syncBoothLamaranStatus($application, 'tes');

            if ($application->alumni?->user) {
                $application->alumni->user->notify(new BkkNotification(
                    'Lolos Seleksi Berkas Stan Job Fair',
                    "Selamat! {$perusahaan->nama_perusahaan} meloloskan berkas Anda dari {$company->jobFair->nama} ke tahap Tes berikutnya.",
                    route('alumni.lamaran'),
                    'success'
                ));
            }

            return back()->with('success', "{$nama} diloloskan ke tahap Tes.");
        }

        $application->update([
            'status' => 'ditolak',
            'catatan' => $data['catatan'] ?? $application->catatan,
        ]);
        $this->forgetBoothQueueCache($company->id);
        $this->syncBoothLamaranStatus($application, 'ditolak');

        if ($application->alumni?->user) {
            $application->alumni->user->notify(new BkkNotification(
                'Hasil Seleksi Stan Job Fair',
                "Terima kasih telah melamar di stan {$perusahaan->nama_perusahaan}. Untuk saat ini berkas Anda belum dapat melanjutkan ke tahap berikutnya.",
                route('alumni.lamaran'),
                'warning'
            ));
        }

        return back()->with('success', "Status {$nama} diperbarui menjadi Ditolak.");
    }

    public function companyBoothUpdateStatus(Request $request, JobFairApplication $application)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        $application->load(['company.jobFair', 'company.perusahaan', 'alumni.user', 'lamaran']);
        abort_unless($perusahaan && $application->company?->perusahaan_id === $perusahaan->id, 403);

        $data = $request->validate([
            'status' => ['required', 'in:menunggu,antre_interview,sedang_interview,selesai,ditolak'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $application->update([
            'status' => $data['status'],
            'catatan' => $data['catatan'] ?? $application->catatan,
        ]);
        if ($application->job_fair_company_id) {
            $this->forgetBoothQueueCache((int) $application->job_fair_company_id);
        }

        if (in_array($data['status'], ['antre_interview', 'sedang_interview'], true)) {
            $this->syncBoothLamaranStatus($application, 'wawancara');
        } elseif ($data['status'] === 'ditolak') {
            $this->syncBoothLamaranStatus($application, 'ditolak');
        }

        $notifUrl = in_array($data['status'], ['antre_interview', 'sedang_interview'], true)
            ? route('alumni.walk-in-interview')
            : route('alumni.lamaran');

        if ($application->alumni?->user) {
            $application->alumni->user->notify(new BkkNotification(
                'Update Antrean Stan Job Fair',
                "{$perusahaan->nama_perusahaan} memperbarui status stan Anda pada {$application->company->jobFair->nama}: {$application->status_label}.",
                $notifUrl,
                'jobfair'
            ));
        }

        if ($application->company) {
            $this->notifyUpcomingWalkInQueue($application->company);
        }

        return back()->with('success', "Status peserta antrean #{$application->nomor_antrean} diperbarui menjadi {$application->status_label}.");
    }

    public function companyBoothScore(Request $request, JobFairApplication $application)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        $application->load(['company.jobFair', 'company.perusahaan', 'alumni.user', 'participant', 'lamaran']);
        abort_unless($perusahaan && $application->company?->perusahaan_id === $perusahaan->id, 403);

        $data = $request->validate([
            'skor_komunikasi' => ['required', 'integer', 'min:1', 'max:5'],
            'skor_teknis' => ['required', 'integer', 'min:1', 'max:5'],
            'skor_sikap' => ['required', 'integer', 'min:1', 'max:5'],
            'rekomendasi_hasil' => ['required', 'in:direkomendasikan,cadangan,tidak_cocok'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $avg = round(($data['skor_komunikasi'] + $data['skor_teknis'] + $data['skor_sikap']) / 3, 2);
        $nextStatus = $data['rekomendasi_hasil'] === 'tidak_cocok' ? 'ditolak' : 'selesai';

        $application->update([
            'skor_komunikasi' => $data['skor_komunikasi'],
            'skor_teknis' => $data['skor_teknis'],
            'skor_sikap' => $data['skor_sikap'],
            'skor_rata_rata' => $avg,
            'rekomendasi_hasil' => $data['rekomendasi_hasil'],
            'catatan' => $data['catatan'] ?? $application->catatan,
            'status' => $nextStatus,
            'dinilai_oleh' => Auth::id(),
            'dinilai_pada' => now(),
        ]);

        if ($application->lamaran) {
            $lamStatus = match ($data['rekomendasi_hasil']) {
                'tidak_cocok' => 'ditolak',
                'direkomendasikan' => $request->boolean('langsung_terima') ? 'diterima' : 'wawancara',
                default => $application->lamaran->status,
            };
            $application->lamaran->update([
                'status' => $lamStatus,
                'catatan' => $data['catatan'] ?? $application->lamaran->catatan,
                'diproses_oleh' => Auth::id(),
                'skor_wawancara' => $avg,
                'rekomendasi_hasil' => $data['rekomendasi_hasil'],
            ]);
        }

        if ($application->alumni?->user) {
            $label = $application->rekomendasi_label;
            $application->alumni->user->notify(new BkkNotification(
                'Hasil Walk-In Interview: ' . $perusahaan->nama_perusahaan,
                "Penilaian Walk-In Interview Anda pada {$application->company->jobFair->nama} telah dicatat ({$label}).",
                route('alumni.lamaran'),
                $data['rekomendasi_hasil'] === 'tidak_cocok' ? 'warning' : 'success'
            ));
        }

        if ($application->company) {
            $this->forgetBoothQueueCache($application->company->id);
            $this->notifyUpcomingWalkInQueue($application->company);
        }

        ActivityLog::record('nilai_walk_in', "Memberi nilai Walk-In ({$avg}/5 - {$application->rekomendasi_label}) untuk {$application->nama_pelamar}", $application);

        return back()->with('success', "Penilaian {$application->nama_pelamar} tersimpan (Skor {$avg}/5 &bull; {$application->rekomendasi_label}).");
    }

    public function companyBoothSkip(JobFairApplication $application)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        $application->load(['company', 'alumni.user', 'participant']);
        abort_unless($perusahaan && $application->company?->perusahaan_id === $perusahaan->id, 403);

        $note = trim(($application->catatan ? $application->catatan . ' | ' : '') . 'Dilewati (belum hadir saat dipanggil ' . now()->format('H:i') . ')');
        $application->update([
            'status' => 'menunggu',
            'catatan' => \Illuminate\Support\Str::limit($note, 490, ''),
        ]);
        if ($application->job_fair_company_id) {
            $this->forgetBoothQueueCache((int) $application->job_fair_company_id);
        }

        return back()->with('success', "{$application->nama_pelamar} dilewati sementara ke daftar Menunggu.");
    }

    public function companyBoothDestroyApplication(JobFairApplication $application)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        $application->load(['company.jobFair', 'lamaran', 'alumni.user', 'participant']);
        abort_unless($perusahaan && $application->company?->perusahaan_id === $perusahaan->id, 403);

        $company = $application->company;
        $companyId = (int) $application->job_fair_company_id;
        $nama = $application->nama_pelamar;
        $lamaran = $application->lamaran;

        DB::transaction(function () use ($application, $company, $lamaran) {
            $application->delete();

            if (
                $lamaran
                && $company?->lowongan_id
                && (int) $lamaran->lowongan_id === (int) $company->lowongan_id
                && ! JobFairApplication::where('lamaran_id', $lamaran->id)->exists()
            ) {
                $lamaran->delete();
            }
        });

        if ($companyId) {
            $this->forgetBoothQueueCache($companyId);
        }

        ActivityLog::record('hapus_pelamar_stan', "Menghapus pelamar stan {$nama} pada {$company?->jobFair?->nama}", $company);

        return back()->with('success', "Data pelamar stan {$nama} berhasil dihapus. Peserta dapat scan/mendaftar ulang jika diperlukan.");
    }

    public function companyBoothApplicantCv(Request $request, JobFairApplication $application)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        $application->load(['company.jobFair', 'alumni.user', 'alumni.jurusan', 'alumni.sertifikats', 'participant']);
        abort_unless($perusahaan && $application->company?->perusahaan_id === $perusahaan->id, 403);

        if ($application->is_umum) {
            $participant = $application->participant;
            if ($request->boolean('inline_cv') && $participant?->umum_cv_path) {
                return $this->servePublicCvFile($participant, true);
            }

            return view('perusahaan.jobfair-stan-umum', compact('application', 'participant'));
        }

        $alumni = $application->alumni;
        $selectedSertifikats = $alumni->sertifikats;
        $template = $request->query('template') === 'deskriptif' ? 'deskriptif' : 'profesional';

        return view('perusahaan.jobfair-stan-cv', compact('application', 'alumni', 'selectedSertifikats', 'template'));
    }

    public function companyBoothApplicantCvDownload(Request $request, JobFairApplication $application)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        $application->load(['company.jobFair', 'alumni.user', 'alumni.jurusan', 'alumni.sertifikats', 'participant']);
        abort_unless($perusahaan && $application->company?->perusahaan_id === $perusahaan->id, 403);

        if ($application->is_umum) {
            $participant = $application->participant;
            if ($participant?->umum_cv_path && Storage::disk('local')->exists($participant->umum_cv_path)) {
                return $this->servePublicCvFile($participant);
            }
            $safeName = preg_replace('/[^A-Za-z0-9\-]/', '-', Str::ascii($participant?->nama_peserta ?? 'Peserta-Umum'));

            return Pdf::loadView('perusahaan.jobfair-stan-umum-pdf', compact('application', 'participant'))
                ->setPaper('a4', 'portrait')
                ->download("Profil-Umum-{$safeName}.pdf");
        }

        $alumni = $application->alumni;
        $selectedSertifikats = $alumni->sertifikats;
        $template = $request->query('template') === 'deskriptif' ? 'deskriptif' : 'profesional';
        $safeName = preg_replace('/[^A-Za-z0-9\-]/', '-', \Illuminate\Support\Str::ascii($alumni->user->name ?? 'Pelamar'));

        return Pdf::loadView('alumni.cv-pdf', compact('alumni', 'selectedSertifikats', 'template'))
            ->setPaper('a4', 'portrait')
            ->download("CV-{$safeName}-{$template}.pdf");
    }

    public function companyBoothExport(Request $request, JobFair $jobfair)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan, 403);

        $company = JobFairCompany::where('job_fair_id', $jobfair->id)
            ->where('perusahaan_id', $perusahaan->id)
            ->firstOrFail();

        $applications = JobFairApplication::with(['alumni.user', 'alumni.jurusan', 'participant', 'interviewer'])
            ->where('job_fair_company_id', $company->id)
            ->orderByRaw('COALESCE(skor_rata_rata, -1) DESC, COALESCE(nomor_antrean, 999999) ASC')
            ->latest()
            ->get();

        $base = 'antrean-stan-'.preg_replace('/[^A-Za-z0-9\-]/', '_', $jobfair->nama).'-'.now()->format('Ymd');
        $columns = [
            'No. Antrean', 'Kategori', 'Nama', 'Email', 'Telepon', 'Jurusan / Pendidikan',
            'Posisi Dilamar', 'Status', 'Komunikasi (1-5)', 'Teknis (1-5)', 'Sikap (1-5)',
            'Rata-rata', 'Hasil Wawancara', 'Pewawancara', 'Waktu Scan Stan', 'Catatan',
        ];

        if ($request->query('format') === 'xls') {
            return response()->streamDownload(function () use ($jobfair, $perusahaan, $applications, $columns) {
                echo "\xEF\xBB\xBF<html><head><meta charset='UTF-8'></head><body>";
                echo '<h3>Rekap Antrean &amp; Hasil Wawancara Stan: '.e($perusahaan->nama_perusahaan).' &mdash; '.e($jobfair->nama).'</h3>';
                echo '<table border="1"><thead><tr>';
                foreach ($columns as $c) {
                    echo '<th>'.e($c).'</th>';
                }
                echo '</tr></thead><tbody>';
                foreach ($applications as $app) {
                    echo '<tr>';
                    foreach ([
                        $app->nomor_antrean ? '#'.$app->nomor_antrean : '-',
                        $app->kategori_label,
                        $app->nama_pelamar,
                        $app->email_pelamar ?? '-',
                        $app->phone_pelamar ?? '-',
                        $app->sub_judul_pelamar,
                        $app->posisi_dilamar ?? '-',
                        $app->status_label,
                        $app->skor_komunikasi ?? '-',
                        $app->skor_teknis ?? '-',
                        $app->skor_sikap ?? '-',
                        $app->skor_rata_rata ?? '-',
                        $app->rekomendasi_label,
                        $app->interviewer?->name ?? '-',
                        optional($app->scanned_at)->format('d/m/Y H:i') ?? '-',
                        $app->catatan ?? '',
                    ] as $v) {
                        echo '<td>'.e((string) $v).'</td>';
                    }
                    echo '</tr>';
                }
                echo '</tbody></table></body></html>';
            }, "{$base}.xls", ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8']);
        }

        return response()->streamDownload(function () use ($applications, $columns) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, $columns);
            foreach ($applications as $app) {
                fputcsv($out, [
                    $app->nomor_antrean ? '#'.$app->nomor_antrean : '-',
                    $app->kategori_label,
                    $app->nama_pelamar,
                    $app->email_pelamar ?? '-',
                    $app->phone_pelamar ?? '-',
                    $app->sub_judul_pelamar,
                    $app->posisi_dilamar ?? '-',
                    $app->status_label,
                    $app->skor_komunikasi ?? '-',
                    $app->skor_teknis ?? '-',
                    $app->skor_sikap ?? '-',
                    $app->skor_rata_rata ?? '-',
                    $app->rekomendasi_label,
                    $app->interviewer?->name ?? '-',
                    optional($app->scanned_at)->format('d/m/Y H:i') ?? '-',
                    $app->catatan ?? '',
                ]);
            }
            fclose($out);
        }, "{$base}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function companyBoothPdf(JobFair $jobfair)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan, 403);

        $company = JobFairCompany::where('job_fair_id', $jobfair->id)
            ->where('perusahaan_id', $perusahaan->id)
            ->firstOrFail();

        $applications = JobFairApplication::with(['alumni.user', 'alumni.jurusan', 'participant', 'interviewer'])
            ->where('job_fair_company_id', $company->id)
            ->orderByRaw('COALESCE(skor_rata_rata, -1) DESC, COALESCE(nomor_antrean, 999999) ASC')
            ->get();

        $summary = [
            'total' => $applications->count(),
            'dinilai' => $applications->whereNotNull('skor_rata_rata')->count(),
            'direkomendasikan' => $applications->where('rekomendasi_hasil', 'direkomendasikan')->count(),
            'cadangan' => $applications->where('rekomendasi_hasil', 'cadangan')->count(),
            'tidak_cocok' => $applications->where('rekomendasi_hasil', 'tidak_cocok')->count(),
        ];

        $pdf = Pdf::loadView('perusahaan.jobfair-stan-pdf', compact('perusahaan', 'jobfair', 'company', 'applications', 'summary'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('laporan-walkin-' . preg_replace('/[^A-Za-z0-9\-]/', '_', $jobfair->nama) . '.pdf');
    }

    /**
     * Record a booth pre-apply or QR scan for an Alumni, linking Lamaran & JobFairParticipant.
     *
     * @return array{app: JobFairApplication, lamaran: ?Lamaran, is_walk_in: bool}
     */
    private function recordBoothEntry(
        JobFairCompany $company,
        Alumni $alumni,
        string $source = 'booth_scan',
        ?string $customPosisi = null,
        ?string $customCatatan = null
    ): array {
        $company->loadMissing(['jobFair', 'perusahaan.user']);
        $alumni->loadMissing(['user', 'jurusan', 'sertifikats']);

        $participant = JobFairParticipant::firstOrCreate(
            ['job_fair_id' => $company->job_fair_id, 'alumni_id' => $alumni->id],
            ['tipe_peserta' => 'alumni', 'token' => JobFairParticipant::generateToken(), 'registered_at' => now(), 'status' => 'terdaftar']
        );

        return $this->finalizeBoothEntry($company, $participant, $alumni, $source, $customPosisi, $customCatatan);
    }

    /**
     * Record a booth pre-apply or QR scan for a general public participant (without Alumni/Tracer record).
     *
     * @return array{app: JobFairApplication, lamaran: null, is_walk_in: bool}
     */
    private function recordBoothEntryForParticipant(
        JobFairCompany $company,
        JobFairParticipant $participant,
        string $source = 'booth_scan',
        ?string $customPosisi = null,
        ?string $customCatatan = null
    ): array {
        if ($participant->alumni_id && $participant->alumni) {
            return $this->recordBoothEntry($company, $participant->alumni, $source, $customPosisi, $customCatatan);
        }

        $company->loadMissing(['jobFair', 'perusahaan.user']);

        return $this->finalizeBoothEntry($company, $participant, null, $source, $customPosisi, $customCatatan);
    }

    private function finalizeBoothEntry(
        JobFairCompany $company,
        JobFairParticipant $participant,
        ?Alumni $alumni,
        string $source,
        ?string $customPosisi,
        ?string $customCatatan
    ): array {
        // Presensi check-in acara hanya dicatat oleh panitia di gerbang BKK; di stan langsung catat lamaran/antrean.
        $isWalkIn = $source !== 'pre_apply' && (bool) $company->butuh_ruang_interview;
        $targetLamaranStatus = $isWalkIn ? 'wawancara' : 'dikirim';
        $lamaran = $alumni
            ? $this->syncBoothLamaran($company, $alumni, $targetLamaranStatus, $customCatatan)
            : null;

        $app = DB::transaction(function () use ($company, $participant, $alumni, $lamaran, $source, $isWalkIn, $customPosisi, $customCatatan) {
            // Kunci baris stan sesaat selama penetapan nomor antrean agar tidak pernah bentrok saat ramai
            JobFairCompany::whereKey($company->id)->lockForUpdate()->first();

            $entry = $alumni
                ? JobFairApplication::firstOrNew(['job_fair_company_id' => $company->id, 'alumni_id' => $alumni->id])
                : JobFairApplication::firstOrNew(['job_fair_company_id' => $company->id, 'job_fair_participant_id' => $participant->id]);

            if (! $entry->exists) {
                $entry->job_fair_id = $company->job_fair_id;
                $entry->alumni_id = $alumni?->id;
                $entry->job_fair_participant_id = $participant->id;
                $entry->posisi_dilamar = trim((string) $customPosisi) ?: $company->posisi_dibuka;
                $entry->catatan = $customCatatan;
                $entry->nomor_antrean = (int) JobFairApplication::where('job_fair_company_id', $company->id)->max('nomor_antrean') + 1;
            } else {
                if (! $entry->job_fair_participant_id) {
                    $entry->job_fair_participant_id = $participant->id;
                }
                if (! $entry->nomor_antrean) {
                    $entry->nomor_antrean = (int) JobFairApplication::where('job_fair_company_id', $company->id)->max('nomor_antrean') + 1;
                }
            }

            $entry->lamaran_id = $lamaran?->id;

            if ($source === 'pre_apply') {
                if (! $entry->exists) {
                    $entry->status = 'menunggu';
                }
            } elseif ($isWalkIn) {
                if (! in_array($entry->status, ['sedang_interview', 'selesai'], true)) {
                    $entry->status = 'antre_interview';
                }
                $entry->scanned_at = $entry->scanned_at ?? now();
            } else {
                if (! in_array($entry->status, ['antre_interview', 'sedang_interview', 'selesai'], true)) {
                    $entry->status = 'menunggu';
                }
                $entry->scanned_at = $entry->scanned_at ?? now();
            }

            $entry->save();

            return $entry;
        });

        $this->forgetBoothQueueCache($company->id);

        $companyName = $company->perusahaan?->nama_perusahaan ?? 'Perusahaan Mitra';
        $pelamarName = $participant->nama_peserta;
        $kategoriSuffix = $participant->is_umum ? ' [Umum]' : '';

        if ($company->perusahaan?->user) {
            $company->perusahaan->user->notify(new BkkNotification(
                $source === 'pre_apply' ? 'Pre-Apply CV Stan Job Fair' : 'Pelamar Baru Scan Stan Job Fair',
                "{$pelamarName}{$kategoriSuffix} melamar di stan {$company->jobFair->nama} (Antrean #{$app->nomor_antrean}).",
                route('perusahaan.jobfair.stan', $company->jobFair),
                'jobfair'
            ));
        }

        if ($alumni?->user && $source !== 'pre_apply') {
            if ($isWalkIn) {
                $ruang = $company->ruang_interview ? " ({$company->ruang_interview})" : '';
                $alumni->user->notify(new BkkNotification(
                    'Antrean Walk-In Interview Aktif',
                    "Lamaran Anda ke {$companyName} tercatat dan Anda masuk antrean Walk-In Interview #{$app->nomor_antrean}{$ruang}.",
                    route('alumni.walk-in-interview'),
                    'jobfair'
                ));
            } else {
                $alumni->user->notify(new BkkNotification(
                    'Lamaran Terkirim via Stan Job Fair',
                    "Lamaran Anda ke {$companyName} melalui stan {$company->jobFair->nama} berhasil dikirim. Menunggu seleksi berkas.",
                    route('alumni.lamaran'),
                    'info'
                ));
            }
        }

        ActivityLog::record(
            $source === 'pre_apply' ? 'jobfair_preapply' : 'jobfair_stan_scan',
            "{$pelamarName}{$kategoriSuffix} tercatat melamar di stan {$companyName} ({$company->jobFair->nama}).",
            $app
        );

        if ($isWalkIn) {
            $this->notifyUpcomingWalkInQueue($company);
        }

        return ['app' => $app, 'lamaran' => $lamaran, 'is_walk_in' => $isWalkIn];
    }

    /**
     * @return array{participant: JobFairParticipant, was_existing: bool}
     */
    private function createOrFindPublicParticipant(Request $request, JobFair $jobfair, bool $checkInNow = false): array
    {
        $data = $request->validate([
            'umum_nama' => ['required', 'string', 'max:150'],
            'umum_nik' => ['nullable', 'string', 'max:30'],
            'umum_phone' => ['required', 'string', 'max:30'],
            'umum_email' => ['nullable', 'email', 'max:150'],
            'umum_pendidikan' => ['required', 'string', 'max:100'],
            'umum_asal_sekolah' => ['nullable', 'string', 'max:150'],
            'umum_keahlian' => ['nullable', 'string', 'max:255'],
            'umum_cv' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $nik = trim((string) ($data['umum_nik'] ?? '')) ?: null;
        $phone = trim($data['umum_phone']);
        $normPhone = $this->normalizePhoneDigits($phone);

        $existing = JobFairParticipant::where('job_fair_id', $jobfair->id)
            ->where('tipe_peserta', 'umum')
            ->where(function ($q) use ($nik, $phone, $normPhone) {
                if ($nik) {
                    $q->where('umum_nik', $nik)->orWhere('umum_phone', $phone);
                } else {
                    $q->where('umum_phone', $phone);
                }
                if (strlen($normPhone) >= 6) {
                    $q->orWhere('umum_phone', 'like', '%'.substr($normPhone, -6));
                }
            })
            ->get()
            ->first(function (JobFairParticipant $p) use ($nik, $phone, $normPhone) {
                if (($nik && $p->umum_nik === $nik) || $p->umum_phone === $phone) {
                    return true;
                }

                return strlen($normPhone) >= 6 && $this->normalizePhoneDigits($p->umum_phone) === $normPhone;
            });

        $cvPath = $existing?->umum_cv_path;
        if ($request->hasFile('umum_cv')) {
            if ($cvPath && Storage::disk('local')->exists($cvPath)) {
                Storage::disk('local')->delete($cvPath);
            }
            $stored = $this->images->storeDocument($request->file('umum_cv'), 'jobfair-umum-cv', 'local', asyncPdf: true);
            $cvPath = $stored['path'];
        }

        if ($existing) {
            $existing->update([
                'umum_nama' => $data['umum_nama'],
                'umum_nik' => $nik ?? $existing->umum_nik,
                'umum_email' => $data['umum_email'] ?? $existing->umum_email,
                'umum_phone' => $phone,
                'umum_pendidikan' => $data['umum_pendidikan'],
                'umum_asal_sekolah' => $data['umum_asal_sekolah'] ?? $existing->umum_asal_sekolah,
                'umum_keahlian' => $data['umum_keahlian'] ?? $existing->umum_keahlian,
                'umum_cv_path' => $cvPath,
                'status' => $checkInNow ? 'hadir' : $existing->status,
                'checked_in_at' => $checkInNow ? ($existing->checked_in_at ?? now()) : $existing->checked_in_at,
                'checked_in_by' => $checkInNow ? ($existing->checked_in_by ?? Auth::id()) : $existing->checked_in_by,
            ]);

            return ['participant' => $existing->fresh(), 'was_existing' => true];
        }

        $participant = JobFairParticipant::create([
            'job_fair_id' => $jobfair->id,
            'alumni_id' => null,
            'tipe_peserta' => 'umum',
            'umum_nama' => $data['umum_nama'],
            'umum_nik' => $nik,
            'umum_email' => $data['umum_email'] ?? null,
            'umum_phone' => $phone,
            'umum_pendidikan' => $data['umum_pendidikan'],
            'umum_asal_sekolah' => $data['umum_asal_sekolah'] ?? null,
            'umum_keahlian' => $data['umum_keahlian'] ?? null,
            'umum_cv_path' => $cvPath,
            'token' => JobFairParticipant::generateToken(),
            'status' => $checkInNow ? 'hadir' : 'terdaftar',
            'registered_at' => now(),
            'checked_in_at' => $checkInNow ? now() : null,
            'checked_in_by' => $checkInNow ? Auth::id() : null,
        ]);

        ActivityLog::record('jobfair_daftar_umum', "Peserta umum mendaftar job fair ({$jobfair->nama}): {$participant->umum_nama}", $participant);

        return ['participant' => $participant, 'was_existing' => false];
    }

    private function normalizePhoneDigits(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === null || $digits === '') {
            return '';
        }
        if (str_starts_with($digits, '62')) {
            return '0'.substr($digits, 2);
        }

        return $digits;
    }

    private function resolveCompanyFromQr(string $rawInput, ?int $restrictJobFairId = null): ?JobFairCompany
    {
        $raw = trim($rawInput);
        if (preg_match('~stan=([A-Za-z0-9\-]+)~i', $raw, $m)) {
            $token = strtoupper($m[1]);
        } else {
            $token = strtoupper(preg_replace('/\s+/', '', $raw));
        }

        return JobFairCompany::with(['jobFair', 'perusahaan.user'])
            ->when($restrictJobFairId, fn ($q) => $q->where('job_fair_id', $restrictJobFairId))
            ->whereHas('jobFair', fn ($q) => $q->where('status', 'dibuka'))
            ->where('status', '!=', 'batal')
            ->where(function ($q) use ($token, $raw) {
                $q->where('qr_token', $token)
                  ->orWhereRaw('UPPER(COALESCE(booth_kode, "")) = ?', [strtoupper(trim($raw))]);
            })
            ->first();
    }

    private function enrichWalkInQueueStats(Collection $applications): Collection
    {
        $snapshots = [];

        return $applications->map(function (JobFairApplication $app) use (&$snapshots) {
            $companyId = (int) $app->job_fair_company_id;
            $snap = $snapshots[$companyId] ??= $this->getBoothQueueSnapshot($companyId);

            $currentServingNo = $snap['current_serving_no'];
            $interviewingCount = $currentServingNo ? 1 : 0;
            $aheadCount = 0;

            if ($app->status === 'antre_interview') {
                $posIndex = $snap['waiting_positions'][$app->id] ?? null;
                if ($posIndex !== null) {
                    $aheadCount = $posIndex + $interviewingCount;
                } else {
                    $aheadCount = $interviewingCount;
                }
            }

            $app->setAttribute('current_serving_no', $currentServingNo);
            $app->setAttribute('ahead_count', $aheadCount);
            $app->setAttribute('total_active_queue', $snap['total_active_queue']);

            return $app;
        });
    }

    /**
     * Ambil snapshot antrean stan dari cache (maks 10 detik) agar polling ratusan peserta sangat ringan.
     *
     * @return array{current_serving_no: ?int, waiting_positions: array<int, int>, total_active_queue: int}
     */
    private function getBoothQueueSnapshot(int $companyId): array
    {
        return Cache::remember("jobfair:booth_queue:{$companyId}", 4, function () use ($companyId) {
            $currentServing = JobFairApplication::where('job_fair_company_id', $companyId)
                ->where('status', 'sedang_interview')
                ->orderBy('nomor_antrean')
                ->value('nomor_antrean');

            $waitingIds = JobFairApplication::where('job_fair_company_id', $companyId)
                ->where('status', 'antre_interview')
                ->orderByRaw('COALESCE(nomor_antrean, 999999) ASC')
                ->orderBy('id')
                ->pluck('id')
                ->values()
                ->all();

            return [
                'current_serving_no' => $currentServing ? (int) $currentServing : null,
                'waiting_positions' => array_flip($waitingIds),
                'total_active_queue' => count($waitingIds) + ($currentServing ? 1 : 0),
            ];
        });
    }

    private function forgetBoothQueueCache(int $companyId): void
    {
        Cache::forget("jobfair:booth_queue:{$companyId}");
    }

    private function formatWalkInQueuePayload(Collection $applications): array
    {
        return [
            'has_live_queue' => $applications->whereIn('status', ['antre_interview', 'sedang_interview'])->isNotEmpty(),
            'items' => $applications->map(function (JobFairApplication $app) {
                $ahead = (int) ($app->ahead_count ?? 0);
                $isNow = $app->status === 'sedang_interview';
                $isSoon = $app->status === 'antre_interview' && $ahead <= 3;

                $comp = $app->company;
                $metaSig = md5(
                    ($comp?->butuh_ruang_interview ? '1' : '0')
                    .'|'.($comp?->ruang_interview ?? '')
                    .'|'.($comp?->booth_kode ?? '')
                    .'|'.($app->catatan ?? '')
                    .'|'.($app->rekomendasi_hasil ?? '')
                );

                return [
                    'id' => $app->id,
                    'status' => $app->status,
                    'status_label' => $app->status_label,
                    'nomor_antrean' => $app->nomor_antrean,
                    'current_serving_no' => $app->current_serving_no,
                    'ahead_count' => $ahead,
                    'is_now' => $isNow,
                    'is_soon' => $isSoon,
                    'meta_sig' => $metaSig,
                ];
            })->values()->all(),
        ];
    }

    private function servePublicCvFile(JobFairParticipant $participant, bool $inline = false)
    {
        abort_unless($participant->umum_cv_path && Storage::disk('local')->exists($participant->umum_cv_path), 404, 'Berkas CV tidak tersedia.');
        $safeName = preg_replace('/[^A-Za-z0-9\-]/', '-', Str::ascii($participant->nama_peserta ?: 'Pelamar-Umum'));
        $ext = strtolower(pathinfo($participant->umum_cv_path, PATHINFO_EXTENSION) ?: 'pdf');

        if ($inline) {
            return Storage::disk('local')->response($participant->umum_cv_path, "CV-{$safeName}.{$ext}");
        }

        return Storage::disk('local')->download($participant->umum_cv_path, "CV-{$safeName}.{$ext}");
    }

    private function syncBoothLamaran(
        JobFairCompany $company,
        Alumni $alumni,
        string $targetStatus = 'dikirim',
        ?string $catatan = null
    ): Lamaran {
        $company->loadMissing(['jobFair', 'perusahaan']);
        $lowonganId = $company->lowongan_id;

        if (! $lowonganId) {
            $judulJobFair = trim((string) ($company->posisi_dibuka ?: 'Rekrutmen Job Fair'))
                .' (Job Fair '.$company->jobFair?->nama.')';

            $lowongan = Lowongan::create([
                'perusahaan_id' => $company->perusahaan_id,
                'dibuat_oleh' => $company->perusahaan?->user_id ?? Auth::id(),
                'judul' => Str::limit($judulJobFair, 240),
                'deskripsi' => 'Lowongan rekrutmen stan perusahaan pada agenda '.$company->jobFair?->nama.'.',
                'lokasi' => $company->jobFair?->lokasi ?: $company->perusahaan?->kota,
                'tipe' => 'fulltime',
                'status' => 'aktif',
                'sumber' => 'perusahaan',
                'is_job_fair_bridge' => true,
            ]);
            $lowonganId = $lowongan->id;
            $company->update(['lowongan_id' => $lowonganId]);
        }

        $alumni->loadMissing(['user', 'jurusan', 'sertifikats']);
        $cvSnapshot = [
            'nama' => $alumni->user?->name,
            'email' => $alumni->user?->email,
            'phone' => $alumni->user?->phone,
            'jurusan' => $alumni->jurusan?->nama,
            'tahun_lulus' => $alumni->tahun_lulus,
            'keahlian' => $alumni->keahlian ?? [],
            'sertifikats' => $alumni->sertifikats->map(fn ($s) => [
                'id' => $s->id,
                'nama' => $s->nama,
                'penerbit' => $s->penerbit,
                'tahun' => $s->tahun,
                'nomor' => $s->nomor,
            ])->values()->all(),
            'disimpan_pada' => now()->toIso8601String(),
        ];

        $lamaran = Lamaran::firstOrCreate(
            ['lowongan_id' => $lowonganId, 'alumni_id' => $alumni->id],
            ['status' => $targetStatus, 'cv_snapshot' => $cvSnapshot, 'catatan' => $catatan]
        );

        if (! $lamaran->wasRecentlyCreated && ! in_array($lamaran->status, ['diterima', 'ditolak'], true)) {
            $lamaran->status = $targetStatus;
            if ($catatan) {
                $lamaran->catatan = $catatan;
            }
            $lamaran->save();
        }

        return $lamaran;
    }

    private function syncBoothLamaranStatus(JobFairApplication $application, string $newStatus): void
    {
        if ($application->is_umum) {
            return;
        }

        if (! $application->lamaran_id && $application->company && $application->alumni) {
            $lamaran = $this->syncBoothLamaran($application->company, $application->alumni, $newStatus);
            $application->update(['lamaran_id' => $lamaran->id]);
            return;
        }

        $lamaran = $application->lamaran;
        if ($lamaran && ! in_array($lamaran->status, ['diterima', 'ditolak'], true)) {
            $lamaran->update(['status' => $newStatus]);
        }
    }

    /**
     * Send ready notification once when a waiting candidate has <= 3 people ahead in Walk-In queue.
     */
    private function notifyUpcomingWalkInQueue(JobFairCompany $company): void
    {
        $company->loadMissing(['perusahaan', 'jobFair']);
        $interviewingCount = JobFairApplication::where('job_fair_company_id', $company->id)
            ->where('status', 'sedang_interview')
            ->count();

        $waitingApps = JobFairApplication::with('alumni.user')
            ->where('job_fair_company_id', $company->id)
            ->where('status', 'antre_interview')
            ->orderByRaw('COALESCE(nomor_antrean, 999999) ASC')
            ->orderBy('id')
            ->get();

        $companyName = $company->perusahaan?->nama_perusahaan ?? 'Perusahaan Mitra';
        $ruang = $company->ruang_interview ?: $company->booth_kode;

        foreach ($waitingApps as $idx => $waitApp) {
            $ahead = $idx + $interviewingCount;
            if ($ahead <= 3 && ! $waitApp->notified_ready_at) {
                $waitApp->update(['notified_ready_at' => now()]);
                if ($waitApp->alumni?->user) {
                    $roomText = $ruang ? " ({$ruang})" : '';
                    $detail = $ahead === 0
                        ? "Anda adalah giliran berikutnya! Segera bersiap{$roomText}."
                        : "tinggal {$ahead} peserta lagi sebelum giliran Anda{$roomText}.";

                    $waitApp->alumni->user->notify(new BkkNotification(
                        'Giliran Walk-In Interview Segera Tiba',
                        "Segera bersiap! Antrean Anda (#{$waitApp->nomor_antrean}) di {$companyName} {$detail}",
                        route('alumni.walk-in-interview'),
                        'warning'
                    ));
                }
            }
        }
    }

    private function validateData(Request $r): array
    {
        $data = $r->validate([
            'nama' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'panitia' => ['nullable', 'string', 'max:2000'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'status' => ['required', 'in:draft,dibuka,ditutup,selesai'],
            'terbuka_untuk_umum' => ['nullable', 'boolean'],
            'target_angkatan_mode' => ['nullable', 'in:semua,lulusan_baru,tertentu'],
            'target_tahun_lulus_input' => ['nullable', 'string', 'max:255'],
            'izinkan_kelas_12' => ['nullable', 'boolean'],
        ]);

        $mode = $data['target_angkatan_mode'] ?? 'semua';
        $years = [];
        if ($mode === 'tertentu' && ! empty($data['target_tahun_lulus_input'])) {
            preg_match_all('/\b(19\d{2}|20\d{2}|21\d{2})\b/', (string) $data['target_tahun_lulus_input'], $matches);
            $years = array_values(array_unique(array_map('intval', $matches[1] ?? [])));
            sort($years);
        }

        $izinkanKelas12 = $mode === 'tertentu'
            ? $r->boolean('izinkan_kelas_12')
            : true;

        if ($mode === 'tertentu' && empty($years) && ! $izinkanKelas12) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'target_tahun_lulus_input' => 'Isi minimal satu tahun lulus (misal 2025, 2026) atau centang sertakan Siswa Kelas 12.',
            ]);
        }

        unset($data['target_tahun_lulus_input']);
        $data['terbuka_untuk_umum'] = $r->boolean('terbuka_untuk_umum');
        $data['target_angkatan_mode'] = $mode;
        $data['target_tahun_lulus'] = $mode === 'tertentu' ? $years : null;
        $data['izinkan_kelas_12'] = $izinkanKelas12;

        return $data;
    }
}
