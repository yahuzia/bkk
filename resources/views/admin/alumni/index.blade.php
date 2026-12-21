@extends('layouts.app')
@section('title', 'Data Alumni')
@section('content')
<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Data Alumni</h2>
        <p class="text-gray-600">Daftar alumni terdaftar di sistem BKK.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
            <a href="{{ route('admin.alumni.create') }}" class="btn-primary">+ Tambah Alumni</a>
            <a href="{{ route('admin.alumni.import') }}" class="btn-secondary">Impor CSV</a>
        @endif
        <a href="{{ route('admin.alumni.export') }}" class="btn-secondary">Ekspor CSV</a>
        <a href="{{ route('admin.alumni.export', ['format' => 'xls']) }}" class="btn-secondary">Ekspor Excel</a>
        <a href="{{ route('admin.dashboard') }}" class="btn-secondary">Kembali</a>
    </div>
</div>

<div class="card mb-6">
    <form method="GET" class="grid grid-cols-1 md:grid-cols-6 gap-3">
        <input class="input" name="q" value="{{ request('q') }}" placeholder="Cari nama/NIS/email...">
        <select class="input" name="jurusan_id">
            <option value="">Semua jurusan</option>
            @foreach($jurusans as $j)
                <option value="{{ $j->id }}" {{ request('jurusan_id')==$j->id?'selected':'' }}>{{ $j->nama }}</option>
            @endforeach
        </select>
        <input class="input" name="tahun_lulus" value="{{ request('tahun_lulus') }}" placeholder="Tahun lulus">
        <select class="input" name="status">
            <option value="">Semua status</option>
            @foreach(['bekerja'=>'Bekerja','kuliah'=>'Kuliah','wirausaha'=>'Wirausaha','belum_bekerja'=>'Belum Bekerja','lainnya'=>'Lainnya'] as $v=>$l)
                <option value="{{ $v }}" {{ request('status')==$v?'selected':'' }}>{{ $l }}</option>
            @endforeach
        </select>
        <label class="inline-flex items-center gap-2 text-xs text-slate-700 px-2">
            <input type="checkbox" name="perlu_verifikasi" value="1" {{ request('perlu_verifikasi') ? 'checked' : '' }} class="rounded border-slate-300">
            <span>Perlu verifikasi BKK @if(($unverifiedCount ?? 0) > 0)({{ $unverifiedCount }})@endif</span>
        </label>
        <button class="btn-primary" type="submit">Filter</button>
    </form>
</div>

