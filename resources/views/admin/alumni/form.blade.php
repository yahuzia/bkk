@extends('layouts.app')
@section('title', $alumni->exists ? 'Edit Data Alumni' : 'Tambah Data Alumni')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold">{{ $alumni->exists ? 'Edit Data Alumni / Siswa' : 'Tambah Data Alumni / Siswa' }}</h1>
        <p class="text-sm text-slate-500">
            {{ $alumni->exists ? 'Perbarui profil akun, status kelulusan, dan informasi karir alumni.' : 'Tambahkan data alumni atau siswa kelas 12 secara langsung tanpa import CSV.' }}
        </p>
    </div>
    <a href="{{ $alumni->exists ? route('admin.alumni.show', $alumni) : route('admin.alumni.index') }}" class="btn-secondary">Kembali</a>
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
      action="{{ $alumni->exists ? route('admin.alumni.update', $alumni) : route('admin.alumni.store') }}"
      class="card space-y-6 max-w-4xl">
    @csrf
    @if($alumni->exists) @method('PUT') @endif

    <div>
        <h2 class="font-semibold text-base text-slate-800 border-b border-slate-100 pb-2 mb-4">Identitas &amp; Akun Login</h2>
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="label">Nama Lengkap <span class="text-rose-600">*</span></label>
                <input name="name" value="{{ old('name', $alumni->user?->name) }}" required class="input">
            </div>
            <div>
                <label class="label">Email Login <span class="text-rose-600">*</span></label>
                <input type="email" name="email" value="{{ old('email', $alumni->user?->email) }}" required class="input">
            </div>
            <div>
                <label class="label">No. HP / WhatsApp</label>
                <input name="phone" value="{{ old('phone', $alumni->user?->phone) }}" placeholder="08..." class="input">
            </div>
            <div>
                <label class="label">Password {{ $alumni->exists ? '(Opsional, kosongkan jika tetap)' : '(Opsional, default NIS / acak)' }}</label>
                <input type="password" name="password" placeholder="{{ $alumni->exists ? 'Kosongkan jika tidak mengubah password' : 'Min. 8 karakter (opsional)' }}" class="input">
            </div>
            <div>
                <label class="label">NIS</label>
                <input name="nis" value="{{ old('nis', $alumni->nis) }}" class="input">
            </div>
            <div>
                <label class="label">NISN</label>
                <input name="nisn" value="{{ old('nisn', $alumni->nisn) }}" class="input">
            </div>
            <div>
                <label class="label">Jurusan <span class="text-rose-600">*</span></label>
                <select name="jurusan_id" required class="input">
                    <option value="">-- Pilih Jurusan --</option>
                    @foreach($jurusans as $j)
                        <option value="{{ $j->id }}" @selected(old('jurusan_id', $alumni->jurusan_id) == $j->id)>{{ $j->kode }} — {{ $j->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Tahun Lulus / Perkiraan Lulus <span class="text-rose-600">*</span></label>
                <input type="number" name="tahun_lulus" value="{{ old('tahun_lulus', $alumni->tahun_lulus) }}" min="1990" max="2100" required class="input">
            </div>
            <div>
                <label class="label">Wali Kelas</label>
                <input name="wali_kelas" value="{{ old('wali_kelas', $alumni->wali_kelas) }}" class="input">
            </div>
            <div>
                <label class="label">Jenis Kelamin</label>
                <select name="jenis_kelamin" class="input">
                    <option value="">-- Pilih --</option>
                    <option value="L" @selected(old('jenis_kelamin', $alumni->jenis_kelamin) === 'L')>Laki-laki</option>
                    <option value="P" @selected(old('jenis_kelamin', $alumni->jenis_kelamin) === 'P')>Perempuan</option>
                </select>
            </div>
            <div>
                <label class="label">Tempat Lahir</label>
                <input name="tempat_lahir" value="{{ old('tempat_lahir', $alumni->tempat_lahir) }}" class="input">
            </div>
            <div>
                <label class="label">Tanggal Lahir</label>
                <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', optional($alumni->tanggal_lahir)->format('Y-m-d')) }}" class="input">
            </div>
        </div>
        <div class="grid md:grid-cols-2 gap-4 mt-4">
            <div>
                <label class="label">Kota / Kabupaten</label>
                <input name="kabupaten_kota" value="{{ old('kabupaten_kota', $alumni->kabupaten_kota) }}" class="input">
            </div>
            <div>
                <label class="label">Provinsi</label>
                <input name="provinsi" value="{{ old('provinsi', $alumni->provinsi) }}" class="input">
            </div>
        </div>
        <div class="mt-4">
            <label class="label">Alamat Lengkap</label>
            <textarea name="alamat" rows="2" class="input">{{ old('alamat', $alumni->alamat) }}</textarea>
        </div>
        <div class="flex flex-wrap gap-6 mt-4 text-sm">
            <label class="inline-flex items-center gap-2">
                <input type="checkbox" name="is_siswa_kelas_12" value="1" @checked(old('is_siswa_kelas_12', $alumni->is_siswa_kelas_12))>
                Siswa Kelas 12 Aktif
            </label>
            <label class="inline-flex items-center gap-2">
                <input type="checkbox" name="perlu_verifikasi_bkk" value="1" @checked(old('perlu_verifikasi_bkk', $alumni->perlu_verifikasi_bkk))>
                Tandai Perlu Verifikasi BKK (Lupa NIS/NISN)
            </label>
            <label class="inline-flex items-center gap-2">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $alumni->exists ? ($alumni->user?->is_active ?? true) : true))>
                Akun Aktif Bisa Login
            </label>
        </div>
    </div>

    <div>
        <h2 class="font-semibold text-base text-slate-800 border-b border-slate-100 pb-2 mb-4">Status Karir / Pendidikan Lanjutan</h2>
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="label">Status Saat Ini <span class="text-rose-600">*</span></label>
                <select name="status" required class="input">
                    @foreach(['belum_bekerja' => 'Belum Bekerja', 'bekerja' => 'Bekerja', 'kuliah' => 'Kuliah', 'wirausaha' => 'Wirausaha', 'lainnya' => 'Lainnya'] as $k => $v)
                        <option value="{{ $k }}" @selected(old('status', $alumni->status) === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Pekerjaan / Bidang Usaha</label>
                <input name="pekerjaan" value="{{ old('pekerjaan', $alumni->pekerjaan) }}" class="input">
            </div>
            <div>
                <label class="label">Nama Perusahaan / Instansi</label>
                <input name="nama_perusahaan" value="{{ old('nama_perusahaan', $alumni->nama_perusahaan) }}" class="input">
            </div>
            <div>
                <label class="label">Posisi / Jabatan</label>
                <input name="posisi" value="{{ old('posisi', $alumni->posisi) }}" class="input">
            </div>
            <div>
                <label class="label">Nama Perguruan Tinggi</label>
                <input name="nama_pt" value="{{ old('nama_pt', $alumni->nama_pt) }}" class="input">
            </div>
            <div>
                <label class="label">Program Studi / Jurusan Kuliah</label>
                <input name="jurusan_pt" value="{{ old('jurusan_pt', $alumni->jurusan_pt) }}" class="input">
            </div>
            <div>
                <label class="label">Tahun Mulai Kuliah</label>
                <input type="number" name="tahun_mulai_kuliah" value="{{ old('tahun_mulai_kuliah', $alumni->tahun_mulai_kuliah) }}" min="1990" max="2100" class="input">
            </div>
        </div>
    </div>

    <div class="flex items-center gap-3 pt-2">
        <button type="submit" class="btn-primary">{{ $alumni->exists ? 'Simpan Perubahan' : 'Simpan Alumni' }}</button>
        <a href="{{ $alumni->exists ? route('admin.alumni.show', $alumni) : route('admin.alumni.index') }}" class="btn-secondary">Batal</a>
    </div>
</form>
@endsection
