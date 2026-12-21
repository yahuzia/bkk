@extends('layouts.app')

@section('title', 'Job Fair & Antrean Stan')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Job Fair &amp; Antrean Stan Perusahaan</h1>
        <p class="text-sm text-slate-600">Kelola keikutsertaan stan {{ $perusahaan->nama_perusahaan }}, lihat pelamar stan, tampilkan QR stan, dan panggil antrean Walk-In Interview.</p>
    </div>
    <a href="{{ route('jobfair.publik') }}" class="btn-secondary"><i class="fas fa-calendar-alt"></i><span>Agenda Publik</span></a>
</div>

@if($openEvents->isNotEmpty() && $perusahaan->status_verifikasi === 'disetujui' && auth()->user()->isPerusahaanAdmin())
<div class="card mb-6 border-brand-200 bg-brand-50/40">
    <h2 class="text-sm font-bold text-slate-900 mb-3">Event Job Fair Sedang Dibuka ({{ $openEvents->count() }})</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        @foreach($openEvents as $ev)
            <div class="bg-white border border-slate-200 rounded-xl p-3.5 space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="font-semibold text-slate-900 text-sm">{{ $ev->nama }}</div>
                        <div class="text-xs text-slate-500">{{ $ev->tanggal_mulai->format('d/m/Y H:i') }} &middot; {{ $ev->lokasi ?? '-' }}</div>
                    </div>
                    <div class="flex flex-wrap justify-end gap-1 shrink-0">
                        @if($ev->terbuka_untuk_umum)
                            <span class="badge badge-blue text-[10px]">Terbuka untuk Umum</span>
                        @endif
                        @if($ev->isRestrictedToSpecificCohort())
                            <span class="badge badge-amber text-[10px]">{{ $ev->target_angkatan_label }}</span>
                        @endif
                    </div>
                </div>
                <details>
                    <summary class="cursor-pointer btn-primary text-xs inline-flex py-1.5 px-3"><i class="fas fa-store"></i><span>Daftarkan Stan Sekarang</span></summary>
                    <form method="POST" action="{{ route('perusahaan.jobfair.register', $ev) }}" class="mt-2.5 space-y-2.5 bg-slate-50 border border-slate-200 rounded-xl p-3">
                        @csrf
                        <div>
                            <label class="label text-xs">Posisi yang Dibuka *</label>
                            <input class="input text-xs" name="posisi_dibuka" placeholder="Contoh: Operator, Teknisi, Admin" required>
                        </div>
                        <div>
                            <label class="label text-xs">Kebutuhan Stan / Meja</label>
                            <input id="kebutuhan_stan_{{ $ev->id }}" class="input text-xs" name="kebutuhan_stan" placeholder="Contoh: 1 meja, 2 kursi, stop kontak">
                            <div class="flex flex-wrap gap-1 mt-1.5">
                                @foreach(['1 meja, 2 kursi', '2 meja, 4 kursi', 'Stop kontak / roll kabel', 'Taplak meja', 'Papan nama stan'] as $preset)
                                    <button type="button"
                                            onclick="addStanNeed('kebutuhan_stan_{{ $ev->id }}', @js($preset))"
                                            class="px-2 py-0.5 rounded-md bg-white border border-slate-200 hover:border-brand-400 hover:text-brand-700 text-[10px] font-medium text-slate-600">
                                        + {{ $preset }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                        <label class="flex items-start gap-2 text-xs text-slate-700 cursor-pointer">
                            <input type="checkbox" name="butuh_ruang_interview" value="1" class="mt-0.5 rounded border-slate-300 text-brand-600">
                            <span><strong>Adakan Walk-In Interview</strong> (minta ruang wawancara BKK)</span>
                        </label>
                        <button type="submit" class="btn-primary text-xs py-1.5 px-3">Kirim Pendaftaran Stan</button>
                    </form>
                </details>
            </div>
        @endforeach
    </div>
</div>
<script>
function addStanNeed(inputId, text) {
    const el = document.getElementById(inputId);
    if (!el) return;
    const parts = el.value.split(',').map(s => s.trim()).filter(Boolean);
    const items = text.split(',').map(s => s.trim()).filter(Boolean);
    items.forEach(item => {
        if (!parts.some(p => p.toLowerCase() === item.toLowerCase())) {
            parts.push(item);
        }
    });
    el.value = parts.join(', ');
}
</script>
@endif

<div class="card">
    <h2 class="text-base font-bold text-slate-900 mb-3">Keikutsertaan Job Fair Anda ({{ $registrations->count() }})</h2>
    @if($registrations->isEmpty())
        <div class="text-center py-8 text-sm text-slate-500">
            @if(auth()->user()->isPerusahaanAdmin() && $openEvents->isNotEmpty())
                Perusahaan Anda belum terdaftar di event job fair. Gunakan kotak <strong>Event Job Fair Sedang Dibuka</strong> di atas untuk mendaftarkan stan.
            @elseif(auth()->user()->isPerusahaanAdmin())
                Perusahaan Anda belum terdaftar di event job fair mana pun saat ini.
            @else
                Perusahaan Anda belum terdaftar di event job fair. Hubungi Admin/Owner perusahaan untuk mendaftarkan stan.
            @endif
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                        <th class="py-2.5 pr-3">Event</th>
                        <th class="py-2.5 pr-3">Tenant &amp; Ruang Interview</th>
                        <th class="py-2.5 pr-3">Pre-Apply / Antrean</th>
                        <th class="py-2.5 pr-3">Status</th>
                        <th class="py-2.5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($registrations as $reg)
                        <tr>
                            <td class="py-3 pr-3">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-semibold text-slate-900">{{ $reg->jobFair->nama ?? '-' }}</span>
                                    @if($reg->jobFair?->isRestrictedToSpecificCohort())
                                        <span class="badge badge-amber text-[10px]">{{ $reg->jobFair->target_angkatan_label }}</span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-500">{{ optional($reg->jobFair->tanggal_mulai)->format('d/m/Y H:i') }} &middot; Posisi: {{ $reg->posisi_dibuka }}</div>
                            </td>
                            <td class="py-3 pr-3 text-xs space-y-1">
                                <div>Tenant: <span class="font-bold text-brand-700">{{ $reg->booth_kode ?: 'Menunggu BKK' }}</span></div>
                                @if($reg->butuh_ruang_interview)
                                    <div>Walk-In: <span class="font-bold text-emerald-700">{{ $reg->ruang_interview ?: 'Menunggu BKK' }}</span></div>
                                @endif
                            </td>
                            <td class="py-3 pr-3 tabular-nums text-xs">
                                <span class="font-bold text-slate-900">{{ $reg->applications_count }}</span> CV &middot;
                                <span class="text-emerald-700 font-semibold">{{ $reg->queue_count }} aktif antre</span>
                            </td>
                            <td class="py-3 pr-3">
                                <span class="badge {{ $reg->status === 'disetujui' ? 'badge-green' : ($reg->status === 'batal' ? 'badge-red' : 'badge-amber') }}">{{ ucfirst($reg->status) }}</span>
                            </td>
                            <td class="py-3">
                                <a href="{{ route('perusahaan.jobfair.stan', $reg->jobFair) }}" class="btn-primary py-1.5 px-3 text-xs">
                                    <i class="fas fa-list-ol"></i><span>Kelola Stan &amp; Antrean</span>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
