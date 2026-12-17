@extends('layouts.app')

@section('title', 'Scan QR Check-In - '.$event->nama)

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Scanner QR Check-In Job Fair</h1>
        <p class="text-sm text-slate-600">{{ $event->nama }} &middot; Hadir <span class="font-bold text-emerald-700">{{ $event->hadir_count }}</span> dari <span class="font-bold text-slate-900">{{ $event->participants_count }}</span> pendaftar</p>
    </div>
    <div class="flex flex-wrap gap-2">
        @if($event->terbuka_untuk_umum)
            <a href="{{ route('admin.jobfair.print-gate', $event) }}" target="_blank" class="btn-secondary border-emerald-300 text-emerald-800 hover:bg-emerald-50"><i class="fas fa-print text-emerald-600"></i><span>Cetak A4 QR Gerbang Umum</span></a>
        @endif
        <a href="{{ route('admin.jobfair.show', $event) }}" class="btn-secondary">&larr; Kembali ke Event</a>
    </div>
</div>

@if(session('warning'))
    <div class="mb-5 bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3 rounded-xl text-sm flex items-center gap-2.5">
        <i class="fas fa-exclamation-triangle text-amber-600"></i>
        <span>{{ session('warning') }}</span>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    {{-- Kolom 1: Scanner Kamera (jsQR Lokal + Pilih Kamera + Foto Fallback) --}}
    <div class="card">
        <div class="flex items-center justify-between gap-2 mb-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">1. Scan Langsung via Kamera</h2>
                <p class="text-xs text-slate-500">Berjalan di semua browser modern (Chrome, Edge, Firefox) tanpa koneksi internet.</p>
            </div>
            <span id="camStatusBadge" class="badge badge-slate shrink-0">Kamera Nonaktif</span>
        </div>

        <div class="bg-slate-900 rounded-xl overflow-hidden aspect-video flex items-center justify-center relative mb-3">
            <video id="qrVideo" class="w-full h-full object-cover hidden" autoplay playsinline muted></video>
            <canvas id="qrWorkCanvas" class="hidden"></canvas>
            <div id="qrPlaceholder" class="text-center text-slate-400 px-6">
                <i class="fas fa-qrcode text-4xl mb-2 block opacity-70"></i>
                <p class="text-xs">Klik tombol <strong>Aktifkan Kamera</strong> di bawah untuk mulai memindai QR Code alumni.</p>
            </div>
            <div id="qrTargetBox" class="hidden pointer-events-none absolute inset-0 flex items-center justify-center">
                <div class="w-44 h-44 border-2 border-emerald-400 rounded-xl shadow-[0_0_0_9999px_rgba(15,23,42,0.35)]"></div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 mb-3">
            <button type="button" id="startCamBtn" class="btn-primary text-xs">
                <i class="fas fa-camera"></i><span>Aktifkan Kamera</span>
            </button>
            <button type="button" id="stopCamBtn" class="btn-secondary text-xs hidden">
                <i class="fas fa-stop"></i><span>Matikan Kamera</span>
            </button>
            <select id="cameraSelect" class="input py-1.5 text-xs w-auto hidden" title="Pilih kamera"></select>
            <label class="btn-secondary text-xs cursor-pointer">
                <i class="fas fa-image"></i><span>Scan dari Foto / Gambar</span>
                <input type="file" id="qrImageFile" accept="image/*" capture="environment" class="hidden">
            </label>
        </div>

        <p id="camHint" class="text-xs text-slate-500 min-h-[1rem]"></p>
    </div>

    {{-- Kolom 2: Input Manual / Scanner USB + Panduan --}}
    <div class="space-y-6">
        <div class="card">
            <h2 class="text-base font-bold text-slate-900 mb-1">2. Scanner USB / Input Kode Tiket</h2>
            <p class="text-xs text-slate-500 mb-4">Jika perangkat tidak memiliki kamera, arahkan scanner barcode USB ke kotak ini atau ketik kode 12 karakter yang tertulis di bawah QR alumni.</p>

            <form id="scanSubmitForm" method="POST" action="{{ route('admin.jobfair.scan.submit', $event) }}" class="space-y-3">
                @csrf
                <div>
                    <label class="label">Kode Tiket / Tautan QR</label>
                    <input id="qr_input"
                           name="qr_input"
                           value="{{ old('qr_input') }}"
                           autofocus
                           autocomplete="off"
                           placeholder="Contoh: AB12CD34EF56 atau tempel URL check-in"
                           class="input font-mono text-sm"
                           required>
                    @error('qr_input')
                        <p class="text-rose-600 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="btn-primary w-full justify-center">
                    <i class="fas fa-check-circle"></i><span>Verifikasi &amp; Catat Hadir</span>
                </button>
            </form>
        </div>

        <div class="card bg-slate-50 border-slate-200">
            <h3 class="text-sm font-bold text-slate-900 mb-2"><i class="fas fa-info-circle text-brand-600 mr-1.5"></i>Alur Check-In &amp; Stan Job Fair (1 Arah)</h3>
            <ul class="text-xs text-slate-600 space-y-1.5 list-disc pl-4">
                <li><strong>Di Gerbang BKK (Check-In Kehadiran):</strong> Panitia memindai <strong>Tiket QR Peserta</strong> (alumni maupun peserta umum) satu kali di sini melalui kamera, foto QR, kode 12 karakter, atau scanner USB.</li>
                <li><strong>Di Stan Perusahaan:</strong> Perusahaan cukup memajang <strong>QR Stan / Tanda Tenant A4</strong>; peserta memindai QR stan dari HP masing-masing untuk melamar dan masuk antrean Walk-In (perusahaan tidak perlu scan balik peserta).</li>
            </ul>
        </div>
    </div>
