@extends('layouts.app')

@section('title', ($lowongan->exists ? 'Edit' : 'Tambah').' Lowongan (Admin)')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="card">
        <div class="mb-5 pb-4 border-b border-slate-100">
            <h1 class="text-2xl font-bold text-slate-900">{{ $lowongan->exists ? 'Edit' : 'Tambah' }} Lowongan</h1>
            <p class="text-sm text-slate-500 mt-1">Input lowongan manual dari surat, brosur, atau mitra industri.</p>
        </div>
        <form method="POST" action="{{ $lowongan->exists ? route('admin.lowongan.update', $lowongan) : route('admin.lowongan.store') }}" enctype="multipart/form-data">
            @csrf @if($lowongan->exists) @method('PUT') @endif
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="label">Judul Lowongan *</label>
                    <input class="input" name="judul" value="{{ old('judul', $lowongan->judul) }}" required>
                </div>
                <div>
                    <label class="label">Perusahaan (opsional)</label>
                    <select class="input" name="perusahaan_id">
                        <option value="">- Dari BKK / Umum -</option>
                        @foreach($perusahaans as $p)
                            <option value="{{ $p->id }}" {{ old('perusahaan_id', $lowongan->perusahaan_id) == $p->id ? 'selected' : '' }}>{{ $p->nama_perusahaan }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Jurusan</label>
                    <select class="input" name="jurusan_id">
                        <option value="">Semua jurusan</option>
                        @foreach($jurusans as $j)
                            <option value="{{ $j->id }}" {{ old('jurusan_id', $lowongan->jurusan_id) == $j->id ? 'selected' : '' }}>{{ $j->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Tipe</label>
                    <select class="input" name="tipe">
                        @foreach(['fulltime' => 'Penuh Waktu', 'parttime' => 'Paruh Waktu', 'magang' => 'Magang', 'kontrak' => 'Kontrak'] as $v => $l)
                            <option value="{{ $v }}" {{ old('tipe', $lowongan->tipe) == $v ? 'selected' : '' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Status</label>
                    <select class="input" name="status">
                        @foreach(['draft' => 'Draft', 'aktif' => 'Aktif', 'ditutup' => 'Ditutup'] as $v => $l)
                            <option value="{{ $v }}" {{ old('status', $lowongan->status ?: 'aktif') == $v ? 'selected' : '' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Lokasi</label>
                    <input class="input" name="lokasi" value="{{ old('lokasi', $lowongan->lokasi) }}">
                </div>
                <div class="md:col-span-2 bg-sky-50/70 border border-sky-200 rounded-xl p-4 space-y-3">
                    <label class="inline-flex items-center gap-2 text-sm font-bold text-slate-900 cursor-pointer">
                        <input type="checkbox" name="is_luar_negeri" value="1" class="rounded border-slate-300 text-brand-600"
                               onchange="document.getElementById('adminOverseasFields').classList.toggle('hidden', !this.checked)"
                               {{ old('is_luar_negeri', $lowongan->is_luar_negeri) ? 'checked' : '' }}>
                        <span><i class="fas fa-globe-asia text-sky-700 mr-1"></i>Program Penyaluran Luar Negeri (LPK / SO)</span>
                    </label>
                    <div id="adminOverseasFields" class="grid grid-cols-1 sm:grid-cols-2 gap-3 {{ old('is_luar_negeri', $lowongan->is_luar_negeri) ? '' : 'hidden' }}">
                        <div><label class="label text-xs">Negara Tujuan</label><input class="input py-1.5 text-xs" name="negara_tujuan" value="{{ old('negara_tujuan', $lowongan->negara_tujuan) }}" placeholder="Contoh: Jepang / Korea Selatan"></div>
                        <div><label class="label text-xs">Jenis Program</label><input class="input py-1.5 text-xs" name="program_lpk" value="{{ old('program_lpk', $lowongan->program_lpk) }}" placeholder="Contoh: Tokutei Ginou / Magang"></div>
                        <div><label class="label text-xs">Durasi Pelatihan</label><input class="input py-1.5 text-xs" name="durasi_pelatihan" value="{{ old('durasi_pelatihan', $lowongan->durasi_pelatihan) }}" placeholder="Contoh: 4-6 Bulan"></div>
                        <div><label class="label text-xs">Skema Pembiayaan</label><input class="input py-1.5 text-xs" name="skema_biaya" value="{{ old('skema_biaya', $lowongan->skema_biaya) }}" placeholder="Contoh: Gratis / Dana Talangan"></div>
                    </div>
                </div>
                <div>
                    <label class="label">Batas Lamaran</label>
                    <input class="input" type="date" name="batas_lamaran" value="{{ old('batas_lamaran', optional($lowongan->batas_lamaran)->format('Y-m-d')) }}">
                </div>
                <div>
                    <label class="label">Gaji Min</label>
                    <input class="input" type="number" name="gaji_min" value="{{ old('gaji_min', $lowongan->gaji_min) }}">
                </div>
                <div>
                    <label class="label">Gaji Max</label>
                    <input class="input" type="number" name="gaji_max" value="{{ old('gaji_max', $lowongan->gaji_max) }}">
                </div>
                <div class="md:col-span-2">
                    <label class="label">Unggah Brosur / Poster (opsional, otomatis dikonversi ke WebP)</label>
                    <input class="input" type="file" name="brosur" accept="image/jpeg,image/png,image/webp">
                </div>
                <div class="md:col-span-2">
                    <label class="label">Deskripsi</label>
                    <textarea class="input" name="deskripsi" rows="4">{{ old('deskripsi', $lowongan->deskripsi) }}</textarea>
                </div>
                <div class="md:col-span-2">
                    <label class="label">Kualifikasi</label>
                    <textarea class="input" name="kualifikasi" rows="4">{{ old('kualifikasi', $lowongan->kualifikasi) }}</textarea>
                </div>
            </div>
            <div class="mt-6 flex gap-3">
                <button class="btn-primary" type="submit">Simpan</button>
                <a class="btn-secondary" href="{{ route('admin.lowongan.index') }}">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
