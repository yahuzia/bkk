@extends('layouts.app')

@section('title', 'CV Pelamar - '.($lamaran->alumni->user->name ?? 'Alumni'))

@section('content')
<div class="max-w-4xl mx-auto space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 no-print">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Berkas Lamaran: {{ $lamaran->alumni->user->name ?? '-' }}</h1>
            <p class="text-xs text-slate-500">Posisi dilamar: {{ $lamaran->lowongan->judul }} &middot; Status: {{ $lamaran->status_label }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('perusahaan.lamaran.cv.download', [$lamaran, 'template' => $template ?? 'profesional']) }}" class="btn-primary"><i class="fas fa-file-pdf"></i><span>Unduh PDF CV</span></a>
            @if($lamaran->alumni?->portofolio_path)
                <a href="{{ route('alumni.portofolio.preview', $lamaran->alumni) }}" target="_blank" class="btn-secondary"><i class="fas fa-folder-open text-indigo-600"></i><span>Lihat Portofolio (PDF)</span></a>
            @endif
            <button type="button" onclick="window.print()" class="btn-secondary"><i class="fas fa-print"></i><span>Cetak</span></button>
            <a href="{{ route('perusahaan.lowongan.pelamar', $lamaran->lowongan) }}" class="btn-secondary">Kembali</a>
        </div>
    </div>

    <div class="card no-print flex flex-col lg:flex-row lg:items-center justify-between gap-3 py-3.5">
        <div class="inline-flex rounded-xl bg-slate-100 p-1 gap-1 self-start">
            <a href="{{ route('perusahaan.lamaran.cv', [$lamaran, 'template' => 'profesional']) }}"
               class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ ($template ?? 'profesional') === 'profesional' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                Profesional (2 Kolom)
            </a>
            <a href="{{ route('perusahaan.lamaran.cv', [$lamaran, 'template' => 'deskriptif']) }}"
               class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ ($template ?? 'profesional') === 'deskriptif' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                Deskriptif ATS (1 Kolom)
            </a>
        </div>

        <form method="POST" action="{{ route('perusahaan.lamaran.status', $lamaran) }}" class="flex flex-wrap items-center gap-2 text-xs">
            @csrf @method('PATCH')
            <select name="status" class="input py-1.5 w-36 text-xs">
                @foreach(['dikirim' => 'Dikirim', 'seleksi_berkas' => 'Seleksi Berkas', 'tes' => 'Tes', 'wawancara' => 'Wawancara', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'] as $v => $l)
                    <option value="{{ $v }}" {{ $lamaran->status === $v ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>
            <input type="datetime-local" name="dijadwalkan_wawancara" value="{{ optional($lamaran->dijadwalkan_wawancara)->format('Y-m-d\TH:i') }}" class="input py-1.5 w-40 text-xs" title="Jadwal tes / wawancara">
            <input type="text" name="catatan" value="{{ $lamaran->catatan }}" placeholder="Catatan / lokasi..." class="input py-1.5 w-44 text-xs">
            <button type="submit" class="btn-primary py-1.5 px-3 text-xs">Perbarui Status</button>
        </form>
    </div>

    @if($lamaran->status === 'diterima')
    <div id="berkas-pendukung" class="card border-emerald-200 bg-emerald-50/40 space-y-5 no-print">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900"><i class="fas fa-folder-open text-emerald-700 mr-1.5"></i>Permintaan Berkas Pendukung (Onboarding)</h2>
                <p class="text-xs text-slate-600">Kandidat sudah berstatus <strong>Diterima</strong>. Minta dan verifikasi kelengkapan berkas pendukung sebelum masuk kerja.</p>
            </div>
            <span class="badge badge-green">Lolos Seleksi</span>
        </div>

        <form method="POST" action="{{ route('perusahaan.lamaran.berkas.request', $lamaran) }}" class="bg-white border border-slate-200 rounded-xl p-4 space-y-3">
            @csrf
            <div class="text-xs font-bold text-slate-700">Pilih Berkas yang Diminta:</div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                @foreach(['Ijazah / SKL', 'KTP', 'Kartu Keluarga (KK)', 'SKCK', 'Surat Keterangan Sehat', 'Kartu Kuning (AK/I)', 'Pas Foto Berwarna', 'NPWP / Rekening', 'Paspor', 'Surat Izin Orang Tua / Wali', 'Sertifikat Bahasa (JLPT/TOPIK/Goethe)', 'Hasil Medical Check-Up (MCU)'] as $preset)
                    <label class="flex items-center gap-2 p-2 rounded-lg border border-slate-200 cursor-pointer hover:bg-slate-50">
                        <input type="checkbox" name="preset_berkas[]" value="{{ $preset }}" class="rounded border-slate-300 text-brand-600">
                        <span class="text-slate-700 font-medium">{{ $preset }}</span>
                    </label>
                @endforeach
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="sm:col-span-2">
                    <label class="label text-xs">Berkas Tambahan Lain (opsional, pisahkan koma/baris)</label>
                    <input name="berkas_tambahan" class="input py-1.5 text-xs" placeholder="Contoh: Surat Izin Orang Tua, Sertifikat Vaksin">
                </div>
                <div>
                    <label class="label text-xs">Batas Waktu Unggah</label>
                    <input type="date" name="batas_waktu" class="input py-1.5 text-xs">
                </div>
            </div>
            <div>
                <label class="label text-xs">Instruksi untuk Kandidat</label>
                <input name="instruksi" class="input py-1.5 text-xs" placeholder="Contoh: Unggah hasil scan jelas dalam format PDF atau foto terbaca.">
            </div>
            <button type="submit" class="btn-primary text-xs"><i class="fas fa-paper-plane"></i><span>Kirim Permintaan Berkas ke Alumni</span></button>
        </form>

        @if($lamaran->documents->isNotEmpty())
            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-700">
                    Daftar Berkas Diminta ({{ $lamaran->documents->count() }})
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach($lamaran->documents as $doc)
                        <div class="p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3 text-xs">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-slate-900 text-sm">{{ $doc->nama_berkas }}</span>
                                    <span class="badge {{ $doc->status_badge_class }}">{{ $doc->status_label }}</span>
                                    @if($doc->batas_waktu)<span class="text-slate-500">Tenggat: {{ $doc->batas_waktu->format('d/m/Y') }}</span>@endif
                                </div>
                                @if($doc->instruksi)<div class="text-slate-600">{{ $doc->instruksi }}</div>@endif
                                @if($doc->file_path)
                                    <div class="flex flex-wrap items-center gap-3 pt-1">
                                        <a href="{{ route('berkas-pendukung.preview', $doc) }}" target="_blank" class="font-semibold text-brand-600 hover:underline"><i class="fas fa-eye mr-1"></i>Lihat Berkas</a>
                                        <a href="{{ route('berkas-pendukung.download', $doc) }}" class="font-semibold text-slate-700 hover:underline"><i class="fas fa-download mr-1"></i>Unduh ({{ $doc->file_asli }})</a>
                                        <span class="text-slate-400">Diunggah {{ optional($doc->uploaded_at)->format('d/m/Y H:i') }}</span>
                                    </div>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('perusahaan.berkas.review', $doc) }}" class="flex flex-wrap items-center gap-1.5">
                                    @csrf @method('PATCH')
                                    <select name="status" class="input py-1 text-xs w-32">
                                        <option value="disetujui" {{ $doc->status === 'disetujui' ? 'selected' : '' }}>Setujui</option>
                                        <option value="revisi" {{ $doc->status === 'revisi' ? 'selected' : '' }}>Minta Revisi</option>
                                        <option value="diminta" {{ $doc->status === 'diminta' ? 'selected' : '' }}>Menunggu</option>
                                    </select>
                                    <input name="catatan_perekrut" value="{{ $doc->catatan_perekrut }}" placeholder="Catatan..." class="input py-1 text-xs w-36">
                                    <button type="submit" class="btn-secondary py-1 px-2.5 text-xs">Simpan</button>
                                </form>
                                <form method="POST" action="{{ route('perusahaan.berkas.destroy', $doc) }}" onsubmit="return confirm('Hapus permintaan/berkas {{ $doc->nama_berkas }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-rose-600 font-semibold hover:underline px-1">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
    @endif

    @if(!empty($snapshot))
        <div class="card border-brand-200 bg-brand-50/40 no-print">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900"><i class="fas fa-archive text-brand-600 mr-1.5"></i>Arsip CV Terkirim Saat Melamar (Versi Terkunci)</h2>
                    <p class="text-xs text-slate-500">Data ini merekam profil dan daftar sertifikat pelamar persis saat lamaran dikirimkan{{ !empty($snapshot['disimpan_pada']) ? ' ('.\Illuminate\Support\Carbon::parse($snapshot['disimpan_pada'])->format('d/m/Y H:i').')' : '' }}.</p>
                </div>
                <span class="badge badge-blue">Snapshot Terkirim</span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs bg-white border border-slate-200 rounded-xl p-3.5">
                <div class="space-y-1">
                    <div><span class="text-slate-500">Nama:</span> <strong class="text-slate-900">{{ $snapshot['nama'] ?? '-' }}</strong></div>
                    <div><span class="text-slate-500">Email / HP:</span> {{ $snapshot['email'] ?? '-' }} / {{ $snapshot['phone'] ?? '-' }}</div>
                    <div><span class="text-slate-500">Jurusan / Lulus:</span> {{ $snapshot['jurusan'] ?? '-' }} ({{ $snapshot['tahun_lulus'] ?? '-' }})</div>
                    <div><span class="text-slate-500">Keahlian:</span> {{ !empty($snapshot['keahlian']) ? (is_array($snapshot['keahlian']) ? implode(', ', $snapshot['keahlian']) : $snapshot['keahlian']) : '-' }}</div>
                </div>
                <div>
                    <div class="font-semibold text-slate-700 mb-1">Sertifikat Dilampirkan Saat Melamar ({{ count($snapshot['sertifikats'] ?? []) }}):</div>
                    @if(!empty($snapshot['sertifikats']))
                        <ul class="list-disc pl-4 space-y-0.5 text-slate-600">
                            @foreach($snapshot['sertifikats'] as $sc)
                                <li>{{ $sc['nama'] ?? '-' }} ({{ $sc['penerbit'] ?? '-' }}@if(!empty($sc['tahun'])), {{ $sc['tahun'] }}@endif)</li>
                            @endforeach
                        </ul>
                    @else
                        <span class="text-slate-400">Tidak ada sertifikat dilampirkan.</span>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <div class="card print-plain">
        @include('alumni.cv-body', ['alumni' => $lamaran->alumni, 'selectedSertifikats' => $selectedSertifikats ?? $lamaran->alumni->sertifikats, 'template' => $template ?? 'profesional'])
    </div>

    <div class="card no-print">
        <h2 class="text-base font-bold text-slate-900 mb-3">Unduh Berkas Sertifikat Pelamar</h2>
        @php $downloadCerts = $selectedSertifikats ?? $lamaran->alumni->sertifikats; @endphp
        @if($downloadCerts->isEmpty())
            <p class="text-sm text-slate-500">Pelamar belum mengunggah sertifikat.</p>
        @else
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach($downloadCerts as $s)
                    <li class="py-2.5 flex items-center justify-between gap-3">
                        <div>
                            <div class="font-semibold text-slate-900">{{ $s->nama }}</div>
                            <div class="text-xs text-slate-500">{{ $s->penerbit ?? '-' }} @if($s->tahun) ({{ $s->tahun }}) @endif</div>
                        </div>
                        <a href="{{ route('perusahaan.sertifikat.download', $s) }}" class="btn-secondary text-xs py-1.5 px-3"><i class="fas fa-download"></i><span>Unduh</span></a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endsection
