@php
    $companyName = $job->perusahaan->nama_perusahaan ?? 'BKK Sekolah';
    $companyLogo = $job->perusahaan?->logo_path;
    $words = preg_split('/\s+/', trim($companyName));
    $initials = strtoupper(
        count($words) >= 2
            ? mb_substr($words[0], 0, 1).mb_substr($words[1], 0, 1)
            : mb_substr($companyName, 0, 2)
    );
@endphp

<div class="bg-white border border-slate-200 rounded-2xl p-5 h-full flex flex-col justify-between gap-4 hover:border-brand-300 hover:shadow-md transition-all">
    <div>
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-start gap-3 min-w-0">
                @if($companyLogo)
                    <img src="{{ route('media.show', $companyLogo) }}" alt="Logo {{ $companyName }}" class="w-10 h-10 rounded-xl object-contain bg-white border border-slate-200 p-0.5 shrink-0">
                @else
                    <div class="w-10 h-10 rounded-xl bg-brand-50 border border-brand-100 text-brand-700 font-extrabold text-xs flex items-center justify-center shrink-0">
                        {{ $initials }}
                    </div>
                @endif
                <div class="min-w-0">
                    <a href="{{ route('lowongan.show', $job) }}" class="text-base font-bold text-slate-900 hover:text-brand-600 block truncate">
                        {{ $job->judul }}
                    </a>
                    <p class="text-xs font-medium text-slate-500 truncate mt-0.5">{{ $companyName }}</p>
                </div>
            </div>
            <div class="flex flex-col items-end gap-1 shrink-0">
                <span class="badge badge-blue">{{ $job->tipe_label }}</span>
                @if(isset($job->match_score))
                    @php
                        $mBadge = $job->match_score >= 70
                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                            : ($job->match_score >= 45
                                ? 'bg-brand-50 text-brand-700 border-brand-200'
                                : 'bg-slate-100 text-slate-600 border-slate-200');
                    @endphp
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold border {{ $mBadge }}">
                        <i class="fas fa-bolt text-[10px]"></i>
                        <span>{{ $job->match_score }}% Cocok</span>
                    </span>
                @endif
            </div>
        </div>

        <div class="mt-4 flex flex-wrap gap-2 text-xs text-slate-600">
            @if($job->is_luar_negeri)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-sky-50 border border-sky-200 text-sky-800 font-semibold">
                    <i class="fas fa-globe-asia text-sky-600"></i>
                    <span>Luar Negeri{{ $job->negara_tujuan ? ' · '.$job->negara_tujuan : '' }}</span>
                </span>
            @endif
            @if($job->perusahaan?->is_lpk)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-800 font-semibold">
                    <i class="fas fa-passport text-indigo-600"></i>
                    <span>LPK Terverifikasi</span>
                </span>
            @endif
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200/80">
                <i class="fas fa-map-marker-alt text-slate-400"></i>
                <span>{{ $job->lokasi ?? 'Lokasi fleksibel' }}</span>
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200/80">
                <i class="fas fa-graduation-cap text-slate-400"></i>
                <span>{{ $job->jurusan->nama ?? 'Semua jurusan' }}</span>
            </span>
            @if(!empty($showSalary) && $job->gaji_min)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200/70 text-emerald-800">
                    <i class="fas fa-money-bill-wave text-emerald-600"></i>
                    <span>Rp {{ number_format((float)$job->gaji_min, 0, ',', '.') }}{{ $job->gaji_max ? ' - '.number_format((float)$job->gaji_max, 0, ',', '.') : '+' }}</span>
                </span>
            @endif
        </div>

        @if(isset($job->match_score) && !empty($job->match_reasons))
            <div class="mt-2.5 flex flex-wrap gap-1.5">
                @foreach(array_slice($job->match_reasons, 0, 3) as $reason)
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-emerald-50/70 border border-emerald-200/60 text-[11px] font-medium text-emerald-800">{{ $reason }}</span>
                @endforeach
            </div>
        @endif
    </div>

    <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2 text-xs">
        <span class="text-slate-500">
            @if($job->batas_lamaran)
                <i class="far fa-clock mr-1 text-slate-400"></i>Tutup {{ $job->batas_lamaran->format('d/m/Y') }}
            @else
                <i class="far fa-clock mr-1 text-slate-400"></i>Terbuka
            @endif
        </span>
        @if(!empty($withApplyButton))
            @if(!empty($alreadyApplied))
                <span class="badge badge-green"><i class="fas fa-check mr-1"></i>Sudah Dilamar</span>
            @else
                <div class="flex items-center gap-3">
                    <a href="{{ route('lowongan.show', $job) }}" class="font-semibold text-slate-600 hover:text-brand-600">Detail</a>
                    <form method="POST" action="{{ route('alumni.lamar', $job) }}">
                        @csrf
                        <button type="submit" class="btn-primary py-1.5 px-3 text-xs"><i class="fas fa-paper-plane"></i><span>Lamar 1 Klik</span></button>
                    </form>
                </div>
            @endif
        @else
            <a href="{{ route('lowongan.show', $job) }}" class="font-semibold text-brand-600 hover:underline">Lihat Detail &rarr;</a>
        @endif
    </div>
</div>
