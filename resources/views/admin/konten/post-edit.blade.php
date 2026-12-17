@extends('layouts.app')
@section('title', 'Edit Konten Publik')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold">Edit Konten Publik</h1>
        <p class="text-sm text-slate-500">Perbarui berita, pengumuman, atau agenda BKK.</p>
    </div>
    <a href="{{ route('admin.posts.index') }}" class="btn-secondary">Kembali</a>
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

<form method="POST" action="{{ route('admin.posts.update', $post) }}" enctype="multipart/form-data" class="card space-y-4 max-w-3xl">
    @csrf
    @method('PUT')

    <div>
        <label class="label">Judul <span class="text-rose-600">*</span></label>
        <input name="judul" value="{{ old('judul', $post->judul) }}" required class="input">
    </div>

    <div class="grid md:grid-cols-2 gap-4">
        <div>
            <label class="label">Kategori <span class="text-rose-600">*</span></label>
            <select name="kategori" class="input">
                <option value="berita" @selected(old('kategori', $post->kategori) === 'berita')>Berita</option>
                <option value="pengumuman" @selected(old('kategori', $post->kategori) === 'pengumuman')>Pengumuman</option>
                <option value="agenda" @selected(old('kategori', $post->kategori) === 'agenda')>Agenda</option>
            </select>
        </div>
        <div>
            <label class="label">Tanggal Acara (opsional)</label>
            <input type="date" name="tanggal_acara" value="{{ old('tanggal_acara', optional($post->tanggal_acara)->format('Y-m-d')) }}" class="input">
        </div>
    </div>

    <div>
        <label class="label">Ringkasan Singkat</label>
        <textarea name="ringkasan" rows="2" class="input">{{ old('ringkasan', $post->ringkasan) }}</textarea>
    </div>

    <div>
        <label class="label">Isi Konten <span class="text-rose-600">*</span></label>
        <textarea name="konten" rows="8" required class="input">{{ old('konten', $post->konten) }}</textarea>
    </div>

    <div class="space-y-2">
        <label class="label">Gambar Cover (Opsional, otomatis dikompres WebP)</label>
        @if($post->gambar_path)
            <div class="flex flex-wrap items-center gap-4">
                <img src="{{ asset('storage/' . $post->gambar_path) }}" alt="{{ $post->judul }}" class="h-20 w-32 object-cover rounded-lg border border-slate-200">
                <label class="inline-flex items-center gap-2 text-xs text-rose-700">
                    <input type="checkbox" name="remove_gambar" value="1">
                    Hapus gambar cover saat ini
                </label>
            </div>
        @endif
        <input type="file" name="gambar" accept="image/*" class="input text-xs">
    </div>

    <label class="inline-flex items-center gap-2 text-sm">
        <input type="hidden" name="is_published" value="0">
        <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $post->is_published))>
        Publikasikan sekarang (tampil di halaman publik)
    </label>

    <div class="flex items-center gap-3 pt-2">
        <button type="submit" class="btn-primary">Simpan Perubahan</button>
        <a href="{{ route('admin.posts.index') }}" class="btn-secondary">Batal</a>
    </div>
</form>
@endsection
