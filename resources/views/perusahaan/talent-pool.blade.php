@extends('layouts.app')

@section('title', 'Smart Talent Pool')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Smart Talent Pool &amp; Pencocokan CV</h1>
    <p class="text-sm text-slate-600">Tulis kualifikasi yang Anda cari atau pilih lowongan Anda. Sistem otomatis membaca CV, jurusan, keahlian, pengalaman, domisili, dan sertifikat alumni lalu mengurutkan kandidat yang paling sesuai (data penghasilan tetap dirahasiakan).</p>
</div>

<div class="card mb-6">
    <form method="GET" class="space-y-3">
        <div>
            <label class="label">Kualifikasi / Kebutuhan Posisi (Tulis Bebas)</label>
            <input class="input" name="q" value="{{ request('q') }}" placeholder="Contoh: Lulusan RPL menguasai PHP Laravel, jaringan Mikrotik, domisili Bandung, siap kerja...">
        </div>
        <div class="grid grid-cols-1 md:grid-cols-6 gap-3 items-end">
            <div class="md:col-span-2">
                <label class="label text-xs">Cocokkan dari Lowongan Anda (Opsional)</label>
                <select class="input" name="lowongan_id">
                    <option value="">-- Tidak dipilih / Cari manual --</option>
                    @foreach($activeLowongans as $al)
                        <option value="{{ $al->id }}" @selected(($selectedLowongan?->id) == $al->id)>{{ $al->judul }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label text-xs">Jurusan</label>
                <select class="input" name="jurusan_id">
                    <option value="">Semua jurusan</option>
                    @foreach($jurusans as $j)
                        <option value="{{ $j->id }}" @selected(request('jurusan_id') == $j->id)>{{ $j->kode }} — {{ $j->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label text-xs">Status Kerja</label>
                <select class="input" name="status">
                    <option value="">Semua (Prioritas Belum Bekerja)</option>
                    @foreach(['belum_bekerja' => 'Belum Bekerja (Siap Rekrut)', 'bekerja' => 'Bekerja', 'kuliah' => 'Kuliah', 'wirausaha' => 'Wirausaha', 'lainnya' => 'Lainnya'] as $v => $l)
                        <option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label text-xs">Tahun Lulus</label>
                <input class="input" name="tahun_lulus" value="{{ request('tahun_lulus') }}" placeholder="Misal: 2026">
            </div>
            <div>
                <button class="btn-primary w-full justify-center" type="submit">
                    <i class="fas fa-magic mr-1.5"></i>Cocokkan CV
                </button>
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
            <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                <input type="checkbox" name="hanya_sertifikat" value="1" class="rounded border-slate-300 text-brand-600" @checked(request()->boolean('hanya_sertifikat'))>
                <span>Prioritaskan / tampilkan hanya yang memiliki sertifikat kompetensi</span>
            </label>
            @if(request()->anyFilled(['q', 'lowongan_id', 'jurusan_id', 'status', 'tahun_lulus', 'hanya_sertifikat']) || $selectedLowongan)
                <a href="{{ route('perusahaan.talent-pool', ['mode' => 'manual']) }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800 hover:underline">Mode Cari Bebas (Semua Kandidat)</a>
            @endif
        </div>
    </form>

    @if($activeLowongans->isNotEmpty())
        <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2 text-xs">
            <span class="font-semibold text-slate-600">Sortir Cepat Lowongan:</span>
            @foreach($activeLowongans as $al)
                <a href="{{ route('perusahaan.talent-pool', ['lowongan_id' => $al->id]) }}"
                   class="px-2.5 py-1 rounded-lg border font-medium transition {{ ($selectedLowongan?->id) === $al->id ? 'bg-brand-600 text-white border-brand-600' : 'bg-white text-slate-700 border-slate-200 hover:border-brand-300' }}">
                    {{ $al->judul }}
                </a>
            @endforeach
            <a href="{{ route('perusahaan.talent-pool', ['mode' => 'manual']) }}"
               class="px-2.5 py-1 rounded-lg border font-medium transition {{ !$selectedLowongan ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                Semua Kandidat (Manual)
            </a>
        </div>
    @endif
</div>

@if($selectedLowongan)
    <div class="mb-4 rounded-xl bg-brand-50 border border-brand-200 px-4 py-3 text-xs text-brand-900 flex flex-wrap items-center justify-between gap-2">
        <span>
            @if(!empty($autoMatchedLatest))
                <strong>Otomatis disortir</strong> berdasarkan lowongan aktif terbaru Anda: <strong>{{ $selectedLowongan->judul }}</strong>.
            @else
                Menampilkan kandidat yang dicocokkan otomatis dengan lowongan: <strong>{{ $selectedLowongan->judul }}</strong>.
            @endif
        </span>
        <a href="{{ route('perusahaan.talent-pool', ['mode' => 'manual']) }}" class="font-semibold text-brand-700 hover:underline">Tampilkan Semua Tanpa Sortir Lowongan</a>
    </div>
@endif

@if($alumnis->isEmpty())
    <div class="card text-center py-10 text-sm text-slate-500">
        Belum ada kandidat alumni yang sesuai dengan kata kunci / kualifikasi tersebut. Coba kurangi atau sederhanakan kata kunci kualifikasi Anda.
    </div>
@else
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($alumnis as $a)
            @php
                $score = (int) ($a->match_score ?? 0);
                $scoreBadge = $score >= 70 ? 'badge-green' : ($score >= 45 ? 'badge-blue' : 'badge-slate');
            @endphp
            <div class="card space-y-2.5 flex flex-col justify-between">
                <div class="space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">{{ $a->user->name ?? '-' }}</h2>
                            <div class="text-xs text-slate-500">
                                {{ $a->jurusan->nama ?? '-' }} &middot; Lulus {{ $a->tahun_lulus }}
                                @if($a->kabupaten_kota) &middot; {{ $a->kabupaten_kota }} @endif
                            </div>
                        </div>
                        <div class="flex flex-col items-end gap-1 shrink-0">
                            <span class="badge {{ $scoreBadge }} font-bold">{{ $score }}% Cocok</span>
                            <span class="text-[11px] text-slate-500">{{ $a->status_label }}</span>
                        </div>
                    </div>

                    @if(!empty($a->match_reasons))
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($a->match_reasons as $reason)
                                <span class="px-2 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-medium">
                                    &#10003; {{ $reason }}
                                </span>
                            @endforeach
                        </div>
                    @endif

                    @if($a->keahlian_text)
                        <div class="text-xs text-slate-700"><span class="font-semibold">Keahlian:</span> {{ $a->keahlian_text }}</div>
                    @endif
                    @if(!empty($a->pengalaman) && is_array($a->pengalaman))
                        <div class="text-xs text-slate-600"><span class="font-semibold">Pengalaman:</span> {{ \Illuminate\Support\Str::limit(implode('; ', $a->pengalaman), 120) }}</div>
                    @endif

                    <div class="text-xs text-slate-500 pt-2 border-t border-slate-100 flex flex-wrap gap-x-4 gap-y-1">
                        <span><i class="far fa-envelope mr-1"></i>{{ $a->user->email ?? '-' }}</span>
                        @if($a->user?->phone)<span><i class="fas fa-phone mr-1"></i>{{ $a->user->phone }}</span>@endif
                        <span><i class="fas fa-certificate mr-1"></i>{{ $a->sertifikats->count() }} sertifikat</span>
                        @if($a->portofolio_path)
                            <span class="text-indigo-700 font-semibold"><i class="fas fa-folder-open mr-1"></i>Portofolio PDF</span>
                        @endif
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex gap-2">
                        <a href="{{ route('perusahaan.talent-pool.cv', $a) }}" class="btn-secondary py-1.5 px-3 text-xs"><i class="fas fa-file-alt"></i><span>Lihat CV &amp; Sertifikat</span></a>
                        <a href="{{ route('perusahaan.talent-pool.cv.download', $a) }}" class="btn-secondary py-1.5 px-3 text-xs"><i class="fas fa-file-pdf"></i><span>PDF</span></a>
                    </div>
                    <details class="w-full mt-1">
                        <summary class="cursor-pointer font-semibold text-brand-600 hover:underline"><i class="fas fa-paper-plane mr-1"></i>Undang Melamar / Panggilan Interview</summary>
                        <form method="POST" action="{{ route('perusahaan.talent-pool.invite', $a) }}" class="mt-2 space-y-2">
                            @csrf
                            @if(($activeLowongans ?? collect())->isNotEmpty())
                                <select name="lowongan_id" class="input py-1.5 text-xs w-full">
                                    <option value="">-- Tawaran Langsung (Tanpa Lowongan Terbuka) --</option>
                                    @foreach($activeLowongans as $al)
                                        <option value="{{ $al->id }}" @selected(request('lowongan_id') == $al->id)>Lowongan: {{ $al->judul }}</option>
                                    @endforeach
                                </select>
                            @endif
                            <div class="flex flex-wrap gap-1.5">
                                <input name="posisi_tawaran" class="input py-1 text-xs flex-1 min-w-[140px]" placeholder="Nama posisi (jika tanpa lowongan)">
                                <input name="pesan" class="input py-1 text-xs flex-1 min-w-[150px]" placeholder="Pesan / jadwal interview...">
                                <button type="submit" class="btn-primary py-1 px-3 text-xs">Kirim</button>
                            </div>
                        </form>
                    </details>
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt-5">{{ $alumnis->links() }}</div>
@endif
@endsection
