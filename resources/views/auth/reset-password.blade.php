@extends('layouts.app')

@section('title', 'Buat Password Baru')

@section('content')
<div class="max-w-md mx-auto">
    <div class="card">
        <h1 class="text-2xl font-bold text-slate-900 mb-1">Buat Password Baru</h1>
        <p class="text-sm text-slate-500 mb-5">Masukkan password baru minimal 8 karakter.</p>

        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div>
                <label class="label" for="email">Email</label>
                <input class="input" type="email" id="email" name="email" value="{{ old('email', $email) }}" required>
                @error('email')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="password">Password Baru</label>
                <input class="input" type="password" id="password" name="password" required>
                @error('password')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="password_confirmation">Konfirmasi Password Baru</label>
                <input class="input" type="password" id="password_confirmation" name="password_confirmation" required>
            </div>
            <button type="submit" class="w-full btn-primary">Simpan Password Baru</button>
        </form>
    </div>
</div>
@endsection
