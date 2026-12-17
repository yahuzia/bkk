<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ ($mou['jenis'] ?? 'bkk') === 'pkl' ? 'MoU PKL' : (($mou['jenis'] ?? 'bkk') === 'lpk' ? 'MoU LPK Luar Negeri' : 'MoU BKK') }} - {{ $mou['pihak_kedua_perusahaan'] }}</title>
<style>
@page { margin: 16mm 18mm 18mm 18mm; }
body { font-family: DejaVu Serif, Georgia, serif; color: #0f172a; font-size: 10.5px; line-height: 1.55; margin: 0; }
.kop { width: 100%; border-collapse: collapse; border-bottom: 3px double #0f172a; padding-bottom: 8px; margin-bottom: 14px; }
.kop td { vertical-align: middle; padding-bottom: 8px; }
.kop-logo { width: 58px; height: 58px; object-fit: contain; }
.kop-title { font-family: DejaVu Sans, Arial, sans-serif; font-size: 13px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.4px; }
.kop-sub { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10.5px; font-weight: bold; text-transform: uppercase; color: #1e293b; margin-top: 2px; }
.kop-meta { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #334155; margin-top: 2px; }
</style>
</head>
<body>
    <table class="kop">
        <tr>
            <td style="width: 68px; text-align: left;">
                @if(!empty($logoSekolah))
                    <img src="{{ $logoSekolah }}" class="kop-logo" alt="Logo Sekolah">
                @endif
            </td>
            <td style="text-align: center;">
                <div class="kop-title">{{ config('school.name') }}</div>
                <div class="kop-sub">{{ ($mou['jenis'] ?? 'bkk') === 'pkl' ? 'Unit Hubungan Industri &amp; Praktik Kerja Lapangan (PKL)' : (($mou['jenis'] ?? 'bkk') === 'lpk' ? config('school.short_name').' &bull; Kerja Sama Penyaluran Luar Negeri (LPK)' : config('school.short_name').' (Bursa Kerja Khusus)') }}</div>
                <div class="kop-meta">{{ config('school.address') }}</div>
                <div class="kop-meta">Telp: {{ config('school.phone') }} &bull; Email: {{ ($mou['jenis'] ?? 'bkk') === 'pkl' ? config('school.email') : (config('school.bkk_email') ?: config('school.email')) }}</div>
            </td>
            <td style="width: 68px; text-align: right;">
                @if(!empty($logoBkk))
                    <img src="{{ $logoBkk }}" class="kop-logo" alt="Logo BKK">
                @endif
            </td>
        </tr>
    </table>

    @include('admin.mou.articles', ['mou' => $mou])
</body>
</html>
