@extends('layouts.app')

@section('title', 'Riwayat Pengiriman Email')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Riwayat Pengiriman Email</h1>
        <p class="text-sm text-slate-600">Catatan email keluar sistem (pengingat tracer study, reset password, dan notifikasi). Mode mailer aktif: <span class="font-mono font-bold text-slate-800">{{ config('mail.default') }}</span>.</p>
    </div>
</div>

<div class="card">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                    <th class="py-2.5 pr-3">Waktu</th>
                    <th class="py-2.5 pr-3">Penerima</th>
                    <th class="py-2.5 pr-3">Subjek</th>
                    <th class="py-2.5 pr-3">Jenis</th>
                    <th class="py-2.5">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($emailLogs as $log)
                    <tr>
                        <td class="py-3 pr-3 text-xs text-slate-500 tabular-nums whitespace-nowrap">{{ optional($log->sent_at)->format('d/m/Y H:i:s') }}</td>
                        <td class="py-3 pr-3">
                            <div class="font-medium text-slate-900">{{ $log->to_email }}</div>
                            @if($log->user)<div class="text-xs text-slate-500">{{ $log->user->name }}</div>@endif
                        </td>
                        <td class="py-3 pr-3 text-slate-700">{{ $log->subject }}</td>
                        <td class="py-3 pr-3"><span class="badge badge-slate">{{ $log->type }}</span></td>
                        <td class="py-3">
                            <span class="badge {{ $log->status === 'terkirim' ? 'badge-green' : ($log->status === 'gagal' ? 'badge-red' : 'badge-amber') }}">{{ ucfirst($log->status) }}</span>
                            @if($log->error_message)
                                <div class="text-[11px] text-slate-500 mt-0.5 max-w-xs truncate" title="{{ $log->error_message }}">{{ $log->error_message }}</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-slate-500">Belum ada riwayat pengiriman email tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $emailLogs->links() }}</div>
</div>
@endsection
