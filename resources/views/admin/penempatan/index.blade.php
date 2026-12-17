@extends('layouts.app')
@section('title','Data Penempatan')
@section('content')
<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Penempatan Kerja</h2>
        <p class="text-gray-600">Catatan penempatan alumni (oleh BKK/mandiri/job fair).</p>
    </div>
    <div class="flex gap-2">
        @if(auth()->user()->hasAnyRole(['admin','staff_bkk']))
            <a href="{{ route('admin.penempatan.create') }}" class="btn-primary">Catat Penempatan</a>
        @endif
        <a href="{{ route('admin.laporan.index') }}" class="btn-secondary">Kembali</a>
    </div>
</div>
<div class="card">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="text-left text-gray-500 border-b"><th class="py-2 pr-3">Alumni</th><th class="py-2 pr-3">Perusahaan</th><th class="py-2 pr-3">Posisi</th><th class="py-2 pr-3">Mulai</th><th class="py-2 pr-3">Sumber</th><th class="py-2">Aksi</th></tr></thead>
            <tbody>
            @forelse($penempatans as $p)
                <tr class="border-b">
                    <td class="py-2 pr-3"><div class="font-medium text-gray-900">{{ $p->alumni->user->name ?? '-' }}</div><div class="text-xs text-gray-500">{{ $p->alumni->jurusan->nama ?? '' }} / {{ $p->alumni->tahun_lulus ?? '' }}</div></td>
                    <td class="py-2 pr-3">{{ $p->nama_perusahaan ?: ($p->perusahaan->nama_perusahaan ?? '-') }}</td>
                    <td class="py-2 pr-3">{{ $p->posisi }}</td>
                    <td class="py-2 pr-3">{{ optional($p->tanggal_mulai)->format('d/m/Y') ?? '-' }}</td>
                    <td class="py-2 pr-3">{{ $p->sumber ?? '-' }}</td>
                    <td class="py-2">
                        @if(auth()->user()->hasAnyRole(['admin','staff_bkk']))
                        <a class="text-blue-600 hover:underline mr-2" href="{{ route('admin.penempatan.edit',$p) }}">Edit</a>
                        <form method="POST" action="{{ route('admin.penempatan.destroy',$p) }}" class="inline" onsubmit="return confirm('Hapus?')">@csrf @method('DELETE')<button class="text-red-600 hover:underline">Hapus</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-4 text-gray-500">Belum ada data penempatan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $penempatans->links() }}</div>
</div>
@endsection
