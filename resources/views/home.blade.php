@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
{{-- ==================== 1. HERO DKV EDITORIAL + BENTO STATS ==================== --}}
<section class="relative overflow-hidden rounded-3xl bg-slate-950 text-white p-6 sm:p-10 lg:p-12 mb-12 border border-slate-800"
         style="background-image: radial-gradient(rgba(148, 163, 184, 0.16) 1px, transparent 1px); background-size: 22px 22px;">
    <div class="pointer-events-none absolute -top-24 -right-24 w-80 h-80 rounded-full bg-brand-600/25 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-24 -left-24 w-72 h-72 rounded-full bg-emerald-500/15 blur-3xl"></div>

    <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
        <div class="lg:col-span-7">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/15 text-brand-200 text-xs font-semibold tracking-wider uppercase mb-5">
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                <span>Bursa Kerja Khusus &bull; {{ config('school.name') }}</span>
            </div>

            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-[1.12] mb-5">
                Menghubungkan Lulusan Kompeten
                <span class="block text-transparent bg-clip-text bg-gradient-to-r from-brand-500 via-sky-300 to-emerald-300 mt-1">
                    Menuju Dunia Kerja &amp; Industri
                </span>
            </h1>

            <p class="text-slate-300 text-sm sm:text-base lg:text-lg leading-relaxed max-w-2xl mb-7">
                Ekosistem karier terpadu sekolah untuk pendataan siswa kelas 12 &amp; alumni, portofolio CV &amp; sertifikat digital, penempatan industri, job fair berbasis QR, dan tracer study berstandar Dinas.
            </p>

            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('lowongan.publik') }}" class="inline-flex items-center gap-2.5 bg-white text-slate-950 hover:bg-brand-50 font-bold text-sm px-5 py-3 rounded-xl transition-colors">
                    <i class="fas fa-search text-brand-600"></i>
                    <span>Jelajahi Lowongan</span>
                    <i class="fas fa-arrow-right text-xs"></i>
                </a>
                @guest
                    <a href="{{ route('register.alumni') }}" class="inline-flex items-center gap-2 bg-brand-600 hover:bg-brand-500 text-white font-semibold text-sm px-5 py-3 rounded-xl transition-colors">
                        <i class="fas fa-user-graduate"></i><span>Daftar Siswa / Alumni</span>
                    </a>
                    <a href="{{ route('register.perusahaan') }}" class="inline-flex items-center gap-2 bg-white/10 hover:bg-white/15 text-white border border-white/20 font-semibold text-sm px-5 py-3 rounded-xl transition-colors">
                        <i class="fas fa-building text-emerald-300"></i><span>Daftar Perusahaan</span>
                    </a>
                @endguest
            </div>
        </div>

        {{-- Bento Stat Stack --}}
        <div class="lg:col-span-5 grid grid-cols-2 gap-3.5">
            <div class="rounded-2xl bg-slate-900/90 border border-slate-800 p-4 flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Siswa &amp; Alumni</span>
                    <span class="w-8 h-8 rounded-lg bg-brand-600/20 text-brand-500 flex items-center justify-center text-xs"><i class="fas fa-user-graduate"></i></span>
                </div>
                <div class="mt-3">
                    <div class="text-3xl font-black tabular-nums text-white">{{ $stats['alumni'] ?? 0 }}</div>
                    <div class="text-xs text-slate-400 mt-0.5">Terdata di sistem</div>
                </div>
            </div>

            <div class="rounded-2xl bg-slate-900/90 border border-slate-800 p-4 flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Mitra DUDI</span>
                    <span class="w-8 h-8 rounded-lg bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-xs"><i class="fas fa-building"></i></span>
                </div>
                <div class="mt-3">
                    <div class="text-3xl font-black tabular-nums text-white">{{ $stats['perusahaan'] ?? 0 }}</div>
                    <div class="text-xs text-slate-400 mt-0.5">Perusahaan terverifikasi</div>
                </div>
            </div>

            <div class="col-span-2 rounded-2xl bg-slate-900/90 border border-slate-800 p-4 flex items-center justify-between gap-4">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Lowongan Aktif</span>
                    <div class="flex items-baseline gap-2.5 mt-1">
                        <span class="text-3xl font-black tabular-nums text-white">{{ $stats['lowongan'] ?? 0 }}</span>
                        <span class="text-xs text-slate-400">Peluang aktif dibuka dari mitra industri</span>
                    </div>
                </div>
                <span class="w-10 h-10 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center text-sm shrink-0"><i class="fas fa-briefcase"></i></span>
            </div>

            <div class="col-span-2 rounded-2xl bg-gradient-to-r from-brand-700 to-brand-600 p-4 flex items-center justify-between gap-3 border border-brand-500/40">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-brand-100">Tahun Ajaran {{ config('school.tahun_ajaran') }}</div>
                    <div class="text-sm font-bold text-white mt-0.5">Rekrutmen &amp; Penyaluran Resmi Sekolah</div>
                </div>
                <a href="{{ route('tentang') }}" class="px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white text-xs font-semibold shrink-0 transition-colors">
                    Profil BKK &rarr;
                </a>
            </div>
        </div>
    </div>
