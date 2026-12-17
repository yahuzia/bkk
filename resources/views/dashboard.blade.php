@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="card">
        <h2 class="text-2xl font-bold text-gray-900 mb-2">Dashboard</h2>
        <p class="text-gray-600">Anda sudah masuk. Silakan pilih menu sesuai peran Anda.</p>
        <div class="mt-6">
            <a href="{{ route('home') }}" class="btn-secondary">Ke Beranda</a>
        </div>
    </div>
</div>
@endsection
