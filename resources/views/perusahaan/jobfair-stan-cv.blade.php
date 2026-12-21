@extends('layouts.app')

@section('title', 'CV Peserta Stan - '.($alumni->user->name ?? 'Alumni'))

@section('content')
<div class="max-w-4xl mx-auto space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 no-print">
        <div>
            <h1 class="text-xl font-bold text-slate-900">CV Peserta Stan Job Fair: {{ $alumni->user->name ?? '-' }}</h1>
            <p class="text-xs text-slate-500">
                {{ $application->company->jobFair->nama ?? 'Job Fair' }}
                @if($application->nomor_antrean) &middot; Antrean #{{ $application->nomor_antrean }} @endif
                &middot; Status: {{ $application->status_label }}
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('perusahaan.jobfair.application.cv.download', [$application, 'template' => $template ?? 'profesional']) }}" class="btn-primary"><i class="fas fa-file-pdf"></i><span>Unduh PDF CV</span></a>
            @if($alumni?->portofolio_path)
                <a href="{{ route('alumni.portofolio.preview', $alumni) }}" target="_blank" class="btn-secondary"><i class="fas fa-folder-open text-indigo-600"></i><span>Lihat Portofolio (PDF)</span></a>
            @endif
            <button type="button" onclick="window.print()" class="btn-secondary"><i class="fas fa-print"></i><span>Cetak</span></button>
            <a href="{{ route('perusahaan.jobfair.stan', $application->company->jobFair) }}" class="btn-secondary">Kembali</a>
        </div>
    </div>

    <div class="card no-print flex flex-col lg:flex-row lg:items-center justify-between gap-3 py-3.5">
        <div class="inline-flex rounded-xl bg-slate-100 p-1 gap-1 self-start">
            <a href="{{ route('perusahaan.jobfair.application.cv', [$application, 'template' => 'profesional']) }}"
               class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ ($template ?? 'profesional') === 'profesional' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                Profesional (2 Kolom)
            </a>
            <a href="{{ route('perusahaan.jobfair.application.cv', [$application, 'template' => 'deskriptif']) }}"
               class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ ($template ?? 'profesional') === 'deskriptif' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                Deskriptif ATS (1 Kolom)
            </a>
        </div>

        <form method="POST" action="{{ route('perusahaan.jobfair.application.status', $application) }}" class="flex flex-wrap items-center gap-2 text-xs">
            @csrf @method('PATCH')
            <select name="status" class="input py-1.5 w-36 text-xs">
                @foreach(['menunggu' => 'Menunggu', 'antre_interview' => 'Antre Interview', 'sedang_interview' => 'Sedang Interview', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'] as $v => $l)
                    <option value="{{ $v }}" {{ $application->status === $v ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>
            <input type="text" name="catatan" value="{{ $application->catatan }}" placeholder="Catatan hasil interview..." class="input py-1.5 w-48 text-xs">
            <button type="submit" class="btn-primary py-1.5 px-3 text-xs">Simpan</button>
        </form>
    </div>

    <div class="card print-plain">
        @include('alumni.cv-body', ['alumni' => $alumni, 'selectedSertifikats' => $selectedSertifikats, 'template' => $template ?? 'profesional'])
    </div>
</div>
@endsection
