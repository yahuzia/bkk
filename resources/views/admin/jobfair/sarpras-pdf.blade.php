<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Laporan Kebutuhan Sarpras Job Fair - {{ $event->nama }}</title>
<style>
@page { margin: 13mm 15mm; }
body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; color: #0f172a; font-size: 9.5px; line-height: 1.4; margin: 0; }
.kop { border-bottom: 2.5px solid #0f172a; padding-bottom: 8px; margin-bottom: 10px; }
.kop-title { font-size: 13.5px; font-weight: bold; text-transform: uppercase; }
.kop-sub { font-size: 11px; font-weight: bold; color: #1d4ed8; margin-top: 2px; }
.kop-meta { font-size: 9px; color: #475569; margin-top: 2px; }
table { width: 100%; border-collapse: collapse; margin-top: 8px; }
th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; vertical-align: top; }
th { background: #f1f5f9; font-size: 8.5px; text-transform: uppercase; color: #334155; }
.summary-table td { background: #f8fafc; text-align: center; padding: 7px 6px; }
.summary-val { font-size: 14px; font-weight: bold; color: #0f172a; }
.summary-lbl { font-size: 8px; text-transform: uppercase; color: #475569; margin-top: 1px; }
.badge { display: inline-block; padding: 1.5px 5px; border-radius: 3px; font-size: 8px; font-weight: bold; }
.badge-ok { background: #dcfce7; color: #166534; }
.badge-wait { background: #fef3c7; color: #92400e; }
.chk-box { display: inline-block; width: 11px; height: 11px; border: 1.3px solid #334155; vertical-align: middle; margin-right: 3px; }
.box-section { border: 1px solid #cbd5e1; background: #f8fafc; padding: 7px 9px; margin-top: 9px; border-radius: 4px; }
.sign-table { border: none; margin-top: 18px; width: 100%; }
.sign-table td { border: none; text-align: center; width: 50%; padding: 4px 12px; font-size: 9.5px; }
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
                    <td style="border: none; width: 56px; padding: 0 10px 0 0; vertical-align: middle;">
                        <img src="{{ $logoSekolah }}" alt="Logo Sekolah" style="width: 48px; height: 48px; object-fit: contain;">
                    </td>
                @endif
                <td style="border: none; padding: 0; vertical-align: middle;">
                    <div class="kop-title">Bursa Kerja Khusus (BKK) {{ config('school.name') }}</div>
                    <div class="kop-sub">Daftar Rekap Kebutuhan Stan &amp; Sarana Prasarana (Sarpras): {{ $event->nama }}</div>
                    <div class="kop-meta">
                        Jadwal: {{ $event->tanggal_mulai->format('d/m/Y H:i') }}@if($event->tanggal_selesai) s.d. {{ $event->tanggal_selesai->format('d/m/Y H:i') }}@endif
                        &nbsp;|&nbsp; Lokasi: {{ $event->lokasi ?? '-' }}
                        &nbsp;|&nbsp; Dicetak: {{ now()->format('d/m/Y H:i') }}
                    </div>
                </td>
                @if($logoBkk && $logoBkk !== $logoSekolah)
                    <td style="border: none; width: 56px; padding: 0 0 0 10px; text-align: right; vertical-align: middle;">
                        <img src="{{ $logoBkk }}" alt="Logo BKK" style="width: 48px; height: 48px; object-fit: contain;">
                    </td>
                @endif
            </tr>
        </table>
    </div>

    <table class="summary-table" style="margin-top: 0;">
        <tr>
            <td>
                <div class="summary-val">{{ $summary['total_stan'] }}</div>
                <div class="summary-lbl">Stan Perusahaan Aktif</div>
            </td>
            <td>
                <div class="summary-val">{{ $summary['estimasi_meja'] }}</div>
                <div class="summary-lbl">Estimasi Total Meja</div>
            </td>
            <td>
                <div class="summary-val">{{ $summary['estimasi_kursi'] }}</div>
                <div class="summary-lbl">Estimasi Total Kursi</div>
            </td>
            <td>
                <div class="summary-val">{{ $summary['total_ruang_interview'] }}</div>
                <div class="summary-lbl">Ruang Walk-In Interview{{ $summary['ruang_belum_diisi'] > 0 ? ' ('.$summary['ruang_belum_diisi'].' blm diplot)' : '' }}</div>
            </td>
        </tr>
    </table>

    @if(!empty($specialItems))
        <div class="box-section">
            <div style="font-weight: bold; margin-bottom: 3px; text-transform: uppercase; font-size: 8.5px; color: #334155;">Ringkasan Permintaan Listrik &amp; Perlengkapan Tambahan:</div>
            @foreach($specialItems as $sp)
                <div style="margin-bottom: 2px;">
                    <strong>&bull; {{ $sp['label'] }} ({{ $sp['count'] }} stan):</strong>
                    <span style="color: #475569;">{{ implode(', ', $sp['companies']) }}</span>
                </div>
            @endforeach
        </div>
    @endif

    <table>
        <thead>
            <tr>
                <th style="width: 24px; text-align: center;">No</th>
                <th style="width: 190px;">Nama Perusahaan &amp; PIC</th>
                <th style="width: 105px;">Tenant / Lokasi</th>
                <th>Kebutuhan Stan &amp; Perlengkapan</th>
                <th style="width: 130px;">Ruang Interview</th>
                <th style="width: 68px; text-align: center;">Status</th>
                <th style="width: 72px; text-align: center;">Ceklis Sarpras</th>
            </tr>
        </thead>
        <tbody>
            @forelse($activeCompanies as $idx => $comp)
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}</td>
                    <td>
                        <div style="font-weight: bold;">{{ $comp->perusahaan->nama_perusahaan ?? '-' }}</div>
                        <div style="font-size: 8.5px; color: #475569;">Posisi: {{ $comp->posisi_dibuka ?? '-' }}</div>
                        @if($comp->perusahaan?->nama_pic || $comp->perusahaan?->no_pic)
                            <div style="font-size: 8px; color: #64748b;">PIC: {{ $comp->perusahaan->nama_pic ?? '-' }}{{ $comp->perusahaan->no_pic ? ' ('.$comp->perusahaan->no_pic.')' : '' }}</div>
                        @endif
                    </td>
                    <td>
                        <div style="font-weight: bold; color: #1d4ed8;">{{ $comp->booth_kode ?: 'Belum diplot BKK' }}</div>
                    </td>
                    <td>{{ $comp->kebutuhan_stan ?: 'Standar (1 meja, 2 kursi)' }}</td>
                    <td>
                        @if($comp->butuh_ruang_interview)
                            <div style="font-weight: bold; color: #166534;">Perlu Ruang</div>
                            <div style="font-size: 8.5px;">{{ $comp->ruang_interview ?: 'Menunggu penempatan BKK' }}</div>
                        @else
                            <span style="color: #64748b;">Tidak butuh ruang khusus</span>
                        @endif
                    </td>
                    <td style="text-align: center;">
                        <span class="badge {{ $comp->status === 'disetujui' ? 'badge-ok' : 'badge-wait' }}">{{ ucfirst($comp->status) }}</span>
                    </td>
                    <td style="text-align: center; vertical-align: middle;">
                        <span class="chk-box"></span> Siap
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 14px; color: #64748b;">Belum ada perusahaan peserta aktif yang mendaftar stan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if($cancelledCompanies->isNotEmpty())
        <div style="margin-top: 6px; font-size: 8.5px; color: #64748b;">
            <strong>Catatan:</strong> {{ $cancelledCompanies->count() }} pendaftaran berstatus <em>Batal</em> tidak disertakan dalam kebutuhan persiapan Sarpras
            ({{ $cancelledCompanies->map(fn ($c) => $c->perusahaan?->nama_perusahaan ?? '-')->implode(', ') }}).
        </div>
    @endif

    @if($event->panitia)
        <div class="box-section" style="margin-top: 8px;">
            <div style="font-weight: bold; font-size: 8.5px; text-transform: uppercase; color: #334155; margin-bottom: 2px;">Catatan Panitia &amp; Pembagian Tugas:</div>
            <div style="white-space: pre-line; font-size: 8.5px; color: #334155;">{{ $event->panitia }}</div>
        </div>
    @endif

    <table class="sign-table">
        <tr>
            <td>
                <div>Mengetahui / Mengajukan,</div>
                <div style="font-weight: bold;">Koordinator / Staf BKK {{ config('school.short_name') }}</div>
                <div style="height: 44px;"></div>
                <div>( ............................................ )</div>
            </td>
            <td>
                <div>Diterima / Disiapkan Oleh,</div>
                <div style="font-weight: bold;">Bagian Sarana &amp; Prasarana (Sarpras)</div>
                <div style="height: 44px;"></div>
                <div>( ............................................ )</div>
            </td>
        </tr>
    </table>
</body>
</html>
