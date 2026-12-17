@extends('layouts.app')

@section('title', 'Perbarui Kontak Alumni')

@section('content')
<div class="max-w-xl mx-auto">
    <div class="card">
        <span class="badge badge-blue mb-2">Pembaruan Kontak Mandiri</span>
        <h1 class="text-2xl font-bold text-slate-900 mb-1">{{ $alumni->user->name ?? 'Alumni' }}</h1>
        <p class="text-sm text-slate-500 mb-5">{{ $alumni->jurusan->nama ?? '-' }} &middot; Lulus {{ $alumni->tahun_lulus }}</p>

        <form method="POST" action="{{ route('alumni.contact.update', $token) }}" class="space-y-4">
            @csrf
            <div>
                <label class="label">No. HP / WhatsApp Aktif *</label>
                <input class="input" name="phone" value="{{ old('phone', $alumni->user->phone ?? '') }}" required>
                @error('phone')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">Email Aktif *</label>
                <input class="input" type="email" name="email" value="{{ old('email', $alumni->user->email ?? '') }}" required>
                @error('email')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">Alamat Domisili Saat Ini</label>
                <input class="input" name="alamat" value="{{ old('alamat', $alumni->alamat) }}">
            </div>
            <div>
                <label class="label">Status Saat Ini *</label>
                <select class="input" name="status" required>
                    @foreach(['bekerja' => 'Bekerja', 'kuliah' => 'Kuliah', 'wirausaha' => 'Wirausaha', 'belum_bekerja' => 'Belum Bekerja', 'lainnya' => 'Lainnya'] as $v => $l)
                        <option value="{{ $v }}" {{ old('status', $alumni->status) == $v ? 'selected' : '' }}>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="label">Nama Perusahaan / Kampus / Usaha</label>
                    <input class="input" name="nama_perusahaan" value="{{ old('nama_perusahaan', $alumni->nama_perusahaan) }}">
                </div>
                <div>
                    <label class="label">Posisi / Jabatan</label>
                    <input class="input" name="posisi" value="{{ old('posisi', $alumni->posisi) }}">
                </div>
            </div>
            <button type="submit" class="btn-primary w-full">Simpan Pembaruan Kontak</button>
        </form>
    </div>
</div>
@endsection
