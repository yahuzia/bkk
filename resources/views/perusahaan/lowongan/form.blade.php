@php
    $isLpk = (bool) ($perusahaan->is_lpk ?? false);
@endphp
@extends('layouts.app')

@section('title', ($lowongan->exists ? 'Edit' : 'Buat').($isLpk ? ' Program LPK' : ' Lowongan'))

@section('content')
<div class="max-w-4xl mx-auto space-y-5">
    <div class="card">
        <div class="mb-5 pb-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">{{ $lowongan->exists ? 'Edit' : 'Buat' }}{{ $isLpk ? ' Program / Lowongan LPK' : ' Lowongan' }}</h1>
                <p class="text-sm text-slate-500 mt-1">Gunakan templat cepat atau isi bertahap, lalu pratinjau sebelum menyimpan.</p>
            </div>
            @if(!$lowongan->exists)
                <select id="jobTemplateSelect" class="input text-xs sm:w-56">
                    <option value="">-- Pakai Templat Cepat --</option>
                    <option value="operator">Templat: Operator Produksi</option>
                    <option value="it">Templat: Teknisi IT / Jaringan</option>
                    <option value="admin">Templat: Staf Administrasi</option>
                    <option value="magang">Templat: Program Magang</option>
                    <option value="lpk">Templat: LPK / Luar Negeri</option>
                </select>
            @endif
        </div>

        @if(isset($perusahaan) && $perusahaan->status_verifikasi !== 'disetujui')
            <div class="mb-5 bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-xl text-xs">
                Akun perusahaan berstatus <strong>{{ $perusahaan->status_label }}</strong>. Lowongan hanya dapat disimpan sebagai <strong>Draft</strong> sampai akun diverifikasi oleh staf BKK.
            </div>
        @endif
        @if(isset($perusahaan) && empty($perusahaan->logo_path))
            <div class="mb-5 bg-sky-50 border border-sky-200 text-sky-900 px-4 py-3 rounded-xl text-xs flex flex-wrap items-center justify-between gap-2">
                <span><strong>Logo perusahaan belum diunggah.</strong> Lowongan hanya dapat disimpan sebagai <strong>Draft</strong> hingga logo diunggah di Profil Perusahaan.</span>
                @if(auth()->user()->isPerusahaanAdmin())
                    <a href="{{ route('perusahaan.profil.edit') }}" class="font-semibold text-sky-700 underline">Upload Logo Sekarang</a>
                @endif
            </div>
        @endif

        <form id="jobForm" method="POST" action="{{ $lowongan->exists ? route('perusahaan.lowongan.update', $lowongan) : route('perusahaan.lowongan.store') }}" enctype="multipart/form-data">
            @csrf @if($lowongan->exists) @method('PUT') @endif
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="label">Judul Lowongan *</label>
                    <input class="input" id="f_judul" name="judul" value="{{ old('judul', $lowongan->judul) }}" required>
                    @error('judul')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Tipe Kerja *</label>
                    <select class="input" id="f_tipe" name="tipe">
                        @foreach(['fulltime' => 'Penuh Waktu', 'parttime' => 'Paruh Waktu', 'magang' => 'Magang', 'kontrak' => 'Kontrak'] as $v => $l)
                            <option value="{{ $v }}" {{ old('tipe', $lowongan->tipe) == $v ? 'selected' : '' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Status *</label>
                    <select class="input" name="status">
                        @foreach(['draft' => 'Draft', 'aktif' => 'Aktif (Tayang)', 'ditutup' => 'Ditutup'] as $v => $l)
                            <option value="{{ $v }}" {{ old('status', $lowongan->status ?: ($perusahaan->status_verifikasi === 'disetujui' ? 'aktif' : 'draft')) == $v ? 'selected' : '' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Lokasi Kerja</label>
                    <input class="input" id="f_lokasi" name="lokasi" value="{{ old('lokasi', $lowongan->lokasi) }}" placeholder="Contoh: Cikarang / Tokyo, Jepang">
                </div>
                <div class="md:col-span-2 bg-sky-50/70 border border-sky-200 rounded-xl p-4 space-y-3">
                    <label class="inline-flex items-center gap-2 text-sm font-bold text-slate-900 cursor-pointer">
                        <input type="checkbox" id="f_is_luar_negeri" name="is_luar_negeri" value="1" class="rounded border-slate-300 text-brand-600"
                               onchange="document.getElementById('overseasFields').classList.toggle('hidden', !this.checked)"
                               {{ old('is_luar_negeri', $lowongan->exists ? $lowongan->is_luar_negeri : ($perusahaan->is_lpk ?? false)) ? 'checked' : '' }}>
                        <span><i class="fas fa-globe-asia text-sky-700 mr-1"></i>Program Penyaluran Luar Negeri (LPK / SO)</span>
                    </label>
                    <div id="overseasFields" class="grid grid-cols-1 sm:grid-cols-2 gap-3 {{ old('is_luar_negeri', $lowongan->exists ? $lowongan->is_luar_negeri : ($perusahaan->is_lpk ?? false)) ? '' : 'hidden' }}">
                        <div>
                            <label class="label text-xs">Negara Tujuan</label>
                            <input class="input py-1.5 text-xs" id="f_negara" name="negara_tujuan" value="{{ old('negara_tujuan', $lowongan->negara_tujuan ?: ($perusahaan->negara_tujuan ?? '')) }}" placeholder="Contoh: Jepang / Korea Selatan / Jerman">
                        </div>
                        <div>
                            <label class="label text-xs">Jenis Program</label>
                            <input class="input py-1.5 text-xs" id="f_program_lpk" name="program_lpk" value="{{ old('program_lpk', $lowongan->program_lpk) }}" placeholder="Contoh: Tokutei Ginou / Magang / EPS-TOPIK">
                        </div>
                        <div>
                            <label class="label text-xs">Durasi Pelatihan Bahasa / Persiapan</label>
                            <input class="input py-1.5 text-xs" id="f_durasi_pelatihan" name="durasi_pelatihan" value="{{ old('durasi_pelatihan', $lowongan->durasi_pelatihan) }}" placeholder="Contoh: 4-6 Bulan (Asrama LPK)">
                        </div>
                        <div>
                            <label class="label text-xs">Keterangan Skema Pembiayaan (Wajib Transparan)</label>
                            <input class="input py-1.5 text-xs" id="f_skema_biaya" name="skema_biaya" value="{{ old('skema_biaya', $lowongan->skema_biaya) }}" placeholder="Contoh: Gratis / Dana Talangan setelah bekerja">
                        </div>
                    </div>
                </div>
                <div>
                    <label class="label">Jurusan Terkait</label>
                    <select class="input" name="jurusan_id">
                        <option value="">Semua jurusan</option>
                        @foreach($jurusans as $j)
                            <option value="{{ $j->id }}" {{ old('jurusan_id', $lowongan->jurusan_id) == $j->id ? 'selected' : '' }}>{{ $j->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Batas Lamaran</label>
                    <input class="input" type="date" name="batas_lamaran" value="{{ old('batas_lamaran', optional($lowongan->batas_lamaran)->format('Y-m-d')) }}">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="label">Gaji Min</label>
                        <input class="input" type="number" name="gaji_min" value="{{ old('gaji_min', $lowongan->gaji_min) }}">
                    </div>
                    <div>
                        <label class="label">Gaji Max</label>
                        <input class="input" type="number" name="gaji_max" value="{{ old('gaji_max', $lowongan->gaji_max) }}">
                    </div>
                </div>
                <div class="md:col-span-2">
                    <label class="label">Gambar Brosur / Poster (otomatis dikompres WebP)</label>
                    <input class="input" type="file" name="brosur" accept="image/jpeg,image/png,image/webp">
                    @if($lowongan->brosur_path)
                        <div class="mt-2 flex items-center gap-3 bg-slate-50 border border-slate-200 rounded-xl p-2.5">
                            <img src="{{ route('media.show', $lowongan->brosur_path) }}" alt="Brosur saat ini" class="w-16 h-16 rounded-lg object-cover border border-slate-200 bg-white">
                            <div class="text-xs space-y-1">
                                <div class="font-semibold text-slate-700">Brosur saat ini terpasang</div>
                                <label class="inline-flex items-center gap-1.5 text-rose-600 cursor-pointer">
                                    <input type="checkbox" name="remove_brosur" value="1">
                                    <span>Hapus brosur ini</span>
                                </label>
                            </div>
                        </div>
                    @endif
                </div>
                <div class="md:col-span-2">
                    <label class="label">Deskripsi Pekerjaan</label>
                    <textarea class="input" id="f_deskripsi" name="deskripsi" rows="4">{{ old('deskripsi', $lowongan->deskripsi) }}</textarea>
                </div>
                <div class="md:col-span-2">
                    <label class="label">Kualifikasi</label>
                    <textarea class="input" id="f_kualifikasi" name="kualifikasi" rows="4">{{ old('kualifikasi', $lowongan->kualifikasi) }}</textarea>
                </div>
            </div>
            <div class="mt-6 flex flex-wrap gap-3">
                <button class="btn-primary" type="submit">Simpan Lowongan</button>
                <button type="button" id="previewBtn" class="btn-secondary"><i class="far fa-eye"></i><span>Pratinjau</span></button>
                <a class="btn-secondary" href="{{ route('perusahaan.lowongan.index') }}">Batal</a>
            </div>
        </form>
    </div>

    <div id="previewBox" class="card hidden border-brand-200 bg-brand-50/30">
        <div class="flex items-center justify-between mb-2">
            <span class="badge badge-blue">Pratinjau Tampilan Pelamar</span>
            <button type="button" onclick="document.getElementById('previewBox').classList.add('hidden')" class="text-xs text-slate-500 hover:underline">Tutup</button>
        </div>
        <h2 id="p_judul" class="text-xl font-bold text-slate-900"></h2>
        <div id="p_meta" class="text-xs text-slate-500 mt-1 mb-3"></div>
        <div class="text-sm text-slate-700 whitespace-pre-line mb-3" id="p_desk"></div>
        <div class="text-sm text-slate-700 whitespace-pre-line" id="p_kual"></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const templates = {
        operator: {
            judul: 'Operator Produksi',
            tipe: 'fulltime',
            deskripsi: 'Mengoperasikan mesin produksi sesuai SOP, menjaga kualitas hasil produksi, dan bekerja sama dalam shift.',
            kualifikasi: '- Lulusan SMK/sederajat semua jurusan teknik\n- Disiplin, teliti, dan siap bekerja shift\n- Sehat jasmani dan rohani'
        },
        it: {
            judul: 'Teknisi IT & Jaringan',
            tipe: 'fulltime',
            deskripsi: 'Melakukan instalasi, pemeliharaan perangkat keras/lunak, serta troubleshooting jaringan kantor/lapangan.',
            kualifikasi: '- Lulusan SMK TKJ / RPL\n- Memahami jaringan LAN/WiFi dan konfigurasi Mikrotik\n- Komunikatif dan siap bekerja tim'
        },
        admin: {
            judul: 'Staf Administrasi & Keuangan',
            tipe: 'fulltime',
            deskripsi: 'Mengelola pengarsipan dokumen, input data operasional, serta penyusunan laporan harian dan bulanan.',
            kualifikasi: '- Lulusan SMK AKL / OTKP\n- Mahir Microsoft Excel & Word\n- Rapi, teliti, dan jujur'
        },
        magang: {
            judul: 'Peserta Magang Industri (PKL)',
            tipe: 'magang',
            deskripsi: 'Program pemagangan terstruktur untuk siswa tingkat akhir dan lulusan baru guna mengenal alur kerja industri.',
            kualifikasi: '- Siswa kelas 12 atau lulusan baru\n- Memiliki semangat belajar tinggi dan etika kerja baik'
        },
        lpk: {
            judul: 'Program Magang / Kerja Jepang (Tokutei Ginou)',
            tipe: 'kontrak',
            is_luar_negeri: true,
            negara: 'Jepang',
            program: 'Tokutei Ginou / Magang Teknis',
            durasi: '4-5 Bulan Pelatihan Bahasa & Budaya',
            skema: 'Transparan (Dana Talangan / Potong Gaji Resmi Sesuai Kontrak)',
            deskripsi: 'Program pelatihan bahasa dan penempatan kerja/magang resmi ke perusahaan di Jepang melalui LPK terakreditasi.',
            kualifikasi: '- Lulusan SMK semua jurusan teknik/kesehatan/hospitality\n- Sehat jasmani rohani, tidak bertato/bertindik\n- Mendapat izin tertulis dari orang tua/wali'
        }
    };

    const sel = document.getElementById('jobTemplateSelect');
    if (sel) {
        sel.addEventListener('change', function () {
            const t = templates[this.value];
            if (!t) return;
            document.getElementById('f_judul').value = t.judul;
            document.getElementById('f_tipe').value = t.tipe;
            document.getElementById('f_deskripsi').value = t.deskripsi;
            document.getElementById('f_kualifikasi').value = t.kualifikasi;
            const cb = document.getElementById('f_is_luar_negeri');
            if (cb) {
                cb.checked = !!t.is_luar_negeri;
                document.getElementById('overseasFields')?.classList.toggle('hidden', !t.is_luar_negeri);
                if (t.negara) document.getElementById('f_negara').value = t.negara;
                if (t.program) document.getElementById('f_program_lpk').value = t.program;
                if (t.durasi) document.getElementById('f_durasi_pelatihan').value = t.durasi;
                if (t.skema) document.getElementById('f_skema_biaya').value = t.skema;
            }
        });
    }

    const previewBtn = document.getElementById('previewBtn');
    if (previewBtn) {
        previewBtn.addEventListener('click', function () {
            document.getElementById('p_judul').textContent = document.getElementById('f_judul').value || '(Judul Lowongan)';
            document.getElementById('p_meta').textContent = '{{ $perusahaan->nama_perusahaan ?? "Perusahaan" }} · ' + (document.getElementById('f_lokasi').value || 'Lokasi fleksibel');
            document.getElementById('p_desk').textContent = document.getElementById('f_deskripsi').value;
            document.getElementById('p_kual').textContent = document.getElementById('f_kualifikasi').value;
            document.getElementById('previewBox').classList.remove('hidden');
        });
    }
})();
</script>
@endpush