</section>

{{-- ==================== 2. PILAR LAYANAN (DKV BENTO 01/02/03) ==================== --}}
<section class="mb-12">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-6">
        <div>
            <span class="text-xs font-extrabold uppercase tracking-[0.18em] text-brand-600">Ekosistem Terpadu</span>
            <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight mt-1">Tiga Pilar Layanan BKK</h2>
        </div>
        <p class="text-sm text-slate-500 max-w-md">Dirancang untuk siswa kelas 12, alumni, industri mitra, dan manajemen sekolah dalam satu alur kerja yang ringkas.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div class="card h-full border-t-4 border-t-brand-600 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center text-lg">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <span class="font-mono text-xs font-extrabold text-slate-300">01</span>
                </div>
                <h3 class="text-lg font-bold text-slate-900 mb-2">Portal Siswa &amp; Alumni</h3>
                <p class="text-sm text-slate-600 leading-relaxed">Siswa kelas 12 dan alumni melengkapi profil, unggah bukti sertifikat kompetensi, susun CV otomatis, dan lamar lowongan mitra dalam 1 klik.</p>
            </div>
            <div class="mt-5 pt-3 border-t border-slate-100">
                <a href="{{ route('register.alumni') }}" class="text-xs font-bold text-brand-600 hover:underline">Daftar Siswa / Alumni &rarr;</a>
            </div>
        </div>

        <div class="card h-full border-t-4 border-t-emerald-600 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-lg">
                        <i class="fas fa-building"></i>
                    </div>
                    <span class="font-mono text-xs font-extrabold text-slate-300">02</span>
                </div>
                <h3 class="text-lg font-bold text-slate-900 mb-2">Portal Perusahaan Mitra</h3>
                <p class="text-sm text-slate-600 leading-relaxed">Tayangkan lowongan, tinjau arsip CV &amp; sertifikat pelamar, ikuti Job Fair dengan antrean stan QR, serta nilai kepuasan lulusan.</p>
            </div>
            <div class="mt-5 pt-3 border-t border-slate-100">
                <a href="{{ route('register.perusahaan') }}" class="text-xs font-bold text-emerald-700 hover:underline">Gabung Mitra Industri &rarr;</a>
            </div>
        </div>

        <div class="card h-full border-t-4 border-t-amber-500 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center text-lg">
                        <i class="fas fa-chart-pie"></i>
                    </div>
                    <span class="font-mono text-xs font-extrabold text-slate-300">03</span>
                </div>
                <h3 class="text-lg font-bold text-slate-900 mb-2">Tracer Study &amp; Pelaporan</h3>
                <p class="text-sm text-slate-600 leading-relaxed">Pengisian kuesioner lewat tautan unik tanpa login, grafik keterserapan real-time per jurusan, dan ekspor laporan format Dinas Pendidikan.</p>
            </div>
            <div class="mt-5 pt-3 border-t border-slate-100">
                <a href="{{ route('tentang') }}" class="text-xs font-bold text-amber-700 hover:underline">Lihat Profil &amp; Mitra &rarr;</a>
            </div>
        </div>
    </div>
</section>

{{-- ==================== 3. ALUR KERJA VISUAL 4 LANGKAH ==================== --}}
<section class="mb-12 rounded-2xl bg-white border border-slate-200 p-6 sm:p-7">
    <div class="mb-5">
        <span class="text-xs font-extrabold uppercase tracking-[0.18em] text-slate-400">Alur Sederhana</span>
        <h2 class="text-lg font-extrabold text-slate-900 mt-0.5">Dari Kelulusan Hingga Penempatan Industri</h2>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-4">
            <span class="inline-block font-mono text-xs font-extrabold px-2 py-0.5 rounded bg-brand-600 text-white mb-2">STEP 01</span>
            <div class="font-bold text-slate-900 text-sm">Klaim Data NIS/NISN</div>
            <p class="text-xs text-slate-500 mt-1">Siswa kelas 12 &amp; alumni mendaftar dan mengaktifkan profil karier.</p>
        </div>
        <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-4">
            <span class="inline-block font-mono text-xs font-extrabold px-2 py-0.5 rounded bg-slate-900 text-white mb-2">STEP 02</span>
            <div class="font-bold text-slate-900 text-sm">Susun CV &amp; Sertifikat</div>
            <p class="text-xs text-slate-500 mt-1">Unggah sertifikat uji kompetensi lalu hasilkan CV PDF siap kirim.</p>
        </div>
        <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-4">
            <span class="inline-block font-mono text-xs font-extrabold px-2 py-0.5 rounded bg-emerald-600 text-white mb-2">STEP 03</span>
            <div class="font-bold text-slate-900 text-sm">Lamar &amp; Job Fair QR</div>
            <p class="text-xs text-slate-500 mt-1">Lamar lowongan 1 klik atau ikuti Job Fair dengan tiket QR &amp; Walk-In Interview.</p>
        </div>
        <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-4">
            <span class="inline-block font-mono text-xs font-extrabold px-2 py-0.5 rounded bg-amber-500 text-white mb-2">STEP 04</span>
            <div class="font-bold text-slate-900 text-sm">Tracer Study BMW</div>
            <p class="text-xs text-slate-500 mt-1">Pelacakan status Bekerja, Kuliah, Wirausaha untuk peningkatan mutu sekolah.</p>
        </div>
    </div>
