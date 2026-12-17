<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $mode === 'interview' ? 'Tanda Ruang Interview' : 'Tanda Tenant Perusahaan' }} - {{ $perusahaan->nama_perusahaan ?? 'Mitra' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: #e2e8f0;
        }
        @page {
            size: A4 landscape;
            margin: 10mm;
        }
        .a4-sheet {
            width: 277mm;
            min-height: 188mm;
            margin: 24px auto;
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
            .no-print {
                display: none !important;
            }
            .a4-sheet {
                width: 100%;
                min-height: 185mm;
                margin: 0 !important;
                box-shadow: none !important;
                border-radius: 0 !important;
            }
        }
    </style>
</head>
<body class="text-slate-900">
    @php
        $isInterview = $mode === 'interview';
        $accentBg = $isInterview ? 'bg-emerald-700' : 'bg-blue-700';
        $accentBorder = $isInterview ? 'border-emerald-700' : 'border-blue-700';
        $accentSoft = $isInterview ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-blue-50 border-blue-200 text-blue-900';
        $roomLabel = $isInterview
            ? ($company->ruang_interview ?: 'RUANG INTERVIEW')
            : ($company->booth_kode ?: 'TENANT PERUSAHAAN');
    @endphp

    {{-- Toolbar tidak ikut dicetak --}}
    <div class="no-print sticky top-0 z-20 bg-slate-900 text-white px-4 py-3 shadow-md">
        <div class="max-w-5xl mx-auto flex flex-wrap items-center justify-between gap-3">
            <div class="text-sm">
                <span class="font-bold">{{ $isInterview ? 'Pratinjau Cetak A4 — Ruangan Walk-In Interview' : 'Pratinjau Cetak A4 — Tenant / Ruangan Perusahaan' }}</span>
                <span class="text-slate-300 ml-2">({{ $perusahaan->nama_perusahaan ?? '-' }})</span>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.jobfair.show', $event) }}" class="px-3 py-1.5 rounded-lg bg-slate-700 hover:bg-slate-600 text-xs font-semibold">
                    &larr; Kembali ke Job Fair
                </a>
                <button type="button" onclick="window.print()" class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-xs font-bold cursor-pointer">
                    Cetak A4 Sekarang
                </button>
            </div>
        </div>
    </div>

    {{-- Lembar Cetak A4 Landscape --}}
    <div class="a4-sheet rounded-xl shadow-xl overflow-hidden border-4 {{ $accentBorder }} flex flex-col justify-between">
        {{-- Header Identitas Sekolah & Event --}}
        <div class="{{ $accentBg }} text-white px-10 py-6 flex items-center justify-between gap-6">
            <div class="flex items-center gap-4">
                @php $signLogo = config('school.bkk_logo_path') ?: config('school.logo_path'); @endphp
                @if($signLogo)
                    <img src="{{ route('media.show', $signLogo) }}" alt="Logo" class="w-14 h-14 rounded-xl bg-white object-contain p-1 shrink-0">
                @endif
                <div>
                    <div class="text-xs font-bold uppercase tracking-[0.2em] opacity-90">
                        Bursa Kerja Khusus &bull; {{ config('school.name') }}
                    </div>
                    <div class="text-2xl font-extrabold tracking-tight mt-1">
                        {{ $event->nama }}
                    </div>
                </div>
            </div>
            <div class="text-right text-sm shrink-0">
                <div class="font-bold">{{ $event->tanggal_mulai?->format('d F Y') }}</div>
                <div class="opacity-90 text-xs mt-0.5">{{ $event->lokasi ?? config('school.address') }}</div>
            </div>
        </div>

        {{-- Konten Utama Tengah --}}
        <div class="flex-1 flex flex-col items-center justify-center text-center px-12 py-8">
            <div class="inline-flex items-center gap-2 px-5 py-2 rounded-full border {{ $accentSoft }} text-sm font-extrabold uppercase tracking-[0.18em] mb-6">
                @if($isInterview)
                    Ruangan Walk-In Interview
                @else
                    Penempatan Tenant / Ruangan Perusahaan
                @endif
            </div>

            <div class="px-10 py-4 rounded-2xl {{ $accentBg }} text-white text-4xl sm:text-5xl font-black tracking-wide uppercase shadow-sm mb-7">
                {{ $roomLabel }}
            </div>

            <h1 class="text-4xl sm:text-5xl font-black text-slate-900 tracking-tight uppercase leading-tight max-w-4xl">
                {{ $perusahaan->nama_perusahaan ?? 'Perusahaan Mitra' }}
            </h1>

            @if($perusahaan?->bidang_usaha)
                <p class="text-lg font-semibold text-slate-500 mt-2">
                    {{ $perusahaan->bidang_usaha }}
                </p>
            @endif

            <div class="mt-7 w-full max-w-3xl rounded-2xl border-2 border-slate-200 bg-slate-50 px-8 py-5 flex items-center justify-between gap-6 text-left">
                <div class="flex-1">
                    <div class="text-xs font-extrabold uppercase tracking-[0.16em] text-slate-500 mb-1.5">
                        Posisi Rekrutmen yang Dibuka
                    </div>
                    <div class="text-xl font-bold text-slate-900">
                        {{ $company->posisi_dibuka ?: 'Informasi posisi tersedia di lokasi stan' }}
                    </div>

                    @if($isInterview)
                        <div class="mt-3 pt-3 border-t border-slate-200 text-sm font-semibold text-emerald-800">
                            Lokasi Stan / Tenant Utama: {{ $company->booth_kode ?: 'Sesuai arahan panitia BKK' }} &bull; Harap menyiapkan CV &amp; berkas lamaran.
                        </div>
                    @elseif($company->butuh_ruang_interview)
                        <div class="mt-3 pt-3 border-t border-slate-200 text-sm font-semibold text-emerald-800">
                            Tersedia Walk-In Interview{{ $company->ruang_interview ? ' di '.$company->ruang_interview : '' }}
                        </div>
                    @endif
                </div>
                @if(!$isInterview)
                    @php $boothQr = $company->ensureQrToken(); @endphp
                    <div class="text-center bg-white border border-slate-300 rounded-xl p-2.5 shrink-0">
                        <div id="signBoothQr" class="mx-auto"></div>
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mt-1.5">Scan Lamar / Walk-In</div>
                        <div class="font-mono font-bold text-xs text-blue-700">{{ $boothQr }}</div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Footer --}}
        <div class="bg-slate-100 border-t border-slate-200 px-10 py-4 flex items-center justify-between text-xs text-slate-600">
            <span class="font-semibold">{{ config('school.short_name') }} &mdash; {{ config('school.name') }}</span>
            <span>{{ $isInterview ? 'Kartu Penanda Ruang Wawancara Peserta Job Fair' : 'Kartu Penanda Tenant / Stan Perusahaan Job Fair' }}</span>
        </div>
    </div>
    @if(!$isInterview)
        <script src="{{ asset('js/qrcode.min.js') }}"></script>
        <script>
            (function () {
                const el = document.getElementById('signBoothQr');
                if (el && typeof QRCode !== 'undefined') {
                    new QRCode(el, {
                        text: @json(route('alumni.walk-in-interview', ['stan' => $company->qr_token])),
                        width: 136,
                        height: 136,
                        colorDark: '#0f172a',
                        colorLight: '#ffffff',
                        correctLevel: QRCode.CorrectLevel.M
                    });
                }
            })();
        </script>
    @endif
</body>
</html>
