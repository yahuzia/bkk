@extends('layouts.app')

@section('title', 'Laporan BKK')

@section('content')
<div class="hidden print:block border-b-2 border-slate-900 pb-3 mb-5">
    <div class="text-lg font-bold uppercase">{{ config('school.name') }}</div>
    <div class="text-sm font-semibold">
        {{ ($format ?? 'sekolah') === 'dinas' ? 'Laporan Keterserapan Lulusan SMK (Format Dinas Pendidikan)' : 'Laporan Keterserapan Lulusan & Tracer Study BKK Sekolah' }}
    </div>
    <div class="text-xs text-slate-600">{{ config('school.address') }} &middot; Tahun Ajaran {{ config('school.tahun_ajaran') }} &middot; Dicetak {{ now()->format('d/m/Y H:i') }}</div>
</div>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6 no-print">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Laporan &amp; Grafik Keterserapan</h1>
        <p class="text-sm text-slate-600">Ringkasan status lulusan, masa tunggu kerja, kesesuaian jurusan, dan penempatan kerja.</p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <a href="{{ route('admin.laporan.index', ['format' => 'sekolah']) }}" class="btn-secondary text-xs {{ ($format ?? 'sekolah') === 'sekolah' ? 'border-brand-600 text-brand-700' : '' }}">Format Sekolah</a>
        <a href="{{ route('admin.laporan.index', ['format' => 'dinas']) }}" class="btn-secondary text-xs {{ ($format ?? 'sekolah') === 'dinas' ? 'border-brand-600 text-brand-700' : '' }}">Format Dinas</a>
        <a href="{{ route('admin.laporan.dinas.export') }}" class="btn-secondary text-xs"><i class="fas fa-university"></i><span>Excel BMW Dinas</span></a>
        <a href="{{ route('admin.laporan.pdf', ['format' => $format ?? 'sekolah']) }}" class="btn-primary text-xs"><i class="fas fa-file-pdf"></i><span>Unduh PDF</span></a>
        <button type="button" onclick="window.print()" class="btn-secondary text-xs"><i class="fas fa-print"></i><span>Cetak</span></button>
        <a href="{{ route('admin.laporan.penempatan.export') }}" class="btn-secondary text-xs"><i class="fas fa-file-csv"></i><span>CSV</span></a>
        <a href="{{ route('admin.laporan.penempatan.export', ['format' => 'xls']) }}" class="btn-secondary text-xs"><i class="fas fa-file-excel"></i><span>Excel</span></a>
    </div>
</div>

<div class="grid grid-cols-2 md:grid-cols-6 gap-4 mb-6">
    <div class="card"><div class="text-xs text-slate-500">Total Alumni</div><div class="text-2xl font-bold text-brand-600 tabular-nums mt-1">{{ $totalAlumni }}</div></div>
    <div class="card"><div class="text-xs text-slate-500">Bekerja</div><div class="text-2xl font-bold text-emerald-700 tabular-nums mt-1">{{ $totalBekerja }}</div></div>
    <div class="card"><div class="text-xs text-slate-500">Kuliah</div><div class="text-2xl font-bold text-indigo-700 tabular-nums mt-1">{{ $totalKuliah }}</div></div>
    <div class="card"><div class="text-xs text-slate-500">Wirausaha</div><div class="text-2xl font-bold text-amber-700 tabular-nums mt-1">{{ $totalWirausaha }}</div></div>
    <div class="card"><div class="text-xs text-slate-500">Belum Bekerja</div><div class="text-2xl font-bold text-slate-600 tabular-nums mt-1">{{ $totalBelum }}</div></div>
    <div class="card"><div class="text-xs text-slate-500">Penempatan</div><div class="text-2xl font-bold text-slate-900 tabular-nums mt-1">{{ $penempatan }}</div></div>
</div>

