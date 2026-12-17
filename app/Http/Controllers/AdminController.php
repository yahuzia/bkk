<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Alumni;
use App\Models\AlumniContactLog;
use App\Models\ContactMessage;
use App\Models\EmailLog;
use App\Models\Gallery;
use App\Models\Jurusan;
use App\Models\Lowongan;
use App\Models\LowonganReport;
use App\Models\Perusahaan;
use App\Models\Post;
use App\Models\Sertifikat;
use App\Models\SiteSetting;
use App\Notifications\BkkNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    private function authorizeAdmin(): void
    {
        $user = Auth::user();
        abort_unless($user && $user->hasAnyRole(['admin', 'staff_bkk', 'kepala_sekolah', 'guru_kaprog']), 403);
    }

    private function authorizeManage(): void
    {
        $user = Auth::user();
        abort_unless($user && $user->hasAnyRole(['admin', 'staff_bkk']), 403);
    }

    private function authorizeRootAdmin(): void
    {
        $user = Auth::user();
        abort_unless($user && $user->hasRole('admin'), 403, 'Hanya Admin Utama yang dapat mengakses fitur sistem ini.');
    }

    private function kaprogJurusanId(): ?int
    {
        $user = Auth::user();
        if ($user && $user->hasRole('guru_kaprog') && ! $user->hasAnyRole(['admin', 'staff_bkk', 'kepala_sekolah'])) {
            return $user->jurusan_id;
        }
        return null;
    }

    public function alumniIndex(Request $request)
    {
        $this->authorizeAdmin();
        $q = Alumni::with(['user','jurusan'])->latest();
        if ($kaprogJurusan = $this->kaprogJurusanId()) {
            $q->where('jurusan_id', $kaprogJurusan);
        } elseif ($request->filled('jurusan_id')) {
            $q->where('jurusan_id', $request->jurusan_id);
        }
        if ($request->filled('status')) $q->where('status', $request->status);
        if ($request->filled('tahun_lulus')) $q->where('tahun_lulus', $request->tahun_lulus);
        if ($request->boolean('perlu_verifikasi')) {
            $q->where('perlu_verifikasi_bkk', true);
        }
        if ($request->filled('q')) {
            $term = $request->q;
            $q->where(function($w) use ($term) {
                $w->where('nis','like',"%$term%")->orWhere('nisn','like',"%$term%")
                  ->orWhereHas('user', fn($u)=>$u->where('name','like',"%$term%")->orWhere('email','like',"%$term%"));
            });
        }
        $duplicateNames = [];
        if ($request->boolean('filter_duplikat')) {
            $duplicateNames = \App\Models\User::selectRaw('LOWER(name) as lname, count(*) as c')
                ->whereHas('alumni')
                ->groupBy('lname')
                ->havingRaw('count(*) > 1')
                ->pluck('lname')
                ->all();
            $q->whereHas('user', fn ($u) => $u->whereIn(DB::raw('LOWER(name)'), $duplicateNames ?: ['__none__']));
        }
        $alumnis = $q->paginate(20)->withQueryString();
        $jurusans = Jurusan::orderBy('nama')->get();
        $kelas12Count = Alumni::where('is_siswa_kelas_12', true)->count();
        $unverifiedCount = Alumni::where('perlu_verifikasi_bkk', true)->count();
        return view('admin.alumni.index', compact('alumnis','jurusans','kelas12Count','unverifiedCount'));
    }

    public function alumniVerify(Request $request, Alumni $alumni)
    {
        $this->authorizeManage();
        $data = $request->validate([
            'nis' => ['nullable', 'string', 'max:30', \Illuminate\Validation\Rule::unique('alumnis', 'nis')->ignore($alumni->id)],
            'nisn' => ['nullable', 'string', 'max:30', \Illuminate\Validation\Rule::unique('alumnis', 'nisn')->ignore($alumni->id)],
        ]);

        $nis = trim((string) ($data['nis'] ?? '')) ?: $alumni->nis;
        $nisn = trim((string) ($data['nisn'] ?? '')) ?: $alumni->nisn;

        $alumni->update([
            'nis' => $nis,
            'nisn' => $nisn,
            'perlu_verifikasi_bkk' => false,
            'verified_at' => now(),
        ]);

        if ($alumni->user) {
            $alumni->user->update([
                'nis' => $nis,
                'nisn' => $nisn,
            ]);
            $alumni->user->notify(new BkkNotification(
                'Data Alumni Terverifikasi BKK',
                'Staf BKK telah memverifikasi status kelulusan akun Anda.',
                route('alumni.dashboard'),
                'success'
            ));
        }

        ActivityLog::record('verifikasi_alumni', "Staf BKK memverifikasi akun alumni: ".($alumni->user?->name ?? $alumni->id), $alumni);

        return back()->with('success', 'Data alumni berhasil diverifikasi oleh BKK.');
    }

    public function alumniShow(Alumni $alumni)
    {
        $this->authorizeAdmin();
        $kaprogJurusan = $this->kaprogJurusanId();
        if ($kaprogJurusan && $alumni->jurusan_id !== $kaprogJurusan) {
            abort(403, 'Anda hanya dapat melihat alumni dari jurusan Anda.');
        }
        $alumni->load(['user','jurusan','sertifikats','contactLogs.staff']);
        return view('admin.alumni.show', compact('alumni'));
    }

    public function alumniPromoteKelas12(Request $request)
    {
        $this->authorizeManage();
        $data = $request->validate(['tahun_lulus' => ['nullable', 'integer', 'min:2000', 'max:2100']]);
        $q = Alumni::where('is_siswa_kelas_12', true);
        if (! empty($data['tahun_lulus'])) {
            $q->where('tahun_lulus', $data['tahun_lulus']);
        }
        $count = $q->update(['is_siswa_kelas_12' => false]);
        ActivityLog::record('lulus_kelas_12', "Mempromosikan {$count} siswa kelas 12 menjadi alumni.");
        return back()->with('success', "{$count} siswa kelas 12 berhasil diperbarui statusnya menjadi alumni.");
    }

    private function authorizeContactAccess(Alumni $alumni): void
    {
        $user = Auth::user();
        abort_unless($user && $user->hasAnyRole(['admin', 'staff_bkk', 'guru_kaprog']), 403);
        if ($kaprogJurusan = $this->kaprogJurusanId()) {
            abort_unless($alumni->jurusan_id === $kaprogJurusan, 403, 'Anda hanya dapat mengelola kontak alumni dari jurusan Anda.');
        }
    }

    public function alumniAddContactLog(Request $request, Alumni $alumni)
    {
        $this->authorizeContactAccess($alumni);
        $data = $request->validate([
            'metode' => ['required', 'string', 'max:50'],
            'hasil' => ['nullable', 'string', 'max:100'],
            'catatan' => ['required', 'string', 'max:1000'],
        ]);
        AlumniContactLog::create([
            'alumni_id' => $alumni->id,
            'user_id' => Auth::id(),
            'metode' => $data['metode'],
            'hasil' => $data['hasil'] ?? null,
            'catatan' => $data['catatan'],
        ]);
        return back()->with('success', 'Riwayat kontak alumni dicatat.');
    }

    public function alumniGenerateContactToken(Alumni $alumni)
    {
        $this->authorizeContactAccess($alumni);
        if (! $alumni->contact_update_token) {
            $alumni->update(['contact_update_token' => Str::random(40)]);
        }
        return back()->with('success', 'Tautan pembaruan kontak alumni siap dibagikan.');
    }

    public function alumniClearDeletionRequest(Alumni $alumni)
    {
        $this->authorizeManage();
        $alumni->update(['deletion_requested_at' => null]);
        ActivityLog::record('tinjau_hapus_data', "Permintaan penghapusan data alumni #{$alumni->id} ditandai selesai.", $alumni);
        return back()->with('success', 'Permintaan penghapusan data ditandai telah ditinjau.');
    }

    public function alumniExport(Request $request): StreamedResponse
    {
        $this->authorizeAdmin();
        $kaprogJurusan = $this->kaprogJurusanId();
        $base = 'alumni-' . now()->format('Ymd-His');
        $columns = ['Nama','Email','Telepon','NIS','NISN','Jurusan','Tahun Lulus','Status','Pekerjaan','Perusahaan','Posisi','Perguruan Tinggi','Jurusan PT'];

        if ($request->query('format') === 'xls') {
            return response()->streamDownload(function () use ($columns, $kaprogJurusan) {
                echo "\xEF\xBB\xBF<html><head><meta charset='UTF-8'></head><body><table border='1'><thead><tr>";
                foreach ($columns as $c) echo '<th>'.e($c).'</th>';
                echo '</tr></thead><tbody>';
                Alumni::with(['user','jurusan'])
                    ->when($kaprogJurusan, fn ($q) => $q->where('jurusan_id', $kaprogJurusan))
                    ->orderBy('tahun_lulus','desc')
                    ->chunk(200, function ($rows) {
                        foreach ($rows as $a) {
                            echo '<tr>';
                            foreach ([
                                $a->user->name ?? '', $a->user->email ?? '', $a->user->phone ?? '',
                                $a->nis, $a->nisn, $a->jurusan->nama ?? '', $a->tahun_lulus, $a->status_label,
                                $a->pekerjaan, $a->nama_perusahaan, $a->posisi, $a->nama_pt, $a->jurusan_pt,
                            ] as $val) {
                                echo '<td>'.e($val ?? '').'</td>';
                            }
                            echo '</tr>';
                        }
                    });
                echo '</tbody></table></body></html>';
            }, "{$base}.xls", ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8']);
        }

        $filename = "{$base}.csv";
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        return response()->stream(function () use ($columns, $kaprogJurusan) {
            $out = fopen('php://output', 'w');
            // BOM for Excel
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, $columns);
            Alumni::with(['user','jurusan'])
                ->when($kaprogJurusan, fn ($q) => $q->where('jurusan_id', $kaprogJurusan))
                ->orderBy('tahun_lulus','desc')
                ->chunk(200, function ($rows) use ($out) {
                foreach ($rows as $a) {
                    fputcsv($out, [
                        $a->user->name ?? '', $a->user->email ?? '', $a->user->phone ?? '',
                        $a->nis, $a->nisn, $a->jurusan->nama ?? '', $a->tahun_lulus, $a->status,
                        $a->pekerjaan, $a->nama_perusahaan, $a->posisi, $a->nama_pt, $a->jurusan_pt,
                    ]);
                }
            });
            fclose($out);
        }, 200, $headers);
    }

    public function alumniTemplate(): StreamedResponse
    {
        $this->authorizeAdmin();
        $filename = 'template-import-alumni.csv';
        $headers = ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => "attachment; filename=\"$filename\""];
        return response()->stream(function () {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, ['nama','email','phone','nis','nisn','kode_jurusan','tahun_lulus','status','alamat','tempat_lahir','tanggal_lahir(YYYY-MM-DD)','jenis_kelamin(L/P)']);
            fputcsv($out, ['Contoh Nama','alumni@example.com','08123456789','12345','0012345678','TKJ','2024','belum_bekerja','Jl. Contoh','Kota','2006-01-01','L']);
            fclose($out);
        }, 200, $headers);
    }

    public function alumniImportForm()
    {
        $this->authorizeManage();
        return view('admin.alumni.import');
    }

    public function alumniImportPreview(Request $request)
    {
        $this->authorizeManage();
        $request->validate(['file' => ['required','file','mimes:csv,txt','max:5120']]);
        $path = $request->file('file')->getRealPath();
        $rows = $this->readCsv($path);
        $jurusans = Jurusan::pluck('id','kode')->mapWithKeys(fn($id,$kode)=>[strtoupper(trim($kode))=>$id])->all();
        $preview = [];
        $errors = [];
        foreach ($rows as $i => $row) {
            $line = $i + 2; // header is line 1
            $nama = trim($row['nama'] ?? '');
            $nis = trim($row['nis'] ?? '');
            $nisn = trim($row['nisn'] ?? '');
            $email = trim($row['email'] ?? '');
            $kode = strtoupper(trim($row['kode_jurusan'] ?? ''));
            $tahun = trim($row['tahun_lulus'] ?? '');
            $rowErrors = [];
            if ($nama === '') $rowErrors[] = 'nama wajib';
            if ($nis === '') $rowErrors[] = 'nis wajib';
            if ($nisn === '') $rowErrors[] = 'nisn wajib';
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $rowErrors[] = 'email tidak valid';
            if ($kode === '' || !isset($jurusans[$kode])) $rowErrors[] = 'kode_jurusan tidak dikenal';
            if ($tahun === '' || !is_numeric($tahun)) $rowErrors[] = 'tahun_lulus tidak valid';
            $exists = $nis !== '' && Alumni::where('nis', $nis)->exists();
            $existsNisn = $nisn !== '' && Alumni::where('nisn', $nisn)->exists();
            $existsEmail = $email !== '' && \App\Models\User::where('email', $email)->exists();
            if ($exists || $existsNisn || $existsEmail) $rowErrors[] = 'duplikat (NIS/NISN/email sudah ada)';
            $preview[] = [
                'line' => $line, 'nama'=>$nama, 'email'=>$email, 'nis'=>$nis, 'nisn'=>$nisn,
                'kode_jurusan'=>$kode, 'tahun_lulus'=>$tahun, 'status'=>trim($row['status'] ?? 'belum_bekerja'),
                'ok' => empty($rowErrors), 'errors' => $rowErrors,
                'raw' => $row,
            ];
            if (!empty($rowErrors)) $errors[] = "Baris $line: " . implode(', ', $rowErrors);
        }
        // store preview in session for confirm step
        $request->session()->put('alumni_import_preview', $preview);
        return view('admin.alumni.import', compact('preview','errors'));
    }

    public function alumniImportCommit(Request $request)
    {
        $this->authorizeManage();
        $preview = $request->session()->get('alumni_import_preview', []);
        if (empty($preview)) return redirect()->route('admin.alumni.import')->with('error', 'Tidak ada data impor. Unggah file terlebih dahulu.');
        $jurusans = Jurusan::pluck('id','kode')->mapWithKeys(fn($id,$kode)=>[strtoupper(trim($kode))=>$id])->all();
        $role = \App\Models\Role::where('name','alumni')->first();
        $ok = 0; $skip = 0;
        foreach ($preview as $row) {
            if (!$row['ok']) { $skip++; continue; }
            $raw = $row['raw'];
            $email = trim($raw['email'] ?? '');
            $nis = trim($raw['nis'] ?? '');
            $nisn = trim($raw['nisn'] ?? '');
            if (Alumni::where('nis',$nis)->exists() || Alumni::where('nisn',$nisn)->exists() || \App\Models\User::where('email',$email)->exists()) { $skip++; continue; }
            $kode = strtoupper(trim($raw['kode_jurusan'] ?? ''));
            $jurusanId = $jurusans[$kode] ?? null;
            if (!$jurusanId) { $skip++; continue; }
            $user = \App\Models\User::create([
                'name' => trim($raw['nama'] ?? ''),
                'email' => $email,
                'phone' => trim($raw['phone'] ?? '') ?: null,
                'nis' => $nis,
                'nisn' => $nisn,
                'password' => \Illuminate\Support\Facades\Hash::make($nisn ?: $nis),
                'is_active' => true,
                'data_consent' => false,
            ]);
            if ($role) $user->roles()->attach($role->id);
            $status = in_array(trim($raw['status'] ?? ''), ['bekerja','kuliah','wirausaha','belum_bekerja','lainnya']) ? trim($raw['status']) : 'belum_bekerja';
            $jk = strtoupper(trim($raw['jenis_kelamin(l/p)'] ?? $raw['jenis_kelamin'] ?? ''));
            Alumni::create([
                'user_id' => $user->id,
                'jurusan_id' => $jurusanId,
                'tahun_lulus' => (int) trim($raw['tahun_lulus'] ?? date('Y')),
                'nis' => $nis,
                'nisn' => $nisn,
                'status' => $status,
                'alamat' => trim($raw['alamat'] ?? '') ?: null,
                'tempat_lahir' => trim($raw['tempat_lahir'] ?? '') ?: null,
                'tanggal_lahir' => trim($raw['tanggal_lahir(yyyy-mm-dd)'] ?? $raw['tanggal_lahir'] ?? '') ?: null,
                'jenis_kelamin' => in_array($jk, ['L','P']) ? $jk : null,
            ]);
            $ok++;
        }
        $request->session()->forget('alumni_import_preview');
        ActivityLog::record('import_alumni', "Impor alumni: $ok berhasil, $skip dilewati.", null, ['ok'=>$ok,'skip'=>$skip]);
        return redirect()->route('admin.alumni.index')->with('success', "Impor selesai: $ok data ditambahkan, $skip dilewati.");
    }

    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if (!$handle) return [];
        $firstLine = fgets($handle);
        if ($firstLine === false) { fclose($handle); return []; }
        $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ','))
            ? ';'
            : ((substr_count($firstLine, "\t") > substr_count($firstLine, ',')) ? "\t" : ',');
        rewind($handle);

        $header = null; $rows = [];
        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($header === null) {
                if (isset($data[0])) $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', $data[0]);
                $header = array_map(fn($h)=>strtolower(trim($h)), $data);
                continue;
            }
            if (count(array_filter($data, fn($v)=>trim((string)$v) !== '')) === 0) continue;
            $row = [];
            foreach ($header as $idx => $key) { $row[$key] = $data[$idx] ?? ''; }
            $rows[] = $row;
        }
        fclose($handle);
        return $rows;
    }

    public function perusahaanIndex(Request $request)
    {
        $this->authorizeAdmin();
        $q = Perusahaan::with('user')->latest();
        if ($request->filled('status_verifikasi')) $q->where('status_verifikasi', $request->status_verifikasi);
        if ($request->filled('jenis_mitra')) $q->where('jenis_mitra', $request->jenis_mitra);
        if ($request->filled('q')) {
            $term = $request->q;
            $q->where(function($w) use ($term) {
                $w->where('nama_perusahaan','like',"%$term%")->orWhere('nama_pic','like',"%$term%")
                  ->orWhereHas('user', fn($u)=>$u->where('email','like',"%$term%"));
            });
        }
        $perusahaans = $q->paginate(20)->withQueryString();
        return view('admin.perusahaan.index', compact('perusahaans'));
    }

    public function perusahaanVerify(Request $request, Perusahaan $perusahaan)
    {
        $this->authorizeManage();
        $validated = $request->validate(['status_verifikasi' => ['required','in:disetujui,ditolak,pending']]);
        $perusahaan->update([
            'status_verifikasi' => $validated['status_verifikasi'],
            'diverifikasi_pada' => now(),
        ]);

        $publishedCount = 0;
        if ($validated['status_verifikasi'] === 'disetujui') {
            $publishedCount = Lowongan::where('perusahaan_id', $perusahaan->id)
                ->where('status', 'draft')
                ->where(fn ($q) => $q->whereNull('batas_lamaran')->orWhere('batas_lamaran', '>=', now()->toDateString()))
                ->update(['status' => 'aktif']);
        }

        if ($perusahaan->user) {
            $perusahaan->user->notify(new \App\Notifications\BkkNotification(
                'Status Verifikasi Perusahaan',
                "Status akun perusahaan {$perusahaan->nama_perusahaan} kini: {$perusahaan->status_label}.",
                route('perusahaan.dashboard'),
                $validated['status_verifikasi'] === 'disetujui' ? 'success' : 'warning'
            ));
        }
        ActivityLog::record('verifikasi_perusahaan', "Status perusahaan {$perusahaan->nama_perusahaan} diubah menjadi {$validated['status_verifikasi']}.", $perusahaan);
        $extra = $publishedCount > 0 ? " {$publishedCount} lowongan draft otomatis ditayangkan." : '';
        return back()->with('success', 'Status verifikasi perusahaan diperbarui.'.$extra);
    }

    public function perusahaanMou(Request $request, Perusahaan $perusahaan)
    {
        $this->authorizeManage();
        $validated = $request->validate([
            'mou_nomor' => ['nullable', 'string', 'max:120'],
            'mou_mulai' => ['nullable', 'date'],
            'mou_berakhir' => ['nullable', 'date'],
            'mou_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'mou_pkl_nomor' => ['nullable', 'string', 'max:120'],
            'mou_pkl_mulai' => ['nullable', 'date'],
            'mou_pkl_berakhir' => ['nullable', 'date'],
            'mou_pkl_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'mou_lpk_nomor' => ['nullable', 'string', 'max:120'],
            'mou_lpk_mulai' => ['nullable', 'date'],
            'mou_lpk_berakhir' => ['nullable', 'date'],
            'mou_lpk_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'mou_catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        $payload = collect($validated)->except(['mou_file', 'mou_pkl_file', 'mou_lpk_file'])->all();

        foreach ([
            ['input' => 'mou_file', 'remove' => 'remove_mou_file', 'column' => 'mou_file_path', 'prefix' => 'bkk'],
            ['input' => 'mou_pkl_file', 'remove' => 'remove_mou_pkl_file', 'column' => 'mou_pkl_file_path', 'prefix' => 'pkl'],
            ['input' => 'mou_lpk_file', 'remove' => 'remove_mou_lpk_file', 'column' => 'mou_lpk_file_path', 'prefix' => 'lpk'],
        ] as $cfg) {
            $oldPath = $perusahaan->{$cfg['column']};
            if ($request->boolean($cfg['remove']) && $oldPath) {
                Storage::disk('local')->delete($oldPath);
                $payload[$cfg['column']] = null;
                $oldPath = null;
            }
            if ($request->hasFile($cfg['input'])) {
                $stored = $request->file($cfg['input'])->store("mou/{$perusahaan->id}/{$cfg['prefix']}", 'local');
                if ($oldPath && $oldPath !== $stored) {
                    Storage::disk('local')->delete($oldPath);
                }
                $payload[$cfg['column']] = $stored;
            }
        }

        $perusahaan->update($payload);

        if ($perusahaan->user) {
            $perusahaan->user->notify(new \App\Notifications\BkkNotification(
                'Pembaruan Data MoU Kemitraan',
                "Data MoU kemitraan untuk {$perusahaan->nama_perusahaan} telah diperbarui oleh staf BKK.",
                route('perusahaan.dashboard'),
                'info'
            ));
        }

        ActivityLog::record('mou_perusahaan', "Data MoU BKK/PKL/LPK mitra {$perusahaan->nama_perusahaan} diperbarui.", $perusahaan);
        return back()->with('success', 'Data MoU mitra berhasil disimpan.');
    }

    public function perusahaanToggleSuspend(Perusahaan $perusahaan)
    {
        $this->authorizeManage();
        $user = $perusahaan->user;
        if ($user) {
            $newState = ! $user->is_active;
            $user->update(['is_active' => $newState]);
            if (! $newState) {
                Lowongan::where('perusahaan_id', $perusahaan->id)->where('status', 'aktif')->update(['status' => 'ditutup']);
                $perusahaan->update(['status_verifikasi' => 'ditolak']);
            }
            ActivityLog::record('suspend_perusahaan', "Akun {$perusahaan->nama_perusahaan} ".($newState ? 'diaktifkan kembali.' : 'ditangguhkan.'), $perusahaan);
            return back()->with('success', $newState ? 'Akun perusahaan diaktifkan kembali.' : 'Akun perusahaan ditangguhkan dan lowongan aktif ditutup.');
        }
        return back()->with('error', 'Akun pengguna perusahaan tidak ditemukan.');
    }

    public function lowonganReportsIndex()
    {
        $this->authorizeAdmin();
        $reports = LowonganReport::with(['lowongan.perusahaan', 'pelapor'])->latest()->paginate(20);
        return view('admin.lowongan.reports', compact('reports'));
    }

    public function lowonganReportsUpdate(Request $request, LowonganReport $report)
    {
        $this->authorizeManage();
        $data = $request->validate([
            'status' => ['required', 'in:baru,ditinjau,selesai'],
            'catatan_admin' => ['nullable', 'string', 'max:1000'],
            'tutup_lowongan' => ['nullable', 'boolean'],
        ]);
        $report->update([
            'status' => $data['status'],
            'catatan_admin' => $data['catatan_admin'] ?? null,
        ]);
        if ($request->boolean('tutup_lowongan') && $report->lowongan) {
            $report->lowongan->update(['status' => 'ditutup']);
        }
        ActivityLog::record('tinjau_laporan_lowongan', "Laporan lowongan #{$report->id} berstatus {$data['status']}.", $report);
        return back()->with('success', 'Status laporan lowongan diperbarui.');
    }

    public function contactMessagesIndex()
    {
        $this->authorizeManage();
        $messages = ContactMessage::latest()->paginate(20);
        return view('admin.konten.messages', compact('messages'));
    }

    public function contactMessagesUpdate(Request $request, ContactMessage $message)
    {
        $this->authorizeManage();
        $data = $request->validate(['status' => ['required', 'in:baru,dibaca,selesai']]);
        $message->update($data);
        return back()->with('success', 'Status pesan diperbarui.');
    }

    public function systemIndex()
    {
        $this->authorizeRootAdmin();
        $privateBytes = 0;
        $privateFiles = 0;
        foreach (Storage::disk('local')->allFiles() as $f) {
            if ($f === '.gitignore') continue;
            $privateBytes += Storage::disk('local')->size($f);
            $privateFiles++;
        }
        $publicBytes = 0;
        $publicFiles = 0;
        foreach (Storage::disk('public')->allFiles() as $f) {
            if ($f === '.gitignore') continue;
            $publicBytes += Storage::disk('public')->size($f);
            $publicFiles++;
        }

        $dbSize = \App\Support\DatabaseInfo::sizeBytes();

        return view('admin.sistem', compact('privateBytes', 'privateFiles', 'publicBytes', 'publicFiles', 'dbSize'));
    }

    public function systemDownloadBackup()
    {
        $this->authorizeRootAdmin();
        $sqlitePath = database_path('database.sqlite');
        if (config('database.default') === 'sqlite' && file_exists($sqlitePath)) {
            ActivityLog::record('backup_db', 'Admin mengunduh backup database SQLite.');
            return response()->streamDownload(function () use ($sqlitePath) {
                $stream = fopen($sqlitePath, 'rb');
                if ($stream) {
                    fpassthru($stream);
                    fclose($stream);
                }
            }, 'backup-bkk-'.now()->format('Ymd-His').'.sqlite', ['Content-Type' => 'application/x-sqlite3']);
        }

        $dump = [
            'exported_at' => now()->toIso8601String(),
            'jurusans' => Jurusan::all()->toArray(),
            'users' => \App\Models\User::all()->toArray(),
            'alumnis' => Alumni::all()->toArray(),
            'sertifikats' => Sertifikat::all()->toArray(),
            'perusahaans' => Perusahaan::all()->toArray(),
            'lowongans' => Lowongan::all()->toArray(),
            'lamarans' => \App\Models\Lamaran::all()->toArray(),
            'penempatans' => \App\Models\Penempatan::all()->toArray(),
            'pkls' => \App\Models\Pkl::all()->toArray(),
            'tracer_periods' => \App\Models\TracerPeriod::all()->toArray(),
            'tracer_invitations' => \App\Models\TracerInvitation::all()->toArray(),
            'tracer_responses' => \App\Models\TracerResponse::all()->toArray(),
            'job_fairs' => \App\Models\JobFair::all()->toArray(),
            'job_fair_companies' => \App\Models\JobFairCompany::all()->toArray(),
            'job_fair_participants' => \App\Models\JobFairParticipant::all()->toArray(),
            'job_fair_applications' => \App\Models\JobFairApplication::all()->toArray(),
            'posts' => Post::all()->toArray(),
            'site_settings' => SiteSetting::all()->toArray(),
        ];
        ActivityLog::record('backup_json', 'Admin mengunduh backup JSON lengkap.');
        return response()->streamDownload(function () use ($dump) {
            echo json_encode($dump, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, 'backup-bkk-'.now()->format('Ymd-His').'.json', ['Content-Type' => 'application/json']);
    }

    public function systemCleanupStorage()
    {
        $this->authorizeRootAdmin();
        $referencedLocal = array_merge(
            Sertifikat::pluck('file_path')->filter()->all(),
            \App\Models\JobFairParticipant::whereNotNull('umum_cv_path')->pluck('umum_cv_path')->all()
        );
        $referencedPublic = array_merge(
            Lowongan::whereNotNull('brosur_path')->pluck('brosur_path')->all(),
            Post::whereNotNull('gambar_path')->pluck('gambar_path')->all(),
            Gallery::whereNotNull('gambar_path')->pluck('gambar_path')->all(),
            SiteSetting::whereIn('key', ['logo_path', 'bkk_logo_path'])->pluck('value')->filter()->all()
        );

        $deleted = 0;
        foreach (['sertifikat', 'jobfair-umum-cv'] as $localDir) {
            foreach (Storage::disk('local')->allFiles($localDir) as $file) {
                if (! in_array($file, $referencedLocal, true)) {
                    Storage::disk('local')->delete($file);
                    $deleted++;
                }
            }
        }
        foreach (['brosur', 'posts', 'galeri', 'logos'] as $dir) {
            foreach (Storage::disk('public')->allFiles($dir) as $file) {
                if (! in_array($file, $referencedPublic, true)) {
                    Storage::disk('public')->delete($file);
                    $deleted++;
                }
            }
        }

        ActivityLog::record('cleanup_storage', "Pembersihan berkas yatim selesai: {$deleted} berkas dihapus.");
        return back()->with('success', "Pembersihan selesai: {$deleted} berkas yatim dihapus.");
    }

    public function logs(Request $request)
    {
        $this->authorizeRootAdmin();
        $logs = ActivityLog::with('user')->latest()->paginate(30)->withQueryString();
        return view('admin.logs', compact('logs'));
    }

    public function emailLogs()
    {
        $this->authorizeRootAdmin();
        $emailLogs = EmailLog::with('user')->latest('sent_at')->paginate(30)->withQueryString();
        return view('admin.email-logs', compact('emailLogs'));
    }
}
