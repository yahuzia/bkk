@extends('layouts.app')

@section('title', 'Tiket QR & Antrean Peserta Umum - '.$event->nama)

@section('content')
@php
    $hasLiveQueue = $applications->whereIn('status', ['antre_interview', 'sedang_interview'])->isNotEmpty();
    $hasWatchableQueue = $applications->whereIn('status', ['menunggu', 'antre_interview', 'sedang_interview'])->isNotEmpty();
@endphp

<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 no-print">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <span class="badge badge-blue">Peserta Umum Job Fair</span>
                <span class="badge {{ $participant->checked_in_at ? 'badge-green' : 'badge-amber' }}">
                    {{ $participant->checked_in_at ? 'Sudah Check-in Gerbang' : 'Terdaftar (Belum Check-in)' }}
                </span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $event->nama }}</h1>
            <p class="text-xs text-slate-500">{{ $event->tanggal_mulai->format('d/m/Y H:i') }} &middot; {{ $event->lokasi ?? '-' }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" onclick="window.print()" class="btn-secondary text-xs"><i class="fas fa-print"></i><span>Cetak Tiket</span></button>
            <a href="{{ route('jobfair.publik') }}" class="btn-secondary text-xs">&larr; Agenda Job Fair</a>
        </div>
    </div>

    {{-- Tiket QR & Profil Singkat --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="card text-center flex flex-col items-center justify-center">
            <div class="text-[11px] font-bold uppercase tracking-wider text-brand-700 mb-2">Tiket QR Check-In Gerbang &amp; Stan</div>
            <div class="border border-slate-200 rounded-2xl p-4 bg-white inline-flex flex-col items-center">
                <div id="publicQrCanvas"></div>
                <div class="text-[11px] text-slate-500 mt-2">Kode Tiket Peserta</div>
                <div class="text-lg font-mono font-black tracking-widest text-brand-700">{{ $participant->token }}</div>
            </div>
            <p class="text-[11px] text-slate-500 mt-3">Simpan tautan halaman ini atau screenshot QR Code di atas untuk check-in &amp; scan di stan perusahaan.</p>
        </div>

        <div class="card lg:col-span-2 flex flex-col justify-between space-y-4">
            <div>
                <h2 class="text-base font-bold text-slate-900 mb-3">Identitas Peserta Umum</h2>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs bg-slate-50 border border-slate-200 rounded-xl p-4">
                    <div><dt class="text-slate-500">Nama Lengkap</dt><dd class="font-bold text-slate-900 text-sm">{{ $participant->umum_nama }}</dd></div>
                    <div><dt class="text-slate-500">No. HP / WhatsApp</dt><dd class="font-semibold text-slate-800">{{ $participant->umum_phone ?: '-' }}</dd></div>
                    <div><dt class="text-slate-500">NIK / Identitas</dt><dd class="font-semibold text-slate-800">{{ $participant->umum_nik ?: '-' }}</dd></div>
                    <div><dt class="text-slate-500">Email</dt><dd class="font-semibold text-slate-800">{{ $participant->umum_email ?: '-' }}</dd></div>
                    <div><dt class="text-slate-500">Pendidikan / Asal</dt><dd class="font-semibold text-slate-800">{{ $participant->latar_label }}</dd></div>
                    <div><dt class="text-slate-500">Keahlian / Minat</dt><dd class="font-semibold text-slate-800">{{ $participant->umum_keahlian ?: '-' }}</dd></div>
                </dl>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                <div class="text-slate-500">
                    <i class="fas fa-info-circle text-brand-600 mr-1"></i>
                    Status kehadiran: <strong class="text-slate-800">{{ $participant->checked_in_at ? 'Hadir ('.$participant->checked_in_at->format('d/m/Y H:i').')' : 'Belum Check-in di lokasi' }}</strong>
                </div>
                @if($participant->umum_cv_path)
                    <a href="{{ route('jobfair.public.cv', $participant->token) }}" class="btn-secondary py-1.5 px-3 text-xs">
                        <i class="fas fa-file-alt text-brand-600"></i><span>Unduh CV Saya</span>
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Antrean Walk-In Interview & Status Lamaran Stan --}}
    <div class="card no-print">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
            <div>
                <h2 class="text-base font-bold text-slate-900"><i class="fas fa-list-ol text-brand-600 mr-1.5"></i>Antrean Walk-In &amp; Lamaran Stan Saya ({{ $applications->count() }})</h2>
                <p class="text-xs text-slate-500">Pantau posisi antrean wawancara secara langsung dari halaman ini.</p>
            </div>
            @if($hasLiveQueue)
                <span class="badge badge-amber self-start sm:self-center"><i class="fas fa-sync-alt fa-spin mr-1"></i>Pembaruan otomatis aktif</span>
            @endif
        </div>

        @if($applications->isEmpty())
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-6 text-center text-xs text-slate-500">
                Anda belum mendaftar ke stan perusahaan mana pun. Silakan pilih <strong>Pre-Apply Stan</strong> pada daftar stan di bawah atau scan QR stan saat berada di lokasi.
            </div>
        @else
            <div class="space-y-3">
                @foreach($applications as $app)
                    @php
                        $comp = $app->company;
                        $ruang = $comp?->ruang_interview ?: ($comp?->booth_kode ?: 'Stan Perusahaan');
                        $ahead = (int) ($app->ahead_count ?? 0);
                        $isNow = $app->status === 'sedang_interview';
                        $isSoon = $app->status === 'antre_interview' && $ahead <= 3;
                        $badgeClass = match($app->status) {
                            'sedang_interview' => 'badge-blue',
                            'antre_interview' => 'badge-amber',
                            'selesai' => 'badge-green',
                            'ditolak' => 'badge-red',
                            default => 'badge-slate',
                        };
                    @endphp
                    <div data-app-card="{{ $app->id }}" data-status="{{ $app->status }}" data-soon="{{ $isSoon ? '1' : '0' }}" class="border {{ $isNow ? 'border-brand-400 bg-brand-50/40' : ($isSoon ? 'border-amber-300 bg-amber-50/40' : 'border-slate-200 bg-white') }} rounded-2xl p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-extrabold text-slate-900">{{ $comp?->perusahaan?->nama_perusahaan ?? 'Perusahaan Mitra' }}</span>
                                <span data-q-badge class="badge {{ $badgeClass }}">{{ $app->status_label }}</span>
                            </div>
                            <div class="text-xs text-slate-600">
                                Posisi: <strong>{{ $app->posisi_dilamar ?: '-' }}</strong> &bull; Tenant: <strong>{{ $comp?->booth_kode ?: '-' }}</strong>
                                @if($comp?->butuh_ruang_interview && $comp?->ruang_interview)
                                    &bull; Ruang Interview: <strong>{{ $comp->ruang_interview }}</strong>
                                @endif
                            </div>
                            @if($isNow)
                                <div class="text-xs font-bold text-brand-700"><i class="fas fa-bullhorn mr-1"></i>Giliran Anda sedang dipanggil sekarang di {{ $ruang }}!</div>
                            @elseif($isSoon)
                                <div class="text-xs font-bold text-amber-800"><i class="fas fa-bell mr-1"></i>Segera bersiap! Tinggal {{ $ahead }} peserta lagi sebelum giliran Anda.</div>
                            @endif
                        </div>
                        <div class="flex items-center gap-3 shrink-0">
                            <div class="text-center px-3.5 py-2 rounded-xl bg-white border border-slate-200">
                                <div class="text-[10px] font-bold uppercase text-slate-400">No. Antrean</div>
                                <div class="text-xl font-black text-brand-700 tabular-nums">#{{ $app->nomor_antrean ?? '-' }}</div>
                            </div>
                            @if($app->status === 'antre_interview')
                                <div class="text-center px-3.5 py-2 rounded-xl bg-white border border-slate-200">
                                    <div class="text-[10px] font-bold uppercase text-slate-400">Di Depan</div>
                                    <div data-q-ahead class="text-xl font-black text-amber-700 tabular-nums">{{ $ahead }}</div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Daftar Stan & Scan QR Stan --}}
    @if($event->status === 'dibuka' && $event->terbuka_untuk_umum)
    @if(!$participant->checked_in_at)
        <div class="bg-amber-50 border border-amber-300 text-amber-950 rounded-2xl p-4 text-xs flex items-start gap-3 no-print">
            <i class="fas fa-door-open text-amber-600 text-base mt-0.5 shrink-0"></i>
            <div>
                <div class="font-bold text-sm">Wajib Check-In di Gerbang BKK Terlebih Dahulu</div>
                <p class="mt-0.5 leading-relaxed">Anda dapat melakukan <strong>Pre-Apply</strong> online dari daftar stan, tetapi untuk <strong>Scan QR Stan</strong> di lokasi hari-H, status Anda harus sudah <strong>Check-In (Hadir)</strong> terlebih dahulu dengan menunjukkan Tiket QR di atas ke panitia gerbang atau memindai <strong>QR Gerbang Umum</strong> di pintu masuk.</p>
            </div>
        </div>
    @endif
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 no-print">
        <div class="card">
            <h2 class="text-base font-bold text-slate-900 mb-1">Scan QR Stan Perusahaan</h2>
            <p class="text-xs text-slate-500 mb-3">Scan barcode stan di lokasi atau ketik kode stan (misal <code class="text-slate-800">STAN-XXXX</code>) untuk melamar / masuk antrean Walk-In.</p>

            <div class="bg-slate-900 rounded-xl overflow-hidden aspect-video flex items-center justify-center relative mb-3">
                <video id="pubScanVideo" class="w-full h-full object-cover hidden" autoplay playsinline muted></video>
                <canvas id="pubScanCanvas" class="hidden"></canvas>
                <div id="pubScanPlaceholder" class="text-center text-slate-400 px-6">
                    <i class="fas fa-qrcode text-3xl mb-2 block opacity-70"></i>
                    <p class="text-xs">Klik <strong>Aktifkan Kamera</strong> atau masukkan kode stan di bawah.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 mb-3">
                <button type="button" id="pubStartCam" class="btn-primary text-xs"><i class="fas fa-camera"></i><span>Aktifkan Kamera</span></button>
                <button type="button" id="pubStopCam" class="btn-secondary text-xs hidden"><i class="fas fa-stop"></i><span>Matikan</span></button>
            </div>
            <p id="pubCamHint" class="text-xs text-slate-500 mb-3"></p>

            <form id="pubScanForm" method="POST" action="{{ route('jobfair.public.scan', $participant->token) }}" class="flex gap-2" onsubmit="const b=this.querySelector('button[type=submit]');if(b){b.disabled=true;b.classList.add('opacity-70');}">
                @csrf
                <input id="pub_qr_input" name="qr_input" value="{{ old('qr_input') }}" class="input font-mono text-xs flex-1" placeholder="Kode QR Stan / Kode Tenant" required>
                <button type="submit" class="btn-primary text-xs shrink-0">Kirim</button>
            </form>
            @error('qr_input')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div class="card">
            <h2 class="text-base font-bold text-slate-900 mb-1">Perusahaan Stan ({{ $companies->count() }})</h2>
            <p class="text-xs text-slate-500 mb-3">Pilih stan perusahaan yang diminati untuk melakukan Pre-Apply langsung.</p>
            <div class="space-y-2.5 max-h-96 overflow-y-auto pr-1">
                @forelse($companies as $comp)
                    @php $already = $applications->firstWhere('job_fair_company_id', $comp->id); @endphp
                    <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs">
                        <div>
                            <div class="font-bold text-slate-900">{{ $comp->perusahaan?->nama_perusahaan ?? 'Mitra' }}
                                @if($comp->booth_kode)<span class="badge badge-blue ml-1">{{ $comp->booth_kode }}</span>@endif
                                @if($comp->butuh_ruang_interview)<span class="badge badge-green ml-1">Walk-In</span>@endif
                            </div>
                            <div class="text-slate-500 mt-0.5">Posisi: {{ $comp->posisi_dibuka ?: '-' }}</div>
                        </div>
                        @if($already)
                            <span class="badge badge-green">Antrean #{{ $already->nomor_antrean }} ({{ $already->status_label }})</span>
                        @else
                            <form method="POST" action="{{ route('jobfair.public.pre-apply', [$participant->token, $comp]) }}" onsubmit="const b=this.querySelector('button[type=submit]');if(b){b.disabled=true;b.classList.add('opacity-70');}">
                                @csrf
                                <button type="submit" class="btn-secondary py-1 px-2.5 text-[11px]"><i class="fas fa-paper-plane text-brand-600"></i><span>Pre-Apply</span></button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="text-xs text-slate-500 text-center py-6">Belum ada perusahaan stan aktif pada event ini.</div>
                @endforelse
            </div>
        </div>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/qrcode.min.js') }}"></script>