@if(($format ?? 'sekolah') === 'dinas')
<div class="card mb-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
        <div>
            <h2 class="text-base font-bold text-slate-900">Rekapitulasi Keterserapan Lulusan (BMW - Format Dinas Pendidikan)</h2>
            <p class="text-xs text-slate-500">B = Bekerja, M = Melanjutkan Studi (Kuliah), W = Berwirausaha. Terserap = B + M + W.</p>
        </div>
        <a href="{{ route('admin.laporan.dinas.export') }}" class="btn-secondary text-xs no-print">Unduh Excel Dinas</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                    <th class="py-2.5 pr-3">Program Keahlian</th>
                    <th class="py-2.5 pr-3 text-right">Lulusan</th>
                    <th class="py-2.5 pr-3 text-right">Bekerja (B)</th>
                    <th class="py-2.5 pr-3 text-right">Kuliah (M)</th>
                    <th class="py-2.5 pr-3 text-right">Wirausaha (W)</th>
                    <th class="py-2.5 pr-3 text-right">Terserap (%)</th>
                    <th class="py-2.5 text-right">Belum Bekerja</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($dinasRekap as $row)
                    <tr>
                        <td class="py-2.5 pr-3 font-medium text-slate-900"><span class="font-bold text-brand-700">{{ $row['kode'] }}</span> &ndash; {{ $row['nama'] }}</td>
                        <td class="py-2.5 pr-3 text-right tabular-nums">{{ $row['total'] }}</td>
                        <td class="py-2.5 pr-3 text-right tabular-nums text-emerald-700 font-semibold">{{ $row['bekerja'] }}</td>
                        <td class="py-2.5 pr-3 text-right tabular-nums text-indigo-700 font-semibold">{{ $row['kuliah'] }}</td>
                        <td class="py-2.5 pr-3 text-right tabular-nums text-amber-700 font-semibold">{{ $row['wirausaha'] }}</td>
                        <td class="py-2.5 pr-3 text-right tabular-nums font-bold text-slate-900">{{ $row['terserap'] }} ({{ $row['terserap_pct'] }}%)</td>
                        <td class="py-2.5 text-right tabular-nums text-slate-600">{{ $row['belum'] }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                @php
                    $sumTotal = collect($dinasRekap)->sum('total');
                    $sumB = collect($dinasRekap)->sum('bekerja');
                    $sumM = collect($dinasRekap)->sum('kuliah');
                    $sumW = collect($dinasRekap)->sum('wirausaha');
                    $sumTerserap = $sumB + $sumM + $sumW;
                    $sumBelum = collect($dinasRekap)->sum('belum');
                @endphp
                <tr class="border-t-2 border-slate-300 font-bold bg-slate-50">
                    <td class="py-2.5 pr-3">TOTAL SEKOLAH</td>
                    <td class="py-2.5 pr-3 text-right tabular-nums">{{ $sumTotal }}</td>
                    <td class="py-2.5 pr-3 text-right tabular-nums text-emerald-700">{{ $sumB }}</td>
                    <td class="py-2.5 pr-3 text-right tabular-nums text-indigo-700">{{ $sumM }}</td>
                    <td class="py-2.5 pr-3 text-right tabular-nums text-amber-700">{{ $sumW }}</td>
                    <td class="py-2.5 pr-3 text-right tabular-nums">{{ $sumTerserap }} ({{ $sumTotal ? round($sumTerserap / $sumTotal * 100, 1) : 0 }}%)</td>
                    <td class="py-2.5 text-right tabular-nums">{{ $sumBelum }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <div class="card">
        <h2 class="text-base font-bold text-slate-900 mb-3">Grafik Status Lulusan</h2>
        <div class="h-60">
            <canvas id="statusChart"></canvas>
        </div>
    </div>

    <div class="card">
        <h2 class="text-base font-bold text-slate-900 mb-3">Alumni per Jurusan</h2>
        <div class="h-60">
            <canvas id="jurusanChart"></canvas>
        </div>
    </div>

    <div class="card">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-base font-bold text-slate-900">Masa Tunggu Kerja</h2>
            <span class="badge badge-blue">{{ $masaTungguAvg !== null ? $masaTungguAvg.' bln rata-rata' : 'Belum ada data' }}</span>
        </div>
        <div class="h-60">
            <canvas id="waitChart"></canvas>
        </div>
    </div>
</div>

@if($kesesuaianCounts->isNotEmpty())
<div class="card mb-6">
    <h2 class="text-base font-bold text-slate-900 mb-3">Kesesuaian Pekerjaan dengan Jurusan (Tracer Study)</h2>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        @foreach($kesesuaianCounts as $label => $count)
            <div class="border border-slate-200 rounded-xl p-4 bg-slate-50">
                <div class="text-xs text-slate-500">{{ $label }}</div>
                <div class="text-2xl font-bold text-slate-900 tabular-nums mt-1">{{ $count }}</div>
            </div>
        @endforeach
    </div>
</div>
@endif

<div class="card mb-6">
    <h2 class="text-base font-bold text-slate-900 mb-4">Respons Tracer Study per Periode</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                    <th class="py-2.5 pr-3">Periode</th>
                    <th class="py-2.5 pr-3">Target Angkatan</th>
                    <th class="py-2.5 pr-3">Undangan</th>
                    <th class="py-2.5 pr-3">Terisi</th>
                    <th class="py-2.5">Tingkat Respons</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse($tracers as $t)
                @php $pct = $t->invitations_count ? round($t->filled_count / $t->invitations_count * 100) : 0; @endphp
                <tr>
                    <td class="py-2.5 pr-3 font-semibold text-slate-900">{{ $t->nama }}</td>
                    <td class="py-2.5 pr-3 text-slate-600">{{ $t->tahun_lulus_target ?? 'Semua' }}</td>
                    <td class="py-2.5 pr-3 tabular-nums">{{ $t->invitations_count }}</td>
                    <td class="py-2.5 pr-3 tabular-nums">{{ $t->filled_count }}</td>
                    <td class="py-2.5">
                        <div class="flex items-center gap-2">
                            <div class="w-32 bg-slate-100 rounded-full h-2"><div class="bg-emerald-600 h-2 rounded-full" style="width: {{ $pct }}%"></div></div>
                            <span class="text-xs font-semibold text-slate-700 tabular-nums">{{ $pct }}%</span>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-6 text-center text-slate-500">Belum ada periode tracer.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    {{-- Laporan Peserta PKL yang Direkrut (PKL-03) --}}
    <div class="card">
        <div class="flex items-center justify-between mb-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">Rekap Peserta PKL Direkrut Industri</h2>
                <p class="text-xs text-slate-500">Pelacakan alumni berdasar riwayat PKL yang melanjutkan bekerja di industri.</p>
            </div>
            <span class="badge badge-green">{{ $pklRecruit['rate_pct'] ?? 0 }}% serapan langsung</span>
        </div>
        <div class="grid grid-cols-3 gap-3 mb-4 text-center">
            <div class="bg-slate-50 border border-slate-200 rounded-lg p-2.5">
                <div class="text-xs text-slate-500">Total PKL</div>
                <div class="text-xl font-bold text-slate-900 tabular-nums">{{ $pklRecruit['total_pkl'] ?? 0 }}</div>
            </div>
            <div class="bg-emerald-50 border border-emerald-200 rounded-lg p-2.5">
                <div class="text-xs text-emerald-700">Direkrut Tempat PKL</div>
                <div class="text-xl font-bold text-emerald-700 tabular-nums">{{ $pklRecruit['direkrut_tempat_pkl'] ?? 0 }}</div>
            </div>
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-2.5">
                <div class="text-xs text-blue-700">Bekerja Industri Lain</div>
                <div class="text-xl font-bold text-blue-700 tabular-nums">{{ $pklRecruit['bekerja_tempat_lain'] ?? 0 }}</div>
            </div>
        </div>
        @if(($pklRecruit['rows'] ?? collect())->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="text-left uppercase text-slate-500 border-b border-slate-200">
                            <th class="py-2 pr-2">Nama (NIS)</th>
                            <th class="py-2 pr-2">Tempat PKL</th>
                            <th class="py-2">Penempatan Kerja</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($pklRecruit['rows'] as $row)
                            <tr>
                                <td class="py-2 pr-2 font-semibold text-slate-900">{{ $row['nama_siswa'] }} <span class="text-slate-400">({{ $row['nis'] }})</span></td>
                                <td class="py-2 pr-2 text-slate-600">{{ $row['perusahaan_pkl'] }}</td>
                                <td class="py-2">
                                    <span class="badge {{ $row['sama'] ? 'badge-green' : 'badge-blue' }}">{{ $row['perusahaan_kerja'] }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-xs text-slate-500 text-center py-4 bg-slate-50 rounded-lg">Belum ada kecocokan otomatis antara data impor PKL dan penempatan kerja.</p>
        @endif
    </div>

    {{-- Survei Kepuasan Pengguna Lulusan (TRC-08 / PRS-06) --}}
    <div class="card">
        <div class="flex items-center justify-between mb-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">Survei Kepuasan &amp; Evaluasi Perusahaan</h2>
                <p class="text-xs text-slate-500">Penilaian pengguna lulusan dari perusahaan mitra ({{ $employerEval['count'] ?? 0 }} respons).</p>
            </div>
            <span class="badge badge-blue">{{ $employerEval['rekrut_lagi_pct'] ?? 0 }}% siap rekrut lagi</span>
        </div>
        <div class="grid grid-cols-5 gap-2 mb-4 text-center text-xs">
            <div class="bg-slate-50 border border-slate-200 rounded-lg p-2"><div class="text-slate-500">Sikap</div><div class="text-base font-bold text-slate-900 tabular-nums">{{ $employerEval['avg_sikap'] ?? 0 }}</div></div>
            <div class="bg-slate-50 border border-slate-200 rounded-lg p-2"><div class="text-slate-500">Teknis</div><div class="text-base font-bold text-slate-900 tabular-nums">{{ $employerEval['avg_kompetensi'] ?? 0 }}</div></div>
            <div class="bg-slate-50 border border-slate-200 rounded-lg p-2"><div class="text-slate-500">Komunikasi</div><div class="text-base font-bold text-slate-900 tabular-nums">{{ $employerEval['avg_komunikasi'] ?? 0 }}</div></div>
            <div class="bg-slate-50 border border-slate-200 rounded-lg p-2"><div class="text-slate-500">Disiplin</div><div class="text-base font-bold text-slate-900 tabular-nums">{{ $employerEval['avg_disiplin'] ?? 0 }}</div></div>
            <div class="bg-emerald-50 border border-emerald-200 rounded-lg p-2"><div class="text-emerald-700">Kepuasan</div><div class="text-base font-bold text-emerald-700 tabular-nums">{{ $employerEval['avg_kepuasan'] ?? 0 }}</div></div>
        </div>
        @if(($employerEval['items'] ?? collect())->isNotEmpty())
            <div class="space-y-2 max-h-56 overflow-y-auto text-xs">
                @foreach($employerEval['items'] as $ev)
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="flex justify-between font-semibold text-slate-900">
                            <span>{{ $ev->perusahaan->nama_perusahaan ?? 'Mitra' }} &rarr; {{ $ev->nama_lulusan }}</span>
                            <span class="text-brand-700">{{ $ev->rata_rata_skor }}/5</span>
                        </div>
                        @if($ev->saran_kurikulum)
                            <div class="text-slate-600 mt-1">Saran: {{ $ev->saran_kurikulum }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-xs text-slate-500 text-center py-4 bg-slate-50 rounded-lg">Belum ada evaluasi lulusan yang dikirim oleh perusahaan mitra.</p>
        @endif
    </div>
</div>

<div class="card flex flex-col sm:flex-row sm:items-center justify-between gap-3 no-print">
    <div>
        <h2 class="text-base font-bold text-slate-900">Data Penempatan Kerja</h2>
        <p class="text-sm text-slate-600">Catat dan kelola penempatan alumni ke dunia kerja atau industri.</p>
    </div>
    <a href="{{ route('admin.penempatan.index') }}" class="btn-primary">Kelola Penempatan</a>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/chart/chart.umd.min.js') }}"></script>
<script>
    (function () {
        if (typeof Chart === 'undefined') return;
        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: ['Bekerja', 'Kuliah', 'Wirausaha', 'Belum Bekerja', 'Lainnya'],
                datasets: [{
                    data: [{{ $totalBekerja }}, {{ $totalKuliah }}, {{ $totalWirausaha }}, {{ $totalBelum }}, {{ max(0, $totalAlumni - ($totalBekerja + $totalKuliah + $totalWirausaha + $totalBelum)) }}],
                    backgroundColor: ['#059669', '#4338ca', '#d97706', '#94a3b8', '#cbd5e1'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
                cutout: '62%'
            }
        });

        new Chart(document.getElementById('jurusanChart'), {
            type: 'bar',
            data: {
                labels: @json($jurusanStats->pluck('kode')),
                datasets: [{
                    label: 'Jumlah Alumni',
                    data: @json($jurusanStats->pluck('alumni_count')),
                    backgroundColor: '#1d4ed8',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });

        new Chart(document.getElementById('waitChart'), {
            type: 'bar',
            data: {
                labels: @json(array_keys($masaTungguBuckets)),
                datasets: [{
                    label: 'Alumni',
                    data: @json(array_values($masaTungguBuckets)),
                    backgroundColor: ['#059669', '#d97706', '#64748b'],
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    })();
</script>
@endpush