</div>

<div class="card">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
        <h2 class="text-base font-bold text-slate-900">10 Check-In Terakhir</h2>
        <div class="flex flex-wrap gap-1.5">
            <a href="{{ route('admin.jobfair.attendance.export', [$event, 'format' => 'pdf']) }}" class="btn-secondary text-xs py-1 px-2.5"><i class="fas fa-file-pdf text-rose-600"></i><span>Unduh PDF</span></a>
            <a href="{{ route('admin.jobfair.attendance.export', [$event, 'format' => 'xls']) }}" class="btn-secondary text-xs py-1 px-2.5"><i class="fas fa-file-excel text-emerald-700"></i><span>Excel</span></a>
            <a href="{{ route('admin.jobfair.attendance.export', [$event, 'format' => 'csv']) }}" class="btn-secondary text-xs py-1 px-2.5"><i class="fas fa-file-csv text-slate-600"></i><span>CSV</span></a>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                    <th class="py-2 pr-3">Nama Peserta</th>
                    <th class="py-2 pr-3">Jurusan / Pendidikan</th>
                    <th class="py-2 pr-3">Kode Tiket</th>
                    <th class="py-2 pr-3">Waktu Check-in</th>
                    <th class="py-2">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($recentCheckins as $p)
                    <tr>
                        <td class="py-2.5 pr-3">
                            <span class="font-semibold text-slate-900">{{ $p->nama_peserta }}</span>
                            <span class="badge {{ $p->is_umum ? 'badge-amber' : 'badge-blue' }} text-[10px] ml-1">{{ $p->kategori_label }}</span>
                        </td>
                        <td class="py-2.5 pr-3 text-slate-600 text-xs">{{ $p->latar_label }}</td>
                        <td class="py-2.5 pr-3 font-mono text-xs text-brand-700">{{ $p->token }}</td>
                        <td class="py-2.5 pr-3 text-xs text-slate-600 tabular-nums">{{ $p->checked_in_at->format('d/m/Y H:i:s') }}</td>
                        <td class="py-2.5">
                            <div class="flex items-center gap-3 text-xs font-semibold">
                                <a href="{{ route('admin.jobfair.show', $event) }}#edit-presensi-{{ $p->id }}" class="text-amber-700 hover:underline">Kelola</a>
                                <form method="POST" action="{{ route('admin.jobfair.attendance.destroy', $p) }}" onsubmit="return confirm('Hapus presensi {{ $p->nama_peserta }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-5 text-center text-slate-500">Belum ada peserta yang melakukan check-in.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/jsQR.js') }}"></script>
