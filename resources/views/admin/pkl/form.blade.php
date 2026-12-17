@extends('layouts.app')
@section('title', ($pkl->exists?'Edit':'Tambah').' PKL')
@section('content')
<div class="max-w-3xl mx-auto"><div class="card">
    <h2 class="text-2xl font-bold text-gray-900 mb-4">{{ $pkl->exists?'Edit':'Tambah' }} Data PKL</h2>
    <form method="POST" action="{{ $pkl->exists ? route('admin.pkl.update',$pkl) : route('admin.pkl.store') }}">
        @csrf @if($pkl->exists) @method('PUT') @endif
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="md:col-span-2"><label class="label">Nama Siswa *</label><input class="input" name="nama_siswa" value="{{ old('nama_siswa',$pkl->nama_siswa) }}" required></div>
            <div><label class="label">NIS</label><input class="input" name="nis" value="{{ old('nis',$pkl->nis) }}"></div>
            <div><label class="label">Kelas</label><input class="input" name="kelas" value="{{ old('kelas',$pkl->kelas) }}"></div>
            <div><label class="label">Jurusan</label><select class="input" name="jurusan_id"><option value="">-</option>@foreach($jurusans as $j)<option value="{{ $j->id }}" {{ old('jurusan_id',$pkl->jurusan_id)==$j->id?'selected':'' }}>{{ $j->nama }}</option>@endforeach</select></div>
            <div><label class="label">Perusahaan Mitra</label><select class="input" name="perusahaan_id"><option value="">- Manual -</option>@foreach($perusahaans as $p)<option value="{{ $p->id }}" {{ old('perusahaan_id',$pkl->perusahaan_id)==$p->id?'selected':'' }}>{{ $p->nama_perusahaan }}</option>@endforeach</select></div>
            <div class="md:col-span-2"><label class="label">Nama Perusahaan (manual)</label><input class="input" name="nama_perusahaan" value="{{ old('nama_perusahaan',$pkl->nama_perusahaan) }}"></div>
            <div><label class="label">Pembimbing Sekolah</label><input class="input" name="pembimbing_sekolah" value="{{ old('pembimbing_sekolah',$pkl->pembimbing_sekolah) }}"></div>
            <div><label class="label">Pembimbing Industri</label><input class="input" name="pembimbing_industri" value="{{ old('pembimbing_industri',$pkl->pembimbing_industri) }}"></div>
            <div><label class="label">Tanggal Mulai</label><input class="input" type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', optional($pkl->tanggal_mulai)->format('Y-m-d')) }}"></div>
            <div><label class="label">Tanggal Selesai</label><input class="input" type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', optional($pkl->tanggal_selesai)->format('Y-m-d')) }}"></div>
            <div><label class="label">Status</label><select class="input" name="status">@foreach(['berjalan'=>'Berjalan','selesai'=>'Selesai','dibatalkan'=>'Dibatalkan'] as $v=>$l)<option value="{{ $v }}" {{ old('status',$pkl->status?:'berjalan')==$v?'selected':'' }}>{{ $l }}</option>@endforeach</select></div>
            <div class="md:col-span-2"><label class="label">Catatan</label><textarea class="input" name="catatan" rows="3">{{ old('catatan',$pkl->catatan) }}</textarea></div>
        </div>
        <div class="mt-6 flex gap-3"><button class="btn-primary" type="submit">Simpan</button><a class="btn-secondary" href="{{ route('admin.pkl.index') }}">Batal</a></div>
    </form>
</div></div>
@endsection
