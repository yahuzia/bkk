@extends('layouts.app')

@section('title', 'Job Fair - '.$event->nama)

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">{{ $event->nama }}</h1>
        <p class="text-sm text-slate-600">
            {{ $event->lokasi ?? '-' }} &middot; {{ $event->tanggal_mulai->format('d/m/Y H:i') }} @if($event->tanggal_selesai) - {{ $event->tanggal_selesai->format('d/m/Y H:i') }} @endif
            &middot; <span class="badge badge-blue">{{ $event->status_label }}</span>
            <span class="badge {{ $event->terbuka_untuk_umum ? 'badge-green' : 'badge-slate' }} ml-1">{{ $event->terbuka_untuk_umum ? 'Terbuka untuk Umum' : 'Khusus Alumni & Siswa' }}</span>
            @if($event->isRestrictedToSpecificCohort())
                <span class="badge badge-amber ml-1">{{ $event->target_angkatan_label }}</span>
            @endif
        </p>
    </div>
    <div class="flex flex-wrap gap-2">
        @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
            <a href="{{ route('admin.jobfair.scan', $event) }}" class="btn-primary"><i class="fas fa-qrcode"></i><span>Scan QR Check-In</span></a>
            @if($event->terbuka_untuk_umum)
                <a href="{{ route('admin.jobfair.print-gate', $event) }}" target="_blank" class="btn-secondary border-emerald-300 text-emerald-800 hover:bg-emerald-50"><i class="fas fa-print text-emerald-600"></i><span>Cetak A4 QR Gerbang Umum</span></a>
            @endif
            <a href="{{ route('admin.jobfair.edit', $event) }}" class="btn-secondary">Edit &amp; Panitia</a>
            <form method="POST" action="{{ route('admin.jobfair.status', $event) }}" class="inline">
                @csrf @method('PATCH')
                <input type="hidden" name="status" value="{{ $event->status === 'dibuka' ? 'ditutup' : 'dibuka' }}">
                <button type="submit" class="btn-secondary {{ $event->status === 'dibuka' ? 'border-amber-300 text-amber-800 hover:bg-amber-50' : 'border-emerald-300 text-emerald-800 hover:bg-emerald-50' }}">
                    <i class="fas {{ $event->status === 'dibuka' ? 'fa-pause-circle' : 'fa-play-circle' }}"></i>
                    <span>{{ $event->status === 'dibuka' ? 'Nonaktifkan / Tutup' : 'Aktifkan Event' }}</span>
                </button>
            </form>
            <form method="POST" action="{{ route('admin.jobfair.destroy', $event) }}" class="inline" onsubmit="return confirm('Hapus permanen event {{ $event->nama }} beserta data peserta, stan, dan antreannya?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn-secondary border-rose-300 text-rose-700 hover:bg-rose-50">
                    <i class="fas fa-trash"></i><span>Hapus Event</span>
                </button>
            </form>
        @endif
        <a href="{{ route('admin.jobfair.sarpras-pdf', [$event, 'preview' => 1]) }}" target="_blank" class="btn-secondary border-brand-300 text-brand-700 hover:bg-brand-50">
            <i class="fas fa-print text-brand-600"></i><span>Cetak / PDF Sarpras</span>
        </a>
        <a href="{{ route('admin.jobfair.sarpras-pdf', $event) }}" class="btn-secondary">
            <i class="fas fa-file-pdf text-rose-600"></i><span>Unduh PDF Sarpras</span>
        </a>
        <a href="{{ route('admin.jobfair.index') }}" class="btn-secondary">Kembali</a>
    </div>
</div>

@php
    $unplacedCount = $event->companies->filter(function ($c) {
        return $c->status !== 'batal' && (empty($c->booth_kode) || ($c->butuh_ruang_interview && empty($c->ruang_interview)));
    })->count();
@endphp

