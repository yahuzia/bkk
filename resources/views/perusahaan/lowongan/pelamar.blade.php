@extends('layouts.app')

@section('title', 'Pelamar - '.$lowongan->judul)

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Pelamar: {{ $lowongan->judul }}</h1>
        <p class="text-sm text-slate-600">Tinjau CV, sertifikat kompetensi, ubah status serentak (aksi massal), atau ekspor daftar pelamar.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('perusahaan.talent-pool', ['lowongan_id' => $lowongan->id]) }}" class="btn-primary text-xs"><i class="fas fa-magic"></i><span>Kandidat Cocok (Talent Pool)</span></a>
        <a href="{{ route('perusahaan.lowongan.pelamar.export', $lowongan) }}" class="btn-secondary text-xs"><i class="fas fa-file-csv"></i><span>Ekspor CSV</span></a>
        <a href="{{ route('perusahaan.lowongan.pelamar.export', [$lowongan, 'format' => 'xls']) }}" class="btn-secondary text-xs"><i class="fas fa-file-excel"></i><span>Ekspor Excel</span></a>
        <a href="{{ route('perusahaan.lowongan.index') }}" class="btn-secondary text-xs">Kembali</a>
    </div>
</div>

@if($lowongan->recommendations->isNotEmpty())
<div class="card mb-6 border-brand-200 bg-brand-50/30">
    <h2 class="text-sm font-bold text-brand-800 mb-2"><i class="fas fa-star mr-1.5"></i>Rekomendasi Kandidat dari BKK</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
        @foreach($lowongan->recommendations as $rec)
            <div class="bg-white border border-slate-200 rounded-lg p-3">
                <div class="font-bold text-slate-900">{{ $rec->alumni->user->name ?? '-' }}</div>
                <div class="text-slate-500">{{ $rec->alumni->jurusan->nama ?? '-' }} &middot; {{ $rec->alumni?->is_siswa_kelas_12 ? 'Siswa Kelas 12 (Est. Lulus '.($rec->alumni->tahun_lulus ?? '-').')' : 'Lulus '.($rec->alumni->tahun_lulus ?? '-') }}</div>
                @if($rec->catatan)<div class="text-slate-600 mt-1">Catatan BKK: {{ $rec->catatan }}</div>@endif
            </div>
        @endforeach
    </div>
</div>
@endif

