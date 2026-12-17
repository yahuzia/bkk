@extends('layouts.app')

@section('title', 'Antrean Stan & Scan QR - '.$jobfair->nama)

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Stan &amp; Antrean Interview: {{ $jobfair->nama }}</h1>
        <p class="text-sm text-slate-600">
            Tenant: <span class="font-bold text-brand-700">{{ $company->booth_kode ?: 'Menunggu penentuan BKK' }}</span>
            @if($company->butuh_ruang_interview)
                &middot; Ruang Interview: <span class="font-bold text-emerald-700">{{ $company->ruang_interview ?: 'Menunggu penentuan BKK' }}</span>
            @endif
        </p>
    </div>
    <div class="flex flex-wrap gap-2">
        <form method="POST" action="{{ route('perusahaan.jobfair.stan.call-next', $jobfair) }}">
            @csrf
            <button type="submit" class="btn-primary text-xs"><i class="fas fa-bullhorn"></i><span>Panggil Antrean Berikutnya</span></button>
        </form>
        <a href="{{ route('perusahaan.jobfair.index') }}" class="btn-secondary text-xs">&larr; Daftar Job Fair</a>
    </div>
</div>

{{-- Kartu Hitungan Antrean --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    <div class="card border-brand-200 bg-brand-50/40">
        <div class="text-[11px] font-bold uppercase tracking-wider text-brand-700">Sedang Interview</div>
        <div class="text-2xl font-black text-brand-700 tabular-nums mt-1">
            {{ ($currentInterview ?? null) ? '#'.$currentInterview->nomor_antrean : '-' }}
        </div>
        <div class="text-xs text-slate-600 truncate mt-0.5">{{ ($currentInterview ?? null)?->nama_pelamar ?? 'Belum ada yang masuk' }}</div>
    </div>
    <div class="card">
        <div class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Antre Walk-In</div>
        <div class="text-2xl font-black text-amber-700 tabular-nums mt-1">{{ $queueStats['antre'] ?? 0 }}</div>
        <div class="text-xs text-slate-500 mt-0.5">Siap dipanggil</div>
    </div>
    <div class="card">
        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Seleksi Berkas</div>
        <div class="text-2xl font-black text-slate-900 tabular-nums mt-1">{{ $queueStats['menunggu'] ?? 0 }}</div>
        <div class="text-xs text-slate-500 mt-0.5">Melamar / menunggu lolos</div>
    </div>
    <div class="card">
        <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Selesai / Lanjut</div>
        <div class="text-2xl font-black text-emerald-700 tabular-nums mt-1">{{ $queueStats['selesai'] ?? 0 }}</div>
        <div class="text-xs text-slate-500 mt-0.5">Total {{ $queueStats['total'] ?? 0 }} pelamar stan</div>
    </div>
</div>

{{-- Kartu QR Stan Perusahaan (Mudah Di-scan & Bisa Diperbesar Layar Penuh) --}}
<div class="card mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-brand-200 bg-gradient-to-r from-brand-50/50 via-white to-slate-50">
    <div class="flex items-center gap-4">
        <button type="button" onclick="openBoothQrModal()" title="Klik untuk memperbesar QR Stan" class="p-2 bg-white border-2 border-slate-200 hover:border-brand-400 rounded-xl shrink-0 cursor-pointer transition-colors">
            <div id="companyBoothQr"></div>
        </button>
        <div>
            <div class="text-[11px] font-bold uppercase tracking-wider text-brand-700">QR Stan Perusahaan (Untuk Di-scan Peserta)</div>
            <div class="text-lg font-mono font-extrabold tracking-wider text-slate-900 mt-0.5">{{ $company->qr_token }}</div>
            <p class="text-xs text-slate-600 mt-0.5">
                Cukup tampilkan QR Stan ini (atau papan A4 dari BKK) di meja Anda. Peserta tinggal memindai dari HP untuk melamar{{ $company->butuh_ruang_interview ? ' & masuk antrean Walk-In Interview' : '' }} &mdash; <strong>perusahaan tidak perlu scan tiket peserta</strong>.
            </p>
        </div>
    </div>
    <div class="flex flex-wrap gap-2 shrink-0">
        <button type="button" onclick="openBoothQrModal()" class="btn-primary text-xs"><i class="fas fa-expand-arrows-alt"></i><span>Perbesar QR</span></button>
        <button type="button" onclick="downloadBoothQr()" class="btn-secondary text-xs"><i class="fas fa-download"></i><span>Unduh PNG</span></button>
    </div>
</div>

<div class="card">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
        <div>
            <h2 class="text-base font-bold text-slate-900">Daftar Pre-Apply CV &amp; Antrean Wawancara ({{ $applications->count() }})</h2>
            <p class="text-xs text-slate-500">Pelamar otomatis muncul di daftar ini setelah peserta memindai QR Stan atau melakukan Pre-Apply.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($applications->isNotEmpty())
                <a href="{{ route('perusahaan.jobfair.stan.export', $jobfair) }}" class="btn-secondary py-1.5 px-3 text-xs"><i class="fas fa-file-csv"></i><span>Ekspor CSV</span></a>
                <a href="{{ route('perusahaan.jobfair.stan.export', [$jobfair, 'format' => 'xls']) }}" class="btn-secondary py-1.5 px-3 text-xs"><i class="fas fa-file-excel"></i><span>Ekspor Excel</span></a>
            @endif
        </div>
    </div>
    <details class="mb-4">
        <summary class="cursor-pointer text-[11px] font-semibold text-slate-500 hover:text-brand-600 inline-flex items-center gap-1">
            <i class="fas fa-keyboard"></i><span>Input darurat kode tiket (jika HP peserta bermasalah)</span>
        </summary>
        <form id="boothScanForm" method="POST" action="{{ route('perusahaan.jobfair.stan.scan', $jobfair) }}" class="mt-2 flex flex-wrap gap-2 items-center bg-slate-50 border border-slate-200 rounded-xl p-2.5 max-w-md">
            @csrf
            <input id="booth_qr_input" name="qr_input" class="input font-mono text-xs flex-1 min-w-[180px]" autocomplete="off" placeholder="Kode Tiket 12 karakter (mis. AB12CD34EF56)" required>
            <button type="submit" class="btn-secondary py-1.5 px-3 text-xs shrink-0"><i class="fas fa-user-plus"></i><span>Catat Manual</span></button>
        </form>
        @error('qr_input')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
    </details>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                    <th class="py-2 pr-3">No.</th>
                    <th class="py-2 pr-3">Pelamar / Jurusan</th>
                    <th class="py-2 pr-3">Posisi &amp; CV</th>
                    <th class="py-2 pr-3">Status Antrean</th>
                    <th class="py-2">Perbarui Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($applications as $app)
                    <tr class="align-top">
                        <td class="py-3 pr-3 font-mono font-bold text-brand-700">#{{ $app->nomor_antrean ?? '-' }}</td>
                        <td class="py-3 pr-3">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-semibold text-slate-900">{{ $app->nama_pelamar }}</span>
                                <span class="badge {{ $app->is_umum ? 'badge-amber' : 'badge-blue' }} text-[10px]">{{ $app->kategori_label }}</span>
                            </div>
                            <div class="text-xs text-slate-500">{{ $app->sub_judul_pelamar }}</div>
                            @if($app->scanned_at)
                                <div class="text-[11px] text-emerald-700 mt-0.5">Scan stan: {{ $app->scanned_at->format('H:i') }}</div>
                            @endif
                        </td>
                        <td class="py-3 pr-3 text-xs space-y-1">
                            <div class="font-medium text-slate-800">{{ $app->posisi_dilamar ?? '-' }}</div>
                            @if($app->catatan)<div class="text-slate-500">{{ $app->catatan }}</div>@endif
                            <div>
                                <a href="{{ route('perusahaan.jobfair.application.cv', $app) }}" class="text-brand-600 font-semibold hover:underline">
                                    @if($app->is_umum)
                                        <i class="fas fa-id-card mr-1"></i>Lihat Profil{{ $app->participant?->umum_cv_path ? ' & CV PDF' : '' }}
                                    @else
                                        <i class="fas fa-file-alt mr-1"></i>Lihat CV ({{ $app->alumni?->sertifikats->count() ?? 0 }} sertifikat)
                                    @endif
                                </a>
                            </div>
                        </td>
                        <td class="py-3 pr-3">
                            @php
                                $bClass = match($app->status) {
                                    'antre_interview' => 'badge-amber',
                                    'sedang_interview' => 'badge-blue',
                                    'selesai' => 'badge-green',
                                    'ditolak' => 'badge-red',
                                    default => 'badge-slate',
                                };
                            @endphp
                            <span class="badge {{ $bClass }}">{{ $app->status_label }}</span>
                        </td>
                        <td class="py-3 space-y-2">
                            <div class="flex flex-wrap gap-1.5">
                                @if($app->status === 'menunggu')
                                    <form method="POST" action="{{ route('perusahaan.jobfair.application.pass', $app) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="action" value="tes">
                                        <button type="submit" class="btn-secondary py-1 px-2 text-[11px] text-brand-700 border-brand-200 hover:bg-brand-50">
                                            <i class="fas fa-check-circle mr-1"></i>Lolos Berkas &rarr; Tes
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('perusahaan.jobfair.application.pass', $app) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="action" value="walk_in">
                                        <button type="submit" class="btn-secondary py-1 px-2 text-[11px] text-emerald-700 border-emerald-200 hover:bg-emerald-50">
                                            <i class="fas fa-comments mr-1"></i>Masuk Walk-In
                                        </button>
                                    </form>
                                @elseif($app->status === 'antre_interview')
                                    <form method="POST" action="{{ route('perusahaan.jobfair.application.status', $app) }}" class="inline">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="sedang_interview">
                                        <button type="submit" class="btn-primary py-1 px-2.5 text-[11px]">
                                            <i class="fas fa-bullhorn mr-1"></i>Panggil Sekarang
                                        </button>
                                    </form>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('perusahaan.jobfair.application.status', $app) }}" class="flex flex-wrap gap-1.5 items-center">
                                @csrf @method('PATCH')
                                <select name="status" class="input py-1 text-xs w-36">
                                    <option value="menunggu" {{ $app->status === 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                                    <option value="antre_interview" {{ $app->status === 'antre_interview' ? 'selected' : '' }}>Antre Interview</option>
                                    <option value="sedang_interview" {{ $app->status === 'sedang_interview' ? 'selected' : '' }}>Sedang Interview</option>
                                    <option value="selesai" {{ $app->status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                                    <option value="ditolak" {{ $app->status === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                                </select>
                                <input type="text" name="catatan" value="{{ $app->catatan }}" placeholder="Catatan interview..." class="input py-1 text-xs w-40">
                                <button type="submit" class="btn-secondary py-1 px-2.5 text-xs">Simpan</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center text-slate-500">Belum ada alumni yang pre-apply CV atau di-scan di stan Anda.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Modal QR Stan Layar Penuh --}}
<div id="boothQrModal" class="hidden fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4" onclick="if (event.target === this) closeBoothQrModal()">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-8 text-center shadow-2xl space-y-4">
        <div class="flex items-center justify-between">
            <span class="badge badge-blue">QR Stan Perusahaan</span>
            <button type="button" onclick="closeBoothQrModal()" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center cursor-pointer" aria-label="Tutup">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div>
            <h3 class="text-xl font-extrabold text-slate-900">{{ $perusahaan->nama_perusahaan }}</h3>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ $jobfair->nama }} &bull; {{ $company->booth_kode ?: 'Stan Perusahaan' }}
                @if($company->butuh_ruang_interview && $company->ruang_interview) &bull; {{ $company->ruang_interview }} @endif
            </p>
        </div>
        <div class="p-4 bg-white border-2 border-slate-200 rounded-2xl inline-flex items-center justify-center mx-auto">
            <div id="companyBoothQrLarge"></div>
        </div>
        <div>
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Kode Stan (jika input manual)</div>
            <div class="text-2xl font-mono font-black tracking-widest text-brand-700 mt-0.5">{{ $company->qr_token }}</div>
        </div>
        <div class="flex flex-wrap justify-center gap-2 pt-2">
            <button type="button" onclick="downloadBoothQr()" class="btn-secondary text-xs"><i class="fas fa-download"></i><span>Unduh PNG</span></button>
            <button type="button" onclick="closeBoothQrModal()" class="btn-primary text-xs">Tutup</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/qrcode.min.js') }}"></script>
<script>
(function () {
    const boothScanUrl = @json(route('alumni.walk-in-interview', ['stan' => $company->qr_token]));
    const boothQrTarget = document.getElementById('companyBoothQr');
    const boothQrLargeTarget = document.getElementById('companyBoothQrLarge');

    if (typeof QRCode !== 'undefined') {
        if (boothQrTarget) {
            new QRCode(boothQrTarget, {
                text: boothScanUrl,
                width: 112,
                height: 112,
                colorDark: '#0f172a',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.M
            });
        }
        if (boothQrLargeTarget) {
            new QRCode(boothQrLargeTarget, {
                text: boothScanUrl,
                width: 280,
                height: 280,
                colorDark: '#0f172a',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.M
            });
        }
    }

    const modal = document.getElementById('boothQrModal');
    window.openBoothQrModal = function () {
        modal?.classList.remove('hidden');
    };
    window.closeBoothQrModal = function () {
        modal?.classList.add('hidden');
    };
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') window.closeBoothQrModal();
    });
    window.downloadBoothQr = function () {
        const srcCanvas = boothQrLargeTarget?.querySelector('canvas') || boothQrTarget?.querySelector('canvas');
        const srcImg = boothQrLargeTarget?.querySelector('img') || boothQrTarget?.querySelector('img');
        const out = document.createElement('canvas');
        const size = 340;
        const pad = 24;
        out.width = size;
        out.height = size;
        const ctxOut = out.getContext('2d');
        ctxOut.fillStyle = '#ffffff';
        ctxOut.fillRect(0, 0, size, size);
        if (srcCanvas) {
            ctxOut.drawImage(srcCanvas, pad, pad, size - pad * 2, size - pad * 2);
        } else if (srcImg) {
            ctxOut.drawImage(srcImg, pad, pad, size - pad * 2, size - pad * 2);
        } else {
            return;
        }
        const a = document.createElement('a');
        a.href = out.toDataURL('image/png');
        a.download = 'QR-{{ $company->qr_token }}.png';
        a.click();
    };
})();
</script>
@endpush
