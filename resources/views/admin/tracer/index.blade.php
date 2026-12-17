@extends('layouts.app')
@section('title','Tracer Study')
@section('content')
<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Tracer Study</h2>
        <p class="text-gray-600">Kelola periode tracer, pertanyaan, undangan, dan rekap respons.</p>
    </div>
    <div class="flex gap-2">
        @if(auth()->user()->hasAnyRole(['admin','staff_bkk']))
            <a href="{{ route('admin.tracer.create') }}" class="btn-primary">Buat Periode</a>
        @endif
        <a href="{{ route('admin.dashboard') }}" class="btn-secondary">Kembali</a>
    </div>
</div>
<div class="card">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="text-left text-gray-500 border-b">
                <th class="py-2 pr-3">Periode</th><th class="py-2 pr-3">Target Lulus</th><th class="py-2 pr-3">Jadwal</th><th class="py-2 pr-3">Respons</th><th class="py-2 pr-3">Aktif</th><th class="py-2">Aksi</th>
            </tr></thead>
            <tbody>
            @forelse($periods as $p)
                <tr class="border-b">
                    <td class="py-2 pr-3 font-medium text-gray-900">{{ $p->nama }}</td>
                    <td class="py-2 pr-3">{{ $p->tahun_lulus_target ?? 'Semua' }}</td>
                    <td class="py-2 pr-3 text-gray-600">{{ optional($p->mulai)->format('d/m/Y') }} - {{ optional($p->selesai)->format('d/m/Y') }}</td>
                    <td class="py-2 pr-3">{{ $p->filled_count }}/{{ $p->invitations_count }} ({{ $p->invitations_count ? round($p->filled_count/$p->invitations_count*100) : 0 }}%)</td>
                    <td class="py-2 pr-3">{!! $p->is_active ? '<span class="text-green-700">Aktif</span>' : '<span class="text-gray-500">Nonaktif</span>' !!}</td>
                    <td class="py-2">
                    <div class="flex flex-wrap items-center gap-2 text-xs font-medium">
                        <a class="text-blue-600 hover:underline" href="{{ route('admin.tracer.show',$p) }}">Kelola</a>
                        @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
                            <a class="text-amber-600 hover:underline" href="{{ route('admin.tracer.edit', $p) }}">Edit</a>
                            <form method="POST" action="{{ route('admin.tracer.destroy', $p) }}" class="inline" onsubmit="return confirm('Hapus periode tracer {{ addslashes($p->nama) }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                            </form>
                        @endif
                    </div>
                </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-4 text-gray-500">Belum ada periode tracer. Buat periode untuk mulai tracer study.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
