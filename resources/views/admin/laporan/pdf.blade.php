<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Laporan BKK - {{ config('school.name') }}</title>
<style>
@page { margin: 15mm 16mm; }
body { font-family: DejaVu Sans, Arial, sans-serif; color: #0f172a; font-size: 10.5px; line-height: 1.45; margin: 0; }
.kop { border-bottom: 2.5px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
.kop-title { font-size: 15px; font-weight: bold; text-transform: uppercase; }
.kop-sub { font-size: 11px; font-weight: bold; color: #1e40af; margin-top: 2px; }
.kop-addr { font-size: 9.5px; color: #475569; margin-top: 2px; }
h2 { font-size: 12px; text-transform: uppercase; color: #1e40af; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; margin: 14px 0 6px; }
table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
th, td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; }
th { background: #f1f5f9; font-size: 9.5px; text-transform: uppercase; }
.num { text-align: right; }
.summary-table td { text-align: center; background: #f8fafc; }
.big { font-size: 15px; font-weight: bold; color: #0f172a; display: block; margin-top: 2px; }
.muted { color: #64748b; font-size: 9.5px; }
</style>
</head>
<body>
    @php
        $logoSekolah = \App\Models\SiteSetting::logoDataUri('logo_path');
        $logoBkk = \App\Models\SiteSetting::logoDataUri('bkk_logo_path');
    @endphp
    <div class="kop">
        <table style="border: none; margin: 0; width: 100%;">
            <tr>
                @if($logoSekolah)
                    <td style="border: none; width: 58px; padding: 0 10px 0 0; vertical-align: middle;">
                        <img src="{{ $logoSekolah }}" alt="Logo" style="width: 52px; height: 52px; object-fit: contain;">
                    </td>
                @endif
                <td style="border: none; padding: 0; vertical-align: middle;">
                    <div class="kop-title">Bursa Kerja Khusus (BKK) {{ config('school.name') }}</div>
                    <div class="kop-sub">{{ $format === 'dinas' ? 'Laporan Rekapitulasi Keterserapan Lulusan SMK (BMW - Format Dinas Pendidikan)' : 'Laporan Keterserapan Lulusan, Tracer Study, PKL & Evaluasi Industri' }}</div>
                    <div class="kop-addr">{{ config('school.address') }} &bull; Tahun Ajaran {{ config('school.tahun_ajaran') }} &bull; Dicetak {{ now()->format('d/m/Y H:i') }}</div>
                </td>
                @if($logoBkk)
                    <td style="border: none; width: 58px; padding: 0 0 0 10px; text-align: right; vertical-align: middle;">
                        <img src="{{ $logoBkk }}" alt="Logo BKK" style="width: 52px; height: 52px; object-fit: contain;">
                    </td>
                @endif
            </tr>
        </table>
    </div>

    <table class="summary-table">
        <tr>
            <td>Total Alumni<span class="big">{{ $totalAlumni }}</span></td>
            <td>Bekerja (B)<span class="big">{{ $totalBekerja }}</span></td>
            <td>Kuliah (M)<span class="big">{{ $totalKuliah }}</span></td>
            <td>Wirausaha (W)<span class="big">{{ $totalWirausaha }}</span></td>
            <td>Belum Bekerja<span class="big">{{ $totalBelum }}</span></td>
            <td>Penempatan<span class="big">{{ $penempatan }}</span></td>
        </tr>
    </table>

    <h2>Rekapitulasi BMW per Program Keahlian</h2>
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Program Keahlian</th>
                <th class="num">Lulusan</th>
                <th class="num">Bekerja</th>
                <th class="num">Kuliah</th>
                <th class="num">Wirausaha</th>
                <th class="num">Terserap (%)</th>
                <th class="num">Belum</th>
            </tr>
        </thead>
        <tbody>
            @foreach($dinasRekap as $row)
                <tr>
                    <td><strong>{{ $row['kode'] }}</strong></td>
                    <td>{{ $row['nama'] }}</td>
                    <td class="num">{{ $row['total'] }}</td>
                    <td class="num">{{ $row['bekerja'] }}</td>
                    <td class="num">{{ $row['kuliah'] }}</td>
                    <td class="num">{{ $row['wirausaha'] }}</td>
                    <td class="num">{{ $row['terserap'] }} ({{ $row['terserap_pct'] }}%)</td>
                    <td class="num">{{ $row['belum'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Periode Tracer Study</h2>
    <table>
        <thead>
            <tr>
                <th>Nama Periode</th>
                <th>Target Angkatan</th>
                <th class="num">Undangan</th>
                <th class="num">Terisi</th>
                <th class="num">Respons</th>
            </tr>
        </thead>
        <tbody>
            @forelse($tracers as $t)
                @php $pct = $t->invitations_count ? round($t->filled_count / $t->invitations_count * 100) : 0; @endphp
                <tr>
                    <td>{{ $t->nama }}</td>
                    <td>{{ $t->tahun_lulus_target ?? 'Semua' }}</td>
                    <td class="num">{{ $t->invitations_count }}</td>
                    <td class="num">{{ $t->filled_count }}</td>
                    <td class="num">{{ $pct }}%</td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada periode tracer.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Rekap Peserta PKL Direkrut Industri &amp; Survei Kepuasan Perusahaan</h2>
    <table>
        <tr>
            <td>Total Data PKL: <strong>{{ $pklRecruit['total_pkl'] ?? 0 }}</strong></td>
            <td>Direkrut Tempat PKL: <strong>{{ $pklRecruit['direkrut_tempat_pkl'] ?? 0 }} ({{ $pklRecruit['rate_pct'] ?? 0 }}%)</strong></td>
            <td>Bekerja Industri Lain: <strong>{{ $pklRecruit['bekerja_tempat_lain'] ?? 0 }}</strong></td>
        </tr>
        <tr>
            <td>Jumlah Evaluasi Mitra: <strong>{{ $employerEval['count'] ?? 0 }}</strong></td>
            <td>Rata-rata Kepuasan: <strong>{{ $employerEval['avg_kepuasan'] ?? 0 }}/5</strong> (Teknis: {{ $employerEval['avg_kompetensi'] ?? 0 }}/5)</td>
            <td>Siap Rekrut Lagi: <strong>{{ $employerEval['rekrut_lagi_pct'] ?? 0 }}%</strong></td>
        </tr>
    </table>

    <div class="muted" style="margin-top: 14px;">Dokumen laporan resmi dihasilkan oleh sistem BKK {{ config('school.name') }}.</div>
</body>
</html>
