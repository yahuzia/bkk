@extends('layouts.app')

@section('title', 'Daftar Alumni - BKK Sekolah')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="card">
        <div class="text-center mb-8">
            <h2 class="text-2xl font-bold text-slate-900">Pendaftaran / Aktivasi Alumni</h2>
            <p class="text-slate-600 mt-2 text-sm">Daftar akun baru atau aktifkan akun hasil impor sekolah dengan memasukkan NIS &amp; NISN Anda.</p>
        </div>

        <form method="POST" action="{{ route('register.alumni') }}">
            @csrf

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
                </div>

                <!-- Data Sekolah -->
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Data Sekolah</h3>
                    
                    <div class="mb-4">
                        <label for="nis" class="block text-sm font-medium text-gray-700 mb-1">NIS *</label>
                        <input
                            type="text"
                            id="nis"
                            name="nis"
                            value="{{ old('nis') }}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            required
                        >
                        @error('nis')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="nisn" class="block text-sm font-medium text-gray-700 mb-1">NISN *</label>
                        <input
                            type="text"
                            id="nisn"
                            name="nisn"
                            value="{{ old('nisn') }}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            required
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
                        <label for="tahun_lulus" class="block text-sm font-medium text-gray-700 mb-1">Tahun Lulus / Target Lulus *</label>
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
                    <div class="mb-4">
                        <label class="inline-flex items-center text-sm text-gray-700">
                            <input type="checkbox" name="is_siswa_kelas_12" value="1" class="h-4 w-4 text-blue-600 border-gray-300 rounded mr-2" {{ old('is_siswa_kelas_12') ? 'checked' : '' }}>
                            <span>Saya masih siswa kelas 12 (calon lulusan)</span>
                        </label>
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

            <button type="submit" class="w-full btn-primary py-3 mb-4">
                Daftar sebagai Alumni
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
@endsection