</section>

{{-- ==================== 4. LOWONGAN TERBARU (ADAPTIVE BALANCED GRID) ==================== --}}
<section class="mb-12">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-5">
        <div>
            <span class="text-xs font-extrabold uppercase tracking-[0.18em] text-brand-600">Karier &amp; Magang</span>
            <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight mt-0.5">Lowongan Terbaru</h2>
            <p class="text-sm text-slate-500">Peluang kerja resmi dari mitra industri terverifikasi tanpa pungutan biaya.</p>
        </div>
        <a href="{{ route('lowongan.publik') }}" class="btn-secondary text-xs shrink-0">
            <span>Lihat Semua Lowongan</span>
            <i class="fas fa-arrow-right"></i>
        </a>
    </div>
    @if($lowonganTerbaru->isEmpty())
        <div class="card text-center py-10 text-sm text-slate-500">Belum ada lowongan aktif saat ini.</div>
    @else
        @php
            $jobCount = $lowonganTerbaru->count();
            $jobGridClass = match (true) {
                $jobCount === 1 => 'grid-cols-1',
                $jobCount === 2 || $jobCount === 4 => 'grid-cols-1 md:grid-cols-2',
                default => 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3',
            };
        @endphp
        <div class="grid {{ $jobGridClass }} gap-4">
            @foreach($lowonganTerbaru as $l)
                @include('partials.job-card', [
                    'job' => $l,
                    'showSalary' => true,
                    'spotlight' => $jobCount === 1,
                ])
            @endforeach
        </div>
    @endif
</section>

{{-- ==================== 5. AGENDA JOB FAIR ==================== --}}
@if($jobFairTerdekat->isNotEmpty())
<section class="mb-12">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-5">
        <div>
            <span class="text-xs font-extrabold uppercase tracking-[0.18em] text-emerald-700">Event Sekolah</span>
            <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight mt-0.5">Agenda Job Fair</h2>
            <p class="text-sm text-slate-500">Bursa kerja sekolah dengan pendaftaran stan online, pre-apply CV, dan tiket QR.</p>
        </div>
        <a href="{{ route('jobfair.publik') }}" class="btn-secondary text-xs shrink-0">Semua Agenda &rarr;</a>
    </div>
    @php $jfCols = $jobFairTerdekat->count() === 1 ? 'grid-cols-1' : 'grid-cols-1 md:grid-cols-2'; @endphp
    <div class="grid {{ $jfCols }} gap-4">
        @foreach($jobFairTerdekat as $jf)
            <div class="rounded-2xl bg-slate-900 text-white p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-5 border border-slate-800">
                <div class="flex items-start gap-4">
                    <div class="w-16 h-16 rounded-2xl bg-brand-600 text-white flex flex-col items-center justify-center shrink-0 leading-none">
                        <span class="text-xl font-black tabular-nums">{{ $jf->tanggal_mulai->format('d') }}</span>
                        <span class="text-[10px] font-bold uppercase tracking-wider mt-1 text-brand-100">{{ $jf->tanggal_mulai->format('M Y') }}</span>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-lg font-bold text-white">{{ $jf->nama }}</h3>
                            <span class="badge {{ $jf->status === 'dibuka' ? 'badge-green' : 'badge-slate' }}">{{ $jf->status_label }}</span>
                        </div>
                        <div class="text-xs text-slate-300 mt-2 flex flex-wrap gap-x-4 gap-y-1">
                            <span><i class="far fa-clock mr-1 text-brand-500"></i>{{ $jf->tanggal_mulai->format('d/m/Y H:i') }} WIB</span>
                            <span><i class="fas fa-map-marker-alt mr-1 text-emerald-400"></i>{{ $jf->lokasi ?? '-' }}</span>
                            <span><i class="fas fa-building mr-1 text-amber-400"></i>{{ $jf->companies_count ?? 0 }} Perusahaan &middot; {{ $jf->participants_count ?? 0 }} Peserta</span>
                        </div>
                    </div>
                </div>
                <a href="{{ route('jobfair.publik') }}" class="inline-flex items-center justify-center gap-2 bg-white text-slate-950 hover:bg-brand-50 font-bold text-xs px-4 py-2.5 rounded-xl shrink-0 transition-colors">
                    <span>Lihat Detail &amp; Daftar</span>
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        @endforeach
    </div>
