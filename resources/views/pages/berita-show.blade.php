@extends('layouts.app')

@section('title', $post->judul)

@section('content')
<div class="max-w-3xl mx-auto space-y-5">
    <a href="{{ route('berita.publik') }}" class="text-sm font-semibold text-brand-600 hover:underline">&larr; Kembali ke Berita &amp; Agenda</a>

    <article class="card">
        <div class="flex items-center gap-2 mb-3">
            <span class="badge badge-blue">{{ $post->kategori_label }}</span>
            <span class="text-xs text-slate-500">{{ $post->tanggal_acara ? 'Acara: '.$post->tanggal_acara->format('d/m/Y') : $post->created_at->format('d/m/Y') }}</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mb-4">{{ $post->judul }}</h1>
        @if($post->gambar_path)
            <img src="{{ route('media.show', $post->gambar_path) }}" alt="{{ $post->judul }}" class="w-full max-h-96 object-cover rounded-xl border border-slate-200 mb-5">
        @endif
        <div class="text-sm sm:text-base text-slate-700 leading-relaxed whitespace-pre-line">{{ $post->konten }}</div>
    </article>
</div>
@endsection
