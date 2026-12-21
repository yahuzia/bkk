@php
    $isSpotlight = !empty($spotlight);
    $companyName = $job->perusahaan->nama_perusahaan ?? 'BKK Sekolah';
    $companyLogo = $job->perusahaan?->logo_path;
    $words = preg_split('/\s+/', trim($companyName));
    $initials = strtoupper(
        count($words) >= 2
            ? mb_substr($words[0], 0, 1).mb_substr($words[1], 0, 1)
            : mb_substr($companyName, 0, 2)
    );

    $daysLeft = $job->batas_lamaran
        ? (int) round(now()->startOfDay()->diffInDays($job->batas_lamaran->copy()->startOfDay(), false))
        : null;
    $urgencyBadge = match (true) {
        $daysLeft === 0 => ['label' => 'Berakhir Hari Ini', 'class' => 'bg-rose-50 text-rose-700 border-rose-200'],
        $daysLeft !== null && $daysLeft > 0 && $daysLeft <= 3 => ['label' => "Sisa {$daysLeft} Hari", 'class' => 'bg-amber-50 text-amber-800 border-amber-200'],
        $job->created_at && $job->created_at->gte(now()->subDays(3)) => ['label' => 'Baru', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        default => null,
    };

    $rawSummary = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($job->deskripsi ?: $job->kualifikasi))));
    $excerpt = $rawSummary !== ''
        ? \Illuminate\Support\Str::limit($rawSummary, $isSpotlight ? 185 : 105)
        : null;
@endphp

<div class="{{ $isSpotlight ? 'bg-gradient-to-br from-white via-white to-brand-50/40 border border-brand-200/80 p-5 sm:p-6 md:flex-row md:items-center md:gap-6' : 'bg-white border border-slate-200 p-5 flex-col gap-4' }} rounded-2xl h-full flex flex-col justify-between hover:border-brand-300 hover:shadow-md transition-all">
    <div class="flex-1 min-w-0">
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-start gap-3 min-w-0">
                @if($companyLogo)
                    <img src="{{ route('media.show', $companyLogo) }}" alt="Logo {{ $companyName }}" class="{{ $isSpotlight ? 'w-12 h-12' : 'w-10 h-10' }} rounded-xl object-contain bg-white border border-slate-200 p-0.5 shrink-0">
                @else
                    <div class="{{ $isSpotlight ? 'w-12 h-12 text-sm' : 'w-10 h-10 text-xs' }} rounded-xl bg-brand-50 border border-brand-100 text-brand-700 font-extrabold flex items-center justify-center shrink-0">
                        {{ $initials }}
                    </div>
                @endif
                <div class="min-w-0">
                    <a href="{{ route('lowongan.show', $job) }}" class="{{ $isSpotlight ? 'text-lg font-extrabold' : 'text-base font-bold' }} text-slate-900 hover:text-brand-600 block truncate">
                        {{ $job->judul }}
                    </a>
                    <p class="{{ $isSpotlight ? 'text-xs sm:text-sm' : 'text-xs' }} font-medium text-slate-500 truncate mt-0.5">{{ $companyName }}</p>
                </div>
            </div>
            <div class="flex flex-col items-end gap-1 shrink-0">
                <div class="flex flex-wrap items-center justify-end gap-1.5">
                    @if($urgencyBadge)
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold border {{ $urgencyBadge['class'] }}">{{ $urgencyBadge['label'] }}</span>
                    @endif
                    <span class="badge badge-blue">{{ $job->tipe_label }}</span>
                </div>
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

        @if($excerpt)
            <p class="{{ $isSpotlight ? 'text-sm mt-3' : 'text-xs mt-3' }} text-slate-600 leading-relaxed line-clamp-2">{{ $excerpt }}</p>
        @endif

        <div class="{{ $isSpotlight ? 'mt-3.5' : 'mt-3.5' }} flex flex-wrap gap-2 text-xs text-slate-600">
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
            @if(isset($job->lamarans_count) && $job->lamarans_count > 0)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200/80 text-slate-600">
                    <i class="fas fa-users text-slate-400"></i>
                    <span>{{ $job->lamarans_count }} Pelamar</span>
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

    @if($isSpotlight)
        <div class="pt-4 border-t border-slate-100 md:pt-0 md:border-t-0 md:border-l md:border-slate-200/80 md:pl-6 md:w-56 shrink-0 flex flex-col justify-center gap-3 text-xs">
            <div class="space-y-1 text-slate-500">
                <div>
                    @if($job->batas_lamaran)
                        <i class="far fa-clock mr-1.5 text-slate-400"></i>Tutup <strong class="text-slate-700">{{ $job->batas_lamaran->format('d/m/Y') }}</strong>
                    @else
                        <i class="far fa-clock mr-1.5 text-slate-400"></i>Lowongan Terbuka
                    @endif
                </div>
                @if($job->created_at)
                    <div class="text-[11px] text-slate-400">
                        <i class="far fa-calendar-alt mr-1.5"></i>Diposting {{ $job->created_at->diffForHumans() }}
                    </div>
                @endif
            </div>
            @if(!empty($withApplyButton))
                @if(!empty($alreadyApplied))
                    <span class="badge badge-green justify-center py-2"><i class="fas fa-check mr-1.5"></i>Sudah Dilamar</span>
                    <a href="{{ route('lowongan.show', $job) }}" class="btn-secondary w-full justify-center py-2 text-xs">Lihat Detail</a>
                @else
                    <form method="POST" action="{{ route('alumni.lamar', $job) }}">
                        @csrf
                        <button type="submit" class="btn-primary w-full justify-center py-2.5 text-xs"><i class="fas fa-paper-plane"></i><span>Lamar 1 Klik</span></button>
                    </form>
                    <a href="{{ route('lowongan.show', $job) }}" class="btn-secondary w-full justify-center py-2 text-xs">Lihat Detail</a>
                @endif
            @else
                <a href="{{ route('lowongan.show', $job) }}" class="btn-primary w-full justify-center py-2.5 text-xs">
                    <span>Lihat Detail Lowongan</span>
                    <i class="fas fa-arrow-right"></i>
                </a>
            @endif
        </div>
    @else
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
    @endif
</div>
