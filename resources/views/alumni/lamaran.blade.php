@extends('layouts.app')

@section('title', 'Lamaran Saya')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Lamaran Saya</h1>
        <p class="text-sm text-slate-600">Pantau progres seleksi, jadwal tes, dan wawancara dari perusahaan mitra.</p>
    </div>
    <a href="{{ route('alumni.lowongan') }}" class="btn-primary"><i class="fas fa-search"></i><span>Cari Lowongan Lain</span></a>
</div>

<div class="card">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                    <th class="py-2.5 pr-3">Lowongan</th>
                    <th class="py-2.5 pr-3">Perusahaan</th>
                    <th class="py-2.5 pr-3">Tanggal Lamar</th>
                    <th class="py-2.5 pr-3">Jadwal &amp; Catatan</th>
                    <th class="py-2.5">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse($lamarans as $lam)
                @php
                    $badge = match($lam->status) {
                        'diterima' => 'badge-green',
                        'ditolak' => 'badge-red',
                        'wawancara', 'tes' => 'badge-amber',
                        default => 'badge-blue',
                    };
                @endphp
                <tr>
                    <td class="py-3 pr-3 font-semibold text-slate-900">
                        @if($lam->lowongan)
                            @if($lam->lowongan->is_job_fair_bridge)
                                <a class="text-brand-600 hover:underline" href="{{ route('alumni.walk-in-interview') }}">{{ $lam->lowongan->judul }}</a>
                                <span class="badge badge-amber ml-1">Stan Job Fair</span>
                            @else
                                <a class="text-brand-600 hover:underline" href="{{ route('lowongan.show', $lam->lowongan) }}">{{ $lam->lowongan->judul }}</a>
                            @endif
                        @else
                            -
                        @endif
                    </td>
                    <td class="py-3 pr-3 text-slate-600">{{ $lam->lowongan->perusahaan->nama_perusahaan ?? 'BKK Sekolah' }}</td>
                    <td class="py-3 pr-3 text-slate-500 tabular-nums">{{ $lam->created_at->format('d/m/Y') }}</td>
                    <td class="py-3 pr-3 text-xs text-slate-600">
                        @if($lam->dijadwalkan_wawancara)
                            <div class="font-semibold text-amber-700"><i class="far fa-calendar-check mr-1"></i>{{ $lam->jadwal_label }}: {{ $lam->dijadwalkan_wawancara->format('d/m/Y H:i') }}</div>
                        @endif
                        @if($lam->catatan)
                            <div class="text-slate-500 mt-0.5">{{ $lam->catatan }}</div>
                        @endif
                        @if(!$lam->dijadwalkan_wawancara && !$lam->catatan)
                            <span class="text-slate-400">-</span>
                        @endif
                    </td>
                    <td class="py-3"><span class="badge {{ $badge }}">{{ $lam->status_label }}</span></td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-8 text-center text-slate-500">
                        Belum ada lamaran terkirim. <a class="text-brand-600 hover:underline font-semibold" href="{{ route('alumni.lowongan') }}">Jelajahi lowongan</a>.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@php
    $onboardingApps = $lamarans->filter(fn ($l) => $l->documents->isNotEmpty());
@endphp

@if($onboardingApps->isNotEmpty())
<div class="card mt-6 space-y-5">
    <div>
        <h2 class="text-lg font-bold text-slate-900"><i class="fas fa-folder-open text-emerald-700 mr-1.5"></i>Permintaan Berkas Pendukung (Onboarding)</h2>
        <p class="text-xs text-slate-500">Unggah berkas pendukung yang diminta perusahaan setelah Anda dinyatakan lulus/diterima (format PDF, JPG, PNG, WebP maks 5 MB).</p>
    </div>

    @foreach($onboardingApps as $app)
        <div class="border border-slate-200 rounded-xl overflow-hidden">
            <div class="px-4 py-3 bg-emerald-50/70 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <div class="font-bold text-slate-900 text-sm">{{ $app->lowongan->judul ?? '-' }} &mdash; {{ $app->lowongan->perusahaan->nama_perusahaan ?? 'Perusahaan' }}</div>
                    <div class="text-xs text-slate-600">{{ $app->documents->where('status', 'disetujui')->count() }} dari {{ $app->documents->count() }} berkas disetujui</div>
                </div>
                <span class="badge badge-green">Diterima</span>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach($app->documents as $doc)
                    <div class="p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4 text-xs">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-bold text-slate-900">{{ $doc->nama_berkas }}</span>
                                <span class="badge {{ $doc->status_badge_class }}">{{ $doc->status_label }}</span>
                                @if($doc->batas_waktu)
                                    <span class="text-slate-500">Tenggat: {{ $doc->batas_waktu->format('d/m/Y') }}</span>
                                @endif
                            </div>
                            @if($doc->instruksi)
                                <div class="text-slate-600">{{ $doc->instruksi }}</div>
                            @endif
                            @if($doc->catatan_perekrut)
                                <div class="text-rose-700 font-medium bg-rose-50 px-2.5 py-1 rounded-lg inline-block">Catatan Perekrut: {{ $doc->catatan_perekrut }}</div>
                            @endif
                            @if($doc->file_path)
                                <div class="flex flex-wrap items-center gap-3 pt-1">
                                    <a href="{{ route('berkas-pendukung.preview', $doc) }}" target="_blank" class="font-semibold text-brand-600 hover:underline"><i class="fas fa-eye mr-1"></i>Lihat</a>
                                    <a href="{{ route('berkas-pendukung.download', $doc) }}" class="font-semibold text-slate-700 hover:underline"><i class="fas fa-download mr-1"></i>Unduh ({{ $doc->file_asli }})</a>
                                    <form method="POST" action="{{ route('alumni.berkas.delete-file', $doc) }}" class="inline" onsubmit="return confirm('Hapus file {{ $doc->nama_berkas }} dari server?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-rose-600 font-semibold hover:underline">Hapus File</button>
                                    </form>
                                </div>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('alumni.berkas.upload', $doc) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2 shrink-0">
                            @csrf
                            <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="input py-1 text-xs w-56" required>
                            <button type="submit" class="btn-primary py-1.5 px-3 text-xs">
                                <i class="fas fa-upload"></i><span>{{ $doc->file_path ? 'Unggah Ulang' : 'Unggah Berkas' }}</span>
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
@endif
@endsection
