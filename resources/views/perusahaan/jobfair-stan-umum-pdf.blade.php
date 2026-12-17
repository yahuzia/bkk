<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Profil Pelamar Umum - {{ $participant->nama_peserta ?? 'Peserta' }}</title>
<style>
@page { margin: 18mm; }
body { font-family: DejaVu Sans, Arial, sans-serif; color: #0f172a; font-size: 11px; line-height: 1.5; }
.header { border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 16px; }
.title { font-size: 16px; font-weight: bold; }
.sub { font-size: 11px; color: #475569; margin-top: 2px; }
table { width: 100%; border-collapse: collapse; margin-top: 10px; }
th, td { border: 1px solid #cbd5e1; padding: 7px 9px; text-align: left; }
th { width: 32%; background: #f8fafc; color: #334155; }
</style>
</head>
<body>
    <div class="header">
        <div class="title">{{ $participant->nama_peserta }}</div>
        <div class="sub">Peserta Umum Job Fair &bull; {{ $application->company->jobFair->nama ?? '-' }} &bull; Kode Tiket: {{ $participant->token }}</div>
    </div>
    <table>
        <tr><th>Kategori Peserta</th><td>Peserta Umum (Non-Alumni)</td></tr>
        <tr><th>Posisi Dilamar</th><td>{{ $application->posisi_dilamar ?: '-' }}</td></tr>
        <tr><th>No. Antrean Stan</th><td>{{ $application->nomor_antrean ? '#'.$application->nomor_antrean : '-' }} ({{ $application->status_label }})</td></tr>
        <tr><th>NIK / No. Identitas</th><td>{{ $participant->umum_nik ?: '-' }}</td></tr>
        <tr><th>No. HP / WhatsApp</th><td>{{ $participant->umum_phone ?: '-' }}</td></tr>
        <tr><th>Email</th><td>{{ $participant->umum_email ?: '-' }}</td></tr>
        <tr><th>Pendidikan Terakhir</th><td>{{ $participant->umum_pendidikan ?: '-' }}</td></tr>
        <tr><th>Asal Sekolah / Domisili</th><td>{{ $participant->umum_asal_sekolah ?: '-' }}</td></tr>
        <tr><th>Keahlian / Minat</th><td>{{ $participant->umum_keahlian ?: '-' }}</td></tr>
    </table>
</body>
</html>
