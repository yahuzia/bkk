<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Laporan Tracer Study - {{ $period->nama }}</title>
<style>
@page { margin: 15mm 16mm; }
body { font-family: DejaVu Sans, Arial, sans-serif; color: #0f172a; font-size: 10.5px; line-height: 1.45; margin: 0; }
.kop { border-bottom: 2.5px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
.kop-title { font-size: 15px; font-weight: bold; text-transform: uppercase; }
.kop-sub { font-size: 11px; font-weight: bold; color: #1e40af; margin-top: 2px; }
.kop-addr { font-size: 9.5px; color: #475569; margin-top: 2px; }
h2 { font-size: 11.5px; text-transform: uppercase; color: #1e40af; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; margin: 14px 0 6px; }
table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
th, td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; }
th { background: #f1f5f9; font-size: 9.5px; text-transform: uppercase; }
.num { text-align: right; }
.summary td { text-align: center; background: #f8fafc; }
.big { font-size: 14px; font-weight: bold; display: block; margin-top: 2px; }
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
                    <div class="kop-sub">Laporan Tracer Study: {{ $period->nama }}</div>
                    <div class="kop-addr">{{ config('school.address') }} &bull; Target Angkatan: {{ $period->tahun_lulus_target ?? 'Semua Angkatan' }} &bull; Dicetak {{ now()->format('d/m/Y H:i') }}</div>
                </td>
                @if($logoBkk)
                    <td style="border: none; width: 58px; padding: 0 0 0 10px; text-align: right; vertical-align: middle;">
                        <img src="{{ $logoBkk }}" alt="Logo BKK" style="width: 52px; height: 52px; object-fit: contain;">
                    </td>
                @endif
            </tr>
        </table>
    </div>

    <table class="summary">
        <tr>
            <td>Total Undangan<span class="big">{{ $stats['total'] }}</span></td>
            <td>Sudah Mengisi<span class="big">{{ $stats['filled'] }}</span></td>
            <td>Belum Mengisi<span class="big">{{ $stats['total'] - $stats['filled'] }}</span></td>
            <td>Tingkat Respons<span class="big">{{ $stats['percent'] }}%</span></td>
        </tr>
    </table>

    <h2>Rekapitulasi Status Lulusan (BMW)</h2>
    <table class="summary">
        <tr>
            <td>Bekerja (B)<span class="big">{{ $statusBreakdown['bekerja'] }}</span></td>
            <td>Melanjutkan Kuliah (M)<span class="big">{{ $statusBreakdown['kuliah'] }}</span></td>
            <td>Berwirausaha (W)<span class="big">{{ $statusBreakdown['wirausaha'] }}</span></td>
            <td>Belum Bekerja<span class="big">{{ $statusBreakdown['belum_bekerja'] }}</span></td>
        </tr>
    </table>

    <h2>Daftar Respons Alumni ({{ $period->invitations->count() }})</h2>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Alumni</th>
                <th>NISN</th>
                <th>Jurusan</th>
                <th>Angkatan</th>
                <th>Status Alumni</th>
                <th>Status Isi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($period->invitations as $idx => $inv)
                <tr>
                    <td class="num">{{ $idx + 1 }}</td>
                    <td>{{ $inv->alumni->user->name ?? '-' }}</td>
                    <td>{{ $inv->alumni->nisn ?? '-' }}</td>
                    <td>{{ $inv->alumni->jurusan->kode ?? '-' }}</td>
                    <td class="num">{{ $inv->alumni->tahun_lulus ?? '-' }}</td>
                    <td>{{ $inv->alumni->status_label ?? '-' }}</td>
                    <td>{{ $inv->filled_at ? 'Sudah ('.$inv->filled_at->format('d/m/Y').')' : 'Belum' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
