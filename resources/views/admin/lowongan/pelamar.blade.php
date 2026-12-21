@extends('layouts.app')

@section('title', 'Pelamar - '.$lowongan->judul)

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Pelamar: {{ $lowongan->judul }}</h1>
        <p class="text-sm text-slate-600">{{ $lowongan->perusahaan->nama_perusahaan ?? 'BKK/Admin' }}</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.lowongan.pelamar.export', $lowongan) }}" class="btn-secondary text-xs">Ekspor CSV</a>
        <a href="{{ route('admin.lowongan.pelamar.export', [$lowongan, 'format' => 'xls']) }}" class="btn-secondary text-xs">Ekspor Excel</a>
        <a href="{{ route('admin.lowongan.index') }}" class="btn-secondary text-xs">Kembali</a>
    </div>
</div>

@if(auth()->user()->hasAnyRole(['admin', 'staff_bkk', 'guru_kaprog']))
<div class="card mb-6 space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-sm font-bold text-slate-900">Rekomendasikan Kandidat ke Lowongan Ini</h2>
        <form method="GET" action="{{ route('admin.lowongan.pelamar', $lowongan) }}" class="inline-flex items-center gap-2 text-xs">
            <label class="inline-flex items-center gap-2 font-medium text-slate-700 cursor-pointer">
                <input type="checkbox" name="prioritas_belum_tersalurkan" value="1" class="rounded border-slate-300 text-brand-600" {{ !empty($prioritizeUnplaced) ? 'checked' : '' }} onchange="this.form.submit()">
                <span>Prioritaskan alumni cocok yang belum pernah disalurkan / melamar</span>
            </label>
        </form>
    </div>
    <form method="POST" action="{{ route('admin.lowongan.rekomendasi', $lowongan) }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
        @csrf
        <select name="alumni_id" class="input text-xs md:col-span-2" required>
            <option value="">-- Pilih Alumni / Calon Lulusan ({{ !empty($prioritizeUnplaced) ? 'Prioritas Belum Tersalurkan + Cocok CV' : 'Diurutkan Kecocokan CV' }}) --</option>
            @foreach($kandidats as $k)
                @php $expCount = (int) ($k->referral_exposure ?? 0); @endphp
                <option value="{{ $k->id }}">
                    {{ $k->user->name ?? '-' }} ({{ $k->jurusan->kode ?? '-' }} &middot; {{ $k->tahun_lulus }} &middot; {{ $k->match_score ?? 0 }}% Cocok &middot; {{ $expCount === 0 ? 'Belum disalurkan' : $expCount.' riwayat lamar/rek' }})
                </option>
            @endforeach
        </select>
        <input name="catatan" class="input text-xs" placeholder="Alasan rekomendasi (opsional)...">
        <button type="submit" class="btn-primary text-xs">Kirim Rekomendasi</button>
    </form>
    @if($lowongan->recommendations->isNotEmpty())
        <div class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap gap-2">
            @foreach($lowongan->recommendations as $rec)
                <span class="badge badge-blue">{{ $rec->alumni->user->name ?? '-' }} ({{ $rec->alumni->jurusan->kode ?? '-' }})</span>
            @endforeach
        </div>
    @endif
</div>
@endif

<div class="card">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                    <th class="py-2.5 pr-3">Alumni</th>
                    <th class="py-2.5 pr-3">Jurusan / Tahun</th>
                    <th class="py-2.5 pr-3">Status</th>
                    <th class="py-2.5">Ubah Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse($lowongan->lamarans as $lam)
                <tr class="align-top">
                    <td class="py-3 pr-3">
                        <div class="font-semibold text-slate-900">{{ $lam->alumni->user->name ?? '-' }}</div>
                        <div class="text-xs text-slate-500">{{ $lam->alumni->user->email ?? '' }} | {{ $lam->alumni->user->phone ?? '' }}</div>
                    </td>
                    <td class="py-3 pr-3">{{ $lam->alumni->jurusan->nama ?? '-' }} / {{ $lam->alumni->tahun_lulus ?? '-' }}</td>
                    <td class="py-3 pr-3"><span class="badge badge-blue">{{ $lam->status_label }}</span></td>
                    <td class="py-3">
                        @if(auth()->user()->hasAnyRole(['admin', 'staff_bkk']))
                            <form method="POST" action="{{ route('admin.lamaran.status', $lam) }}" class="flex flex-wrap gap-2 items-center">
                                @csrf @method('PATCH')
                                <select name="status" class="input py-1 text-xs w-36">
                                    @foreach(['dikirim' => 'Dikirim', 'seleksi_berkas' => 'Seleksi Berkas', 'tes' => 'Tes', 'wawancara' => 'Wawancara', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'] as $v => $l)
                                        <option value="{{ $v }}" {{ $lam->status == $v ? 'selected' : '' }}>{{ $l }}</option>
                                    @endforeach
                                </select>
                                <button class="btn-secondary py-1 px-2.5 text-xs" type="submit">Simpan</button>
                            </form>
                        @else
                            <span class="text-xs text-slate-400">Hanya baca</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-6 text-center text-slate-500">Belum ada pelamar.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
