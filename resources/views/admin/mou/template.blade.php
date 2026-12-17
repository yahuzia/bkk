@extends('layouts.app')

@section('title', 'Template MoU BKK & PKL')

@section('content')
<div class="max-w-5xl mx-auto space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 no-print">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Template &amp; Generator MoU (BKK, PKL &amp; LPK)</h1>
            <p class="text-sm text-slate-600">Pilih jenis perjanjian kerja sama, lengkapi detail pihak penandatangan, lalu cetak A4 atau unduh PDF resmi ber-kop sekolah.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" onclick="window.print()" class="btn-secondary"><i class="fas fa-print"></i><span>Cetak A4</span></button>
            <a href="{{ route('admin.mou.download', request()->query()) }}" class="btn-primary"><i class="fas fa-file-pdf"></i><span>Unduh PDF Resmi</span></a>
            <a href="{{ route('admin.perusahaan.index') }}" class="btn-secondary">Kembali</a>
        </div>
    </div>

    {{-- Switcher Cepat Jenis MoU --}}
    <div class="card no-print flex flex-col lg:flex-row lg:items-center justify-between gap-3 py-3.5">
        <div>
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Jenis Template Nota Kesepahaman</div>
            <div class="text-xs text-slate-500"><strong>MoU BKK</strong> (rekrutmen dalam negeri), <strong>MoU PKL</strong> (praktik siswa), atau <strong>MoU LPK</strong> (penyaluran luar negeri).</div>
        </div>
        <div class="inline-flex flex-wrap rounded-xl bg-slate-100 p-1 gap-1 shrink-0">
            <a href="{{ route('admin.mou.template', array_merge(request()->only(['perusahaan_id']), ['jenis' => 'bkk'])) }}"
               class="px-3 py-2 rounded-lg text-xs font-semibold transition {{ ($mou['jenis'] ?? 'bkk') === 'bkk' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                <i class="fas fa-handshake mr-1"></i>MoU BKK
            </a>
            <a href="{{ route('admin.mou.template', array_merge(request()->only(['perusahaan_id']), ['jenis' => 'pkl'])) }}"
               class="px-3 py-2 rounded-lg text-xs font-semibold transition {{ ($mou['jenis'] ?? 'bkk') === 'pkl' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                <i class="fas fa-id-badge mr-1"></i>MoU PKL
            </a>
            <a href="{{ route('admin.mou.template', array_merge(request()->only(['perusahaan_id']), ['jenis' => 'lpk'])) }}"
               class="px-3 py-2 rounded-lg text-xs font-semibold transition {{ ($mou['jenis'] ?? 'bkk') === 'lpk' ? 'bg-white text-sky-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                <i class="fas fa-globe-asia mr-1"></i>MoU LPK (Luar Negeri)
            </a>
        </div>
    </div>

    {{-- Form Kustomisasi Draft MoU --}}
    <div class="card no-print">
        <form method="GET" action="{{ route('admin.mou.template') }}" class="space-y-4">
            <input type="hidden" name="jenis" value="{{ $mou['jenis'] }}">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="label">Isi Otomatis dari Mitra Terdaftar</label>
                    <select name="perusahaan_id" class="input text-xs" onchange="window.location.href='{{ route('admin.mou.template', ['jenis' => $mou['jenis']]) }}&perusahaan_id=' + encodeURIComponent(this.value)">
                        <option value="">-- Template Kosong / Input Manual --</option>
                        @foreach($perusahaans as $pr)
                            <option value="{{ $pr->id }}" {{ (string) request('perusahaan_id') === (string) $pr->id ? 'selected' : '' }}>
                                {{ $pr->nama_perusahaan }} {{ $pr->kota ? '('.$pr->kota.')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Nomor Surat MoU</label>
                    <input name="nomor_mou" class="input text-xs" value="{{ request('nomor_mou', $mou['nomor_mou']) }}">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="label">Tanggal TTD</label>
                        <input type="date" name="tanggal_ttd" class="input text-xs" value="{{ $mou['tanggal_ttd']->format('Y-m-d') }}">
                    </div>
                    <div>
                        <label class="label">Durasi (Tahun)</label>
                        <select name="durasi_tahun" class="input text-xs">
                            @foreach([1, 2, 3, 5] as $yr)
                                <option value="{{ $yr }}" {{ (int) $mou['durasi_tahun'] === $yr ? 'selected' : '' }}>{{ $yr }} Tahun</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                <div class="space-y-2.5">
                    <div class="text-xs font-bold uppercase tracking-wider text-brand-700">Pihak Pertama (Sekolah / BKK)</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="label text-xs">Nama Penandatangan</label>
                            <input name="pihak_pertama_nama" class="input text-xs" value="{{ request('pihak_pertama_nama', $mou['pihak_pertama_nama']) }}">
                        </div>
                        <div>
                            <label class="label text-xs">Jabatan</label>
                            <input name="pihak_pertama_jabatan" class="input text-xs" value="{{ request('pihak_pertama_jabatan', $mou['pihak_pertama_jabatan']) }}">
                        </div>
                        <div>
                            <label class="label text-xs">NIP / NUPTK (opsional)</label>
                            <input name="pihak_pertama_nip" class="input text-xs" value="{{ request('pihak_pertama_nip', $mou['pihak_pertama_nip']) }}" placeholder="Contoh: 19780101 200501 1 001">
                        </div>
                        <div>
                            <label class="label text-xs">Kota Penandatanganan</label>
                            <input name="tempat_ttd" class="input text-xs" value="{{ request('tempat_ttd', $mou['tempat_ttd']) }}">
                        </div>
                    </div>
                </div>

                <div class="space-y-2.5">
                    <div class="text-xs font-bold uppercase tracking-wider text-brand-700">Pihak Kedua (Perusahaan / Industri)</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="label text-xs">Nama Perusahaan</label>
                            <input name="pihak_kedua_perusahaan" class="input text-xs" value="{{ request('pihak_kedua_perusahaan', $mou['pihak_kedua_perusahaan']) }}">
                        </div>
                        <div>
                            <label class="label text-xs">Bidang Usaha</label>
                            <input name="pihak_kedua_bidang" class="input text-xs" value="{{ request('pihak_kedua_bidang', $mou['pihak_kedua_bidang']) }}">
                        </div>
                        <div>
                            <label class="label text-xs">Nama Pimpinan / PIC</label>
                            <input name="pihak_kedua_nama" class="input text-xs" value="{{ request('pihak_kedua_nama', $mou['pihak_kedua_nama']) }}">
                        </div>
                        <div>
                            <label class="label text-xs">Jabatan Pihak Kedua</label>
                            <input name="pihak_kedua_jabatan" class="input text-xs" value="{{ request('pihak_kedua_jabatan', $mou['pihak_kedua_jabatan']) }}">
                        </div>
                    </div>
                    <div>
                        <label class="label text-xs">Alamat Perusahaan</label>
                        <input name="pihak_kedua_alamat" class="input text-xs" value="{{ request('pihak_kedua_alamat', $mou['pihak_kedua_alamat']) }}">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                <div>
                    <label class="label text-xs">Kompetensi Keahlian / Jurusan Sasaran</label>
                    <input name="kompetensi_keahlian" class="input text-xs" value="{{ request('kompetensi_keahlian', $mou['kompetensi_keahlian']) }}">
                </div>
                <div>
                    <label class="label text-xs">Ketentuan / Catatan Tambahan (opsional)</label>
                    <input name="ruang_lingkup_tambahan" class="input text-xs" value="{{ request('ruang_lingkup_tambahan', $mou['ruang_lingkup_tambahan']) }}" placeholder="Contoh: Kuota PKL minimal 5 siswa per gelombang / prioritas alumni TKJ.">
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <span class="text-xs text-slate-500">Klik <strong>Terapkan ke Pratinjau</strong> untuk memperbarui draft, lalu cetak atau unduh PDF.</span>
                <div class="flex gap-2">
                    <button type="submit" class="btn-secondary text-xs"><i class="fas fa-sync-alt"></i><span>Terapkan ke Pratinjau</span></button>
                    <a href="{{ route('admin.mou.download', request()->query()) }}" class="btn-primary text-xs"><i class="fas fa-file-pdf"></i><span>Unduh PDF</span></a>
                </div>
            </div>
        </form>
    </div>

    {{-- Pratinjau Dokumen A4 --}}
    <div class="card print-plain">
        @include('admin.mou.pdf-body', ['mou' => $mou])
    </div>
</div>
@endsection
