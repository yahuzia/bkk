@extends('layouts.app')

@section('title', 'Antrean Stan & Scan QR - '.$jobfair->nama)

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Stan &amp; Antrean Interview: {{ $jobfair->nama }}</h1>
        <p class="text-sm text-slate-600">
            Tenant: <span class="font-bold text-brand-700">{{ $company->booth_kode ?: 'Menunggu penentuan BKK' }}</span>
            @if($company->butuh_ruang_interview)
                &middot; Ruang Interview: <span class="font-bold text-emerald-700">{{ $company->ruang_interview ?: 'Menunggu penentuan BKK' }}</span>
            @endif
        </p>
    </div>
    <div class="flex flex-wrap gap-2">
        <form method="POST" action="{{ route('perusahaan.jobfair.stan.call-next', $jobfair) }}">
            @csrf
            <button type="submit" class="btn-primary text-xs"><i class="fas fa-bullhorn"></i><span>Panggil Antrean Berikutnya</span></button>
        </form>
        <span class="badge badge-amber self-center"><i class="fas fa-sync-alt fa-spin mr-1"></i>Pantau otomatis</span>
        <a href="{{ route('perusahaan.jobfair.index') }}" class="btn-secondary text-xs">&larr; Daftar Job Fair</a>
    </div>
</div>

