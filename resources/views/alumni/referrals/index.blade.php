@extends('layouts.app')
@section('title', 'Rekomendasi Kerja & PKL')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Rekomendasikan Kerja / PKL untuk Adik Tingkat</h1>
        <p class="text-sm text-slate-600">Bantu adik tingkat dan alumni lain mendapatkan informasi lowongan kerja atau kuota PKL dari tempat Anda bekerja. BKK akan memverifikasi kontak instansi sebelum ditayangkan.</p>
    </div>
    <a href="{{ route('alumni.dashboard') }}" class="btn-secondary">Kembali ke Dashboard</a>
</div>

@if($errors->any())
    <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
        <ul class="list-disc list-inside space-y-0.5">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    {{-- Form Pengajuan --}}
    <div class="lg:col-span-5">
        <div class="card">
            <h2 class="text-base font-bold text-slate-900 mb-1">Kirim Informasi Peluang</h2>
            <p class="text-xs text-slate-500 mb-4">Lengkapi informasi perusahaan/instansi dan kontak HRD atau pembimbing yang dapat dihubungi BKK.</p>

            <form method="POST" action="{{ route('alumni.rekomendasi.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div>
                    <label class="label">Jenis Rekomendasi <span class="text-rose-600">*</span></label>
                    <select name="jenis" required class="input">
                        <option value="kerja" @selected(old('jenis', 'kerja') === 'kerja')>Lowongan Kerja (Lulusan / Kelas 12)</option>
                        <option value="pkl" @selected(old('jenis') === 'pkl')>Peluang PKL / Magang Siswa</option>
                        <option value="kerja_dan_pkl" @selected(old('jenis') === 'kerja_dan_pkl')>Keduanya (Lowongan Kerja &amp; PKL)</option>
                    </select>
                </div>

                <div>
                    <label class="label">Nama Perusahaan / Instansi <span class="text-rose-600">*</span></label>
                    <input name="nama_instansi" value="{{ old('nama_instansi', $alumni->nama_perusahaan) }}" required placeholder="Contoh: PT Dirgantara Indonesia / Bengkel Maju" class="input">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label">Bidang Usaha</label>
                        <input name="bidang_usaha" value="{{ old('bidang_usaha', $alumni->pekerjaan) }}" placeholder="Manufaktur / IT / Otomotif" class="input">
                    </div>
                    <div>
                        <label class="label">Kota / Kabupaten</label>
                        <input name="kota" value="{{ old('kota') }}" placeholder="Bandung / Jakarta" class="input">
                    </div>
                </div>

                <div>
                    <label class="label">Alamat Instansi</label>
                    <input name="alamat_instansi" value="{{ old('alamat_instansi') }}" placeholder="Alamat lengkap lokasi kerja / PKL" class="input">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label">Posisi / Bagian Dibutuhkan <span class="text-rose-600">*</span></label>
                        <input name="posisi" value="{{ old('posisi') }}" required placeholder="Operator CNC / Staff IT / Teknisi" class="input">
                    </div>
                    <div>
                        <label class="label">Perkiraan Kuota</label>
                        <input type="number" name="kuota" value="{{ old('kuota') }}" min="1" placeholder="Misal: 3" class="input">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label">Jurusan yang Cocok</label>
                        <select name="jurusan_id" class="input">
                            <option value="">Semua Jurusan</option>
                            @foreach($jurusans as $j)
                                <option value="{{ $j->id }}" @selected(old('jurusan_id', $alumni->jurusan_id) == $j->id)>{{ $j->kode }} — {{ $j->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Batas Waktu (Opsional)</label>
                        <input type="date" name="batas_tanggal" value="{{ old('batas_tanggal') }}" class="input">
                    </div>
                </div>

                <div>
                    <label class="label">Jabatan Anda di Instansi Tersebut</label>
                    <input name="jabatan_alumni" value="{{ old('jabatan_alumni', $alumni->posisi) }}" placeholder="Contoh: Teknisi Junior / Staff Produksi" class="input">
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                    <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Kontak HRD / Atasan (Untuk Verifikasi BKK)</div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="label text-xs">Nama PIC / HRD</label>
                            <input name="kontak_hrd_nama" value="{{ old('kontak_hrd_nama') }}" class="input py-1.5 text-sm">
                        </div>
                        <div>
                            <label class="label text-xs">Jabatan PIC</label>
                            <input name="kontak_hrd_jabatan" value="{{ old('kontak_hrd_jabatan') }}" placeholder="HRD / Kepala Bengkel" class="input py-1.5 text-sm">
                        </div>
                        <div>
                            <label class="label text-xs">No. WA / Telepon</label>
                            <input name="kontak_hrd_telepon" value="{{ old('kontak_hrd_telepon') }}" placeholder="08..." class="input py-1.5 text-sm">
                        </div>
                        <div>
                            <label class="label text-xs">Email HRD</label>
                            <input type="email" name="kontak_hrd_email" value="{{ old('kontak_hrd_email') }}" class="input py-1.5 text-sm">
                        </div>
                    </div>
                </div>

                <div>
                    <label class="label">Detail Kebutuhan &amp; Syarat Singkat <span class="text-rose-600">*</span></label>
                    <textarea name="deskripsi" rows="4" required placeholder="Tuliskan kualifikasi singkat, syarat keahlian, jam kerja, atau catatan penting lainnya..." class="input">{{ old('deskripsi') }}</textarea>
                </div>

                <div>
                    <label class="label">Foto Poster / Memo Info Kantor (Opsional, WebP otomatis)</label>
                    <input type="file" name="lampiran" accept="image/*" class="input text-xs">
                </div>

                <label class="inline-flex items-start gap-2 text-xs text-slate-700">
                    <input type="hidden" name="bersedia_penghubung" value="0">
                    <input type="checkbox" name="bersedia_penghubung" value="1" class="mt-0.5 rounded border-slate-300 text-brand-600" @checked(old('bersedia_penghubung', true))>
                    <span>Saya bersedia dihubungi BKK / HRD kantor sebagai penghubung (*referral*) untuk adik tingkat.</span>
                </label>

                <button type="submit" class="btn-primary w-full justify-center py-2.5">
                    <i class="fas fa-paper-plane mr-1.5"></i> Kirim Rekomendasi ke BKK
                </button>
            </form>
        </div>
    </div>

    {{-- Riwayat Pengajuan --}}
    <div class="lg:col-span-7 space-y-4">
        <div class="card">
            <h2 class="text-base font-bold text-slate-900 mb-4">Riwayat Rekomendasi Anda</h2>

            <div class="space-y-4">
                @forelse($referrals as $r)
                    <div class="rounded-xl border border-slate-200 p-4 space-y-2.5">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="badge badge-blue">{{ $r->jenis_label }}</span>
                                    <span class="badge {{ $r->status_badge_class }}">{{ $r->status_label }}</span>
                                    @if($r->jurusan)
                                        <span class="text-xs text-slate-500">{{ $r->jurusan->kode }}</span>
                                    @endif
                                </div>
                                <h3 class="font-bold text-slate-900 mt-1.5">{{ $r->posisi }} — {{ $r->nama_instansi }}</h3>
                                <div class="text-xs text-slate-500">
                                    {{ $r->kota ?: 'Lokasi belum diisi' }}
                                    @if($r->kuota) &middot; Kuota: {{ $r->kuota }} @endif
                                    &middot; Dikirim {{ $r->created_at->format('d/m/Y') }}
                                </div>
                            </div>

                            @if($r->status === 'menunggu')
                                <form method="POST" action="{{ route('alumni.rekomendasi.destroy', $r) }}" onsubmit="return confirm('Batalkan pengajuan rekomendasi ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Batalkan</button>
                                </form>
                            @endif
                        </div>

                        <p class="text-sm text-slate-700 whitespace-pre-line">{{ \Illuminate\Support\Str::limit($r->deskripsi, 240) }}</p>

                        @if($r->lampiran_path)
                            <a href="{{ asset('storage/' . $r->lampiran_path) }}" target="_blank" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-600 hover:underline">
                                <i class="fas fa-image"></i> Lihat Lampiran Gambar
                            </a>
                        @endif

                        @if($r->catatan_bkk)
                            <div class="rounded-lg bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-700">
                                <strong class="text-slate-900">Catatan BKK:</strong> {{ $r->catatan_bkk }}
                            </div>
                        @endif

                        @if($r->lowongan)
                            <div class="pt-1">
                                <a href="{{ route('alumni.lowongan') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700 hover:underline">
                                    <i class="fas fa-check-circle"></i> Sudah tayang di daftar Lowongan BKK ({{ $r->lowongan->judul }})
                                </a>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="py-10 text-center text-sm text-slate-500">
                        Belum ada rekomendasi yang Anda kirim. Yuk bantu adik tingkat dengan berbagi info lowongan atau tempat PKL dari instansi tempat Anda bekerja!
                    </div>
                @endforelse
            </div>

            <div class="mt-4">{{ $referrals->links() }}</div>
        </div>
    </div>
</div>
@endsection
