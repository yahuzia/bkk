@php
    $isLpk = (bool) ($perusahaan?->is_lpk ?? false);
@endphp
@extends('layouts.app')

@section('title', $isLpk ? 'Program & Lowongan LPK' : 'Lowongan Perusahaan')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
    <div>
        <div class="flex flex-wrap items-center gap-2">
            <h1 class="text-2xl font-bold text-slate-900">{{ $isLpk ? 'Program & Lowongan LPK' : 'Lowongan Perusahaan' }}</h1>
            @if($isLpk)
                <span class="badge badge-blue"><i class="fas fa-globe-asia mr-1"></i>LPK Luar Negeri</span>
            @endif
        </div>
        <p class="text-sm text-slate-600">
            {{ auth()->user()->isPerusahaanAdmin() ? 'Kelola program & lowongan dari '.$perusahaan->nama_perusahaan.'.' : 'Tinjau pelamar, seleksi CV, & undang kandidat cocok untuk '.$perusahaan->nama_perusahaan.'.' }}
        </p>
    </div>
    @if(auth()->user()->isPerusahaanAdmin())
        <a href="{{ route('perusahaan.lowongan.create') }}" class="btn-primary"><i class="fas fa-plus"></i><span>{{ $isLpk ? 'Buat Program LPK' : 'Buat Lowongan' }}</span></a>
    @else
        <span class="badge badge-amber self-start sm:self-center">Peran Perekrut: Seleksi Pelamar</span>
    @endif
</div>

@if($perusahaan && empty($perusahaan->logo_path) && auth()->user()->isPerusahaanAdmin())
    <div class="mb-4 bg-sky-50 border border-sky-200 text-sky-900 px-4 py-3 rounded-xl text-xs sm:text-sm flex flex-wrap items-center justify-between gap-3">
        <span><i class="fas fa-image text-sky-600 mr-1.5"></i><strong>Logo perusahaan belum diunggah.</strong> Unggah logo di Profil Perusahaan agar lowongan Anda bisa ditayangkan dan tampil lebih profesional.</span>
        <a href="{{ route('perusahaan.profil.edit') }}" class="btn-primary py-1.5 px-3 text-xs">Upload Logo</a>
    </div>
@endif

@if(session('matched_lowongan_id'))
    <div class="mb-4 rounded-xl bg-brand-50 border border-brand-200 px-4 py-3 flex flex-wrap items-center justify-between gap-3 text-sm text-brand-900">
        <span><i class="fas fa-magic text-brand-600 mr-1.5"></i>Lowongan aktif! Sistem langsung menyortir alumni yang CV-nya paling sesuai di Talent Pool.</span>
        <a href="{{ route('perusahaan.talent-pool', ['lowongan_id' => session('matched_lowongan_id')]) }}" class="btn-primary py-1.5 px-3 text-xs">
            Lihat Kandidat Cocok &rarr;
        </a>
    </div>
@endif

<div class="card mb-4">
    <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-3">
        <input class="input md:col-span-2" name="q" value="{{ request('q') }}" placeholder="Cari judul lowongan atau lokasi...">
        <select class="input" name="status">
            <option value="">Semua status</option>
            @foreach(['aktif' => 'Aktif (Tayang)', 'draft' => 'Draft', 'ditutup' => 'Ditutup'] as $v => $l)
                <option value="{{ $v }}" {{ request('status') === $v ? 'selected' : '' }}>{{ $l }}</option>
            @endforeach
        </select>
        <button class="btn-primary" type="submit"><i class="fas fa-search"></i><span>Filter</span></button>
    </form>
</div>

<div class="card">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                    <th class="py-2.5 pr-3">Judul Lowongan</th>
                    <th class="py-2.5 pr-3">Tipe</th>
                    <th class="py-2.5 pr-3">Status</th>
                    <th class="py-2.5 pr-3">Batas</th>
                    <th class="py-2.5 pr-3">Pelamar</th>
                    <th class="py-2.5">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse($lowongans as $l)
                <tr>
                    <td class="py-3 pr-3">
                        <div class="font-semibold text-slate-900">{{ $l->judul }}</div>
                        <div class="text-xs text-slate-500">{{ $l->jurusan->nama ?? 'Semua jurusan' }} &middot; {{ $l->lokasi ?? '-' }}</div>
                    </td>
                    <td class="py-3 pr-3"><span class="badge badge-blue">{{ $l->tipe_label }}</span></td>
                    <td class="py-3 pr-3"><span class="badge {{ $l->status === 'aktif' ? 'badge-green' : ($l->status === 'ditutup' ? 'badge-red' : 'badge-slate') }}">{{ $l->status_label }}</span></td>
                    <td class="py-3 pr-3 text-slate-600 tabular-nums">{{ $l->batas_lamaran ? $l->batas_lamaran->format('d/m/Y') : '-' }}</td>
                    <td class="py-3 pr-3">
                        <a class="inline-flex items-center gap-1 font-semibold text-brand-600 hover:underline" href="{{ route('perusahaan.lowongan.pelamar', $l) }}">
                            <i class="fas fa-users text-xs"></i><span>{{ $l->lamarans_count }} pelamar</span>
                        </a>
                        @if(($l->baru_count ?? 0) > 0)
                            <span class="badge badge-amber ml-1">{{ $l->baru_count }} baru</span>
                        @endif
                    </td>
                    <td class="py-3">
                        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                            <a class="text-brand-600 hover:underline" href="{{ route('perusahaan.lowongan.pelamar', $l) }}">Kelola Pelamar</a>
                            @if($l->status === 'aktif')
                                <a class="text-emerald-700 hover:underline" href="{{ route('perusahaan.talent-pool', ['lowongan_id' => $l->id]) }}">Kandidat Cocok</a>
                            @endif
                            @if(auth()->user()->isPerusahaanAdmin())
                                <form method="POST" action="{{ route('perusahaan.lowongan.toggle', $l) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="{{ $l->status === 'aktif' ? 'text-amber-700' : 'text-emerald-700' }} hover:underline">
                                        {{ $l->status === 'aktif' ? 'Tutup' : 'Tayangkan' }}
                                    </button>
                                </form>
                                <a class="text-brand-600 hover:underline" href="{{ route('perusahaan.lowongan.edit', $l) }}">Edit</a>
                                <form method="POST" action="{{ route('perusahaan.lowongan.extend', $l) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="text-emerald-700 hover:underline">+14 Hari</button>
                                </form>
                                <form method="POST" action="{{ route('perusahaan.lowongan.duplicate', $l) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="text-slate-600 hover:underline">Salin</button>
                                </form>
                                <form method="POST" action="{{ route('perusahaan.lowongan.destroy', $l) }}" class="inline" onsubmit="return confirm('Hapus lowongan ini?')">
                                    @csrf @method('DELETE')
                                    <button class="text-rose-600 hover:underline" type="submit">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-slate-500">Belum ada lowongan. Klik "Buat Lowongan" untuk memulai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