<script>
(function () {
    const startBtn = document.getElementById('startCamBtn');
    const stopBtn = document.getElementById('stopCamBtn');
    const camSelect = document.getElementById('cameraSelect');
    const fileInput = document.getElementById('qrImageFile');
    const video = document.getElementById('qrVideo');
    const canvas = document.getElementById('qrWorkCanvas');
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    const placeholder = document.getElementById('qrPlaceholder');
    const targetBox = document.getElementById('qrTargetBox');
    const statusBadge = document.getElementById('camStatusBadge');
    const hint = document.getElementById('camHint');
    const input = document.getElementById('qr_input');
    const form = document.getElementById('scanSubmitForm');

    let stream = null;
    let rafId = null;
    let submitting = false;

    function setHint(text, isError = false) {
        hint.textContent = text;
        hint.className = isError ? 'text-xs text-rose-600 font-medium min-h-[1rem]' : 'text-xs text-slate-500 min-h-[1rem]';
    }

    function stopCamera() {
        if (rafId) {
            cancelAnimationFrame(rafId);
            rafId = null;
        }
        if (stream) {
            stream.getTracks().forEach(t => t.stop());
            stream = null;
        }
        video.srcObject = null;
        video.classList.add('hidden');
        targetBox.classList.add('hidden');
        placeholder.classList.remove('hidden');
        startBtn.classList.remove('hidden');
        stopBtn.classList.add('hidden');
        statusBadge.textContent = 'Kamera Nonaktif';
        statusBadge.className = 'badge badge-slate shrink-0';
    }

    function handleDecoded(rawValue) {
        if (!rawValue || submitting) return;
        submitting = true;
        input.value = rawValue.trim();
        stopCamera();
        setHint('QR terbaca! Memverifikasi check-in...');
        form.submit();
    }

    async function loadCameraList(activeDeviceId) {
        if (!navigator.mediaDevices?.enumerateDevices) return;
        try {
            const devices = await navigator.mediaDevices.enumerateDevices();
            const cams = devices.filter(d => d.kind === 'videoinput');
            if (cams.length > 1) {
                camSelect.innerHTML = '';
                cams.forEach((cam, idx) => {
                    const opt = document.createElement('option');
                    opt.value = cam.deviceId;
                    opt.textContent = cam.label || ('Kamera ' + (idx + 1));
                    if (activeDeviceId && cam.deviceId === activeDeviceId) opt.selected = true;
                    camSelect.appendChild(opt);
                });
                camSelect.classList.remove('hidden');
            }
        } catch (e) {}
    }

    function scanFrame() {
        if (submitting || !stream) return;
        if (video.readyState >= video.HAVE_CURRENT_DATA && video.videoWidth > 0 && video.videoHeight > 0) {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

            if (typeof jsQR === 'function') {
                const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                const code = jsQR(imgData.data, imgData.width, imgData.height, { inversionAttempts: 'dontInvert' });
                if (code && code.data) {
                    handleDecoded(code.data);
                    return;
                }
            }
        }
        rafId = requestAnimationFrame(scanFrame);
    }

    async function startCamera(deviceId = null) {
        if (!window.isSecureContext) {
            setHint('Browser memblokir kamera karena halaman dibuka bukan dari localhost/HTTPS. Buka aplikasi lewat http://127.0.0.1 atau gunakan tombol "Scan dari Foto / Gambar".', true);
            return;
        }
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setHint('Browser ini tidak mendukung akses kamera langsung. Gunakan tombol "Scan dari Foto / Gambar" atau ketik kode tiket.', true);
            return;
        }
        if (typeof jsQR !== 'function') {
            setHint('Decoder QR lokal gagal dimuat. Muat ulang halaman atau gunakan input kode tiket.', true);
            return;
        }

        stopCamera();
        setHint('Meminta izin akses kamera...');

        const attempts = deviceId
            ? [{ video: { deviceId: { exact: deviceId } }, audio: false }, { video: true, audio: false }]
            : [{ video: { facingMode: { ideal: 'environment' } }, audio: false }, { video: true, audio: false }];

        let lastError = null;
        for (const constraints of attempts) {
            try {
                stream = await navigator.mediaDevices.getUserMedia(constraints);
                break;
            } catch (err) {
                lastError = err;
            }
        }

        if (!stream) {
            const name = lastError?.name || '';
            if (name === 'NotAllowedError' || name === 'PermissionDeniedError') {
                setHint('Izin kamera ditolak. Klik ikon gembok/kamera di address bar browser -> Izinkan Kamera, lalu coba lagi.', true);
            } else if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
                setHint('Tidak ada perangkat kamera terdeteksi di laptop/HP ini. Gunakan tombol "Scan dari Foto / Gambar" atau input kode tiket.', true);
            } else if (name === 'NotReadableError' || name === 'TrackStartError') {
                setHint('Kamera sedang dipakai aplikasi lain (mis. Zoom/Meet/tab lain). Tutup aplikasi tersebut lalu coba lagi.', true);
            } else {
                setHint('Gagal membuka kamera (' + (lastError?.message || name || 'error tidak diketahui') + '). Gunakan tombol "Scan dari Foto / Gambar" atau ketik kode tiket.', true);
            }
            return;
        }

        try {
            video.srcObject = stream;
            await video.play();

            const activeTrack = stream.getVideoTracks()[0];
            await loadCameraList(activeTrack?.getSettings?.().deviceId || deviceId);

            video.classList.remove('hidden');
            targetBox.classList.remove('hidden');
            placeholder.classList.add('hidden');
            startBtn.classList.add('hidden');
            stopBtn.classList.remove('hidden');
            statusBadge.textContent = 'Memindai QR...';
            statusBadge.className = 'badge badge-green shrink-0';
            setHint('Arahkan QR Code tiket alumni ke kamera.');

            rafId = requestAnimationFrame(scanFrame);
        } catch (err) {
            setHint('Video kamera gagal dimulai: ' + (err.message || 'coba muat ulang halaman.'), true);
            stopCamera();
        }
    }

    startBtn?.addEventListener('click', () => startCamera(camSelect.value || null));
    stopBtn?.addEventListener('click', () => {
        stopCamera();
        setHint('');
    });
    camSelect?.addEventListener('change', () => {
        if (stream) startCamera(camSelect.value);
    });

    fileInput?.addEventListener('change', function () {
        const file = this.files?.[0];
        if (!file) return;
        if (typeof jsQR !== 'function') {
            setHint('Decoder QR lokal belum siap.', true);
            return;
        }
        const reader = new FileReader();
        reader.onload = function (ev) {
            const img = new Image();
            img.onload = function () {
                const maxDim = 1200;
                const scale = Math.min(1, maxDim / Math.max(img.width, img.height));
                canvas.width = Math.max(1, Math.round(img.width * scale));
                canvas.height = Math.max(1, Math.round(img.height * scale));
                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                const code = jsQR(imgData.data, imgData.width, imgData.height, { inversionAttempts: 'attemptBoth' });
                if (code && code.data) {
                    handleDecoded(code.data);
                } else {
                    setHint('QR Code tidak terbaca pada foto/gambar tersebut. Pastikan gambar jelas atau ketik kode tiket manual.', true);
                }
            };
            img.src = ev.target.result;
        };
        reader.readAsDataURL(file);
        this.value = '';
    });
})();
</script>
@endpush
