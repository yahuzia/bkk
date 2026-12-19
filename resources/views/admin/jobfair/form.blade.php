@extends('layouts.app')

@section('title', ($event->exists ? 'Edit' : 'Buat').' Job Fair')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="card">
        <h1 class="text-2xl font-bold text-slate-900 mb-4">{{ $event->exists ? 'Edit' : 'Buat' }} Job Fair</h1>
        <form method="POST" action="{{ $event->exists ? route('admin.jobfair.update', $event) : route('admin.jobfair.store') }}">
            @csrf @if($event->exists) @method('PUT') @endif
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2"><label class="label">Nama Event *</label><input class="input" name="nama" value="{{ old('nama', $event->nama) }}" required></div>
                <div><label class="label">Lokasi</label><input class="input" name="lokasi" value="{{ old('lokasi', $event->lokasi) }}"></div>
                <div><label class="label">Status *</label><select class="input" name="status">@foreach(['draft' => 'Draft', 'dibuka' => 'Dibuka', 'ditutup' => 'Ditutup', 'selesai' => 'Selesai'] as $v => $l)<option value="{{ $v }}" {{ old('status', $event->status ?: 'dibuka') == $v ? 'selected' : '' }}>{{ $l }}</option>@endforeach</select></div>
                <div><label class="label">Mulai *</label><input class="input" type="datetime-local" name="tanggal_mulai" value="{{ old('tanggal_mulai', optional($event->tanggal_mulai)->format('Y-m-d\TH:i')) }}" required></div>
                <div><label class="label">Selesai</label><input class="input" type="datetime-local" name="tanggal_selesai" value="{{ old('tanggal_selesai', optional($event->tanggal_selesai)->format('Y-m-d\TH:i')) }}"></div>
                <div class="md:col-span-2">
                    <label class="flex items-start gap-3 p-3.5 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer hover:border-brand-400">
                        <input type="checkbox" name="terbuka_untuk_umum" value="1" class="mt-0.5 rounded border-slate-300 text-brand-600 focus:ring-brand-500" {{ old('terbuka_untuk_umum', $event->terbuka_untuk_umum) ? 'checked' : '' }}>
                        <span class="text-xs leading-relaxed">
                            <span class="font-bold text-slate-900 block text-sm">Buka Pendaftaran untuk Umum (Non-Alumni)</span>
                            <span class="text-slate-600">Aktifkan bila Kepala Sekolah menginstruksikan Job Fair dibuka untuk masyarakat umum. Pelamar umum dapat mendaftar tanpa NIS/NISN dan mendapat Tiket QR serta nomor antrean Walk-In, namun datanya tetap dipisahkan dari Tracer Study alumni sekolah.</span>
                        </span>
                    </label>
                </div>
                @php
                    $selectedMode = old('target_angkatan_mode', $event->target_angkatan_mode ?: 'semua');
                    $yearsDefault = old('target_tahun_lulus_input', !empty($event->target_tahun_lulus) ? implode(', ', (array) $event->target_tahun_lulus) : (now()->year - 1).', '.now()->year);
                    $kelas12Checked = old('izinkan_kelas_12', $event->exists ? $event->izinkan_kelas_12 : true);
                @endphp
                <div class="md:col-span-2 rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-3">
                    <div>
                        <label class="label mb-0.5">Sasaran Angkatan Alumni &amp; Siswa</label>
                        <p class="text-xs text-slate-500">Event dengan pembatasan angkatan otomatis disembunyikan dari alumni angkatan lama.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
                        <label class="flex items-start gap-2.5 p-3 rounded-lg border bg-white cursor-pointer hover:border-brand-400">
                            <input type="radio" name="target_angkatan_mode" value="semua" class="mt-0.5 text-brand-600" {{ $selectedMode === 'semua' ? 'checked' : '' }} onchange="toggleCohortBox()">
                            <span>
                                <strong class="block text-slate-900">Semua Angkatan</strong>
                                <span class="text-slate-500">Terbuka bagi seluruh siswa &amp; alumni sekolah.</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2.5 p-3 rounded-lg border bg-white cursor-pointer hover:border-brand-400">
                            <input type="radio" name="target_angkatan_mode" value="lulusan_baru" class="mt-0.5 text-brand-600" {{ $selectedMode === 'lulusan_baru' ? 'checked' : '' }} onchange="toggleCohortBox()">
                            <span>
                                <strong class="block text-slate-900">Kelas 12 &amp; Lulusan Baru</strong>
                                <span class="text-slate-500">Khusus Kelas 12 &amp; lulusan {{ now()->year - 1 }}&ndash;{{ now()->year }}.</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2.5 p-3 rounded-lg border bg-white cursor-pointer hover:border-brand-400">
                            <input type="radio" name="target_angkatan_mode" value="tertentu" class="mt-0.5 text-brand-600" {{ $selectedMode === 'tertentu' ? 'checked' : '' }} onchange="toggleCohortBox()">
                            <span>
                                <strong class="block text-slate-900">Angkatan Tertentu</strong>
                                <span class="text-slate-500">Pilih tahun lulus tertentu secara manual.</span>
                            </span>
                        </label>
                    </div>
                    <div id="customCohortBox" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1 {{ $selectedMode === 'tertentu' ? '' : 'hidden' }}">
                        <div>
                            <label class="label text-xs">Tahun Lulus Target (pisahkan koma)</label>
                            <input class="input text-xs" name="target_tahun_lulus_input" value="{{ $yearsDefault }}" placeholder="Contoh: 2025, 2026">
                            @error('target_tahun_lulus_input')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div class="flex items-center sm:pt-5">
                            <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                                <input type="checkbox" name="izinkan_kelas_12" value="1" class="rounded border-slate-300 text-brand-600" {{ $kelas12Checked ? 'checked' : '' }}>
                                <span>Sertakan Siswa Kelas 12 Aktif</span>
                            </label>
                        </div>
                    </div>
                </div>
                <script>
                function toggleCohortBox() {
                    const checked = document.querySelector('input[name="target_angkatan_mode"]:checked');
                    const box = document.getElementById('customCohortBox');
                    if (box) box.classList.toggle('hidden', !checked || checked.value !== 'tertentu');
                }
                </script>
                <div class="md:col-span-2"><label class="label">Deskripsi Event</label><textarea class="input" name="deskripsi" rows="3">{{ old('deskripsi', $event->deskripsi) }}</textarea></div>
                <div class="md:col-span-2"><label class="label">Daftar Panitia &amp; Pembagian Tugas (opsional)</label><textarea class="input" name="panitia" rows="3" placeholder="Contoh:&#10;Ketua: Pak Budi (Koordinasi Perusahaan)&#10;Meja Check-in QR: Bu Sari &amp; OSIS">{{ old('panitia', $event->panitia) }}</textarea></div>
            </div>
            <div class="mt-6 flex gap-3"><button class="btn-primary" type="submit">Simpan</button><a class="btn-secondary" href="{{ route('admin.jobfair.index') }}">Batal</a></div>
        </form>
    </div>
</div>
@endsection
