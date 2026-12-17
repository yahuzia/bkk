@extends('layouts.app')

@section('title', 'Galeri Kegiatan')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Galeri Kegiatan BKK</h1>
    <p class="text-sm text-slate-600">Unggah dokumentasi job fair, rekrutmen kampus, dan pembekalan lulusan (otomatis dikompres ke WebP).</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="card">
        <h2 class="text-base font-bold text-slate-900 mb-3">Unggah Foto</h2>
        <form method="POST" action="{{ route('admin.galeri.store') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <div><label class="label">Judul Foto *</label><input class="input" name="judul" required></div>
            <div><label class="label">Nama Kegiatan / Album</label><input class="input" name="kegiatan" placeholder="Contoh: Job Fair 2026"></div>
            <div><label class="label">Tanggal</label><input class="input" type="date" name="tanggal" value="{{ date('Y-m-d') }}"></div>
            <div><label class="label">Keterangan</label><textarea class="input" name="deskripsi" rows="2"></textarea></div>
            <div><label class="label">File Gambar *</label><input class="input" type="file" name="gambar" accept="image/jpeg,image/png,image/webp" required></div>
            <button type="submit" class="btn-primary w-full">Unggah Foto</button>
        </form>
    </div>

    <div class="card lg:col-span-2">
        @if($galleries->isEmpty())
            <div class="py-10 text-center text-sm text-slate-500">Belum ada foto kegiatan.</div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach($galleries as $g)
                    <div class="border border-slate-200 rounded-xl overflow-hidden bg-slate-50">
                        <img src="{{ route('media.show', $g->gambar_path) }}" alt="{{ $g->judul }}" class="w-full h-40 object-cover">
                        <div class="p-3 flex items-start justify-between gap-2">
                            <div>
                                <div class="font-semibold text-sm text-slate-900">{{ $g->judul }}</div>
                                <div class="text-xs text-slate-500">{{ $g->kegiatan ?? 'Kegiatan BKK' }} &middot; {{ optional($g->tanggal)->format('d/m/Y') }}</div>
                            </div>
                            <form method="POST" action="{{ route('admin.galeri.destroy', $g) }}" onsubmit="return confirm('Hapus foto ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-4">{{ $galleries->links() }}</div>
        @endif
    </div>
</div>
@endsection
