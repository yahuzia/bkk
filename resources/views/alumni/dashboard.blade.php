@php
    $isKelas12 = (bool) ($alumni?->is_siswa_kelas_12 ?? false);
@endphp
@extends('layouts.app')

@section('title', $isKelas12 ? 'Dashboard Siswa Kelas 12' : 'Dashboard Alumni')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <div class="flex flex-wrap items-center gap-2">
            <h1 class="text-2xl font-bold text-slate-900">{{ $isKelas12 ? 'Dashboard Siswa Kelas 12' : 'Dashboard Alumni' }}</h1>
            @if($isKelas12)
                <span class="badge badge-blue">Siswa Aktif Kelas XII</span>
            @endif
        </div>
        <p class="text-sm text-slate-600">Halo, <span class="font-semibold text-slate-800">{{ auth()->user()->name }}</span>. Kelola profil, sertifikat, CV, dan lamaran kerja Anda.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('alumni.profil.edit') }}" class="btn-secondary"><i class="fas fa-user-edit"></i><span>Edit Profil</span></a>
        <a href="{{ route('alumni.lowongan') }}" class="btn-primary"><i class="fas fa-briefcase"></i><span>Lowongan ({{ $activeLowonganCount ?? 0 }})</span></a>
    </div>
</div>

@if($alumni?->perlu_verifikasi_bkk)
    <div class="mb-6 bg-blue-50 border border-blue-200 rounded-xl p-4 flex items-start gap-3 text-xs text-blue-900">
        <i class="fas fa-info-circle text-blue-600 text-base mt-0.5 shrink-0"></i>
        <div>
            <div class="font-bold text-sm">Akun Aktif &mdash; Menunggu Verifikasi Data Alumni BKK</div>
            <p class="mt-0.5">Karena Anda mendaftar dengan opsi lupa NIS/NISN, staf BKK akan memverifikasi data kelulusan Anda. Sambil menunggu, Anda tetap dapat langsung melamar lowongan, membuat CV, dan mengisi Tracer Study.</p>
        </div>
    </div>
@endif

@if(($pendingOnboardingCount ?? 0) > 0)
    <div class="mb-6 bg-emerald-50 border border-emerald-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-start gap-3">
            <div class="w-9 h-9 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                <i class="fas fa-folder-open"></i>
            </div>
            <div>
                <div class="text-sm font-bold text-emerald-900">Permintaan Berkas Pendukung: {{ $pendingOnboardingCount }} berkas menunggu diunggah</div>
                <p class="text-xs text-emerald-800 mt-0.5">Perusahaan yang menerima lamaran Anda meminta kelengkapan berkas pendukung onboarding.</p>
            </div>
        </div>
        <a href="{{ route('alumni.lamaran') }}" class="btn-primary bg-emerald-600 hover:bg-emerald-700 shrink-0">Unggah Berkas Sekarang</a>
    </div>
@endif

@if($pendingTracer)
    <div class="mb-6 bg-amber-50 border border-amber-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-start gap-3">
            <div class="w-9 h-9 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                <i class="fas fa-clipboard-list"></i>
            </div>
            <div>
                <div class="text-sm font-bold text-amber-900">Undangan Tracer Study Aktif: {{ $pendingTracer->period->nama }}</div>
                <p class="text-xs text-amber-800 mt-0.5">Bantu sekolah mendata keterserapan lulusan dengan mengisi kuesioner singkat (kurang dari 3 menit).</p>
            </div>
        </div>
        <a href="{{ route('tracer.show', $pendingTracer->token) }}" class="btn-primary bg-amber-600 hover:bg-amber-700 shrink-0">Isi Tracer Sekarang</a>
    </div>
