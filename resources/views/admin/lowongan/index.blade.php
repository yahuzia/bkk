@extends('layouts.app')

@section('title', 'Kelola Lowongan')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Kelola Lowongan</h1>
        <p class="text-sm text-slate-600">Kelola semua lowongan (perusahaan &amp; input admin). Hanya lowongan berstatus <strong>Aktif</strong> yang tampil di halaman publik.</p>
    </div>
    <div class="flex gap-2">
        @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
            <a href="{{ route('admin.lowongan.create') }}" class="btn-primary"><i class="fas fa-plus"></i><span>Tambah Lowongan</span></a>
        @endif
        <a href="{{ route('admin.dashboard') }}" class="btn-secondary">Kembali</a>
    </div>
</div>

<div class="card">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                    <th class="py-2.5 pr-3">Judul</th>
                    <th class="py-2.5 pr-3">Perusahaan</th>
                    <th class="py-2.5 pr-3">Tipe</th>
                    <th class="py-2.5 pr-3">Status</th>
                    <th class="py-2.5 pr-3">Pelamar</th>
                    <th class="py-2.5">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse($lowongans as $l)
                <tr>
                    <td class="py-3 pr-3 font-semibold text-slate-900">{{ $l->judul }}</td>
                    <td class="py-3 pr-3">
                        <div>{{ $l->perusahaan->nama_perusahaan ?? 'BKK/Admin' }}</div>
                        @if($l->perusahaan && $l->perusahaan->status_verifikasi !== 'disetujui')
                            <span class="badge badge-amber mt-0.5">Mitra {{ $l->perusahaan->status_label }}</span>
                        @endif
                    </td>
                    <td class="py-3 pr-3"><span class="badge badge-blue">{{ $l->tipe_label }}</span></td>
                    <td class="py-3 pr-3">
                        <span class="badge {{ $l->status === 'aktif' ? 'badge-green' : ($l->status === 'ditutup' ? 'badge-red' : 'badge-amber') }}">{{ $l->status_label }}</span>
                    </td>
                    <td class="py-3 pr-3"><a class="text-brand-600 hover:underline font-semibold" href="{{ route('admin.lowongan.pelamar', $l) }}">{{ $l->lamarans_count }}</a></td>
                    <td class="py-3">
                        @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
                            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                                <form method="POST" action="{{ route('admin.lowongan.toggle', $l) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="{{ $l->status === 'aktif' ? 'text-amber-700' : 'text-emerald-700' }} hover:underline">
                                        {{ $l->status === 'aktif' ? 'Tutup' : 'Tayangkan' }}
                                    </button>
                                </form>
                                <a class="text-brand-600 hover:underline" href="{{ route('admin.lowongan.edit', $l) }}">Edit</a>
                                <form method="POST" action="{{ route('admin.lowongan.destroy', $l) }}" class="inline" onsubmit="return confirm('Hapus lowongan ini?')">
                                    @csrf @method('DELETE')
                                    <button class="text-rose-600 hover:underline" type="submit">Hapus</button>
                                </form>
                            </div>
                        @else
                            <span class="text-xs text-slate-400">Hanya baca</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-slate-500">Belum ada lowongan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $lowongans->links() }}</div>
</div>
@endsection
