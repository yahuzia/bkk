@extends('layouts.app')

@section('title', 'CV Talenta - '.($alumni->user->name ?? 'Alumni'))

@section('content')
<div class="max-w-4xl mx-auto space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 no-print">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Profil CV Talenta: {{ $alumni->user->name ?? '-' }}</h1>
            <p class="text-xs text-slate-500">{{ $alumni->jurusan->nama ?? '-' }} &middot; Lulus {{ $alumni->tahun_lulus ?? '-' }} &middot; Status: {{ $alumni->status_label }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('perusahaan.talent-pool.cv.download', [$alumni, 'template' => $template ?? 'profesional']) }}" class="btn-primary"><i class="fas fa-file-pdf"></i><span>Unduh PDF CV</span></a>
            @if($alumni?->portofolio_path)
                <a href="{{ route('alumni.portofolio.preview', $alumni) }}" target="_blank" class="btn-secondary"><i class="fas fa-folder-open text-indigo-600"></i><span>Lihat Portofolio (PDF)</span></a>
            @endif
            <button type="button" onclick="window.print()" class="btn-secondary"><i class="fas fa-print"></i><span>Cetak</span></button>
            <a href="{{ route('perusahaan.talent-pool') }}" class="btn-secondary">Kembali</a>
        </div>
    </div>

    <div class="card no-print flex flex-col lg:flex-row lg:items-center justify-between gap-3 py-3.5">
        <div class="inline-flex rounded-xl bg-slate-100 p-1 gap-1 self-start">
            <a href="{{ route('perusahaan.talent-pool.cv', [$alumni, 'template' => 'profesional']) }}"
               class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ ($template ?? 'profesional') === 'profesional' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                Profesional (2 Kolom)
            </a>
            <a href="{{ route('perusahaan.talent-pool.cv', [$alumni, 'template' => 'deskriptif']) }}"
               class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ ($template ?? 'profesional') === 'deskriptif' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                Deskriptif ATS (1 Kolom)
            </a>
        </div>

        <form method="POST" action="{{ route('perusahaan.talent-pool.invite', $alumni) }}" class="flex flex-wrap items-center gap-2 text-xs">
            @csrf
            @if(($activeLowongans ?? collect())->isNotEmpty())
                <select name="lowongan_id" class="input py-1.5 w-48 text-xs">
                    <option value="">-- Tawaran Langsung --</option>
                    @foreach($activeLowongans as $al)
                        <option value="{{ $al->id }}">{{ $al->judul }}</option>
                    @endforeach
                </select>
            @endif
            <input name="posisi_tawaran" class="input py-1.5 w-40 text-xs" placeholder="Posisi tawaran (opsional)">
            <input name="pesan" class="input py-1.5 w-44 text-xs" placeholder="Pesan undangan...">
            <button type="submit" class="btn-primary py-1.5 px-3 text-xs"><i class="fas fa-paper-plane"></i><span>Undang / Tawarkan</span></button>
        </form>
    </div>

    <div class="card print-plain">
        @include('alumni.cv-body', ['alumni' => $alumni, 'selectedSertifikats' => $selectedSertifikats, 'template' => $template ?? 'profesional'])
    </div>
</div>
@endsection
