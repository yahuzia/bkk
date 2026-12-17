@extends('layouts.app')

@section('title', 'Data PKL')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Data PKL / Magang</h1>
        <p class="text-sm text-slate-600">Catatan Praktik Kerja Lapangan siswa (kaprog dapat mengimpor data CSV PKL jurusan binaannya).</p>
    </div>
    <div class="flex flex-wrap gap-2">
        @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk', 'guru_kaprog', 'kepala_sekolah']))
            <a href="{{ route('admin.mou.template', ['jenis' => 'pkl']) }}" class="btn-secondary"><i class="fas fa-file-contract text-emerald-700"></i><span>Template MoU PKL</span></a>
        @endif
        @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk', 'guru_kaprog']))
            <a href="{{ route('admin.pkl.import') }}" class="btn-secondary"><i class="fas fa-file-import"></i><span>Impor CSV</span></a>
        @endif
        @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
            <a href="{{ route('admin.pkl.create') }}" class="btn-primary"><i class="fas fa-plus"></i><span>Tambah PKL</span></a>
        @endif
        <a href="{{ route('admin.dashboard') }}" class="btn-secondary">Kembali</a>
    </div>
</div>

<div class="card">
    <form method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-3 mb-4">
        <input class="input sm:col-span-2" name="q" value="{{ request('q') }}" placeholder="Cari nama siswa, NIS, atau perusahaan...">
        <select class="input" name="status">
            <option value="">Semua status</option>
            @foreach(['berjalan' => 'Berjalan', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'] as $v => $l)
                <option value="{{ $v }}" {{ request('status') === $v ? 'selected' : '' }}>{{ $l }}</option>
            @endforeach
        </select>
        <button class="btn-primary" type="submit"><i class="fas fa-search"></i><span>Filter</span></button>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                    <th class="py-2.5 pr-3">Siswa</th>
                    <th class="py-2.5 pr-3">Jurusan / Kelas</th>
                    <th class="py-2.5 pr-3">Perusahaan</th>
                    <th class="py-2.5 pr-3">Periode</th>
                    <th class="py-2.5 pr-3">Status</th>
                    <th class="py-2.5">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse($pkls as $p)
                <tr>
                    <td class="py-3 pr-3">
                        <div class="font-semibold text-slate-900">{{ $p->nama_siswa }}</div>
                        <div class="text-xs text-slate-500">{{ $p->nis ?? '-' }}</div>
                    </td>
                    <td class="py-3 pr-3 text-slate-600">{{ $p->jurusan->kode ?? '-' }} / {{ $p->kelas ?? '-' }}</td>
                    <td class="py-3 pr-3 font-medium text-slate-800">{{ $p->nama_perusahaan ?: ($p->perusahaan->nama_perusahaan ?? '-') }}</td>
                    <td class="py-3 pr-3 text-xs text-slate-600 tabular-nums">{{ optional($p->tanggal_mulai)->format('d/m/Y') }} &ndash; {{ optional($p->tanggal_selesai)->format('d/m/Y') }}</td>
                    <td class="py-3 pr-3">
                        <span class="badge {{ $p->status === 'selesai' ? 'badge-green' : ($p->status === 'dibatalkan' ? 'badge-red' : 'badge-blue') }}">{{ ucfirst($p->status) }}</span>
                    </td>
                    <td class="py-3">
                        @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
                            <div class="flex items-center gap-3 text-xs font-semibold">
                                <a class="text-brand-600 hover:underline" href="{{ route('admin.pkl.edit', $p) }}">Edit</a>
                                <form method="POST" action="{{ route('admin.pkl.destroy', $p) }}" onsubmit="return confirm('Hapus data PKL {{ $p->nama_siswa }}?')">
                                    @csrf @method('DELETE')
                                    <button class="text-rose-600 hover:underline">Hapus</button>
                                </form>
                            </div>
                        @else
                            <span class="text-xs text-slate-400">Baca-saja</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-slate-500">Belum ada data PKL.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $pkls->links() }}</div>
</div>
@endsection
