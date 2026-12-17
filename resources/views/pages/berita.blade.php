@extends('layouts.app')

@section('title', 'Berita & Agenda BKK')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Berita, Pengumuman &amp; Agenda</h1>
        <p class="text-sm text-slate-600 mt-1">Informasi resmi BKK, jadwal seleksi industri, dan agenda kegiatan sekolah.</p>
    </div>
    <div class="flex gap-1.5 text-xs font-semibold">
        <a href="{{ route('berita.publik') }}" class="px-3 py-1.5 rounded-lg {{ !request('kategori') ? 'bg-brand-600 text-white' : 'bg-white border border-slate-200 text-slate-700' }}">Semua</a>
        <a href="{{ route('berita.publik', ['kategori' => 'berita']) }}" class="px-3 py-1.5 rounded-lg {{ request('kategori') === 'berita' ? 'bg-brand-600 text-white' : 'bg-white border border-slate-200 text-slate-700' }}">Berita</a>
        <a href="{{ route('berita.publik', ['kategori' => 'pengumuman']) }}" class="px-3 py-1.5 rounded-lg {{ request('kategori') === 'pengumuman' ? 'bg-brand-600 text-white' : 'bg-white border border-slate-200 text-slate-700' }}">Pengumuman</a>
        <a href="{{ route('berita.publik', ['kategori' => 'agenda']) }}" class="px-3 py-1.5 rounded-lg {{ request('kategori') === 'agenda' ? 'bg-brand-600 text-white' : 'bg-white border border-slate-200 text-slate-700' }}">Agenda</a>
    </div>
</div>

@if($posts->isEmpty())
    <div class="card text-center py-10 text-sm text-slate-500">Belum ada berita atau agenda yang diterbitkan.</div>
@else
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        @foreach($posts as $p)
            <a href="{{ route('berita.show', $p->slug) }}" class="card p-0 overflow-hidden hover:border-brand-500 transition-colors flex flex-col">
                @if($p->gambar_path)
                    <img src="{{ route('media.show', $p->gambar_path) }}" alt="{{ $p->judul }}" class="w-full h-44 object-cover">
                @endif
                <div class="p-5 flex-1 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="badge badge-blue">{{ $p->kategori_label }}</span>
                            <span class="text-xs text-slate-400">{{ $p->tanggal_acara ? $p->tanggal_acara->format('d/m/Y') : $p->created_at->format('d/m/Y') }}</span>
                        </div>
                        <h2 class="text-base font-bold text-slate-900">{{ $p->judul }}</h2>
                        <p class="text-xs text-slate-600 mt-2 leading-relaxed">{{ $p->ringkasan }}</p>
                    </div>
                    <span class="text-xs font-semibold text-brand-600 mt-4 inline-block">Baca selengkapnya &rarr;</span>
                </div>
            </a>
        @endforeach
    </div>
    <div class="mt-6">{{ $posts->links() }}</div>
@endif
@endsection
