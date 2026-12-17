@extends('layouts.app')

@section('title', 'Check-in Job Fair')

@section('content')
<div class="max-w-xl mx-auto">
    <div class="card text-center">
        <span class="badge {{ $participant->checked_in_at ? 'badge-green' : 'badge-amber' }} mb-2">
            {{ $participant->checked_in_at ? 'Sudah Check-in' : 'Menunggu Konfirmasi Hadir' }}
        </span>
        <h1 class="text-2xl font-bold text-slate-900 mb-1">Check-in Peserta Job Fair</h1>
        <p class="text-sm text-slate-600 mb-5">{{ $event->nama }}</p>

        <dl class="bg-slate-50 border border-slate-200 rounded-xl p-4 mb-5 text-left text-sm space-y-2">
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Kode Tiket</dt><dd class="font-mono font-bold text-brand-700">{{ $participant->token }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Kategori</dt><dd><span class="badge {{ $participant->is_umum ? 'badge-amber' : 'badge-blue' }}">{{ $participant->kategori_label }}</span></dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Nama Peserta</dt><dd class="font-semibold text-slate-900">{{ $participant->nama_peserta }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">{{ $participant->is_umum ? 'NIK / Identitas' : 'NISN' }}</dt><dd class="text-slate-700">{{ $participant->identitas_utama }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">{{ $participant->is_umum ? 'Pendidikan / Asal' : 'Jurusan / Lulus' }}</dt><dd class="text-slate-700">{{ $participant->latar_label }}</dd></div>
            @if($participant->checked_in_at)
                <div class="flex justify-between gap-2"><dt class="text-slate-500">Waktu Hadir</dt><dd class="font-semibold text-emerald-700 tabular-nums">{{ $participant->checked_in_at->format('d/m/Y H:i') }}</dd></div>
            @endif
        </dl>

        <div class="flex flex-wrap justify-center gap-2">
            @if(!$participant->checked_in_at)
                <form method="POST" action="{{ route('admin.jobfair.checkin.confirm', $participant->token) }}">
                    @csrf
                    <button class="btn-primary" type="submit"><i class="fas fa-check-circle"></i><span>Konfirmasi Hadir Sekarang</span></button>
                </form>
            @endif
            <a href="{{ route('admin.jobfair.scan', $event) }}" class="btn-secondary"><i class="fas fa-qrcode"></i><span>Buka Scanner QR</span></a>
            <a href="{{ route('admin.jobfair.show', $event) }}" class="btn-secondary">Kembali ke Event</a>
        </div>
    </div>
</div>
@endsection
