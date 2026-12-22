@extends('layouts.app')

@section('title', 'Profil BKK & Mitra Industri')

@section('content')
@php
    $misiLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) config('school.misi')))));
    $pengurusLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) config('school.struktur_pengurus')))));
    $logoSekolah = config('school.logo_path');
    $logoBkk = config('school.bkk_logo_path');
@endphp

<div class="max-w-7xl mx-auto space-y-10">
    {{-- ==================== 1. HERO IDENTITAS BKK (DKV EDITORIAL 12-COL GRID) ==================== --}}
    <section class="relative overflow-hidden rounded-3xl bg-slate-950 text-white p-6 sm:p-10 lg:p-12 border border-slate-800"
             style="background-image: radial-gradient(rgba(148, 163, 184, 0.16) 1px, transparent 1px); background-size: 22px 22px;">
        <div class="pointer-events-none absolute -top-24 -right-24 w-80 h-80 rounded-full bg-brand-600/25 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-24 w-72 h-72 rounded-full bg-emerald-500/15 blur-3xl"></div>

        <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
            <div class="lg:col-span-8">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/15 text-sky-200 text-[11px] font-bold tracking-widest uppercase mb-4">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    <span>Profil Bursa Kerja Khusus &bull; TA {{ config('school.tahun_ajaran') }}</span>
                </div>

                <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight leading-[1.15] text-white">
                    {{ config('school.short_name') }}
                    <span class="block text-transparent bg-clip-text bg-gradient-to-r from-sky-300 via-brand-400 to-emerald-300 mt-1">
                        {{ config('school.name') }}
                    </span>
                </h1>

                <p class="text-slate-300 text-sm sm:text-[15px] leading-[1.7] max-w-[64ch] mt-4">
                    Bursa Kerja Khusus (BKK) adalah unit layanan di bawah Bidang Hubungan Industri sekolah yang memfasilitasi pendataan lulusan, pelaksanaan <em>tracer study</em>, pembinaan kesiapan kerja, kemitraan industri, dan penyaluran alumni ke dunia usaha dan dunia industri (DUDI).
                </p>

                <div class="mt-6 pt-5 border-t border-white/10 flex flex-wrap gap-x-6 gap-y-2 text-xs text-slate-300">
                    <span class="inline-flex items-center gap-2"><i class="fas fa-map-marker-alt text-sky-400"></i>{{ config('school.address') }}</span>
                    @if(config('school.phone'))
                        <span class="inline-flex items-center gap-2 tabular-nums"><i class="fas fa-phone text-emerald-400"></i>{{ config('school.phone') }}</span>
                    @endif
                    @if(config('school.bkk_email') ?: config('school.email'))
                        <span class="inline-flex items-center gap-2"><i class="far fa-envelope text-amber-300"></i>{{ config('school.bkk_email') ?: config('school.email') }}</span>
                    @endif
                </div>
            </div>

            {{-- Visual Identity & Summary Card (Right 4 Columns) --}}
            <div class="lg:col-span-4 rounded-2xl bg-slate-900/90 border border-slate-800 p-5 space-y-4">
                <div class="flex items-center justify-center gap-4 py-2">
                    @if($logoSekolah)
                        <div class="text-center">
                            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-white border border-slate-700/60 p-1.5 flex items-center justify-center mx-auto shadow-sm">
                                <img src="{{ route('media.show', $logoSekolah) }}" alt="Logo Sekolah" class="w-full h-full object-contain">
                            </div>
                            <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400 mt-1.5">Sekolah</span>
                        </div>
                    @endif
                    @if($logoBkk)
                        <div class="text-center">
                            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-white border border-slate-700/60 p-1.5 flex items-center justify-center mx-auto shadow-sm">
                                <img src="{{ route('media.show', $logoBkk) }}" alt="Logo BKK" class="w-full h-full object-contain">
                            </div>
                            <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400 mt-1.5">Unit BKK</span>
                        </div>
                    @endif
                    @if(!$logoSekolah && !$logoBkk)
                        <div class="w-16 h-16 rounded-2xl bg-brand-600/20 border border-brand-500/30 flex items-center justify-center text-brand-400 text-2xl">
                            <i class="fas fa-briefcase"></i>
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-2.5 pt-3 border-t border-slate-800 text-center">
                    <div class="rounded-xl bg-slate-950/70 border border-slate-800/80 p-3">
                        <div class="text-2xl font-black tabular-nums text-white">{{ $jurusans->count() }}</div>
                        <div class="text-[11px] font-medium text-slate-400 mt-0.5">Kompetensi</div>
                    </div>
                    <div class="rounded-xl bg-slate-950/70 border border-slate-800/80 p-3">
                        <div class="text-2xl font-black tabular-nums text-emerald-400">{{ $mitras->count() }}</div>
                        <div class="text-[11px] font-medium text-slate-400 mt-0.5">Mitra Resmi</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ==================== 2. VISI & MISI (PROPORSI 5 : 7 DKV) ==================== --}}
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
        <div class="lg:col-span-5 rounded-2xl bg-gradient-to-br from-brand-50 via-white to-sky-50/70 border border-brand-200/80 p-6 sm:p-7 flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-2.5 mb-4">
                    <span class="w-8 h-8 rounded-lg bg-brand-600 text-white flex items-center justify-center text-xs"><i class="fas fa-compass"></i></span>
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-widest text-brand-700">01 &bull; Arah Layanan</div>
                        <h2 class="text-base font-extrabold text-slate-900">Visi Layanan BKK</h2>
                    </div>
                </div>
                <blockquote class="text-base sm:text-lg font-semibold text-slate-800 leading-[1.6] tracking-tight">
                    &ldquo;{{ config('school.visi') }}&rdquo;
                </blockquote>
            </div>
            <div class="mt-6 pt-4 border-t border-brand-200/60 flex items-center justify-between text-xs text-brand-800 font-semibold">
                <span>Penyaluran Resmi Tanpa Biaya Pelamar</span>
                <i class="fas fa-shield-alt text-brand-600"></i>
            </div>
        </div>

        <div class="lg:col-span-7 rounded-2xl bg-white border border-slate-200 p-6 sm:p-7">
            <div class="flex items-center gap-2.5 mb-5">
                <span class="w-8 h-8 rounded-lg bg-slate-900 text-white flex items-center justify-center text-xs"><i class="fas fa-bullseye"></i></span>
                <div>
                    <div class="text-[10px] font-bold uppercase tracking-widest text-slate-500">02 &bull; Komitmen Operasional</div>
                    <h2 class="text-base font-extrabold text-slate-900">Misi Layanan BKK</h2>
                </div>
            </div>
            <ol class="space-y-3.5">
                @foreach($misiLines as $idx => $mLine)
                    <li class="flex items-start gap-3.5">
                        <span class="w-7 h-7 rounded-lg bg-slate-100 border border-slate-200 text-slate-800 font-extrabold text-xs flex items-center justify-center shrink-0 tabular-nums mt-0.5">
                            {{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}
                        </span>
                        <span class="text-sm sm:text-[15px] text-slate-700 leading-[1.65]">{{ $mLine }}</span>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- ==================== 3. STRUKTUR PENGURUS BKK ==================== --}}
    @if(count($pengurusLines))
    <section class="card p-6 sm:p-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-6">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-widest text-brand-600">03 &bull; Tim Pengelola</div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight mt-0.5">Struktur Pengurus BKK</h2>
            </div>
            <span class="text-xs text-slate-500">Penanggung jawab layanan karier &amp; kemitraan industri</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($pengurusLines as $line)
                @php
                    $parts = array_map('trim', explode('|', $line, 2));
                    $jabatan = $parts[0] ?? 'Pengurus BKK';
                    $nama = $parts[1] ?? '-';
                @endphp
                <div class="border border-slate-200 rounded-xl p-4 bg-slate-50/70 hover:bg-white hover:border-brand-200 transition-colors flex items-start gap-3.5">
                    <span class="w-9 h-9 rounded-lg bg-brand-50 border border-brand-100 text-brand-700 flex items-center justify-center text-xs shrink-0 mt-0.5">
                        <i class="fas fa-user-tie"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-brand-700 leading-snug">{{ $jabatan }}</div>
                        <div class="text-sm font-bold text-slate-900 mt-1">{{ $nama }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
    @endif

    {{-- ==================== 4. PROGRAM KEAHLIAN / JURUSAN ==================== --}}
    <section class="card p-6 sm:p-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-6">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-widest text-emerald-700">04 &bull; Bidang Kompetensi</div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight mt-0.5">Program Keahlian / Jurusan</h2>
            </div>
            <span class="badge badge-slate">{{ $jurusans->count() }} Program Aktif</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
            @forelse($jurusans as $j)
                <div class="border border-slate-200 rounded-xl p-4 bg-white hover:border-emerald-300 transition-colors">
                    <span class="inline-block font-mono text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-md bg-emerald-50 text-emerald-800 border border-emerald-200/70">{{ $j->kode }}</span>
                    <div class="text-sm sm:text-[15px] font-bold text-slate-900 mt-2 leading-snug">{{ $j->nama }}</div>
                    @if($j->deskripsi)
                        <p class="text-xs text-slate-500 mt-1 line-clamp-2 leading-relaxed">{{ $j->deskripsi }}</p>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada data jurusan.</p>
            @endforelse
        </div>
    </section>

    {{-- ==================== 5. PERUSAHAAN MITRA TERVERIFIKASI ==================== --}}
    <section class="card p-6 sm:p-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-widest text-brand-600">05 &bull; Jejaring Dunia Kerja</div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight mt-0.5">Perusahaan Mitra Terverifikasi</h2>
                <p class="text-sm text-slate-500 mt-0.5">Mitra industri resmi yang bekerja sama dalam rekrutmen alumni maupun PKL.</p>
            </div>
            <span class="badge badge-green self-start sm:self-center">{{ $mitras->count() }} Mitra Aktif</span>
        </div>

        @if($mitras->isEmpty())
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-8 text-center text-sm text-slate-500">
                Belum ada perusahaan mitra terverifikasi.
            </div>
        @else
            @php
                $mitraCount = $mitras->count();
                $isSpotlightMitra = $mitraCount === 1;
                $mitraCols = match (true) {
                    $mitraCount === 1 => 'grid-cols-1',
                    $mitraCount === 2 || $mitraCount === 4 => 'grid-cols-1 sm:grid-cols-2',
                    default => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3',
                };
            @endphp
            <div class="grid {{ $mitraCols }} gap-4">
                @foreach($mitras as $m)
                    @php
                        $hasActiveMou = ($m->mou_nomor && (!$m->mou_berakhir || !$m->mou_berakhir->isPast()))
                            || ($m->mou_pkl_nomor && (!$m->mou_pkl_berakhir || !$m->mou_pkl_berakhir->isPast()))
                            || ($m->mou_lpk_nomor && (!$m->mou_lpk_berakhir || !$m->mou_lpk_berakhir->isPast()));
                        $monogram = strtoupper(mb_substr(trim((string) $m->nama_perusahaan), 0, 2));
                        $aktifJobs = (int) ($m->aktif_lowongans_count ?? 0);
                        $mitraSummary = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($m->deskripsi ?: $m->alamat))));
                        $websiteUrl = null;
                        if (!empty($m->website)) {
                            $candidateUrl = preg_match('~^https?://~i', trim($m->website)) ? trim($m->website) : 'https://'.trim($m->website);
                            if (filter_var($candidateUrl, FILTER_VALIDATE_URL)) {
                                $websiteUrl = $candidateUrl;
                            }
                        }
                    @endphp
                    <div class="{{ $isSpotlightMitra ? 'bg-gradient-to-br from-white via-white to-brand-50/40 border border-brand-200/80 p-5 sm:p-6 md:flex-row md:items-center md:justify-between md:gap-6' : 'bg-white border border-slate-200 p-4 justify-between gap-3' }} rounded-xl hover:border-brand-300 hover:shadow-sm transition-all flex flex-col gap-4">
                        <div class="flex items-start gap-3.5 min-w-0 flex-1">
                            @if($m->logo_path)
                                <img src="{{ route('media.show', $m->logo_path) }}" alt="Logo {{ $m->nama_perusahaan }}" class="{{ $isSpotlightMitra ? 'w-14 h-14' : 'w-10 h-10' }} rounded-xl object-contain bg-white border border-slate-200 p-0.5 shrink-0">
                            @else
                                <div class="{{ $isSpotlightMitra ? 'w-14 h-14 text-base' : 'w-10 h-10 text-xs' }} rounded-xl bg-slate-900 text-white font-extrabold flex items-center justify-center shrink-0">
                                    {{ $monogram }}
                                </div>
                            @endif
                            <div class="min-w-0 flex-1">
                                <div class="font-bold text-slate-900 {{ $isSpotlightMitra ? 'text-base sm:text-lg' : 'text-sm' }} leading-snug">{{ $m->nama_perusahaan }}</div>
                                <div class="text-xs text-slate-500 mt-0.5 truncate">{{ $m->bidang_usaha ?? ($m->is_lpk ? 'LPK Penyaluran Luar Negeri' : 'Mitra Industri') }}</div>
                                @if($isSpotlightMitra && $mitraSummary !== '')
                                    <p class="text-xs text-slate-600 mt-2 line-clamp-2 leading-relaxed">{{ \Illuminate\Support\Str::limit($mitraSummary, 170) }}</p>
                                @endif
                                <div class="flex flex-wrap items-center gap-2 mt-2.5 text-[11px]">
                                    @if($m->kota)
                                        <span class="text-slate-500"><i class="fas fa-map-marker-alt mr-1 text-slate-400"></i>{{ $m->kota }}</span>
                                    @endif
                                    @if($m->is_lpk)
                                        <span class="badge badge-green text-[10px]">LPK {{ $m->negara_tujuan ? '· '.$m->negara_tujuan : 'Luar Negeri' }}</span>
                                    @endif
                                    @if($hasActiveMou)
                                        <span class="badge badge-blue text-[10px]">MoU Resmi</span>
                                    @endif
                                    @if($websiteUrl)
                                        <a href="{{ $websiteUrl }}" target="_blank" rel="noopener noreferrer" class="text-brand-600 hover:underline font-medium">
                                            <i class="fas fa-globe mr-1 text-[10px]"></i>Website
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if($isSpotlightMitra)
                            <div class="pt-3 border-t border-slate-100 md:pt-0 md:border-t-0 md:border-l md:border-slate-200/80 md:pl-6 md:w-56 shrink-0 flex flex-col justify-center gap-2 text-xs">
                                <div class="text-slate-500">
                                    <i class="fas fa-briefcase mr-1.5 text-brand-600"></i>
                                    @if($aktifJobs > 0)
                                        <strong class="text-slate-900">{{ $aktifJobs }} Lowongan Aktif</strong> tersedia
                                    @else
                                        <span>Belum ada lowongan aktif</span>
                                    @endif
                                </div>
                                @if($aktifJobs > 0)
                                    <a href="{{ route('lowongan.publik', ['q' => $m->nama_perusahaan]) }}" class="btn-primary w-full justify-center py-2 text-xs">
                                        <span>Lihat Lowongan ({{ $aktifJobs }})</span>
                                        <i class="fas fa-arrow-right"></i>
                                    </a>
                                @else
                                    <a href="{{ route('lowongan.publik') }}" class="btn-secondary w-full justify-center py-2 text-xs">
                                        <span>Lihat Bursa Lowongan</span>
                                    </a>
                                @endif
                            </div>
                        @elseif($aktifJobs > 0)
                            <div class="pt-2.5 border-t border-slate-100 flex items-center justify-between text-xs">
                                <span class="text-slate-500 font-medium">{{ $aktifJobs }} lowongan aktif</span>
                                <a href="{{ route('lowongan.publik', ['q' => $m->nama_perusahaan]) }}" class="font-semibold text-brand-600 hover:underline">Lihat &rarr;</a>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        @guest
            <div class="mt-6 pt-5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <p class="text-xs text-slate-600">Perusahaan Anda ingin menjalin kerja sama rekrutmen alumni atau PKL dengan {{ config('school.name') }}?</p>
                <a href="{{ route('register.perusahaan') }}" class="btn-primary text-xs shrink-0"><i class="fas fa-handshake"></i><span>Daftar Sebagai Mitra Industri</span></a>
            </div>
        @endguest
    </section>
</div>
@endsection