<script src="{{ asset('js/jsQR.js') }}"></script>
<script>
(function () {
    const qrTarget = document.getElementById('publicQrCanvas');
    if (qrTarget && typeof QRCode !== 'undefined') {
        new QRCode(qrTarget, {
            text: @json($participant->checkin_url),
            width: 190,
            height: 190,
            colorDark: '#0f172a',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.M
        });
    }

    const startBtn = document.getElementById('pubStartCam');
    const stopBtn = document.getElementById('pubStopCam');
    const video = document.getElementById('pubScanVideo');
    const canvas = document.getElementById('pubScanCanvas');
    const ctx = canvas ? canvas.getContext('2d', { willReadFrequently: true }) : null;
    const placeholder = document.getElementById('pubScanPlaceholder');
    const hint = document.getElementById('pubCamHint');
    const input = document.getElementById('pub_qr_input');
    const form = document.getElementById('pubScanForm');
    let stream = null, rafId = null, submitting = false;

    function stopCam() {
        if (rafId) cancelAnimationFrame(rafId);
        rafId = null;
        if (stream) stream.getTracks().forEach(t => t.stop());
        stream = null;
        if (video) { video.srcObject = null; video.classList.add('hidden'); }
        placeholder?.classList.remove('hidden');
        startBtn?.classList.remove('hidden');
        stopBtn?.classList.add('hidden');
    }

    function tick() {
        if (submitting || !stream || !ctx) return;
        if (video.readyState >= video.HAVE_CURRENT_DATA && video.videoWidth > 0) {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            if (typeof jsQR === 'function') {
                const img = ctx.getImageData(0, 0, canvas.width, canvas.height);
                const code = jsQR(img.data, img.width, img.height, { inversionAttempts: 'dontInvert' });
                if (code?.data) {
                    submitting = true;
                    input.value = code.data.trim();
                    stopCam();
                    form.submit();
                    return;
                }
            }
        }
        rafId = requestAnimationFrame(tick);
    }

    startBtn?.addEventListener('click', async () => {
        if (!navigator.mediaDevices?.getUserMedia) {
            if (hint) hint.textContent = 'Kamera tidak didukung di browser ini. Ketik kode stan secara manual.';
            return;
        }
        try {
            try { stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false }); }
            catch (_) { stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false }); }
            video.srcObject = stream;
            await video.play();
            video.classList.remove('hidden');
            placeholder?.classList.add('hidden');
            startBtn.classList.add('hidden');
            stopBtn.classList.remove('hidden');
            rafId = requestAnimationFrame(tick);
        } catch (err) {
            if (hint) hint.textContent = 'Gagal membuka kamera: ' + (err.message || err.name);
        }
    });
    stopBtn?.addEventListener('click', stopCam);

    @if($hasWatchableQueue)
    const statusEndpoint = @json(route('jobfair.public.ticket.status', $participant->token));
    const pollMs = {{ $hasLiveQueue ? 5000 : 8000 }};
    let pollInFlight = false;

    async function pollPublicQueueStatus() {
        if (stream || submitting || document.hidden || pollInFlight) return;
        pollInFlight = true;
        try {
            const res = await fetch(statusEndpoint, {
                cache: 'no-store',
                headers: { 'Accept': 'application/json', 'Cache-Control': 'no-cache' },
            });
            if (!res.ok) return;
            const payload = await res.json();
            let needReload = false;
            let calledNow = false;
            (payload.items || []).forEach((item) => {
                const card = document.querySelector(`[data-app-card="${item.id}"]`);
                if (!card) { needReload = true; return; }
                if (card.dataset.status !== item.status) {
                    if (item.status === 'sedang_interview') calledNow = true;
                    needReload = true;
                    return;
                }
                if (card.dataset.soon !== (item.is_soon ? '1' : '0')) {
                    needReload = true;
                    return;
                }
                const aheadEl = card.querySelector('[data-q-ahead]');
                if (aheadEl) aheadEl.textContent = item.ahead_count;
            });
            if (calledNow && navigator.vibrate) {
                try { navigator.vibrate([200, 100, 200]); } catch (_) {}
            }
            if (needReload) window.location.replace(window.location.href);
        } catch (e) {
        } finally {
            pollInFlight = false;
        }
    }

    setInterval(pollPublicQueueStatus, pollMs);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) pollPublicQueueStatus();
    });
    window.addEventListener('focus', pollPublicQueueStatus);
    @endif
})();
</script>
@endpush
