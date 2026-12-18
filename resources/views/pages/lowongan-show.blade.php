@extends('layouts.app')

@section('title', $lowongan->judul)
@section('og_description', 'Lowongan '.$lowongan->judul.' di '.($lowongan->perusahaan->nama_perusahaan ?? 'BKK Sekolah').' - '.($lowongan->lokasi ?? 'Indonesia'))
@if($lowongan->brosur_path)@section('og_image', route('media.show', $lowongan->brosur_path))@endif

@section('content')
<div class="max-w-4xl mx-auto space-y-5">
    <div>
        <a href="{{ route('lowongan.publik') }}" class="text-sm font-semibold text-brand-600 hover:underline">&larr; Kembali ke daftar lowongan</a>
    </div>

    <div class="bg-amber-50 border border-amber-200 text-amber-900 rounded-xl px-4 py-3 text-xs sm:text-sm flex items-start gap-2.5">
        <i class="fas fa-shield-alt text-amber-600 mt-0.5"></i>
        <span><strong>Info Keamanan Pelamar:</strong> Rekrutmen resmi melalui BKK tidak dipungut biaya. Jika ada permintaan transfer biaya tes/administrasi, segera hubungi BKK di halaman <a href="{{ route('kontak') }}" class="underline font-semibold">Kontak</a>.</span>
    </div>

    <div class="card">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 pb-5 border-b border-slate-100">
            <div class="flex items-start gap-3.5">
                @if($lowongan->perusahaan?->logo_path)
                    <img src="{{ route('media.show', $lowongan->perusahaan->logo_path) }}" alt="Logo {{ $lowongan->perusahaan->nama_perusahaan }}" class="w-12 h-12 rounded-xl object-contain bg-white border border-slate-200 p-1 shrink-0">
                @endif
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">{{ $lowongan->judul }}</h1>
                    <p class="text-slate-600 font-medium mt-1">{{ $lowongan->perusahaan->nama_perusahaan ?? 'BKK Sekolah' }}</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="badge badge-blue">{{ $lowongan->tipe_label }}</span>
                <span class="badge {{ $lowongan->status === 'aktif' ? 'badge-green' : 'badge-slate' }}">{{ $lowongan->status_label }}</span>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 py-4 border-b border-slate-100 text-sm">
            <div>
                <div class="text-xs text-slate-400 font-medium">Lokasi</div>
                <div class="text-slate-800 font-semibold mt-0.5">{{ $lowongan->lokasi ?? '-' }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-400 font-medium">Jurusan Terkait</div>
                <div class="text-slate-800 font-semibold mt-0.5">{{ $lowongan->jurusan->nama ?? 'Semua jurusan' }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-400 font-medium">Perkiraan Gaji</div>
                <div class="text-slate-800 font-semibold mt-0.5">
                    @if($lowongan->gaji_min)
                        Rp {{ number_format((float)$lowongan->gaji_min, 0, ',', '.') }}{{ $lowongan->gaji_max ? ' - '.number_format((float)$lowongan->gaji_max, 0, ',', '.') : '+' }}
                    @else
                        Sesuai ketentuan
                    @endif
                </div>
            </div>
            <div>
                <div class="text-xs text-slate-400 font-medium">Batas Lamaran</div>
                <div class="text-slate-800 font-semibold mt-0.5">{{ $lowongan->batas_lamaran ? $lowongan->batas_lamaran->format('d/m/Y') : 'Terbuka' }}</div>
            </div>
        </div>

        @if($lowongan->is_luar_negeri)
            <div class="my-4 bg-sky-50 border border-sky-200 rounded-xl p-4 space-y-2.5 text-xs sm:text-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="font-bold text-sky-950"><i class="fas fa-globe-asia text-sky-700 mr-1.5"></i>Informasi Program Penyaluran Luar Negeri (LPK)</div>
                    @if($lowongan->perusahaan?->nomor_izin_lpk)
                        <span class="badge badge-blue">Izin LPK: {{ $lowongan->perusahaan->nomor_izin_lpk }}</span>
                    @endif
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs pt-1">
                    <div><span class="text-slate-500 block">Negara Tujuan</span><strong class="text-slate-900">{{ $lowongan->negara_tujuan ?: '-' }}</strong></div>
                    <div><span class="text-slate-500 block">Program</span><strong class="text-slate-900">{{ $lowongan->program_lpk ?: '-' }}</strong></div>
                    <div><span class="text-slate-500 block">Pelatihan Bahasa</span><strong class="text-slate-900">{{ $lowongan->durasi_pelatihan ?: '-' }}</strong></div>
                    <div><span class="text-slate-500 block">Skema Biaya</span><strong class="text-slate-900">{{ $lowongan->skema_biaya ?: 'Mengikuti ketentuan resmi LPK' }}</strong></div>
                </div>
                <p class="text-[11px] text-sky-900 pt-1 border-t border-sky-200/70">
                    Catatan BKK: Program luar negeri memerlukan izin tertulis orang tua/wali, pemeriksaan kesehatan (MCU), serta pemahaman rincian pembiayaan sebelum penandatanganan kontrak pelatihan.
                </p>
            </div>
        @endif

        @if($lowongan->brosur_path)
            <div class="py-4 border-b border-slate-100">
                <h2 class="text-sm font-bold text-slate-900 mb-2">Brosur Lowongan</h2>
                <img src="{{ route('media.show', $lowongan->brosur_path) }}" alt="Brosur {{ $lowongan->judul }}" class="max-h-96 rounded-lg border border-slate-200 object-contain">
            </div>
        @endif

        @if($lowongan->deskripsi)
            <div class="py-4 border-b border-slate-100">
                <h2 class="text-sm font-bold text-slate-900 mb-2">Deskripsi Pekerjaan</h2>
                <div class="text-slate-700 text-sm leading-relaxed whitespace-pre-line">{{ $lowongan->deskripsi }}</div>
            </div>
        @endif

        @if($lowongan->kualifikasi)
            <div class="py-4 border-b border-slate-100">
                <h2 class="text-sm font-bold text-slate-900 mb-2">Kualifikasi</h2>
                <div class="text-slate-700 text-sm leading-relaxed whitespace-pre-line">{{ $lowongan->kualifikasi }}</div>
            </div>
        @endif

        <div class="pt-5">
            @auth
                @if(auth()->user()->hasRole('alumni'))
                    @if($sudahLamar)
                        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm">
                            Anda sudah melamar lowongan ini. Pantau status seleksi di <a class="underline font-semibold" href="{{ route('alumni.lamaran') }}">Lamaran Saya</a>.
                        </div>
                    @elseif($lowongan->status === 'aktif')
                        <form method="POST" action="{{ route('alumni.lamar', $lowongan) }}" class="flex flex-wrap items-center gap-3">
                            @csrf
                            <button class="btn-primary" type="submit"><i class="fas fa-paper-plane"></i><span>Lamar Sekarang (1 Klik)</span></button>
                            <span class="text-xs text-slate-500">CV &amp; daftar sertifikat dari profil Anda akan dilampirkan otomatis.</span>
                        </form>
                    @else
                        <div class="text-slate-500 text-sm">Lowongan ini sedang tidak aktif.</div>
                    @endif
                @else
                    <p class="text-sm text-slate-500">Masuk sebagai akun alumni untuk melamar lowongan ini.</p>
                @endif
            @else
                <div class="flex flex-wrap items-center gap-3">
                    <a class="btn-primary" href="{{ route('login') }}">Masuk untuk Melamar</a>
                    <a class="btn-secondary" href="{{ route('register.alumni') }}">Belum punya akun? Daftar Alumni</a>
                </div>
            @endauth
        </div>
    </div>

    <div class="card">
        <details>
            <summary class="cursor-pointer text-sm font-semibold text-rose-700 hover:underline">
                <i class="fas fa-flag mr-1.5"></i>Laporkan Lowongan Ini (jika terindikasi penipuan atau pungutan biaya)
            </summary>
            <form method="POST" action="{{ route('lowongan.laporkan', $lowongan) }}" class="mt-4 space-y-3">
                @csrf
                @guest
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="label">Nama Anda (opsional)</label>
                            <input class="input" name="pelapor_nama">
                        </div>
                        <div>
                            <label class="label">Email / No. HP (opsional)</label>
                            <input class="input" name="pelapor_kontak">
                        </div>
                    </div>
                @endguest
                <div>
                    <label class="label">Alasan Laporan *</label>
                    <textarea class="input" name="alasan" rows="3" placeholder="Jelaskan indikasi pelanggaran (misal: meminta biaya transfer, informasi palsu)..." required></textarea>
                </div>
                <button type="submit" class="btn-danger">Kirim Laporan ke BKK</button>
            </form>
        </details>
    </div>
</div>
@endsection
