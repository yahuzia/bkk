<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Alumni;
use App\Models\Jurusan;
use App\Models\Perusahaan;
use App\Models\Role;
use App\Models\User;
use App\Notifications\BkkNotification;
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
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'nis' => ['required', 'string', 'max:30'],
            'nisn' => ['required', 'string', 'max:30'],
            'jurusan_id' => ['required', 'exists:jurusans,id'],
            'tahun_lulus' => ['required', 'integer', 'min:2000', 'max:'.(date('Y') + 1)],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'data_consent' => ['accepted'],
        ], [
            'data_consent.accepted' => 'Anda harus menyetujui penggunaan data sesuai kebijakan privasi.',
        ]);

        // Cek apakah alumni sudah ada dari hasil impor CSV yang belum diklaim (data_consent = false)
        $existingAlumni = Alumni::with('user')
            ->where('nis', $request->nis)
            ->where('nisn', $request->nisn)
            ->first();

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
                'is_siswa_kelas_12' => $request->boolean('is_siswa_kelas_12'),
            ]);
            \App\Models\TracerInvitation::syncActiveForAlumni($existingAlumni->fresh());

            Auth::login($user);
            $request->session()->regenerate();
            ActivityLog::record('klaim_alumni', 'Alumni mengaktifkan akun impor: '.$user->name, $user);

            return redirect()->route('alumni.dashboard')->with('success', 'Data alumni ditemukan dan akun Anda berhasil diaktifkan.');
        }

        // Validasi unik untuk pendaftaran baru
        $validated = $request->validate([
            'email' => ['unique:users,email'],
            'nis' => ['unique:alumnis,nis', 'unique:users,nis'],
            'nisn' => ['unique:alumnis,nisn', 'unique:users,nisn'],
        ], [
            'nis.unique' => 'NIS sudah terdaftar. Jika data Anda diimpor BKK, pastikan NIS dan NISN cocok.',
            'nisn.unique' => 'NISN sudah terdaftar. Jika data Anda diimpor BKK, pastikan NIS dan NISN cocok.',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $validated['email'],
            'phone' => $request->phone,
            'nis' => $validated['nis'],
            'nisn' => $validated['nisn'],
            'password' => Hash::make($request->password),
            'is_active' => true,
            'data_consent' => true,
            'data_consent_at' => now(),
        ]);

        $role = Role::where('name', 'alumni')->first();
        if ($role) {
            $user->roles()->attach($role->id);
        }

        $createdAlumni = Alumni::create([
            'user_id' => $user->id,
            'jurusan_id' => $request->jurusan_id,
            'tahun_lulus' => $request->tahun_lulus,
            'is_siswa_kelas_12' => $request->boolean('is_siswa_kelas_12'),
            'nis' => $validated['nis'],
            'nisn' => $validated['nisn'],
            'status' => 'belum_bekerja',
        ]);
        \App\Models\TracerInvitation::syncActiveForAlumni($createdAlumni);

        Auth::login($user);
        $request->session()->regenerate();
        ActivityLog::record('register_alumni', 'Alumni baru mendaftar: '.$user->name, $user);

        return redirect()->route('alumni.dashboard')->with('success', 'Pendaftaran berhasil. Selamat datang di BKK Sekolah.');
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

        $perusahaan = Perusahaan::create([
            'user_id' => $user->id,
            'nama_perusahaan' => $validated['nama_perusahaan'],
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
