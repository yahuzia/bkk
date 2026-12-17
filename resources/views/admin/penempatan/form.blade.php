@extends('layouts.app')
@section('title', ($penempatan->exists?'Edit':'Catat').' Penempatan')
@section('content')
<div class="max-w-3xl mx-auto"><div class="card">
    <h2 class="text-2xl font-bold text-gray-900 mb-4">{{ $penempatan->exists?'Edit':'Catat' }} Penempatan</h2>
    <form method="POST" action="{{ $penempatan->exists ? route('admin.penempatan.update',$penempatan) : route('admin.penempatan.store') }}">
        @csrf @if($penempatan->exists) @method('PUT') @endif
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="md:col-span-2">
                <label class="label">Alumni *</label>
                <select class="input" name="alumni_id" required>
                    <option value="">- Pilih alumni -</option>
                    @foreach($alumnis as $a)
                        <option value="{{ $a->id }}" {{ old('alumni_id',$penempatan->alumni_id)==$a->id?'selected':'' }}>{{ $a->user->name ?? '-' }} ({{ $a->nisn }} - {{ $a->jurusan->nama ?? '' }} {{ $a->tahun_lulus }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Perusahaan Mitra (opsional)</label>
                <select class="input" name="perusahaan_id">
                    <option value="">- Bukan mitra / isi manual -</option>
                    @foreach($perusahaans as $p)
                        <option value="{{ $p->id }}" {{ old('perusahaan_id',$penempatan->perusahaan_id)==$p->id?'selected':'' }}>{{ $p->nama_perusahaan }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Nama Perusahaan (manual)</label>
                <input class="input" name="nama_perusahaan" value="{{ old('nama_perusahaan',$penempatan->nama_perusahaan) }}" placeholder="Isi jika bukan mitra terdaftar">
            </div>
            <div>
                <label class="label">Posisi *</label>
                <input class="input" name="posisi" value="{{ old('posisi',$penempatan->posisi) }}" required>
            </div>
            <div>
                <label class="label">Tanggal Mulai</label>
                <input class="input" type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', optional($penempatan->tanggal_mulai)->format('Y-m-d')) }}">
            </div>
            <div>
                <label class="label">Sumber</label>
                <select class="input" name="sumber">
                    @foreach(['bkk'=>'BKK','mandiri'=>'Mandiri','jobfair'=>'Job Fair','lainnya'=>'Lainnya'] as $v=>$l)
                        <option value="{{ $v }}" {{ old('sumber',$penempatan->sumber)==$v?'selected':'' }}>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="label">Catatan</label>
                <textarea class="input" name="catatan" rows="3">{{ old('catatan',$penempatan->catatan) }}</textarea>
            </div>
        </div>
        <div class="mt-6 flex gap-3"><button class="btn-primary" type="submit">Simpan</button><a class="btn-secondary" href="{{ route('admin.penempatan.index') }}">Batal</a></div>
    </form>
</div></div>
@endsection
