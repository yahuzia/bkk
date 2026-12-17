@extends('layouts.app')
@section('title', 'Log Aktivitas')
@section('content')
<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Log Aktivitas</h2>
        <p class="text-gray-600">Riwayat tindakan admin/staf.</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn-secondary">Kembali</a>
</div>
<div class="card">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="text-left text-gray-500 border-b"><th class="py-2 pr-3">Waktu</th><th class="py-2 pr-3">Pengguna</th><th class="py-2 pr-3">Aksi</th><th class="py-2">Deskripsi</th></tr></thead>
            <tbody>
            @forelse($logs as $log)
                <tr class="border-b">
                    <td class="py-2 pr-3 text-gray-600 whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                    <td class="py-2 pr-3">{{ $log->user->name ?? '-' }}</td>
                    <td class="py-2 pr-3"><span class="px-2 py-1 bg-gray-100 rounded text-xs">{{ $log->action }}</span></td>
                    <td class="py-2 text-gray-700">{{ $log->description }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-4 text-gray-500">Belum ada log.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
</div>
@endsection
