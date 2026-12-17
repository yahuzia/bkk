@extends('layouts.app')

@section('title', 'Tiket Job Fair')

@section('content')
<div class="max-w-lg mx-auto">
    <div class="card text-center">
        <span class="badge badge-blue mb-2">Tiket Peserta Job Fair</span>
        <h1 class="text-2xl font-bold text-slate-900 mb-1">{{ $event->nama }}</h1>
        <p class="text-sm text-slate-500 mb-5">{{ $event->tanggal_mulai->format('d/m/Y H:i') }} &middot; {{ $event->lokasi ?? '-' }}</p>

        <div class="border border-slate-200 rounded-xl p-5 mb-5 inline-flex flex-col items-center bg-white">
            <div id="qrCanvas" class="p-2 bg-white"></div>
            <div class="text-xs font-semibold text-slate-500 mt-3">Kode Tiket (sebutkan bila tidak bisa scan):</div>
            <div class="text-base font-mono font-bold tracking-widest text-brand-700 mt-0.5">{{ $participant->token }}</div>
        </div>

        <dl class="text-sm text-left bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-2 mb-5">
            <div class="flex justify-between"><dt class="text-slate-500">Nama Peserta</dt><dd class="font-semibold text-slate-900">{{ $participant->alumni->user->name ?? '-' }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Jurusan / Lulus</dt><dd class="font-medium text-slate-800">{{ $participant->alumni->jurusan->nama ?? '-' }} / {{ $participant->alumni->tahun_lulus ?? '-' }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Status Kehadiran</dt><dd><span class="badge {{ $participant->checked_in_at ? 'badge-green' : 'badge-amber' }}">{{ $participant->checked_in_at ? 'Sudah Check-in' : 'Terdaftar' }}</span></dd></div>
        </dl>

        <div class="bg-blue-50 border border-blue-200 rounded-xl p-3.5 text-left text-xs text-blue-900 mb-5 space-y-1">
            <div class="font-bold"><i class="fas fa-info-circle mr-1"></i>Cara Menggunakan Tiket QR Ini:</div>
            <p>1. Simpan halaman ini di HP Anda atau klik <strong>Cetak Tiket</strong>.</p>
            <p>2. Saat tiba di lokasi Job Fair, tunjukkan <strong>QR Code</strong> di atas kepada petugas BKK di meja registrasi.</p>
            <p>3. Petugas BKK memindai QR (atau memasukkan kode <strong>{{ $participant->token }}</strong>) hingga status Anda berubah menjadi <strong>Sudah Check-in</strong>.</p>
        </div>
        <div class="flex flex-wrap justify-center gap-2 no-print">
            <a href="{{ route('alumni.walk-in-interview') }}" class="btn-secondary"><i class="fas fa-comments text-emerald-700"></i><span>Menu Walk-In &amp; Antrean</span></a>
            <button type="button" onclick="window.print()" class="btn-secondary"><i class="fas fa-print"></i><span>Cetak Tiket</span></button>
            <a href="{{ route('jobfair.publik') }}" class="btn-primary">Kembali</a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/qrcode.min.js') }}"></script>
<script>
    (function () {
        const target = document.getElementById('qrCanvas');
        if (target && typeof QRCode !== 'undefined') {
            new QRCode(target, {
                text: @json($participant->checkin_url),
                width: 200,
                height: 200,
                colorDark: '#0f172a',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.M
            });
        }
    })();
</script>
@endpush
