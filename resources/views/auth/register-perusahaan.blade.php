@extends('layouts.app')

@section('title', 'Daftar Perusahaan')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="card">
        <div class="mb-6 pb-4 border-b border-slate-100">
            <span class="badge badge-green mb-2">Kemitraan Industri &amp; LPK</span>
            <h1 class="text-2xl font-bold text-slate-900">Pendaftaran Mitra Industri / LPK</h1>
            <p class="text-sm text-slate-500 mt-1">Akun mitra (Perusahaan maupun LPK Penyaluran Luar Negeri) akan diverifikasi staf BKK sebelum program/lowongan dapat ditayangkan.</p>
        </div>

        <form method="POST" action="{{ route('register.perusahaan') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5">
                <label class="label mb-2">Jenis Mitra *</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                    <label class="flex items-start gap-2.5 p-2.5 rounded-lg bg-white border border-slate-200 cursor-pointer hover:border-brand-300">
                        <input type="radio" name="jenis_mitra" value="perusahaan" class="mt-0.5 text-brand-600" onchange="toggleLpkFields(false)" {{ old('jenis_mitra', 'perusahaan') === 'perusahaan' ? 'checked' : '' }}>
                        <span>
                            <strong class="block text-slate-900">Perusahaan Industri</strong>
                            <span class="text-slate-500">Rekrutmen dalam negeri &amp; PKL</span>
                        </span>
                    </label>
                    <label class="flex items-start gap-2.5 p-2.5 rounded-lg bg-white border border-slate-200 cursor-pointer hover:border-sky-300">
                        <input type="radio" name="jenis_mitra" value="lpk" class="mt-0.5 text-brand-600" onchange="toggleLpkFields(true)" {{ old('jenis_mitra') === 'lpk' ? 'checked' : '' }}>
                        <span>
                            <strong class="block text-slate-900">LPK / SO Luar Negeri</strong>
                            <span class="text-slate-500">Pelatihan bahasa &amp; penyaluran luar negeri</span>
                        </span>
                    </label>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="label" for="name">Nama Penanggung Jawab *</label>
                    <input class="input" id="name" name="name" value="{{ old('name') }}" required>
                    @error('name')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="email">Email Perusahaan / PIC *</label>
                    <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" required>
                    @error('email')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="phone">No. Telepon *</label>
                    <input class="input" id="phone" name="phone" value="{{ old('phone') }}" required>
                    @error('phone')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="nama_perusahaan">Nama Perusahaan / LPK *</label>
                    <input class="input" id="nama_perusahaan" name="nama_perusahaan" value="{{ old('nama_perusahaan') }}" required>
                    @error('nama_perusahaan')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="nib">NIB (opsional)</label>
                    <input class="input" id="nib" name="nib" value="{{ old('nib') }}">
                </div>
                <div id="lpkFieldsWrap" class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4 bg-sky-50/70 border border-sky-200 rounded-xl p-3.5 {{ old('jenis_mitra') === 'lpk' ? '' : 'hidden' }}">
                    <div>
                        <label class="label" for="nomor_izin_lpk">No. Izin LPK / VIN / SO / P3MI</label>
                        <input class="input" id="nomor_izin_lpk" name="nomor_izin_lpk" value="{{ old('nomor_izin_lpk') }}" placeholder="Contoh: VIN 12345 / Izin SO Kemnaker">
                    </div>
                    <div>
                        <label class="label" for="negara_tujuan">Negara Tujuan Penempatan</label>
                        <input class="input" id="negara_tujuan" name="negara_tujuan" value="{{ old('negara_tujuan') }}" placeholder="Contoh: Jepang, Korea Selatan, Jerman">
                    </div>
                </div>
                <div>
                    <label class="label" for="bidang_usaha">Bidang Usaha</label>
                    <input class="input" id="bidang_usaha" name="bidang_usaha" value="{{ old('bidang_usaha') }}">
                </div>
                <div>
                    <label class="label" for="kota">Kota / Kabupaten</label>
                    <input class="input" id="kota" name="kota" value="{{ old('kota') }}">
                </div>
                <div>
                    <label class="label" for="alamat">Alamat</label>
                    <input class="input" id="alamat" name="alamat" value="{{ old('alamat') }}">
                </div>
                <div>
                    <label class="label" for="nama_pic">Nama PIC Rekrutmen *</label>
                    <input class="input" id="nama_pic" name="nama_pic" value="{{ old('nama_pic') }}" required>
                    @error('nama_pic')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="no_pic">No. HP / WA PIC</label>
                    <input class="input" id="no_pic" name="no_pic" value="{{ old('no_pic') }}">
                </div>
                <div class="md:col-span-2">
                    <label class="label" for="logo">Logo Perusahaan / LPK <span class="text-xs font-normal text-slate-500">(Opsional saat daftar, diperlukan sebelum menayangkan lowongan)</span></label>
                    <input class="input text-xs" type="file" id="logo" name="logo" accept="image/png,image/jpeg,image/webp">
                    @error('logo')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="password">Password *</label>
                    <input class="input" type="password" id="password" name="password" required>
                    @error('password')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="password_confirmation">Konfirmasi Password *</label>
                    <input class="input" type="password" id="password_confirmation" name="password_confirmation" required>
                </div>
            </div>

            <div>
                <label class="flex items-start gap-2.5 text-sm text-slate-600">
                    <input type="checkbox" name="data_consent" value="1" class="mt-1 rounded border-slate-300 text-brand-600" required {{ old('data_consent') ? 'checked' : '' }}>
                    <span>Saya menyetujui <a href="{{ route('syarat-ketentuan') }}" class="text-brand-600 hover:underline font-medium">Syarat &amp; Ketentuan</a> dan <a href="{{ route('kebijakan-privasi') }}" class="text-brand-600 hover:underline font-medium">Kebijakan Privasi</a>, termasuk larangan memungut biaya dari pelamar.</span>
                </label>
                @error('data_consent')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2">
                <button type="submit" class="btn-primary bg-emerald-600 hover:bg-emerald-700 py-2.5 px-6">Daftar sebagai Mitra</button>
                <p class="text-sm text-slate-500">Sudah punya akun? <a href="{{ route('login') }}" class="text-brand-600 hover:underline font-semibold">Masuk</a></p>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function toggleLpkFields(isLpk) {
    const el = document.getElementById('lpkFieldsWrap');
    if (el) el.classList.toggle('hidden', !isLpk);
}
</script>
@endpush
