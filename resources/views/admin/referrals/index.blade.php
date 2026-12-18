@extends('layouts.app')
@section('title', 'Rekomendasi Kerja & PKL dari Alumni')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Rekomendasi Kerja &amp; PKL dari Alumni</h1>
        <p class="text-sm text-slate-600">Verifikasi peluang lowongan kerja dan kuota PKL yang direkomendasikan oleh alumni yang bekerja di industri.</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn-secondary">Kembali</a>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="card"><div class="text-xs text-slate-500">Menunggu Verifikasi</div><div class="text-2xl font-bold text-amber-600 tabular-nums mt-1">{{ $counts['menunggu'] }}</div></div>
    <div class="card"><div class="text-xs text-slate-500">Sedang Dihubungi BKK</div><div class="text-2xl font-bold text-brand-600 tabular-nums mt-1">{{ $counts['diproses'] }}</div></div>
    <div class="card"><div class="text-xs text-slate-500">Tayang sebagai Lowongan</div><div class="text-2xl font-bold text-emerald-700 tabular-nums mt-1">{{ $counts['disetujui_tayang'] }}</div></div>
    <div class="card"><div class="text-xs text-slate-500">Diteruskan ke Tim PKL</div><div class="text-2xl font-bold text-indigo-700 tabular-nums mt-1">{{ $counts['diteruskan_pkl'] }}</div></div>
</div>

