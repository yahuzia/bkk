@extends('layouts.app')

@section('title', 'Lowongan Kerja Alumni')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Lowongan Kerja Tersedia</h1>
        <p class="text-sm text-slate-600">Seluruh lowongan aktif dari perusahaan mitra terverifikasi dan BKK sekolah.</p>
    </div>
    <a href="{{ route('alumni.lamaran') }}" class="btn-secondary"><i class="fas fa-paper-plane"></i><span>Riwayat Lamaran</span></a>
</div>

<div class="card mb-6">
    <form method="GET" class="grid grid-cols-1 md:grid-cols-6 gap-3">
        <input class="input md:col-span-2" name="q" value="{{ request('q') }}" placeholder="Cari posisi atau nama perusahaan/LPK...">
        <select class="input" name="jurusan_id">
            <option value="">Semua jurusan</option>
            @foreach($jurusans as $j)
                <option value="{{ $j->id }}" {{ request('jurusan_id') == $j->id ? 'selected' : '' }}>{{ $j->nama }}</option>
            @endforeach
        </select>
        <select class="input" name="tipe">
            <option value="">Semua tipe</option>
            @foreach(['fulltime' => 'Penuh Waktu', 'parttime' => 'Paruh Waktu', 'magang' => 'Magang', 'kontrak' => 'Kontrak'] as $v => $l)
                <option value="{{ $v }}" {{ request('tipe') == $v ? 'selected' : '' }}>{{ $l }}</option>
            @endforeach
        </select>
        <select class="input" name="penempatan">
            <option value="">Semua penempatan</option>
            <option value="dalam_negeri" {{ request('penempatan') === 'dalam_negeri' ? 'selected' : '' }}>Dalam Negeri</option>
            <option value="luar_negeri" {{ request('penempatan') === 'luar_negeri' ? 'selected' : '' }}>Luar Negeri (LPK)</option>
        </select>
        <button class="btn-primary" type="submit"><i class="fas fa-search"></i><span>Filter</span></button>
    </form>
</div>

@if($lowongans->isEmpty())
    <div class="card text-center py-10 text-sm text-slate-500">Belum ada lowongan aktif saat ini.</div>
@else
    @php
        $aCount = $lowongans->count();
        $aCols = match (true) {
            $aCount === 1 => 'grid-cols-1',
            $aCount === 2 || $aCount === 4 => 'grid-cols-1 md:grid-cols-2',
            default => 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3',
        };
    @endphp
    <div class="grid {{ $aCols }} gap-4">
        @foreach($lowongans as $l)
            @include('partials.job-card', [
                'job' => $l,
                'showSalary' => true,
                'withApplyButton' => true,
                'alreadyApplied' => in_array($l->id, $appliedIds),
            ])
        @endforeach
    </div>
    <div class="mt-5">{{ $lowongans->links() }}</div>
@endif
@endsection
