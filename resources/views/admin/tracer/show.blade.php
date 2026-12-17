@extends('layouts.app')

@section('title', 'Kelola Tracer: '.$period->nama)

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
    <div>
        <div class="flex items-center gap-2">
            <h1 class="text-2xl font-bold text-slate-900">{{ $period->nama }}</h1>
            <span class="badge {{ $period->is_active ? 'badge-green' : 'badge-slate' }}">{{ $period->is_active ? 'Aktif' : 'Nonaktif' }}</span>
        </div>
        <p class="text-sm text-slate-600 mt-1">Target lulus: {{ $period->tahun_lulus_target ?? 'Semua angkatan' }} &middot; Periode: {{ optional($period->mulai)->format('d/m/Y') ?? '-' }} s.d. {{ optional($period->selesai)->format('d/m/Y') ?? '-' }}</p>
    </div>
    <div class="flex gap-2 flex-wrap">
        @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
            <a href="{{ route('admin.tracer.edit', $period) }}" class="btn-secondary">Edit Periode</a>
            <form method="POST" action="{{ route('admin.tracer.destroy', $period) }}" class="inline" onsubmit="return confirm('Hapus periode tracer {{ addslashes($period->nama) }} beserta seluruh datanya?')">
                @csrf
                @method('DELETE')
                <button class="px-3.5 py-2 rounded-xl bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700 transition" type="submit">Hapus Periode</button>
            </form>
            <form method="POST" action="{{ route('admin.tracer.reminder', $period) }}" class="inline">
                @csrf
                <button class="btn-secondary" type="submit"><i class="far fa-envelope"></i><span>Kirim Pengingat</span></button>
            </form>
        @endif
        <a href="{{ route('admin.tracer.export', $period) }}" class="btn-secondary"><i class="fas fa-file-csv"></i><span>Ekspor CSV</span></a>
        <a href="{{ route('admin.tracer.export', [$period, 'format' => 'xls']) }}" class="btn-secondary"><i class="fas fa-file-excel"></i><span>Ekspor Excel</span></a>
        <a href="{{ route('admin.tracer.pdf', $period) }}" class="btn-secondary"><i class="fas fa-file-pdf"></i><span>Unduh PDF</span></a>
        <a href="{{ route('admin.tracer.export', [$period, 'format' => 'dinas']) }}" class="btn-primary"><i class="fas fa-university"></i><span>Ekspor Format Dinas</span></a>
        <a href="{{ route('admin.tracer.index') }}" class="btn-secondary">Kembali</a>
    </div>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="card"><div class="text-xs text-slate-500">Total Undangan</div><div class="text-2xl font-bold text-brand-600 tabular-nums mt-1">{{ $stats['total'] }}</div></div>
    <div class="card"><div class="text-xs text-slate-500">Sudah Mengisi</div><div class="text-2xl font-bold text-emerald-700 tabular-nums mt-1">{{ $stats['filled'] }}</div></div>
    <div class="card"><div class="text-xs text-slate-500">Belum Mengisi</div><div class="text-2xl font-bold text-amber-700 tabular-nums mt-1">{{ $stats['total'] - $stats['filled'] }}</div></div>
    <div class="card"><div class="text-xs text-slate-500">Tingkat Respons</div><div class="text-2xl font-bold text-slate-900 tabular-nums mt-1">{{ $stats['percent'] }}%</div></div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <div class="card">
        <div class="flex items-center justify-between mb-3 gap-2">
            <h2 class="text-base font-bold text-slate-900">Daftar Pertanyaan ({{ $period->questions->count() }})</h2>
            @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']) && !$period->responses()->exists())
                <form method="POST" action="{{ route('admin.tracer.seed-dinas', $period) }}" onsubmit="return confirm('Muat ulang pertanyaan dengan templat standar Dinas Pendidikan (SMK)?')">
                    @csrf
                    <button type="submit" class="btn-secondary text-xs py-1 px-2.5">Muat Templat Dinas</button>
                </form>
            @endif
        </div>
        <div class="space-y-2 text-sm max-h-96 overflow-y-auto pr-1">
            @foreach($period->questions as $q)
                <div class="border border-slate-200 rounded-lg p-3 flex justify-between items-start gap-3 bg-slate-50">
                    <div>
                        <div class="font-semibold text-slate-900">{{ $q->urutan }}. {{ $q->pertanyaan }} @if($q->wajib)<span class="text-rose-600">*</span>@endif</div>
                        <div class="text-slate-500 text-xs mt-0.5">
                            Tipe: {{ $q->tipe }} &middot; {{ $q->untuk_status ? 'Khusus: '.$q->untuk_status : 'Semua status' }}
                            @if($q->opsi) &middot; Opsi: {{ implode(', ', $q->opsi) }} @endif
                        </div>
                    </div>
                    @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
                    <form method="POST" action="{{ route('admin.tracer.questions.destroy', [$period, $q]) }}" onsubmit="return confirm('Hapus pertanyaan ini?')">
                        @csrf @method('DELETE')
                        <button class="text-rose-600 text-xs font-semibold hover:underline shrink-0">Hapus</button>
                    </form>
                    @endif
                </div>
            @endforeach
        </div>
        @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
        <details class="mt-4 pt-3 border-t border-slate-100">
            <summary class="cursor-pointer text-brand-600 text-sm font-semibold">+ Tambah pertanyaan kustom</summary>
            <form method="POST" action="{{ route('admin.tracer.questions.store', $period) }}" class="mt-3 space-y-3">
                @csrf
                <div><label class="label">Bagian / Seksi</label><input class="input" name="bagian" placeholder="Contoh: B. Data Pekerjaan (Jika Bekerja)"></div>
                <div><label class="label">Pertanyaan</label><input class="input" name="pertanyaan" required></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="label">Tipe</label><select class="input" name="tipe"><option value="text">Teks singkat</option><option value="textarea">Teks panjang</option><option value="radio">Pilihan (radio)</option><option value="select">Pilihan (dropdown)</option><option value="number">Angka</option></select></div>
                    <div><label class="label">Untuk status</label><select class="input" name="untuk_status"><option value="">Semua</option><option value="bekerja">Bekerja</option><option value="kuliah">Kuliah</option><option value="wirausaha">Wirausaha</option><option value="belum_bekerja">Belum Bekerja</option><option value="lainnya">Lainnya</option></select></div>
                </div>
                <div><label class="label">Opsi (pisahkan koma, untuk radio/select)</label><input class="input" name="opsi" placeholder="Contoh: Sesuai, Cukup Sesuai, Tidak Sesuai"></div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div><label class="label">Urutan</label><input class="input" type="number" name="urutan" min="0" value="{{ ($period->questions->max('urutan') ?? 0) + 1 }}"></div>
                    <div class="flex items-end pb-2"><label class="text-sm text-slate-700 inline-flex items-center gap-2"><input type="checkbox" name="wajib" value="1" class="rounded border-slate-300">Wajib diisi</label></div>
                    <div class="flex items-end pb-2"><label class="text-sm text-slate-700 inline-flex items-center gap-2"><input type="checkbox" name="is_status_question" value="1" class="rounded border-slate-300">Penentu status</label></div>
                </div>
                <button class="btn-primary" type="submit">Simpan Pertanyaan</button>
            </form>
        </details>
        @endif
    </div>

    <div class="card flex flex-col justify-between">
        <div>
            <h2 class="text-base font-bold text-slate-900 mb-2">Undangan &amp; Tautan Unik Alumni</h2>
            <p class="text-sm text-slate-600 leading-relaxed mb-4">
                Setiap alumni mendapat tautan unik untuk mengisi tracer study tanpa login (ramah ponsel). Tombol <strong>Kirim Pengingat</strong> di atas akan memproses pengingat email ke alumni yang belum mengisi.
            </p>
            @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
                <form method="POST" action="{{ route('admin.tracer.invitations.generate', $period) }}" class="mb-4">
                    @csrf
                    <button class="btn-primary" type="submit" onclick="return confirm('Generate undangan untuk alumni {{ $period->tahun_lulus_target ? 'angkatan '.$period->tahun_lulus_target : 'semua angkatan' }}?')">
                        <i class="fas fa-link"></i><span>Generate Undangan ({{ $period->tahun_lulus_target ? 'Angkatan '.$period->tahun_lulus_target : 'Semua Alumni' }})</span>
                    </button>
                </form>
            @endif
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 text-xs text-slate-600">
            Total undangan dibuat: <strong class="text-slate-900">{{ $period->invitations->count() }}</strong>. Anda dapat menyalin tautan individu dari tabel di bawah untuk dibagikan langsung via chat wali kelas.
        </div>
    </div>
