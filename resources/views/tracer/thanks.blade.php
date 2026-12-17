@extends('layouts.app')
@section('title','Terima Kasih')
@section('content')
<div class="max-w-xl mx-auto">
    <div class="card text-center">
        <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4"><i class="fas fa-check text-green-600 text-2xl"></i></div>
        <h2 class="text-2xl font-bold text-gray-900 mb-2">Terima Kasih</h2>
        <p class="text-gray-600 mb-4">Jawaban tracer study Anda untuk periode <strong>{{ $inv->period->nama }}</strong> telah tersimpan.</p>
        <p class="text-sm text-gray-500">Anda dapat menutup halaman ini. Jika perlu mengubah jawaban, gunakan kembali tautan yang sama.</p>
    </div>
</div>
@endsection
