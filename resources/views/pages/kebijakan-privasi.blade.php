@extends('layouts.app')

@section('title', 'Kebijakan Privasi')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="card space-y-4 text-sm text-slate-700 leading-relaxed">
        <h1 class="text-2xl font-bold text-slate-900">Kebijakan Privasi</h1>
        <p>{{ config('school.name') }} melalui layanan Bursa Kerja Khusus (BKK) mengelola data pribadi alumni, siswa tingkat akhir, dan perusahaan mitra untuk keperluan tracer study, penyaluran kerja, job fair, dan pelaporan pendidikan.</p>
        <div>
            <h2 class="font-bold text-slate-900 mb-1">1. Data yang Dikumpulkan</h2>
            <p>Nama, NIS/NISN, kontak, program keahlian/jurusan, tahun lulus, status setelah lulus, pengalaman kerja/kuliah, serta sertifikat yang diunggah secara mandiri oleh alumni.</p>
        </div>
        <div>
            <h2 class="font-bold text-slate-900 mb-1">2. Penggunaan &amp; Pembatasan Akses Data</h2>
            <p>Data digunakan untuk pelaksanaan tracer study, rekomendasi dan penyaluran kerja, komunikasi kegiatan BKK, dan laporan agregat kepada pimpinan sekolah maupun dinas terkait. Informasi sensitif seperti penghasilan tidak pernah ditampilkan kepada perusahaan mitra.</p>
        </div>
        <div>
            <h2 class="font-bold text-slate-900 mb-1">3. Keamanan Berkas Sertifikat</h2>
            <p>Berkas sertifikat disimpan di penyimpanan privat dan hanya dapat diakses oleh pemilik sertifikat, staf BKK yang berwenang, serta perusahaan tujuan tempat alumni mengirimkan lamaran.</p>
        </div>
        <div>
            <h2 class="font-bold text-slate-900 mb-1">4. Hak Pemilik Data</h2>
            <p>Alumni dapat memperbarui profil kapan saja, mengatur izin keterlihatan profil bagi perusahaan, atau meminta koreksi/penghapusan data melalui kontak resmi BKK di {{ config('school.bkk_email') }}.</p>
        </div>
    </div>
</div>
@endsection
