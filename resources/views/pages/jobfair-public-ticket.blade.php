@extends('layouts.app')

@section('title', 'Tiket QR & Antrean Peserta Umum - '.$event->nama)

@section('content')
@php
    $hasLiveQueue = $applications->whereIn('status', ['antre_interview', 'sedang_interview'])->isNotEmpty();
    $hasWatchableQueue = $applications->whereIn('status', ['menunggu', 'antre_interview', 'sedang_interview'])->isNotEmpty();
    $isCheckedIn = (bool) $participant->checked_in_at;
    $hasApps = $applications->isNotEmpty();
    $calledApp = $applications->firstWhere('status', 'sedang_interview');

    $errors = $errors ?? new \Illuminate\Support\ViewErrorBag();
    $ticketBlock = function () use ($participant, $event, $errors) {
        ob_start();
@endphp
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
            <div class="pt-1 space-y-2.5 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="text-slate-500">
                        <i class="fas fa-info-circle text-brand-600 mr-1"></i>
                        Status kehadiran: <strong class="text-slate-800">{{ $participant->checked_in_at ? 'Hadir ('.$participant->checked_in_at->format('d/m/Y H:i').')' : 'Belum Check-in di lokasi' }}</strong>
                    </div>
                    @if($participant->umum_cv_path)
                        <a href="{{ route('jobfair.public.cv', $participant->token) }}" class="btn-secondary py-1.5 px-3 text-xs">
                            <i class="fas fa-file-alt text-brand-600"></i><span>Unduh CV Saya</span>
                        </a>
                    @else
                        <span class="badge badge-amber">Belum melampirkan CV</span>
                    @endif
                </div>
                @if($event->status === 'dibuka')
                    <form method="POST" action="{{ route('jobfair.public.cv.upload', $participant->token) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2 bg-slate-50 border border-slate-200 rounded-xl p-2.5 no-print">
                        @csrf
                        <label class="text-[11px] font-semibold text-slate-600 shrink-0">{{ $participant->umum_cv_path ? 'Ganti CV:' : 'Unggah CV (PDF/Foto, maks 5MB):' }}</label>
                        <input type="file" name="umum_cv" accept="application/pdf,image/jpeg,image/png,image/webp" class="input py-1 text-xs flex-1 min-w-[180px]" required>
                        <button type="submit" class="btn-primary py-1.5 px-3 text-xs shrink-0"><i class="fas fa-upload"></i><span>{{ $participant->umum_cv_path ? 'Perbarui CV' : 'Unggah CV' }}</span></button>
                    </form>
                    @error('umum_cv')<p class="text-rose-600 text-xs">{{ $message }}</p>@enderror
                @endif
            </div>
        </div>
    </div>
@php
        return ob_get_clean();
    };
@endphp

