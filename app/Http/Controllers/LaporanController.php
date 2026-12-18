<?php

namespace App\Http\Controllers;

use App\Models\Alumni;
use App\Models\EmployerEvaluation;
use App\Models\Jurusan;
use App\Models\Lowongan;
use App\Models\Penempatan;
use App\Models\Perusahaan;
use App\Models\Pkl;
use App\Models\TracerPeriod;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    private function authorizeView(): void
    {
        abort_unless(Auth::user() && Auth::user()->hasAnyRole(['admin','staff_bkk','kepala_sekolah','guru_kaprog']), 403);
    }
    private function authorizeManage(): void
    {
        abort_unless(Auth::user() && Auth::user()->hasAnyRole(['admin','staff_bkk']), 403);
    }

    public function index()
    {
        $this->authorizeView();
        $user = Auth::user();
        $kaprogJurusanId = ($user && $user->hasRole('guru_kaprog') && ! $user->hasAnyRole(['admin', 'staff_bkk', 'kepala_sekolah']))
            ? $user->jurusan_id
            : null;

        $alumniQ = Alumni::query()->when($kaprogJurusanId, fn ($q) => $q->where('jurusan_id', $kaprogJurusanId));

        $statusCounts = (clone $alumniQ)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $jurusanStats = Jurusan::withCount('alumni')
            ->when($kaprogJurusanId, fn ($q) => $q->where('id', $kaprogJurusanId))
            ->orderBy('nama')
            ->get();
        $tracers = TracerPeriod::withCount(['invitations', 'invitations as filled_count' => fn ($q) => $q->whereNotNull('filled_at')])
            ->latest()
            ->get();
        $totalAlumni = (int) $statusCounts->sum();
        $totalBekerja = (int) ($statusCounts['bekerja'] ?? 0);
        $totalKuliah = (int) ($statusCounts['kuliah'] ?? 0);
        $totalWirausaha = (int) ($statusCounts['wirausaha'] ?? 0);
        $totalBelum = (int) ($statusCounts['belum_bekerja'] ?? 0);
        $lowonganAktif = Lowongan::aktif()->count();
        $penempatan = Penempatan::when($kaprogJurusanId, fn ($q) => $q->whereHas('alumni', fn ($a) => $a->where('jurusan_id', $kaprogJurusanId)))->count();

        $kesesuaianCounts = \App\Models\TracerResponse::whereHas('question', fn ($q) => $q->where('pertanyaan', 'like', '%Kesesuaian%'))
            ->whereNotNull('jawaban')
            ->selectRaw('jawaban, count(*) as total')
            ->groupBy('jawaban')
            ->pluck('total', 'jawaban');

        $waitValues = \App\Models\TracerResponse::whereHas('question', fn ($q) => $q->where('pertanyaan', 'like', '%waktu tunggu%'))
            ->whereNotNull('jawaban')
            ->pluck('jawaban')
            ->filter(fn ($v) => is_numeric($v) && (float) $v >= 0)
            ->map(fn ($v) => (float) $v);

        $masaTungguAvg = $waitValues->isNotEmpty() ? round($waitValues->avg(), 1) : null;
        $masaTungguBuckets = [
            '<= 3 bulan' => $waitValues->filter(fn ($v) => $v <= 3)->count(),
            '4 - 6 bulan' => $waitValues->filter(fn ($v) => $v > 3 && $v <= 6)->count(),
            '> 6 bulan' => $waitValues->filter(fn ($v) => $v > 6)->count(),
        ];

        $format = request()->query('format', 'sekolah');
        $dinasRekap = $this->buildDinasRekap($kaprogJurusanId);
        $pklRecruit = $this->buildPklRecruitmentReport($kaprogJurusanId);
        $employerEval = $this->buildEmployerEvalSummary($kaprogJurusanId);

        return view('admin.laporan.index', compact(
            'statusCounts', 'jurusanStats', 'tracers', 'totalAlumni', 'totalBekerja',
            'totalKuliah', 'totalWirausaha', 'totalBelum', 'lowonganAktif', 'penempatan',
            'kesesuaianCounts', 'masaTungguAvg', 'masaTungguBuckets', 'kaprogJurusanId',
            'format', 'dinasRekap', 'pklRecruit', 'employerEval'
        ));
    }

    public function exportPdf(Request $request)
    {
        $this->authorizeView();
        $user = Auth::user();
        $kaprogJurusanId = ($user && $user->hasRole('guru_kaprog') && ! $user->hasAnyRole(['admin', 'staff_bkk', 'kepala_sekolah']))
            ? $user->jurusan_id
            : null;

        $alumniQ = Alumni::query()->when($kaprogJurusanId, fn ($q) => $q->where('jurusan_id', $kaprogJurusanId));
        $totalAlumni = (clone $alumniQ)->count();
        $totalBekerja = (clone $alumniQ)->where('status', 'bekerja')->count();
        $totalKuliah = (clone $alumniQ)->where('status', 'kuliah')->count();
        $totalWirausaha = (clone $alumniQ)->where('status', 'wirausaha')->count();
        $totalBelum = (clone $alumniQ)->where('status', 'belum_bekerja')->count();
        $penempatan = Penempatan::when($kaprogJurusanId, fn ($q) => $q->whereHas('alumni', fn ($a) => $a->where('jurusan_id', $kaprogJurusanId)))->count();

        $format = $request->query('format', 'sekolah');
        $dinasRekap = $this->buildDinasRekap($kaprogJurusanId);
        $pklRecruit = $this->buildPklRecruitmentReport($kaprogJurusanId);
        $employerEval = $this->buildEmployerEvalSummary($kaprogJurusanId);
        $tracers = TracerPeriod::withCount(['invitations', 'invitations as filled_count' => fn ($q) => $q->whereNotNull('filled_at')])->latest()->get();

        $pdf = Pdf::loadView('admin.laporan.pdf', compact(
            'format', 'totalAlumni', 'totalBekerja', 'totalKuliah', 'totalWirausaha', 'totalBelum',
            'penempatan', 'dinasRekap', 'pklRecruit', 'employerEval', 'tracers'
        ))->setPaper('a4', 'portrait');

        return $pdf->download("laporan-bkk-{$format}-".now()->format('Ymd').'.pdf');
    }

    private function buildPklRecruitmentReport(?int $kaprogJurusanId): array
    {
        $pkls = Pkl::select(['id', 'jurusan_id', 'perusahaan_id', 'nis', 'nama_siswa', 'nama_perusahaan'])
            ->with(['jurusan:id,kode', 'perusahaan:id,nama_perusahaan'])
            ->when($kaprogJurusanId, fn ($q) => $q->where('jurusan_id', $kaprogJurusanId))
            ->latest('id')
            ->get();

        $pklNisList = $pkls->pluck('nis')
            ->map(fn ($nis) => trim((string) $nis))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $byNis = [];
        if (! empty($pklNisList)) {
            $penempatans = Penempatan::select(['id', 'alumni_id', 'perusahaan_id', 'nama_perusahaan', 'posisi'])
                ->with(['alumni:id,nis', 'perusahaan:id,nama_perusahaan'])
                ->whereHas('alumni', fn ($a) => $a->whereIn('nis', $pklNisList))
                ->get();

            foreach ($penempatans as $p) {
                if ($p->alumni?->nis) {
                    $byNis[trim($p->alumni->nis)] = $p;
                }
            }
        }

        $matchedSameCompany = collect();
        $matchedOtherCompany = collect();
        foreach ($pkls as $pkl) {
            $nis = trim((string) $pkl->nis);
            $pen = $nis !== '' ? ($byNis[$nis] ?? null) : null;
            if (! $pen) {
                continue;
            }
            $pklComp = mb_strtolower(trim($pkl->perusahaan?->nama_perusahaan ?: $pkl->nama_perusahaan));
            $penComp = mb_strtolower(trim($pen->nama_perusahaan ?: ($pen->perusahaan?->nama_perusahaan ?? '')));
            $sameCompany = ($pkl->perusahaan_id && $pen->perusahaan_id && $pkl->perusahaan_id === $pen->perusahaan_id)
                || ($pklComp !== '' && $penComp !== '' && (str_contains($penComp, $pklComp) || str_contains($pklComp, $penComp)));

            $row = [
                'nama_siswa' => $pkl->nama_siswa,
                'nis' => $pkl->nis,
                'jurusan' => $pkl->jurusan?->kode ?? '-',
                'perusahaan_pkl' => $pkl->perusahaan?->nama_perusahaan ?: $pkl->nama_perusahaan,
                'perusahaan_kerja' => $pen->nama_perusahaan ?: ($pen->perusahaan?->nama_perusahaan ?? '-'),
                'posisi' => $pen->posisi,
                'sama' => $sameCompany,
            ];
            if ($sameCompany) {
                $matchedSameCompany->push($row);
            } else {
                $matchedOtherCompany->push($row);
            }
        }

        return [
            'total_pkl' => $pkls->count(),
            'direkrut_tempat_pkl' => $matchedSameCompany->count(),
            'bekerja_tempat_lain' => $matchedOtherCompany->count(),
            'rate_pct' => $pkls->count() > 0 ? round(($matchedSameCompany->count() / $pkls->count()) * 100, 1) : 0,
            'rows' => $matchedSameCompany->merge($matchedOtherCompany)->take(15),
        ];
    }

    private function buildEmployerEvalSummary(?int $kaprogJurusanId): array
    {
        $q = EmployerEvaluation::with(['perusahaan', 'jurusan'])
            ->when($kaprogJurusanId, fn ($q) => $q->where('jurusan_id', $kaprogJurusanId));

        $all = $q->latest()->get();
        $count = $all->count();

        return [
            'count' => $count,
            'avg_sikap' => $count ? round($all->avg('sikap_kerja'), 2) : 0,
            'avg_kompetensi' => $count ? round($all->avg('kompetensi_teknis'), 2) : 0,
            'avg_komunikasi' => $count ? round($all->avg('komunikasi'), 2) : 0,
            'avg_disiplin' => $count ? round($all->avg('disiplin'), 2) : 0,
            'avg_kepuasan' => $count ? round($all->avg('kepuasan_umum'), 2) : 0,
            'rekrut_lagi_pct' => $count ? round(($all->where('rekrut_lagi', true)->count() / $count) * 100, 1) : 0,
            'items' => $all->take(10),
        ];
    }

    public function exportDinasRekap(): StreamedResponse
    {
        $this->authorizeView();
        $user = Auth::user();
        $kaprogJurusanId = ($user && $user->hasRole('guru_kaprog') && ! $user->hasAnyRole(['admin', 'staff_bkk', 'kepala_sekolah']))
            ? $user->jurusan_id
            : null;
        $rekap = $this->buildDinasRekap($kaprogJurusanId);
        $filename = 'rekap-bmw-dinas-'.now()->format('Ymd').'.xls';

        return response()->streamDownload(function () use ($rekap) {
            echo "\xEF\xBB\xBF<html><head><meta charset='UTF-8'></head><body>";
            echo '<h3>REKAPITULASI KETERSERAPAN LULUSAN SMK (BMW - FORMAT DINAS PENDIDIKAN)</h3>';
            echo '<p><strong>Sekolah:</strong> '.e(config('school.name')).' | <strong>Tahun Ajaran:</strong> '.e(config('school.tahun_ajaran')).'</p>';
            echo "<table border='1'><thead><tr>";
            foreach (['Kode', 'Program Keahlian', 'Total Lulusan', 'Bekerja (B)', 'Kuliah / Melanjutkan (M)', 'Wirausaha (W)', 'Total Terserap (B+M+W)', '% Terserap', 'Belum Bekerja', 'Lainnya'] as $h) {
                echo '<th>'.e($h).'</th>';
            }
            echo '</tr></thead><tbody>';
            foreach ($rekap as $row) {
                echo '<tr>';
                foreach ([
                    $row['kode'], $row['nama'], $row['total'], $row['bekerja'], $row['kuliah'],
                    $row['wirausaha'], $row['terserap'], $row['terserap_pct'].'%', $row['belum'], $row['lainnya'],
                ] as $c) {
                    echo '<td>'.e((string) $c).'</td>';
                }
                echo '</tr>';
            }
            echo '</tbody></table></body></html>';
        }, $filename, ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8']);
    }

    private function buildDinasRekap(?int $kaprogJurusanId): array
    {
        $jurusans = Jurusan::when($kaprogJurusanId, fn ($q) => $q->where('id', $kaprogJurusanId))
            ->orderBy('nama')
            ->get();

        $rows = [];
        foreach ($jurusans as $j) {
            $base = Alumni::where('jurusan_id', $j->id);
            $total = (clone $base)->count();
            $b = (clone $base)->where('status', 'bekerja')->count();
            $m = (clone $base)->where('status', 'kuliah')->count();
            $w = (clone $base)->where('status', 'wirausaha')->count();
            $belum = (clone $base)->where('status', 'belum_bekerja')->count();
            $lain = max(0, $total - ($b + $m + $w + $belum));
            $terserap = $b + $m + $w;
            $rows[] = [
                'kode' => $j->kode,
                'nama' => $j->nama,
                'total' => $total,
                'bekerja' => $b,
                'kuliah' => $m,
                'wirausaha' => $w,
                'terserap' => $terserap,
                'terserap_pct' => $total ? round(($terserap / $total) * 100, 1) : 0,
                'belum' => $belum,
                'lainnya' => $lain,
            ];
        }

        return $rows;
    }

    public function exportPenempatan(Request $request): StreamedResponse
    {
        $this->authorizeView();
        $base = 'penempatan-'.now()->format('Ymd-His');
        if ($request->query('format') === 'xls') {
            return response()->streamDownload(function () {
                echo "\xEF\xBB\xBF<html><head><meta charset='UTF-8'></head><body><table border='1'><thead><tr>";
                foreach (['Nama Alumni', 'NISN', 'Jurusan', 'Tahun Lulus', 'Perusahaan', 'Posisi', 'Tanggal Mulai', 'Sumber', 'Catatan'] as $h) {
                    echo '<th>'.e($h).'</th>';
                }
                echo '</tr></thead><tbody>';
                Penempatan::with(['alumni.user', 'alumni.jurusan', 'perusahaan'])->latest()->chunk(200, function ($rows) {
                    foreach ($rows as $p) {
                        echo '<tr>';
                        foreach ([
                            $p->alumni->user->name ?? '', $p->alumni->nisn ?? '', $p->alumni->jurusan->nama ?? '',
                            $p->alumni->tahun_lulus ?? '', $p->nama_perusahaan ?: ($p->perusahaan->nama_perusahaan ?? ''),
                            $p->posisi, optional($p->tanggal_mulai)->format('Y-m-d') ?? '', $p->sumber ?? '', $p->catatan ?? '',
                        ] as $c) {
                            echo '<td>'.e($c).'</td>';
                        }
                        echo '</tr>';
                    }
                });
                echo '</tbody></table></body></html>';
            }, "{$base}.xls", ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8']);
        }

        $filename = "{$base}.csv";
        $headers = ['Content-Type'=>'text/csv; charset=UTF-8','Content-Disposition'=>"attachment; filename=\"$filename\""];
        return response()->stream(function(){
            $out=fopen('php://output','w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out,['nama_alumni','nisn','jurusan','tahun_lulus','perusahaan','posisi','tanggal_mulai','sumber','catatan']);
            Penempatan::with(['alumni.user','alumni.jurusan','perusahaan'])->latest()->chunk(200,function($rows) use ($out){
                foreach($rows as $p){
                    fputcsv($out,[
                        $p->alumni->user->name ?? '', $p->alumni->nisn ?? '', $p->alumni->jurusan->nama ?? '', $p->alumni->tahun_lulus ?? '',
                        $p->nama_perusahaan ?: ($p->perusahaan->nama_perusahaan ?? ''), $p->posisi, optional($p->tanggal_mulai)->format('Y-m-d'), $p->sumber, $p->catatan,
                    ]);
                }
            });
            fclose($out);
        },200,$headers);
    }

    public function penempatanIndex()
    {
        $this->authorizeView();
        $penempatans = Penempatan::with(['alumni.user','alumni.jurusan','perusahaan'])->latest()->paginate(20);
        return view('admin.penempatan.index', compact('penempatans'));
    }

    public function penempatanCreate()
    {
        $this->authorizeManage();
        $alumnis = Alumni::with('user')->get()->sortBy('user.name');
        $perusahaans = Perusahaan::orderBy('nama_perusahaan')->get();
        return view('admin.penempatan.form', ['penempatan'=>new Penempatan(),'alumnis'=>$alumnis,'perusahaans'=>$perusahaans]);
    }

    public function penempatanStore(Request $r)
    {
        $this->authorizeManage();
        $data = $this->validatePenempatan($r);
        $p = Penempatan::create($data);
        $this->syncAlumni($p);
        return redirect()->route('admin.penempatan.index')->with('success','Penempatan dicatat.');
    }

    public function penempatanEdit(Penempatan $penempatan)
    {
        $this->authorizeManage();
        $alumnis = Alumni::with('user')->get()->sortBy('user.name');
        $perusahaans = Perusahaan::orderBy('nama_perusahaan')->get();
        return view('admin.penempatan.form', compact('penempatan','alumnis','perusahaans'));
    }

    public function penempatanUpdate(Request $r, Penempatan $penempatan)
    {
        $this->authorizeManage();
        $penempatan->update($this->validatePenempatan($r));
        $this->syncAlumni($penempatan->fresh());
        return redirect()->route('admin.penempatan.index')->with('success','Penempatan diperbarui.');
    }

    public function penempatanDestroy(Penempatan $penempatan)
    {
        $this->authorizeManage();
        $penempatan->delete();
        return back()->with('success','Penempatan dihapus.');
    }

    private function validatePenempatan(Request $r): array
    {
        $data = $r->validate([
            'alumni_id'=>['required','exists:alumnis,id'],
            'perusahaan_id'=>['nullable','exists:perusahaans,id'],
            'nama_perusahaan'=>['nullable','string','max:255'],
            'posisi'=>['required','string','max:255'],
            'tanggal_mulai'=>['nullable','date'],
            'sumber'=>['nullable','string','max:100'],
            'catatan'=>['nullable','string'],
        ]);
        if (empty($data['nama_perusahaan']) && !empty($data['perusahaan_id'])) {
            $per = Perusahaan::find($data['perusahaan_id']);
            $data['nama_perusahaan'] = $per?->nama_perusahaan;
        }
        return $data;
    }

    private function syncAlumni(Penempatan $p): void
    {
        $alumni = $p->alumni;
        if ($alumni) {
            $alumni->update([
                'status' => 'bekerja',
                'nama_perusahaan' => $p->nama_perusahaan ?: $alumni->nama_perusahaan,
                'posisi' => $p->posisi,
                'tanggal_mulai_kerja' => $p->tanggal_mulai,
            ]);
        }
    }
}
