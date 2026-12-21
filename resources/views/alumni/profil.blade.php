@extends('layouts.app')

@section('title', 'Profil Alumni')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="card">
        <div class="mb-5 pb-4 border-b border-slate-100">
            <h1 class="text-2xl font-bold text-slate-900">Profil Alumni &amp; Siswa Tingkat Akhir</h1>
            <p class="text-sm text-slate-500 mt-1">Lengkapi data pribadi, domisili, pengalaman, dan pengaturan privasi Anda.</p>
        </div>

        <form method="POST" action="{{ route('alumni.profil.update') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf @method('PUT')

            <div>
                <h2 class="text-xs font-bold uppercase tracking-wider text-brand-700 mb-3">1. Data Diri &amp; Akademik</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="label">Nama Lengkap *</label>
                        <input class="input" name="name" value="{{ old('name', auth()->user()->name) }}" required>
                    </div>
                    <div>
                        <label class="label">No. HP / WhatsApp</label>
                        <input class="input" name="phone" value="{{ old('phone', auth()->user()->phone) }}">
                    </div>
                    <div>
                        <label class="label">Jurusan *</label>
                        <select class="input" name="jurusan_id" required>
                            @foreach($jurusans as $j)
                                <option value="{{ $j->id }}" {{ old('jurusan_id', $alumni->jurusan_id) == $j->id ? 'selected' : '' }}>{{ $j->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Tahun Lulus / Target Lulus *</label>
                        <input class="input" type="number" name="tahun_lulus" value="{{ old('tahun_lulus', $alumni->tahun_lulus) }}" min="2000" max="{{ date('Y') + 1 }}" required>
                    </div>
                    <div>
                        <label class="label">Wali Kelas Terakhir (opsional)</label>
                        <input class="input" name="wali_kelas" value="{{ old('wali_kelas', $alumni->wali_kelas) }}" placeholder="Contoh: Ibu Siti Rahma">
                    </div>
                    <div class="flex items-end pb-2">
                        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="is_siswa_kelas_12" value="1" class="rounded border-slate-300 text-brand-600" {{ old('is_siswa_kelas_12', $alumni->is_siswa_kelas_12) ? 'checked' : '' }}>
                            <span>Status masih siswa kelas 12 (belum lulus)</span>
                        </label>
                    </div>
                    <div>
                        <label class="label">Tempat Lahir</label>
                        <input class="input" name="tempat_lahir" value="{{ old('tempat_lahir', $alumni->tempat_lahir) }}">
                    </div>
                    <div>
                        <label class="label">Tanggal Lahir</label>
                        <input class="input" type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', optional($alumni->tanggal_lahir)->format('Y-m-d')) }}">
                    </div>
                    <div>
                        <label class="label">Jenis Kelamin</label>
                        <select class="input" name="jenis_kelamin">
                            <option value="">- Pilih -</option>
                            <option value="L" {{ old('jenis_kelamin', $alumni->jenis_kelamin) == 'L' ? 'selected' : '' }}>Laki-laki</option>
                            <option value="P" {{ old('jenis_kelamin', $alumni->jenis_kelamin) == 'P' ? 'selected' : '' }}>Perempuan</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100">
                <h2 class="text-xs font-bold uppercase tracking-wider text-brand-700 mb-3">2. Domisili &amp; Kontak Darurat</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="label">Alamat Jalan / Dusun</label>
                        <input class="input" name="alamat" value="{{ old('alamat', $alumni->alamat) }}">
                    </div>
                    <div>
                        <label class="label">Kelurahan / Desa</label>
                        <input class="input" name="kelurahan" value="{{ old('kelurahan', $alumni->kelurahan) }}">
                    </div>
                    <div>
                        <label class="label">Kecamatan</label>
                        <input class="input" name="kecamatan" value="{{ old('kecamatan', $alumni->kecamatan) }}">
                    </div>
                    <div>
                        <label class="label">Kabupaten / Kota</label>
                        <input class="input" name="kabupaten_kota" value="{{ old('kabupaten_kota', $alumni->kabupaten_kota) }}">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="label">Provinsi</label>
                            <input class="input" name="provinsi" value="{{ old('provinsi', $alumni->provinsi) }}">
                        </div>
                        <div>
                            <label class="label">Kode Pos</label>
                            <input class="input" name="kode_pos" value="{{ old('kode_pos', $alumni->kode_pos) }}">
                        </div>
                    </div>
                    <div>
                        <label class="label">Nama Kontak Darurat</label>
                        <input class="input" name="kontak_darurat_nama" value="{{ old('kontak_darurat_nama', $alumni->kontak_darurat_nama) }}">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="label">Hubungan</label>
                            <input class="input" name="kontak_darurat_hubungan" value="{{ old('kontak_darurat_hubungan', $alumni->kontak_darurat_hubungan) }}" placeholder="Orang Tua / Wali">
                        </div>
                        <div>
                            <label class="label">No. Telepon Darurat</label>
                            <input class="input" name="kontak_darurat_telepon" value="{{ old('kontak_darurat_telepon', $alumni->kontak_darurat_telepon) }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100">
                <h2 class="text-xs font-bold uppercase tracking-wider text-brand-700 mb-3">3. Status Karier, Keahlian &amp; Pengalaman</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="label">Status Saat Ini *</label>
                        <select class="input" name="status" required>
                            @foreach(['belum_bekerja' => 'Belum Bekerja', 'bekerja' => 'Bekerja', 'kuliah' => 'Kuliah', 'wirausaha' => 'Wirausaha', 'lainnya' => 'Lainnya'] as $v => $l)
                                <option value="{{ $v }}" {{ old('status', $alumni->status) == $v ? 'selected' : '' }}>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Pekerjaan / Bidang Usaha</label>
                        <input class="input" name="pekerjaan" value="{{ old('pekerjaan', $alumni->pekerjaan) }}">
                    </div>
                    <div>
                        <label class="label">Nama Perusahaan / Tempat Usaha</label>
                        <input class="input" name="nama_perusahaan" value="{{ old('nama_perusahaan', $alumni->nama_perusahaan) }}">
                    </div>
                    <div>
                        <label class="label">Posisi / Jabatan</label>
                        <input class="input" name="posisi" value="{{ old('posisi', $alumni->posisi) }}">
                    </div>
                    <div>
                        <label class="label">Perkiraan Penghasilan/Bulan (opsional, privat BKK)</label>
                        <input class="input" type="number" name="penghasilan" min="0" value="{{ old('penghasilan', $alumni->penghasilan) }}" placeholder="Contoh: 3500000">
                    </div>
                    <div>
                        <label class="label">Perguruan Tinggi (jika kuliah)</label>
                        <input class="input" name="nama_pt" value="{{ old('nama_pt', $alumni->nama_pt) }}">
                    </div>
                    <div>
                        <label class="label">Program Studi / Jurusan Kuliah</label>
                        <input class="input" name="jurusan_pt" value="{{ old('jurusan_pt', $alumni->jurusan_pt) }}">
                    </div>
                    <div>
                        <label class="label">Keahlian (pisahkan koma)</label>
                        <input class="input" name="keahlian" value="{{ old('keahlian', is_array($alumni->keahlian) ? implode(', ', $alumni->keahlian) : '') }}" placeholder="Contoh: Mikrotik, Las SMAW, Akuntansi">
                    </div>
                    <div class="md:col-span-2">
                        <label class="label">Riwayat Pengalaman Kerja / Magang / Organisasi (satu per baris)</label>
                        <textarea class="input" name="pengalaman" rows="3" placeholder="Contoh:&#10;PKL Teknisi Jaringan - PT Telkom Akses (2025)&#10;Ketua OSIS SMK (2024)">{{ old('pengalaman', is_array($alumni->pengalaman) ? implode("\n", $alumni->pengalaman) : '') }}</textarea>
                    </div>
                    <div class="md:col-span-2 pt-2 border-t border-slate-100">
                        <label class="label">Portofolio Karya / Proyek (PDF, opsional, maks 5 MB)</label>
                        <p class="text-xs text-slate-500 mb-2">
                            CV Anda tetap dibuat otomatis oleh sistem agar seragam bagi perusahaan. Gunakan kolom ini hanya jika Anda memiliki lampiran portofolio karya/proyek tambahan (misalnya desain, hasil praktik, atau proyek).
                        </p>
                        @if($alumni->portofolio_path)
                            <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-xs">
                                <div class="flex items-center gap-2 min-w-0">
                                    <i class="fas fa-file-pdf text-rose-600 text-sm shrink-0"></i>
                                    <span class="font-semibold text-slate-800 truncate">{{ $alumni->portofolio_asli ?: 'Portofolio.pdf' }}</span>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <a href="{{ route('alumni.portofolio.preview', $alumni) }}" target="_blank" class="font-semibold text-brand-600 hover:underline">Lihat PDF</a>
                                    <button type="submit" form="delete-portfolio-form" onclick="return confirm('Hapus file portofolio ini?')" class="font-semibold text-rose-600 hover:underline cursor-pointer">Hapus</button>
                                </div>
                            </div>
                        @endif
                        <input class="input text-xs" type="file" name="portofolio" accept="application/pdf">
                        @error('portofolio')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 space-y-2">
                <h2 class="text-xs font-bold uppercase tracking-wider text-brand-700 mb-2">4. Pengaturan Privasi</h2>
                <p class="text-xs text-slate-600">
                    Profil, keahlian, dan CV Anda otomatis direkomendasikan sistem kepada perusahaan mitra resmi BKK saat status Anda <strong>Belum Bekerja</strong> atau <strong>Siswa Kelas 12</strong> (data penghasilan tetap dirahasiakan).
                </p>
                <label class="flex items-center gap-2.5 text-sm text-slate-700">
                    <input type="checkbox" name="izin_penghasilan" value="1" class="rounded border-slate-300 text-brand-600" {{ old('izin_penghasilan', $alumni->izin_penghasilan) ? 'checked' : '' }}>
                    <span>Izinkan data penghasilan digunakan dalam laporan agregat sekolah/dinas (tetap tidak ditampilkan ke perusahaan).</span>
                </label>
            </div>

            <div class="flex gap-3 pt-2">
                <button class="btn-primary" type="submit">Simpan Profil</button>
                <a class="btn-secondary" href="{{ route('alumni.dashboard') }}">Batal</a>
            </div>
        </form>
        @if($alumni->portofolio_path)
            <form id="delete-portfolio-form" method="POST" action="{{ route('alumni.portofolio.destroy') }}" class="hidden">
                @csrf @method('DELETE')
            </form>
        @endif
    </div>

    <div class="card border-rose-200 bg-rose-50/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-slate-900">Hak Privasi &amp; Penghapusan Data</h2>
            <p class="text-xs text-slate-600 mt-0.5">
                @if($alumni->deletion_requested_at)
                    Permintaan peninjauan/penghapusan data tercatat pada {{ $alumni->deletion_requested_at->format('d/m/Y H:i') }}. Staf BKK akan memprosesnya.
                @else
                    Anda dapat mengajukan koreksi atau penghapusan data pribadi sesuai kebijakan privasi sekolah.
                @endif
            </p>
        </div>
        @if(!$alumni->deletion_requested_at)
            <form method="POST" action="{{ route('alumni.profil.request-deletion') }}" onsubmit="return confirm('Kirim permintaan penghapusan data ke staf BKK?')">
                @csrf
                <button type="submit" class="btn-danger text-xs shrink-0">Ajukan Penghapusan Data</button>
            </form>
        @endif
    </div>
</div>
@endsection
