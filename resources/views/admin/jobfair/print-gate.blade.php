<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Poster QR Gerbang Peserta Umum - {{ $event->nama }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: #e2e8f0;
        }
        @page {
            size: A4 portrait;
            margin: 12mm;
        }
        .a4-poster {
            width: 186mm;
            min-height: 270mm;
            margin: 20px auto;
            background: #ffffff;
            box-sizing: border-box;
        }
        @media print {
            body {
                background: #ffffff !important;
                margin: 0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .no-print { display: none !important; }
            .a4-poster {
                width: 100%;
                min-height: 268mm;
                margin: 0 !important;
                box-shadow: none !important;
                border-radius: 0 !important;
            }
        }
    </style>
</head>
<body class="text-slate-900">
    <div class="no-print sticky top-0 z-20 bg-slate-900 text-white px-4 py-3 shadow-md">
        <div class="max-w-3xl mx-auto flex flex-wrap items-center justify-between gap-3">
            <div class="text-sm font-bold">Pratinjau Cetak Poster A4 &mdash; QR Gerbang Peserta Umum</div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.jobfair.show', $event) }}" class="px-3 py-1.5 rounded-lg bg-slate-700 hover:bg-slate-600 text-xs font-semibold">&larr; Kembali</a>
                <button type="button" onclick="window.print()" class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-xs font-bold cursor-pointer">Cetak Poster A4</button>
            </div>
        </div>
    </div>

    <div class="a4-poster rounded-2xl shadow-xl overflow-hidden border-4 border-brand-700 flex flex-col justify-between">
        <div class="bg-brand-700 text-white px-8 py-6 flex items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                @php $signLogo = config('school.bkk_logo_path') ?: config('school.logo_path'); @endphp
                @if($signLogo)
                    <img src="{{ route('media.show', $signLogo) }}" alt="Logo" class="w-14 h-14 rounded-xl bg-white object-contain p-1 shrink-0">
                @endif
                <div>
                    <div class="text-xs font-bold uppercase tracking-[0.2em] opacity-90">Bursa Kerja Khusus &bull; {{ config('school.name') }}</div>
                    <h1 class="text-2xl font-black tracking-tight mt-0.5">{{ $event->nama }}</h1>
                </div>
            </div>
            <div class="text-right text-xs shrink-0">
                <div class="font-bold">{{ $event->tanggal_mulai?->format('d F Y') }}</div>
                <div class="opacity-90">{{ $event->lokasi ?? config('school.address') }}</div>
            </div>
        </div>

        <div class="flex-1 flex flex-col items-center justify-center text-center px-10 py-8 space-y-6">
            <div class="inline-flex items-center gap-2 px-5 py-2 rounded-full bg-emerald-50 border border-emerald-300 text-emerald-900 text-xs font-extrabold uppercase tracking-[0.18em]">
                Gerbang Masuk &bull; Check-In Peserta Umum
            </div>

            <div class="space-y-2">
                <h2 class="text-3xl font-black text-slate-900 tracking-tight uppercase">Scan QR Ini di Gerbang</h2>
                <p class="text-sm text-slate-600 max-w-md mx-auto">
                    Pengunjung umum wajib mengisi data diri &amp; check-in mandiri melalui QR Code ini sebelum memasuki area stan perusahaan.
                </p>
            </div>

            <div class="p-6 bg-white border-4 border-slate-900 rounded-3xl inline-flex flex-col items-center shadow-sm">
                <div id="gatePosterQr"></div>
                <div class="text-xs font-mono font-bold tracking-widest text-brand-700 mt-3">{{ $event->gate_token }}</div>
            </div>

            <div class="w-full max-w-lg grid grid-cols-3 gap-3 text-left text-xs pt-2">
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3">
                    <div class="font-black text-brand-700 mb-1">1. Scan QR</div>
                    <div class="text-slate-600">Buka kamera HP / Google Lens lalu arahkan ke QR Code di atas.</div>
                </div>
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3">
                    <div class="font-black text-brand-700 mb-1">2. Isi Data &amp; CV</div>
                    <div class="text-slate-600">Ketik nama, no. HP, NIK, pendidikan, &amp; unggah CV PDF.</div>
                </div>
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3">
                    <div class="font-black text-brand-700 mb-1">3. Langsung Hadir</div>
                    <div class="text-slate-600">Status langsung HADIR &amp; siap scan QR stan perusahaan.</div>
                </div>
            </div>
        </div>

        <div class="bg-slate-100 border-t border-slate-200 px-8 py-4 flex items-center justify-between text-xs text-slate-600">
            <span class="font-semibold">{{ config('school.short_name') }} &mdash; {{ config('school.name') }}</span>
            <span>Bagi Siswa / Alumni sekolah: tunjukkan Tiket QR akun ke scanner panitia gerbang.</span>
        </div>
    </div>

    <script src="{{ asset('js/qrcode.min.js') }}"></script>
    <script>
        (function () {
            const target = document.getElementById('gatePosterQr');
            if (target && typeof QRCode !== 'undefined') {
                new QRCode(target, {
                    text: @json($event->gate_public_url),
                    width: 280,
                    height: 280,
                    colorDark: '#0f172a',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M
                });
            }
        })();
    </script>
</body>
</html>