@endif

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="card flex flex-col justify-between">
        <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-semibold text-slate-500">Status Saat Ini</span>
            <span class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-xs shrink-0"><i class="fas fa-user-check"></i></span>
        </div>
        <div class="mt-3">
            <div class="text-xl font-extrabold text-brand-700 truncate">{{ $isKelas12 && $alumni?->status === 'belum_bekerja' ? 'Siswa Kelas 12' : ($alumni?->status_label ?? 'Belum diisi') }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">{{ $isKelas12 ? 'Calon lulusan siap kerja' : 'Status tracer alumni' }}</div>
        </div>
    </div>
    <div class="card flex flex-col justify-between">
        <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-semibold text-slate-500">Jurusan / Angkatan</span>
            <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center text-xs shrink-0"><i class="fas fa-graduation-cap"></i></span>
        </div>
        <div class="mt-3">
            <div class="text-xl font-extrabold text-slate-900 truncate tabular-nums">{{ $alumni?->jurusan?->kode ?? '-' }} &middot; {{ $alumni?->tahun_lulus ?? '-' }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5 truncate">{{ $alumni?->jurusan?->nama ?? 'Program keahlian' }}</div>
        </div>
    </div>
    <div class="card flex flex-col justify-between">
        <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-semibold text-slate-500">Sertifikat</span>
            <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-xs shrink-0"><i class="fas fa-certificate"></i></span>
        </div>
        <div class="mt-3">
            <div class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $sertifikatCount }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Lampiran terhubung ke CV</div>
        </div>
    </div>
    <div class="card flex flex-col justify-between">
        <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-semibold text-slate-500">Lamaran Terkirim</span>
            <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center text-xs shrink-0"><i class="fas fa-paper-plane"></i></span>
        </div>
        <div class="mt-3">
            <div class="text-2xl font-extrabold text-emerald-700 tabular-nums">{{ $lamaranCount }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Lamaran aktif dipantau</div>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6 items-stretch">
    <div class="card h-full flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-bold text-slate-900">Ringkasan Profil</h2>
                <a href="{{ route('alumni.profil.edit') }}" class="text-xs font-semibold text-brand-600 hover:underline">Ubah &rarr;</a>
            </div>
            <dl class="divide-y divide-slate-100 text-sm">
                <div class="py-2.5 flex justify-between gap-4"><dt class="text-slate-500 shrink-0">NIS / NISN</dt><dd class="font-semibold text-slate-800 text-right tabular-nums">{{ $alumni?->nis ?? '-' }} / {{ $alumni?->nisn ?? '-' }}</dd></div>
                <div class="py-2.5 flex justify-between gap-4"><dt class="text-slate-500 shrink-0">Email</dt><dd class="font-semibold text-slate-800 text-right truncate">{{ auth()->user()->email }}</dd></div>
                <div class="py-2.5 flex justify-between gap-4"><dt class="text-slate-500 shrink-0">No. HP</dt><dd class="font-semibold text-slate-800 text-right tabular-nums">{{ auth()->user()->phone ?? '-' }}</dd></div>
                <div class="py-2.5 flex justify-between gap-4"><dt class="text-slate-500 shrink-0">Aktivitas / Usaha</dt><dd class="font-semibold text-slate-800 text-right truncate">{{ $alumni?->pekerjaan ?: ($alumni?->nama_pt ?: ($alumni?->status_label ?? '-')) }}{{ $alumni?->nama_perusahaan ? ' — '.$alumni->nama_perusahaan : '' }}</dd></div>
                <div class="py-2.5 flex justify-between gap-4"><dt class="text-slate-500 shrink-0">Keahlian</dt><dd class="font-semibold text-slate-800 text-right truncate">{{ $alumni?->keahlian_text ?: '-' }}</dd></div>
            </dl>
        </div>
    </div>

    <div class="card h-full flex flex-col justify-between gap-4">
        <div class="space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-bold text-slate-900">CV Otomatis &amp; Sertifikat</h2>
                <span class="badge badge-blue">Siap Cetak &amp; PDF</span>
            </div>
            <p class="text-sm text-slate-600 leading-relaxed">
                Data profil dan <strong>{{ $sertifikatCount }} sertifikat</strong> Anda otomatis disusun menjadi CV berformat Profesional maupun ATS Deskriptif yang siap dilampirkan saat melamar.
            </p>
            <div class="grid grid-cols-2 gap-3 pt-1">
                <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pilihan Desain</div>
                    <div class="text-xs font-bold text-slate-800 mt-0.5">2 Kolom &amp; ATS 1 Kolom</div>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Skor Kesiapan CV</div>
                    <div class="text-xs font-bold {{ ($cvAdvisor['score'] ?? 0) >= 80 ? 'text-emerald-700' : (($cvAdvisor['score'] ?? 0) >= 55 ? 'text-brand-700' : 'text-amber-700') }} mt-0.5">
                        {{ $cvAdvisor['score'] ?? 0 }}% &middot; {{ $cvAdvisor['level'] ?? '-' }}
                    </div>
                </div>
            </div>
            @if(!empty($cvAdvisor['missing_keywords']) || !empty($cvAdvisor['tips']))
                <div class="rounded-xl bg-indigo-50/70 border border-indigo-200 p-3 text-xs space-y-1.5">
                    <div class="font-bold text-indigo-900"><i class="fas fa-magic text-indigo-600 mr-1"></i>Smart CV Advisor</div>
                    @if(!empty($cvAdvisor['missing_keywords']))
                        <div class="text-indigo-900">
                            Kata kunci populer lowongan jurusan Anda yang belum muncul di CV:
                            <span class="font-semibold">{{ implode(', ', $cvAdvisor['missing_keywords']) }}</span>
                        </div>
                    @endif
                    @if(!empty($cvAdvisor['tips']))
                        <div class="text-indigo-800">{{ $cvAdvisor['tips'][0] }}</div>
                    @endif
                </div>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-2.5 pt-3 border-t border-slate-100">
            <a href="{{ route('alumni.cv') }}" class="btn-primary py-2 px-3.5 text-xs"><i class="fas fa-file-pdf"></i><span>Lihat &amp; Unduh CV</span></a>
            <a href="{{ route('alumni.sertifikat.index') }}" class="btn-secondary py-2 px-3.5 text-xs"><i class="fas fa-certificate"></i><span>Sertifikat</span></a>
            <a href="{{ route('alumni.lamaran') }}" class="btn-secondary py-2 px-3.5 text-xs"><i class="fas fa-paper-plane"></i><span>Lamaran</span></a>
        </div>
    </div>
</div>

@if($pkls->isNotEmpty())
<div class="card mb-6">
    <div class="flex items-center justify-between mb-3">
        <div>
            <h2 class="text-base font-bold text-slate-900">Riwayat PKL (Data Kaprog)</h2>
            <p class="text-xs text-slate-500">Catatan Praktik Kerja Lapangan bersumber dari jurusan (baca-saja).</p>
        </div>
        <span class="badge badge-slate">Baca-saja</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                    <th class="py-2 pr-3">Perusahaan / Industri</th>
                    <th class="py-2 pr-3">Kelas</th>
                    <th class="py-2 pr-3">Periode</th>
                    <th class="py-2">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($pkls as $pkl)
                    <tr>
                        <td class="py-2.5 pr-3 font-medium text-slate-900">{{ $pkl->nama_perusahaan ?: ($pkl->perusahaan->nama_perusahaan ?? '-') }}</td>
                        <td class="py-2.5 pr-3 text-slate-600">{{ $pkl->kelas ?? '-' }}</td>
                        <td class="py-2.5 pr-3 text-slate-600">{{ optional($pkl->tanggal_mulai)->format('d/m/Y') }} &ndash; {{ optional($pkl->tanggal_selesai)->format('d/m/Y') }}</td>
                        <td class="py-2.5"><span class="badge badge-slate">{{ ucfirst($pkl->status) }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<div class="card">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
        <div>
            <h2 class="text-base font-bold text-slate-900">Rekomendasi Lowongan Sesuai CV Anda</h2>
            <p class="text-xs text-slate-500">Diurutkan otomatis berdasarkan kecocokan jurusan, keahlian, pengalaman, domisili, dan sertifikat ({{ $activeLowonganCount ?? 0 }} lowongan aktif).</p>
        </div>
        <a href="{{ route('alumni.lowongan') }}" class="text-xs font-semibold text-brand-600 hover:underline shrink-0">Lihat semua lowongan &rarr;</a>
    </div>
    @if(!empty($hasEmptyCvProfile))
        <div class="mb-4 rounded-xl bg-amber-50 border border-amber-200 px-4 py-2.5 text-xs text-amber-900 flex flex-wrap items-center justify-between gap-2">
            <span><i class="fas fa-lightbulb text-amber-600 mr-1.5"></i>Lengkapi <strong>Keahlian, Pengalaman, atau Sertifikat</strong> di Profil/CV agar pencocokan lowongan lebih akurat.</span>
            <a href="{{ route('alumni.profil.edit') }}" class="font-bold text-amber-800 hover:underline">Lengkapi CV &rarr;</a>
        </div>
    @endif
    @php
        $displayJobs = ($recommendedJobs ?? $allActiveJobs);
        $dCount = $displayJobs->count();
        $dCols = match (true) {
            $dCount <= 1 => 'grid-cols-1',
            $dCount === 2 || $dCount === 4 => 'grid-cols-1 md:grid-cols-2',
            default => 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3',
        };
    @endphp
    @if($displayJobs->isEmpty())
        <p class="text-sm text-slate-500">Belum ada lowongan aktif saat ini.</p>
    @else
        <div class="grid {{ $dCols }} gap-4">
            @foreach($displayJobs as $job)
                @include('partials.job-card', [
                    'job' => $job,
                    'showSalary' => true,
                    'spotlight' => $dCount === 1,
                ])
            @endforeach
        </div>
    @endif
</div>
@endsection
