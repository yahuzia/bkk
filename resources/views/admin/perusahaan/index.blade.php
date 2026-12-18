@extends('layouts.app')

@section('title', 'Data Perusahaan & MoU')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Perusahaan Mitra &amp; MoU</h1>
        <p class="text-sm text-slate-600">Verifikasi perusahaan pendaftar, kelola berkas MoU BKK &amp; MoU PKL, serta buat template perjanjian kerja sama.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
            <a href="{{ route('admin.perusahaan.create') }}" class="btn-primary text-xs">+ Tambah Perusahaan / LPK</a>
        @endif
        <a href="{{ route('admin.mou.template', ['jenis' => 'bkk']) }}" class="btn-secondary text-xs"><i class="fas fa-file-signature text-brand-600"></i><span>Template MoU BKK</span></a>
        <a href="{{ route('admin.mou.template', ['jenis' => 'pkl']) }}" class="btn-secondary text-xs"><i class="fas fa-file-contract text-emerald-700"></i><span>Template MoU PKL</span></a>
        <a href="{{ route('admin.mou.template', ['jenis' => 'lpk']) }}" class="btn-secondary text-xs"><i class="fas fa-globe-asia text-sky-700"></i><span>Template MoU LPK</span></a>
    </div>
</div>

<div class="card mb-6">
    <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-3">
        <input class="input md:col-span-2" name="q" value="{{ request('q') }}" placeholder="Cari nama perusahaan / LPK / PIC / email...">
        <select class="input" name="jenis_mitra">
            <option value="">Semua jenis mitra</option>
            <option value="perusahaan" {{ request('jenis_mitra') === 'perusahaan' ? 'selected' : '' }}>Perusahaan Industri</option>
            <option value="lpk" {{ request('jenis_mitra') === 'lpk' ? 'selected' : '' }}>LPK / Luar Negeri</option>
        </select>
        <select class="input" name="status_verifikasi">
            <option value="">Semua status verifikasi</option>
            @foreach(['pending' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'] as $v => $l)
                <option value="{{ $v }}" {{ request('status_verifikasi') == $v ? 'selected' : '' }}>{{ $l }}</option>
            @endforeach
        </select>
        <button class="btn-primary" type="submit">Filter</button>
    </form>
</div>

<div class="card">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                    <th class="py-2.5 pr-3">Perusahaan</th>
                    <th class="py-2.5 pr-3">PIC</th>
                    <th class="py-2.5 pr-3">Verifikasi</th>
                    <th class="py-2.5 pr-3">Data MoU</th>
                    <th class="py-2.5">Tindakan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse($perusahaans as $p)
                <tr class="align-top">
                    <td class="py-3 pr-3">
                        <div class="flex flex-wrap items-center gap-2">
                            @if($p->logo_path)
                                <img src="{{ route('media.show', $p->logo_path) }}" alt="Logo {{ $p->nama_perusahaan }}" class="w-8 h-8 rounded-lg object-contain bg-white border border-slate-200 p-0.5 shrink-0">
                            @endif
                            <span class="font-semibold text-slate-900">{{ $p->nama_perusahaan }}</span>
                            @if($p->is_lpk)
                                <span class="badge badge-blue text-[10px]">LPK Luar Negeri</span>
                            @endif
                        </div>
                        <div class="text-xs text-slate-500">{{ $p->user->email ?? '' }}</div>
                        <div class="text-xs text-slate-500">{{ $p->bidang_usaha ?? '-' }} &middot; {{ $p->kota ?? '-' }}</div>
                        @if($p->is_lpk && ($p->nomor_izin_lpk || $p->negara_tujuan))
                            <div class="text-[11px] text-sky-700 mt-0.5">
                                @if($p->nomor_izin_lpk) Izin: {{ $p->nomor_izin_lpk }} @endif
                                @if($p->negara_tujuan) &bull; Tujuan: {{ $p->negara_tujuan }} @endif
                            </div>
                        @endif
                    </td>
                    <td class="py-3 pr-3 text-slate-700">
                        <div>{{ $p->nama_pic ?? '-' }}</div>
                        <div class="text-xs text-slate-500">{{ $p->no_pic ?? '-' }}</div>
                    </td>
                    <td class="py-3 pr-3">
                        <span class="badge {{ $p->status_verifikasi == 'disetujui' ? 'badge-green' : ($p->status_verifikasi == 'ditolak' ? 'badge-red' : 'badge-amber') }}">{{ $p->status_label }}</span>
                    </td>
                    <td class="py-3 pr-3 space-y-2">
                        @php
                            $bkkMou = $p->mouStatusInfo('bkk');
                            $pklMou = $p->mouStatusInfo('pkl');
                            $lpkMou = $p->mouStatusInfo('lpk');
                        @endphp
                        <div>
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-[11px] font-bold uppercase text-slate-500">BKK:</span>
                                <span class="badge {{ $bkkMou['badge'] }}">{{ $bkkMou['label'] }}</span>
                            </div>
                            @if($bkkMou['nomor'] || $bkkMou['berakhir'] || $bkkMou['file_path'])
                                <div class="text-xs text-slate-700 mt-0.5">{{ $bkkMou['nomor'] ?? 'Tanpa nomor' }}</div>
                                @if($bkkMou['berakhir'])
                                    <div class="text-[11px] text-slate-500">s.d. {{ $bkkMou['berakhir']->format('d/m/Y') }}</div>
                                @endif
                                @if($bkkMou['file_path'])
                                    <a href="{{ route('admin.perusahaan.mou.file', [$p, 'bkk']) }}" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-semibold text-brand-600 hover:underline mt-0.5"><i class="fas fa-file-pdf"></i><span>Lihat Berkas</span></a>
                                @endif
                            @endif
                        </div>
                        <div class="pt-1.5 border-t border-slate-100">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-[11px] font-bold uppercase text-slate-500">PKL:</span>
                                <span class="badge {{ $pklMou['badge'] }}">{{ $pklMou['label'] }}</span>
                            </div>
                            @if($pklMou['nomor'] || $pklMou['berakhir'] || $pklMou['file_path'])
                                <div class="text-xs text-slate-700 mt-0.5">{{ $pklMou['nomor'] ?? 'Tanpa nomor' }}</div>
                                @if($pklMou['berakhir'])
                                    <div class="text-[11px] text-slate-500">s.d. {{ $pklMou['berakhir']->format('d/m/Y') }}</div>
                                @endif
                                @if($pklMou['file_path'])
                                    <a href="{{ route('admin.perusahaan.mou.file', [$p, 'pkl']) }}" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-semibold text-brand-600 hover:underline mt-0.5"><i class="fas fa-file-pdf"></i><span>Lihat Berkas</span></a>
                                @endif
                            @endif
                        </div>
                        @if($p->is_lpk || $lpkMou['nomor'] || $lpkMou['berakhir'] || $lpkMou['file_path'])
                            <div class="pt-1.5 border-t border-slate-100">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="text-[11px] font-bold uppercase text-sky-700">LPK:</span>
                                    <span class="badge {{ $lpkMou['badge'] }}">{{ $lpkMou['label'] }}</span>
                                </div>
                                @if($lpkMou['nomor'] || $lpkMou['berakhir'] || $lpkMou['file_path'])
                                    <div class="text-xs text-slate-700 mt-0.5">{{ $lpkMou['nomor'] ?? 'Tanpa nomor' }}</div>
                                    @if($lpkMou['berakhir'])
                                        <div class="text-[11px] text-slate-500">s.d. {{ $lpkMou['berakhir']->format('d/m/Y') }}</div>
                                    @endif
                                    @if($lpkMou['file_path'])
                                        <a href="{{ route('admin.perusahaan.mou.file', [$p, 'lpk']) }}" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-semibold text-brand-600 hover:underline mt-0.5"><i class="fas fa-file-pdf"></i><span>Lihat Berkas</span></a>
                                    @endif
                                @endif
                            </div>
                        @endif
                    </td>
                    <td class="py-3 space-y-2">
                        @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
                            <form method="POST" action="{{ route('admin.perusahaan.verify', $p) }}" class="flex gap-1.5 items-center">
                                @csrf @method('PATCH')
                                <select name="status_verifikasi" class="input py-1 text-xs">
                                    <option value="pending" {{ $p->status_verifikasi == 'pending' ? 'selected' : '' }}>Pending</option>
                                    <option value="disetujui" {{ $p->status_verifikasi == 'disetujui' ? 'selected' : '' }}>Setujui</option>
                                    <option value="ditolak" {{ $p->status_verifikasi == 'ditolak' ? 'selected' : '' }}>Tolak</option>
                                </select>
                                <button class="btn-secondary py-1 px-2.5 text-xs shrink-0" type="submit">Verifikasi</button>
                            </form>
                            <div class="flex flex-wrap gap-2 text-xs">
                                <a href="{{ route('admin.mou.template', ['jenis' => 'bkk', 'perusahaan_id' => $p->id]) }}" class="font-semibold text-brand-600 hover:underline"><i class="fas fa-print mr-1"></i>Draft MoU BKK</a>
                                <span class="text-slate-300">|</span>
                                <a href="{{ route('admin.mou.template', ['jenis' => 'pkl', 'perusahaan_id' => $p->id]) }}" class="font-semibold text-emerald-700 hover:underline"><i class="fas fa-print mr-1"></i>Draft MoU PKL</a>
                                <span class="text-slate-300">|</span>
                                <a href="{{ route('admin.mou.template', ['jenis' => 'lpk', 'perusahaan_id' => $p->id]) }}" class="font-semibold text-sky-700 hover:underline"><i class="fas fa-print mr-1"></i>Draft MoU LPK</a>
                            </div>
                            <details>
                                <summary class="cursor-pointer text-xs font-semibold text-slate-700 hover:underline">Kelola &amp; Unggah Berkas MoU</summary>
                                <form method="POST" action="{{ route('admin.perusahaan.mou', $p) }}" enctype="multipart/form-data" class="mt-2 space-y-2.5 bg-slate-50 border border-slate-200 rounded-lg p-3 max-w-xs">
                                    @csrf @method('PATCH')
                                    <div class="space-y-1.5">
                                        <div class="text-[11px] font-bold uppercase text-brand-700">MoU BKK (Rekrutmen)</div>
                                        <input class="input py-1 text-xs" name="mou_nomor" value="{{ $p->mou_nomor }}" placeholder="Nomor MoU BKK">
                                        <div class="grid grid-cols-2 gap-1.5">
                                            <input class="input py-1 text-xs" type="date" name="mou_mulai" value="{{ optional($p->mou_mulai)->format('Y-m-d') }}" title="Mulai berlaku">
                                            <input class="input py-1 text-xs" type="date" name="mou_berakhir" value="{{ optional($p->mou_berakhir)->format('Y-m-d') }}" title="Berakhir">
                                        </div>
                                        <input class="input py-1 text-[11px]" type="file" name="mou_file" accept=".pdf,.jpg,.jpeg,.png,.webp" title="Scan MoU BKK (PDF/Gambar)">
                                        @if($p->mou_file_path)
                                            <label class="inline-flex items-center gap-1 text-[11px] text-rose-600 cursor-pointer">
                                                <input type="checkbox" name="remove_mou_file" value="1">
                                                <span>Hapus scan MoU BKK</span>
                                            </label>
                                        @endif
                                    </div>
                                    <div class="space-y-1.5 pt-2 border-t border-slate-200">
                                        <div class="text-[11px] font-bold uppercase text-emerald-700">MoU PKL (Praktik Siswa)</div>
                                        <input class="input py-1 text-xs" name="mou_pkl_nomor" value="{{ $p->mou_pkl_nomor }}" placeholder="Nomor MoU PKL">
                                        <div class="grid grid-cols-2 gap-1.5">
                                            <input class="input py-1 text-xs" type="date" name="mou_pkl_mulai" value="{{ optional($p->mou_pkl_mulai)->format('Y-m-d') }}" title="Mulai berlaku">
                                            <input class="input py-1 text-xs" type="date" name="mou_pkl_berakhir" value="{{ optional($p->mou_pkl_berakhir)->format('Y-m-d') }}" title="Berakhir">
                                        </div>
                                        <input class="input py-1 text-[11px]" type="file" name="mou_pkl_file" accept=".pdf,.jpg,.jpeg,.png,.webp" title="Scan MoU PKL (PDF/Gambar)">
                                        @if($p->mou_pkl_file_path)
                                            <label class="inline-flex items-center gap-1 text-[11px] text-rose-600 cursor-pointer">
                                                <input type="checkbox" name="remove_mou_pkl_file" value="1">
                                                <span>Hapus scan MoU PKL</span>
                                            </label>
                                        @endif
                                    </div>
                                    <div class="space-y-1.5 pt-2 border-t border-slate-200">
                                        <div class="text-[11px] font-bold uppercase text-sky-700">MoU LPK (Luar Negeri)</div>
                                        <input class="input py-1 text-xs" name="mou_lpk_nomor" value="{{ $p->mou_lpk_nomor }}" placeholder="Nomor MoU LPK">
                                        <div class="grid grid-cols-2 gap-1.5">
                                            <input class="input py-1 text-xs" type="date" name="mou_lpk_mulai" value="{{ optional($p->mou_lpk_mulai)->format('Y-m-d') }}" title="Mulai berlaku">
                                            <input class="input py-1 text-xs" type="date" name="mou_lpk_berakhir" value="{{ optional($p->mou_lpk_berakhir)->format('Y-m-d') }}" title="Berakhir">
                                        </div>
                                        <input class="input py-1 text-[11px]" type="file" name="mou_lpk_file" accept=".pdf,.jpg,.jpeg,.png,.webp" title="Scan MoU LPK (PDF/Gambar)">
                                        @if($p->mou_lpk_file_path)
                                            <label class="inline-flex items-center gap-1 text-[11px] text-rose-600 cursor-pointer">
                                                <input type="checkbox" name="remove_mou_lpk_file" value="1">
                                                <span>Hapus scan MoU LPK</span>
                                            </label>
                                        @endif
                                    </div>
                                    <input class="input py-1 text-xs" name="mou_catatan" value="{{ $p->mou_catatan }}" placeholder="Catatan ruang lingkup (opsional)">
                                    <button class="btn-primary py-1.5 px-2.5 text-xs w-full" type="submit">Simpan Data MoU</button>
                                </form>
                            </details>
                            <div class="flex flex-wrap items-center gap-3 pt-1">
                                <a href="{{ route('admin.perusahaan.edit', $p) }}" class="text-xs font-semibold text-amber-600 hover:underline">Edit Data</a>
                                @if($p->user)
                                    <form method="POST" action="{{ route('admin.perusahaan.suspend', $p) }}" class="inline" onsubmit="return confirm('{{ $p->user->is_active ? 'Tangguhkan akun perusahaan ini dan tutup lowongan aktifnya?' : 'Aktifkan kembali akun perusahaan ini?' }}')">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="text-xs font-semibold {{ $p->user->is_active ? 'text-amber-700' : 'text-emerald-700' }} hover:underline">
                                            {{ $p->user->is_active ? 'Tangguhkan Akun' : 'Aktifkan Akun' }}
                                        </button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.perusahaan.destroy', $p) }}" class="inline" onsubmit="return confirm('Hapus perusahaan {{ addslashes($p->nama_perusahaan) }}? Lowongan aktifnya akan ditutup dan akun login dinonaktifkan.')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                                </form>
                            </div>
                        @else
                            <span class="text-slate-400 text-xs">Hanya baca</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">Belum ada perusahaan terdaftar.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $perusahaans->links() }}</div>
</div>
@endsection
