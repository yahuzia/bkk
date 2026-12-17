@extends('layouts.app')

@section('title', 'Pesan Masuk Kontak')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Pesan Masuk (Formulir Kontak)</h1>
    <p class="text-sm text-slate-600">Pesan pertanyaan dan pengajuan kerja sama yang dikirim melalui halaman Kontak.</p>
</div>

<div class="card">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                    <th class="py-2.5 pr-3">Pengirim</th>
                    <th class="py-2.5 pr-3">Subjek &amp; Pesan</th>
                    <th class="py-2.5 pr-3">Waktu</th>
                    <th class="py-2.5 pr-3">Status</th>
                    <th class="py-2.5">Tindakan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse($messages as $m)
                <tr class="align-top">
                    <td class="py-3 pr-3">
                        <div class="font-semibold text-slate-900">{{ $m->nama }}</div>
                        <div class="text-xs text-slate-500">{{ $m->email }}</div>
                        @if($m->telepon)<div class="text-xs text-slate-500">{{ $m->telepon }}</div>@endif
                    </td>
                    <td class="py-3 pr-3 max-w-md">
                        <div class="font-semibold text-slate-800">{{ $m->subjek }}</div>
                        <p class="text-xs text-slate-600 mt-1 whitespace-pre-line">{{ $m->pesan }}</p>
                    </td>
                    <td class="py-3 pr-3 text-xs text-slate-500 tabular-nums">{{ $m->created_at->format('d/m/Y H:i') }}</td>
                    <td class="py-3 pr-3">
                        <span class="badge {{ $m->status === 'selesai' ? 'badge-green' : ($m->status === 'dibaca' ? 'badge-blue' : 'badge-amber') }}">{{ $m->status_label }}</span>
                    </td>
                    <td class="py-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <form method="POST" action="{{ route('admin.pesan-kontak.update', $m) }}" class="flex gap-1.5 items-center">
                                @csrf @method('PATCH')
                                <select name="status" class="input py-1 text-xs w-28">
                                    <option value="baru" {{ $m->status === 'baru' ? 'selected' : '' }}>Baru</option>
                                    <option value="dibaca" {{ $m->status === 'dibaca' ? 'selected' : '' }}>Dibaca</option>
                                    <option value="selesai" {{ $m->status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                                </select>
                                <button type="submit" class="btn-secondary py-1 px-2.5 text-xs">Simpan</button>
                            </form>
                            <form method="POST" action="{{ route('admin.pesan-kontak.destroy', $m) }}" class="inline" onsubmit="return confirm('Hapus pesan dari {{ addslashes($m->nama) }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">Belum ada pesan masuk.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $messages->links() }}</div>
</div>
@endsection
