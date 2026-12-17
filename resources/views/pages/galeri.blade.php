@extends('layouts.app')

@section('title', 'Galeri Kegiatan BKK')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Galeri Kegiatan BKK</h1>
    <p class="text-sm text-slate-600 mt-1">Dokumentasi kegiatan job fair, rekrutmen industri, dan pembekalan siswa/alumni.</p>
</div>

@if($galleries->isEmpty())
    <div class="card text-center py-10 text-sm text-slate-500">Belum ada dokumentasi foto yang diunggah.</div>
@else
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-5">
        @foreach($galleries as $g)
            <div class="card p-0 overflow-hidden">
                <img src="{{ route('media.show', $g->gambar_path) }}" alt="{{ $g->judul }}" class="w-full h-52 object-cover">
                <div class="p-4">
                    <div class="text-xs font-semibold text-brand-600">{{ $g->kegiatan ?? 'Kegiatan BKK' }}</div>
                    <h2 class="text-sm font-bold text-slate-900 mt-0.5">{{ $g->judul }}</h2>
                    @if($g->deskripsi)<p class="text-xs text-slate-600 mt-1">{{ $g->deskripsi }}</p>@endif
                    @if($g->tanggal)<div class="text-[11px] text-slate-400 mt-2">{{ $g->tanggal->format('d/m/Y') }}</div>@endif
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt-6">{{ $galleries->links() }}</div>
@endif
@endsection
