@extends('layouts.app')

@section('title', 'Job Fair')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Job Fair / Bursa Kerja</h1>
        <p class="text-sm text-slate-600 mt-1">Agenda bursa kerja tahunan BKK. Alumni mendapat tiket QR check-in, dan pada event bertanda <strong>Terbuka untuk Umum</strong> masyarakat luas dapat ikut mendaftar.</p>
    </div>
    <form method="POST" action="{{ route('jobfair.public.lookup') }}" class="flex items-center gap-2 bg-white border border-slate-200 rounded-xl p-1.5 shadow-sm shrink-0">
        @csrf
        <input name="kode_atau_hp" value="{{ old('kode_atau_hp') }}" placeholder="Cek Tiket Umum (Kode / No. HP)" class="input py-1.5 text-xs w-56 border-0 focus:ring-0" required>
        <button type="submit" class="btn-secondary py-1.5 px-3 text-xs shrink-0"><i class="fas fa-ticket-alt text-brand-600"></i><span>Cek Tiket</span></button>
    </form>
</div>
@error('kode_atau_hp')
    <div class="mb-5 bg-rose-50 border border-rose-200 text-rose-800 px-4 py-2.5 rounded-xl text-xs">{{ $message }}</div>
@enderror

@php
    $eventCount = $events->count();
    $isSpotlightEvent = $eventCount === 1;
