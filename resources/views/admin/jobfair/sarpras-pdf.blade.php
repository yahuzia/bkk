<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Laporan Kebutuhan Sarpras Job Fair - {{ $event->nama }}</title>
<style>
@page { margin: 13mm 15mm; }
body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; color: #0f172a; font-size: 9.5px; line-height: 1.4; margin: 0; }
.kop-wrap { margin-bottom: 11px; }
.kop-table { border: none; margin: 0 auto; width: auto; }
.kop-table td { border: none; padding: 0; vertical-align: middle; }
.kop-org { font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.8px; color: #1e293b; }
.kop-school { font-size: 15.5px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.4px; color: #0f172a; margin-top: 1px; }
.kop-addr { font-size: 8.8px; color: #334155; margin-top: 2px; }
.kop-rule-thick { border-top: 2.5px solid #0f172a; margin-top: 7px; }
.kop-rule-thin { border-top: 0.8px solid #0f172a; margin-top: 1.5px; }
.doc-head { text-align: center; margin: 0 0 8px 0; }
.doc-title { font-size: 11.5px; font-weight: bold; text-transform: uppercase; text-decoration: underline; letter-spacing: 0.4px; color: #0f172a; }
.doc-meta-table { width: 100%; border-collapse: collapse; margin: 0 0 8px 0; }
.doc-meta-table td { border: none; padding: 1.5px 4px; font-size: 9px; color: #334155; }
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
        $kontakParts = array_filter([
            config('school.phone') ? 'Telp. ' . config('school.phone') : null,
            (config('school.bkk_email') ?: config('school.email')) ? 'Email: ' . (config('school.bkk_email') ?: config('school.email')) : null,
        ]);
    @endphp

    <div class="kop-wrap">
        <table class="kop-table">
            <tr>
                @if($logoSekolah)
                    <td style="padding-right: 14px; text-align: center;">
                        <img src="{{ $logoSekolah }}" alt="Logo Sekolah" style="width: 56px; height: 56px; object-fit: contain;">
                    </td>
                @endif
                <td style="text-align: center;">
                    <div class="kop-org">Bursa Kerja Khusus (BKK)</div>
                    <div class="kop-school">{{ config('school.name') }}</div>
                    @if(config('school.address'))
                        <div class="kop-addr">{{ config('school.address') }}</div>
                    @endif
                    @if(!empty($kontakParts))
                        <div class="kop-addr">{{ implode('  |  ', $kontakParts) }}</div>
                    @endif
                </td>
                @if($logoBkk && $logoBkk !== $logoSekolah)
                    <td style="padding-left: 14px; text-align: center;">
                        <img src="{{ $logoBkk }}" alt="Logo BKK" style="width: 56px; height: 56px; object-fit: contain;">
                    </td>
                @endif
            </tr>
        </table>
        <div class="kop-rule-thick"></div>
        <div class="kop-rule-thin"></div>
    </div>

    <div class="doc-head">
        <div class="doc-title">Daftar Rekap Kebutuhan Stan &amp; Sarana Prasarana Job Fair</div>
    </div>

    <table class="doc-meta-table">
        <tr>
            <td style="width: 85px;"><strong>Agenda</strong></td>
            <td style="width: 10px;">:</td>
            <td>{{ $event->nama }}</td>
            <td style="width: 90px;"><strong>Lokasi</strong></td>
            <td style="width: 10px;">:</td>
            <td style="width: 220px;">{{ $event->lokasi ?? '-' }}</td>
        </tr>
        <tr>
            <td><strong>Jadwal Acara</strong></td>
            <td>:</td>
            <td>{{ $event->tanggal_mulai->format('d/m/Y H:i') }}@if($event->tanggal_selesai) s.d. {{ $event->tanggal_selesai->format('d/m/Y H:i') }}@endif WIB</td>
            <td><strong>Tanggal Cetak</strong></td>
            <td>:</td>
            <td>{{ now()->format('d/m/Y H:i') }} WIB</td>
        </tr>
    </table>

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
                <th style="width: 135px;">Ruang Interview</th>
                <th style="width: 80px; text-align: center;">Ceklis Sarpras</th>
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
                    <td style="text-align: center; vertical-align: middle;">
                        <span class="chk-box"></span> Siap
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center; padding: 14px; color: #64748b;">Belum ada perusahaan peserta aktif yang mendaftar stan.</td>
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
                <div>Mengajukan,</div>
                <div style="font-weight: bold;">Koordinator / Staf BKK {{ config('school.short_name') }}</div>
                <div style="height: 44px;"></div>
                <div>( ............................................ )</div>
            </td>
            <td>
                <div>Mengetahui / Menyetujui,</div>
                <div style="font-weight: bold;">Waka Sarana &amp; Prasarana (Sarpras)</div>
                <div style="height: 44px;"></div>
                <div>( ............................................ )</div>
            </td>
        </tr>
    </table>
</body>
</html>
