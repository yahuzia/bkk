@extends('layouts.app')

@section('title', 'Lupa Password')

@section('content')
<div class="max-w-md mx-auto">
    <div class="card">
        <h1 class="text-2xl font-bold text-slate-900 mb-1">Reset Password</h1>
        <p class="text-sm text-slate-500 mb-5">Masukkan alamat email akun Anda untuk menerima tautan reset password.</p>

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="label">Email Terdaftar</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" class="input" required autofocus>
                @error('email')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="w-full btn-primary">Kirim Tautan Reset</button>
        </form>

        <div class="mt-6 bg-slate-50 border border-slate-200 rounded-xl p-4 text-xs text-slate-600 space-y-1">
            <div class="font-bold text-slate-800">Butuh bantuan manual?</div>
            <div>Email BKK: {{ config('school.bkk_email') }}</div>
            <div>Telepon: {{ config('school.phone') }}</div>
        </div>

        <div class="mt-4 text-center">
            <a href="{{ route('login') }}" class="text-sm font-semibold text-brand-600 hover:underline">&larr; Kembali ke Login</a>
        </div>
    </div>
</div>
@endsection
