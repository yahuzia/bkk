@extends('layouts.app')

@section('title', 'Detail Alumni')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $alumni->user->name ?? 'Detail Alumni' }}</h1>
            <p class="text-sm text-slate-500">
                {{ $alumni->jurusan->nama ?? '-' }} &middot; Angkatan {{ $alumni->tahun_lulus }}
                @if($alumni->is_siswa_kelas_12)<span class="badge badge-amber ml-1">Siswa Kelas 12</span>@endif
                @if($alumni->perlu_verifikasi_bkk)<span class="badge badge-amber ml-1">Perlu Verifikasi BKK</span>@elseif($alumni->verified_at)<span class="badge badge-green ml-1">Terverifikasi BKK</span>@endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
                <a href="{{ route('admin.alumni.edit', $alumni) }}" class="btn-primary">Edit Data Alumni</a>
                <form method="POST" action="{{ route('admin.alumni.destroy', $alumni) }}" class="inline" onsubmit="return confirm('Hapus data alumni {{ addslashes($alumni->user?->name ?? 'ini') }}? Akun loginnya akan dinonaktifkan.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700 transition">Hapus Alumni</button>
                </form>
            @endif
            <a href="{{ route('admin.alumni.index') }}" class="btn-secondary">Kembali</a>
        </div>
    </div>

    @if(($alumni->perlu_verifikasi_bkk || !$alumni->nis || !$alumni->nisn) && auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
        <div class="card border-amber-300 bg-amber-50/60">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div>
                    <h2 class="text-sm font-bold text-amber-950"><i class="fas fa-user-check text-amber-600 mr-1.5"></i>Verifikasi Alumni Angkatan Lama (Lupa NIS/NISN)</h2>
                    <p class="text-xs text-amber-900 mt-0.5">Periksa data kelulusan dari buku induk/angkatan lalu isi NIS/NISN bila ditemukan (opsional) dan klik Verifikasi Alumni.</p>
                </div>
                <form method="POST" action="{{ route('admin.alumni.verify', $alumni) }}" class="flex flex-wrap items-end gap-2">
                    @csrf
                    <div>
                        <label class="label text-[11px]">NIS (Opsional)</label>
                        <input name="nis" value="{{ old('nis', $alumni->nis) }}" class="input py-1.5 text-xs w-32" placeholder="NIS">
                    </div>
                    <div>
                        <label class="label text-[11px]">NISN (Opsional)</label>
                        <input name="nisn" value="{{ old('nisn', $alumni->nisn) }}" class="input py-1.5 text-xs w-36" placeholder="NISN">
                    </div>
                    <button type="submit" class="btn-primary py-1.5 px-4 text-xs"><i class="fas fa-check-circle"></i><span>Verifikasi Alumni</span></button>
                </form>
            </div>
        </div>
    @endif

    @if($alumni->deletion_requested_at)
        <div class="bg-rose-50 border border-rose-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-sm text-rose-900">
            <div><strong>Permintaan Penghapusan Data:</strong> Alumni meminta peninjauan/penghapusan data pada {{ $alumni->deletion_requested_at->format('d/m/Y H:i') }}.</div>
            @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
                <form method="POST" action="{{ route('admin.alumni.clear-deletion', $alumni) }}">
                    @csrf
                    <button type="submit" class="btn-secondary text-xs">Tandai Selesai Ditinjau</button>
                </form>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="card">
            <h2 class="text-base font-bold text-slate-900 mb-3">Identitas &amp; Domisili</h2>
            <dl class="text-sm divide-y divide-slate-100">
                <div class="py-1.5 flex justify-between gap-3"><dt class="text-slate-500">Email</dt><dd class="text-slate-900">{{ $alumni->user->email ?? '-' }}</dd></div>
                <div class="py-1.5 flex justify-between gap-3"><dt class="text-slate-500">HP / WA</dt><dd class="text-slate-900">{{ $alumni->user->phone ?? '-' }}</dd></div>
                <div class="py-1.5 flex justify-between gap-3"><dt class="text-slate-500">NIS / NISN</dt><dd class="text-slate-900">{{ $alumni->nis ?: '-' }} / {{ $alumni->nisn ?: '-' }}</dd></div>
                <div class="py-1.5 flex justify-between gap-3"><dt class="text-slate-500">Tanggal Lahir</dt><dd class="text-slate-900">{{ optional($alumni->tanggal_lahir)->format('d/m/Y') ?? '-' }}</dd></div>
                <div class="py-1.5 flex justify-between gap-3"><dt class="text-slate-500">Wali Kelas</dt><dd class="text-slate-900">{{ $alumni->wali_kelas ?? '-' }}</dd></div>
                <div class="py-1.5 flex justify-between gap-3"><dt class="text-slate-500">Status</dt><dd><span class="badge badge-blue">{{ $alumni->status_label }}</span></dd></div>
                <div class="py-1.5 flex justify-between gap-3"><dt class="text-slate-500">Alamat</dt><dd class="text-slate-900 text-right">{{ $alumni->alamat ?? '-' }}</dd></div>
            </dl>
        </div>

        <div class="card">
            <h2 class="text-base font-bold text-slate-900 mb-3">Pekerjaan / Kuliah / Keahlian</h2>
            <dl class="text-sm divide-y divide-slate-100">
                <div class="py-1.5 flex justify-between gap-3"><dt class="text-slate-500">Pekerjaan</dt><dd class="text-slate-900">{{ $alumni->pekerjaan ?? '-' }}</dd></div>
                <div class="py-1.5 flex justify-between gap-3"><dt class="text-slate-500">Perusahaan</dt><dd class="text-slate-900">{{ $alumni->nama_perusahaan ?? '-' }}</dd></div>
                <div class="py-1.5 flex justify-between gap-3"><dt class="text-slate-500">Posisi</dt><dd class="text-slate-900">{{ $alumni->posisi ?? '-' }}</dd></div>
                <div class="py-1.5 flex justify-between gap-3"><dt class="text-slate-500">Kuliah di</dt><dd class="text-slate-900">{{ $alumni->nama_pt ?? '-' }} {{ $alumni->jurusan_pt ? '('.$alumni->jurusan_pt.')' : '' }}</dd></div>
                <div class="py-1.5 flex justify-between gap-3"><dt class="text-slate-500">Keahlian</dt><dd class="text-slate-900 text-right">{{ $alumni->keahlian_text ?: '-' }}</dd></div>
            </dl>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="card space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">Tautan Update Kontak Mandiri</h2>
                @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk', 'guru_kaprog']))
                    <form method="POST" action="{{ route('admin.alumni.contact-token', $alumni) }}">
                        @csrf
                        <button type="submit" class="btn-secondary text-xs py-1 px-3">{{ $alumni->contact_update_token ? 'Siap Pakai' : 'Buat Tautan' }}</button>
                    </form>
                @endif
            </div>
            @if($alumni->contact_update_token)
                @php $contactUrl = route('alumni.contact.edit', $alumni->contact_update_token); @endphp
                <div class="flex gap-2">
                    <input class="input text-xs font-mono" readonly value="{{ $contactUrl }}" onclick="this.select()">
                    <button type="button" class="btn-secondary text-xs shrink-0" onclick="navigator.clipboard?.writeText('{{ $contactUrl }}')">Salin</button>
                </div>
            @else
                <p class="text-xs text-slate-500">Klik "Buat Tautan" agar alumni dapat memperbarui nomor HP/email/alamat tanpa harus login.</p>
            @endif
        </div>

        <div class="card">
            <h2 class="text-base font-bold text-slate-900 mb-3">Sertifikat &amp; Portofolio Alumni</h2>
            @if($alumni->portofolio_path)
                <div class="mb-3 rounded-xl bg-indigo-50/70 border border-indigo-200 px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2 min-w-0">
                        <i class="fas fa-folder-open text-indigo-600 shrink-0"></i>
                        <span class="font-semibold text-slate-800 truncate">Portofolio: {{ $alumni->portofolio_asli ?: 'Portofolio.pdf' }}</span>
                    </div>
                    <a href="{{ route('alumni.portofolio.preview', $alumni) }}" target="_blank" class="text-brand-600 hover:underline font-semibold shrink-0">Lihat PDF</a>
                </div>
            @endif
            @if($alumni->sertifikats->isEmpty())
                <p class="text-sm text-slate-500">Belum ada sertifikat.</p>
            @else
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach($alumni->sertifikats as $s)
                        <li class="py-2 flex items-center justify-between">
                            <span>{{ $s->nama }} <span class="text-slate-500 text-xs">({{ $s->penerbit ?? '-' }}, {{ $s->tahun ?? '-' }})</span></span>
                            @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
                                <a class="text-brand-600 hover:underline text-xs font-semibold" href="{{ route('admin.sertifikat.download', $s) }}">Unduh</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <div class="card">
        <h2 class="text-base font-bold text-slate-900 mb-3">Riwayat Kontak oleh Staf / Wali Kelas</h2>
        @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk', 'guru_kaprog']))
        <form method="POST" action="{{ route('admin.alumni.contact-log', $alumni) }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 mb-4 pb-4 border-b border-slate-100">
            @csrf
            <select name="metode" class="input text-xs">
                <option value="WhatsApp">WhatsApp</option>
                <option value="Telepon">Telepon</option>
                <option value="Email">Email</option>
                <option value="Tatap Muka">Tatap Muka</option>
            </select>
            <input name="hasil" class="input text-xs" placeholder="Hasil (misal: Terhubung / No tidak aktif)">
            <input name="catatan" class="input text-xs" placeholder="Catatan kontak..." required>
            <button type="submit" class="btn-primary text-xs">Catat Kontak</button>
        </form>
        @endif
        <div class="divide-y divide-slate-100 text-sm">
            @forelse($alumni->contactLogs as $log)
                <div class="py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                    <div>
                        <span class="badge badge-slate mr-1.5">{{ $log->metode }}</span>
                        <span class="font-semibold text-slate-900">{{ $log->hasil ?? 'Dicatat' }}</span>
                        <span class="text-slate-600">&mdash; {{ $log->catatan }}</span>
                        <span class="text-xs text-slate-400 ml-1">({{ $log->staff->name ?? 'Staf' }})</span>
                    </div>
                    <span class="text-xs text-slate-400 tabular-nums">{{ $log->created_at->format('d/m/Y H:i') }}</span>
                </div>
            @empty
                <p class="text-xs text-slate-500 py-2">Belum ada riwayat kontak.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
