@extends('layouts.app')

@section('title', 'Walk-In Interview & Scan Stan')

@section('content')
@php
    $hasLiveQueue = $applications->whereIn('status', ['antre_interview', 'sedang_interview'])->isNotEmpty();
    $hasWatchableQueue = $applications->whereIn('status', ['menunggu', 'antre_interview', 'sedang_interview'])->isNotEmpty();
@endphp

<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Walk-In Interview &amp; Scan Barcode Stan</h1>
            <p class="text-sm text-slate-600">Scan QR stan perusahaan untuk otomatis melamar. Jika perusahaan membuka Walk-In Interview, nomor antrean Anda langsung aktif dan dipantau di sini.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('alumni.lamaran') }}" class="btn-secondary text-xs"><i class="fas fa-paper-plane"></i><span>Lamaran Saya</span></a>
            <a href="{{ route('jobfair.publik') }}" class="btn-secondary text-xs"><i class="fas fa-calendar-check"></i><span>Agenda Job Fair</span></a>
        </div>
    </div>

    {{-- 1. Antrean Walk-In Interview & Lamaran Stan Saya --}}
    <div class="card">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
            <div>
                <h2 class="text-base font-bold text-slate-900"><i class="fas fa-list-ol text-brand-600 mr-1.5"></i>Antrean Walk-In Interview Saya ({{ $applications->count() }})</h2>
                <p class="text-xs text-slate-500">Anda akan mendapat notifikasi otomatis ketika sisa antrean di depan Anda tinggal 2&ndash;3 peserta.</p>
            </div>
            @if($hasWatchableQueue)
                <span class="badge {{ $hasLiveQueue ? 'badge-amber' : 'badge-slate' }} self-start sm:self-center">
                    <i class="fas fa-sync-alt fa-spin mr-1"></i>{{ $hasLiveQueue ? 'Update otomatis tiap 5 detik' : 'Pantau status otomatis' }}
                </span>
            @endif
        </div>

        @if($applications->isEmpty())
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-8 text-center text-sm text-slate-500">
                Anda belum masuk antrean stan Job Fair mana pun. Silakan scan barcode QR di stan perusahaan atau pilih <strong>Pre-Apply CV</strong> pada agenda Job Fair.
            </div>
        @else
            <div class="space-y-3.5">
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
                    <div data-app-card="{{ $app->id }}" data-status="{{ $app->status }}" data-soon="{{ $isSoon ? '1' : '0' }}" class="border {{ $isNow ? 'border-brand-400 bg-brand-50/40' : ($isSoon ? 'border-amber-300 bg-amber-50/40' : 'border-slate-200 bg-white') }} rounded-2xl p-4 sm:p-5">
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-base font-extrabold text-slate-900">{{ $comp?->perusahaan?->nama_perusahaan ?? 'Perusahaan Mitra' }}</span>
                                    <span data-q-badge class="badge {{ $badgeClass }}">{{ $app->status_label }}</span>
                                    @if($comp?->butuh_ruang_interview)
                                        <span class="badge badge-green">Walk-In Interview</span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-600">
                                    {{ $app->jobFair?->nama ?? '-' }} &bull; Posisi: <strong>{{ $app->posisi_dilamar ?: '-' }}</strong>
                                </div>
                                <div class="text-xs text-slate-500 flex flex-wrap gap-x-4 gap-y-1 pt-0.5">
                                    <span><i class="fas fa-store text-slate-400 mr-1"></i>Tenant: <strong>{{ $comp?->booth_kode ?: '-' }}</strong></span>
                                    @if($comp?->butuh_ruang_interview)
                                        <span><i class="fas fa-door-open text-emerald-600 mr-1"></i>Ruang Interview: <strong>{{ $comp?->ruang_interview ?: 'Menunggu konfirmasi BKK' }}</strong></span>
                                    @endif
                                    @if($app->lamaran)
                                        <a href="{{ route('alumni.lamaran') }}" class="text-brand-600 font-semibold hover:underline"><i class="fas fa-paper-plane mr-1"></i>Status Lamaran: {{ $app->lamaran->status_label }}</a>
                                    @endif
                                </div>
                            </div>

                            {{-- Kotak Hitungan Antrean --}}
                            <div class="flex flex-wrap items-center gap-3 shrink-0">
                                <div class="rounded-xl bg-white border border-slate-200 px-4 py-2.5 text-center min-w-[92px]">
                                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Nomor Anda</div>
                                    <div class="text-2xl font-black tabular-nums text-brand-700">#{{ $app->nomor_antrean ?? '-' }}</div>
                                </div>

                                @if(in_array($app->status, ['antre_interview', 'sedang_interview'], true))
                                    <div class="rounded-xl bg-white border border-slate-200 px-4 py-2.5 text-center min-w-[105px]">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Sedang Masuk</div>
                                        <div data-q-serving class="text-xl font-black tabular-nums text-slate-900">
                                            {{ $app->current_serving_no ? '#'.$app->current_serving_no : 'Belum mulai' }}
                                        </div>
                                    </div>
                                    <div class="rounded-xl {{ $isNow ? 'bg-brand-600 text-white border-brand-600' : ($isSoon ? 'bg-amber-500 text-white border-amber-500' : 'bg-slate-900 text-white border-slate-900') }} border px-4 py-2.5 text-center min-w-[120px]">
                                        <div class="text-[10px] font-bold uppercase tracking-wider opacity-85">{{ $isNow ? 'Giliran' : 'Di Depan Anda' }}</div>
                                        <div data-q-ahead class="text-xl font-black tabular-nums">
                                            @if($isNow)
                                                SEKARANG
                                            @elseif($ahead === 0)
                                                Berikutnya!
                                            @else
                                                {{ $ahead }} peserta
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>

                        @if($isNow)
                            <div class="mt-3 rounded-xl bg-brand-600 text-white px-4 py-2.5 text-xs font-semibold flex items-center gap-2">
                                <i class="fas fa-bell"></i>
                                <span>Sekarang giliran Anda untuk Walk-In Interview! Silakan segera menuju <strong>{{ $ruang }}</strong>.</span>
                            </div>
                        @elseif($isSoon)
                            <div class="mt-3 rounded-xl bg-amber-100 border border-amber-300 text-amber-950 px-4 py-2.5 text-xs font-semibold flex items-center gap-2">
                                <i class="fas fa-exclamation-triangle text-amber-700"></i>
                                <span>
                                    @if($ahead === 0)
                                        Anda adalah <strong>giliran berikutnya</strong>! Harap bersiap di sekitar <strong>{{ $ruang }}</strong>.
                                    @else
                                        <strong>Segera bersiap!</strong> Tinggal <strong>{{ $ahead }} peserta lagi</strong> sebelum giliran Anda menuju <strong>{{ $ruang }}</strong>.
                                    @endif
                                </span>
                            </div>
                        @elseif($app->status === 'menunggu')
                            <div class="mt-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-600 px-3.5 py-2 text-xs">
                                <i class="fas fa-hourglass-half mr-1 text-slate-400"></i>
                                Lamaran &amp; CV Anda sudah tercatat. Menunggu perekrut meloloskan berkas ke tahap berikutnya atau memasukkan Anda ke antrean Walk-In Interview.
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- 2. Scanner QR Stan Perusahaan --}}
    @if(isset($unCheckedEvents) && $unCheckedEvents->isNotEmpty())
        <div class="bg-amber-50 border border-amber-300 text-amber-950 rounded-2xl p-4 text-xs flex items-start gap-3">
            <i class="fas fa-door-open text-amber-600 text-base mt-0.5 shrink-0"></i>
            <div>
                <div class="font-bold text-sm">Wajib Check-In di Gerbang BKK Terlebih Dahulu</div>
                <p class="mt-0.5 leading-relaxed">Sebelum memindai QR Stan perusahaan di lokasi Job Fair, pastikan Tiket QR Anda sudah di-scan oleh panitia BKK di gerbang masuk agar status Anda tercatat <strong>Hadir</strong>.</p>
            </div>
        </div>
    @endif
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="card">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Scan Barcode QR Stan Perusahaan</h2>
                    <p class="text-xs text-slate-500">Arahkan kamera ke barcode di meja/papan A4 stan perusahaan saat berada di Job Fair.</p>
                </div>
                <span id="walkinCamStatus" class="badge badge-slate">Kamera Nonaktif</span>
            </div>

            <div class="bg-slate-900 rounded-xl overflow-hidden aspect-video flex items-center justify-center relative mb-3">
                <video id="walkinQrVideo" class="w-full h-full object-cover hidden" autoplay playsinline muted></video>
                <canvas id="walkinQrCanvas" class="hidden"></canvas>
                <div id="walkinQrPlaceholder" class="text-center text-slate-400 px-6">
                    <i class="fas fa-qrcode text-3xl mb-2 block opacity-70"></i>
                    <p class="text-xs">Klik <strong>Aktifkan Kamera</strong> untuk memindai QR stan perusahaan.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="walkinStartCam" class="btn-primary text-xs"><i class="fas fa-camera"></i><span>Aktifkan Kamera</span></button>
                <button type="button" id="walkinStopCam" class="btn-secondary text-xs hidden"><i class="fas fa-stop"></i><span>Matikan</span></button>
                <label class="btn-secondary text-xs cursor-pointer">
                    <i class="fas fa-image"></i><span>Scan Foto QR</span>
                    <input type="file" id="walkinQrFile" accept="image/*" capture="environment" class="hidden">
                </label>
            </div>
            <p id="walkinCamHint" class="text-xs text-slate-500 mt-2"></p>
        </div>

        <div class="card space-y-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Input Kode Stan / Tenant Manual</h2>
                <p class="text-xs text-slate-500">Masukkan kode QR stan (misal <code class="text-slate-800">STAN-XXXX</code>) atau kode tenant (misal <code class="text-slate-800">Tenant A-01</code>) untuk melamar otomatis.</p>
            </div>

            <form id="walkinScanForm" method="POST" action="{{ route('alumni.walk-in-interview.scan') }}" class="space-y-3" onsubmit="const b=this.querySelector('button[type=submit]');if(b){b.disabled=true;b.classList.add('opacity-70');}">
                @csrf
                <div>
                    <label class="label">Kode QR Stan / Kode Tenant</label>
                    <input id="walkin_qr_input" name="qr_input" value="{{ old('qr_input', request('stan')) }}" class="input font-mono text-sm" placeholder="Contoh: STAN-AB12CD34" required>
                    @error('qr_input')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn-primary w-full"><i class="fas fa-paper-plane"></i><span>Kirim Lamaran / Masuk Antrean Stan</span></button>
            </form>

            @if($openWalkInCompanies->isNotEmpty())
                <div class="pt-3 border-t border-slate-100">
                    <div class="text-xs font-bold text-slate-700 mb-2">Stan Aktif Hari Ini ({{ $openWalkInCompanies->count() }}):</div>
                    <div class="max-h-40 overflow-y-auto space-y-1.5 text-xs">
                        @foreach($openWalkInCompanies as $oc)
                            <div class="flex items-center justify-between gap-2 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5">
                                <span class="font-medium text-slate-800 truncate">{{ $oc->perusahaan?->nama_perusahaan ?? '-' }} {{ $oc->booth_kode ? '('.$oc->booth_kode.')' : '' }}</span>
                                <div class="flex items-center gap-1 shrink-0">
                                    @if(isset($oc->match_score))
                                        <span class="badge {{ $oc->match_score >= 70 ? 'badge-green' : ($oc->match_score >= 45 ? 'badge-blue' : 'badge-slate') }} text-[10px]">{{ $oc->match_score }}% Cocok</span>
                                    @endif
                                    <span class="badge {{ $oc->butuh_ruang_interview ? 'badge-green' : 'badge-blue' }} text-[10px]">
                                        {{ $oc->butuh_ruang_interview ? 'Walk-In' : 'Lamar Stan' }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/jsQR.js') }}"></script>
<script>
(function () {
    const startBtn = document.getElementById('walkinStartCam');
    const stopBtn = document.getElementById('walkinStopCam');
    const fileInput = document.getElementById('walkinQrFile');
    const video = document.getElementById('walkinQrVideo');
    const canvas = document.getElementById('walkinQrCanvas');
    const ctx = canvas ? canvas.getContext('2d', { willReadFrequently: true }) : null;
    const placeholder = document.getElementById('walkinQrPlaceholder');
    const statusBadge = document.getElementById('walkinCamStatus');
    const hint = document.getElementById('walkinCamHint');
    const input = document.getElementById('walkin_qr_input');
    const form = document.getElementById('walkinScanForm');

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
        if (statusBadge) {
            statusBadge.textContent = 'Kamera Nonaktif';
            statusBadge.className = 'badge badge-slate';
        }
    }

    function decoded(val) {
        if (!val || submitting) return;
        submitting = true;
        input.value = val.trim();
        stopCam();
        form.submit();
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
                if (code?.data) { decoded(code.data); return; }
            }
        }
        rafId = requestAnimationFrame(tick);
    }

    startBtn?.addEventListener('click', async () => {
        if (!navigator.mediaDevices?.getUserMedia) {
            hint.textContent = 'Kamera tidak didukung di browser/konteks ini. Gunakan "Scan Foto QR" atau ketik kode stan.';
            return;
        }
        try {
            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false });
            } catch (_) {
                stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
            }
            video.srcObject = stream;
            await video.play();
            video.classList.remove('hidden');
            placeholder?.classList.add('hidden');
            startBtn.classList.add('hidden');
            stopBtn.classList.remove('hidden');
            statusBadge.textContent = 'Memindai QR Stan...';
            statusBadge.className = 'badge badge-green';
            rafId = requestAnimationFrame(tick);
        } catch (err) {
            hint.textContent = 'Gagal membuka kamera: ' + (err.message || err.name);
        }
    });

    stopBtn?.addEventListener('click', stopCam);

    fileInput?.addEventListener('change', function () {
        const f = this.files?.[0];
        if (!f || !ctx || typeof jsQR !== 'function') return;
        const r = new FileReader();
        r.onload = (ev) => {
            const img = new Image();
            img.onload = () => {
                canvas.width = img.width;
                canvas.height = img.height;
                ctx.drawImage(img, 0, 0);
                const d = ctx.getImageData(0, 0, canvas.width, canvas.height);
                const code = jsQR(d.data, d.width, d.height, { inversionAttempts: 'attemptBoth' });
                if (code?.data) decoded(code.data);
                else hint.textContent = 'QR tidak terbaca pada gambar.';
            };
            img.src = ev.target.result;
        };
        r.readAsDataURL(f);
    });

    @if($hasWatchableQueue)
        // Polling cepat tanpa cache agar status Dipanggil Wawancara langsung tampil di HP tanpa refresh manual
        const statusEndpoint = @json(route('alumni.walk-in-interview.status'));
        const pollMs = {{ $hasLiveQueue ? 5000 : 8000 }};
        let pollInFlight = false;

        async function pollWalkInStatus() {
            if (stream || submitting || document.hidden || pollInFlight) return;
            pollInFlight = true;
            try {
                const res = await fetch(statusEndpoint, {
                    cache: 'no-store',
                    headers: { 'Accept': 'application/json', 'Cache-Control': 'no-cache' },
                    credentials: 'same-origin',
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
                if (needReload) {
                    window.location.replace(window.location.href);
                }
            } catch (e) {
            } finally {
                pollInFlight = false;
            }
        }

        setInterval(pollWalkInStatus, pollMs);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) pollWalkInStatus();
        });
        window.addEventListener('focus', pollWalkInStatus);
    @endif
})();
</script>
@endpush
