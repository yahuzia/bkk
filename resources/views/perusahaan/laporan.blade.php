@extends('layouts.app')

@section('title', 'Laporan Rekrutmen Perusahaan')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Laporan Rekrutmen &amp; Hasil Wawancara</h1>
        <p class="text-sm text-slate-600">Rekap seleksi pelamar lowongan dan penilaian Walk-In Interview untuk {{ $perusahaan->nama_perusahaan }}.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('perusahaan.laporan.pdf', request()->only('lowongan_id', 'status')) }}" class="btn-primary text-xs">
            <i class="fas fa-file-pdf"></i><span>Unduh PDF</span>
        </a>
        <a href="{{ route('perusahaan.laporan.export', request()->only('lowongan_id', 'status')) }}" class="btn-secondary text-xs">
            <i class="fas fa-file-csv"></i><span>CSV</span>
        </a>
        <a href="{{ route('perusahaan.laporan.export', array_merge(request()->only('lowongan_id', 'status'), ['format' => 'xls'])) }}" class="btn-secondary text-xs">
            <i class="fas fa-file-excel"></i><span>Excel</span>
        </a>
    </div>
</div>

{{-- Filter --}}
<div class="card mb-6">
    <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
        <div class="md:col-span-2">
            <label class="label text-xs">Filter Lowongan</label>
            <select name="lowongan_id" class="input text-xs">
                <option value="">Semua Lowongan</option>
                @foreach($lowongans as $l)
                    <option value="{{ $l->id }}" @selected($selectedLowonganId === $l->id)>{{ $l->judul }} ({{ ucfirst($l->status) }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label text-xs">Filter Status Seleksi</label>
            <select name="status" class="input text-xs">
                <option value="">Semua Status</option>
                @foreach(['dikirim' => 'Dikirim', 'seleksi_berkas' => 'Seleksi Berkas', 'tes' => 'Tes', 'wawancara' => 'Wawancara', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'] as $k => $v)
                    <option value="{{ $k }}" @selected($selectedStatus === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary text-xs flex-1 justify-center">Terapkan</button>
            @if($selectedLowonganId || $selectedStatus)
                <a href="{{ route('perusahaan.laporan.index') }}" class="btn-secondary text-xs">Reset</a>
            @endif
        </div>
    </form>
</div>

{{-- Ringkasan Funnel Seleksi --}}
<div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-3 mb-6">
    <div class="card"><div class="text-xs text-slate-500">Total Pelamar</div><div class="text-2xl font-bold text-slate-900 tabular-nums mt-1">{{ $lamarans->count() }}</div></div>
    <div class="card"><div class="text-xs text-slate-500">Pelamar Baru</div><div class="text-2xl font-bold text-amber-600 tabular-nums mt-1">{{ $stageCounts->get('dikirim', 0) }}</div></div>
    <div class="card"><div class="text-xs text-slate-500">Berkas / Tes</div><div class="text-2xl font-bold text-brand-600 tabular-nums mt-1">{{ $stageCounts->get('seleksi_berkas', 0) + $stageCounts->get('tes', 0) }}</div></div>
    <div class="card"><div class="text-xs text-slate-500">Wawancara</div><div class="text-2xl font-bold text-indigo-700 tabular-nums mt-1">{{ $stageCounts->get('wawancara', 0) }}</div></div>
    <div class="card"><div class="text-xs text-slate-500">Diterima</div><div class="text-2xl font-bold text-emerald-700 tabular-nums mt-1">{{ $stageCounts->get('diterima', 0) }}</div></div>
    <div class="card"><div class="text-xs text-slate-500">Ditolak</div><div class="text-2xl font-bold text-rose-600 tabular-nums mt-1">{{ $stageCounts->get('ditolak', 0) }}</div></div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
    {{-- Rekap Per Lowongan --}}
    <div class="card lg:col-span-7">
        <h2 class="text-base font-bold text-slate-900 mb-3">Rekapitulasi per Lowongan</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                        <th class="py-2 pr-3">Lowongan</th>
                        <th class="py-2 pr-3">Total</th>
                        <th class="py-2 pr-3">Proses</th>
                        <th class="py-2 pr-3">Diterima</th>
                        <th class="py-2">Ditolak</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($perLowonganStats as $ls)
                        <tr>
                            <td class="py-2.5 pr-3">
                                <a href="{{ route('perusahaan.lowongan.pelamar', $ls) }}" class="font-semibold text-brand-700 hover:underline">{{ $ls->judul }}</a>
                                <span class="text-[11px] text-slate-500 block">{{ $ls->status_label }}</span>
                            </td>
                            <td class="py-2.5 pr-3 font-bold tabular-nums">{{ $ls->lamarans_count }}</td>
                            <td class="py-2.5 pr-3 text-brand-700 tabular-nums">{{ $ls->proses_count }}</td>
                            <td class="py-2.5 pr-3 text-emerald-700 font-bold tabular-nums">{{ $ls->diterima_count }}</td>
                            <td class="py-2.5 text-rose-600 tabular-nums">{{ $ls->ditolak_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-slate-500">Belum ada lowongan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Ringkasan Walk-In Interview --}}
    <div class="card lg:col-span-5 space-y-4">
        <h2 class="text-base font-bold text-slate-900">Ringkasan Walk-In Interview</h2>
        <div class="grid grid-cols-2 gap-3 text-center">
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                <div class="text-xs text-slate-500">Total Pelamar Stan</div>
                <div class="text-xl font-black text-slate-900 tabular-nums mt-0.5">{{ $walkInSummary['total'] }}</div>
            </div>
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3">
                <div class="text-xs text-emerald-800">Direkomendasikan</div>
                <div class="text-xl font-black text-emerald-700 tabular-nums mt-0.5">{{ $walkInSummary['direkomendasikan'] }}</div>
            </div>
            <div class="rounded-xl bg-amber-50 border border-amber-200 p-3">
                <div class="text-xs text-amber-800">Cadangan</div>
                <div class="text-xl font-black text-amber-700 tabular-nums mt-0.5">{{ $walkInSummary['cadangan'] }}</div>
            </div>
            <div class="rounded-xl bg-rose-50 border border-rose-200 p-3">
                <div class="text-xs text-rose-800">Tidak Cocok</div>
                <div class="text-xl font-black text-rose-700 tabular-nums mt-0.5">{{ $walkInSummary['tidak_cocok'] }}</div>
            </div>
        </div>

        @php $topRated = $walkInApps->whereNotNull('skor_rata_rata')->take(5); @endphp
        @if($topRated->isNotEmpty())
            <div class="pt-2 border-t border-slate-100">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Kandidat Walk-In Nilai Tertinggi</div>
                <div class="space-y-2 text-xs">
                    @foreach($topRated as $top)
                        <div class="flex items-center justify-between gap-2 bg-slate-50 rounded-lg px-3 py-2 border border-slate-200">
                            <div class="min-w-0">
                                <div class="font-bold text-slate-900 truncate">{{ $top->nama_pelamar }}</div>
                                <div class="text-slate-500 truncate">{{ $top->sub_judul_pelamar }} &middot; {{ $top->interviewer?->name ?? 'Tim HR' }}</div>
                            </div>
                            <span class="badge {{ $top->rekomendasi_badge_class }} shrink-0">{{ number_format((float) $top->skor_rata_rata, 2) }}/5</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>

{{-- Daftar Detail Pelamar --}}
<div class="card">
    <h2 class="text-base font-bold text-slate-900 mb-3">Rincian Pelamar &amp; Penilaian ({{ $lamarans->count() }})</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                    <th class="py-2 pr-3">Pelamar</th>
                    <th class="py-2 pr-3">Lowongan</th>
                    <th class="py-2 pr-3">Status</th>
                    <th class="py-2 pr-3">Nilai / Hasil</th>
                    <th class="py-2 pr-3">Diproses Oleh</th>
                    <th class="py-2">Tanggal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($lamarans as $lam)
                    <tr>
                        <td class="py-2.5 pr-3">
                            <div class="font-semibold text-slate-900">{{ $lam->alumni?->user?->name ?? '-' }}</div>
                            <div class="text-xs text-slate-500">{{ $lam->alumni?->jurusan?->kode ?? '-' }} &middot; {{ $lam->alumni?->tahun_lulus ?? '-' }}</div>
                        </td>
                        <td class="py-2.5 pr-3 text-slate-700">{{ $lam->lowongan?->judul ?? '-' }}</td>
                        <td class="py-2.5 pr-3"><span class="badge badge-blue">{{ $lam->status_label }}</span></td>
                        <td class="py-2.5 pr-3 text-xs">
                            @if($lam->skor_wawancara)
                                <strong>{{ number_format((float) $lam->skor_wawancara, 2) }}/5</strong>
                                @if($lam->rekomendasi_hasil) &middot; {{ ucfirst(str_replace('_', ' ', $lam->rekomendasi_hasil)) }} @endif
                            @else
                                -
                            @endif
                        </td>
                        <td class="py-2.5 pr-3 text-xs text-slate-600">{{ $lam->processor?->name ?? '-' }}</td>
                        <td class="py-2.5 text-xs text-slate-500 tabular-nums">{{ optional($lam->created_at)->format('d/m/Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-6 text-center text-slate-500">Belum ada data pelamar sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