@endphp
<div class="grid {{ $isSpotlightEvent ? 'grid-cols-1' : 'grid-cols-1 md:grid-cols-2' }} gap-5">
@forelse($events as $e)
    <div class="card {{ $isSpotlightEvent ? 'lg:grid lg:grid-cols-12 lg:gap-7 lg:items-start p-5 sm:p-6 bg-gradient-to-br from-white via-white to-brand-50/25 border-brand-200/70' : 'flex flex-col justify-between' }}">
        <div class="{{ $isSpotlightEvent ? 'lg:col-span-7' : '' }}">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">{{ $e->nama }}</h2>
                    <div class="text-xs text-slate-500 mt-1 space-y-0.5">
                        <div><i class="far fa-calendar-alt mr-1.5 text-brand-600"></i>{{ $e->tanggal_mulai->format('d/m/Y H:i') }}@if($e->tanggal_selesai) &ndash; {{ $e->tanggal_selesai->format('d/m/Y H:i') }}@endif</div>
                        <div><i class="fas fa-map-marker-alt mr-1.5 text-slate-400"></i>{{ $e->lokasi ?? '-' }}</div>
                    </div>
                </div>
                <div class="flex flex-col items-end gap-1 shrink-0">
                    <span class="badge {{ $e->status === 'dibuka' ? 'badge-green' : ($e->status === 'selesai' ? 'badge-slate' : 'badge-amber') }}">{{ $e->status_label }}</span>
                    <span class="badge {{ $e->terbuka_untuk_umum ? 'badge-blue' : 'badge-slate' }} text-[10px]">
                        <i class="fas {{ $e->terbuka_untuk_umum ? 'fa-users' : 'fa-user-graduate' }} mr-1"></i>
                        {{ $e->terbuka_untuk_umum ? 'Terbuka untuk Umum' : 'Khusus Alumni & Siswa' }}
                    </span>
                    @if($e->isRestrictedToSpecificCohort())
                        <span class="badge badge-amber text-[10px]">
                            <i class="fas fa-filter mr-1"></i>{{ $e->target_angkatan_label }}
                        </span>
                    @endif
                </div>
            </div>
            @if($e->deskripsi)
                <p class="text-sm text-slate-600 mt-3 leading-relaxed whitespace-pre-line">{{ $e->deskripsi }}</p>
            @endif

            @if($e->companies->isNotEmpty())
                <div class="mt-3 pt-3 border-t border-slate-100">
                    <div class="text-xs font-bold text-slate-700 mb-2">Perusahaan Peserta ({{ $e->companies->count() }})</div>
                    <div class="space-y-2">
                        @foreach($e->companies as $comp)
                            @php
                                $myBoothApp = auth()->check() && auth()->user()->hasRole('alumni') && auth()->user()->alumni
                                    ? $comp->applications->firstWhere('alumni_id', auth()->user()->alumni->id)
                                    : null;
                            @endphp
                            <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-xs">
                                <div>
                                    <span class="font-semibold text-slate-900">{{ $comp->perusahaan->nama_perusahaan ?? 'Mitra' }}</span>
                                    @if($comp->booth_kode)<span class="badge badge-blue ml-1">{{ $comp->booth_kode }}</span>@endif
                                    @if($comp->butuh_ruang_interview)<span class="badge badge-green ml-1">Walk-In Interview</span>@endif
                                    @if(isset($comp->match_score))
                                        <span class="badge {{ $comp->match_score >= 70 ? 'badge-green' : ($comp->match_score >= 45 ? 'badge-blue' : 'badge-slate') }} ml-1">
                                            <i class="fas fa-bolt mr-0.5 text-[9px]"></i>{{ $comp->match_score }}% Cocok
                                        </span>
                                    @endif
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        Posisi: {{ $comp->posisi_dibuka ?? '-' }}
                                        @php
                                            $liveServing = $comp->applications->firstWhere('status', 'sedang_interview');
                                            $liveQueueCount = $comp->applications->where('status', 'antre_interview')->count();
                                        @endphp
                                        @if($comp->butuh_ruang_interview && ($liveServing || $liveQueueCount > 0))
                                            &bull; <span class="font-semibold text-amber-700">{{ $liveServing ? 'Sedang: #'.$liveServing->nomor_antrean : 'Siap' }} ({{ $liveQueueCount }} antre)</span>
                                        @endif
                                    </div>
                                </div>
                                @auth
                                    @if(auth()->user()->hasRole('alumni') && $e->status === 'dibuka' && $comp->status !== 'batal')
                                        @if($myBoothApp)
                                            <a href="{{ route('alumni.walk-in-interview') }}" class="badge badge-green hover:underline">Antrean #{{ $myBoothApp->nomor_antrean }} ({{ $myBoothApp->status_label }})</a>
                                        @else
                                            <form method="POST" action="{{ route('alumni.jobfair.pre-apply', $comp) }}">
                                                @csrf
                                                <button type="submit" class="btn-secondary py-1 px-2.5 text-[11px]"><i class="fas fa-paper-plane text-brand-600"></i><span>Pre-Apply CV</span></button>
                                            </form>
                                        @endif
                                    @endif
                                @endauth
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="{{ $isSpotlightEvent ? 'mt-5 pt-5 border-t border-slate-100 lg:mt-0 lg:pt-0 lg:border-t-0 lg:border-l lg:border-slate-200/80 lg:pl-7 lg:col-span-5' : 'mt-5 pt-4 border-t border-slate-100' }}">
            @if($isSpotlightEvent)
                <div class="text-xs font-extrabold uppercase tracking-wider text-brand-700 mb-3">
                    <i class="fas fa-door-open mr-1"></i>Pendaftaran &amp; Akses Event
                </div>
            @endif
            @auth
                @if(auth()->user()->hasRole('alumni'))
                    @php $reg = $e->participants->firstWhere('alumni_id', optional(auth()->user()->alumni)->id); @endphp
                    @if($reg)
                        <div class="flex flex-wrap gap-2">
                            <a class="btn-secondary" href="{{ route('alumni.jobfair.ticket', $e) }}"><i class="fas fa-qrcode"></i><span>Lihat Tiket QR Saya</span></a>
                            <a class="btn-primary" href="{{ route('alumni.walk-in-interview') }}"><i class="fas fa-comments"></i><span>Antrean Walk-In &amp; Scan Stan</span></a>
                        </div>
                    @elseif($e->status === 'dibuka')
                        <form method="POST" action="{{ route('alumni.jobfair.register', $e) }}">
                            @csrf
                            <button class="btn-primary" type="submit"><i class="fas fa-ticket-alt"></i><span>Daftar Peserta Job Fair</span></button>
                        </form>
                    @else
                        <span class="text-xs text-slate-500">Pendaftaran sedang tidak dibuka.</span>
                    @endif
                @elseif(auth()->user()->hasRole('perusahaan'))
                    @php
                        $perusahaan = auth()->user()->resolvePerusahaan();
                        $compReg = $perusahaan ? $e->companies->firstWhere('perusahaan_id', $perusahaan->id) : null;
                    @endphp
                    @if($compReg)
                        <div class="space-y-2">
                            <div class="text-xs text-emerald-700 font-semibold">
                                <i class="fas fa-check-circle mr-1"></i>Perusahaan terdaftar ({{ $compReg->posisi_dibuka }})
                            </div>
                            <div class="flex flex-wrap gap-2 text-xs">
                                <span class="badge badge-blue">Tenant / Ruangan: {{ $compReg->booth_kode ?? 'Menunggu penempatan BKK' }}</span>
                                @if($compReg->butuh_ruang_interview)
                                    <span class="badge badge-green">Ruang Interview: {{ $compReg->ruang_interview ?? 'Menunggu ruangan BKK' }}</span>
                                @endif
                            </div>
                            <div class="flex flex-wrap gap-2 pt-1">
                                <a href="{{ route('perusahaan.jobfair.stan', $e) }}" class="btn-primary text-xs py-1.5 px-3">
                                    <i class="fas fa-list-ol"></i><span>Kelola Stan &amp; Antrean Walk-In</span>
                                </a>
                            </div>
                            @if(!$compReg->butuh_ruang_interview && $e->status === 'dibuka' && auth()->user()->isPerusahaanAdmin())
                                <form method="POST" action="{{ route('perusahaan.jobfair.toggle-interview', $e) }}">
                                    @csrf
                                    <button type="submit" class="btn-secondary text-xs py-1.5 px-3">
                                        <i class="fas fa-comments"></i><span>Ajukan Ruangan Walk-In Interview</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    @elseif($e->status === 'dibuka' && $perusahaan && $perusahaan->status_verifikasi === 'disetujui' && auth()->user()->isPerusahaanAdmin())
                        <details>
                            <summary class="cursor-pointer btn-primary inline-flex"><i class="fas fa-store"></i><span>Daftarkan Stan Perusahaan</span></summary>
                            <form method="POST" action="{{ route('perusahaan.jobfair.register', $e) }}" class="mt-3 space-y-3 bg-slate-50 border border-slate-200 rounded-xl p-3.5">
                                @csrf
                                <div>
                                    <label class="label">Posisi yang Dibuka *</label>
                                    <input class="input text-xs" name="posisi_dibuka" placeholder="Contoh: Operator, Teknisi, Admin" required>
                                </div>
                                <div>
                                    <label class="label">Kebutuhan Stan / Meja</label>
                                    <input class="input text-xs" name="kebutuhan_stan" placeholder="Contoh: 1 meja, 2 kursi, colokan listrik">
                                </div>
                                <label class="flex items-start gap-2.5 p-2.5 rounded-lg bg-white border border-slate-200 cursor-pointer hover:border-brand-400">
                                    <input type="checkbox" name="butuh_ruang_interview" value="1" class="mt-0.5 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                                    <span class="text-xs">
                                        <span class="font-bold text-slate-900 block">Adakan Interview / Walk-In Interview</span>
                                        <span class="text-slate-500">Centang opsi ini bila perusahaan membutuhkan ruangan wawancara khusus dari panitia BKK.</span>
                                    </span>
                                </label>
                                <button type="submit" class="btn-primary text-xs">Kirim Pendaftaran Stan</button>
                            </form>
                        </details>
                    @else
                        <span class="text-xs text-slate-500">Pendaftaran stan tersedia saat event dibuka &amp; perusahaan terverifikasi.</span>
                    @endif
                @endif
            @else
                <div class="space-y-3">
                    @if($isSpotlightEvent)
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 space-y-2">
                            <div class="text-xs font-bold text-slate-800">Alumni / Siswa &amp; Perusahaan Mitra</div>
                            <p class="text-[11px] text-slate-500">Gunakan akun sekolah untuk memperoleh tiket QR pribadi, Pre-Apply CV, atau kelola stan perusahaan.</p>
                            <div class="flex flex-wrap items-center gap-2 pt-0.5">
                                <a class="btn-secondary text-xs py-1.5 px-3" href="{{ route('login') }}"><i class="fas fa-sign-in-alt text-brand-600"></i><span>Masuk Alumni / Perusahaan</span></a>
                                @if($e->status === 'dibuka' && !$e->terbuka_untuk_umum)
                                    <span class="badge badge-slate text-[11px]">Khusus Alumni &amp; Siswa {{ config('school.short_name', 'SMK') }}</span>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <a class="text-xs font-semibold text-brand-600 hover:underline" href="{{ route('login') }}">Masuk sebagai Alumni / Perusahaan &rarr;</a>
                            @if($e->status === 'dibuka' && !$e->terbuka_untuk_umum)
                                <span class="badge badge-slate text-[11px]">Khusus Alumni &amp; Siswa {{ config('school.short_name', 'SMK') }}</span>
                            @endif
                        </div>
                    @endif

                    @if($e->status === 'dibuka' && $e->terbuka_untuk_umum)
                        <details {{ $errors->any() && old('_jobfair_id') == $e->id ? 'open' : '' }}>
                            <summary class="cursor-pointer btn-primary {{ $isSpotlightEvent ? 'w-full justify-center py-2.5' : 'inline-flex' }} text-xs">
                                <i class="fas fa-user-plus"></i><span>Daftar sebagai Peserta Umum (Tanpa NIS/NISN)</span>
                            </summary>
                            <form method="POST" action="{{ route('jobfair.public.register', $e) }}" enctype="multipart/form-data" class="mt-3 space-y-3 bg-slate-50 border border-slate-200 rounded-xl p-4">
                                @csrf
                                <input type="hidden" name="_jobfair_id" value="{{ $e->id }}">
                                <div class="text-xs text-slate-600 leading-relaxed">
                                    Isi formulir singkat ini untuk memperoleh <strong>Tiket QR Peserta Umum</strong> agar bisa check-in, melamar stan, dan masuk antrean Walk-In Interview (terpisah dari Tracer Study alumni sekolah).
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="label text-xs">Nama Lengkap *</label>
                                        <input class="input text-xs" name="umum_nama" value="{{ old('umum_nama') }}" required>
                                    </div>
                                    <div>
                                        <label class="label text-xs">No. HP / WhatsApp *</label>
                                        <input class="input text-xs" name="umum_phone" value="{{ old('umum_phone') }}" placeholder="08xxxxxxxxxx" required>
                                    </div>
                                    <div>
                                        <label class="label text-xs">NIK / No. Identitas</label>
                                        <input class="input text-xs" name="umum_nik" value="{{ old('umum_nik') }}" placeholder="Opsional (16 digit NIK)">
                                    </div>
                                    <div>
                                        <label class="label text-xs">Email</label>
                                        <input class="input text-xs" type="email" name="umum_email" value="{{ old('umum_email') }}" placeholder="nama@email.com">
                                    </div>
                                    <div>
                                        <label class="label text-xs">Pendidikan Terakhir *</label>
                                        <select class="input text-xs" name="umum_pendidikan" required>
                                            @foreach(['SMK / SMA / Sederajat', 'D1 / D2 / D3', 'D4 / S1', 'SMP / Sederajat', 'Lainnya'] as $pend)
                                                <option value="{{ $pend }}" {{ old('umum_pendidikan') === $pend ? 'selected' : '' }}>{{ $pend }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="label text-xs">Asal Sekolah / Domisili</label>
                                        <input class="input text-xs" name="umum_asal_sekolah" value="{{ old('umum_asal_sekolah') }}" placeholder="Contoh: SMKN 2 Bandung / Kiaracondong">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="label text-xs">Keahlian / Minat Posisi</label>
                                        <input class="input text-xs" name="umum_keahlian" value="{{ old('umum_keahlian') }}" placeholder="Contoh: Operator Produksi, Administrasi, Teknisi">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="label text-xs">Unggah CV PDF / Foto CV (Opsional, maks 5MB &mdash; otomatis dikompres)</label>
                                        <input class="input text-xs" type="file" name="umum_cv" accept="application/pdf,image/jpeg,image/png,image/webp">
                                        <p class="text-[11px] text-slate-500 mt-1">Jika ingin menyertakan sertifikat atau ijazah pendukung, gabungkan ke dalam 1 file PDF.</p>
                                    </div>
                                </div>
                                @if($errors->any() && old('_jobfair_id') == $e->id)
                                    <div class="text-xs text-rose-600 space-y-0.5">
                                        @foreach($errors->all() as $err)
                                            <div>{{ $err }}</div>
                                        @endforeach
                                    </div>
                                @endif
                                <button type="submit" class="btn-primary text-xs"><i class="fas fa-qrcode"></i><span>Daftar &amp; Terbitkan Tiket QR</span></button>
                            </form>
                        </details>
                    @endif
                </div>
            @endauth
        </div>
    </div>
@empty
    <div class="md:col-span-2 card text-center py-10 text-slate-500 text-sm">Belum ada agenda job fair yang dipublikasikan.</div>
@endforelse
</div>
@endsection
