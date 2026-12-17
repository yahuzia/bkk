@extends('layouts.app')
@section('title','Tracer Study')
@section('content')
<div class="max-w-xl mx-auto">
    <div class="card text-center">
        <h2 class="text-2xl font-bold text-gray-900 mb-2">Tracer Study Tidak Aktif</h2>
        <p class="text-gray-600">Periode tracer "{{ $period->nama }}" sedang tidak aktif atau sudah ditutup. Hubungi BKK jika Anda perlu bantuan.</p>
    </div>
</div>
@endsection
