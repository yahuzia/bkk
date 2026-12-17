@extends('layouts.app')

@section('title', 'Syarat dan Ketentuan')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="card space-y-4 text-sm text-slate-700 leading-relaxed">
        <h1 class="text-2xl font-bold text-slate-900">Syarat dan Ketentuan</h1>
        <ul class="list-disc pl-5 space-y-2">
            <li>Pengguna wajib memberikan data yang akurat. Pendaftaran alumni divalidasi menggunakan NIS dan NISN yang sah.</li>
            <li>Perusahaan mitra wajib melalui verifikasi staf BKK sebelum dapat menayangkan lowongan kerja ke publik.</li>
            <li>Perusahaan dilarang keras memungut biaya apa pun dari pelamar; pelanggaran dapat mengakibatkan penangguhan akun dan penutupan lowongan.</li>
            <li>Alumni bertanggung jawab atas keaslian dan kebenaran berkas sertifikat yang diunggah secara mandiri.</li>
            <li>BKK berhak menonaktifkan akun yang menyalahgunakan platform atau melanggar ketentuan sekolah.</li>
        </ul>
        <p class="text-slate-600 pt-2 border-t border-slate-100">Kontak resmi BKK: <span class="font-semibold text-slate-900">{{ config('school.bkk_email') }}</span></p>
    </div>
</div>
@endsection