</div>

<div class="card">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
        <h2 class="text-base font-bold text-slate-900">Daftar Undangan &amp; Pemantauan Respons ({{ $invitations->count() }})</h2>
    </div>
    <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 mb-4">
        <select name="status_isi" class="input text-xs py-1.5">
            <option value="">Semua status isi</option>
            <option value="belum" {{ request('status_isi') === 'belum' ? 'selected' : '' }}>Belum mengisi</option>
            <option value="sudah" {{ request('status_isi') === 'sudah' ? 'selected' : '' }}>Sudah mengisi</option>
        </select>
        <select name="jurusan_id" class="input text-xs py-1.5">
            <option value="">Semua jurusan</option>
            @foreach($jurusans as $j)
                <option value="{{ $j->id }}" {{ request('jurusan_id') == $j->id ? 'selected' : '' }}>{{ $j->nama }}</option>
            @endforeach
        </select>
        <input name="tahun_lulus" value="{{ request('tahun_lulus') }}" placeholder="Angkatan (tahun)" class="input text-xs py-1.5">
        <input name="wali_kelas" value="{{ request('wali_kelas') }}" placeholder="Nama wali kelas..." class="input text-xs py-1.5">
        <button type="submit" class="btn-secondary text-xs py-1.5">Filter Respons</button>
    </form>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                    <th class="py-2.5 pr-3">Alumni</th>
                    <th class="py-2.5 pr-3">Jurusan / Angkatan / Wali</th>
                    <th class="py-2.5 pr-3">Status</th>
                    <th class="py-2.5 pr-3">Waktu Isi</th>
                    <th class="py-2.5">Tautan Unik</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse($invitations as $inv)
                <tr>
                    <td class="py-2.5 pr-3">
                        <div class="font-semibold text-slate-900">{{ $inv->alumni->user->name ?? '-' }}</div>
                        <div class="text-xs text-slate-500">{{ $inv->alumni->user->email ?? '' }}</div>
                    </td>
                    <td class="py-2.5 pr-3 text-slate-700">
                        <div>{{ $inv->alumni->jurusan->nama ?? '-' }} / {{ $inv->alumni->tahun_lulus ?? '-' }}</div>
                        @if($inv->alumni?->wali_kelas)<div class="text-xs text-slate-400">Wali: {{ $inv->alumni->wali_kelas }}</div>@endif
                    </td>
                    <td class="py-2.5 pr-3">
                        <span class="badge {{ $inv->filled_at ? 'badge-green' : 'badge-amber' }}">{{ $inv->filled_at ? 'Sudah' : 'Belum' }}</span>
                    </td>
                    <td class="py-2.5 pr-3 text-slate-600 tabular-nums">{{ optional($inv->filled_at)->format('d/m/Y H:i') ?? '-' }}</td>
                    <td class="py-2.5">
                        <div class="flex items-center gap-1.5">
                            <input class="input py-1 text-xs font-mono" style="min-width:240px" readonly value="{{ $inv->url }}" onclick="this.select()">
                            <button type="button" class="btn-secondary py-1 px-2.5 text-xs shrink-0" onclick="navigator.clipboard?.writeText('{{ $inv->url }}')">Salin</button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-6 text-center text-slate-500">Tidak ada undangan sesuai filter.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