@if(($unverifiedCount ?? 0) > 0 && auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
<div class="mb-4 bg-amber-50 border border-amber-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div class="text-sm text-amber-950">
        Terdapat <strong>{{ $unverifiedCount }}</strong> alumni mendaftar tanpa NIS/NISN (<strong>Perlu Verifikasi BKK</strong>). Anda bisa verifikasi massal berdasarkan tahun lulus atau klik <em>Verifikasi</em> per baris.
    </div>
    <form method="POST" action="{{ route('admin.alumni.verify-bulk') }}" class="flex items-center gap-2" onsubmit="return confirm('Verifikasi alumni bertanda Perlu Verifikasi?')">
        @csrf
        <input type="number" name="tahun_lulus" placeholder="Tahun (opsional)" class="input py-1.5 text-xs w-32 bg-white">
        <button type="submit" class="px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-semibold text-xs shrink-0 transition">Verifikasi Alumni</button>
    </form>
</div>
@endif

@if(($kelas12Count ?? 0) > 0 && auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
<div class="mb-6 bg-brand-50 border border-brand-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div class="text-sm text-brand-900">
        Terdapat <strong>{{ $kelas12Count }}</strong> siswa kelas 12 terdaftar. Saat kelulusan, promosikan status mereka menjadi alumni.
    </div>
    <form method="POST" action="{{ route('admin.alumni.promote') }}" class="flex items-center gap-2" onsubmit="return confirm('Luluskan siswa kelas 12 menjadi alumni?')">
        @csrf
        <input type="number" name="tahun_lulus" placeholder="Tahun (opsional)" class="input py-1.5 text-xs w-32">
        <button type="submit" class="btn-primary py-1.5 px-3 text-xs shrink-0">Luluskan ke Alumni</button>
    </form>
</div>
@endif

<div class="card">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="text-left text-gray-500 border-b">
                <th class="py-2 pr-3">Nama</th><th class="py-2 pr-3">NIS/NISN</th><th class="py-2 pr-3">Jurusan</th><th class="py-2 pr-3">Lulus</th><th class="py-2 pr-3">Status</th><th class="py-2">Aksi</th>
            </tr></thead>
            <tbody>
            @forelse($alumnis as $a)
                <tr class="border-b">
                    <td class="py-2 pr-3">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-medium text-gray-900">{{ $a->user->name ?? '-' }}</span>
                            @if($a->is_siswa_kelas_12)
                                <span class="badge badge-blue text-[10px]">Siswa Kelas 12</span>
                            @endif
                            @if($a->perlu_verifikasi_bkk)
                                <span class="badge badge-amber text-[10px]">Perlu Verifikasi</span>
                            @endif
                        </div>
                        <div class="text-gray-500 text-xs">{{ $a->user->email ?? '' }}</div>
                        @if($a->perlu_verifikasi_bkk && isset($verificationSuggestions[$a->id]))
                            @php
                                $sug = $verificationSuggestions[$a->id];
                                $cand = $sug['candidate'];
                            @endphp
                            <div class="mt-1.5 rounded-lg bg-indigo-50 border border-indigo-200 px-2.5 py-1.5 text-[11px] text-indigo-950 space-y-1">
                                <div>
                                    <span class="font-bold text-indigo-800"><i class="fas fa-magic mr-1"></i>Saran {{ $sug['confidence'] }}% mirip:</span>
                                    {{ $cand->user?->name ?? '-' }} (NIS: {{ $cand->nis ?: '-' }} &middot; {{ $cand->jurusan?->kode ?? '-' }} {{ $cand->tahun_lulus }})
                                </div>
                                @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
                                    <form method="POST" action="{{ route('admin.alumni.merge', $a) }}" onsubmit="return confirm('Gabungkan data {{ addslashes($a->user?->name ?? 'ini') }} ke data induk {{ addslashes($cand->user?->name ?? '-') }} (NIS {{ $cand->nis ?: '-' }})?')">
                                        @csrf
                                        <input type="hidden" name="target_id" value="{{ $cand->id }}">
                                        <button type="submit" class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-[10px]">
                                            <i class="fas fa-code-branch"></i><span>Gabung ke Data Induk &amp; Verifikasi</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </td>
                    <td class="py-2 pr-3 text-gray-700">{{ $a->nis ?: '-' }} / {{ $a->nisn ?: '-' }}</td>
                    <td class="py-2 pr-3 text-gray-700">{{ $a->jurusan->nama ?? '-' }}</td>
                    <td class="py-2 pr-3 text-gray-700">{{ $a->tahun_lulus }}</td>
                    <td class="py-2 pr-3"><span class="px-2 py-1 rounded bg-gray-100 text-gray-700 text-xs">{{ $a->status_label }}</span></td>
                    <td class="py-2">
                        <div class="flex flex-wrap items-center gap-2 text-xs font-medium">
                            <a class="text-blue-600 hover:underline" href="{{ route('admin.alumni.show', $a) }}">Detail</a>
                            @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
                                @if($a->perlu_verifikasi_bkk)
                                    <form method="POST" action="{{ route('admin.alumni.verify', $a) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="text-emerald-700 font-semibold hover:underline">Verifikasi</button>
                                    </form>
                                @endif
                                <a class="text-amber-600 hover:underline" href="{{ route('admin.alumni.edit', $a) }}">Edit</a>
                                <form method="POST" action="{{ route('admin.alumni.destroy', $a) }}" class="inline" onsubmit="return confirm('Hapus data alumni {{ addslashes($a->user?->name ?? 'ini') }}? Akun loginnya akan dinonaktifkan.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-4 text-gray-500">Belum ada data alumni.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $alumnis->links() }}</div>
</div>
@endsection

