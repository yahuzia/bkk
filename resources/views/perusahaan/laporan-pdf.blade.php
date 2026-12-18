<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Rekrutmen - {{ $perusahaan->nama_perusahaan }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h1 { font-size: 15px; margin: 0 0 3px 0; }
        h2 { font-size: 12px; margin: 14px 0 6px 0; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; }
        .meta { font-size: 9.5px; color: #475569; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; }
        th { background: #1e3a8a; color: #ffffff; font-size: 9px; text-transform: uppercase; }
        .summary td { background: #f8fafc; }
    </style>
</head>
<body>
    <h1>Laporan Rekrutmen &amp; Seleksi: {{ $perusahaan->nama_perusahaan }}</h1>
    <div class="meta">Dicetak pada {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name }}</div>

    <table class="summary">
        <tr>
            <td>Total Pelamar: <strong>{{ $lamarans->count() }}</strong></td>
            <td>Baru (Dikirim): <strong>{{ $stageCounts->get('dikirim', 0) }}</strong></td>
            <td>Berkas &amp; Tes: <strong>{{ $stageCounts->get('seleksi_berkas', 0) + $stageCounts->get('tes', 0) }}</strong></td>
            <td>Wawancara: <strong>{{ $stageCounts->get('wawancara', 0) }}</strong></td>
            <td>Diterima: <strong>{{ $stageCounts->get('diterima', 0) }}</strong></td>
            <td>Ditolak: <strong>{{ $stageCounts->get('ditolak', 0) }}</strong></td>
        </tr>
    </table>

    <h2>Rekapitulasi per Lowongan</h2>
    <table>
        <thead>
            <tr>
                <th>Lowongan</th>
                <th>Status</th>
                <th>Total Pelamar</th>
                <th>Dalam Proses</th>
                <th>Diterima</th>
                <th>Ditolak</th>
            </tr>
        </thead>
        <tbody>
            @forelse($perLowonganStats as $ls)
                <tr>
                    <td>{{ $ls->judul }}</td>
                    <td>{{ $ls->status_label }}</td>
                    <td>{{ $ls->lamarans_count }}</td>
                    <td>{{ $ls->proses_count }}</td>
                    <td>{{ $ls->diterima_count }}</td>
                    <td>{{ $ls->ditolak_count }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Belum ada data lowongan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Rincian Pelamar &amp; Hasil Seleksi</h2>
    <table>
        <thead>
            <tr>
                <th>Pelamar</th>
                <th>Jurusan / Lulus</th>
                <th>Lowongan</th>
                <th>Status</th>
                <th>Skor Wawancara</th>
                <th>Diproses Oleh</th>
                <th>Tanggal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($lamarans as $lam)
                <tr>
                    <td>{{ $lam->alumni?->user?->name ?? '-' }}</td>
                    <td>{{ $lam->alumni?->jurusan?->kode ?? '-' }} / {{ $lam->alumni?->tahun_lulus ?? '-' }}</td>
                    <td>{{ $lam->lowongan?->judul ?? '-' }}</td>
                    <td>{{ $lam->status_label }}</td>
                    <td>{{ $lam->skor_wawancara ? number_format((float) $lam->skor_wawancara, 2).'/5' : '-' }}</td>
                    <td>{{ $lam->processor?->name ?? '-' }}</td>
                    <td>{{ optional($lam->created_at)->format('d/m/Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="7">Belum ada data pelamar.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
