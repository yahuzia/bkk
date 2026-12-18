<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Alumni;
use App\Models\EmployerEvaluation;
use App\Models\JobFairApplication;
use App\Models\JobFairCompany;
use App\Models\Jurusan;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\Penempatan;
use App\Models\PerusahaanMember;
use App\Models\Role;
use App\Models\User;
use App\Notifications\BkkNotification;
use App\Services\ImageService;
use App\Services\TalentMatcherService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PerusahaanController extends Controller
{
    public function editProfil()
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan, 404);
        abort_unless(Auth::user()->isPerusahaanAdmin(), 403, 'Peran Perekrut tidak dapat mengubah profil perusahaan.');

        return view('perusahaan.profil', compact('perusahaan'));
    }

    public function updateProfil(Request $request)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan, 404);
        abort_unless(Auth::user()->isPerusahaanAdmin(), 403, 'Peran Perekrut tidak dapat mengubah profil perusahaan.');

        $validated = $request->validate([
            'nama_perusahaan' => ['required', 'string', 'max:255'],
            'jenis_mitra' => ['nullable', 'in:perusahaan,lpk'],
            'nib' => ['nullable', 'string', 'max:50'],
            'nomor_izin_lpk' => ['nullable', 'string', 'max:120'],
            'bidang_usaha' => ['nullable', 'string', 'max:255'],
            'negara_tujuan' => ['nullable', 'string', 'max:150'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'kota' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'string', 'max:255'],
            'nama_pic' => ['required', 'string', 'max:255'],
            'jabatan_pic' => ['nullable', 'string', 'max:100'],
            'no_pic' => ['nullable', 'string', 'max:30'],
            'email_pic' => ['nullable', 'email', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        unset($validated['logo']);
        if ($request->boolean('remove_logo') && $perusahaan->logo_path) {
            Storage::disk('public')->delete($perusahaan->logo_path);
            $validated['logo_path'] = null;
        }
        if ($request->hasFile('logo')) {
            if ($perusahaan->logo_path) {
                Storage::disk('public')->delete($perusahaan->logo_path);
            }
            $validated['logo_path'] = app(ImageService::class)->storeAsWebp($request->file('logo'), 'company-logos', 'public', 400, 88)['path'];
        }

        $perusahaan->update($validated);

        return redirect()->route('perusahaan.dashboard')->with('success', 'Profil perusahaan berhasil diperbarui.');
    }

    public function talentPool(Request $request, TalentMatcherService $matcher)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan, 404);
        abort_unless($perusahaan->status_verifikasi === 'disetujui', 403, 'Talent pool hanya tersedia untuk perusahaan terverifikasi.');

        $activeLowongans = Lowongan::where('perusahaan_id', $perusahaan->id)
            ->aktif()
            ->latest()
            ->get(['id', 'judul', 'jurusan_id', 'kualifikasi', 'deskripsi', 'lokasi']);

        $isManualMode = $request->query('mode') === 'manual';
        $hasManualFilters = $request->anyFilled(['q', 'lowongan_id', 'jurusan_id', 'status', 'tahun_lulus', 'hanya_sertifikat']);

        $autoMatchedLatest = false;
        if ($request->filled('lowongan_id')) {
            $selectedLowongan = $activeLowongans->firstWhere('id', (int) $request->lowongan_id);
        } elseif (! $isManualMode && ! $hasManualFilters && $activeLowongans->isNotEmpty()) {
            $selectedLowongan = $activeLowongans->first();
            $autoMatchedLatest = true;
        } else {
            $selectedLowongan = null;
        }

        $matched = $matcher->match([
            'q' => $request->input('q'),
            'lowongan' => $selectedLowongan,
            'jurusan_id' => $request->input('jurusan_id'),
            'status' => $request->input('status'),
            'tahun_lulus' => $request->input('tahun_lulus'),
            'hanya_sertifikat' => $request->boolean('hanya_sertifikat'),
        ]);

        $perPage = 12;
        $page = Paginator::resolveCurrentPage() ?: 1;
        $alumnis = (new LengthAwarePaginator(
            $matched->forPage($page, $perPage)->values(),
            $matched->count(),
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath()]
        ))->withQueryString();

        $jurusans = Jurusan::where('is_active', true)->orderBy('nama')->get();

        return view('perusahaan.talent-pool', compact(
            'alumnis',
            'jurusans',
            'perusahaan',
            'activeLowongans',
            'selectedLowongan',
            'autoMatchedLatest'
        ));
    }

    public function talentPoolCv(Request $request, Alumni $alumni)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan && $perusahaan->status_verifikasi === 'disetujui', 403);

        $alumni->load(['user', 'jurusan', 'sertifikats']);
        $selectedSertifikats = $alumni->sertifikats;
        $template = $request->query('template') === 'deskriptif' ? 'deskriptif' : 'profesional';
        $activeLowongans = Lowongan::where('perusahaan_id', $perusahaan->id)->aktif()->latest()->get(['id', 'judul']);

        return view('perusahaan.talent-pool-cv', compact('alumni', 'selectedSertifikats', 'template', 'perusahaan', 'activeLowongans'));
    }

    public function talentPoolCvDownload(Request $request, Alumni $alumni)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan && $perusahaan->status_verifikasi === 'disetujui', 403);

        $alumni->load(['user', 'jurusan', 'sertifikats']);
        $selectedSertifikats = $alumni->sertifikats;
        $template = $request->query('template') === 'deskriptif' ? 'deskriptif' : 'profesional';
        $safeName = preg_replace('/[^A-Za-z0-9\-]/', '-', Str::ascii($alumni->user->name ?? 'Alumni'));

        return Pdf::loadView('alumni.cv-pdf', compact('alumni', 'selectedSertifikats', 'template'))
            ->setPaper('a4', 'portrait')
            ->download("CV-{$safeName}-{$template}.pdf");
    }

    public function talentPoolInvite(Request $request, Alumni $alumni)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan && $perusahaan->status_verifikasi === 'disetujui', 403);

        $data = $request->validate([
            'lowongan_id' => ['nullable', 'integer'],
            'posisi_tawaran' => ['required_without:lowongan_id', 'nullable', 'string', 'max:150'],
            'pesan' => ['nullable', 'string', 'max:500'],
        ]);

        $lowongan = null;
        if (! empty($data['lowongan_id'])) {
            $lowongan = Lowongan::where('perusahaan_id', $perusahaan->id)
                ->where('id', $data['lowongan_id'])
                ->firstOrFail();
        }

        $alumni->load('user');
        $posisiLabel = $lowongan ? $lowongan->judul : ($data['posisi_tawaran'] ?? 'Posisi Industri');
        if ($alumni->user) {
            $note = ! empty($data['pesan']) ? ' Pesan HRD: '.$data['pesan'] : '';
            $targetUrl = $lowongan ? route('lowongan.show', $lowongan) : route('alumni.dashboard');
            $title = $lowongan ? 'Undangan Melamar dari Mitra Industri' : 'Tawaran Kerja / Interview Langsung';
            $alumni->user->notify(new BkkNotification(
                $title,
                "{$perusahaan->nama_perusahaan} mengundang Anda untuk posisi '{$posisiLabel}'.{$note}",
                $targetUrl,
                'info'
            ));
        }

        ActivityLog::record('undang_talent_pool', "{$perusahaan->nama_perusahaan} mengundang ".($alumni->user->name ?? 'alumni')." untuk posisi {$posisiLabel}.", $alumni);

        return back()->with('success', 'Undangan / tawaran kerja berhasil dikirim ke '.($alumni->user->name ?? 'alumni').'.');
    }

    public function teamIndex()
    {
        $user = Auth::user();
        $perusahaan = $user->perusahaanTeamRole() === 'owner' ? $user->resolvePerusahaan() : null;
        abort_unless($perusahaan, 403, 'Hanya akun utama perusahaan yang dapat mengelola tim perekrut.');
        $members = PerusahaanMember::with('user')->where('perusahaan_id', $perusahaan->id)->latest()->get();

        return view('perusahaan.tim', compact('perusahaan', 'members'));
    }

    public function teamStore(Request $request)
    {
        $user = Auth::user();
        $perusahaan = $user->perusahaanTeamRole() === 'owner' ? $user->resolvePerusahaan() : null;
        abort_unless($perusahaan, 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8'],
            'peran' => ['required', 'in:admin_perusahaan,perekrut'],
        ]);

        $memberUser = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'is_active' => true,
            'data_consent' => true,
            'data_consent_at' => now(),
        ]);

        if ($role = Role::where('name', 'perusahaan')->first()) {
            $memberUser->roles()->attach($role->id);
        }

        PerusahaanMember::create([
            'perusahaan_id' => $perusahaan->id,
            'user_id' => $memberUser->id,
            'peran' => $data['peran'],
        ]);

        ActivityLog::record('tim_perusahaan_tambah', "Menambah akun tim {$memberUser->name} untuk {$perusahaan->nama_perusahaan}.", $perusahaan);

        return back()->with('success', "Akun tim {$memberUser->name} berhasil ditambahkan.");
    }

    public function teamUpdate(Request $request, PerusahaanMember $member)
    {
        $user = Auth::user();
        $perusahaan = $user->perusahaanTeamRole() === 'owner' ? $user->resolvePerusahaan() : null;
        abort_unless($perusahaan && $member->perusahaan_id === $perusahaan->id, 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'peran' => ['required', 'in:admin_perusahaan,perekrut'],
            'password' => ['nullable', 'string', 'min:8'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $member->update(['peran' => $data['peran']]);

        if ($member->user) {
            $userPayload = [
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'is_active' => $request->boolean('is_active', true),
            ];
            if (! empty($data['password'])) {
                $userPayload['password'] = Hash::make($data['password']);
            }
            $member->user->update($userPayload);
        }

        ActivityLog::record('tim_perusahaan_edit', 'Memperbarui akun tim ' . ($member->user?->name ?? $member->id), $perusahaan);

        return back()->with('success', 'Data anggota tim berhasil diperbarui.');
    }

    public function teamDestroy(PerusahaanMember $member)
    {
        $perusahaan = Auth::user()->perusahaan;
        abort_unless($perusahaan && $member->perusahaan_id === $perusahaan->id, 403);
        $memberUser = $member->user;
        $member->delete();
        if ($memberUser) {
            $prefix = 'deleted_' . $memberUser->id . '_' . now()->timestamp . '_';
            $memberUser->update([
                'email' => Str::limit($prefix . $memberUser->email, 250, ''),
                'is_active' => false,
            ]);
            $memberUser->delete();
        }

        return back()->with('success', 'Anggota tim dinonaktifkan dan dihapus dari perusahaan.');
    }

    public function accountEdit()
    {
        $user = Auth::user();
        $perusahaan = $user->resolvePerusahaan();
        abort_unless($perusahaan, 404);

        return view('perusahaan.akun', [
            'user' => $user,
            'perusahaan' => $perusahaan,
            'teamRole' => $user->perusahaanTeamRole(),
        ]);
    }

    public function accountUpdate(Request $request)
    {
        $user = Auth::user();
        $perusahaan = $user->resolvePerusahaan();
        abort_unless($perusahaan, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $payload = [
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
        ];
        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);

        return back()->with('success', 'Akun & password Anda berhasil diperbarui.');
    }

    public function evaluasiIndex()
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan, 404);
        abort_unless($perusahaan->status_verifikasi === 'disetujui', 403, 'Menu evaluasi tersedia setelah perusahaan terverifikasi.');

        $jurusans = Jurusan::orderBy('nama')->get();

        $placedIds = Penempatan::where('perusahaan_id', $perusahaan->id)->pluck('alumni_id');
        $hiredIds = Lamaran::whereHas('lowongan', fn ($q) => $q->where('perusahaan_id', $perusahaan->id))
            ->where('status', 'diterima')
            ->pluck('alumni_id');
        $candidateIds = $placedIds->merge($hiredIds)->unique()->filter();

        $knownAlumnis = Alumni::with(['user', 'jurusan'])
            ->whereIn('id', $candidateIds)
            ->get();

        $evaluations = EmployerEvaluation::with(['jurusan', 'alumni.user'])
            ->where('perusahaan_id', $perusahaan->id)
            ->latest()
            ->get();

        return view('perusahaan.evaluasi', compact('perusahaan', 'jurusans', 'knownAlumnis', 'evaluations'));
    }

    public function evaluasiStore(Request $request)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan && $perusahaan->status_verifikasi === 'disetujui', 403);

        $data = $request->validate([
            'alumni_id' => ['nullable', 'exists:alumnis,id'],
            'jurusan_id' => ['nullable', 'exists:jurusans,id'],
            'nama_lulusan' => ['required', 'string', 'max:255'],
            'tahun_lulus' => ['nullable', 'integer', 'min:1990', 'max:2100'],
            'sikap_kerja' => ['required', 'integer', 'min:1', 'max:5'],
            'kompetensi_teknis' => ['required', 'integer', 'min:1', 'max:5'],
            'komunikasi' => ['required', 'integer', 'min:1', 'max:5'],
            'disiplin' => ['required', 'integer', 'min:1', 'max:5'],
            'kepuasan_umum' => ['required', 'integer', 'min:1', 'max:5'],
            'kesesuaian_kurikulum' => ['required', 'in:sangat_sesuai,sesuai,cukup,kurang'],
            'rekrut_lagi' => ['nullable', 'boolean'],
            'saran_kurikulum' => ['nullable', 'string', 'max:2000'],
        ]);

        if (! empty($data['alumni_id'])) {
            $alu = Alumni::with('user')->find($data['alumni_id']);
            if ($alu) {
                $data['jurusan_id'] = ($data['jurusan_id'] ?? null) ?: $alu->jurusan_id;
                $data['tahun_lulus'] = ($data['tahun_lulus'] ?? null) ?: $alu->tahun_lulus;
            }
        }

        $eval = EmployerEvaluation::create([
            'perusahaan_id' => $perusahaan->id,
            'alumni_id' => $data['alumni_id'] ?? null,
            'jurusan_id' => $data['jurusan_id'] ?? null,
            'nama_lulusan' => trim($data['nama_lulusan']),
            'tahun_lulus' => $data['tahun_lulus'] ?? null,
            'sikap_kerja' => (int) $data['sikap_kerja'],
            'kompetensi_teknis' => (int) $data['kompetensi_teknis'],
            'komunikasi' => (int) $data['komunikasi'],
            'disiplin' => (int) $data['disiplin'],
            'kepuasan_umum' => (int) $data['kepuasan_umum'],
            'kesesuaian_kurikulum' => $data['kesesuaian_kurikulum'],
            'rekrut_lagi' => $request->boolean('rekrut_lagi'),
            'saran_kurikulum' => $data['saran_kurikulum'] ?? null,
        ]);

        User::whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'staff_bkk']))
            ->get()
            ->each(fn (User $u) => $u->notify(new BkkNotification(
                'Survei Kepuasan Pengguna Lulusan',
                "{$perusahaan->nama_perusahaan} mengirimkan evaluasi lulusan untuk {$eval->nama_lulusan} (Skor {$eval->rata_rata_skor}/5).",
                route('admin.laporan.index'),
                'evaluasi'
            )));

        ActivityLog::record('evaluasi_lulusan', "{$perusahaan->nama_perusahaan} mengisi evaluasi lulusan {$eval->nama_lulusan}.", $eval);

        return back()->with('success', 'Terima kasih! Evaluasi & survei kepuasan lulusan berhasil disimpan.');
    }

    public function laporanIndex(Request $request)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan, 404);

        $data = $this->buildRecruitmentReportData($request, $perusahaan);

        return view('perusahaan.laporan', $data);
    }

    public function laporanPdf(Request $request)
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan, 404);

        $data = $this->buildRecruitmentReportData($request, $perusahaan);

        $pdf = Pdf::loadView('perusahaan.laporan-pdf', $data)->setPaper('a4', 'landscape');

        return $pdf->download('laporan-rekrutmen-' . Str::slug($perusahaan->nama_perusahaan) . '-' . now()->format('Ymd') . '.pdf');
    }

    public function laporanExport(Request $request): StreamedResponse
    {
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan, 404);

        $data = $this->buildRecruitmentReportData($request, $perusahaan);
        $lamarans = $data['lamarans'];
        $columns = ['Lowongan', 'Pelamar', 'Jurusan', 'Tahun Lulus', 'Status Seleksi', 'Skor Wawancara', 'Hasil', 'Diproses Oleh', 'Tanggal Melamar', 'Catatan'];
        $base = 'laporan-rekrutmen-' . Str::slug($perusahaan->nama_perusahaan) . '-' . now()->format('Ymd');

        if ($request->query('format') === 'xls') {
            return response()->streamDownload(function () use ($perusahaan, $lamarans, $columns) {
                echo "\xEF\xBB\xBF<html><head><meta charset='UTF-8'></head><body>";
                echo '<h3>Laporan Rekrutmen: ' . e($perusahaan->nama_perusahaan) . '</h3>';
                echo '<table border="1"><thead><tr>';
                foreach ($columns as $c) {
                    echo '<th>' . e($c) . '</th>';
                }
                echo '</tr></thead><tbody>';
                foreach ($lamarans as $lam) {
                    echo '<tr>';
                    foreach ([
                        $lam->lowongan?->judul ?? '-',
                        $lam->alumni?->user?->name ?? '-',
                        $lam->alumni?->jurusan?->nama ?? '-',
                        $lam->alumni?->tahun_lulus ?? '-',
                        $lam->status_label,
                        $lam->skor_wawancara ?? '-',
                        $lam->rekomendasi_hasil ? ucfirst(str_replace('_', ' ', $lam->rekomendasi_hasil)) : '-',
                        $lam->processor?->name ?? '-',
                        optional($lam->created_at)->format('d/m/Y'),
                        $lam->catatan ?? '',
                    ] as $v) {
                        echo '<td>' . e((string) $v) . '</td>';
                    }
                    echo '</tr>';
                }
                echo '</tbody></table></body></html>';
            }, "{$base}.xls", ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8']);
        }

        return response()->streamDownload(function () use ($lamarans, $columns) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, $columns);
            foreach ($lamarans as $lam) {
                fputcsv($out, [
                    $lam->lowongan?->judul ?? '-',
                    $lam->alumni?->user?->name ?? '-',
                    $lam->alumni?->jurusan?->nama ?? '-',
                    $lam->alumni?->tahun_lulus ?? '-',
                    $lam->status_label,
                    $lam->skor_wawancara ?? '-',
                    $lam->rekomendasi_hasil ? ucfirst(str_replace('_', ' ', $lam->rekomendasi_hasil)) : '-',
                    $lam->processor?->name ?? '-',
                    optional($lam->created_at)->format('d/m/Y'),
                    $lam->catatan ?? '',
                ]);
            }
            fclose($out);
        }, "{$base}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function buildRecruitmentReportData(Request $request, \App\Models\Perusahaan $perusahaan): array
    {
        $lowongans = Lowongan::where('perusahaan_id', $perusahaan->id)
            ->latest()
            ->get(['id', 'judul', 'status', 'tipe', 'created_at']);

        $selectedLowonganId = $request->filled('lowongan_id') ? (int) $request->lowongan_id : null;
        $selectedStatus = $request->input('status');

        $lamaranQ = Lamaran::with(['lowongan:id,judul', 'alumni.user:id,name,email,phone', 'alumni.jurusan:id,kode,nama', 'processor:id,name'])
            ->whereHas('lowongan', fn ($q) => $q->where('perusahaan_id', $perusahaan->id))
            ->when($selectedLowonganId, fn ($q) => $q->where('lowongan_id', $selectedLowonganId))
            ->when($selectedStatus, fn ($q) => $q->where('status', $selectedStatus))
            ->latest();

        $lamarans = $lamaranQ->get();
        $stageCounts = $lamarans->countBy('status');

        $perLowonganStats = Lowongan::where('perusahaan_id', $perusahaan->id)
            ->withCount([
                'lamarans',
                'lamarans as proses_count' => fn ($q) => $q->whereIn('status', ['seleksi_berkas', 'tes', 'wawancara']),
                'lamarans as diterima_count' => fn ($q) => $q->where('status', 'diterima'),
                'lamarans as ditolak_count' => fn ($q) => $q->where('status', 'ditolak'),
            ])
            ->latest()
            ->get();

        $boothCompanies = JobFairCompany::with('jobFair:id,nama,tanggal_mulai')
            ->where('perusahaan_id', $perusahaan->id)
            ->latest()
            ->get();

        $walkInApps = JobFairApplication::with(['company.jobFair:id,nama', 'alumni.user:id,name', 'alumni.jurusan:id,kode', 'participant', 'interviewer:id,name'])
            ->whereIn('job_fair_company_id', $boothCompanies->pluck('id'))
            ->orderByRaw('COALESCE(skor_rata_rata, -1) DESC')
            ->latest()
            ->get();

        $walkInSummary = [
            'total' => $walkInApps->count(),
            'dinilai' => $walkInApps->whereNotNull('skor_rata_rata')->count(),
            'direkomendasikan' => $walkInApps->where('rekomendasi_hasil', 'direkomendasikan')->count(),
            'cadangan' => $walkInApps->where('rekomendasi_hasil', 'cadangan')->count(),
            'tidak_cocok' => $walkInApps->where('rekomendasi_hasil', 'tidak_cocok')->count(),
        ];

        return compact(
            'perusahaan',
            'lowongans',
            'lamarans',
            'stageCounts',
            'perLowonganStats',
            'walkInApps',
            'walkInSummary',
            'selectedLowonganId',
            'selectedStatus'
        );
    }
}
