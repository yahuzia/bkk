@extends('layouts.app')

@section('title', 'Laporan Lowongan Mencurigakan')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Laporan Lowongan (Anti-Penipuan)</h1>
    <p class="text-sm text-slate-600">Tinjau aduan dari alumni/pengunjung terkait lowongan mencurigakan atau pungutan biaya ilegal.</p>
</div>

<div class="card">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                    <th class="py-2.5 pr-3">Lowongan &amp; Perusahaan</th>
                    <th class="py-2.5 pr-3">Pelapor</th>
                    <th class="py-2.5 pr-3">Alasan Laporan</th>
                    <th class="py-2.5 pr-3">Status</th>
                    <th class="py-2.5">Tindak Lanjut</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse($reports as $rep)
                <tr class="align-top">
                    <td class="py-3 pr-3">
                        <div class="font-semibold text-slate-900">{{ $rep->lowongan->judul ?? 'Lowongan dihapus' }}</div>
                        <div class="text-xs text-slate-500">{{ $rep->lowongan->perusahaan->nama_perusahaan ?? 'BKK' }}</div>
                    </td>
                    <td class="py-3 pr-3 text-xs text-slate-600">
                        <div class="font-semibold text-slate-800">{{ $rep->pelapor_nama ?: ($rep->pelapor->name ?? 'Anonim') }}</div>
                        <div>{{ $rep->pelapor_kontak ?: ($rep->pelapor->email ?? '-') }}</div>
                    </td>
                    <td class="py-3 pr-3 text-slate-700 text-xs max-w-xs">{{ $rep->alasan }}</td>
                    <td class="py-3 pr-3">
                        <span class="badge {{ $rep->status === 'selesai' ? 'badge-green' : ($rep->status === 'ditinjau' ? 'badge-amber' : 'badge-red') }}">{{ $rep->status_label }}</span>
                    </td>
                    <td class="py-3">
                        @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
                            <form method="POST" action="{{ route('admin.lowongan-reports.update', $rep) }}" class="space-y-1.5 max-w-xs">
                                @csrf @method('PATCH')
                                <select name="status" class="input py-1 text-xs">
                                    <option value="baru" {{ $rep->status === 'baru' ? 'selected' : '' }}>Baru</option>
                                    <option value="ditinjau" {{ $rep->status === 'ditinjau' ? 'selected' : '' }}>Ditinjau</option>
                                    <option value="selesai" {{ $rep->status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                                </select>
                                <input class="input py-1 text-xs" name="catatan_admin" value="{{ $rep->catatan_admin }}" placeholder="Catatan penanganan...">
                                <label class="inline-flex items-center gap-1.5 text-xs text-rose-700">
                                    <input type="checkbox" name="tutup_lowongan" value="1"> Tutup lowongan ini
                                </label>
                                <button type="submit" class="btn-primary py-1 px-2.5 text-xs w-full">Simpan</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">Belum ada laporan lowongan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $reports->links() }}</div>
</div>
@endsection