{{-- Kartu Hitungan Antrean --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    <div class="card border-brand-200 bg-brand-50/40">
        <div class="text-[11px] font-bold uppercase tracking-wider text-brand-700">Sedang Interview</div>
        <div class="text-2xl font-black text-brand-700 tabular-nums mt-1">
            {{ ($currentInterview ?? null) ? '#'.$currentInterview->nomor_antrean : '-' }}
        </div>
        <div class="text-xs text-slate-600 truncate mt-0.5">{{ ($currentInterview ?? null)?->nama_pelamar ?? 'Belum ada yang masuk' }}</div>
    </div>
    <div class="card">
        <div class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Antre Walk-In</div>
        <div class="text-2xl font-black text-amber-700 tabular-nums mt-1">{{ $queueStats['antre'] ?? 0 }}</div>
        <div class="text-xs text-slate-500 mt-0.5">Siap dipanggil</div>
    </div>
    <div class="card">
        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Seleksi Berkas</div>
        <div class="text-2xl font-black text-slate-900 tabular-nums mt-1">{{ $queueStats['menunggu'] ?? 0 }}</div>
        <div class="text-xs text-slate-500 mt-0.5">Melamar / menunggu lolos</div>
    </div>
    <div class="card">
        <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Selesai &amp; Lolos</div>
        <div class="text-2xl font-black text-emerald-700 tabular-nums mt-1">{{ $queueStats['selesai'] ?? 0 }}</div>
        <div class="text-xs text-slate-500 mt-0.5">{{ $queueStats['direkomendasikan'] ?? 0 }} direkomendasikan &middot; {{ $queueStats['total'] ?? 0 }} total</div>
    </div>
</div>

{{-- Kartu QR Stan Perusahaan (Mudah Di-scan & Bisa Diperbesar Layar Penuh) --}}
<div class="card mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-brand-200 bg-gradient-to-r from-brand-50/50 via-white to-slate-50">
    <div class="flex items-center gap-4">
        <button type="button" onclick="openBoothQrModal()" title="Klik untuk memperbesar QR Stan" class="p-2 bg-white border-2 border-slate-200 hover:border-brand-400 rounded-xl shrink-0 cursor-pointer transition-colors">
            <div id="companyBoothQr"></div>
        </button>
        <div>
            <div class="text-[11px] font-bold uppercase tracking-wider text-brand-700">QR Stan Perusahaan (Untuk Di-scan Peserta)</div>
            <div class="text-lg font-mono font-extrabold tracking-wider text-slate-900 mt-0.5">{{ $company->qr_token }}</div>
            <p class="text-xs text-slate-600 mt-0.5">
                Cukup tampilkan QR Stan ini (atau papan A4 dari BKK) di meja Anda. Peserta tinggal memindai dari HP untuk melamar{{ $company->butuh_ruang_interview ? ' & masuk antrean Walk-In Interview' : '' }} &mdash; <strong>perusahaan tidak perlu scan tiket peserta</strong>.
            </p>
        </div>
    </div>
    <div class="flex flex-wrap gap-2 shrink-0">
        <button type="button" onclick="openBoothQrModal()" class="btn-primary text-xs"><i class="fas fa-expand-arrows-alt"></i><span>Perbesar QR</span></button>
        <button type="button" onclick="downloadBoothQr()" class="btn-secondary text-xs"><i class="fas fa-download"></i><span>Unduh PNG</span></button>
    </div>
</div>

<div class="card">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
        <div>
            <h2 class="text-base font-bold text-slate-900">Daftar Pre-Apply CV &amp; Antrean Wawancara ({{ $applications->count() }})</h2>
            <p class="text-xs text-slate-500">Pelamar otomatis muncul di daftar ini setelah peserta memindai QR Stan atau melakukan Pre-Apply.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($applications->isNotEmpty() || ($queueStats['total'] ?? 0) > 0)
                <a href="{{ route('perusahaan.jobfair.stan.pdf', $jobfair) }}" class="btn-primary py-1.5 px-3 text-xs"><i class="fas fa-file-pdf"></i><span>Cetak PDF Hasil Walk-In</span></a>
                <a href="{{ route('perusahaan.jobfair.stan.export', $jobfair) }}" class="btn-secondary py-1.5 px-3 text-xs"><i class="fas fa-file-csv"></i><span>CSV</span></a>
                <a href="{{ route('perusahaan.jobfair.stan.export', [$jobfair, 'format' => 'xls']) }}" class="btn-secondary py-1.5 px-3 text-xs"><i class="fas fa-file-excel"></i><span>Excel</span></a>
            @endif
        </div>
    </div>

    <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 mb-4 p-3 rounded-xl bg-slate-50 border border-slate-200">
        <input name="q" value="{{ request('q') }}" placeholder="Cari nama / jurusan / posisi..." class="input py-1.5 text-xs">
        <select name="status" class="input py-1.5 text-xs">
            <option value="">Semua Status Antrean</option>
            @foreach(['menunggu' => 'Menunggu', 'antre_interview' => 'Antre Interview', 'sedang_interview' => 'Sedang Interview', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'] as $k => $v)
                <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
            @endforeach
        </select>
        <select name="rekomendasi" class="input py-1.5 text-xs">
            <option value="">Semua Hasil Nilai</option>
            <option value="direkomendasikan" @selected(request('rekomendasi') === 'direkomendasikan')>Lolos / Direkomendasikan</option>
            <option value="cadangan" @selected(request('rekomendasi') === 'cadangan')>Cadangan</option>
            <option value="tidak_cocok" @selected(request('rekomendasi') === 'tidak_cocok')>Tidak Cocok</option>
            <option value="belum_dinilai" @selected(request('rekomendasi') === 'belum_dinilai')>Belum Dinilai</option>
        </select>
        <select name="sort" class="input py-1.5 text-xs">
            <option value="">Urut: No. Antrean</option>
            <option value="cocok" @selected(request('sort') === 'cocok')>Urut: Kecocokan CV (% Tertinggi)</option>
            <option value="skor" @selected(request('sort') === 'skor')>Urut: Nilai Wawancara Tertinggi</option>
        </select>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary py-1.5 px-3 text-xs flex-1 justify-center">Filter</button>
            @if(request()->anyFilled(['q', 'status', 'rekomendasi', 'sort']))
                <a href="{{ route('perusahaan.jobfair.stan', $jobfair) }}" class="btn-secondary py-1.5 px-2.5 text-xs">Reset</a>
            @endif
        </div>
    </form>
    <details class="mb-4">
        <summary class="cursor-pointer text-[11px] font-semibold text-slate-500 hover:text-brand-600 inline-flex items-center gap-1">
            <i class="fas fa-keyboard"></i><span>Input darurat kode tiket (jika HP peserta bermasalah)</span>
        </summary>
        <form id="boothScanForm" method="POST" action="{{ route('perusahaan.jobfair.stan.scan', $jobfair) }}" class="mt-2 flex flex-wrap gap-2 items-center bg-slate-50 border border-slate-200 rounded-xl p-2.5 max-w-md">
            @csrf
            <input id="booth_qr_input" name="qr_input" class="input font-mono text-xs flex-1 min-w-[180px]" autocomplete="off" placeholder="Kode Tiket 12 karakter (mis. AB12CD34EF56)" required>
            <button type="submit" class="btn-secondary py-1.5 px-3 text-xs shrink-0"><i class="fas fa-user-plus"></i><span>Catat Manual</span></button>
        </form>
        @error('qr_input')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
    </details>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                    <th class="py-2 pr-3">No.</th>
                    <th class="py-2 pr-3">Pelamar / Jurusan</th>
                    <th class="py-2 pr-3">Posisi &amp; CV</th>
                    <th class="py-2 pr-3">Status Antrean</th>
                    <th class="py-2">Perbarui Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($applications as $app)
                    <tr class="align-top">
                        <td class="py-3 pr-3 font-mono font-bold text-brand-700">#{{ $app->nomor_antrean ?? '-' }}</td>
                        <td class="py-3 pr-3">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-semibold text-slate-900">{{ $app->nama_pelamar }}</span>
                                <span class="badge {{ $app->is_umum ? 'badge-amber' : 'badge-blue' }} text-[10px]">{{ $app->kategori_label }}</span>
                            </div>
                            <div class="text-xs text-slate-500">{{ $app->sub_judul_pelamar }}</div>
                            @if(!$app->is_umum && $app->match_score !== null)
                                <div class="mt-1 flex flex-wrap items-center gap-1">
                                    <span class="badge {{ $app->match_score >= 70 ? 'badge-green' : ($app->match_score >= 45 ? 'badge-blue' : 'badge-slate') }} text-[10px]">
                                        <i class="fas fa-bolt mr-0.5 text-[9px]"></i>{{ $app->match_score }}% Cocok
                                    </span>
                                    @foreach(array_slice($app->match_reasons ?? [], 0, 2) as $mr)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-100 text-[10px] text-slate-700">{{ $mr }}</span>
                                    @endforeach
                                </div>
                            @elseif($app->is_umum)
                                <div class="mt-1 flex flex-wrap items-center gap-1">
                                    @if($app->participant?->umum_cv_path)
                                        <span class="badge badge-slate text-[10px]">
                                            <i class="fas fa-file-alt mr-1 text-slate-500"></i>CV Terlampir &middot; Tinjau Manual
                                        </span>
                                    @else
                                        <span class="badge badge-amber text-[10px]">
                                            <i class="fas fa-exclamation-circle mr-1"></i>Belum Unggah CV
                                        </span>
                                    @endif
                                </div>
                            @endif
                            @if($app->scanned_at)
                                <div class="text-[11px] text-emerald-700 mt-0.5">Scan stan: {{ $app->scanned_at->format('H:i') }}</div>
                            @endif
                        </td>
                        <td class="py-3 pr-3 text-xs space-y-1">
                            <div class="font-medium text-slate-800">{{ $app->posisi_dilamar ?? '-' }}</div>
                            @if($app->catatan)<div class="text-slate-500">{{ $app->catatan }}</div>@endif
                            <div>
                                <a href="{{ route('perusahaan.jobfair.application.cv', $app) }}" class="text-brand-600 font-semibold hover:underline">
                                    @if($app->is_umum)
                                        <i class="fas fa-id-card mr-1"></i>Lihat Profil{{ $app->participant?->umum_cv_path ? ' & CV' : '' }}
                                    @else
                                        <i class="fas fa-file-alt mr-1"></i>Lihat CV ({{ $app->alumni?->sertifikats->count() ?? 0 }} sertifikat{{ $app->alumni?->portofolio_path ? ' + Portofolio' : '' }})
                                    @endif
                                </a>
                            </div>
                        </td>
                        <td class="py-3 pr-3 space-y-1">
                            @php
                                $bClass = match($app->status) {
                                    'antre_interview' => 'badge-amber',
                                    'sedang_interview' => 'badge-blue',
                                    'selesai' => 'badge-green',
                                    'ditolak' => 'badge-red',
                                    default => 'badge-slate',
                                };
                            @endphp
                            <span class="badge {{ $bClass }}">{{ $app->status_label }}</span>
                            @if($app->skor_rata_rata !== null)
                                <div class="text-xs font-bold text-slate-900">
                                    Skor: {{ number_format((float) $app->skor_rata_rata, 2) }}/5
                                </div>
                                <span class="badge {{ $app->rekomendasi_badge_class }} text-[10px]">{{ $app->rekomendasi_label }}</span>
                                @if($app->interviewer)
                                    <div class="text-[10px] text-slate-500">Pewawancara: {{ $app->interviewer->name }}</div>
                                @endif
                            @endif
                        </td>
                        <td class="py-3 space-y-2">
                            <div class="flex flex-wrap gap-1.5">
                                @if($app->status === 'menunggu')
                                    <form method="POST" action="{{ route('perusahaan.jobfair.application.pass', $app) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="action" value="tes">
                                        <button type="submit" class="btn-secondary py-1 px-2 text-[11px] text-brand-700 border-brand-200 hover:bg-brand-50">
                                            <i class="fas fa-check-circle mr-1"></i>Lolos Berkas &rarr; Tes
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('perusahaan.jobfair.application.pass', $app) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="action" value="walk_in">
                                        <button type="submit" class="btn-secondary py-1 px-2 text-[11px] text-emerald-700 border-emerald-200 hover:bg-emerald-50">
                                            <i class="fas fa-comments mr-1"></i>Masuk Walk-In
                                        </button>
                                    </form>
                                @elseif($app->status === 'antre_interview')
                                    <form method="POST" action="{{ route('perusahaan.jobfair.application.status', $app) }}" class="inline">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="sedang_interview">
                                        <button type="submit" class="btn-primary py-1 px-2.5 text-[11px]">
                                            <i class="fas fa-bullhorn mr-1"></i>Panggil Sekarang
                                        </button>
                                    </form>
                                @endif
                                @if(in_array($app->status, ['antre_interview', 'sedang_interview'], true))
                                    <form method="POST" action="{{ route('perusahaan.jobfair.application.skip', $app) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="btn-secondary py-1 px-2 text-[11px] text-amber-700 border-amber-200 hover:bg-amber-50">
                                            <i class="fas fa-forward mr-1"></i>Lewati (Tidak Hadir)
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <details {{ $app->status === 'sedang_interview' ? 'open' : '' }}>
                                <summary class="cursor-pointer text-xs font-semibold text-brand-700 hover:underline inline-flex items-center gap-1">
                                    <i class="fas fa-clipboard-check"></i><span>{{ $app->skor_rata_rata !== null ? 'Edit Nilai Wawancara' : 'Beri Nilai Wawancara (1-5)' }}</span>
                                </summary>
                                <form method="POST" action="{{ route('perusahaan.jobfair.application.score', $app) }}" class="mt-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2 max-w-md">
                                    @csrf
                                    <div class="grid grid-cols-3 gap-2 text-[11px]">
                                        <div>
                                            <label class="block font-semibold text-slate-600 mb-0.5">Komunikasi</label>
                                            <select name="skor_komunikasi" class="input py-1 text-xs" required>
                                                @for($s = 5; $s >= 1; $s--)
                                                    <option value="{{ $s }}" @selected((int) ($app->skor_komunikasi ?? 4) === $s)>{{ $s }}</option>
                                                @endfor
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block font-semibold text-slate-600 mb-0.5">Teknis</label>
                                            <select name="skor_teknis" class="input py-1 text-xs" required>
                                                @for($s = 5; $s >= 1; $s--)
                                                    <option value="{{ $s }}" @selected((int) ($app->skor_teknis ?? 4) === $s)>{{ $s }}</option>
                                                @endfor
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block font-semibold text-slate-600 mb-0.5">Sikap Kerja</label>
                                            <select name="skor_sikap" class="input py-1 text-xs" required>
                                                @for($s = 5; $s >= 1; $s--)
                                                    <option value="{{ $s }}" @selected((int) ($app->skor_sikap ?? 4) === $s)>{{ $s }}</option>
                                                @endfor
                                            </select>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        <select name="rekomendasi_hasil" class="input py-1 text-xs" required>
                                            <option value="direkomendasikan" @selected($app->rekomendasi_hasil === 'direkomendasikan')>Lolos / Direkomendasikan</option>
                                            <option value="cadangan" @selected($app->rekomendasi_hasil === 'cadangan')>Cadangan</option>
                                            <option value="tidak_cocok" @selected($app->rekomendasi_hasil === 'tidak_cocok')>Tidak Cocok</option>
                                        </select>
                                        <input type="text" name="catatan" value="{{ $app->catatan }}" placeholder="Catatan hasil interview..." class="input py-1 text-xs">
                                    </div>
                                    @if($app->lamaran)
                                        <label class="flex items-center gap-1.5 text-[11px] text-emerald-800">
                                            <input type="checkbox" name="langsung_terima" value="1" @checked($app->lamaran->status === 'diterima')>
                                            <span>Langsung nyatakan <strong>Diterima Kerja</strong> jika direkomendasikan</span>
                                        </label>
                                    @endif
                                    <button type="submit" class="btn-primary py-1 px-3 text-xs">Simpan Nilai &amp; Selesai</button>
                                </form>
                            </details>

                            <div class="flex flex-wrap items-start gap-2 pt-1">
                                <details data-edit-status class="group">
                                    <summary class="list-none inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-[11px] cursor-pointer select-none">
                                        <i class="fas fa-sliders-h text-slate-500"></i>
                                        <span>Ubah Status</span>
                                    </summary>
                                    <form method="POST" action="{{ route('perusahaan.jobfair.application.status', $app) }}" class="mt-2 p-2.5 rounded-xl border border-slate-200 bg-slate-50 space-y-2">
                                        @csrf @method('PATCH')
                                        <div class="flex flex-wrap gap-1.5 items-center">
                                            <select name="status" class="input py-1 text-xs w-40">
                                                <option value="menunggu" {{ $app->status === 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                                                <option value="antre_interview" {{ $app->status === 'antre_interview' ? 'selected' : '' }}>Antre Interview</option>
                                                <option value="sedang_interview" {{ $app->status === 'sedang_interview' ? 'selected' : '' }}>Sedang Interview</option>
                                                <option value="selesai" {{ $app->status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                                                <option value="ditolak" {{ $app->status === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                                            </select>
                                            <input type="text" name="catatan" value="{{ $app->catatan }}" placeholder="Catatan..." class="input py-1 text-xs w-40">
                                            <button type="submit" class="btn-primary py-1 px-2.5 text-xs">Simpan</button>
                                        </div>
                                    </form>
                                </details>

                                <form method="POST" action="{{ route('perusahaan.jobfair.application.destroy', $app) }}" onsubmit="return confirm('Hapus {{ addslashes($app->nama_pelamar) }} dari daftar stan ini? Setelah dihapus, peserta dapat scan atau daftar ulang untuk uji coba.');" class="inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-[11px] cursor-pointer">
                                        <i class="fas fa-trash-alt"></i>
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center text-slate-500">Belum ada alumni yang pre-apply CV atau di-scan di stan Anda.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Modal QR Stan Layar Penuh --}}
<div id="boothQrModal" class="hidden fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4" onclick="if (event.target === this) closeBoothQrModal()">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-8 text-center shadow-2xl space-y-4">
        <div class="flex items-center justify-between">
            <span class="badge badge-blue">QR Stan Perusahaan</span>
            <button type="button" onclick="closeBoothQrModal()" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center cursor-pointer" aria-label="Tutup">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div>
            <h3 class="text-xl font-extrabold text-slate-900">{{ $perusahaan->nama_perusahaan }}</h3>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ $jobfair->nama }} &bull; {{ $company->booth_kode ?: 'Stan Perusahaan' }}
                @if($company->butuh_ruang_interview && $company->ruang_interview) &bull; {{ $company->ruang_interview }} @endif
            </p>
        </div>
        <div class="p-4 bg-white border-2 border-slate-200 rounded-2xl inline-flex items-center justify-center mx-auto">
            <div id="companyBoothQrLarge"></div>
        </div>
        <div>
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Kode Stan (jika input manual)</div>
            <div class="text-2xl font-mono font-black tracking-widest text-brand-700 mt-0.5">{{ $company->qr_token }}</div>
        </div>
        <div class="flex flex-wrap justify-center gap-2 pt-2">
            <button type="button" onclick="downloadBoothQr()" class="btn-secondary text-xs"><i class="fas fa-download"></i><span>Unduh PNG</span></button>
            <button type="button" onclick="closeBoothQrModal()" class="btn-primary text-xs">Tutup</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/qrcode.min.js') }}"></script>
<script>
(function () {
    const boothScanUrl = @json(route('alumni.walk-in-interview', ['stan' => $company->qr_token]));
    const boothQrTarget = document.getElementById('companyBoothQr');
    const boothQrLargeTarget = document.getElementById('companyBoothQrLarge');

    if (typeof QRCode !== 'undefined') {
        if (boothQrTarget) {
            new QRCode(boothQrTarget, {
                text: boothScanUrl,
                width: 112,
                height: 112,
                colorDark: '#0f172a',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.M
            });
        }
        if (boothQrLargeTarget) {
            new QRCode(boothQrLargeTarget, {
                text: boothScanUrl,
                width: 280,
                height: 280,
                colorDark: '#0f172a',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.M
            });
        }
    }

    const modal = document.getElementById('boothQrModal');
    window.openBoothQrModal = function () {
        modal?.classList.remove('hidden');
    };
    window.closeBoothQrModal = function () {
        modal?.classList.add('hidden');
    };
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') window.closeBoothQrModal();
    });
    window.downloadBoothQr = function () {
        const srcCanvas = boothQrLargeTarget?.querySelector('canvas') || boothQrTarget?.querySelector('canvas');
        const srcImg = boothQrLargeTarget?.querySelector('img') || boothQrTarget?.querySelector('img');
        const out = document.createElement('canvas');
        const size = 340;
        const pad = 24;
        out.width = size;
        out.height = size;
        const ctxOut = out.getContext('2d');
        ctxOut.fillStyle = '#ffffff';
        ctxOut.fillRect(0, 0, size, size);
        if (srcCanvas) {
            ctxOut.drawImage(srcCanvas, pad, pad, size - pad * 2, size - pad * 2);
        } else if (srcImg) {
            ctxOut.drawImage(srcImg, pad, pad, size - pad * 2, size - pad * 2);
        } else {
            return;
        }
        const a = document.createElement('a');
        a.href = out.toDataURL('image/png');
        a.download = 'QR-{{ $company->qr_token }}.png';
        a.click();
    };

    const boothStatusEndpoint = @json(route('perusahaan.jobfair.stan.status', $jobfair));
    const initialBoothVersion = @json($boothVersion ?? '');
    let boothPollInFlight = false;
    async function pollBoothStatus() {
        if (document.hidden || boothPollInFlight) return;
        if (modal && !modal.classList.contains('hidden')) return;
        if (document.querySelector('details[data-edit-status][open]')) return;
        const activeTag = document.activeElement?.tagName;
        if (activeTag && ['INPUT', 'TEXTAREA', 'SELECT'].includes(activeTag)) return;
        boothPollInFlight = true;
        try {
            const res = await fetch(boothStatusEndpoint, {
                cache: 'no-store',
                headers: { 'Accept': 'application/json', 'Cache-Control': 'no-cache' },
                credentials: 'same-origin',
            });
            if (!res.ok) return;
            const data = await res.json();
            if (data.version && data.version !== initialBoothVersion) {
                window.location.replace(window.location.href);
            }
        } catch (e) {
        } finally {
            boothPollInFlight = false;
        }
    }
    setInterval(pollBoothStatus, 6000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) pollBoothStatus();
    });
    window.addEventListener('focus', pollBoothStatus);
})();
</script>
@endpush
