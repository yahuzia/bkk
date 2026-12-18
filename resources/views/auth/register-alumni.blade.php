@extends('layouts.app')

@section('title', 'Daftar Siswa Kelas 12 & Alumni - BKK Sekolah')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="card">
        <div class="text-center mb-6">
            <h2 class="text-2xl font-bold text-slate-900">Pendaftaran Siswa Kelas 12 &amp; Alumni</h2>
            <p class="text-slate-600 mt-2 text-sm">Pilih status Anda terlebih dahulu, lalu daftar akun baru atau aktifkan akun hasil impor sekolah dengan NIS &amp; NISN.</p>
        </div>

        <form method="POST" action="{{ route('register.alumni') }}">
            @csrf

            <div class="mb-6">
                <label class="block text-sm font-semibold text-slate-800 mb-2">Anda mendaftar sebagai? <span class="text-rose-600">*</span></label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label id="cardStatusSiswa" class="flex items-start gap-3 p-3.5 rounded-xl border-2 cursor-pointer transition border-slate-200 hover:border-brand-300">
                        <input type="radio" name="is_siswa_kelas_12" value="1" class="mt-1 text-brand-600" {{ old('is_siswa_kelas_12') === '1' ? 'checked' : '' }} onchange="updateStatusPendaftar()">
                        <div>
                            <div class="font-bold text-sm text-slate-900">Siswa Kelas 12</div>
                            <div class="text-xs text-slate-500 mt-0.5">Masih aktif sekolah (calon lulusan) yang ingin ikut lowongan / job fair.</div>
                        </div>
                    </label>
                    <label id="cardStatusAlumni" class="flex items-start gap-3 p-3.5 rounded-xl border-2 cursor-pointer transition border-slate-200 hover:border-brand-300">
                        <input type="radio" name="is_siswa_kelas_12" value="0" class="mt-1 text-brand-600" {{ old('is_siswa_kelas_12', '0') === '0' ? 'checked' : '' }} onchange="updateStatusPendaftar()">
                        <div>
                            <div class="font-bold text-sm text-slate-900">Alumni (Sudah Lulus)</div>
                            <div class="text-xs text-slate-500 mt-0.5">Lulusan tahun sebelumnya hingga angkatan lama.</div>
                        </div>
                    </label>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <!-- Data Diri -->
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Data Diri</h3>
                    
                    <div class="mb-4">
                        <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap *</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name') }}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            required
                        >
                        @error('name')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email *</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            required
                        >
                        @error('email')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="phone" class="block text-sm font-medium text-gray-700 mb-1">Nomor Telepon *</label>
                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            value="{{ old('phone') }}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            required
                        >
                        @error('phone')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="mb-4">
                        <label for="tanggal_lahir" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Lahir <span id="tglLahirReq" class="text-xs text-slate-400">(wajib bila lupa NIS/NISN)</span></label>
                        <input
                            type="date"
                            id="tanggal_lahir"
                            name="tanggal_lahir"
                            value="{{ old('tanggal_lahir') }}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        >
                        @error('tanggal_lahir')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Data Sekolah -->
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Data Sekolah</h3>

                    <label id="lupaNisWrap" class="flex items-start gap-2.5 p-3 rounded-xl bg-amber-50 border border-amber-200 mb-4 cursor-pointer text-xs text-amber-950">
                        <input type="checkbox" id="lupa_nis_nisn" name="lupa_nis_nisn" value="1" class="mt-0.5 rounded border-amber-400 text-amber-600" {{ old('lupa_nis_nisn') ? 'checked' : '' }} onchange="toggleLupaNis()">
                        <span>
                            <strong class="block">Saya lupa NIS / NISN (Alumni Angkatan Lama)</strong>
                            <span class="text-amber-800">Akun tetap aktif langsung tanpa NIS/NISN dan akan diverifikasi datanya oleh staf BKK.</span>
                        </span>
                    </label>
                    
                    <div id="nisGroup" class="mb-4">
                        <label for="nis" class="block text-sm font-medium text-gray-700 mb-1">NIS <span id="nisReqMark">*</span></label>
                        <input
                            type="text"
                            id="nis"
                            name="nis"
                            value="{{ old('nis') }}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            {{ old('lupa_nis_nisn') ? '' : 'required' }}
                        >
                        @error('nis')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div id="nisnGroup" class="mb-4">
                        <label for="nisn" class="block text-sm font-medium text-gray-700 mb-1">NISN <span id="nisnReqMark">*</span></label>
                        <input
                            type="text"
                            id="nisn"
                            name="nisn"
                            value="{{ old('nisn') }}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            {{ old('lupa_nis_nisn') ? '' : 'required' }}
                        >
                        @error('nisn')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="jurusan_id" class="block text-sm font-medium text-gray-700 mb-1">Jurusan *</label>
                        <select
                            id="jurusan_id"
                            name="jurusan_id"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            required
                        >
                            <option value="">Pilih Jurusan</option>
                            @foreach($jurusans as $jurusan)
                                <option value="{{ $jurusan->id }}" {{ old('jurusan_id') == $jurusan->id ? 'selected' : '' }}>
                                    {{ $jurusan->nama }} ({{ $jurusan->kode }})
                                </option>
                            @endforeach
                        </select>
                        @error('jurusan_id')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="tahun_lulus" id="tahunLulusLabel" class="block text-sm font-medium text-gray-700 mb-1">Tahun Lulus / Perkiraan Lulus *</label>
                        <input
                            type="number"
                            id="tahun_lulus"
                            name="tahun_lulus"
                            value="{{ old('tahun_lulus', date('Y')) }}"
                            min="2000"
                            max="{{ date('Y') + 1 }}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            required
                        >
                        @error('tahun_lulus')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Password -->
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Password</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password *</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            required
                        >
                        @error('password')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Konfirmasi Password *</label>
                        <input
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            required
                        >
                    </div>
                </div>
            </div>

            <!-- Persetujuan -->
            <div class="mb-6">
                <div class="flex items-start">
                    <input
                        type="checkbox"
                        id="data_consent"
                        name="data_consent"
                        class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded mt-1"
                        required
                    >
                    <label for="data_consent" class="ml-2 text-sm text-gray-700">
                        Saya menyetujui penggunaan data pribadi saya sesuai dengan 
                        <a href="{{ route('kebijakan-privasi') }}" class="text-blue-600 hover:text-blue-500 underline">Kebijakan Privasi</a> 
                        dan 
                        <a href="{{ route('syarat-ketentuan') }}" class="text-blue-600 hover:text-blue-500 underline">Syarat &amp; Ketentuan</a> 
                        yang berlaku. Saya memahami bahwa data akan digunakan untuk keperluan tracer study dan penempatan kerja.
                    </label>
                </div>
                @error('data_consent')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" id="submitRegisterBtn" class="w-full btn-primary py-3 mb-4">
                Daftar Sekarang
            </button>

            <div class="text-center">
                <p class="text-gray-600">Sudah punya akun? 
                    <a href="{{ route('login') }}" class="text-blue-600 hover:text-blue-500">Masuk di sini</a>
                </p>
                <p class="text-gray-600 mt-2">Perusahaan yang ingin bergabung? 
                    <a href="{{ route('register.perusahaan') }}" class="text-emerald-600 hover:text-emerald-500">Daftar sebagai Perusahaan</a>
                </p>
            </div>
        </form>
    </div>