<div class="card mb-6">
    <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-3">
        <input name="q" value="{{ request('q') }}" placeholder="Cari instansi / posisi / alumni..." class="input md:col-span-2">
        <select name="jenis" class="input">
            <option value="">Semua Jenis</option>
            <option value="kerja" @selected(request('jenis') === 'kerja')>Lowongan Kerja</option>
            <option value="pkl" @selected(request('jenis') === 'pkl')>Peluang PKL / Magang</option>
            <option value="kerja_dan_pkl" @selected(request('jenis') === 'kerja_dan_pkl')>Kerja &amp; PKL</option>
        </select>
        <select name="status" class="input">
            <option value="">Semua Status</option>
            @foreach([
                'menunggu' => 'Menunggu Verifikasi',
                'diproses' => 'Dihubungi BKK',
                'disetujui_tayang' => 'Tayang Lowongan',
                'diteruskan_pkl' => 'Diteruskan ke Tim PKL',
                'ditutup' => 'Ditutup / Selesai',
                'ditolak' => 'Ditolak',
            ] as $val => $lbl)
                <option value="{{ $val }}" @selected(request('status') === $val)>{{ $lbl }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-primary">Filter</button>
    </form>
</div>

<div class="space-y-4">
    @forelse($referrals as $r)
        <div class="card">
            <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-5">
                <div class="flex-1 space-y-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="badge badge-blue">{{ $r->jenis_label }}</span>
                        <span class="badge {{ $r->status_badge_class }}">{{ $r->status_label }}</span>
                        <span class="text-xs text-slate-500">{{ $r->jurusan ? $r->jurusan->kode . ' — ' . $r->jurusan->nama : 'Semua Jurusan' }}</span>
                        @if($r->kuota)
                            <span class="text-xs font-semibold text-slate-700">Kuota: {{ $r->kuota }}</span>
                        @endif
                    </div>

                    <div>
                        <h2 class="text-lg font-bold text-slate-900">{{ $r->posisi }} &mdash; {{ $r->nama_instansi }}</h2>
                        <div class="text-xs text-slate-500 mt-0.5">
                            {{ $r->bidang_usaha ? $r->bidang_usaha . ' · ' : '' }}
                            {{ $r->kota ?: '-' }}
                            @if($r->alamat_instansi) &middot; {{ $r->alamat_instansi }} @endif
                            @if($r->batas_tanggal) &middot; Batas: {{ $r->batas_tanggal->format('d/m/Y') }} @endif
                        </div>
                    </div>

                    <p class="text-sm text-slate-700 whitespace-pre-line">{{ $r->deskripsi }}</p>

                    <div class="grid sm:grid-cols-2 gap-3 text-xs pt-1">
                        <div class="rounded-lg bg-slate-50 border border-slate-200 p-3">
                            <div class="font-bold text-slate-800 mb-1">Pengirim (Alumni)</div>
                            <div class="text-slate-700">
                                <a href="{{ route('admin.alumni.show', $r->alumni) }}" class="font-semibold text-brand-600 hover:underline">
                                    {{ $r->alumni->user->name ?? '-' }}
                                </a>
                                ({{ $r->alumni->jurusan->kode ?? '-' }} / {{ $r->alumni->tahun_lulus }})
                            </div>
                            <div class="text-slate-500 mt-0.5">
                                Jabatan: {{ $r->jabatan_alumni ?: '-' }} &middot;
                                HP: {{ $r->alumni->user->phone ?? '-' }}
                            </div>
                            <div class="mt-1 {{ $r->bersedia_penghubung ? 'text-emerald-700' : 'text-slate-500' }}">
                                {{ $r->bersedia_penghubung ? '✓ Bersedia menjadi penghubung (referral)' : 'Hanya memberi info (tanpa penghubung)' }}
                            </div>
                        </div>

                        <div class="rounded-lg bg-slate-50 border border-slate-200 p-3">
                            <div class="font-bold text-slate-800 mb-1">Kontak HRD / PIC Instansi</div>
                            <div class="text-slate-700">
                                {{ $r->kontak_hrd_nama ?: '-' }}
                                @if($r->kontak_hrd_jabatan) ({{ $r->kontak_hrd_jabatan }}) @endif
                            </div>
                            <div class="text-slate-500 mt-0.5">
                                WA/Telp: {{ $r->kontak_hrd_telepon ?: '-' }}
                                @if($r->kontak_hrd_email) &middot; Email: {{ $r->kontak_hrd_email }} @endif
                            </div>
                            @if($r->lampiran_path)
                                <a href="{{ asset('storage/' . $r->lampiran_path) }}" target="_blank" class="inline-flex items-center gap-1 mt-1.5 font-semibold text-brand-600 hover:underline">
                                    <i class="fas fa-image"></i> Lihat Lampiran Memo/Poster
                                </a>
                            @endif
                        </div>
                    </div>

                    @if($r->lowongan)
                        <div class="text-xs font-semibold text-emerald-700">
                            <i class="fas fa-check-circle mr-1"></i>Sudah ditayangkan ke Lowongan BKK:
                            <a href="{{ route('admin.lowongan.edit', $r->lowongan) }}" class="underline">{{ $r->lowongan->judul }}</a>
                        </div>
                    @endif
                </div>

                @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk', 'guru_kaprog']))
                    <div class="lg:w-80 shrink-0 rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                        <form method="POST" action="{{ route('admin.rekomendasi.status', $r) }}" class="space-y-2.5">
                            @csrf @method('PATCH')
                            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Tindak Lanjut BKK / Kaprog</div>
                            <select name="status" class="input py-1.5 text-xs">
                                <option value="menunggu" @selected($r->status === 'menunggu')>Menunggu Verifikasi</option>
                                <option value="diproses" @selected($r->status === 'diproses')>Sedang Dihubungi BKK</option>
                                <option value="diteruskan_pkl" @selected($r->status === 'diteruskan_pkl')>Diteruskan ke Tim PKL</option>
                                <option value="ditutup" @selected($r->status === 'ditutup')>Ditutup / Selesai</option>
                                <option value="ditolak" @selected($r->status === 'ditolak')>Ditolak</option>
                            </select>

                            @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
                                <select name="perusahaan_id" class="input py-1.5 text-xs">
                                    <option value="">-- Tautkan Mitra Terdaftar (opsional) --</option>
                                    @foreach($perusahaans as $comp)
                                        <option value="{{ $comp->id }}" @selected($r->perusahaan_id == $comp->id)>{{ $comp->nama_perusahaan }}</option>
                                    @endforeach
                                </select>
                            @endif

                            <textarea name="catatan_bkk" rows="2" placeholder="Catatan tindak lanjut / alasan untuk alumni..." class="input py-1.5 text-xs">{{ $r->catatan_bkk }}</textarea>
                            <button type="submit" class="btn-secondary w-full justify-center py-1.5 text-xs">Simpan Status</button>
                        </form>

                        @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
                            @if(!$r->lowongan)
                                <form method="POST" action="{{ route('admin.rekomendasi.tayangkan', $r) }}" class="pt-2 border-t border-slate-200 space-y-2" onsubmit="return confirm('Tayangkan peluang ini sebagai lowongan aktif ke siswa kelas 12 & alumni?')">
                                    @csrf
                                    <select name="tipe" class="input py-1.5 text-xs">
                                        <option value="fulltime" @selected($r->jenis !== 'pkl')>Tipe: Penuh Waktu (Kerja)</option>
                                        <option value="magang" @selected($r->jenis === 'pkl')>Tipe: Magang / PKL</option>
                                        <option value="kontrak">Tipe: Kontrak</option>
                                        <option value="parttime">Tipe: Paruh Waktu</option>
                                    </select>
                                    <button type="submit" class="btn-primary w-full justify-center py-2 text-xs">
                                        <i class="fas fa-bullhorn mr-1"></i> Setujui &amp; Tayangkan Lowongan
                                    </button>
                                </form>
                            @endif

                            @if(!$r->perusahaan_id)
                                <a href="{{ route('admin.perusahaan.create', [
                                    'nama' => $r->nama_instansi,
                                    'bidang' => $r->bidang_usaha,
                                    'kota' => $r->kota,
                                    'alamat' => $r->alamat_instansi,
                                    'pic' => $r->kontak_hrd_nama,
                                    'jabatan' => $r->kontak_hrd_jabatan,
                                    'telp' => $r->kontak_hrd_telepon,
                                    'email' => $r->kontak_hrd_email,
                                ]) }}" class="block text-center text-xs font-semibold text-brand-600 hover:underline pt-1">
                                    + Daftarkan Instansi sebagai Mitra Resmi
                                </a>
                            @endif
                        @endif
                    </div>
                @endif
            </div>
        </div>
    @empty
        <div class="card py-10 text-center text-sm text-slate-500">
            Belum ada rekomendasi kerja atau PKL dari alumni.
        </div>
    @endforelse
</div>

<div class="mt-4">{{ $referrals->links() }}</div>
@endsection
