@php
    $isLpk = (bool) ($perusahaan?->is_lpk ?? false);
@endphp
@extends('layouts.app')

@section('title', $isLpk ? 'Dashboard LPK' : 'Dashboard Perusahaan')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <div class="flex flex-wrap items-center gap-2">
            <h1 class="text-2xl font-bold text-slate-900">{{ $isLpk ? 'Dashboard LPK' : 'Dashboard Perusahaan' }}</h1>
            @if($isLpk)
                <span class="badge badge-blue"><i class="fas fa-globe-asia mr-1"></i>Penyaluran Luar Negeri</span>
            @endif
        </div>
        <p class="text-sm text-slate-600">{{ $perusahaan?->nama_perusahaan ?? auth()->user()->name }}</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('perusahaan.jobfair.index') }}" class="btn-secondary"><i class="fas fa-calendar-check"></i><span>{{ auth()->user()->isPerusahaanAdmin() ? 'Job Fair' : 'Stan Job Fair' }}</span></a>
        @if(auth()->user()->isPerusahaanAdmin())
            <a href="{{ route('perusahaan.profil.edit') }}" class="btn-secondary">{{ $isLpk ? 'Profil & Izin LPK' : 'Profil & PIC' }}</a>
            <a href="{{ route('perusahaan.lowongan.create') }}" class="btn-primary"><i class="fas fa-plus"></i><span>{{ $isLpk ? 'Pasang Program LPK' : 'Pasang Lowongan' }}</span></a>
        @else
            <a href="{{ route('perusahaan.akun.edit') }}" class="btn-secondary">Akun &amp; Password</a>
        @endif
    </div>
</div>

@if($perusahaan && $perusahaan->status_verifikasi !== 'disetujui')
    <div class="mb-6 bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3.5 rounded-xl text-sm flex items-start gap-3">
        <i class="fas fa-clock text-amber-600 mt-0.5"></i>
        <div>
            <div class="font-bold">Status Verifikasi: {{ $perusahaan->status_label }}</div>
            <p class="text-xs text-amber-800 mt-0.5">Staf BKK akan memverifikasi perusahaan Anda satu kali sebelum lowongan dapat tayang ke publik. Anda tetap dapat menyiapkan draf lowongan sekarang.</p>
        </div>
    </div>
@endif

@if($perusahaan && empty($perusahaan->logo_path) && auth()->user()->isPerusahaanAdmin())
    <div class="mb-6 bg-sky-50 border border-sky-200 text-sky-900 px-4 py-3.5 rounded-xl text-sm flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-start gap-3">
            <i class="fas fa-image text-sky-600 mt-0.5"></i>
            <div>
                <div class="font-bold">{{ $isLpk ? 'Logo LPK Belum Diunggah' : 'Logo Perusahaan Belum Diunggah' }}</div>
                <p class="text-xs text-sky-800 mt-0.5">Unggah logo agar tampil menarik di kartu {{ $isLpk ? 'program' : 'lowongan' }}. Logo wajib dilengkapi sebelum {{ $isLpk ? 'program' : 'lowongan' }} dapat ditayangkan.</p>
            </div>
        </div>
        <a href="{{ route('perusahaan.profil.edit') }}" class="btn-primary py-1.5 px-3 text-xs">Upload Logo Sekarang</a>
    </div>
@endif

