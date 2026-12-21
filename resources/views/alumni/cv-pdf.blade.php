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
    $logoBkk = \App\Models\SiteSetting::logoDataUri('bkk_logo_path') ?: \App\Models\SiteSetting::logoDataUri('logo_path');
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
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>CV {{ $cvTemplate === 'deskriptif' ? 'ATS Deskriptif' : 'Profesional' }} - {{ $fullName }}</title>
<style>
@page { margin: 12mm 14mm; }
body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; color: #0f172a; font-size: 10px; line-height: 1.5; margin: 0; }
.muted { color: #475569; }
.footer-bar { margin-top: 14px; border-top: 1px solid #cbd5e1; padding-top: 6px; font-size: 8.5px; color: #64748b; }

/* Profesional 2-Kolom */
.header { background: #0f172a; color: #ffffff; padding: 18px 20px; border-bottom: 4px solid #1d4ed8; }
.header-table { width: 100%; border-collapse: collapse; }
.avatar { width: 52px; height: 52px; background: #1d4ed8; color: #ffffff; font-size: 18px; font-weight: bold; text-align: center; line-height: 52px; border-radius: 10px; }
.name { font-size: 20px; font-weight: bold; letter-spacing: 0.4px; margin: 0; color: #ffffff; text-transform: uppercase; }
.role-line { font-size: 11px; color: #93c5fd; font-weight: bold; margin-top: 3px; }
.contact-line { font-size: 9.5px; color: #cbd5e1; margin-top: 6px; }
.school-badge { text-align: right; vertical-align: middle; width: 155px; }
.school-badge-box { background: #1e293b; border: 1px solid #334155; padding: 6px 8px; border-radius: 6px; display: inline-block; text-align: right; }
.main-table { width: 100%; border-collapse: collapse; }
.sidebar-col { width: 34%; background: #f8fafc; border-right: 1px solid #e2e8f0; vertical-align: top; padding: 16px 14px; }
.content-col { width: 66%; background: #ffffff; vertical-align: top; padding: 16px 18px; }
.sec-title { font-size: 10px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; color: #1d4ed8; border-bottom: 1.5px solid #cbd5e1; padding-bottom: 3px; margin: 0 0 8px 0; }
.sec-wrap { margin-bottom: 14px; }
.kv-label { font-size: 8.5px; text-transform: uppercase; color: #64748b; font-weight: bold; margin-top: 5px; }
.kv-val { font-size: 10px; color: #0f172a; margin-bottom: 2px; }
.skill-pill { display: inline-block; background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; padding: 2px 7px; border-radius: 10px; font-size: 9px; font-weight: bold; margin: 0 4px 4px 0; }
.exp-box { border-left: 3px solid #1d4ed8; padding-left: 9px; margin-bottom: 8px; }
.cert-row { border: 1px solid #e2e8f0; background: #f8fafc; padding: 6px 9px; margin-bottom: 6px; border-radius: 4px; }

/* Deskriptif 1-Kolom ATS */
.ats-head { border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 14px; }
.ats-name { font-size: 21px; font-weight: bold; text-transform: uppercase; margin: 0; color: #0f172a; }
.ats-sub { font-size: 11px; font-weight: bold; color: #334155; margin-top: 2px; }
.ats-contact { font-size: 9.5px; color: #475569; margin-top: 5px; }
.ats-sec { font-size: 10.5px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.8px; color: #0f172a; border-bottom: 1px solid #94a3b8; padding-bottom: 2px; margin: 14px 0 6px; }
.ats-ul { margin: 4px 0 0 18px; padding: 0; }
.ats-ul li { margin-bottom: 4px; }
</style>
</head>
<body>
@if($cvTemplate === 'deskriptif')
    <div class="ats-head">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="vertical-align: top;">
                    <div class="ats-name">{{ $fullName }}</div>
                    <div class="ats-sub">{{ $alumni->jurusan->nama ?? ($isKelas12 ? 'Siswa SMK' : 'Lulusan SMK') }} &bull; {{ $cohortSubtitle }}</div>
                    <div class="ats-contact">
                        Email: {{ $alumni->user->email ?? '-' }}
                        @if($alumni->user->phone) &nbsp;|&nbsp; Telp/WA: {{ $alumni->user->phone }} @endif
                        @if($alumni->alamat) &nbsp;|&nbsp; Alamat: {{ $alumni->alamat }} @endif
                    </div>
                </td>
                @if($logoBkk)
                    <td style="width: 52px; text-align: right; vertical-align: top;">
                        <img src="{{ $logoBkk }}" alt="Logo" style="width: 42px; height: 42px; object-fit: contain;">
                    </td>
                @endif
            </tr>
        </table>
    </div>

    <div class="ats-sec">Ringkasan Profil</div>
    <div>
        @if($isKelas12)
            Siswa aktif tingkat akhir (Kelas XII) {{ config('school.name') }} pada Program Keahlian <strong>{{ $alumni->jurusan->nama ?? '-' }}</strong>
            (perkiraan lulus <strong>{{ $alumni->tahun_lulus ?? '-' }}</strong>) yang memiliki kesiapan kerja, kedisiplinan, serta kompetensi teknis sesuai bidang keahlian untuk mengikuti rekrutmen kerja maupun magang industri.
        @else
            Lulusan {{ config('school.name') }} pada Program Keahlian <strong>{{ $alumni->jurusan->nama ?? '-' }}</strong>
            tahun lulus <strong>{{ $alumni->tahun_lulus ?? '-' }}</strong>. Saat ini berstatus <strong>{{ $alumni->status_label }}</strong>
            dan memiliki kesiapan kerja, kedisiplinan, serta kompetensi teknis sesuai bidang keahlian untuk berkontribusi di perusahaan.
        @endif
    </div>

    <div class="ats-sec">Riwayat Pendidikan</div>
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td><strong>{{ config('school.name') }}</strong> &mdash; {{ $alumni->jurusan->nama ?? '-' }} (NIS / NISN: {{ $alumni->nis ?? '-' }} / {{ $alumni->nisn ?? '-' }})</td>
            <td style="text-align: right; width: 130px;">{{ $eduRightLabel }}</td>
        </tr>
        @if($alumni->nama_pt)
            <tr>
                <td style="padding-top: 4px;"><strong>{{ $alumni->nama_pt }}</strong> &mdash; {{ $alumni->jurusan_pt ?? '-' }}</td>
                <td style="text-align: right; width: 110px; padding-top: 4px;">{{ $alumni->tahun_mulai_kuliah ? 'Masuk '.$alumni->tahun_mulai_kuliah : '' }}</td>
            </tr>
        @endif
    </table>

    <div class="ats-sec">Pengalaman Kerja, Magang &amp; Organisasi</div>
    <ul class="ats-ul">
        @if($alumni->nama_perusahaan || $alumni->pekerjaan)
            <li>
                <strong>{{ $alumni->posisi ?: ($alumni->pekerjaan ?: 'Karyawan / Praktisi') }}</strong> di <strong>{{ $alumni->nama_perusahaan ?: $alumni->status_label }}</strong>
                @if($alumni->tanggal_mulai_kerja) (Mulai {{ $alumni->tanggal_mulai_kerja->format('m/Y') }}) @endif
            </li>
        @endif
        @if($experiences->isNotEmpty())
            @foreach($experiences as $exp)
                <li>{{ $exp }}</li>
            @endforeach
        @elseif(!$alumni->nama_perusahaan && !$alumni->pekerjaan)
            <li>{{ $isKelas12 ? 'Siswa aktif tingkat akhir siap kerja/magang dengan pengalaman praktik kejuruan di sekolah dan siap mengikuti orientasi industri.' : 'Lulusan baru siap kerja dengan pengalaman praktik kejuruan di sekolah dan siap mengikuti orientasi industri.' }}</li>
        @endif
    </ul>

    <div class="ats-sec">Keahlian &amp; Kompetensi</div>
    <div>{{ count($skills) ? implode(' • ', $skills) : '-' }}</div>

    <div class="ats-sec">Data Pribadi Tambahan</div>
    <div>
        Tempat/Tgl Lahir: {{ $alumni->tempat_lahir ?? '-' }}{{ $alumni->tanggal_lahir ? ', '.$alumni->tanggal_lahir->format('d/m/Y') : '' }}
        &nbsp;&bull;&nbsp; Jenis Kelamin: {{ $alumni->jenis_kelamin_label }}
    </div>

    <div class="ats-sec">Sertifikat &amp; Pelatihan ({{ $certs->count() }})</div>
    @if($certs->isEmpty())
        <div class="muted">Belum ada sertifikat dilampirkan.</div>
    @else
        <ul class="ats-ul">
            @foreach($certs as $s)
                <li><strong>{{ $s->nama }}</strong> &mdash; {{ $s->penerbit ?? '-' }}@if($s->tahun) ({{ $s->tahun }})@endif @if($s->nomor) [No: {{ $s->nomor }}]@endif</li>
            @endforeach
        </ul>
    @endif
@else
    <div class="header">
        <table class="header-table">
            <tr>
                <td style="width: 64px; vertical-align: middle;">
                    <div class="avatar">{{ $initials }}</div>
                </td>
                <td style="vertical-align: middle;">
                    <div class="name">{{ $fullName }}</div>
                    <div class="role-line">{{ $alumni->jurusan->nama ?? ($isKelas12 ? 'Siswa SMK' : 'Lulusan SMK') }} &bull; {{ $cohortSubtitle }}</div>
                    <div class="contact-line">
                        {{ $alumni->user->email ?? '-' }}
                        @if($alumni->user->phone) &nbsp;|&nbsp; {{ $alumni->user->phone }} @endif
                        @if($alumni->kabupaten_kota || $alumni->alamat) &nbsp;|&nbsp; {{ $alumni->kabupaten_kota ?: $alumni->alamat }} @endif
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <table class="main-table">
        <tr>
            <td class="sidebar-col">
                <div class="sec-wrap">
                    <div class="sec-title">Data Pribadi</div>
                    <div class="kv-label">NIS / NISN</div>
                    <div class="kv-val">{{ $alumni->nis ?? '-' }} / {{ $alumni->nisn ?? '-' }}</div>
                    <div class="kv-label">Tempat, Tanggal Lahir</div>
                    <div class="kv-val">{{ $alumni->tempat_lahir ?? '-' }}{{ $alumni->tanggal_lahir ? ', '.$alumni->tanggal_lahir->format('d/m/Y') : '' }}</div>
                    <div class="kv-label">Jenis Kelamin</div>
                    <div class="kv-val">{{ $alumni->jenis_kelamin_label }}</div>
                    <div class="kv-label">Alamat</div>
                    <div class="kv-val">{{ $alumni->alamat ?: '-' }}</div>
                </div>

                <div class="sec-wrap">
                    <div class="sec-title">Pendidikan</div>
                    <div style="font-weight: bold; color: #0f172a;">{{ config('school.name') }}</div>
                    <div class="muted" style="font-size: 9.5px;">{{ $alumni->jurusan->nama ?? '-' }}</div>
                    <div class="muted" style="font-size: 9px;">{{ $eduRightLabel }}</div>

                    @if($alumni->nama_pt)
                        <div style="margin-top: 8px; font-weight: bold; color: #0f172a;">{{ $alumni->nama_pt }}</div>
                        <div class="muted" style="font-size: 9.5px;">{{ $alumni->jurusan_pt ?? 'Program Studi' }}</div>
                        @if($alumni->tahun_mulai_kuliah)
                            <div class="muted" style="font-size: 9px;">Masuk {{ $alumni->tahun_mulai_kuliah }}</div>
                        @endif
                    @endif
                </div>

                <div class="sec-wrap">
                    <div class="sec-title">Keahlian</div>
                    @if(count($skills))
                        <div>
                            @foreach($skills as $sk)
                                <span class="skill-pill">{{ $sk }}</span>
                            @endforeach
                        </div>
                    @else
                        <div class="muted">-</div>
                    @endif
                </div>
            </td>

            <td class="content-col">
                <div class="sec-wrap">
                    <div class="sec-title">Ringkasan Profil</div>
                    <div style="color: #334155;">
                        @if($isKelas12)
                            Siswa aktif Kelas XII {{ config('school.name') }} pada program keahlian <strong>{{ $alumni->jurusan->nama ?? '-' }}</strong>
                            (perkiraan lulus <strong>{{ $alumni->tahun_lulus ?? '-' }}</strong>) dengan bekal praktik kejuruan dan kesiapan kerja profesional.
                        @else
                            Lulusan {{ config('school.name') }} pada program keahlian <strong>{{ $alumni->jurusan->nama ?? '-' }}</strong>
                            angkatan <strong>{{ $alumni->tahun_lulus ?? '-' }}</strong> dengan kesiapan kerja profesional.
                            Status karier saat ini: <strong>{{ $alumni->status_label }}</strong>.
                        @endif
                    </div>
                </div>

                <div class="sec-wrap">
                    <div class="sec-title">Pengalaman Kerja, Magang &amp; Aktivitas</div>
                    @if($alumni->nama_perusahaan || $alumni->pekerjaan)
                        <div class="exp-box">
                            <div style="font-weight: bold; color: #0f172a;">{{ $alumni->posisi ?: ($alumni->pekerjaan ?: 'Karyawan / Praktisi') }}</div>
                            <div class="muted" style="font-size: 9.5px;">{{ $alumni->nama_perusahaan ?: $alumni->status_label }}@if($alumni->tanggal_mulai_kerja) &bull; Mulai {{ $alumni->tanggal_mulai_kerja->format('m/Y') }}@endif</div>
                        </div>
                    @endif

                    @if($experiences->isNotEmpty())
                        @foreach($experiences as $exp)
                            <div class="exp-box">
                                <div style="color: #1e293b;">{{ $exp }}</div>
                            </div>
                        @endforeach
                    @elseif(!$alumni->nama_perusahaan && !$alumni->pekerjaan)
                        <div class="muted">Siap berkontribusi dan belajar cepat di lingkungan kerja industri.</div>
                    @endif
                </div>

                <div class="sec-wrap">
                    <div class="sec-title">Sertifikat &amp; Pelatihan ({{ $certs->count() }})</div>
                    @if($certs->isEmpty())
                        <div class="muted">Belum ada sertifikat dilampirkan.</div>
                    @else
                        @foreach($certs as $s)
                            <div class="cert-row">
                                <div style="font-weight: bold; color: #0f172a;">{{ $s->nama }}</div>
                                <div class="muted" style="font-size: 9px; margin-top: 1px;">
                                    {{ $s->penerbit ?? '-' }}
                                    @if($s->tahun) &bull; {{ $s->tahun }} @endif
                                    @if($s->nomor) &bull; No: {{ $s->nomor }} @endif
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </td>
        </tr>
    </table>
@endif

    <div class="footer-bar">
        Curriculum Vitae resmi diterbitkan melalui {{ config('school.short_name') }} &mdash; {{ config('school.name') }} &bull; Dicetak {{ now()->format('d/m/Y') }}
    </div>

    @foreach($certs as $s)
        @if(!empty($s->preview_data_uri))
            <div style="page-break-before: always; padding-top: 6px;">
                <div style="border-bottom: 2px solid #1d4ed8; padding-bottom: 6px; margin-bottom: 12px;">
                    <div style="font-size: 9px; font-weight: bold; color: #1d4ed8; text-transform: uppercase;">Lampiran Sertifikat Kompetensi</div>
                    <div style="font-size: 13px; font-weight: bold; color: #0f172a;">{{ $s->nama }}</div>
                    <div class="muted" style="font-size: 9.5px;">Penerbit: {{ $s->penerbit ?? '-' }} @if($s->tahun) ({{ $s->tahun }}) @endif @if($s->nomor) &bull; Nomor: {{ $s->nomor }} @endif</div>
                </div>
                <div style="text-align: center; border: 1px solid #cbd5e1; padding: 8px; background: #f8fafc;">
                    <img src="{{ $s->preview_data_uri }}" alt="{{ $s->nama }}" style="max-width: 100%; max-height: 225mm;">
                </div>
            </div>
        @elseif($s->is_pdf)
            <div style="margin-top: 10px; border: 1px solid #cbd5e1; padding: 8px; background: #f8fafc;">
                <strong>Lampiran Dokumen PDF:</strong> {{ $s->nama }} ({{ $s->file_asli ?: basename($s->file_path) }})
            </div>
        @endif
    @endforeach
</body>
</html>