<div class="card mb-4">
    <form method="GET" class="space-y-3 mb-3">
        <div class="grid grid-cols-1 md:grid-cols-5 gap-3">
            <input class="input md:col-span-2 text-xs" name="q" value="{{ request('q') }}" placeholder="Cari nama, email, telepon, atau catatan...">
            <select class="input text-xs" name="status">
                <option value="">Semua status ({{ ($stageCounts ?? collect())->sum() }})</option>
                @foreach(['dikirim' => 'Dikirim', 'seleksi_berkas' => 'Seleksi Berkas', 'tes' => 'Tes', 'wawancara' => 'Wawancara', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'] as $v => $l)
                    <option value="{{ $v }}" {{ request('status') === $v ? 'selected' : '' }}>{{ $l }} ({{ ($stageCounts ?? collect())->get($v, 0) }})</option>
                @endforeach
            </select>
            <select class="input text-xs" name="jurusan_id">
                <option value="">Semua jurusan</option>
                @foreach(($jurusans ?? collect()) as $j)
                    <option value="{{ $j->id }}" {{ (string) request('jurusan_id') === (string) $j->id ? 'selected' : '' }}>{{ $j->nama }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <button type="submit" class="btn-primary text-xs flex-1">Filter</button>
                @if(request()->hasAny(['q', 'status', 'jurusan_id', 'sort', 'hanya_cocok']))
                    <a href="{{ route('perusahaan.lowongan.pelamar', $lowongan) }}" class="btn-secondary text-xs">Reset</a>
                @endif
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-3 text-xs pt-2 border-t border-slate-100">
            <label class="inline-flex items-center gap-2 text-slate-600 font-medium">
                <span>Urutkan:</span>
                <select class="input py-1 px-2.5 text-xs w-auto" name="sort" onchange="this.form.submit()">
                    <option value="cocok" {{ ($sort ?? 'cocok') !== 'terbaru' ? 'selected' : '' }}>Paling Cocok (% Tertinggi)</option>
                    <option value="terbaru" {{ ($sort ?? 'cocok') === 'terbaru' ? 'selected' : '' }}>Terbaru Melamar</option>
                </select>
            </label>
            <label class="inline-flex items-center gap-2 text-slate-700 font-medium cursor-pointer">
                <input type="checkbox" name="hanya_cocok" value="1" class="rounded border-slate-300" {{ !empty($onlyPotential) ? 'checked' : '' }} onchange="this.form.submit()">
                <span>Kandidat Potensial (&ge; 65% Cocok · {{ $potentialCount ?? 0 }})</span>
            </label>
        </div>
    </form>

    @if(($lamarans ?? $lowongan->lamarans)->isNotEmpty())
        <form id="bulkForm" method="POST" action="{{ route('perusahaan.lowongan.pelamar.bulk', $lowongan) }}" class="flex flex-wrap items-center gap-2.5 pt-3 border-t border-slate-100 text-xs">
            @csrf
            <span class="font-bold text-slate-700">Aksi Massal (<span id="selectedCount">0</span> dipilih):</span>
            <select name="status" class="input py-1.5 w-40 text-xs" required>
                @foreach(['dikirim' => 'Dikirim', 'seleksi_berkas' => 'Seleksi Berkas', 'tes' => 'Tes', 'wawancara' => 'Wawancara', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'] as $v => $l)
                    <option value="{{ $v }}">{{ $l }}</option>
                @endforeach
            </select>
            <input type="datetime-local" name="dijadwalkan_wawancara" class="input py-1.5 w-44 text-xs" title="Jadwal tes / wawancara massal (opsional)">
            <input name="catatan" class="input py-1.5 w-52 text-xs" placeholder="Catatan / lokasi massal (opsional)">
            <button type="submit" class="btn-primary py-1.5 px-3 text-xs">Terapkan ke Terpilih</button>
        </form>
    @endif
</div>

<div class="card">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                    <th class="py-2.5 pr-2"><input type="checkbox" id="checkAll" class="rounded border-slate-300"></th>
                    <th class="py-2.5 pr-3">Pelamar</th>
                    <th class="py-2.5 pr-3">Jurusan / Lulus</th>
                    <th class="py-2.5 pr-3">Dokumen &amp; CV</th>
                    <th class="py-2.5 pr-3">Status</th>
                    <th class="py-2.5">Proses Seleksi &amp; Jadwal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse(($lamarans ?? $lowongan->lamarans) as $lam)
                <tr class="align-top">
                    <td class="py-3 pr-2"><input type="checkbox" form="bulkForm" name="lamaran_ids[]" value="{{ $lam->id }}" class="row-check rounded border-slate-300"></td>
                    <td class="py-3 pr-3">
                        <div class="font-semibold text-slate-900">{{ $lam->alumni->user->name ?? '-' }}</div>
                        <div class="text-xs text-slate-500">{{ $lam->alumni->user->email ?? '' }}</div>
                        <div class="text-xs text-slate-500">{{ $lam->alumni->user->phone ?? '' }}</div>
                        @if(isset($lam->match_score))
                            @php
                                $pelamarBadge = $lam->match_score >= 70
                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                    : ($lam->match_score >= 45
                                        ? 'bg-brand-50 text-brand-700 border-brand-200'
                                        : 'bg-slate-100 text-slate-600 border-slate-200');
                            @endphp
                            <div class="mt-1.5 flex flex-wrap items-center gap-1">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold border {{ $pelamarBadge }}">
                                    <i class="fas fa-bolt text-[10px]"></i>
                                    <span>{{ $lam->match_score }}% Cocok</span>
                                </span>
                                @foreach(array_slice($lam->match_reasons ?? [], 0, 2) as $mReason)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-medium text-slate-700">{{ $mReason }}</span>
                                @endforeach
                            </div>
                        @endif
                    </td>
                    <td class="py-3 pr-3 text-slate-700">
                        <div>{{ $lam->alumni->jurusan->nama ?? '-' }}</div>
                        <div class="text-xs text-slate-500">{{ $lam->alumni?->is_siswa_kelas_12 ? 'Siswa Kelas 12 (Est. Lulus '.($lam->alumni->tahun_lulus ?? '-').')' : 'Lulus '.($lam->alumni->tahun_lulus ?? '-') }}</div>
                    </td>
                    <td class="py-3 pr-3 space-y-1.5">
                        <a href="{{ route('perusahaan.lamaran.cv', $lam) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:underline">
                            <i class="fas fa-file-alt"></i><span>Lihat CV &amp; Sertifikat ({{ $lam->alumni->sertifikats->count() }}{{ $lam->alumni?->portofolio_path ? ' + Portofolio' : '' }})</span>
                        </a>
                        @if($lam->status === 'diterima')
                            @php
                                $docTotal = $lam->documents->count();
                                $docDone = $lam->documents->where('status', 'disetujui')->count();
                                $docNeedReview = $lam->documents->where('status', 'diunggah')->count();
                            @endphp
                            <div>
                                <a href="{{ route('perusahaan.lamaran.cv', $lam) }}#berkas-pendukung" class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:underline">
                                    <i class="fas fa-folder-plus"></i>
                                    <span>{{ $docTotal > 0 ? "Berkas Onboarding ({$docDone}/{$docTotal})" : 'Minta Berkas Pendukung' }}</span>
                                </a>
                                @if($docNeedReview > 0)
                                    <span class="badge badge-amber ml-1">{{ $docNeedReview }} perlu cek</span>
                                @endif
                            </div>
                        @endif
                    </td>
                    <td class="py-3 pr-3">
                        <span class="badge badge-blue">{{ $lam->status_label }}</span>
                        @if($lam->dijadwalkan_wawancara)
                            <div class="text-[11px] text-amber-700 mt-1">{{ $lam->jadwal_label }}: {{ $lam->dijadwalkan_wawancara->format('d/m/Y H:i') }}</div>
                        @endif
                        @if($lam->catatan)
                            <div class="text-[11px] text-slate-500 mt-0.5 max-w-[180px] break-words">{{ $lam->catatan }}</div>
                        @endif
                    </td>
                    <td class="py-3">
                        <form method="POST" action="{{ route('perusahaan.lamaran.status', $lam) }}" class="space-y-2 max-w-xs">
                            @csrf @method('PATCH')
                            <div class="flex gap-2">
                                <select name="status" class="input py-1.5 text-xs">
                                    @foreach(['dikirim' => 'Dikirim', 'seleksi_berkas' => 'Seleksi Berkas', 'tes' => 'Tes', 'wawancara' => 'Wawancara', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'] as $v => $l)
                                        <option value="{{ $v }}" {{ $lam->status == $v ? 'selected' : '' }}>{{ $l }}</option>
                                    @endforeach
                                </select>
                                <button class="btn-primary py-1.5 px-3 text-xs shrink-0" type="submit">Simpan</button>
                            </div>
                            <input type="datetime-local" name="dijadwalkan_wawancara" value="{{ optional($lam->dijadwalkan_wawancara)->format('Y-m-d\TH:i') }}" class="input py-1 text-xs" title="Jadwal tes / wawancara (opsional)">
                            <input type="text" name="catatan" value="{{ $lam->catatan }}" placeholder="Catatan / lokasi tes atau wawancara..." class="input py-1 text-xs">
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-slate-500">Belum ada pelamar untuk lowongan ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const all = document.getElementById('checkAll');
    const checks = () => Array.from(document.querySelectorAll('.row-check'));
    const updateCount = () => {
        const el = document.getElementById('selectedCount');
        if (el) el.textContent = checks().filter(c => c.checked).length;
    };
    if (all) {
        all.addEventListener('change', () => { checks().forEach(c => c.checked = all.checked); updateCount(); });
    }
    document.addEventListener('change', (e) => { if (e.target.classList?.contains('row-check')) updateCount(); });
})();
</script>
@endpush
