@php
    $fullName = $alumni->user->name ?? 'Alumni';
    $parts = preg_split('/\s+/', trim($fullName));
    $initials = strtoupper(
        count($parts) >= 2
            ? mb_substr($parts[0], 0, 1).mb_substr($parts[1], 0, 1)
            : mb_substr($fullName, 0, 2)
    );
    $certs = $selectedSertifikats ?? $alumni->sertifikats;
    $skills = is_array($alumni->keahlian)
        ? array_values(array_filter(array_map('trim', $alumni->keahlian)))
        : array_values(array_filter(array_map('trim', explode(',', (string) ($alumni->keahlian_text ?? '')))));
    $cvLogo = config('school.bkk_logo_path') ?: config('school.logo_path');
    $cvTemplate = $template ?? 'profesional';
    $experiences = collect(is_array($alumni->pengalaman) ? $alumni->pengalaman : [])
        ->map(fn ($item) => is_array($item) ? implode(' - ', array_filter(array_map(fn ($v) => is_scalar($v) ? trim((string) $v) : '', $item))) : trim((string) $item))
        ->filter()
        ->values();
    $isKelas12 = (bool) ($alumni->is_siswa_kelas_12 ?? false);
    $cohortSubtitle = $isKelas12
        ? 'Siswa Aktif Kelas XII (Est. Lulus ' . ($alumni->tahun_lulus ?? '-') . ')'
        : 'Angkatan Lulus ' . ($alumni->tahun_lulus ?? '-');
    $eduRightLabel = $isKelas12
        ? 'Siswa Kelas XII (Est. ' . ($alumni->tahun_lulus ?? '-') . ')'
        : 'Lulus ' . ($alumni->tahun_lulus ?? '-');
@endphp

