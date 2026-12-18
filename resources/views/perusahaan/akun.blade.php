@extends('layouts.app')
@section('title', 'Akun & Password Saya')

@section('content')
<div class="max-w-xl mx-auto">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Akun &amp; Password Saya</h1>
            <p class="text-sm text-slate-600">
                {{ $perusahaan->nama_perusahaan }} &middot;
                Peran: <span class="font-semibold">{{ $teamRole === 'owner' ? 'Akun Utama (Owner)' : ($teamRole === 'admin_perusahaan' ? 'Admin Perusahaan' : 'Perekrut') }}</span>
            </p>
        </div>
        <a href="{{ route('perusahaan.dashboard') }}" class="btn-secondary">Kembali</a>
    </div>

    @if($errors->any())
        <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('perusahaan.akun.update') }}" class="card space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label class="label">Email Login</label>
            <input class="input bg-slate-50 text-slate-500" value="{{ $user->email }}" disabled>
        </div>

        <div>
            <label class="label">Nama Lengkap <span class="text-rose-600">*</span></label>
            <input class="input" name="name" value="{{ old('name', $user->name) }}" required>
        </div>

        <div>
            <label class="label">No. HP / WhatsApp</label>
            <input class="input" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="08...">
        </div>

        <div class="pt-3 border-t border-slate-100 space-y-3">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Ubah Password (Opsional)</div>
            <div>
                <label class="label">Password Baru</label>
                <input class="input" type="password" name="password" placeholder="Kosongkan jika tidak mengubah password (min. 8 karakter)">
            </div>
            <div>
                <label class="label">Konfirmasi Password Baru</label>
                <input class="input" type="password" name="password_confirmation" placeholder="Ulangi password baru">
            </div>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="btn-primary">Simpan Akun</button>
            <a href="{{ route('perusahaan.dashboard') }}" class="btn-secondary">Batal</a>
        </div>
    </form>
</div>
@endsection
