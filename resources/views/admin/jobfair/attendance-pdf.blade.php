<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Presensi Job Fair - {{ $event->nama }}</title>
<style>
@page { margin: 15mm 16mm; }
body { font-family: DejaVu Sans, Arial, sans-serif; color: #0f172a; font-size: 10px; line-height: 1.45; margin: 0; }
.kop { border-bottom: 2.5px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
.kop-title { font-size: 14px; font-weight: bold; text-transform: uppercase; }
.kop-sub { font-size: 11px; font-weight: bold; color: #1e40af; margin-top: 2px; }
.kop-addr { font-size: 9px; color: #475569; margin-top: 2px; }
table { width: 100%; border-collapse: collapse; margin-top: 8px; }
th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; }
th { background: #f1f5f9; font-size: 9px; text-transform: uppercase; }
.summary td { text-align: center; background: #f8fafc; font-weight: bold; }
.num { text-align: right; }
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
                    <div class="kop-sub">Daftar Hadir &amp; Presensi Peserta Job Fair: {{ $event->nama }}</div>
                    <div class="kop-addr">{{ $event->lokasi ?? config('school.address') }} &bull; {{ optional($event->tanggal_mulai)->format('d/m/Y H:i') }} &bull; Dicetak {{ now()->format('d/m/Y H:i') }}</div>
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
            <td>Total Pendaftar: {{ $participants->count() }} (Alumni: {{ $participants->where('is_umum', false)->count() }} &bull; Umum: {{ $participants->where('is_umum', true)->count() }})</td>
            <td>Hadir: {{ $participants->where('status', 'hadir')->count() }}</td>
            <td>Terdaftar: {{ $participants->where('status', 'terdaftar')->count() }}</td>
            <td>Batal: {{ $participants->where('status', 'batal')->count() }}</td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th class="num">No</th>
                <th>Kategori</th>
                <th>Nama Peserta</th>
                <th>NISN / NIK</th>
                <th>Jurusan / Pendidikan</th>
                <th>Kode Tiket</th>
                <th>Status</th>
                <th>Waktu Check-in</th>
                <th>Catatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($participants as $idx => $p)
                <tr>
                    <td class="num">{{ $idx + 1 }}</td>
                    <td>{{ $p->kategori_label }}</td>
                    <td>{{ $p->nama_peserta }}</td>
                    <td>{{ $p->identitas_utama }}</td>
                    <td>{{ $p->latar_label }}</td>
                    <td>{{ $p->token }}</td>
                    <td>{{ ucfirst($p->status) }}</td>
                    <td>{{ optional($p->checked_in_at)->format('d/m/Y H:i') ?? '-' }}</td>
                    <td>{{ $p->catatan ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="9" style="text-align: center;">Belum ada peserta terdaftar.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