@if($unplacedCount > 0 && auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
<div class="mb-6 bg-amber-50 border border-amber-200 rounded-xl p-4 flex items-center gap-3 text-sm text-amber-900">
    <i class="fas fa-bell text-amber-600"></i>
    <div>
        <span class="font-bold">{{ $unplacedCount }} perusahaan peserta</span> belum lengkap penempatan tenant/ruangan atau ruangan interviewnya. Isi kolom penempatan di bawah lalu cetak tanda ruangan A4.
    </div>
</div>
@endif

@if($event->panitia)
<div class="card mb-6">
    <h2 class="text-base font-bold text-slate-900 mb-2">Panitia &amp; Pembagian Tugas</h2>
    <div class="text-sm text-slate-700 whitespace-pre-line">{{ $event->panitia }}</div>
</div>
@endif

<div class="card mb-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
        <div>
            <h2 class="text-base font-bold text-slate-900 mb-1">Perusahaan Peserta, Penempatan Tenant/Ruangan &amp; Cetak A4 ({{ $event->companies->count() }})</h2>
            <p class="text-xs text-slate-500">Tentukan nomor tenant atau ruangan untuk setiap perusahaan, atur ruangan interview bagi perusahaan yang mengajukan Walk-In Interview, lalu cetak penanda ruangan ukuran A4.</p>
        </div>
        <a href="{{ route('admin.jobfair.sarpras-pdf', [$event, 'preview' => 1]) }}" target="_blank" class="btn-secondary py-1.5 px-3 text-xs shrink-0 self-start sm:self-center">
            <i class="fas fa-tools text-brand-600"></i><span>Laporan Kebutuhan Sarpras (PDF)</span>
        </a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                    <th class="py-2 pr-3">Perusahaan &amp; Posisi</th>
                    <th class="py-2 pr-3">Kebutuhan Stan &amp; Status</th>
                    <th class="py-2 pr-3">Atur Tenant / Ruangan</th>
                    <th class="py-2">Cetak Tanda A4</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse($event->companies as $comp)
                <tr class="align-top">
                    <td class="py-3 pr-3">
                        <div class="font-semibold text-slate-900">{{ $comp->perusahaan->nama_perusahaan ?? '-' }}</div>
                        <div class="text-xs text-slate-600 mt-0.5">Posisi: {{ $comp->posisi_dibuka ?? '-' }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">Stan: {{ $comp->kebutuhan_stan ?? '-' }}</div>
                        @php
                            $cTotal = $comp->applications->count();
                            $cAntre = $comp->applications->where('status', 'antre_interview')->count();
                            $cSedang = $comp->applications->firstWhere('status', 'sedang_interview');
                            $cSelesai = $comp->applications->where('status', 'selesai')->count();
                        @endphp
                        <div class="text-[11px] text-slate-600 mt-1 flex flex-wrap gap-1.5">
                            <span class="badge badge-slate">{{ $cTotal }} melamar</span>
                            @if($cSedang)<span class="badge badge-blue">Sedang #{{ $cSedang->nomor_antrean }}</span>@endif
                            @if($cAntre > 0)<span class="badge badge-amber">{{ $cAntre }} antre</span>@endif
                            @if($cSelesai > 0)<span class="badge badge-green">{{ $cSelesai }} selesai</span>@endif
                        </div>
                    </td>
                    <td class="py-3 pr-3 space-y-1.5">
                        <div>
                            <span class="badge {{ $comp->status === 'disetujui' ? 'badge-green' : ($comp->status === 'batal' ? 'badge-red' : 'badge-amber') }}">{{ ucfirst($comp->status) }}</span>
                        </div>
                        <div class="text-xs">
                            <span class="text-slate-500">Tenant/Ruang:</span>
                            <span class="font-semibold text-brand-700">{{ $comp->booth_kode ?: 'Belum diisi' }}</span>
                        </div>
                        @if($comp->butuh_ruang_interview)
                            <div class="text-xs">
                                <span class="badge badge-green">Walk-In Interview</span>
                                <span class="block text-slate-700 font-semibold mt-0.5">Ruang: {{ $comp->ruang_interview ?: 'Belum diisi' }}</span>
                            </div>
                        @endif
                    </td>
                    <td class="py-3 pr-3">
                        @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
                            <form method="POST" action="{{ route('admin.jobfair.company.update', $comp) }}" class="space-y-2 max-w-sm">
                                @csrf @method('PATCH')
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <div>
                                        <label class="text-[11px] font-semibold text-slate-600 block mb-0.5">Tenant / Ruangan</label>
                                        <input name="booth_kode" value="{{ $comp->booth_kode }}" placeholder="Contoh: Tenant A-01 / Aula" class="input py-1 text-xs">
                                    </div>
                                    <div>
                                        <label class="text-[11px] font-semibold text-slate-600 block mb-0.5">Ruangan Interview</label>
                                        <input name="ruang_interview" value="{{ $comp->ruang_interview }}" placeholder="{{ $comp->butuh_ruang_interview ? 'Contoh: R. Interview 1' : 'Opsional' }}" class="input py-1 text-xs {{ $comp->butuh_ruang_interview && !$comp->ruang_interview ? 'border-amber-400 bg-amber-50/40' : '' }}">
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <label class="inline-flex items-center gap-1.5 text-xs text-slate-700">
                                        <input type="checkbox" name="butuh_ruang_interview" value="1" {{ $comp->butuh_ruang_interview ? 'checked' : '' }}>
                                        <span>Walk-In Interview</span>
                                    </label>
                                    <div class="flex items-center gap-1.5">
                                        <select name="status" class="input py-1 text-xs w-28">
                                            <option value="terdaftar" {{ $comp->status === 'terdaftar' ? 'selected' : '' }}>Terdaftar</option>
                                            <option value="disetujui" {{ $comp->status === 'disetujui' ? 'selected' : '' }}>Disetujui</option>
                                            <option value="batal" {{ $comp->status === 'batal' ? 'selected' : '' }}>Batal</option>
                                        </select>
                                        <button type="submit" class="btn-primary py-1 px-3 text-xs">Simpan</button>
                                    </div>
                                </div>
                            </form>
                        @endif
                    </td>
                    <td class="py-3">
                        @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
                            <div class="flex flex-col gap-1.5 whitespace-nowrap">
                                <a href="{{ route('admin.jobfair.company.print-tenant', $comp) }}" target="_blank" class="btn-secondary py-1.5 px-2.5 text-xs justify-start">
                                    <i class="fas fa-print text-brand-600"></i>
                                    <span>Print A4 Tenant</span>
                                </a>
                                @if($comp->butuh_ruang_interview)
                                    <a href="{{ route('admin.jobfair.company.print-interview', $comp) }}" target="_blank" class="btn-secondary py-1.5 px-2.5 text-xs justify-start border-emerald-300 text-emerald-800 hover:bg-emerald-50">
                                        <i class="fas fa-print text-emerald-600"></i>
                                        <span>Print A4 Ruang Interview</span>
                                    </a>
                                @endif
                            </div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-5 text-center text-slate-500">Belum ada perusahaan mendaftar stan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@php
    $alumniParticipantsCount = $event->participants->where('is_umum', false)->count();
    $umumParticipantsCount = $event->participants->where('is_umum', true)->count();
    $kategoriFilter = in_array(request('kategori'), ['alumni', 'umum'], true) ? request('kategori') : 'all';
    $filteredParticipants = $event->participants->when($kategoriFilter !== 'all', fn ($col) => $col->filter(fn ($p) => $kategoriFilter === 'umum' ? $p->is_umum : ! $p->is_umum));
@endphp

@if($event->terbuka_untuk_umum && auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
<div class="card mb-6 border-emerald-200 bg-gradient-to-r from-emerald-50/60 via-white to-slate-50">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700"><i class="fas fa-door-open mr-1"></i>QR Gerbang Check-In Mandiri (Peserta Umum)</div>
            <p class="text-xs text-slate-600 max-w-2xl">
                Tempelkan poster A4 QR ini di gerbang masuk agar pengunjung umum <strong>mengisi sendiri data diri &amp; upload CV PDF dari HP masing-masing</strong> (panitia tidak perlu mengetik manual), dan statusnya otomatis tercatat <strong>HADIR</strong>.
            </p>
            <div class="text-[11px] font-mono text-slate-500 break-all">Tautan Gerbang: {{ $event->gate_public_url }}</div>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('admin.jobfair.print-gate', $event) }}" target="_blank" class="btn-primary text-xs"><i class="fas fa-print"></i><span>Cetak Poster A4 Gerbang</span></a>
            <form method="POST" action="{{ route('admin.jobfair.regenerate-gate', $event) }}" onsubmit="return confirm('Acak ulang token QR Gerbang? Poster QR lama tidak akan bisa dipakai lagi.')">
                @csrf
                <button type="submit" class="btn-secondary text-xs"><i class="fas fa-sync-alt"></i><span>Acak Ulang QR</span></button>
            </form>
        </div>
    </div>

    <details class="mt-4 pt-3 border-t border-emerald-200/70">
        <summary class="cursor-pointer font-semibold text-xs text-slate-700 hover:text-brand-600 inline-flex items-center gap-1.5">
            <i class="fas fa-user-plus text-brand-600"></i><span>Bantuan panitia: daftarkan peserta umum secara manual (jika HP pengunjung bermasalah)</span>
        </summary>
        <form method="POST" action="{{ route('admin.jobfair.public.store', $event) }}" enctype="multipart/form-data" class="mt-3 pt-3 border-t border-emerald-200/60 grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
            @csrf
            <div><label class="label text-xs">Nama Lengkap *</label><input name="umum_nama" class="input text-xs" required></div>
            <div><label class="label text-xs">No. HP / WhatsApp *</label><input name="umum_phone" class="input text-xs" required></div>
            <div><label class="label text-xs">NIK / Identitas</label><input name="umum_nik" class="input text-xs"></div>
            <div>
                <label class="label text-xs">Pendidikan Terakhir *</label>
                <select name="umum_pendidikan" class="input text-xs" required>
                    @foreach(['SMK / SMA / Sederajat', 'D1 / D2 / D3', 'D4 / S1', 'SMP / Sederajat', 'Lainnya'] as $pend)
                        <option value="{{ $pend }}">{{ $pend }}</option>
                    @endforeach
                </select>
            </div>
            <div><label class="label text-xs">Asal Sekolah / Domisili</label><input name="umum_asal_sekolah" class="input text-xs"></div>
            <div><label class="label text-xs">Email</label><input type="email" name="umum_email" class="input text-xs"></div>
            <div class="md:col-span-2"><label class="label text-xs">Keahlian / Minat Posisi</label><input name="umum_keahlian" class="input text-xs"></div>
            <div><label class="label text-xs">CV PDF / Foto (Opsional, terkompres)</label><input type="file" name="umum_cv" accept="application/pdf,image/jpeg,image/png,image/webp" class="input text-xs"></div>
            <div class="md:col-span-3 flex flex-wrap items-center justify-between gap-3 pt-1">
                <label class="inline-flex items-center gap-2 text-xs text-slate-700 font-medium">
                    <input type="checkbox" name="langsung_hadir" value="1" checked class="rounded border-slate-300 text-brand-600">
                    <span>Langsung tandai HADIR (Check-In sekarang)</span>
                </label>
                <button type="submit" class="btn-primary text-xs"><i class="fas fa-qrcode"></i><span>Simpan &amp; Terbitkan Tiket QR</span></button>
            </div>
        </form>
    </details>
</div>
@endif

<div class="card">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
        <div>
            <h2 class="text-base font-bold text-slate-900">Peserta &amp; Presensi Job Fair ({{ $event->participants->count() }})</h2>
            <p class="text-xs text-slate-500">
                Alumni/Siswa: <strong>{{ $alumniParticipantsCount }}</strong> &middot; Umum: <strong>{{ $umumParticipantsCount }}</strong> &middot; Unduh presensi (PDF/Excel/CSV), scan QR tiket, edit, atau hapus presensi.
            </p>
        </div>
        <div class="flex flex-wrap gap-1.5 shrink-0">
            <a href="{{ route('admin.jobfair.attendance.export', [$event, 'format' => 'pdf', 'kategori' => $kategoriFilter !== 'all' ? $kategoriFilter : null]) }}" class="btn-secondary text-xs py-1.5 px-2.5"><i class="fas fa-file-pdf text-rose-600"></i><span>Unduh PDF</span></a>
            <a href="{{ route('admin.jobfair.attendance.export', [$event, 'format' => 'xls', 'kategori' => $kategoriFilter !== 'all' ? $kategoriFilter : null]) }}" class="btn-secondary text-xs py-1.5 px-2.5"><i class="fas fa-file-excel text-emerald-700"></i><span>Excel</span></a>
            <a href="{{ route('admin.jobfair.attendance.export', [$event, 'format' => 'csv', 'kategori' => $kategoriFilter !== 'all' ? $kategoriFilter : null]) }}" class="btn-secondary text-xs py-1.5 px-2.5"><i class="fas fa-file-csv text-slate-600"></i><span>CSV</span></a>
            @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
                <a href="{{ route('admin.jobfair.scan', $event) }}" class="btn-primary text-xs py-1.5 px-3"><i class="fas fa-qrcode"></i><span>Scanner QR</span></a>
            @endif
        </div>
    </div>

    @if($event->terbuka_untuk_umum || $umumParticipantsCount > 0)
        <div class="flex flex-wrap gap-1.5 mb-4">
            <a href="{{ route('admin.jobfair.show', $event) }}" class="px-3 py-1 rounded-lg text-xs font-semibold {{ $kategoriFilter === 'all' ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">Semua ({{ $event->participants->count() }})</a>
            <a href="{{ route('admin.jobfair.show', [$event, 'kategori' => 'alumni']) }}" class="px-3 py-1 rounded-lg text-xs font-semibold {{ $kategoriFilter === 'alumni' ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">Alumni / Siswa ({{ $alumniParticipantsCount }})</a>
            <a href="{{ route('admin.jobfair.show', [$event, 'kategori' => 'umum']) }}" class="px-3 py-1 rounded-lg text-xs font-semibold {{ $kategoriFilter === 'umum' ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">Peserta Umum ({{ $umumParticipantsCount }})</a>
        </div>
    @endif

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                    <th class="py-2 pr-3">Peserta</th>
                    <th class="py-2 pr-3">Jurusan / Pendidikan</th>
                    <th class="py-2 pr-3">Kode Tiket</th>
                    <th class="py-2 pr-3">Status</th>
                    <th class="py-2 pr-3">Check-in &amp; Catatan</th>
                    <th class="py-2">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse($filteredParticipants as $p)
                <tr class="align-top">
                    <td class="py-2.5 pr-3">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-semibold text-slate-900">{{ $p->nama_peserta }}</span>
                            <span class="badge {{ $p->is_umum ? 'badge-amber' : 'badge-blue' }} text-[10px]">{{ $p->kategori_label }}</span>
                        </div>
                        <div class="text-xs text-slate-500">{{ $p->email_peserta ?? $p->phone_peserta ?? '' }}</div>
                    </td>
                    <td class="py-2.5 pr-3 text-xs">{{ $p->latar_label }}</td>
                    <td class="py-2.5 pr-3 font-mono text-xs text-brand-700">{{ $p->token }}</td>
                    <td class="py-2.5 pr-3">
                        <span class="badge {{ $p->status === 'hadir' ? 'badge-green' : ($p->status === 'batal' ? 'badge-red' : 'badge-slate') }}">{{ ucfirst($p->status) }}</span>
                    </td>
                    <td class="py-2.5 pr-3 text-xs tabular-nums">
                        <div>{{ optional($p->checked_in_at)->format('d/m/Y H:i') ?? '-' }}</div>
                        @if($p->catatan)<div class="text-slate-500 mt-0.5">{{ $p->catatan }}</div>@endif
                    </td>
                    <td class="py-2.5">
                        @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
                            <div class="flex flex-wrap items-center gap-3 whitespace-nowrap text-xs font-semibold">
                                <a href="{{ route('admin.jobfair.checkin', $p->token) }}" class="{{ $p->checked_in_at ? 'text-slate-600' : 'text-brand-600' }} hover:underline">
                                    {{ $p->checked_in_at ? 'Detail' : 'Check-in' }}
                                </a>
                                @if($p->is_umum)
                                    <a href="{{ route('jobfair.public.ticket', $p->token) }}" target="_blank" class="text-emerald-700 hover:underline">Tiket</a>
                                    @if($p->umum_cv_path)
                                        <a href="{{ route('admin.jobfair.participant.cv', [$p, 'inline' => 1]) }}" target="_blank" class="text-brand-600 hover:underline">Lihat CV</a>
                                    @endif
                                @endif
                                <button type="button" onclick="toggleEditPresensi({{ $p->id }})" class="text-amber-700 hover:underline">Edit</button>
                                <form method="POST" action="{{ route('admin.jobfair.attendance.destroy', $p) }}" onsubmit="return confirm('Hapus data presensi {{ $p->nama_peserta }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                                </form>
                            </div>
                        @else
                            <span class="text-xs text-slate-400">-</span>
                        @endif
                    </td>
                </tr>
                @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
                <tr id="edit-presensi-{{ $p->id }}" class="hidden bg-slate-50">
                    <td colspan="6" class="p-3">
                        <form method="POST" action="{{ route('admin.jobfair.attendance.update', $p) }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2.5 items-end">
                            @csrf @method('PATCH')
                            <div>
                                <label class="label text-xs">Status Presensi</label>
                                <select name="status" class="input py-1 text-xs">
                                    <option value="terdaftar" {{ $p->status === 'terdaftar' ? 'selected' : '' }}>Terdaftar</option>
                                    <option value="hadir" {{ $p->status === 'hadir' ? 'selected' : '' }}>Hadir</option>
                                    <option value="batal" {{ $p->status === 'batal' ? 'selected' : '' }}>Batal</option>
                                </select>
                            </div>
                            <div>
                                <label class="label text-xs">Waktu Check-in</label>
                                <input type="datetime-local" name="checked_in_at" value="{{ optional($p->checked_in_at)->format('Y-m-d\TH:i') }}" class="input py-1 text-xs">
                            </div>
                            <div>
                                <label class="label text-xs">Catatan</label>
                                <input type="text" name="catatan" value="{{ $p->catatan }}" placeholder="Keterangan presensi..." class="input py-1 text-xs">
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="submit" class="btn-primary py-1.5 px-3 text-xs">Simpan</button>
                                <button type="button" onclick="toggleEditPresensi({{ $p->id }})" class="btn-secondary py-1.5 px-3 text-xs">Batal</button>
                            </div>
                        </form>
                    </td>
                </tr>
                @endif
            @empty
                <tr><td colspan="6" class="py-6 text-center text-slate-500">Belum ada peserta terdaftar.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<script>
function toggleEditPresensi(id) {
    const row = document.getElementById('edit-presensi-' + id);
    if (row) row.classList.toggle('hidden');
}
</script>
@endsection