</section>
@endif

{{-- ==================== 6. BERITA & PENGUMUMAN ==================== --}}
@if(isset($beritaTerbaru) && $beritaTerbaru->isNotEmpty())
<section class="mb-12">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-5">
        <div>
            <span class="text-xs font-extrabold uppercase tracking-[0.18em] text-amber-600">Informasi Terkini</span>
            <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight mt-0.5">Berita &amp; Pengumuman</h2>
            <p class="text-sm text-slate-500">Kabar kegiatan, jadwal psikotes, dan panggilan seleksi BKK.</p>
        </div>
        <a href="{{ route('berita.publik') }}" class="btn-secondary text-xs shrink-0">Semua Berita &rarr;</a>
    </div>
    @php
        $bCount = $beritaTerbaru->count();
        $bCols = $bCount === 1 ? 'grid-cols-1' : ($bCount === 2 ? 'grid-cols-1 md:grid-cols-2' : 'grid-cols-1 md:grid-cols-3');
    @endphp
    <div class="grid {{ $bCols }} gap-5">
        @foreach($beritaTerbaru as $post)
            <a href="{{ route('berita.show', $post->slug) }}" class="bg-white border border-slate-200 rounded-2xl overflow-hidden h-full flex flex-col justify-between hover:border-brand-500 hover:shadow-sm transition-all">
                <div>
                    @if($post->gambar_path)
                        <div class="h-40 bg-slate-100 overflow-hidden">
                            <img src="{{ route('media.show', $post->gambar_path) }}" alt="{{ $post->judul }}" class="w-full h-full object-cover">
                        </div>
                    @else
                        <div class="h-24 bg-gradient-to-r from-brand-50 via-slate-50 to-emerald-50 border-b border-slate-100 px-5 flex items-center justify-between">
                            <span class="badge badge-blue">{{ $post->kategori_label }}</span>
                            <i class="fas fa-newspaper text-2xl text-slate-300"></i>
                        </div>
                    @endif
                    <div class="p-5">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="badge badge-blue">{{ $post->kategori_label }}</span>
                            <span class="text-xs text-slate-400 tabular-nums">{{ $post->created_at->format('d/m/Y') }}</span>
                        </div>
                        <h3 class="text-base font-bold text-slate-900 leading-snug">{{ $post->judul }}</h3>
                        <p class="text-xs text-slate-600 mt-2 leading-relaxed">{{ $post->ringkasan }}</p>
                    </div>
                </div>
                <div class="px-5 py-3 border-t border-slate-100 text-xs font-bold text-brand-600 flex items-center justify-between">
                    <span>Baca selengkapnya</span>
                    <i class="fas fa-arrow-right"></i>
                </div>
            </a>
        @endforeach
    </div>
</section>
@endif

{{-- ==================== 7. CTA PENUTUP ==================== --}}
@guest
<section class="rounded-3xl bg-gradient-to-r from-brand-700 via-brand-600 to-slate-900 text-white p-6 sm:p-9 flex flex-col md:flex-row md:items-center justify-between gap-6">
    <div>
        <div class="text-xs font-bold uppercase tracking-[0.18em] text-brand-200 mb-1">Bergabung Bersama Kami</div>
        <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight">Siap Memulai Karier atau Merekrut Lulusan Terbaik?</h2>
        <p class="text-sm text-brand-100 mt-1 max-w-xl">Daftarkan akun siswa kelas 12 atau alumni menggunakan NIS/NISN, atau daftarkan perusahaan Anda sebagai mitra resmi BKK {{ config('school.name') }}.</p>
    </div>
    <div class="flex flex-wrap gap-3 shrink-0">
        <a href="{{ route('register.alumni') }}" class="inline-flex items-center gap-2 bg-white text-slate-950 hover:bg-brand-50 font-bold text-sm px-5 py-3 rounded-xl">Daftar Siswa / Alumni</a>
        <a href="{{ route('register.perusahaan') }}" class="inline-flex items-center gap-2 bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-sm px-5 py-3 rounded-xl">Daftar Perusahaan</a>
    </div>
</section>
@endguest
@endsection