@if(($expiringLowongans ?? collect())->isNotEmpty())
    <div class="mb-6 bg-amber-50 border border-amber-200 rounded-xl p-4 space-y-2.5 text-xs text-amber-950">
        <div class="flex items-center justify-between gap-2">
            <div class="font-bold text-sm flex items-center gap-2">
                <i class="fas fa-hourglass-end text-amber-600"></i>
                <span>Lowongan Akan Tutup dalam 7 Hari ({{ $expiringLowongans->count() }})</span>
            </div>
            <a href="{{ route('perusahaan.lowongan.index') }}" class="font-semibold text-amber-800 hover:underline">Kelola Lowongan &rarr;</a>
        </div>
        <div class="divide-y divide-amber-200/70">
            @foreach($expiringLowongans as $expJob)
                @php
                    $daysLeft = max(0, (int) now()->startOfDay()->diffInDays($expJob->batas_lamaran->copy()->startOfDay(), false));
                @endphp
                <div class="py-2 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-bold text-slate-900">{{ $expJob->judul }}</span>
                        <span class="text-amber-800 ml-1">&bull; Tutup {{ $expJob->batas_lamaran->format('d/m/Y') }} ({{ $daysLeft === 0 ? 'hari ini' : $daysLeft.' hari lagi' }})</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('perusahaan.lowongan.pelamar', $expJob) }}" class="font-semibold text-brand-700 hover:underline">Pelamar</a>
                        @if(auth()->user()->isPerusahaanAdmin())
                            <form method="POST" action="{{ route('perusahaan.lowongan.extend', $expJob) }}" class="inline">
                                @csrf
                                <button type="submit" class="btn-secondary py-1 px-2.5 text-[11px] bg-white border-amber-300 text-amber-900 hover:bg-amber-100">Perpanjang +14 Hari</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="card">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Lowongan Aktif</span>
            <span class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-xs"><i class="fas fa-briefcase"></i></span>
        </div>
        <div class="text-2xl font-extrabold text-brand-600 tabular-nums mt-2">{{ $stats['lowongan_aktif'] }}</div>
    </div>
    <div class="card">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Pelamar Baru</span>
            <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center text-xs"><i class="fas fa-user-plus"></i></span>
        </div>
        <div class="text-2xl font-extrabold text-emerald-700 tabular-nums mt-2">{{ $stats['pelamar_baru'] }}</div>
    </div>
    <div class="card">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Tes &amp; Wawancara</span>
            <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center text-xs"><i class="far fa-calendar-check"></i></span>
        </div>
        <div class="text-2xl font-extrabold text-amber-700 tabular-nums mt-2">{{ $stats['wawancara'] }}</div>
    </div>
    <div class="card">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Total Pelamar</span>
            <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center text-xs"><i class="fas fa-users"></i></span>
        </div>
        <div class="text-2xl font-extrabold text-slate-900 tabular-nums mt-2">{{ $stats['total_pelamar'] }}</div>
        @if(($stats['onboarding_pending'] ?? 0) > 0)
            <div class="text-[11px] font-semibold text-emerald-700 mt-1">{{ $stats['onboarding_pending'] }} berkas onboarding menunggu cek</div>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="card h-full">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-slate-900">{{ $isLpk ? 'Profil LPK' : 'Profil Perusahaan' }}</h2>
            @if(auth()->user()->isPerusahaanAdmin())
                <a href="{{ route('perusahaan.profil.edit') }}" class="text-xs font-semibold text-brand-600 hover:underline">Ubah &rarr;</a>
            @endif
        </div>
        <dl class="divide-y divide-slate-100 text-sm">
            <div class="py-2 flex justify-between gap-2">
                <dt class="text-slate-500">Mitra</dt>
                <dd class="font-semibold text-slate-900 text-right">
                    {{ $perusahaan?->nama_perusahaan ?? '-' }}
                    @if($perusahaan?->is_lpk)<span class="badge badge-blue ml-1">LPK Luar Negeri</span>@endif
                </dd>
            </div>
            <div class="py-2 flex justify-between gap-2"><dt class="text-slate-500">NIB</dt><dd class="text-slate-700 text-right tabular-nums">{{ $perusahaan?->nib ?: '-' }}</dd></div>
            @if($perusahaan?->is_lpk || $perusahaan?->nomor_izin_lpk)
                <div class="py-2 flex justify-between gap-2"><dt class="text-slate-500">Izin LPK / SO</dt><dd class="text-slate-700 text-right">{{ $perusahaan?->nomor_izin_lpk ?: '-' }}</dd></div>
                <div class="py-2 flex justify-between gap-2"><dt class="text-slate-500">Negara Tujuan</dt><dd class="text-slate-700 text-right">{{ $perusahaan?->negara_tujuan ?: '-' }}</dd></div>
            @endif
            <div class="py-2 flex justify-between gap-2"><dt class="text-slate-500">Bidang</dt><dd class="text-slate-700 text-right">{{ $perusahaan?->bidang_usaha ?? '-' }}</dd></div>
            <div class="py-2 flex justify-between gap-2"><dt class="text-slate-500">Kota</dt><dd class="text-slate-700 text-right">{{ $perusahaan?->kota ?? '-' }}</dd></div>
            <div class="py-2 flex justify-between gap-2"><dt class="text-slate-500">PIC</dt><dd class="text-slate-700 text-right">{{ $perusahaan?->nama_pic ?? '-' }}</dd></div>
            <div class="py-2 flex justify-between gap-2">
                <dt class="text-slate-500">Verifikasi</dt>
                <dd><span class="badge {{ $perusahaan?->status_verifikasi === 'disetujui' ? 'badge-green' : ($perusahaan?->status_verifikasi === 'ditolak' ? 'badge-red' : 'badge-amber') }}">{{ $perusahaan?->status_label ?? '-' }}</span></dd>
            </div>
        </dl>

        @if($perusahaan)
            @php
                $bkkMou = $perusahaan->mouStatusInfo('bkk');
                $pklMou = $perusahaan->mouStatusInfo('pkl');
                $lpkMou = $perusahaan->mouStatusInfo('lpk');
            @endphp
            <div class="mt-4 pt-4 border-t border-slate-100 space-y-2.5 text-xs">
                <div class="font-bold uppercase tracking-wider text-slate-500 text-[11px]">Kemitraan &amp; MoU</div>
                @if($isLpk || $lpkMou['nomor'] || $lpkMou['file_path'])
                    <div class="p-2.5 rounded-lg bg-sky-50/70 border border-sky-200 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-slate-800">MoU LPK (Luar Negeri)</span>
                            <span class="badge {{ $lpkMou['badge'] }}">{{ $lpkMou['label'] }}</span>
                        </div>
                        <div class="text-slate-600">{{ $lpkMou['nomor'] ?: 'Nomor belum dicatat' }}@if($lpkMou['berakhir']) &bull; s.d. {{ $lpkMou['berakhir']->format('d/m/Y') }}@endif</div>
                        <div class="flex flex-wrap gap-3 pt-1">
                            @if($lpkMou['file_path'])
                                <a href="{{ route('perusahaan.mou.file', 'lpk') }}" target="_blank" class="font-semibold text-brand-600 hover:underline"><i class="fas fa-file-pdf mr-1"></i>Berkas Resmi</a>
                            @endif
                            <a href="{{ route('perusahaan.mou.template', 'lpk') }}" class="font-semibold text-slate-700 hover:underline"><i class="fas fa-download mr-1"></i>Draft Template MoU LPK</a>
                        </div>
                    </div>
                @endif
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-semibold text-slate-800">MoU BKK (Rekrutmen)</span>
                        <span class="badge {{ $bkkMou['badge'] }}">{{ $bkkMou['label'] }}</span>
                    </div>
                    <div class="text-slate-600">{{ $bkkMou['nomor'] ?: 'Nomor belum dicatat' }}@if($bkkMou['berakhir']) &bull; s.d. {{ $bkkMou['berakhir']->format('d/m/Y') }}@endif</div>
                    <div class="flex flex-wrap gap-3 pt-1">
                        @if($bkkMou['file_path'])
                            <a href="{{ route('perusahaan.mou.file', 'bkk') }}" target="_blank" class="font-semibold text-brand-600 hover:underline"><i class="fas fa-file-pdf mr-1"></i>Berkas Resmi</a>
                        @endif
                        <a href="{{ route('perusahaan.mou.template', 'bkk') }}" class="font-semibold text-slate-700 hover:underline"><i class="fas fa-download mr-1"></i>Draft Template MoU BKK</a>
                    </div>
                </div>
                @if(!$isLpk || $pklMou['nomor'] || $pklMou['file_path'])
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-slate-800">MoU PKL (Praktik Industri)</span>
                            <span class="badge {{ $pklMou['badge'] }}">{{ $pklMou['label'] }}</span>
                        </div>
                        <div class="text-slate-600">{{ $pklMou['nomor'] ?: 'Nomor belum dicatat' }}@if($pklMou['berakhir']) &bull; s.d. {{ $pklMou['berakhir']->format('d/m/Y') }}@endif</div>
                        <div class="flex flex-wrap gap-3 pt-1">
                            @if($pklMou['file_path'])
                                <a href="{{ route('perusahaan.mou.file', 'pkl') }}" target="_blank" class="font-semibold text-brand-600 hover:underline"><i class="fas fa-file-pdf mr-1"></i>Berkas Resmi</a>
                            @endif
                            <a href="{{ route('perusahaan.mou.template', 'pkl') }}" class="font-semibold text-slate-700 hover:underline"><i class="fas fa-download mr-1"></i>Draft Template MoU PKL</a>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>

    <div class="card lg:col-span-2">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-slate-900">Pelamar Terbaru</h2>
            <a href="{{ route('perusahaan.lowongan.index') }}" class="text-xs font-semibold text-brand-600 hover:underline">Kelola lowongan &rarr;</a>
        </div>
        @if($recentApplicants->isEmpty())
            <div class="text-center py-8 text-sm text-slate-500">Belum ada pelamar masuk.</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                            <th class="py-2 pr-3">Pelamar</th>
                            <th class="py-2 pr-3">Lowongan</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($recentApplicants as $app)
                            <tr>
                                <td class="py-2.5 pr-3 font-medium text-slate-900">{{ $app->alumni->user->name ?? '-' }}</td>
                                <td class="py-2.5 pr-3 text-slate-600">{{ $app->lowongan->judul ?? '-' }}</td>
                                <td class="py-2.5 pr-3"><span class="badge badge-slate">{{ $app->status_label }}</span></td>
                                <td class="py-2.5"><a href="{{ route('perusahaan.lowongan.pelamar', $app->lowongan) }}" class="text-xs font-semibold text-brand-600 hover:underline">Tinjau</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

