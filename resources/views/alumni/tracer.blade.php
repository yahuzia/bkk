@extends('layouts.app')

@section('title', 'Tracer Study Saya')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Tracer Study Saya</h1>
            <p class="text-sm text-slate-600 mt-1">Kuesioner penelusuran lulusan resmi dari BKK {{ config('school.name') }}. Undangan aktif muncul otomatis di sini tanpa perlu menunggu tautan manual.</p>
        </div>
        <a href="{{ route('alumni.dashboard') }}" class="btn-secondary text-xs shrink-0">&larr; Dashboard</a>
    </div>

    {{-- Bagian 1: Kuesioner Aktif yang Perlu Diisi --}}
    <div class="card space-y-4">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-base font-bold text-slate-900">
                <i class="fas fa-clipboard-list text-amber-600 mr-1.5"></i>Perlu Diisi Sekarang ({{ $pendingInvitations->count() }})
            </h2>
        </div>

        @forelse($pendingInvitations as $inv)
            @php $draftCount = $inv->responses->whereNotNull('jawaban')->count(); @endphp
            <div class="border border-amber-200 bg-amber-50/60 rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-extrabold text-slate-900 text-base">{{ $inv->period->nama }}</span>
                        <span class="badge {{ $draftCount > 0 ? 'badge-blue' : 'badge-amber' }}">
                            {{ $draftCount > 0 ? 'Draft Tersimpan (Belum Dikirim)' : 'Belum Diisi' }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-600">
                        Target lulusan: <strong>{{ $inv->period->tahun_lulus_target ?? 'Semua Angkatan' }}</strong>
                        @if($inv->period->selesai)
                            &bull; Batas pengisian: <strong>{{ $inv->period->selesai->format('d/m/Y') }}</strong>
                        @endif
                    </p>
                    @if($inv->period->deskripsi)
                        <p class="text-xs text-slate-500">{{ $inv->period->deskripsi }}</p>
                    @endif
                </div>
                <a href="{{ route('tracer.show', $inv->token) }}" class="btn-primary shrink-0">
                    <i class="fas fa-pen"></i><span>{{ $draftCount > 0 ? 'Lanjutkan Pengisian' : 'Isi Tracer Sekarang' }}</span>
                </a>
            </div>
        @empty
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-6 text-center text-sm text-slate-500">
                <i class="fas fa-check-circle text-emerald-500 text-2xl mb-2 block"></i>
                Tidak ada kuesioner Tracer Study aktif yang belum Anda isi saat ini.
            </div>
        @endforelse
    </div>

    {{-- Bagian 2: Riwayat Tracer Study --}}
    <div class="card space-y-3">
        <h2 class="text-base font-bold text-slate-900">Riwayat Tracer Study ({{ $historyInvitations->count() }})</h2>
        @if($historyInvitations->isEmpty())
            <p class="text-xs text-slate-500 py-4 text-center">Belum ada riwayat pengisian tracer study.</p>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($historyInvitations as $inv)
                    <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-sm">
                        <div>
                            <div class="font-semibold text-slate-900">{{ $inv->period->nama ?? 'Periode Tracer' }}</div>
                            <div class="text-xs text-slate-500">
                                @if($inv->filled_at)
                                    Dikirim pada {{ $inv->filled_at->format('d/m/Y H:i') }} ({{ $inv->responses->whereNotNull('jawaban')->count() }} jawaban)
                                @else
                                    Periode telah ditutup tanpa pengisian
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="badge {{ $inv->filled_at ? 'badge-green' : 'badge-slate' }}">
                                {{ $inv->filled_at ? 'Sudah Diisi' : 'Ditutup' }}
                            </span>
                            @if($inv->period?->is_active)
                                <a href="{{ route('tracer.show', $inv->token) }}" class="text-xs font-semibold text-brand-600 hover:underline">Lihat / Ubah</a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
