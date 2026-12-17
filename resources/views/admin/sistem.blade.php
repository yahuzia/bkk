@extends('layouts.app')

@section('title', 'Backup & Pemeliharaan Sistem')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Backup &amp; Pemeliharaan Penyimpanan</h1>
    <p class="text-sm text-slate-600">Unduh cadangan database berkala, pantau kapasitas ruang penyimpanan, dan bersihkan berkas yatim.</p>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="card">
        <div class="text-xs text-slate-500">Ukuran Database</div>
        <div class="text-2xl font-bold text-brand-600 tabular-nums mt-1">{{ number_format($dbSize / 1024, 1) }} KB</div>
        <div class="text-xs text-slate-500 mt-1">Driver: {{ strtoupper(config('database.default')) }}</div>
    </div>
    <div class="card">
        <div class="text-xs text-slate-500">Berkas Privat (Sertifikat)</div>
        <div class="text-2xl font-bold text-slate-900 tabular-nums mt-1">{{ number_format($privateBytes / 1048576, 2) }} MB</div>
        <div class="text-xs text-slate-500 mt-1">{{ $privateFiles }} berkas tersimpan</div>
    </div>
    <div class="card">
        <div class="text-xs text-slate-500">Berkas Publik (Brosur, Berita, Galeri)</div>
        <div class="text-2xl font-bold text-slate-900 tabular-nums mt-1">{{ number_format($publicBytes / 1048576, 2) }} MB</div>
        <div class="text-xs text-slate-500 mt-1">{{ $publicFiles }} berkas tersimpan</div>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <div class="card space-y-3">
        <h2 class="text-base font-bold text-slate-900">Cadangan Database (Backup)</h2>
        <p class="text-sm text-slate-600 leading-relaxed">Unduh salinan database untuk arsip sekolah dan uji pemulihan berkala.</p>
        <a href="{{ route('admin.sistem.backup') }}" class="btn-primary"><i class="fas fa-download"></i><span>Unduh Backup Sekarang</span></a>
    </div>

    <div class="card space-y-3">
        <h2 class="text-base font-bold text-slate-900">Pembersihan Berkas Yatim</h2>
        <p class="text-sm text-slate-600 leading-relaxed">Hapus berkas gambar atau sertifikat di penyimpanan yang sudah tidak direferensikan oleh data mana pun.</p>
        <form method="POST" action="{{ route('admin.sistem.cleanup') }}" onsubmit="return confirm('Bersihkan berkas yatim di penyimpanan sekarang?')">
            @csrf
            <button type="submit" class="btn-secondary"><i class="fas fa-broom"></i><span>Bersihkan Berkas Yatim</span></button>
        </form>
    </div>
</div>
@endsection
