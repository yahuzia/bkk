@extends('layouts.app')

@section('title', 'Berita, Pengumuman & Agenda')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Berita, Pengumuman &amp; Agenda</h1>
    <p class="text-sm text-slate-600">Publikasikan informasi kegiatan BKK, panggilan tes, dan agenda sekolah.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="card">
        <h2 class="text-base font-bold text-slate-900 mb-3">Buat Konten Baru</h2>
        <form method="POST" action="{{ route('admin.posts.store') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <div>
                <label class="label">Judul *</label>
                <input class="input" name="judul" required>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="label">Kategori *</label>
                    <select class="input" name="kategori">
                        <option value="berita">Berita</option>
                        <option value="pengumuman">Pengumuman</option>
                        <option value="agenda">Agenda</option>
                    </select>
                </div>
                <div>
                    <label class="label">Tanggal Acara</label>
                    <input class="input" type="date" name="tanggal_acara">
                </div>
            </div>
            <div>
                <label class="label">Ringkasan Singkat</label>
                <input class="input" name="ringkasan" placeholder="Opsional...">
            </div>
            <div>
                <label class="label">Isi Konten *</label>
                <textarea class="input" name="konten" rows="5" required></textarea>
            </div>
            <div>
                <label class="label">Gambar Sampul (WebP otomatis)</label>
                <input class="input" type="file" name="gambar" accept="image/jpeg,image/png,image/webp">
            </div>
            <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                <input type="checkbox" name="is_published" value="1" checked> Langsung terbitkan
            </label>
            <button type="submit" class="btn-primary w-full">Terbitkan Konten</button>
        </form>
    </div>

    <div class="card lg:col-span-2">
        <div class="divide-y divide-slate-100">
            @forelse($posts as $p)
                <div class="py-3.5 flex items-start justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="badge badge-blue">{{ $p->kategori_label }}</span>
                            @if(!$p->is_published)
                                <span class="badge badge-amber">Draft</span>
                            @endif
                            <span class="text-xs text-slate-400">{{ $p->created_at->format('d/m/Y') }}</span>
                        </div>
                        <a href="{{ route('berita.show', $p->slug) }}" class="font-bold text-slate-900 hover:text-brand-600 block mt-1">{{ $p->judul }}</a>
                        <p class="text-xs text-slate-500 mt-0.5">{{ $p->ringkasan }}</p>
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        <a href="{{ route('admin.posts.edit', $p) }}" class="text-xs font-semibold text-amber-600 hover:underline">Edit</a>
                        <form method="POST" action="{{ route('admin.posts.destroy', $p) }}" onsubmit="return confirm('Hapus konten ini?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="py-8 text-center text-sm text-slate-500">Belum ada berita atau agenda.</div>
            @endforelse
        </div>
        <div class="mt-4">{{ $posts->links() }}</div>
    </div>
</div>
@endsection
