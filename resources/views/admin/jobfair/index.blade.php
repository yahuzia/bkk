@extends('layouts.app')

@section('title', 'Kelola Job Fair')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Job Fair / Bursa Kerja</h1>
        <p class="text-sm text-slate-600">Kelola event, perusahaan stan, check-in QR, duplikasi tahunan, dan perbandingan antar event.</p>
    </div>
    @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
        <a href="{{ route('admin.jobfair.create') }}" class="btn-primary"><i class="fas fa-plus"></i><span>Buat Event</span></a>
    @endif
</div>

<div class="card mb-6">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                    <th class="py-2.5 pr-3">Event</th>
                    <th class="py-2.5 pr-3">Tanggal</th>
                    <th class="py-2.5 pr-3">Mitra</th>
                    <th class="py-2.5 pr-3">Peserta / Hadir</th>
                    <th class="py-2.5 pr-3">Status</th>
                    <th class="py-2.5">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse($events as $e)
                <tr>
                    <td class="py-3 pr-3 font-semibold text-slate-900">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span>{{ $e->nama }}</span>
                            @if($e->terbuka_untuk_umum)
                                <span class="badge badge-blue text-[10px]">Terbuka untuk Umum</span>
                            @endif
                            @if($e->isRestrictedToSpecificCohort())
                                <span class="badge badge-amber text-[10px]">{{ $e->target_angkatan_label }}</span>
                            @endif
                        </div>
                        <div class="text-xs font-normal text-slate-500">{{ $e->lokasi ?? '-' }}</div>
                    </td>
                    <td class="py-3 pr-3 text-slate-600 tabular-nums">{{ $e->tanggal_mulai->format('d/m/Y H:i') }}</td>
                    <td class="py-3 pr-3 tabular-nums">{{ $e->companies_count }}</td>
                    <td class="py-3 pr-3 tabular-nums">
                        <div>{{ $e->participants_count }} / {{ $e->hadir_count }} ({{ $e->participants_count ? round($e->hadir_count / $e->participants_count * 100) : 0 }}%)</div>
                        @if($e->terbuka_untuk_umum || ($e->umum_participants_count ?? 0) > 0)
                            <div class="text-[11px] text-slate-500">Alumni: {{ $e->alumni_participants_count ?? 0 }} &middot; Umum: {{ $e->umum_participants_count ?? 0 }}</div>
                        @endif
                    </td>
                    <td class="py-3 pr-3"><span class="badge {{ $e->status === 'dibuka' ? 'badge-green' : ($e->status === 'ditutup' ? 'badge-red' : 'badge-slate') }}">{{ $e->status_label }}</span></td>
                    <td class="py-3">
                        <div class="flex flex-wrap items-center gap-3 text-xs font-semibold">
                            <a class="text-brand-600 hover:underline" href="{{ route('admin.jobfair.show', $e) }}">Kelola</a>
                            @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
                                <a class="text-slate-700 hover:underline" href="{{ route('admin.jobfair.edit', $e) }}">Edit</a>
                                <a class="text-emerald-700 hover:underline" href="{{ route('admin.jobfair.scan', $e) }}"><i class="fas fa-qrcode mr-1"></i>Scan QR</a>
                                <form method="POST" action="{{ route('admin.jobfair.status', $e) }}" class="inline">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $e->status === 'dibuka' ? 'ditutup' : 'dibuka' }}">
                                    <button type="submit" class="{{ $e->status === 'dibuka' ? 'text-amber-700' : 'text-emerald-700' }} hover:underline">
                                        {{ $e->status === 'dibuka' ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.jobfair.duplicate', $e) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="text-slate-600 hover:underline">Salin Event</button>
                                </form>
                                <form method="POST" action="{{ route('admin.jobfair.destroy', $e) }}" class="inline" onsubmit="return confirm('Hapus event {{ $e->nama }} beserta seluruh stan, presensi, dan antreannya?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-slate-500">Belum ada event job fair.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($events->count() > 1)
<div class="card">
    <h2 class="text-base font-bold text-slate-900 mb-3">Perbandingan Antar Event / Tahun</h2>
    <div class="space-y-3">
        @php $maxP = max(1, $events->max('participants_count')); @endphp
        @foreach($events as $e)
            <div>
                <div class="flex justify-between text-xs mb-1">
                    <span class="font-semibold text-slate-800">{{ $e->nama }} ({{ $e->tanggal_mulai->format('Y') }})</span>
                    <span class="text-slate-600">{{ $e->companies_count }} mitra &middot; {{ $e->participants_count }} pendaftar &middot; {{ $e->hadir_count }} hadir</span>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-2.5"><div class="bg-brand-600 h-2.5 rounded-full" style="width: {{ round($e->participants_count / $maxP * 100) }}%"></div></div>
            </div>
        @endforeach
    </div>
</div>
@endif
@endsection
