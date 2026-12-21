<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Alumni;
use App\Models\AlumniContactLog;
use App\Models\ContactMessage;
use App\Models\EmailLog;
use App\Models\Gallery;
use App\Models\JobFairApplication;
use App\Models\JobFairParticipant;
use App\Models\Jurusan;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\LowonganRecommendation;
use App\Models\LowonganReport;
use App\Models\Perusahaan;
use App\Models\Post;
use App\Models\Role;
use App\Models\Sertifikat;
use App\Models\SiteSetting;
use App\Models\TracerInvitation;
use App\Models\User;
use App\Notifications\BkkNotification;
use App\Services\TalentMatcherService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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

    public function alumniIndex(Request $request, TalentMatcherService $matcher)
    {
        $this->authorizeAdmin();
        $q = Alumni::with(['user','jurusan'])->latest();
        $kaprogJurusan = $this->kaprogJurusanId();
        if ($kaprogJurusan) {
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
        $unverifiedOnPage = $alumnis->getCollection()->where('perlu_verifikasi_bkk', true)->values();
        $verificationSuggestions = $matcher->findVerificationSuggestions($unverifiedOnPage, $kaprogJurusan);
        $jurusans = Jurusan::orderBy('nama')->get();
        $kelas12Count = Alumni::where('is_siswa_kelas_12', true)->count();
        $unverifiedCount = Alumni::where('perlu_verifikasi_bkk', true)->count();
        return view('admin.alumni.index', compact('alumnis','jurusans','kelas12Count','unverifiedCount','verificationSuggestions'));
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

    /**
     * Gabungkan akun pendaftar tanpa NIS/NISN ke data induk alumni yang cocok tanpa menghilangkan riwayat.
     */
    public function alumniMerge(Request $request, Alumni $alumni)
    {
        $this->authorizeManage();
        $data = $request->validate([
            'target_id' => ['required', 'integer', 'exists:alumnis,id', 'different:'.$alumni->id],
        ]);

        $target = Alumni::with('user')->findOrFail($data['target_id']);
        abort_if($target->id === $alumni->id, 422, 'Data asal dan tujuan tidak boleh sama.');
        $alumni->loadMissing('user');

        DB::transaction(function () use ($alumni, $target) {
            Sertifikat::where('alumni_id', $alumni->id)->update(['alumni_id' => $target->id]);

            foreach (Lamaran::where('alumni_id', $alumni->id)->get() as $lam) {
                if (! Lamaran::where('lowongan_id', $lam->lowongan_id)->where('alumni_id', $target->id)->exists()) {
                    $lam->update(['alumni_id' => $target->id]);
                }
            }
            foreach (JobFairParticipant::where('alumni_id', $alumni->id)->get() as $jfp) {
                if (! JobFairParticipant::where('job_fair_id', $jfp->job_fair_id)->where('alumni_id', $target->id)->exists()) {
                    $jfp->update(['alumni_id' => $target->id]);
                }
            }
            foreach (JobFairApplication::where('alumni_id', $alumni->id)->get() as $jfa) {
                if (! JobFairApplication::where('job_fair_company_id', $jfa->job_fair_company_id)->where('alumni_id', $target->id)->exists()) {
                    $jfa->update(['alumni_id' => $target->id]);
                }
            }
            foreach (LowonganRecommendation::where('alumni_id', $alumni->id)->get() as $rec) {
                if (! LowonganRecommendation::where('lowongan_id', $rec->lowongan_id)->where('alumni_id', $target->id)->exists()) {
                    $rec->update(['alumni_id' => $target->id]);
                }
            }
            foreach (TracerInvitation::where('alumni_id', $alumni->id)->get() as $ti) {
                if (! TracerInvitation::where('tracer_period_id', $ti->tracer_period_id)->where('alumni_id', $target->id)->exists()) {
                    $ti->update(['alumni_id' => $target->id]);
                }
            }

            $targetUpdates = [
                'perlu_verifikasi_bkk' => false,
                'verified_at' => $target->verified_at ?? now(),
            ];
            foreach (['kabupaten_kota', 'alamat', 'provinsi', 'keahlian', 'pengalaman'] as $field) {
                if (empty($target->{$field}) && ! empty($alumni->{$field})) {
                    $targetUpdates[$field] = $alumni->{$field};
                }
            }
            $target->update($targetUpdates);

            $srcUser = $alumni->user;
            $tgtUser = $target->user;
            if ($srcUser && $tgtUser) {
                $userUpdates = [];
                if (empty($tgtUser->phone) && ! empty($srcUser->phone)) {
                    $userUpdates['phone'] = $srcUser->phone;
                }
                $tgtEmail = (string) ($tgtUser->email ?? '');
                $srcEmail = (string) ($srcUser->email ?? '');
                if (($tgtEmail === '' || str_ends_with($tgtEmail, '@import.local')) && $srcEmail !== '' && ! str_ends_with($srcEmail, '@import.local')) {
                    $srcEmailClean = $srcEmail;
                    $this->archiveUserForDeletion($srcUser);
                    $userUpdates['email'] = $srcEmailClean;
                    $userUpdates['password'] = $srcUser->password;
                } else {
                    $this->archiveUserForDeletion($srcUser);
                }
                if (! empty($userUpdates)) {
                    $tgtUser->update($userUpdates);
                }
            } elseif ($srcUser) {
                $this->archiveUserForDeletion($srcUser);
            }

            $alumni->update(['nis' => null, 'nisn' => null]);
            $alumni->delete();
        });

        $target->loadMissing('user');
        if ($target->user) {
            $target->user->notify(new BkkNotification(
                'Akun Alumni Digabungkan & Terverifikasi',
                'Staf BKK telah menyinkronkan akun Anda dengan data induk alumni sekolah.',
                route('alumni.dashboard'),
                'success'
            ));
        }

        ActivityLog::record('gabung_alumni', "Menggabungkan data alumni #{$alumni->id} ke data induk #{$target->id} ({$target->user?->name}).", $target);

        return back()->with('success', "Data berhasil digabungkan ke akun induk {$target->user?->name} (NIS: ".($target->nis ?: '-').') dan diverifikasi.');
    }

    public function alumniCreate()
    {
        $this->authorizeManage();
        $jurusans = Jurusan::orderBy('nama')->get();

        return view('admin.alumni.form', [
            'alumni' => new Alumni([
                'status' => 'belum_bekerja',
                'tahun_lulus' => (int) date('Y'),
            ]),
            'jurusans' => $jurusans,
        ]);
    }

    public function alumniStore(Request $request)
    {
        $this->authorizeManage();
        $data = $this->validateAlumniPayload($request);

        $alumni = DB::transaction(function () use ($data) {
            $rawPassword = ! empty($data['password'])
                ? $data['password']
                : (! empty($data['nis']) ? $data['nis'] : Str::random(10));
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'nis' => ! empty($data['nis']) ? $data['nis'] : null,
                'nisn' => ! empty($data['nisn']) ? $data['nisn'] : null,
                'jurusan_id' => $data['jurusan_id'],
                'password' => Hash::make($rawPassword),
                'is_active' => $data['is_active'],
                'email_verified_at' => now(),
            ]);

            $role = Role::firstOrCreate(['name' => 'alumni'], ['display_name' => 'Alumni']);
            $user->roles()->syncWithoutDetaching([$role->id]);

            return Alumni::create($this->alumniAttributes($data, $user->id, true));
        });

        ActivityLog::record('tambah_alumni', 'Menambahkan data alumni: ' . $data['name'], $alumni);

        return redirect()->route('admin.alumni.show', $alumni)
            ->with('success', 'Data alumni berhasil ditambahkan.');
    }

    public function alumniEdit(Alumni $alumni)
    {
        $this->authorizeManage();
        $alumni->load('user');
        $jurusans = Jurusan::orderBy('nama')->get();

        return view('admin.alumni.form', compact('alumni', 'jurusans'));
    }

    public function alumniUpdate(Request $request, Alumni $alumni)
    {
        $this->authorizeManage();
        $data = $this->validateAlumniPayload($request, $alumni);

        DB::transaction(function () use ($alumni, $data) {
            if ($alumni->user) {
                $userPayload = [
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'] ?? null,
                    'nis' => ! empty($data['nis']) ? $data['nis'] : null,
                    'nisn' => ! empty($data['nisn']) ? $data['nisn'] : null,
                    'jurusan_id' => $data['jurusan_id'],
                    'is_active' => $data['is_active'],
                ];
                if (! empty($data['password'])) {
                    $userPayload['password'] = Hash::make($data['password']);
                }
                $alumni->user->update($userPayload);
            }

            $attrs = $this->alumniAttributes($data, $alumni->user_id, false);
            if (! $data['perlu_verifikasi_bkk'] && ! $alumni->verified_at) {
                $attrs['verified_at'] = now();
            }
            $alumni->update($attrs);
        });

        ActivityLog::record('edit_alumni', 'Memperbarui data alumni: ' . $data['name'], $alumni);

        return redirect()->route('admin.alumni.show', $alumni)
            ->with('success', 'Data alumni berhasil diperbarui.');
    }

    public function alumniDestroy(Alumni $alumni)
    {
        $this->authorizeManage();
        $label = $alumni->user?->name ?? ('Alumni #' . $alumni->id);

        DB::transaction(function () use ($alumni) {
            $user = $alumni->user;
            $alumni->update([
                'nis' => null,
                'nisn' => null,
            ]);
            $alumni->delete();
            $this->archiveUserForDeletion($user);
        });

        ActivityLog::record('hapus_alumni', 'Menghapus data alumni: ' . $label);

        return redirect()->route('admin.alumni.index')
            ->with('success', 'Data alumni ' . $label . ' berhasil dihapus.');
    }

    private function validateAlumniPayload(Request $request, ?Alumni $alumni = null): array
    {
        $userId = $alumni?->user_id;
        $alumniId = $alumni?->id;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($userId)],
            'phone' => ['nullable', 'string', 'max:30'],
            'nis' => ['nullable', 'string', 'max:30', Rule::unique('alumnis', 'nis')->ignore($alumniId)],
            'nisn' => ['nullable', 'string', 'max:30', Rule::unique('alumnis', 'nisn')->ignore($alumniId)],
            'jurusan_id' => ['required', 'exists:jurusans,id'],
            'tahun_lulus' => ['required', 'integer', 'min:1990', 'max:2100'],
            'wali_kelas' => ['nullable', 'string', 'max:120'],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'kabupaten_kota' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:bekerja,kuliah,wirausaha,belum_bekerja,lainnya'],
            'pekerjaan' => ['nullable', 'string', 'max:150'],
            'nama_perusahaan' => ['nullable', 'string', 'max:150'],
            'posisi' => ['nullable', 'string', 'max:150'],
            'nama_pt' => ['nullable', 'string', 'max:150'],
            'jurusan_pt' => ['nullable', 'string', 'max:150'],
            'tahun_mulai_kuliah' => ['nullable', 'integer', 'min:1990', 'max:2100'],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
        ]);

        $data['is_siswa_kelas_12'] = $request->boolean('is_siswa_kelas_12');
        $data['perlu_verifikasi_bkk'] = $request->boolean('perlu_verifikasi_bkk');
        $data['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;

        return $data;
    }

    private function alumniAttributes(array $data, ?int $userId, bool $isCreate): array
    {
        $attrs = [
            'jurusan_id' => $data['jurusan_id'],
            'nis' => ! empty($data['nis']) ? $data['nis'] : null,
            'nisn' => ! empty($data['nisn']) ? $data['nisn'] : null,
            'tahun_lulus' => $data['tahun_lulus'],
            'is_siswa_kelas_12' => $data['is_siswa_kelas_12'],
            'perlu_verifikasi_bkk' => $data['perlu_verifikasi_bkk'],
            'wali_kelas' => $data['wali_kelas'] ?? null,
            'jenis_kelamin' => $data['jenis_kelamin'] ?? null,
            'tempat_lahir' => $data['tempat_lahir'] ?? null,
            'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
            'alamat' => $data['alamat'] ?? null,
            'provinsi' => $data['provinsi'] ?? null,
            'kabupaten_kota' => $data['kabupaten_kota'] ?? null,
            'status' => $data['status'],
            'pekerjaan' => $data['pekerjaan'] ?? null,
            'nama_perusahaan' => $data['nama_perusahaan'] ?? null,
            'posisi' => $data['posisi'] ?? null,
            'nama_pt' => $data['nama_pt'] ?? null,
            'jurusan_pt' => $data['jurusan_pt'] ?? null,
            'tahun_mulai_kuliah' => $data['tahun_mulai_kuliah'] ?? null,
        ];

        if ($isCreate) {
            $attrs['user_id'] = $userId;
            if (! $data['perlu_verifikasi_bkk']) {
                $attrs['verified_at'] = now();
            }
        }

        return $attrs;
    }

    private function archiveUserForDeletion(?User $user): void
    {
        if (! $user) {
            return;
        }
        $prefix = 'deleted_' . $user->id . '_' . now()->timestamp . '_';
        $user->update([
            'email' => Str::limit($prefix . $user->email, 250, ''),
            'nis' => null,
            'nisn' => null,
            'is_active' => false,
        ]);
        $user->delete();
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

    public function alumniVerifyBulk(Request $request)
    {
        $this->authorizeManage();
        $data = $request->validate(['tahun_lulus' => ['nullable', 'integer', 'min:1990', 'max:2100']]);

        $q = Alumni::where('perlu_verifikasi_bkk', true);
        if (! empty($data['tahun_lulus'])) {
            $q->where('tahun_lulus', $data['tahun_lulus']);
        }

        $targets = $q->get(['id', 'user_id']);
        if ($targets->isEmpty()) {
            return back()->with('error', 'Tidak ada data alumni yang menunggu verifikasi' . (! empty($data['tahun_lulus']) ? ' pada tahun lulus ' . $data['tahun_lulus'] : '') . '.');
        }

        Alumni::whereIn('id', $targets->pluck('id'))->update([
            'perlu_verifikasi_bkk' => false,
            'verified_at' => now(),
        ]);

        $now = now();
        $userMorph = (new User())->getMorphClass();
        $notifRows = [];
        foreach ($targets->pluck('user_id')->filter()->unique() as $uid) {
            $notifRows[] = [
                'id' => Str::uuid()->toString(),
                'type' => BkkNotification::class,
                'notifiable_type' => $userMorph,
                'notifiable_id' => $uid,
                'data' => json_encode([
                    'title' => 'Data Alumni Terverifikasi BKK',
                    'message' => 'Staf BKK telah memverifikasi status kelulusan akun Anda.',
                    'url' => route('alumni.dashboard'),
                    'category' => 'success',
                ]),
                'read_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        if (! empty($notifRows)) {
            DB::table('notifications')->insert($notifRows);
        }

        $count = $targets->count();
        ActivityLog::record('verifikasi_alumni_massal', "Memverifikasi {$count} akun alumni secara massal" . (! empty($data['tahun_lulus']) ? " (angkatan {$data['tahun_lulus']})" : '') . '.');

        return back()->with('success', "{$count} data alumni berhasil diverifikasi oleh BKK.");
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

    public function perusahaanCreate(Request $request)
    {
        $this->authorizeManage();

        return view('admin.perusahaan.form', [
            'perusahaan' => new Perusahaan([
                'jenis_mitra' => 'perusahaan',
                'status_verifikasi' => 'disetujui',
                'nama_perusahaan' => $request->query('nama'),
                'bidang_usaha' => $request->query('bidang'),
                'kota' => $request->query('kota'),
                'alamat' => $request->query('alamat'),
                'nama_pic' => $request->query('pic'),
                'jabatan_pic' => $request->query('jabatan'),
                'no_pic' => $request->query('telp'),
                'email_pic' => $request->query('email'),
            ]),
        ]);
    }

    public function perusahaanStore(Request $request)
    {
        $this->authorizeManage();
        $data = $this->validatePerusahaanPayload($request);

        $perusahaan = DB::transaction(function () use ($request, $data) {
            $rawPassword = ! empty($data['password']) ? $data['password'] : Str::random(12);
            $user = User::create([
                'name' => ! empty($data['nama_pic']) ? $data['nama_pic'] : $data['nama_perusahaan'],
                'email' => $data['user_email'],
                'phone' => $data['user_phone'] ?? ($data['no_pic'] ?? null),
                'password' => Hash::make($rawPassword),
                'is_active' => $data['is_active'],
                'email_verified_at' => now(),
            ]);

            $role = Role::firstOrCreate(['name' => 'perusahaan'], ['display_name' => 'Perusahaan Mitra']);
            $user->roles()->syncWithoutDetaching([$role->id]);

            $attrs = $this->perusahaanAttributes($data);
            $attrs['user_id'] = $user->id;
            if ($request->hasFile('logo')) {
                $attrs['logo_path'] = app(\App\Services\ImageService::class)->storeAsWebp($request->file('logo'), 'company-logos', 'public', 400, 88)['path'];
            }
            if ($data['status_verifikasi'] === 'disetujui') {
                $attrs['diverifikasi_pada'] = now();
            }

            return Perusahaan::create($attrs);
        });

        ActivityLog::record('tambah_perusahaan', 'Menambahkan perusahaan mitra: ' . $perusahaan->nama_perusahaan, $perusahaan);

        return redirect()->route('admin.perusahaan.index')
            ->with('success', 'Data perusahaan / LPK mitra berhasil ditambahkan.');
    }

    public function perusahaanEdit(Perusahaan $perusahaan)
    {
        $this->authorizeManage();
        $perusahaan->load('user');

        return view('admin.perusahaan.form', compact('perusahaan'));
    }

    public function perusahaanUpdate(Request $request, Perusahaan $perusahaan)
    {
        $this->authorizeManage();
        $data = $this->validatePerusahaanPayload($request, $perusahaan);

        DB::transaction(function () use ($request, $perusahaan, $data) {
            if ($perusahaan->user) {
                $userPayload = [
                    'name' => ! empty($data['nama_pic']) ? $data['nama_pic'] : $data['nama_perusahaan'],
                    'email' => $data['user_email'],
                    'phone' => $data['user_phone'] ?? ($data['no_pic'] ?? null),
                    'is_active' => $data['is_active'],
                ];
                if (! empty($data['password'])) {
                    $userPayload['password'] = Hash::make($data['password']);
                }
                $perusahaan->user->update($userPayload);
            }

            $attrs = $this->perusahaanAttributes($data);
            if ($request->boolean('remove_logo') && $perusahaan->logo_path) {
                Storage::disk('public')->delete($perusahaan->logo_path);
                $attrs['logo_path'] = null;
            }
            if ($request->hasFile('logo')) {
                if ($perusahaan->logo_path) {
                    Storage::disk('public')->delete($perusahaan->logo_path);
                }
                $attrs['logo_path'] = app(\App\Services\ImageService::class)->storeAsWebp($request->file('logo'), 'company-logos', 'public', 400, 88)['path'];
            }
            if ($data['status_verifikasi'] === 'disetujui' && ! $perusahaan->diverifikasi_pada) {
                $attrs['diverifikasi_pada'] = now();
            }
            $perusahaan->update($attrs);
        });

        ActivityLog::record('edit_perusahaan', 'Memperbarui data perusahaan: ' . $perusahaan->nama_perusahaan, $perusahaan);

        return redirect()->route('admin.perusahaan.index')
            ->with('success', 'Data perusahaan ' . $perusahaan->nama_perusahaan . ' berhasil diperbarui.');
    }

    public function perusahaanDestroy(Perusahaan $perusahaan)
    {
        $this->authorizeManage();
        $nama = $perusahaan->nama_perusahaan;

        DB::transaction(function () use ($perusahaan) {
            $perusahaan->lowongans()->where('status', '!=', 'ditutup')->update(['status' => 'ditutup']);

            foreach ($perusahaan->members()->with('user')->get() as $member) {
                $this->archiveUserForDeletion($member->user);
                $member->delete();
            }

            $owner = $perusahaan->user;
            $perusahaan->delete();
            $this->archiveUserForDeletion($owner);
        });

        ActivityLog::record('hapus_perusahaan', 'Menghapus data perusahaan: ' . $nama);

        return redirect()->route('admin.perusahaan.index')
            ->with('success', 'Perusahaan ' . $nama . ' berhasil dihapus dan lowongan aktifnya ditutup.');
    }

    private function validatePerusahaanPayload(Request $request, ?Perusahaan $perusahaan = null): array
    {
        $userId = $perusahaan?->user_id;

        $data = $request->validate([
            'nama_perusahaan' => ['required', 'string', 'max:180'],
            'jenis_mitra' => ['required', 'in:perusahaan,lpk'],
            'nib' => ['nullable', 'string', 'max:60'],
            'nomor_izin_lpk' => ['nullable', 'string', 'max:100'],
            'negara_tujuan' => ['nullable', 'string', 'max:100'],
            'bidang_usaha' => ['nullable', 'string', 'max:150'],
            'website' => ['nullable', 'string', 'max:255'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'kota' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'nama_pic' => ['nullable', 'string', 'max:120'],
            'jabatan_pic' => ['nullable', 'string', 'max:100'],
            'no_pic' => ['nullable', 'string', 'max:30'],
            'email_pic' => ['nullable', 'email', 'max:150'],
            'status_verifikasi' => ['required', 'in:pending,disetujui,ditolak'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'user_email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($userId)],
            'user_phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
        ]);

        $data['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;

        return $data;
    }

    private function perusahaanAttributes(array $data): array
    {
        return [
            'nama_perusahaan' => $data['nama_perusahaan'],
            'jenis_mitra' => $data['jenis_mitra'],
            'nib' => $data['nib'] ?? null,
            'nomor_izin_lpk' => $data['jenis_mitra'] === 'lpk' ? ($data['nomor_izin_lpk'] ?? null) : null,
            'negara_tujuan' => $data['jenis_mitra'] === 'lpk' ? ($data['negara_tujuan'] ?? null) : null,
            'bidang_usaha' => $data['bidang_usaha'] ?? null,
            'website' => $data['website'] ?? null,
            'alamat' => $data['alamat'] ?? null,
            'kota' => $data['kota'] ?? null,
            'provinsi' => $data['provinsi'] ?? null,
            'deskripsi' => $data['deskripsi'] ?? null,
            'nama_pic' => $data['nama_pic'] ?? null,
            'jabatan_pic' => $data['jabatan_pic'] ?? null,
            'no_pic' => $data['no_pic'] ?? null,
            'email_pic' => $data['email_pic'] ?? $data['user_email'],
            'status_verifikasi' => $data['status_verifikasi'],
        ];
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

    public function contactMessagesDestroy(ContactMessage $message)
    {
        $this->authorizeManage();
        $subject = $message->subjek;
        $message->delete();

        ActivityLog::record('hapus_pesan_kontak', 'Menghapus pesan kontak: ' . $subject);

        return back()->with('success', 'Pesan kontak berhasil dihapus.');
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
            \App\Models\JobFairParticipant::whereNotNull('umum_cv_path')->pluck('umum_cv_path')->all(),
            Alumni::whereNotNull('portofolio_path')->pluck('portofolio_path')->all(),
            \App\Models\LamaranDocument::whereNotNull('file_path')->pluck('file_path')->all()
        );
        $referencedPublic = array_merge(
            Lowongan::whereNotNull('brosur_path')->pluck('brosur_path')->all(),
            Perusahaan::whereNotNull('logo_path')->pluck('logo_path')->all(),
            Post::whereNotNull('gambar_path')->pluck('gambar_path')->all(),
            Gallery::whereNotNull('gambar_path')->pluck('gambar_path')->all(),
            SiteSetting::whereIn('key', ['logo_path', 'bkk_logo_path'])->pluck('value')->filter()->all()
        );

        $deleted = 0;
        foreach (['sertifikat', 'jobfair-umum-cv', 'portofolio', 'onboarding'] as $localDir) {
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