@if(($pendingOnboardingDocs ?? collect())->isNotEmpty() || ($upcomingSchedules ?? collect())->isNotEmpty())
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
    <div class="card">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-base font-bold text-slate-900"><i class="fas fa-folder-open text-emerald-700 mr-1.5"></i>Berkas Onboarding Menunggu Review</h2>
            <span class="badge {{ ($stats['onboarding_pending'] ?? 0) > 0 ? 'badge-amber' : 'badge-slate' }}">{{ $stats['onboarding_pending'] ?? 0 }} baru</span>
        </div>
        @if(($pendingOnboardingDocs ?? collect())->isEmpty())
            <p class="text-sm text-slate-500">Tidak ada berkas pendukung baru yang menunggu verifikasi.</p>
        @else
            <div class="divide-y divide-slate-100 text-xs">
                @foreach($pendingOnboardingDocs as $doc)
                    <div class="py-2.5 flex items-center justify-between gap-3">
                        <div>
                            <div class="font-semibold text-slate-900">{{ $doc->nama_berkas }} &mdash; {{ $doc->lamaran->alumni->user->name ?? '-' }}</div>
                            <div class="text-slate-500">{{ $doc->lamaran->lowongan->judul ?? '-' }} &middot; Diunggah {{ optional($doc->uploaded_at)->format('d/m/Y H:i') }}</div>
                        </div>
                        <a href="{{ route('perusahaan.lamaran.cv', $doc->lamaran) }}#berkas-pendukung" class="btn-secondary py-1 px-2.5 text-xs shrink-0">Periksa</a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="card">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-base font-bold text-slate-900"><i class="far fa-calendar-alt text-brand-600 mr-1.5"></i>Jadwal Tes &amp; Wawancara Terdekat</h2>
        </div>
        @if(($upcomingSchedules ?? collect())->isEmpty())
            <p class="text-sm text-slate-500">Belum ada jadwal tes atau wawancara mendatang.</p>
        @else
            <div class="divide-y divide-slate-100 text-xs">
                @foreach($upcomingSchedules as $sch)
                    <div class="py-2.5 flex items-center justify-between gap-3">
                        <div>
                            <div class="font-semibold text-slate-900">{{ $sch->alumni->user->name ?? '-' }} <span class="badge badge-blue ml-1">{{ $sch->status_label }}</span></div>
                            <div class="text-slate-500">{{ $sch->lowongan->judul ?? '-' }} &middot; {{ $sch->jadwal_label }}: {{ $sch->dijadwalkan_wawancara->format('d/m/Y H:i') }}</div>
                        </div>
                        <a href="{{ route('perusahaan.lowongan.pelamar', $sch->lowongan) }}" class="text-brand-600 font-semibold hover:underline shrink-0">Detail</a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endif
@endsection
