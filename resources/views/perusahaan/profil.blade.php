@extends('layouts.app')
@section('title', $perusahaan->is_lpk ? 'Profil LPK' : 'Profil Perusahaan')
@section('content')
<div class="max-w-3xl mx-auto">
    <div class="card">
        <h2 class="text-2xl font-bold text-gray-900 mb-1">{{ $perusahaan->is_lpk ? 'Profil & Izin LPK / SO Luar Negeri' : 'Profil Perusahaan' }}</h2>
        <p class="text-gray-600 mb-6">Lengkapi profil agar staf BKK dapat memverifikasi {{ $perusahaan->is_lpk ? 'LPK' : 'perusahaan' }} Anda.</p>
        <form method="POST" action="{{ route('perusahaan.profil.update') }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="label">Nama Perusahaan / LPK *</label>
                    <input class="input" name="nama_perusahaan" value="{{ old('nama_perusahaan', $perusahaan->nama_perusahaan) }}" required>
                </div>
                <div>
                    <label class="label">Jenis Mitra</label>
                    <select class="input" name="jenis_mitra">
                        <option value="perusahaan" {{ old('jenis_mitra', $perusahaan->jenis_mitra ?: 'perusahaan') === 'perusahaan' ? 'selected' : '' }}>Perusahaan Industri</option>
                        <option value="lpk" {{ old('jenis_mitra', $perusahaan->jenis_mitra) === 'lpk' ? 'selected' : '' }}>LPK / SO (Penyaluran Luar Negeri)</option>
                    </select>
                </div>
                <div>
                    <label class="label">NIB (Nomor Induk Berusaha)</label>
                    <input class="input" name="nib" value="{{ old('nib', $perusahaan->nib) }}" placeholder="Opsional, untuk data MoU">
                </div>
                <div>
                    <label class="label">No. Izin LPK / VIN / SO / P3MI (khusus LPK)</label>
                    <input class="input" name="nomor_izin_lpk" value="{{ old('nomor_izin_lpk', $perusahaan->nomor_izin_lpk) }}" placeholder="Contoh: Izin SO / VIN Kemnaker">
                </div>
                <div>
                    <label class="label">Negara Tujuan (khusus LPK Luar Negeri)</label>
                    <input class="input" name="negara_tujuan" value="{{ old('negara_tujuan', $perusahaan->negara_tujuan) }}" placeholder="Contoh: Jepang, Korea Selatan">
                </div>
                <div>
                    <label class="label">Bidang Usaha</label>
                    <input class="input" name="bidang_usaha" value="{{ old('bidang_usaha', $perusahaan->bidang_usaha) }}">
                </div>
                <div class="md:col-span-2">
                    <label class="label">Website</label>
                    <input class="input" name="website" value="{{ old('website', $perusahaan->website) }}" placeholder="https://...">
                </div>
                <div class="md:col-span-2">
                    <label class="label">Alamat</label>
                    <input class="input" name="alamat" value="{{ old('alamat', $perusahaan->alamat) }}">
                </div>
                <div>
                    <label class="label">Kota</label>
                    <input class="input" name="kota" value="{{ old('kota', $perusahaan->kota) }}">
                </div>
                <div>
                    <label class="label">Provinsi</label>
                    <input class="input" name="provinsi" value="{{ old('provinsi', $perusahaan->provinsi) }}">
                </div>
                <div>
                    <label class="label">Nama PIC *</label>
                    <input class="input" name="nama_pic" value="{{ old('nama_pic', $perusahaan->nama_pic) }}" required>
                </div>
                <div>
                    <label class="label">Jabatan PIC</label>
                    <input class="input" name="jabatan_pic" value="{{ old('jabatan_pic', $perusahaan->jabatan_pic) }}">
                </div>
                <div>
                    <label class="label">No. PIC</label>
                    <input class="input" name="no_pic" value="{{ old('no_pic', $perusahaan->no_pic) }}">
                </div>
                <div>
                    <label class="label">Email PIC</label>
                    <input class="input" type="email" name="email_pic" value="{{ old('email_pic', $perusahaan->email_pic) }}">
                </div>
                <div class="md:col-span-2">
                    <label class="label">Logo Perusahaan / LPK <span class="text-xs font-normal text-amber-700">(Diperlukan sebelum menayangkan lowongan kerja)</span></label>
                    @if($perusahaan->logo_path)
                        <div class="flex flex-wrap items-center gap-4 mb-2">
                            <img src="{{ route('media.show', $perusahaan->logo_path) }}" alt="Logo {{ $perusahaan->nama_perusahaan }}" class="w-16 h-16 rounded-xl object-contain bg-white border border-slate-200 p-1">
                            <label class="inline-flex items-center gap-2 text-xs text-rose-700">
                                <input type="checkbox" name="remove_logo" value="1">
                                <span>Hapus logo saat ini</span>
                            </label>
                        </div>
                    @endif
                    <input class="input text-xs" type="file" name="logo" accept="image/png,image/jpeg,image/webp">
                    <p class="text-[11px] text-slate-500 mt-1">Format JPG/PNG/WebP maks. 2 MB (otomatis dikompres ke WebP agar ringan). Akan tampil pada kartu lowongan kerja Anda.</p>
                    @error('logo')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-2">
                    <label class="label">Deskripsi Perusahaan</label>
                    <textarea class="input" name="deskripsi" rows="4">{{ old('deskripsi', $perusahaan->deskripsi) }}</textarea>
                </div>
            </div>
            <div class="mt-6 flex gap-3">
                <button class="btn-primary" type="submit">Simpan</button>
                <a class="btn-secondary" href="{{ route('perusahaan.dashboard') }}">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
