@php
    $logoSekolah = config('school.logo_path');
    $logoBkk = config('school.bkk_logo_path');
@endphp

<div class="bg-white border border-slate-300 rounded-xl p-6 sm:p-10 text-slate-900 shadow-sm print:border-0 print:shadow-none print:p-0" style="font-family: Georgia, 'Times New Roman', serif; font-size: 13px; line-height: 1.65;">
    <div class="flex items-center justify-between gap-4 border-b-4 border-double border-slate-900 pb-4 mb-6">
        <div class="w-16 shrink-0">
            @if($logoSekolah)
                <img src="{{ route('media.show', $logoSekolah) }}" alt="Logo Sekolah" class="w-14 h-14 object-contain">
            @endif
        </div>
        <div class="text-center flex-1 font-sans">
            <div class="text-base sm:text-lg font-extrabold uppercase tracking-wide text-slate-950">{{ config('school.name') }}</div>
            <div class="text-xs sm:text-sm font-bold uppercase text-slate-800">
                {{ ($mou['jenis'] ?? 'bkk') === 'pkl' ? 'Unit Hubungan Industri & Praktik Kerja Lapangan (PKL)' : (($mou['jenis'] ?? 'bkk') === 'lpk' ? config('school.short_name').' • Kerja Sama Penyaluran Luar Negeri (LPK)' : config('school.short_name').' (Bursa Kerja Khusus)') }}
            </div>
            <div class="text-xs text-slate-600 mt-0.5">{{ config('school.address') }}</div>
            <div class="text-[11px] text-slate-500">
                Telp: {{ config('school.phone') }} &bull; Email: {{ ($mou['jenis'] ?? 'bkk') === 'pkl' ? config('school.email') : (config('school.bkk_email') ?: config('school.email')) }}
            </div>
        </div>
        <div class="w-16 shrink-0 flex justify-end">
            @if($logoBkk)
                <img src="{{ route('media.show', $logoBkk) }}" alt="Logo BKK" class="w-14 h-14 object-contain">
            @endif
        </div>
    </div>

    @include('admin.mou.articles', ['mou' => $mou])
</div>
