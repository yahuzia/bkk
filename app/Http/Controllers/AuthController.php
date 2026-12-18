<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Alumni;
use App\Models\Jurusan;
use App\Models\Perusahaan;
use App\Models\Role;
use App\Models\User;
use App\Notifications\BkkNotification;
use App\Services\ImageService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = Str::lower($credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            return back()->withErrors(['email' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik."])->onlyInput('email');
        }

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            RateLimiter::clear($key);
            $request->session()->regenerate();

            $user = Auth::user();
            if (! $user->is_active) {
                Auth::logout();
                return back()->withErrors(['email' => 'Akun Anda tidak aktif. Hubungi admin BKK.']);
            }

            if ($user->hasAnyRole(['admin', 'staff_bkk', 'kepala_sekolah', 'guru_kaprog'])) {
                return redirect()->intended(route('admin.dashboard'));
            }
            if ($user->hasRole('alumni')) {
                return redirect()->intended(route('alumni.dashboard'));
            }
            if ($user->hasRole('perusahaan')) {
                return redirect()->intended(route('perusahaan.dashboard'));
            }

            return redirect()->intended(route('dashboard'));
        }

        RateLimiter::hit($key, 60);

        return back()
            ->withErrors(['email' => 'Email atau password tidak sesuai.'])
            ->onlyInput('email');
    }

    public function showAlumniRegisterForm()
    {
        $jurusans = Jurusan::orderBy('nama')->get();
        return view('auth.register-alumni', compact('jurusans'));
    }

    public function registerAlumni(Request $request)
    {
        $lupaNis = $request->boolean('lupa_nis_nisn');

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'nis' => [$lupaNis ? 'nullable' : 'required', 'string', 'max:30'],
            'nisn' => [$lupaNis ? 'nullable' : 'required', 'string', 'max:30'],
            'tanggal_lahir' => [$lupaNis ? 'required' : 'nullable', 'date', 'before:today'],
            'jurusan_id' => ['required', 'exists:jurusans,id'],
            'tahun_lulus' => ['required', 'integer', 'min:2000', 'max:'.(date('Y') + 1)],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'data_consent' => ['accepted'],
        ], [
            'data_consent.accepted' => 'Anda harus menyetujui penggunaan data sesuai kebijakan privasi.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi apabila Anda lupa NIS / NISN agar BKK dapat memverifikasi data.',
        ]);

        $nisClean = trim((string) $request->nis) ?: null;
        $nisnClean = trim((string) $request->nisn) ?: null;

        // Cek apakah alumni sudah ada dari hasil impor CSV yang belum diklaim (data_consent = false)
        $existingAlumni = null;
        if ($nisClean && $nisnClean) {
            $existingAlumni = Alumni::with('user')
                ->where('nis', $nisClean)
                ->where('nisn', $nisnClean)
                ->first();
        } elseif ($lupaNis) {
            $candidates = Alumni::with('user')
                ->where('jurusan_id', $request->jurusan_id)
                ->where('tahun_lulus', $request->tahun_lulus)
                ->whereHas('user', fn ($u) => $u->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($request->name))])->where('data_consent', false))
                ->get();

            $matched = $candidates->filter(function (Alumni $a) use ($request) {
                return ! $a->tanggal_lahir || $a->tanggal_lahir->toDateString() === $request->tanggal_lahir;
            });
            if ($matched->count() === 1) {
                $existingAlumni = $matched->first();
            }
        }

        if ($existingAlumni && $existingAlumni->user && ! $existingAlumni->user->data_consent) {
            $user = $existingAlumni->user;
            $emailUsedByOther = User::where('email', $request->email)->where('id', '!=', $user->id)->exists();
            if ($emailUsedByOther) {
                return back()->withErrors(['email' => 'Email sudah digunakan akun lain.'])->withInput();
            }

            $user->update([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => Hash::make($request->password),
                'is_active' => true,
                'data_consent' => true,
                'data_consent_at' => now(),
            ]);

            $existingAlumni->update([
                'jurusan_id' => $request->jurusan_id,
                'tahun_lulus' => $request->tahun_lulus,
                'tanggal_lahir' => $request->tanggal_lahir ?: $existingAlumni->tanggal_lahir,
                'is_siswa_kelas_12' => $request->boolean('is_siswa_kelas_12'),
                'perlu_verifikasi_bkk' => false,
                'verified_at' => now(),
            ]);
            \App\Models\TracerInvitation::syncActiveForAlumni($existingAlumni->fresh());

            Auth::login($user);
            $request->session()->regenerate();
            ActivityLog::record('klaim_alumni', 'Alumni mengaktifkan akun impor: '.$user->name, $user);

            return redirect()->route('alumni.dashboard')->with('success', 'Data alumni ditemukan dan akun Anda berhasil diaktifkan.');
        }

        // Validasi unik untuk pendaftaran baru
        $uniqueRules = ['email' => ['unique:users,email']];
        if ($nisClean) {
            $uniqueRules['nis'] = ['unique:alumnis,nis', 'unique:users,nis'];
        }
        if ($nisnClean) {
            $uniqueRules['nisn'] = ['unique:alumnis,nisn', 'unique:users,nisn'];
        }
        $validated = $request->validate($uniqueRules, [
            'nis.unique' => 'NIS sudah terdaftar. Jika data Anda diimpor BKK, pastikan NIS dan NISN cocok.',
            'nisn.unique' => 'NISN sudah terdaftar. Jika data Anda diimpor BKK, pastikan NIS dan NISN cocok.',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $validated['email'],
            'phone' => $request->phone,
            'nis' => $nisClean,
            'nisn' => $nisnClean,
            'password' => Hash::make($request->password),
            'is_active' => true,
            'data_consent' => true,
            'data_consent_at' => now(),
        ]);

        $role = Role::where('name', 'alumni')->first();
        if ($role) {
            $user->roles()->attach($role->id);
        }

        $needsVerify = $lupaNis || ! $nisClean || ! $nisnClean;
        $createdAlumni = Alumni::create([
            'user_id' => $user->id,
            'jurusan_id' => $request->jurusan_id,
            'tahun_lulus' => $request->tahun_lulus,
            'tanggal_lahir' => $request->tanggal_lahir ?: null,
            'is_siswa_kelas_12' => $request->boolean('is_siswa_kelas_12'),
            'perlu_verifikasi_bkk' => $needsVerify,
            'verified_at' => $needsVerify ? null : now(),
            'nis' => $nisClean,
            'nisn' => $nisnClean,
            'status' => 'belum_bekerja',
        ]);
        \App\Models\TracerInvitation::syncActiveForAlumni($createdAlumni);

        if ($needsVerify) {
            User::whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'staff_bkk']))
                ->each(fn (User $staff) => $staff->notify(new BkkNotification(
                    'Verifikasi Alumni Tanpa NIS/NISN',
                    "{$user->name} (angkatan {$request->tahun_lulus}) mendaftar menggunakan opsi lupa NIS/NISN.",
                    route('admin.alumni.show', $createdAlumni),
                    'warning'
                )));
        }

        Auth::login($user);
        $request->session()->regenerate();
        ActivityLog::record('register_alumni', 'Alumni baru mendaftar: '.$user->name.($needsVerify ? ' (tanpa NIS/NISN)' : ''), $user);

        $msg = $needsVerify
            ? 'Pendaftaran berhasil dan akun langsung aktif digunakan sambil menunggu verifikasi data oleh staf BKK.'
            : 'Pendaftaran berhasil. Selamat datang di BKK Sekolah.';

        return redirect()->route('alumni.dashboard')->with('success', $msg);
    }

    public function showPerusahaanRegisterForm()
    {
        return view('auth.register-perusahaan');
    }

    public function registerPerusahaan(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'nama_perusahaan' => ['required', 'string', 'max:255'],
            'jenis_mitra' => ['nullable', 'in:perusahaan,lpk'],
            'nib' => ['nullable', 'string', 'max:100'],
            'nomor_izin_lpk' => ['nullable', 'string', 'max:120'],
            'bidang_usaha' => ['nullable', 'string', 'max:255'],
            'negara_tujuan' => ['nullable', 'string', 'max:150'],
            'alamat' => ['nullable', 'string'],
            'kota' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'nama_pic' => ['required', 'string', 'max:255'],
            'no_pic' => ['nullable', 'string', 'max:30'],
            'deskripsi' => ['nullable', 'string'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'data_consent' => ['accepted'],
        ], [
            'data_consent.accepted' => 'Anda harus menyetujui syarat penggunaan dan kebijakan privasi.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'is_active' => true,
            'data_consent' => true,
            'data_consent_at' => now(),
        ]);

        $role = Role::where('name', 'perusahaan')->first();
        if ($role) {
            $user->roles()->attach($role->id);
        }

        $logoPath = null;
        if ($request->hasFile('logo')) {
            $logoPath = app(ImageService::class)->storeAsWebp($request->file('logo'), 'company-logos', 'public', 400, 88)['path'];
        }

        $perusahaan = Perusahaan::create([
            'user_id' => $user->id,
            'nama_perusahaan' => $validated['nama_perusahaan'],
            'logo_path' => $logoPath,
            'jenis_mitra' => $validated['jenis_mitra'] ?? 'perusahaan',
            'nib' => $validated['nib'] ?? null,
            'nomor_izin_lpk' => $validated['nomor_izin_lpk'] ?? null,
            'bidang_usaha' => $validated['bidang_usaha'] ?? null,
            'negara_tujuan' => $validated['negara_tujuan'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
            'kota' => $validated['kota'] ?? null,
            'provinsi' => $validated['provinsi'] ?? null,
            'nama_pic' => $validated['nama_pic'],
            'email_pic' => $validated['email'],
            'no_pic' => $validated['no_pic'] ?? null,
            'deskripsi' => $validated['deskripsi'] ?? null,
            'status_verifikasi' => 'pending',
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        ActivityLog::record('register_perusahaan', 'Perusahaan baru mendaftar: '.$perusahaan->nama_perusahaan, $user);

        User::whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'staff_bkk']))
            ->each(fn (User $staff) => $staff->notify(new BkkNotification(
                'Pendaftaran Perusahaan Baru',
                "{$perusahaan->nama_perusahaan} menunggu verifikasi staf BKK.",
                route('admin.perusahaan.index'),
                'warning'
            )));

        return redirect()->route('perusahaan.dashboard')->with('success', 'Pendaftaran perusahaan berhasil. Akun Anda menunggu verifikasi staf BKK.');
    }

    public function showForgotPasswordForm()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
            ? back()->with('success', 'Tautan reset password telah diproses ke email Anda (jika terdaftar).')
            : back()->withErrors(['email' => __($status)]);
    }

    public function showResetPasswordForm(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));
                $user->save();
                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', 'Password berhasil diperbarui. Silakan masuk.')
            : back()->withErrors(['email' => [__($status)]]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }
}
