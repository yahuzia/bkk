@extends('layouts.app')

@section('title', 'Profil Pelamar Umum Stan - '.($participant->nama_peserta ?? 'Peserta'))

@section('content')
<div class="max-w-4xl mx-auto space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 no-print">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="badge badge-amber">Peserta Umum Job Fair</span>
                <span class="badge badge-slate">{{ $application->status_label }}</span>
            </div>
            <h1 class="text-xl font-bold text-slate-900">{{ $participant->nama_peserta }}</h1>
            <p class="text-xs text-slate-500">
                {{ $application->company->jobFair->nama ?? 'Job Fair' }}
                @if($application->nomor_antrean) &middot; Antrean #{{ $application->nomor_antrean }} @endif
                &middot; Posisi: {{ $application->posisi_dilamar ?: '-' }}
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('perusahaan.jobfair.application.cv.download', $application) }}" class="btn-primary">
                <i class="fas fa-download"></i><span>{{ $participant->umum_cv_path ? 'Unduh CV Terlampir' : 'Unduh Profil PDF' }}</span>
            </a>
            <button type="button" onclick="window.print()" class="btn-secondary"><i class="fas fa-print"></i><span>Cetak</span></button>
            <a href="{{ route('perusahaan.jobfair.stan', $application->company->jobFair) }}" class="btn-secondary">Kembali</a>
        </div>
    </div>

    <div class="card no-print">
        <form method="POST" action="{{ route('perusahaan.jobfair.application.status', $application) }}" class="flex flex-wrap items-center gap-2 text-xs">
            @csrf @method('PATCH')
            <select name="status" class="input py-1.5 w-40 text-xs">
                @foreach(['menunggu' => 'Menunggu', 'antre_interview' => 'Antre Interview', 'sedang_interview' => 'Sedang Interview', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'] as $v => $l)
                    <option value="{{ $v }}" {{ $application->status === $v ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>
            <input type="text" name="catatan" value="{{ $application->catatan }}" placeholder="Catatan hasil interview..." class="input py-1.5 flex-1 min-w-[200px] text-xs">
            <button type="submit" class="btn-primary py-1.5 px-3 text-xs">Simpan Status</button>
        </form>
    </div>

    <div class="card space-y-5">
        <div class="border-b border-slate-200 pb-4">
            <div class="text-xs font-bold uppercase tracking-wider text-brand-700">Biodata Pelamar Umum</div>
            <h2 class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $participant->nama_peserta }}</h2>
            <p class="text-sm text-slate-600">{{ $participant->latar_label }}</p>
        </div>

        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div><dt class="text-xs text-slate-500">Kode Tiket</dt><dd class="font-mono font-bold text-brand-700">{{ $participant->token }}</dd></div>
            <div><dt class="text-xs text-slate-500">NIK / Identitas</dt><dd class="font-semibold text-slate-900">{{ $participant->umum_nik ?: '-' }}</dd></div>
            <div><dt class="text-xs text-slate-500">No. HP / WhatsApp</dt><dd class="font-semibold text-slate-900">{{ $participant->umum_phone ?: '-' }}</dd></div>
            <div><dt class="text-xs text-slate-500">Email</dt><dd class="font-semibold text-slate-900">{{ $participant->umum_email ?: '-' }}</dd></div>
            <div><dt class="text-xs text-slate-500">Pendidikan Terakhir</dt><dd class="font-semibold text-slate-900">{{ $participant->umum_pendidikan ?: '-' }}</dd></div>
            <div><dt class="text-xs text-slate-500">Asal Sekolah / Domisili</dt><dd class="font-semibold text-slate-900">{{ $participant->umum_asal_sekolah ?: '-' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Keahlian / Minat Posisi</dt><dd class="font-semibold text-slate-900">{{ $participant->umum_keahlian ?: '-' }}</dd></div>
        </dl>

        @if($participant->umum_cv_path)
            @php
                $cvExt = strtolower(pathinfo($participant->umum_cv_path, PATHINFO_EXTENSION));
                $cvIsImage = in_array($cvExt, ['webp', 'jpg', 'jpeg', 'png'], true);
            @endphp
            <div class="pt-4 border-t border-slate-200 no-print space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900">Pratinjau CV Terlampir ({{ strtoupper($cvExt ?: 'PDF') }})</h3>
                    <a href="{{ route('perusahaan.jobfair.application.cv', [$application, 'inline_cv' => 1]) }}" target="_blank" class="text-xs font-semibold text-brand-600 hover:underline">Buka di Tab Baru &rarr;</a>
                </div>
                @if($cvIsImage)
                    <img src="{{ route('perusahaan.jobfair.application.cv', [$application, 'inline_cv' => 1]) }}" alt="CV {{ $participant->nama_peserta }}" class="w-full max-h-[680px] object-contain rounded-xl border border-slate-200 bg-slate-50 p-2">
                @else
                    <iframe src="{{ route('perusahaan.jobfair.application.cv', [$application, 'inline_cv' => 1]) }}" class="w-full h-[580px] rounded-xl border border-slate-200 bg-slate-50"></iframe>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