@if($cvTemplate === 'deskriptif')
{{-- ==================== TEMPLATE 2: DESKRIPTIF / ATS FORMAL (1 KOLOM) ==================== --}}
<div class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-9 space-y-6 text-slate-900">
    <div class="border-b-2 border-slate-900 pb-4 flex flex-col sm:flex-row sm:items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight uppercase text-slate-950">{{ $fullName }}</h1>
            <p class="text-sm font-semibold text-slate-700 mt-1">{{ $alumni->jurusan->nama ?? ($isKelas12 ? 'Siswa SMK' : 'Lulusan SMK') }} &bull; {{ $cohortSubtitle }}</p>
            <p class="text-xs sm:text-sm text-slate-600 mt-2">
                Email: {{ $alumni->user->email ?? '-' }}
                @if($alumni->user->phone) &nbsp;|&nbsp; Telepon/WA: {{ $alumni->user->phone }} @endif
                @if($alumni->alamat) &nbsp;|&nbsp; Alamat: {{ $alumni->alamat }} @endif
            </p>
        </div>
        @if($cvLogo)
            <div class="flex items-center gap-2 shrink-0 text-right">
                <img src="{{ route('media.show', $cvLogo) }}" alt="Logo" class="w-11 h-11 rounded-lg border border-slate-200 object-contain p-0.5 bg-white">
            </div>
        @endif
    </div>

    <div>
        <h3 class="text-xs font-extrabold uppercase tracking-widest text-slate-900 border-b border-slate-300 pb-1 mb-2">Ringkasan Profil</h3>
        <p class="text-sm text-slate-700 leading-relaxed">
            @if($isKelas12)
                Saya adalah siswa aktif tingkat akhir (Kelas XII) {{ config('school.name') }} pada Program Keahlian <strong>{{ $alumni->jurusan->nama ?? '-' }}</strong>
                (perkiraan lulus <strong>{{ $alumni->tahun_lulus ?? '-' }}</strong>) yang memiliki kesiapan kerja, kedisiplinan, serta kompetensi teknis sesuai bidang keahlian untuk mengikuti rekrutmen kerja maupun magang industri.
            @else
                Saya adalah lulusan {{ config('school.name') }} pada Program Keahlian <strong>{{ $alumni->jurusan->nama ?? '-' }}</strong>
                tahun lulus <strong>{{ $alumni->tahun_lulus ?? '-' }}</strong>. Saat ini berstatus <strong>{{ $alumni->status_label }}</strong>
                dan memiliki kesiapan kerja, kedisiplinan, serta kompetensi teknis sesuai bidang keahlian untuk berkontribusi di perusahaan.
            @endif
        </p>
    </div>

    <div>
        <h3 class="text-xs font-extrabold uppercase tracking-widest text-slate-900 border-b border-slate-300 pb-1 mb-2">Riwayat Pendidikan</h3>
        <div class="text-sm space-y-2">
            <div class="flex flex-col sm:flex-row sm:justify-between">
                <div>
                    <div class="font-bold text-slate-900">{{ config('school.name') }}</div>
                    <div class="text-slate-700">Program Keahlian: {{ $alumni->jurusan->nama ?? '-' }} (NIS / NISN: {{ $alumni->nis ?? '-' }} / {{ $alumni->nisn ?? '-' }})</div>
                </div>
                <div class="text-xs font-semibold text-slate-500 sm:text-right">{{ $eduRightLabel }}</div>
            </div>
            @if($alumni->nama_pt)
                <div class="flex flex-col sm:flex-row sm:justify-between pt-1">
                    <div>
                        <div class="font-bold text-slate-900">{{ $alumni->nama_pt }}</div>
                        <div class="text-slate-700">Program Studi: {{ $alumni->jurusan_pt ?? '-' }}</div>
                    </div>
                    @if($alumni->tahun_mulai_kuliah)
                        <div class="text-xs font-semibold text-slate-500 sm:text-right">Masuk {{ $alumni->tahun_mulai_kuliah }}</div>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <div>
        <h3 class="text-xs font-extrabold uppercase tracking-widest text-slate-900 border-b border-slate-300 pb-1 mb-2">Pengalaman Kerja, Magang &amp; Organisasi</h3>
        <ul class="list-disc pl-5 text-sm text-slate-700 space-y-1.5 leading-relaxed">
            @if($alumni->nama_perusahaan || $alumni->pekerjaan)
                <li>
                    <strong>{{ $alumni->posisi ?: ($alumni->pekerjaan ?: 'Karyawan / Praktisi') }}</strong> di <strong>{{ $alumni->nama_perusahaan ?: $alumni->status_label }}</strong>
                    @if($alumni->tanggal_mulai_kerja) (Mulai {{ $alumni->tanggal_mulai_kerja->format('F Y') }}) @endif
                </li>
            @endif
            @if($experiences->isNotEmpty())
                @foreach($experiences as $exp)
                    <li>{{ $exp }}</li>
                @endforeach
            @elseif(!$alumni->nama_perusahaan && !$alumni->pekerjaan)
                <li>{{ $isKelas12 ? 'Siswa aktif tingkat akhir siap kerja/magang dengan bekal praktik kejuruan di bengkel/laboratorium sekolah dan siap mengikuti orientasi kerja industri.' : 'Lulusan baru siap kerja dengan bekal praktik kejuruan di bengkel/laboratorium sekolah dan siap mengikuti masa orientasi kerja industri.' }}</li>
            @endif
        </ul>
    </div>

    <div>
        <h3 class="text-xs font-extrabold uppercase tracking-widest text-slate-900 border-b border-slate-300 pb-1 mb-2">Keahlian &amp; Kompetensi</h3>
        <p class="text-sm text-slate-700 leading-relaxed">
            {{ count($skills) ? implode(' • ', $skills) : '-' }}
        </p>
    </div>

    <div>
        <h3 class="text-xs font-extrabold uppercase tracking-widest text-slate-900 border-b border-slate-300 pb-1 mb-2">Data Pribadi Tambahan</h3>
        <p class="text-sm text-slate-700">
            Tempat/Tanggal Lahir: {{ $alumni->tempat_lahir ?? '-' }}{{ $alumni->tanggal_lahir ? ', '.$alumni->tanggal_lahir->format('d/m/Y') : '' }}
            &nbsp;&bull;&nbsp; Jenis Kelamin: {{ $alumni->jenis_kelamin_label }}
        </p>
    </div>

    <div>
        <h3 class="text-xs font-extrabold uppercase tracking-widest text-slate-900 border-b border-slate-300 pb-1 mb-2">Sertifikat &amp; Pelatihan ({{ $certs->count() }})</h3>
        @if($certs->isEmpty())
            <p class="text-sm text-slate-500">Belum ada sertifikat yang dilampirkan.</p>
        @else
            <ul class="list-disc pl-5 text-sm text-slate-700 space-y-1">
                @foreach($certs as $s)
                    <li>
                        <strong>{{ $s->nama }}</strong> &mdash; {{ $s->penerbit ?? '-' }}@if($s->tahun) ({{ $s->tahun }})@endif @if($s->nomor) [No: {{ $s->nomor }}]@endif
                        <a href="{{ route('sertifikat.preview', $s) }}" target="_blank" class="text-xs font-semibold text-brand-600 hover:underline ml-2 no-print">[Lihat Berkas]</a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>

