@extends('layouts.app')
@section('title', ($period->exists ? 'Edit' : 'Buat') . ' Periode Tracer')
@section('content')
<div class="max-w-3xl mx-auto">
    <div class="card">
        <h2 class="text-2xl font-bold text-gray-900 mb-4">{{ $period->exists ? 'Edit' : 'Buat' }} Periode Tracer</h2>
        <form method="POST" action="{{ $period->exists ? route('admin.tracer.update',$period) : route('admin.tracer.store') }}">
            @csrf
            @if($period->exists) @method('PUT') @endif
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="label">Nama Periode *</label>
                    <input class="input" name="nama" value="{{ old('nama',$period->nama) }}" required placeholder="Contoh: Tracer Study Lulusan 2025">
                    @error('nama')<p class="text-red-500 text-sm mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Target Tahun Lulus (opsional)</label>
                    <input class="input" type="number" name="tahun_lulus_target" value="{{ old('tahun_lulus_target',$period->tahun_lulus_target) }}" placeholder="2025">
                </div>
                <div>
                    <label class="label">Aktif</label>
                    <label class="flex items-center mt-2 text-sm"><input type="checkbox" name="is_active" value="1" class="mr-2" {{ old('is_active', $period->exists ? $period->is_active : true) ? 'checked' : '' }}> Periode aktif (bisa diisi alumni)</label>
                </div>
                <div>
                    <label class="label">Mulai</label>
                    <input class="input" type="date" name="mulai" value="{{ old('mulai', optional($period->mulai)->format('Y-m-d')) }}">
                </div>
                <div>
                    <label class="label">Selesai</label>
                    <input class="input" type="date" name="selesai" value="{{ old('selesai', optional($period->selesai)->format('Y-m-d')) }}">
                    @error('selesai')<p class="text-red-500 text-sm mt-1">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-2">
                    <label class="label">Deskripsi</label>
                    <textarea class="input" name="deskripsi" rows="3">{{ old('deskripsi',$period->deskripsi) }}</textarea>
                </div>
            </div>
            <div class="mt-6 flex gap-3">
                <button class="btn-primary" type="submit">Simpan</button>
                <a class="btn-secondary" href="{{ route('admin.tracer.index') }}">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
