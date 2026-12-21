@extends('layouts.app')

@section('title', 'Lowongan Kerja')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Lowongan Kerja</h1>
    <p class="text-sm text-slate-600 mt-1">Peluang karier dan magang resmi dari perusahaan mitra BKK tanpa pungutan biaya.</p>
</div>

<div class="mb-6 bg-amber-50 border border-amber-200 text-amber-900 rounded-xl px-4 py-3 text-xs sm:text-sm flex items-start gap-2.5">
    <i class="fas fa-shield-alt text-amber-600 mt-0.5"></i>
    <span><strong>Peringatan Anti-Penipuan:</strong> Perusahaan mitra BKK dilarang memungut biaya apa pun dari pelamar dalam proses rekrutmen. Laporkan ke staf BKK jika menemukan indikasi penipuan.</span>
</div>

<div class="card mb-6">
    <form method="GET" class="grid grid-cols-1 md:grid-cols-7 gap-3">
        <input class="input md:col-span-2" name="q" value="{{ request('q') }}" placeholder="Cari posisi atau perusahaan...">
        <select class="input" name="jurusan_id">
            <option value="">Semua jurusan</option>
            @foreach($jurusans as $j)
                <option value="{{ $j->id }}" {{ request('jurusan_id') == $j->id ? 'selected' : '' }}>{{ $j->nama }}</option>
            @endforeach
        </select>
        <select class="input" name="tipe">
            <option value="">Semua tipe</option>
            <option value="fulltime" {{ request('tipe') == 'fulltime' ? 'selected' : '' }}>Penuh Waktu</option>
            <option value="parttime" {{ request('tipe') == 'parttime' ? 'selected' : '' }}>Paruh Waktu</option>
            <option value="magang" {{ request('tipe') == 'magang' ? 'selected' : '' }}>Magang</option>
            <option value="kontrak" {{ request('tipe') == 'kontrak' ? 'selected' : '' }}>Kontrak</option>
        </select>
        <select class="input" name="penempatan">
            <option value="">Semua penempatan</option>
            <option value="dalam_negeri" {{ request('penempatan') === 'dalam_negeri' ? 'selected' : '' }}>Dalam Negeri</option>
            <option value="luar_negeri" {{ request('penempatan') === 'luar_negeri' ? 'selected' : '' }}>Luar Negeri (LPK)</option>
        </select>
        <input class="input" name="lokasi" value="{{ request('lokasi') }}" placeholder="Kota / negara">
        <button class="btn-primary" type="submit"><i class="fas fa-search"></i><span>Cari</span></button>
    </form>
</div>

@if($lowongans->isEmpty())
    <div class="card text-center py-10 text-slate-500 text-sm">Belum ada lowongan aktif yang sesuai dengan pencarian Anda.</div>
@else
    @php
        $pCount = $lowongans->count();
        $pCols = match (true) {
            $pCount === 1 => 'grid-cols-1',
            $pCount === 2 || $pCount === 4 => 'grid-cols-1 md:grid-cols-2',
            default => 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3',
        };
    @endphp
    <div class="grid {{ $pCols }} gap-4">
        @foreach($lowongans as $l)
            @include('partials.job-card', [
                'job' => $l,
                'showSalary' => true,
                'spotlight' => $pCount === 1,
            ])
        @endforeach
    </div>
    <div class="mt-6">{{ $lowongans->links() }}</div>
@endif
@endsection