@else
{{-- ==================== TEMPLATE 1: PROFESIONAL EKSEKUTIF (2 KOLOM) ==================== --}}
<div class="rounded-2xl overflow-hidden border border-slate-200 bg-white print:border-slate-300" style="-webkit-print-color-adjust: exact; print-color-adjust: exact;">
    {{-- Header Eksekutif CV --}}
    <div class="bg-slate-900 text-white p-6 sm:p-7 border-b-4 border-brand-600">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-xl bg-brand-600 text-white font-black text-xl flex items-center justify-center shrink-0">
                {{ $initials }}
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold uppercase tracking-wide text-white">{{ $fullName }}</h1>
                <p class="text-sm font-semibold text-sky-300 mt-0.5">{{ $alumni->jurusan->nama ?? ($isKelas12 ? 'Siswa SMK' : 'Lulusan SMK') }} &middot; {{ $cohortSubtitle }}</p>
                <div class="text-xs text-slate-300 mt-2 flex flex-wrap gap-x-4 gap-y-1">
                    <span><i class="far fa-envelope mr-1 text-sky-300"></i>{{ $alumni->user->email }}</span>
                    @if($alumni->user->phone)<span><i class="fas fa-phone mr-1 text-sky-300"></i>{{ $alumni->user->phone }}</span>@endif
                    @if($alumni->kabupaten_kota || $alumni->alamat)<span><i class="fas fa-map-marker-alt mr-1 text-sky-300"></i>{{ $alumni->kabupaten_kota ?: $alumni->alamat }}</span>@endif
                </div>
            </div>
        </div>
    </div>

    {{-- Isi 2 Kolom Profesional --}}
    <div class="grid grid-cols-1 md:grid-cols-3 print:grid-cols-3">
        <div class="bg-slate-50 border-b md:border-b-0 md:border-r print:border-r border-slate-200 p-5 sm:p-6 space-y-6">
            <div>
                <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-brand-700 border-b border-slate-200 pb-1.5 mb-3">Data Pribadi</h3>
                <dl class="space-y-2 text-xs">
                    <div><dt class="text-[10px] font-bold uppercase text-slate-400">NIS / NISN</dt><dd class="font-medium text-slate-800">{{ $alumni->nis ?? '-' }} / {{ $alumni->nisn ?? '-' }}</dd></div>
                    <div><dt class="text-[10px] font-bold uppercase text-slate-400">Tempat, Tgl Lahir</dt><dd class="font-medium text-slate-800">{{ $alumni->tempat_lahir ?? '-' }}{{ $alumni->tanggal_lahir ? ', '.$alumni->tanggal_lahir->format('d/m/Y') : '' }}</dd></div>
                    <div><dt class="text-[10px] font-bold uppercase text-slate-400">Jenis Kelamin</dt><dd class="font-medium text-slate-800">{{ $alumni->jenis_kelamin_label }}</dd></div>
                    <div><dt class="text-[10px] font-bold uppercase text-slate-400">Domisili</dt><dd class="font-medium text-slate-800">{{ $alumni->alamat ?: '-' }}</dd></div>
                </dl>
            </div>

            <div>
                <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-brand-700 border-b border-slate-200 pb-1.5 mb-3">Pendidikan</h3>
                <div class="text-xs space-y-2.5">
                    <div>
                        <div class="font-bold text-slate-900">{{ config('school.name') }}</div>
                        <div class="text-slate-600">{{ $alumni->jurusan->nama ?? '-' }}</div>
                        <div class="text-slate-400">{{ $eduRightLabel }}</div>
                    </div>
                    @if($alumni->nama_pt)
                        <div class="pt-2 border-t border-slate-200">
                            <div class="font-bold text-slate-900">{{ $alumni->nama_pt }}</div>
                            <div class="text-slate-600">{{ $alumni->jurusan_pt ?? 'Program Studi' }}</div>
                            @if($alumni->tahun_mulai_kuliah)<div class="text-slate-400">Masuk {{ $alumni->tahun_mulai_kuliah }}</div>@endif
                        </div>
                    @endif
                </div>
            </div>

            <div>
                <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-brand-700 border-b border-slate-200 pb-1.5 mb-3">Keahlian</h3>
                @if(count($skills))
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($skills as $skill)
                            <span class="badge badge-blue">{{ $skill }}</span>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-500">-</p>
                @endif
            </div>
        </div>

        <div class="md:col-span-2 print:col-span-2 p-5 sm:p-6 space-y-6">
            <div>
                <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-brand-700 border-b border-slate-200 pb-1.5 mb-2.5">Ringkasan Profil</h3>
                <p class="text-sm text-slate-700 leading-relaxed">
                    @if($isKelas12)
                        Siswa aktif Kelas XII {{ config('school.name') }} program keahlian <strong>{{ $alumni->jurusan->nama ?? '-' }}</strong>
                        (perkiraan lulus <strong>{{ $alumni->tahun_lulus ?? '-' }}</strong>) dengan bekal praktik kejuruan dan kesiapan kerja profesional.
                    @else
                        Lulusan {{ config('school.name') }} program keahlian <strong>{{ $alumni->jurusan->nama ?? '-' }}</strong>
                        angkatan <strong>{{ $alumni->tahun_lulus ?? '-' }}</strong> dengan kesiapan kerja profesional.
                        Status karier saat ini: <strong>{{ $alumni->status_label }}</strong>.
                    @endif
                </p>
            </div>

            <div>
                <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-brand-700 border-b border-slate-200 pb-1.5 mb-3">Pengalaman Kerja, Magang &amp; Aktivitas</h3>
                <div class="space-y-3">
                    @if($alumni->nama_perusahaan || $alumni->pekerjaan)
                        <div class="border-l-4 border-brand-600 pl-3 py-0.5">
                            <div class="text-sm font-bold text-slate-900">{{ $alumni->posisi ?: ($alumni->pekerjaan ?: 'Praktisi / Karyawan') }}</div>
                            <div class="text-xs text-slate-500">{{ $alumni->nama_perusahaan ?: $alumni->status_label }}@if($alumni->tanggal_mulai_kerja) &middot; Mulai {{ $alumni->tanggal_mulai_kerja->format('m/Y') }}@endif</div>
                        </div>
                    @endif
                    @if($experiences->isNotEmpty())
                        @foreach($experiences as $exp)
                            <div class="border-l-4 border-slate-300 pl-3 py-0.5 text-sm text-slate-700">
                                {{ $exp }}
                            </div>
                        @endforeach
                    @elseif(!$alumni->nama_perusahaan && !$alumni->pekerjaan)
                        <p class="text-sm text-slate-500">Siap berkontribusi, disiplin, dan cepat beradaptasi di lingkungan industri.</p>
                    @endif
                </div>
            </div>

            <div>
                <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-brand-700 border-b border-slate-200 pb-1.5 mb-3">Sertifikat &amp; Pelatihan ({{ $certs->count() }})</h3>
                @if($certs->isEmpty())
                    <p class="text-sm text-slate-500">Belum ada sertifikat yang dilampirkan.</p>
                @else
                    <div class="space-y-2">
                        @foreach($certs as $s)
                            <div class="border border-slate-200 bg-slate-50/70 rounded-xl px-4 py-2.5 flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-sm font-semibold text-slate-900">{{ $s->nama }}</div>
                                    <div class="text-xs text-slate-500">
                                        {{ $s->penerbit ?? '-' }}@if($s->tahun) ({{ $s->tahun }})@endif @if($s->nomor) &middot; No: {{ $s->nomor }}@endif
                                    </div>
                                </div>
                                <a href="{{ route('sertifikat.preview', $s) }}" target="_blank" class="text-xs font-semibold text-brand-600 hover:underline no-print shrink-0">Buka Berkas</a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endif

