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

@if(!empty($hasEmptyCvProfile))
    <div class="mb-4 rounded-xl bg-amber-50 border border-amber-200 px-4 py-2.5 text-xs text-amber-900 flex flex-wrap items-center justify-between gap-2">
        <span><i class="fas fa-lightbulb text-amber-600 mr-1.5"></i>Isi <strong>Keahlian, Pengalaman, dan Sertifikat</strong> di Profil/CV agar skor kecocokan lowongan lebih akurat.</span>
        <a href="{{ route('alumni.profil.edit') }}" class="font-bold text-amber-800 hover:underline">Lengkapi CV &rarr;</a>
    </div>
@endif

<div class="card mb-6">
    <form method="GET" class="space-y-3">
        <div class="grid grid-cols-1 md:grid-cols-6 gap-3">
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
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100 text-xs">
            <div class="flex flex-wrap items-center gap-3">
                <label class="inline-flex items-center gap-2 text-slate-600 font-medium">
                    <span>Urutkan:</span>
                    <select class="input py-1 px-2.5 text-xs w-auto" name="sort" onchange="this.form.submit()">
                        <option value="cocok" {{ ($sort ?? 'cocok') !== 'terbaru' ? 'selected' : '' }}>Paling Cocok dengan CV</option>
                        <option value="terbaru" {{ ($sort ?? 'cocok') === 'terbaru' ? 'selected' : '' }}>Lowongan Terbaru</option>
                    </select>
                </label>
                <label class="inline-flex items-center gap-2 text-slate-700 font-medium cursor-pointer">
                    <input type="checkbox" name="hanya_cocok" value="1" class="rounded border-slate-300" {{ !empty($onlyMatched) ? 'checked' : '' }} onchange="this.form.submit()">
                    <span>Hanya yang cocok (&ge; 60%)</span>
                </label>
            </div>
            @if(request()->hasAny(['q', 'jurusan_id', 'tipe', 'penempatan', 'sort', 'hanya_cocok']))
                <a href="{{ route('alumni.lowongan') }}" class="text-slate-500 hover:text-brand-600 font-semibold">Reset filter</a>
            @endif
        </div>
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
                'spotlight' => $aCount === 1,
            ])
        @endforeach
    </div>
    <div class="mt-5">{{ $lowongans->links() }}</div>
@endif
@endsection
