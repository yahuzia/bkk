@extends('layouts.app')
@section('title', $perusahaan->exists ? 'Edit Perusahaan / LPK' : 'Tambah Perusahaan / LPK')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold">{{ $perusahaan->exists ? 'Edit Perusahaan / LPK Mitra' : 'Tambah Perusahaan / LPK Mitra' }}</h1>
        <p class="text-sm text-slate-500">
            {{ $perusahaan->exists ? 'Perbarui profil mitra industri/LPK, status verifikasi, PIC, dan akun login perusahaan.' : 'Daftarkan perusahaan industri atau LPK penyalur luar negeri beserta akun loginnya.' }}
        </p>
    </div>
    <a href="{{ route('admin.perusahaan.index') }}" class="btn-secondary">Kembali</a>
</div>

@if($errors->any())
    <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
        <ul class="list-disc list-inside space-y-0.5">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST"
      action="{{ $perusahaan->exists ? route('admin.perusahaan.update', $perusahaan) : route('admin.perusahaan.store') }}"
      enctype="multipart/form-data"
      class="card space-y-6 max-w-4xl">
    @csrf
    @if($perusahaan->exists) @method('PUT') @endif

    <div>
        <h2 class="font-semibold text-base text-slate-800 border-b border-slate-100 pb-2 mb-4">Profil Mitra Industri / LPK</h2>
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="label">Nama Perusahaan / LPK <span class="text-rose-600">*</span></label>
                <input name="nama_perusahaan" value="{{ old('nama_perusahaan', $perusahaan->nama_perusahaan) }}" required class="input">
            </div>
            <div>
                <label class="label">Jenis Mitra <span class="text-rose-600">*</span></label>
                <select name="jenis_mitra" id="jenis_mitra_select" required class="input" onchange="toggleLpkFields(this.value)">
                    <option value="perusahaan" @selected(old('jenis_mitra', $perusahaan->jenis_mitra) === 'perusahaan')>Perusahaan Industri (Dalam Negeri)</option>
                    <option value="lpk" @selected(old('jenis_mitra', $perusahaan->jenis_mitra) === 'lpk')>LPK / Penyaluran Luar Negeri</option>
                </select>
            </div>
            <div>
                <label class="label">NIB</label>
                <input name="nib" value="{{ old('nib', $perusahaan->nib) }}" class="input">
            </div>
            <div>
                <label class="label">Bidang Usaha</label>
                <input name="bidang_usaha" value="{{ old('bidang_usaha', $perusahaan->bidang_usaha) }}" class="input">
            </div>
            <div id="lpk_izin_wrap" class="{{ old('jenis_mitra', $perusahaan->jenis_mitra) === 'lpk' ? '' : 'hidden' }}">
                <label class="label">Nomor Izin LPK / SO / P3MI</label>
                <input name="nomor_izin_lpk" value="{{ old('nomor_izin_lpk', $perusahaan->nomor_izin_lpk) }}" class="input">
            </div>
            <div id="lpk_negara_wrap" class="{{ old('jenis_mitra', $perusahaan->jenis_mitra) === 'lpk' ? '' : 'hidden' }}">
                <label class="label">Negara Tujuan Penyaluran</label>
                <input name="negara_tujuan" value="{{ old('negara_tujuan', $perusahaan->negara_tujuan) }}" placeholder="Misal: Jepang, Korea Selatan" class="input">
            </div>
            <div>
                <label class="label">Kota / Kabupaten</label>
                <input name="kota" value="{{ old('kota', $perusahaan->kota) }}" class="input">
            </div>
            <div>
                <label class="label">Provinsi</label>
                <input name="provinsi" value="{{ old('provinsi', $perusahaan->provinsi) }}" class="input">
            </div>
            <div>
                <label class="label">Website</label>
                <input name="website" value="{{ old('website', $perusahaan->website) }}" placeholder="https://..." class="input">
            </div>
            <div>
                <label class="label">Status Verifikasi BKK <span class="text-rose-600">*</span></label>
                <select name="status_verifikasi" required class="input">
                    <option value="disetujui" @selected(old('status_verifikasi', $perusahaan->status_verifikasi) === 'disetujui')>Disetujui</option>
                    <option value="pending" @selected(old('status_verifikasi', $perusahaan->status_verifikasi) === 'pending')>Menunggu</option>
                    <option value="ditolak" @selected(old('status_verifikasi', $perusahaan->status_verifikasi) === 'ditolak')>Ditolak</option>
                </select>
            </div>
        </div>
        <div class="mt-4">
            <label class="label">Alamat Lengkap</label>
            <textarea name="alamat" rows="2" class="input">{{ old('alamat', $perusahaan->alamat) }}</textarea>
        </div>
        <div class="mt-4">
            <label class="label">Logo Perusahaan / LPK (Opsional, otomatis dikompres WebP)</label>
            @if($perusahaan->logo_path)
                <div class="flex flex-wrap items-center gap-4 mb-2">
                    <img src="{{ route('media.show', $perusahaan->logo_path) }}" alt="Logo {{ $perusahaan->nama_perusahaan }}" class="w-16 h-16 rounded-xl object-contain bg-white border border-slate-200 p-1">
                    <label class="inline-flex items-center gap-2 text-xs text-rose-700">
                        <input type="checkbox" name="remove_logo" value="1">
                        <span>Hapus logo saat ini</span>
                    </label>
                </div>
            @endif
            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="input text-xs">
        </div>
        <div class="mt-4">
            <label class="label">Deskripsi Perusahaan</label>
            <textarea name="deskripsi" rows="3" class="input">{{ old('deskripsi', $perusahaan->deskripsi) }}</textarea>
        </div>
    </div>

    <div>
        <h2 class="font-semibold text-base text-slate-800 border-b border-slate-100 pb-2 mb-4">Kontak PIC &amp; Akun Login Perusahaan</h2>
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="label">Nama PIC</label>
                <input name="nama_pic" value="{{ old('nama_pic', $perusahaan->nama_pic) }}" class="input">
            </div>
            <div>
                <label class="label">Jabatan PIC</label>
                <input name="jabatan_pic" value="{{ old('jabatan_pic', $perusahaan->jabatan_pic) }}" class="input">
            </div>
            <div>
                <label class="label">No. HP / Telp PIC</label>
                <input name="no_pic" value="{{ old('no_pic', $perusahaan->no_pic) }}" class="input">
            </div>
            <div>
                <label class="label">Email PIC</label>
                <input type="email" name="email_pic" value="{{ old('email_pic', $perusahaan->email_pic) }}" class="input">
            </div>
            <div>
                <label class="label">Email Login Akun <span class="text-rose-600">*</span></label>
                <input type="email" name="user_email" value="{{ old('user_email', $perusahaan->user?->email ?? $perusahaan->email_pic) }}" required class="input">
            </div>
            <div>
                <label class="label">No. HP Akun</label>
                <input name="user_phone" value="{{ old('user_phone', $perusahaan->user?->phone ?? $perusahaan->no_pic) }}" class="input">
            </div>
            <div>
                <label class="label">Password {{ $perusahaan->exists ? '(Opsional, kosongkan jika tetap)' : '(Opsional, kosongkan = acak otomatis)' }}</label>
                <input type="password" name="password" placeholder="{{ $perusahaan->exists ? 'Kosongkan jika tidak mengubah password' : 'Kosongkan = acak otomatis (min 8 kar.)' }}" class="input">
            </div>
            <div class="flex items-end pb-2">
                <label class="inline-flex items-center gap-2 text-sm">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $perusahaan->exists ? ($perusahaan->user?->is_active ?? true) : true))>
                    Akun Aktif Bisa Login
                </label>
            </div>
        </div>
    </div>

    <div class="flex items-center gap-3 pt-2">
        <button type="submit" class="btn-primary">{{ $perusahaan->exists ? 'Simpan Perubahan' : 'Simpan Perusahaan / LPK' }}</button>
        <a href="{{ route('admin.perusahaan.index') }}" class="btn-secondary">Batal</a>
    </div>
</form>

<script>
function toggleLpkFields(val) {
    var show = val === 'lpk';
    document.getElementById('lpk_izin_wrap').classList.toggle('hidden', !show);
    document.getElementById('lpk_negara_wrap').classList.toggle('hidden', !show);
}
</script>
@endsection