</div>
<script>
function toggleLupaNis() {
    const checked = document.getElementById('lupa_nis_nisn')?.checked;
    const nis = document.getElementById('nis');
    const nisn = document.getElementById('nisn');
    const tgl = document.getElementById('tanggal_lahir');
    const nisMark = document.getElementById('nisReqMark');
    const nisnMark = document.getElementById('nisnReqMark');
    const tglReq = document.getElementById('tglLahirReq');

    if (nis) {
        nis.required = !checked;
        nis.placeholder = checked ? 'Opsional (boleh dikosongkan)' : '';
    }
    if (nisn) {
        nisn.required = !checked;
        nisn.placeholder = checked ? 'Opsional (boleh dikosongkan)' : '';
    }
    if (tgl) {
        tgl.required = !!checked;
    }
    if (nisMark) nisMark.textContent = checked ? '(opsional)' : '*';
    if (nisnMark) nisnMark.textContent = checked ? '(opsional)' : '*';
    if (tglReq) {
        tglReq.textContent = checked ? '*' : '(wajib bila lupa NIS/NISN)';
        tglReq.className = checked ? 'text-rose-600 font-bold' : 'text-xs text-slate-400';
    }
}
function updateStatusPendaftar() {
    const selected = document.querySelector('input[name="is_siswa_kelas_12"]:checked')?.value === '1';
    const cardSiswa = document.getElementById('cardStatusSiswa');
    const cardAlumni = document.getElementById('cardStatusAlumni');
    const lupaWrap = document.getElementById('lupaNisWrap');
    const lupaCb = document.getElementById('lupa_nis_nisn');
    const tahunLabel = document.getElementById('tahunLulusLabel');
    const submitBtn = document.getElementById('submitRegisterBtn');

    if (cardSiswa) {
        cardSiswa.className = 'flex items-start gap-3 p-3.5 rounded-xl border-2 cursor-pointer transition ' +
            (selected ? 'border-brand-600 bg-brand-50/70' : 'border-slate-200 hover:border-brand-300');
    }
    if (cardAlumni) {
        cardAlumni.className = 'flex items-start gap-3 p-3.5 rounded-xl border-2 cursor-pointer transition ' +
            (!selected ? 'border-brand-600 bg-brand-50/70' : 'border-slate-200 hover:border-brand-300');
    }
    if (lupaWrap) {
        lupaWrap.classList.toggle('hidden', selected);
    }
    if (selected && lupaCb && lupaCb.checked) {
        lupaCb.checked = false;
    }
    if (tahunLabel) {
        tahunLabel.textContent = selected ? 'Perkiraan Tahun Lulus *' : 'Tahun Lulus *';
    }
    if (submitBtn) {
        submitBtn.textContent = selected ? 'Daftar sebagai Siswa Kelas 12' : 'Daftar sebagai Alumni';
    }
    toggleLupaNis();
}

document.addEventListener('DOMContentLoaded', updateStatusPendaftar);
</script>
@endsection