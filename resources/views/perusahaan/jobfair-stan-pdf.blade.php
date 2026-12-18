<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Walk-In Interview - {{ $perusahaan->nama_perusahaan }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h1 { font-size: 15px; margin: 0 0 3px 0; color: #0f172a; }
        .meta { font-size: 10px; color: #475569; margin-bottom: 12px; }
        .summary { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .summary td { border: 1px solid #cbd5e1; padding: 6px 8px; background: #f8fafc; }
        table.list { width: 100%; border-collapse: collapse; }
        table.list th, table.list td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; vertical-align: top; }
        table.list th { background: #1e3a8a; color: #ffffff; font-size: 9px; text-transform: uppercase; }
        .badge-ok { color: #047857; font-weight: bold; }
        .badge-warn { color: #b45309; font-weight: bold; }
        .badge-no { color: #be123c; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Laporan Hasil Walk-In Interview: {{ $perusahaan->nama_perusahaan }}</h1>
    <div class="meta">
        Event: {{ $jobfair->nama }} &bull;
        Tenant: {{ $company->booth_kode ?: '-' }}
        @if($company->ruang_interview) &bull; Ruang Interview: {{ $company->ruang_interview }} @endif
        &bull; Dicetak: {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name }}
    </div>

    <table class="summary">
        <tr>
            <td>Total Pelamar Stan: <strong>{{ $summary['total'] }}</strong></td>
            <td>Sudah Dinilai: <strong>{{ $summary['dinilai'] }}</strong></td>
            <td>Lolos / Direkomendasikan: <strong class="badge-ok">{{ $summary['direkomendasikan'] }}</strong></td>
            <td>Cadangan: <strong class="badge-warn">{{ $summary['cadangan'] }}</strong></td>
            <td>Tidak Cocok: <strong class="badge-no">{{ $summary['tidak_cocok'] }}</strong></td>
        </tr>
    </table>

    <table class="list">
        <thead>
            <tr>
                <th style="width: 4%">Antre</th>
                <th style="width: 17%">Nama Pelamar</th>
                <th style="width: 15%">Jurusan / Latar</th>
                <th style="width: 12%">Posisi</th>
                <th style="width: 12%">Skor (K / T / S)</th>
                <th style="width: 7%">Rata2</th>
                <th style="width: 13%">Rekomendasi</th>
                <th style="width: 10%">Pewawancara</th>
                <th style="width: 10%">Catatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($applications as $app)
                <tr>
                    <td>#{{ $app->nomor_antrean ?? '-' }}</td>
                    <td>
                        <strong>{{ $app->nama_pelamar }}</strong><br>
                        <span style="color:#64748b;font-size:8.5px;">{{ $app->kategori_label }} · {{ $app->phone_pelamar ?: '-' }}</span>
                    </td>
                    <td>{{ $app->sub_judul_pelamar }}</td>
                    <td>{{ $app->posisi_dilamar ?: '-' }}</td>
                    <td>
                        @if($app->skor_rata_rata !== null)
                            {{ $app->skor_komunikasi }} / {{ $app->skor_teknis }} / {{ $app->skor_sikap }}
                        @else
                            -
                        @endif
                    </td>
                    <td><strong>{{ $app->skor_rata_rata !== null ? number_format((float) $app->skor_rata_rata, 2) : '-' }}</strong></td>
                    <td>
                        @if($app->rekomendasi_hasil === 'direkomendasikan')
                            <span class="badge-ok">Direkomendasikan</span>
                        @elseif($app->rekomendasi_hasil === 'cadangan')
                            <span class="badge-warn">Cadangan</span>
                        @elseif($app->rekomendasi_hasil === 'tidak_cocok')
                            <span class="badge-no">Tidak Cocok</span>
                        @else
                            Belum Dinilai
                        @endif
                    </td>
                    <td>{{ $app->interviewer?->name ?? '-' }}</td>
                    <td>{{ $app->catatan ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="9">Belum ada peserta di stan ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
