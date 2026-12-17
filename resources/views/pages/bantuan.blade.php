@extends('layouts.app')

@section('title', 'Pusat Bantuan & FAQ')

@section('content')
<div class="max-w-3xl mx-auto space-y-5">
    <div class="card">
        <span class="badge badge-blue mb-2">Pusat Bantuan</span>
        <h1 class="text-2xl font-bold text-slate-900">Pertanyaan yang Sering Diajukan (FAQ)</h1>
        <p class="text-sm text-slate-600 mt-1">Panduan cepat penggunaan layanan BKK untuk alumni, siswa kelas 12, dan perusahaan mitra.</p>
    </div>

    <div class="space-y-3">
        <div class="card">
            <h2 class="text-sm font-bold text-slate-900">Bagaimana cara mendaftar jika data saya sudah diimpor sekolah?</h2>
            <p class="text-xs sm:text-sm text-slate-600 mt-1">Buka halaman <a href="{{ route('register.alumni') }}" class="text-brand-600 underline">Daftar Alumni</a>, masukkan NIS dan NISN Anda sesuai data sekolah beserta email dan password baru. Sistem otomatis mengaktifkan akun Anda.</p>
        </div>
        <div class="card">
            <h2 class="text-sm font-bold text-slate-900">Apakah mengisi Tracer Study harus login?</h2>
            <p class="text-xs sm:text-sm text-slate-600 mt-1">Tidak harus. Anda cukup membuka tautan unik yang dibagikan staf BKK atau wali kelas melalui email/pesan, lalu mengisi kuesioner langsung dari ponsel (bisa disimpan sementara sebagai draft).</p>
        </div>
        <div class="card">
            <h2 class="text-sm font-bold text-slate-900">Bagaimana perusahaan memasang lowongan di BKK?</h2>
            <p class="text-xs sm:text-sm text-slate-600 mt-1">Daftarkan perusahaan di <a href="{{ route('register.perusahaan') }}" class="text-brand-600 underline">Daftar Perusahaan</a>. Setelah diverifikasi sekali oleh staf BKK, perusahaan dapat menayangkan lowongan langsung serta mengelola pelamar.</p>
        </div>
        <div class="card">
            <h2 class="text-sm font-bold text-slate-900">Apakah pelamar dikenakan biaya rekrutmen?</h2>
            <p class="text-xs sm:text-sm text-slate-600 mt-1">Tidak. Seluruh layanan BKK dan rekrutmen mitra resmi <strong>gratis tanpa pungutan biaya</strong>. Jika menemukan indikasi pungutan ilegal, gunakan tombol <strong>Laporkan Lowongan</strong> pada halaman detail lowongan.</p>
        </div>
    </div>
</div>
@endsection
