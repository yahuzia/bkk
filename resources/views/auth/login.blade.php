@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
<div class="max-w-md mx-auto">
    <div class="card">
        <div class="text-center mb-6">
            <div class="w-12 h-12 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center mx-auto mb-3">
                <i class="fas fa-lock text-lg"></i>
            </div>
            <h1 class="text-2xl font-bold text-slate-900">Masuk ke Portal BKK</h1>
            <p class="text-sm text-slate-500 mt-1">Siswa kelas 12, alumni, perusahaan mitra, dan staf sekolah.</p>
        </div>

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="label">Alamat Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" class="input" required autofocus>
                @error('email')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="password" class="label">Password</label>
                <input type="password" id="password" name="password" class="input" required>
                @error('password')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="flex items-center justify-between text-sm">
                <label class="inline-flex items-center gap-2 text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-brand-600">
                    <span>Ingat saya</span>
                </label>
                <a href="{{ route('password.request') }}" class="text-brand-600 hover:underline font-medium">Lupa password?</a>
            </div>

            <button type="submit" class="w-full btn-primary py-2.5">Masuk</button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-100 text-center space-y-2">
            <p class="text-xs text-slate-500">Belum memiliki akun?</p>
            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('register.alumni') }}" class="btn-secondary text-xs">Daftar Siswa / Alumni</a>
                <a href="{{ route('register.perusahaan') }}" class="btn-secondary text-xs">Daftar Perusahaan</a>
            </div>
        </div>
    </div>
</div>
@endsection