<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 no-print">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <span class="badge badge-blue">Peserta Umum Job Fair</span>
                <span class="badge {{ $isCheckedIn ? 'badge-green' : 'badge-amber' }}">
                    {{ $isCheckedIn ? 'Sudah Check-in Gerbang' : 'Terdaftar (Belum Check-in)' }}
                </span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $event->nama }}</h1>
            <p class="text-xs text-slate-500">{{ $event->tanggal_mulai->format('d/m/Y H:i') }} &middot; {{ $event->lokasi ?? '-' }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" id="copyTicketLinkBtn" class="btn-secondary text-xs"><i class="fas fa-link text-brand-600"></i><span>Salin Link Tiket</span></button>
            <button type="button" onclick="window.print()" class="btn-secondary text-xs"><i class="fas fa-print"></i><span>Cetak Tiket</span></button>
            <a href="{{ route('jobfair.publik') }}" class="btn-secondary text-xs">&larr; Agenda Job Fair</a>
        </div>
    </div>

    {{-- Panduan Alur 3 Langkah Peserta Umum --}}
    <div class="card no-print p-4 sm:p-5 space-y-3 bg-gradient-to-r from-slate-50 via-white to-brand-50/30">
        <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Alur Langkah Anda di Job Fair</div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
            <div class="rounded-xl border p-3 flex items-start gap-2.5 {{ $isCheckedIn ? 'border-emerald-200 bg-emerald-50/70 text-emerald-900' : 'border-brand-300 bg-brand-50 text-brand-950' }}">
                <span class="w-6 h-6 rounded-full flex items-center justify-center font-extrabold shrink-0 {{ $isCheckedIn ? 'bg-emerald-600 text-white' : 'bg-brand-600 text-white' }}">
                    {!! $isCheckedIn ? '<i class="fas fa-check text-[10px]"></i>' : '1' !!}
                </span>
                <div>
                    <div class="font-bold">1. Check-In di Gerbang</div>
                    <p class="mt-0.5 opacity-90">{{ $isCheckedIn ? 'Selesai. Anda sudah tercatat hadir di lokasi.' : 'Tunjukkan QR Tiket di bawah ke panitia gerbang atau scan QR Gerbang Umum.' }}</p>
                </div>
            </div>

            <div class="rounded-xl border p-3 flex items-start gap-2.5 {{ $hasApps ? 'border-emerald-200 bg-emerald-50/70 text-emerald-900' : ($isCheckedIn ? 'border-brand-300 bg-brand-50 text-brand-950' : 'border-slate-200 bg-white text-slate-500') }}">
                <span class="w-6 h-6 rounded-full flex items-center justify-center font-extrabold shrink-0 {{ $hasApps ? 'bg-emerald-600 text-white' : ($isCheckedIn ? 'bg-brand-600 text-white' : 'bg-slate-200 text-slate-600') }}">
                    {!! $hasApps ? '<i class="fas fa-check text-[10px]"></i>' : '2' !!}
                </span>
                <div>
                    <div class="font-bold">2. Scan QR Stan / Pre-Apply</div>
                    <p class="mt-0.5 opacity-90">{{ $hasApps ? 'Sudah melamar ke '.$applications->count().' stan perusahaan.' : 'Scan barcode QR di meja stan perusahaan atau klik Pre-Apply pada daftar stan.' }}</p>
                </div>
            </div>

            <div class="rounded-xl border p-3 flex items-start gap-2.5 {{ $calledApp ? 'border-brand-500 bg-brand-600 text-white' : ($hasApps ? 'border-amber-300 bg-amber-50 text-amber-950' : 'border-slate-200 bg-white text-slate-500') }}">
                <span class="w-6 h-6 rounded-full flex items-center justify-center font-extrabold shrink-0 {{ $calledApp ? 'bg-white text-brand-700' : ($hasApps ? 'bg-amber-500 text-white' : 'bg-slate-200 text-slate-600') }}">
                    3
                </span>
                <div>
                    <div class="font-bold">3. Antre &amp; Masuk Wawancara</div>
                    <p class="mt-0.5 opacity-90">
                        @if($calledApp)
                            Giliran Anda sedang dipanggil! Segera menuju ruangan wawancara yang tertera di bawah.
                        @elseif($hasApps)
                            Pantau kotak antrean di bawah (update otomatis tiap 5 detik).
                        @else
                            Nomor antrean &amp; lokasi ruang wawancara akan muncul setelah daftar stan.
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Bila belum check-in, Tiket QR ditampilkan paling atas agar mudah di-scan panitia --}}
    @if(!$isCheckedIn)
        {!! $ticketBlock() !!}
    @endif

    {{-- Antrean Walk-In Interview & Status Lamaran Stan (Prioritas teratas jika sudah punya lamaran) --}}
    @if($hasApps || !$isCheckedIn)
    <div id="antrean-stan" class="card no-print">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
            <div>
                <h2 class="text-base font-bold text-slate-900"><i class="fas fa-list-ol text-brand-600 mr-1.5"></i>Antrean Walk-In &amp; Lamaran Stan Saya ({{ $applications->count() }})</h2>
                <p class="text-xs text-slate-500">Status antrean, panggilan wawancara, dan lokasi ruangan diperbarui otomatis tanpa perlu refresh.</p>
            </div>
            @if($hasWatchableQueue)
                <span class="badge {{ $hasLiveQueue ? 'badge-amber' : 'badge-slate' }} self-start sm:self-center">
                    <i class="fas fa-sync-alt fa-spin mr-1"></i>{{ $hasLiveQueue ? 'Update otomatis tiap 5 detik' : 'Pantau status otomatis' }}
                </span>
            @endif
        </div>

        @if($applications->isEmpty())
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-6 text-center text-xs text-slate-500">
                Anda belum mendaftar ke stan perusahaan mana pun. Silakan pilih <strong>Pre-Apply Stan</strong> pada daftar stan di bawah atau scan QR stan saat berada di lokasi.
            </div>
        @else
            <div class="space-y-3.5">
                @foreach($applications as $app)
                    @include('partials.walkin-queue-card', [
                        'app' => $app,
                        'showEventName' => false,
                        'showLamaranLink' => false,
                    ])
                @endforeach
            </div>
        @endif
    </div>
    @endif

    {{-- Daftar Stan & Scan QR Stan --}}
    @if($event->status === 'dibuka' && $event->terbuka_untuk_umum)
    @if(!$isCheckedIn)
        <div class="bg-amber-50 border border-amber-300 text-amber-950 rounded-2xl p-4 text-xs flex items-start gap-3 no-print">
            <i class="fas fa-door-open text-amber-600 text-base mt-0.5 shrink-0"></i>
            <div>
                <div class="font-bold text-sm">Wajib Check-In di Gerbang BKK Terlebih Dahulu</div>
                <p class="mt-0.5 leading-relaxed">Anda dapat melakukan <strong>Pre-Apply</strong> online dari daftar stan, tetapi untuk <strong>Scan QR Stan</strong> di lokasi hari-H, status Anda harus sudah <strong>Check-In (Hadir)</strong> terlebih dahulu dengan menunjukkan Tiket QR di atas ke panitia gerbang atau memindai <strong>QR Gerbang Umum</strong> di pintu masuk.</p>
            </div>
        </div>
    @endif
    <div id="scan-stan" class="grid grid-cols-1 lg:grid-cols-2 gap-6 no-print">
        <div class="card">
            <h2 class="text-base font-bold text-slate-900 mb-1">Scan QR Stan Perusahaan</h2>
            @if(!$isCheckedIn)
                <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50/70 p-5 text-center space-y-2">
                    <div class="w-11 h-11 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center mx-auto">
                        <i class="fas fa-lock"></i>
                    </div>
                    <div class="text-sm font-bold text-amber-950">Scan QR Stan Aktif Setelah Check-In Gerbang</div>
                    <p class="text-xs text-amber-900 leading-relaxed">
                        Tunjukkan <strong>Tiket QR</strong> di atas ke panitia gerbang masuk (atau scan <strong>QR Gerbang Umum</strong>) hingga status menjadi <strong>Sudah Check-in Gerbang</strong>. Setelah itu, kamera scan stan langsung terbuka otomatis.
                    </p>
                </div>
            @else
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
            @endif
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
                            <div class="text-slate-500 mt-0.5">
                                Posisi: {{ $comp->posisi_dibuka ?: '-' }}
                                @if($comp->butuh_ruang_interview && $comp->ruang_interview)
                                    &bull; Ruang: <strong class="text-emerald-700">{{ $comp->ruang_interview }}</strong>
                                @endif
                            </div>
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

    {{-- Setelah sudah Check-In, Tiket QR & Identitas diringkas ke panel lipat di bawah agar layar HP fokus ke Scan Stan & Antrean --}}
    @if($isCheckedIn)
        <details class="card p-4 sm:p-5">
            <summary class="cursor-pointer font-bold text-sm text-slate-800 flex items-center justify-between gap-2 select-none">
                <span><i class="fas fa-qrcode text-brand-600 mr-1.5"></i>Lihat Tiket QR &amp; Identitas Saya (Kode: <span class="font-mono text-brand-700">{{ $participant->token }}</span>)</span>
                <span class="text-xs font-semibold text-brand-600">Buka / Tutup</span>
            </summary>
            <div class="mt-4">
                {!! $ticketBlock() !!}
            </div>
        </details>
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/qrcode.min.js') }}"></script>
<script src="{{ asset('js/jsQR.js') }}"></script>
<script>
(function () {
    try {
        localStorage.setItem('bkk_public_jobfair_ticket', JSON.stringify({
            token: @json($participant->token),
            url: @json(route('jobfair.public.ticket', $participant->token)),
            nama: @json($participant->umum_nama),
            event: @json($event->nama),
            expiresAt: Date.now() + (3 * 24 * 60 * 60 * 1000)
        }));
    } catch (_) {}

    const copyBtn = document.getElementById('copyTicketLinkBtn');
    copyBtn?.addEventListener('click', async () => {
        const ticketUrl = @json(route('jobfair.public.ticket', $participant->token));
        try {
            if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(ticketUrl);
            } else {
                const tmp = document.createElement('input');
                tmp.value = ticketUrl;
                document.body.appendChild(tmp);
                tmp.select();
                document.execCommand('copy');
                tmp.remove();
            }
            copyBtn.innerHTML = '<i class="fas fa-check text-emerald-600"></i><span>Link Tersalin!</span>';
            setTimeout(() => {
                copyBtn.innerHTML = '<i class="fas fa-link text-brand-600"></i><span>Salin Link Tiket</span>';
            }, 2500);
        } catch (_) {}
    });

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
                if (card.dataset.meta && item.meta_sig && card.dataset.meta !== item.meta_sig) {
                    needReload = true;
                    return;
                }
                const servEl = card.querySelector('[data-q-serving]');
                if (servEl) servEl.textContent = item.current_serving_no ? `#${item.current_serving_no}` : 'Belum mulai';
                const aheadEl = card.querySelector('[data-q-ahead]');
                if (aheadEl && !item.is_now) {
                    aheadEl.textContent = item.ahead_count === 0 ? 'Berikutnya!' : `${item.ahead_count} peserta`;
                }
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
