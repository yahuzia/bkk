<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Alumni;
use App\Models\Jurusan;
use App\Models\TracerInvitation;
use App\Models\TracerPeriod;
use App\Models\TracerQuestion;
use App\Models\User;
use App\Notifications\BkkNotification;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TracerAdminController extends Controller
{
    private function authorizeManage(): void
    {
        abort_unless(Auth::user() && Auth::user()->hasAnyRole(['admin', 'staff_bkk']), 403);
    }

    private function authorizeView(): void
    {
        abort_unless(Auth::user() && Auth::user()->hasAnyRole(['admin', 'staff_bkk', 'kepala_sekolah', 'guru_kaprog']), 403);
    }

    public function index()
    {
        $this->authorizeView();
        $periods = TracerPeriod::withCount(['invitations', 'questions'])
            ->withCount(['invitations as filled_count' => fn ($q) => $q->whereNotNull('filled_at')])
            ->latest()->get();

        return view('admin.tracer.index', compact('periods'));
    }

    public function create()
    {
        $this->authorizeManage();

        return view('admin.tracer.form', ['period' => new TracerPeriod()]);
    }

    public function store(Request $r)
    {
        $this->authorizeManage();
        $data = $r->validate([
            'nama' => ['required', 'string', 'max:255'],
            'tahun_lulus_target' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'mulai' => ['nullable', 'date'],
            'selesai' => ['nullable', 'date', 'after_or_equal:mulai'],
            'deskripsi' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $r->boolean('is_active');
        $p = TracerPeriod::create($data);
        $this->seedDefaultQuestions($p);
        ActivityLog::record('tracer_create', 'Periode tracer dibuat (format Dinas): '.$p->nama, $p);

        return redirect()->route('admin.tracer.show', $p)->with('success', 'Periode tracer dibuat dengan pertanyaan standar Tracer Study SMK (Dinas).');
    }

    private function kaprogJurusanId(): ?int
    {
        $user = Auth::user();
        if ($user && $user->hasRole('guru_kaprog') && ! $user->hasAnyRole(['admin', 'staff_bkk', 'kepala_sekolah'])) {
            return $user->jurusan_id;
        }
        return null;
    }

    public function show(Request $request, TracerPeriod $period)
    {
        $this->authorizeView();
        $period->load(['questions']);
        $kaprogJurusan = $this->kaprogJurusanId();

        $invQuery = $period->invitations()->with(['alumni.user', 'alumni.jurusan']);
        if ($kaprogJurusan) {
            $invQuery->whereHas('alumni', fn ($q) => $q->where('jurusan_id', $kaprogJurusan));
        } elseif ($request->filled('jurusan_id')) {
            $invQuery->whereHas('alumni', fn ($q) => $q->where('jurusan_id', $request->jurusan_id));
        }
        if ($request->input('status_isi') === 'belum') {
            $invQuery->whereNull('filled_at');
        } elseif ($request->input('status_isi') === 'sudah') {
            $invQuery->whereNotNull('filled_at');
        }
        if ($request->filled('tahun_lulus')) {
            $invQuery->whereHas('alumni', fn ($q) => $q->where('tahun_lulus', $request->tahun_lulus));
        }
        if ($request->filled('wali_kelas')) {
            $wk = $request->wali_kelas;
            $invQuery->whereHas('alumni', fn ($q) => $q->where('wali_kelas', 'like', "%{$wk}%"));
        }

        $invitations = $invQuery->get();
        if ($kaprogJurusan) {
            $baseInv = $period->invitations()->whereHas('alumni', fn ($q) => $q->where('jurusan_id', $kaprogJurusan));
            $tot = (clone $baseInv)->count();
            $fil = (clone $baseInv)->whereNotNull('filled_at')->count();
            $stats = ['total' => $tot, 'filled' => $fil, 'percent' => $tot ? round($fil / $tot * 100) : 0];
            $jurusans = Jurusan::where('id', $kaprogJurusan)->get();
        } else {
            $stats = $period->response_rate;
            $jurusans = Jurusan::orderBy('nama')->get();
        }

        return view('admin.tracer.show', compact('period', 'stats', 'invitations', 'jurusans'));
    }

    public function edit(TracerPeriod $period)
    {
        $this->authorizeManage();

        return view('admin.tracer.form', compact('period'));
    }

    public function update(Request $r, TracerPeriod $period)
    {
        $this->authorizeManage();
        $data = $r->validate([
            'nama' => ['required', 'string', 'max:255'],
            'tahun_lulus_target' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'mulai' => ['nullable', 'date'],
            'selesai' => ['nullable', 'date', 'after_or_equal:mulai'],
            'deskripsi' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $r->boolean('is_active');
        $period->update($data);

        return redirect()->route('admin.tracer.show', $period)->with('success', 'Periode tracer diperbarui.');
    }

    public function destroy(TracerPeriod $period)
    {
        $this->authorizeManage();
        $period->delete();
        ActivityLog::record('tracer_delete', 'Periode tracer dihapus: '.$period->nama);

        return redirect()->route('admin.tracer.index')->with('success', 'Periode tracer dihapus.');
    }

    public function storeQuestion(Request $r, TracerPeriod $period)
    {
        $this->authorizeManage();
        $data = $r->validate([
            'bagian' => ['nullable', 'string', 'max:100'],
            'pertanyaan' => ['required', 'string'],
            'tipe' => ['required', 'in:text,textarea,select,radio,number'],
            'opsi' => ['nullable', 'string'],
            'untuk_status' => ['nullable', 'in:bekerja,kuliah,wirausaha,belum_bekerja,lainnya'],
            'is_status_question' => ['nullable', 'boolean'],
            'wajib' => ['nullable', 'boolean'],
            'urutan' => ['nullable', 'integer', 'min:0'],
        ]);
        $data['bagian'] = $data['bagian'] ?: 'Umum';
        $data['opsi'] = $data['opsi'] ? array_values(array_filter(array_map('trim', explode(',', $data['opsi'])))) : null;
        $data['is_status_question'] = $r->boolean('is_status_question');
        $data['wajib'] = $r->boolean('wajib');
        $data['urutan'] = $data['urutan'] ?? (($period->questions()->max('urutan') ?? 0) + 1);
        if ($data['is_status_question']) {
            $period->questions()->update(['is_status_question' => false]);
        }
        $period->questions()->create($data);

        return back()->with('success', 'Pertanyaan ditambahkan.');
    }

    public function seedDinasTemplate(TracerPeriod $period)
    {
        $this->authorizeManage();
        if ($period->responses()->exists()) {
            return back()->with('error', 'Periode sudah memiliki jawaban responden; buat periode baru untuk mengganti templat standar Dinas.');
        }
        $period->questions()->delete();
        $this->seedDefaultQuestions($period);

        return back()->with('success', 'Kuesioner berhasil dimuat ulang menggunakan templat standar Dinas Pendidikan (SMK).');
    }

    public function destroyQuestion(TracerPeriod $period, TracerQuestion $question)
    {
        $this->authorizeManage();
        abort_unless($question->tracer_period_id === $period->id, 404);
        $question->delete();

        return back()->with('success', 'Pertanyaan dihapus.');
    }

    public function generateInvitations(Request $r, TracerPeriod $period)
    {
        $this->authorizeManage();
        $existingAlumni = TracerInvitation::where('tracer_period_id', $period->id)
            ->pluck('alumni_id')
            ->flip();

        $q = Alumni::select(['id', 'user_id'])
            ->when($period->tahun_lulus_target, fn ($w) => $w->where('tahun_lulus', $period->tahun_lulus_target));

        $count = 0;
        $userMorph = (new User())->getMorphClass();
        $now = now();

        $q->chunkById(200, function ($alumnis) use ($period, $existingAlumni, $userMorph, $now, &$count) {
            $inviteRows = [];
            $notifRows = [];

            foreach ($alumnis as $a) {
                if ($existingAlumni->has($a->id)) {
                    continue;
                }
                $token = Str::random(48);
                $inviteRows[] = [
                    'tracer_period_id' => $period->id,
                    'alumni_id' => $a->id,
                    'token' => $token,
                    'sent_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                if ($a->user_id) {
                    $notifRows[] = [
                        'id' => Str::uuid()->toString(),
                        'type' => BkkNotification::class,
                        'notifiable_type' => $userMorph,
                        'notifiable_id' => $a->user_id,
                        'data' => json_encode([
                            'title' => 'Undangan Tracer Study Aktif',
                            'message' => "BKK mengundang Anda mengisi Tracer Study '{$period->nama}'. Buka halaman untuk mengisi langsung.",
                            'url' => route('tracer.show', $token),
                            'category' => 'info',
                        ]),
                        'read_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                $count++;
            }

            if (! empty($inviteRows)) {
                TracerInvitation::insertOrIgnore($inviteRows);
            }
            if (! empty($notifRows)) {
                DB::table('notifications')->insert($notifRows);
            }
        });
        ActivityLog::record('tracer_invite', "Generate undangan tracer '{$period->nama}': $count baru.", $period);

        return back()->with('success', "Undangan dibuat & dinotifikasikan ke portal alumni: $count baru (duplikat diabaikan).");
    }

    public function sendReminder(TracerPeriod $period)
    {
        $this->authorizeManage();
        Artisan::call('tracer:kirim-pengingat', ['--period_id' => $period->id]);
        $pendingCount = $period->invitations()->whereNull('filled_at')->count();

        return back()->with('success', "Pengingat tracer study diproses untuk {$pendingCount} alumni yang belum mengisi.");
    }

    public function exportPdf(TracerPeriod $period)
    {
        $this->authorizeView();
        $period->load(['questions', 'invitations.alumni.user', 'invitations.alumni.jurusan']);
        $total = $period->invitations->count();
        $filled = $period->invitations->whereNotNull('filled_at')->count();
        $stats = [
            'total' => $total,
            'filled' => $filled,
            'percent' => $total ? round($filled / $total * 100) : 0,
        ];
        $statusBreakdown = [
            'bekerja' => $period->invitations->filter(fn ($i) => $i->alumni?->status === 'bekerja')->count(),
            'kuliah' => $period->invitations->filter(fn ($i) => $i->alumni?->status === 'kuliah')->count(),
            'wirausaha' => $period->invitations->filter(fn ($i) => $i->alumni?->status === 'wirausaha')->count(),
            'belum_bekerja' => $period->invitations->filter(fn ($i) => $i->alumni?->status === 'belum_bekerja')->count(),
        ];

        $pdf = Pdf::loadView('admin.tracer.pdf', compact('period', 'stats', 'statusBreakdown'))
            ->setPaper('a4', 'portrait');

        $base = 'tracer-'.preg_replace('/[^A-Za-z0-9\-]/', '_', $period->nama);

        return $pdf->download($base.'-'.now()->format('Ymd').'.pdf');
    }

    public function export(Request $request, TracerPeriod $period): StreamedResponse
    {
        $this->authorizeView();
        $period->load(['questions', 'invitations.alumni.user', 'invitations.alumni.jurusan', 'invitations.responses']);
        $questions = $period->questions;
        $base = 'tracer-'.preg_replace('/[^A-Za-z0-9\-]/', '_', $period->nama);
        $format = $request->query('format', 'csv');

        if ($format === 'dinas') {
            return $this->exportDinasFormat($period, $base);
        }

        if ($format === 'xls') {
            return response()->streamDownload(function () use ($period, $questions) {
                echo "\xEF\xBB\xBF<html><head><meta charset='UTF-8'></head><body><table border='1'><thead><tr>";
                foreach (['Nama', 'Email', 'NISN', 'Jurusan', 'Tahun Lulus', 'Status Alumni', 'Waktu Isi'] as $h) {
                    echo '<th>'.e($h).'</th>';
                }
                foreach ($questions as $q) {
                    echo '<th>'.e($q->pertanyaan).'</th>';
                }
                echo '</tr></thead><tbody>';
                foreach ($period->invitations as $inv) {
                    $respMap = $inv->responses->keyBy('tracer_question_id');
                    echo '<tr>';
                    $cells = [
                        $inv->alumni->user->name ?? '', $inv->alumni->user->email ?? '',
                        $inv->alumni->nisn ?? '', $inv->alumni->jurusan->nama ?? '',
                        $inv->alumni->tahun_lulus ?? '', $inv->alumni->status_label ?? '',
                        optional($inv->filled_at)->format('Y-m-d H:i') ?? '',
                    ];
                    foreach ($cells as $c) {
                        echo '<td>'.e($c).'</td>';
                    }
                    foreach ($questions as $q) {
                        echo '<td>'.e($respMap[$q->id]->jawaban ?? '').'</td>';
                    }
                    echo '</tr>';
                }
                echo '</tbody></table></body></html>';
            }, "{$base}.xls", ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8']);
        }

        $filename = "{$base}.csv";
        $headers = ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => "attachment; filename=\"$filename\""];

        return response()->stream(function () use ($period, $questions) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            $head = ['nama', 'email', 'nisn', 'jurusan', 'tahun_lulus', 'status_alumni', 'waktu_isi'];
            foreach ($questions as $q) {
                $head[] = $q->pertanyaan;
            }
            fputcsv($out, $head);
            foreach ($period->invitations as $inv) {
                $row = [
                    $inv->alumni->user->name ?? '', $inv->alumni->user->email ?? '',
                    $inv->alumni->nisn ?? '', $inv->alumni->jurusan->nama ?? '',
                    $inv->alumni->tahun_lulus ?? '', $inv->alumni->status ?? '',
                    optional($inv->filled_at)->format('Y-m-d H:i'),
                ];
                $respMap = $inv->responses->keyBy('tracer_question_id');
                foreach ($questions as $q) {
                    $row[] = $respMap[$q->id]->jawaban ?? '';
                }
                fputcsv($out, $row);
            }
            fclose($out);
        }, 200, $headers);
    }

    private function exportDinasFormat(TracerPeriod $period, string $base): StreamedResponse
    {
        $questions = $period->questions;

        return response()->streamDownload(function () use ($period, $questions) {
            echo "\xEF\xBB\xBF<html><head><meta charset='UTF-8'></head><body>";
            echo '<h3>LAPORAN HASIL TRACER STUDY LULUSAN SMK (FORMAT DINAS PENDIDIKAN)</h3>';
            echo '<p><strong>Sekolah:</strong> '.e(config('school.name')).' | <strong>Periode:</strong> '.e($period->nama).'</p>';
            echo "<table border='1'><thead><tr>";
            $headers = [
                'No', 'NISN', 'Nama Lengkap', 'L/P', 'Program Keahlian', 'Tahun Lulus',
                'No. HP', 'Email', 'Status (BMW)', 'Waktu Tunggu (Bln)',
                'Nama Perusahaan / PT / Usaha', 'Bidang / Prodi / Sektor',
                'Jabatan / Jenjang', 'Kesesuaian / Keselarasan Jurusan',
                'Saluran Kerja / Sumber', 'Kisaran Penghasilan', 'Waktu Pengisian',
            ];
            foreach ($headers as $h) {
                echo '<th>'.e($h).'</th>';
            }
            echo '</tr></thead><tbody>';

            $findAns = function ($respMap, $questions, array $keywords): string {
                foreach ($questions as $q) {
                    $lower = strtolower($q->pertanyaan);
                    foreach ($keywords as $kw) {
                        if (str_contains($lower, $kw)) {
                            $ans = trim((string) ($respMap[$q->id]->jawaban ?? ''));
                            if ($ans !== '') {
                                return $ans;
                            }
                        }
                    }
                }

                return '';
            };

            $no = 1;
            foreach ($period->invitations as $inv) {
                $a = $inv->alumni;
                $respMap = $inv->responses->keyBy('tracer_question_id');
                $statusCode = match ($a?->status) {
                    'bekerja' => 'B - Bekerja',
                    'kuliah' => 'M - Melanjutkan Studi',
                    'wirausaha' => 'W - Berwirausaha',
                    'belum_bekerja' => 'Belum Bekerja',
                    default => 'Lainnya',
                };
                $instansi = $findAns($respMap, $questions, ['perusahaan', 'perguruan tinggi', 'nama usaha', 'tempat kerja'])
                    ?: ($a?->nama_perusahaan ?: ($a?->nama_pt ?: ''));
                $bidang = $findAns($respMap, $questions, ['bidang usaha', 'sektor', 'program studi', 'prodi'])
                    ?: ($a?->jurusan_pt ?: '');
                $posisi = $findAns($respMap, $questions, ['posisi', 'jabatan', 'jenjang'])
                    ?: ($a?->posisi ?: '');
                $tunggu = $findAns($respMap, $questions, ['waktu tunggu', 'masa tunggu']);
                $sesuai = $findAns($respMap, $questions, ['kesesuaian', 'keselarasan', 'linier']);
                $saluran = $findAns($respMap, $questions, ['cara mendapatkan', 'saluran', 'sumber']);
                $gaji = $findAns($respMap, $questions, ['penghasilan', 'gaji', 'omzet']);

                $row = [
                    $no++, $a?->nisn ?? '', $a?->user?->name ?? '', $a?->jenis_kelamin ?? '',
                    $a?->jurusan?->nama ?? '', $a?->tahun_lulus ?? '', $a?->user?->phone ?? '',
                    $a?->user?->email ?? '', $statusCode, $tunggu, $instansi, $bidang,
                    $posisi, $sesuai, $saluran, $gaji, optional($inv->filled_at)->format('Y-m-d H:i') ?? 'Belum mengisi',
                ];
                echo '<tr>';
                foreach ($row as $cell) {
                    echo '<td>'.e((string) $cell).'</td>';
                }
                echo '</tr>';
            }
            echo '</tbody></table></body></html>';
        }, "{$base}-format-dinas.xls", ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8']);
    }

    private function seedDefaultQuestions(TracerPeriod $p): void
    {
        $defaults = [
            // A. Status Utama (BMW - Standar Tracer Study SMK Kemendikbudristek / Dinas)
            [
                'bagian' => 'A. Status Lulusan (BMW)',
                'pertanyaan' => 'Bagaimana status aktivitas utama Anda saat ini setelah lulus SMK?',
                'tipe' => 'radio',
                'opsi' => ['Bekerja', 'Melanjutkan Studi (Kuliah)', 'Berwirausaha', 'Belum Bekerja', 'Lainnya'],
                'untuk_status' => null,
                'is_status_question' => true,
                'wajib' => true,
                'urutan' => 1,
            ],
            // B. Bekerja (B)
            [
                'bagian' => 'B. Data Pekerjaan (Jika Bekerja)',
                'pertanyaan' => 'Berapa bulan waktu tunggu untuk mendapatkan pekerjaan pertama setelah lulus?',
                'tipe' => 'number',
                'opsi' => null,
                'untuk_status' => 'bekerja',
                'wajib' => true,
                'urutan' => 2,
            ],
            [
                'bagian' => 'B. Data Pekerjaan (Jika Bekerja)',
                'pertanyaan' => 'Nama perusahaan / instansi / tempat kerja saat ini',
                'tipe' => 'text',
                'opsi' => null,
                'untuk_status' => 'bekerja',
                'wajib' => true,
                'urutan' => 3,
            ],
            [
                'bagian' => 'B. Data Pekerjaan (Jika Bekerja)',
                'pertanyaan' => 'Bidang usaha / sektor industri tempat bekerja',
                'tipe' => 'select',
                'opsi' => ['Industri / Manufaktur', 'Teknologi Informasi', 'Perdagangan / Ritel', 'Jasa / Perhotelan', 'Keuangan / Perbankan', 'Konstruksi / Teknik', 'Instansi Pemerintah / BUMN', 'Lainnya'],
                'untuk_status' => 'bekerja',
                'wajib' => false,
                'urutan' => 4,
            ],
            [
                'bagian' => 'B. Data Pekerjaan (Jika Bekerja)',
                'pertanyaan' => 'Posisi / jabatan pekerjaan saat ini',
                'tipe' => 'text',
                'opsi' => null,
                'untuk_status' => 'bekerja',
                'wajib' => true,
                'urutan' => 5,
            ],
            [
                'bagian' => 'B. Data Pekerjaan (Jika Bekerja)',
                'pertanyaan' => 'Status hubungan kerja saat ini',
                'tipe' => 'radio',
                'opsi' => ['Pegawai Tetap', 'Pegawai Kontrak (PKWT)', 'Pegawai Harian / Lepas', 'Magang Kerja'],
                'untuk_status' => 'bekerja',
                'wajib' => false,
                'urutan' => 6,
            ],
            [
                'bagian' => 'B. Data Pekerjaan (Jika Bekerja)',
                'pertanyaan' => 'Kesesuaian pekerjaan dengan kompetensi keahlian (jurusan) di SMK',
                'tipe' => 'radio',
                'opsi' => ['Sangat Sesuai', 'Cukup Sesuai', 'Kurang Sesuai', 'Tidak Sesuai'],
                'untuk_status' => 'bekerja',
                'wajib' => true,
                'urutan' => 7,
            ],
            [
                'bagian' => 'B. Data Pekerjaan (Jika Bekerja)',
                'pertanyaan' => 'Cara / saluran utama mendapatkan pekerjaan saat ini',
                'tipe' => 'select',
                'opsi' => ['BKK Sekolah', 'Job Fair / Bursa Kerja', 'Tempat PKL / Prakerin', 'Portal Lowongan Online', 'Relasi / Keluarga', 'Melamar Langsung'],
                'untuk_status' => 'bekerja',
                'wajib' => false,
                'urutan' => 8,
            ],
            [
                'bagian' => 'B. Data Pekerjaan (Jika Bekerja)',
                'pertanyaan' => 'Kisaran penghasilan rata-rata per bulan (data rahasia/agregat dinas)',
                'tipe' => 'select',
                'opsi' => ['< Rp 1.500.000', 'Rp 1.500.000 - Rp 3.000.000', 'Rp 3.000.000 - Rp 5.000.000', '> Rp 5.000.000'],
                'untuk_status' => 'bekerja',
                'wajib' => false,
                'urutan' => 9,
            ],
            // C. Melanjutkan Studi (M)
            [
                'bagian' => 'C. Melanjutkan Studi (Jika Kuliah)',
                'pertanyaan' => 'Nama perguruan tinggi / akademi / politeknik',
                'tipe' => 'text',
                'opsi' => null,
                'untuk_status' => 'kuliah',
                'wajib' => true,
                'urutan' => 10,
            ],
            [
                'bagian' => 'C. Melanjutkan Studi (Jika Kuliah)',
                'pertanyaan' => 'Jenjang pendidikan yang ditempuh',
                'tipe' => 'select',
                'opsi' => ['D1', 'D2', 'D3', 'D4 / Sarjana Terapan', 'S1', 'Lainnya'],
                'untuk_status' => 'kuliah',
                'wajib' => false,
                'urutan' => 11,
            ],
            [
                'bagian' => 'C. Melanjutkan Studi (Jika Kuliah)',
                'pertanyaan' => 'Program studi / jurusan kuliah',
                'tipe' => 'text',
                'opsi' => null,
                'untuk_status' => 'kuliah',
                'wajib' => true,
                'urutan' => 12,
            ],
            [
                'bagian' => 'C. Melanjutkan Studi (Jika Kuliah)',
                'pertanyaan' => 'Keselarasan program studi kuliah dengan jurusan di SMK',
                'tipe' => 'radio',
                'opsi' => ['Selaras / Linier', 'Tidak Selaras'],
                'untuk_status' => 'kuliah',
                'wajib' => true,
                'urutan' => 13,
            ],
            // D. Berwirausaha (W)
            [
                'bagian' => 'D. Wirausaha (Jika Berwirausaha)',
                'pertanyaan' => 'Nama usaha / toko / layanan mandiri',
                'tipe' => 'text',
                'opsi' => null,
                'untuk_status' => 'wirausaha',
                'wajib' => true,
                'urutan' => 14,
            ],
            [
                'bagian' => 'D. Wirausaha (Jika Berwirausaha)',
                'pertanyaan' => 'Bidang usaha yang dijalankan',
                'tipe' => 'text',
                'opsi' => null,
                'untuk_status' => 'wirausaha',
                'wajib' => false,
                'urutan' => 15,
            ],
            [
                'bagian' => 'D. Wirausaha (Jika Berwirausaha)',
                'pertanyaan' => 'Keselarasan bidang usaha dengan kompetensi keahlian SMK',
                'tipe' => 'radio',
                'opsi' => ['Selaras', 'Tidak Selaras'],
                'untuk_status' => 'wirausaha',
                'wajib' => false,
                'urutan' => 16,
            ],
            [
                'bagian' => 'D. Wirausaha (Jika Berwirausaha)',
                'pertanyaan' => 'Kisaran omzet / penghasilan bersih usaha per bulan',
                'tipe' => 'select',
                'opsi' => ['< Rp 1.500.000', 'Rp 1.500.000 - Rp 3.000.000', 'Rp 3.000.000 - Rp 5.000.000', '> Rp 5.000.000'],
                'untuk_status' => 'wirausaha',
                'wajib' => false,
                'urutan' => 17,
            ],
            // E. Belum Bekerja
            [
                'bagian' => 'E. Pencari Kerja (Jika Belum Bekerja)',
                'pertanyaan' => 'Aktivitas utama atau kendala saat ini dalam mencari kerja',
                'tipe' => 'select',
                'opsi' => ['Aktif melamar kerja', 'Menunggu panggilan tes/wawancara', 'Mengikuti kursus/pelatihan', 'Persiapan kuliah atau usaha', 'Kendala lowongan sesuai jurusan terbatas'],
                'untuk_status' => 'belum_bekerja',
                'wajib' => false,
                'urutan' => 18,
            ],
            // F. Umpan Balik Mutu SMK
            [
                'bagian' => 'F. Umpan Balik Pendidikan SMK',
                'pertanyaan' => 'Penilaian relevansi pembelajaran & praktik kejuruan SMK dengan dunia kerja',
                'tipe' => 'radio',
                'opsi' => ['Sangat Baik', 'Baik', 'Cukup', 'Kurang'],
                'untuk_status' => null,
                'wajib' => true,
                'urutan' => 19,
            ],
            [
                'bagian' => 'F. Umpan Balik Pendidikan SMK',
                'pertanyaan' => 'Saran dan masukan untuk peningkatan pembelajaran serta layanan BKK sekolah',
                'tipe' => 'textarea',
                'opsi' => null,
                'untuk_status' => null,
                'wajib' => false,
                'urutan' => 20,
            ],
        ];

        foreach ($defaults as $d) {
            $p->questions()->create($d);
        }
    }
}
