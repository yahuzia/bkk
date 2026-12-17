@extends('layouts.app')

@section('title', 'Kontak BKK')

@section('content')
<div class="max-w-4xl mx-auto grid grid-cols-1 lg:grid-cols-5 gap-6">
    <div class="card lg:col-span-2 space-y-4">
        <div>
            <span class="badge badge-blue mb-2">Hubungi BKK</span>
            <h1 class="text-xl font-bold text-slate-900">{{ config('school.name') }}</h1>
            <p class="text-xs text-slate-600 mt-1">Tim Hubin bagian BKK siap membantu alumni, calon mitra industri, dan masyarakat.</p>
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 text-xs space-y-1.5 text-slate-600">
            <div class="font-bold text-slate-900"><i class="fas fa-map-marker-alt text-brand-600 mr-1.5"></i>Alamat</div>
            <p>{{ config('school.address') }}</p>
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 text-xs space-y-1 text-slate-600">
            <div class="font-bold text-slate-900 mb-1"><i class="fas fa-envelope text-brand-600 mr-1.5"></i>Kontak Resmi</div>
            <p>Email BKK: <strong class="text-slate-800">{{ config('school.bkk_email') }}</strong></p>
            <p>Email Sekolah: <strong class="text-slate-800">{{ config('school.email') }}</strong></p>
            <p>Telepon: <strong class="text-slate-800">{{ config('school.phone') }}</strong></p>
        </div>
        <a href="{{ route('bantuan') }}" class="btn-secondary w-full text-xs">Buka Pusat Bantuan / FAQ</a>
    </div>

    <div class="card lg:col-span-3">
        <h2 class="text-lg font-bold text-slate-900 mb-1">Kirim Pesan ke Tim BKK</h2>
        <p class="text-xs text-slate-500 mb-4">Gunakan formulir ini untuk pengajuan kerja sama, bantuan akun, atau pertanyaan tracer study.</p>

        <form method="POST" action="{{ route('kontak.submit') }}" class="space-y-3.5">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="label">Nama Lengkap *</label>
                    <input class="input" name="nama" value="{{ old('nama', auth()->user()?->name) }}" required>
                    @error('nama')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Email *</label>
                    <input class="input" type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" required>
                    @error('email')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="label">No. HP / WhatsApp</label>
                    <input class="input" name="telepon" value="{{ old('telepon', auth()->user()?->phone) }}">
                </div>
                <div>
                    <label class="label">Subjek *</label>
                    <input class="input" name="subjek" value="{{ old('subjek') }}" placeholder="Contoh: Kerja sama lowongan" required>
                    @error('subjek')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label class="label">Pesan *</label>
                <textarea class="input" name="pesan" rows="4" required>{{ old('pesan') }}</textarea>
                @error('pesan')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn-primary"><i class="fas fa-paper-plane"></i><span>Kirim Pesan</span></button>
        </form>
    </div>
</div>
@endsection