{{-- Bukti Lampiran Sertifikat di Bawah CV (Berlaku untuk Kedua Template) --}}
@if($certs->isNotEmpty())
<div class="mt-6 space-y-5">
    <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-500" style="break-after: avoid; page-break-after: avoid;">Bukti Lampiran Sertifikat ({{ $certs->count() }})</h4>
    @foreach($certs as $s)
        <div class="border border-slate-200 rounded-2xl p-4 sm:p-5 bg-white" style="break-inside: avoid; page-break-before: auto;">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3 pb-2 border-b border-slate-100">
                <div>
                    <div class="text-sm font-bold text-slate-900">{{ $s->nama }}</div>
                    <div class="text-xs text-slate-500">{{ $s->penerbit ?? '-' }}@if($s->tahun) &middot; {{ $s->tahun }}@endif @if($s->nomor) &middot; No: {{ $s->nomor }}@endif</div>
                </div>
                <a href="{{ route('sertifikat.preview', $s) }}" target="_blank" class="btn-secondary py-1 px-2.5 text-xs no-print">
                    <i class="fas fa-external-link-alt"></i><span>Buka Penuh</span>
                </a>
            </div>
            @if($s->preview_data_uri)
                <img src="{{ $s->preview_data_uri }}" alt="{{ $s->nama }}" class="max-h-[420px] w-auto mx-auto rounded-lg border border-slate-200 bg-white object-contain">
            @elseif($s->is_pdf)
                <iframe src="{{ route('sertifikat.preview', $s) }}" class="w-full h-96 rounded-lg border border-slate-200 bg-white no-print" title="Lampiran {{ $s->nama }}"></iframe>
                <p class="hidden print:block text-xs text-slate-600 italic">Lampiran PDF tersedia pada berkas digital: {{ $s->file_asli ?: $s->nama }}</p>
            @else
                <p class="text-xs text-slate-500">Berkas lampiran: {{ $s->file_asli ?: basename($s->file_path) }}</p>
            @endif
        </div>
    @endforeach
</div>
@endif
