@php
    $comp = $app->company;
    $ruang = $comp?->ruang_interview ?: ($comp?->booth_kode ? 'Tenant '.$comp->booth_kode : 'Stan Perusahaan');
    $ahead = (int) ($app->ahead_count ?? 0);
    $isNow = $app->status === 'sedang_interview';
    $isSoon = $app->status === 'antre_interview' && $ahead <= 3;
    $badgeClass = match($app->status) {
        'sedang_interview' => 'badge-blue',
        'antre_interview' => 'badge-amber',
        'selesai' => 'badge-green',
        'ditolak' => 'badge-red',
        default => 'badge-slate',
    };
    $metaSig = md5(
        ($comp?->butuh_ruang_interview ? '1' : '0')
        .'|'.($comp?->ruang_interview ?? '')
        .'|'.($comp?->booth_kode ?? '')
        .'|'.($app->catatan ?? '')
        .'|'.($app->rekomendasi_hasil ?? '')
    );
@endphp

<div data-app-card="{{ $app->id }}" data-status="{{ $app->status }}" data-soon="{{ $isSoon ? '1' : '0' }}" data-meta="{{ $metaSig }}" class="border {{ $isNow ? 'border-brand-500 ring-2 ring-brand-500/20 bg-brand-50/40' : ($isSoon ? 'border-amber-300 bg-amber-50/40' : 'border-slate-200 bg-white') }} rounded-2xl p-4 sm:p-5">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-base font-extrabold text-slate-900">{{ $comp?->perusahaan?->nama_perusahaan ?? 'Perusahaan Mitra' }}</span>
                <span data-q-badge class="badge {{ $badgeClass }}">{{ $app->status_label }}</span>
                @if($comp?->butuh_ruang_interview || $isNow)
                    <span class="badge badge-green">Walk-In Interview</span>
                @endif
            </div>
            <div class="text-xs text-slate-600">
                @if(!empty($showEventName))
                    {{ $app->jobFair?->nama ?? '-' }} &bull;
                @endif
                Posisi: <strong>{{ $app->posisi_dilamar ?: '-' }}</strong>
            </div>
            <div class="text-xs text-slate-500 flex flex-wrap gap-x-4 gap-y-1 pt-0.5">
                <span><i class="fas fa-store text-slate-400 mr-1"></i>Tenant: <strong>{{ $comp?->booth_kode ?: '-' }}</strong></span>
                @if($comp?->butuh_ruang_interview || $comp?->ruang_interview || $isNow)
                    <span>
                        <i class="fas fa-door-open text-emerald-600 mr-1"></i>Ruang Interview:
                        <strong>{{ $comp?->ruang_interview ?: ($comp?->booth_kode ? 'Di Tenant '.$comp->booth_kode : 'Menunggu konfirmasi BKK') }}</strong>
                    </span>
                @endif
                @if(!empty($showLamaranLink) && $app->lamaran)
                    <a href="{{ route('alumni.lamaran') }}" class="text-brand-600 font-semibold hover:underline"><i class="fas fa-paper-plane mr-1"></i>Status Lamaran: {{ $app->lamaran->status_label }}</a>
                @endif
            </div>
        </div>

        {{-- Kotak Hitungan Antrean --}}
        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <div class="rounded-xl bg-white border border-slate-200 px-4 py-2.5 text-center min-w-[92px]">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Nomor Anda</div>
                <div class="text-2xl font-black tabular-nums text-brand-700">#{{ $app->nomor_antrean ?? '-' }}</div>
            </div>

            @if(in_array($app->status, ['antre_interview', 'sedang_interview'], true))
                <div class="rounded-xl bg-white border border-slate-200 px-4 py-2.5 text-center min-w-[105px]">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Sedang Masuk</div>
                    <div data-q-serving class="text-xl font-black tabular-nums text-slate-900">
                        {{ $app->current_serving_no ? '#'.$app->current_serving_no : 'Belum mulai' }}
                    </div>
                </div>
                <div class="rounded-xl {{ $isNow ? 'bg-brand-600 text-white border-brand-600' : ($isSoon ? 'bg-amber-500 text-white border-amber-500' : 'bg-slate-900 text-white border-slate-900') }} border px-4 py-2.5 text-center min-w-[120px]">
                    <div class="text-[10px] font-bold uppercase tracking-wider opacity-85">{{ $isNow ? 'Giliran' : 'Di Depan Anda' }}</div>
                    <div data-q-ahead class="text-xl font-black tabular-nums">
                        @if($isNow)
                            SEKARANG
                        @elseif($ahead === 0)
                            Berikutnya!
                        @else
                            {{ $ahead }} peserta
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>

    @if($isNow)
        <div class="mt-3 rounded-xl bg-brand-600 text-white px-4 py-3 text-xs sm:text-sm font-semibold flex items-center gap-2.5">
            <i class="fas fa-bullhorn shrink-0"></i>
            <span>Sekarang giliran Anda untuk Walk-In Interview! Silakan segera menuju <strong>{{ $ruang }}</strong>.</span>
        </div>
    @elseif($isSoon)
        <div class="mt-3 rounded-xl bg-amber-100 border border-amber-300 text-amber-950 px-4 py-2.5 text-xs font-semibold flex items-center gap-2">
            <i class="fas fa-exclamation-triangle text-amber-700 shrink-0"></i>
            <span>
                @if($ahead === 0)
                    Anda adalah <strong>giliran berikutnya</strong>! Harap bersiap di sekitar <strong>{{ $ruang }}</strong>.
                @else
                    <strong>Segera bersiap!</strong> Tinggal <strong>{{ $ahead }} peserta lagi</strong> sebelum giliran Anda menuju <strong>{{ $ruang }}</strong>.
                @endif
            </span>
        </div>
    @elseif($app->status === 'menunggu')
        <div class="mt-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-600 px-3.5 py-2 text-xs">
            <i class="fas fa-hourglass-half mr-1 text-slate-400"></i>
            Lamaran &amp; CV Anda sudah tercatat di stan <strong>{{ $comp?->booth_kode ?: ($comp?->perusahaan?->nama_perusahaan ?? '-') }}</strong>. Menunggu perekrut meloloskan berkas atau memasukkan Anda ke antrean Walk-In Interview.
        </div>
    @elseif($app->status === 'selesai')
        <div class="mt-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 px-3.5 py-2.5 text-xs space-y-1">
            <div class="font-semibold">
                <i class="fas fa-check-circle text-emerald-600 mr-1"></i>Wawancara stan telah selesai.
                @if($app->rekomendasi_hasil)
                    Hasil penilaian: <span class="underline">{{ $app->rekomendasi_label }}</span>.
                @endif
            </div>
            @if($app->catatan)
                <div class="text-emerald-800">Catatan perekrut: {{ $app->catatan }}</div>
            @endif
        </div>
    @elseif($app->status === 'ditolak')
        <div class="mt-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 px-3.5 py-2.5 text-xs space-y-1">
            <div class="font-semibold">
                <i class="fas fa-info-circle text-rose-600 mr-1"></i>Mohon maaf, lamaran Anda pada stan ini belum lolos ke tahap berikutnya.
            </div>
            @if($app->catatan)
                <div class="text-rose-800">Catatan perekrut: {{ $app->catatan }}</div>
            @endif
        </div>
    @endif
</div>
