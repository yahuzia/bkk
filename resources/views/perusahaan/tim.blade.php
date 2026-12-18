@extends('layouts.app')

@section('title', 'Tim Perekrut Perusahaan')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Tim Perekrut ({{ $perusahaan->nama_perusahaan }})</h1>
    <p class="text-sm text-slate-600">Tambahkan akun anggota tim HR/perekrut agar dapat ikut memasang lowongan dan meninjau pelamar.</p>
    <div class="mt-3 bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-600 flex flex-wrap gap-x-5 gap-y-1">
        <span><strong class="text-slate-900">Akun Utama (Owner):</strong> akses penuh + kelola tim</span>
        <span><strong class="text-slate-900">Admin Perusahaan:</strong> edit profil &amp; logo, kelola lowongan, daftar job fair</span>
        <span><strong class="text-slate-900">Perekrut:</strong> seleksi pelamar, wawancara, berkas onboarding, talent pool &amp; jaga stan job fair</span>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="card">
        <h2 class="text-base font-bold text-slate-900 mb-3">Tambah Akun Tim</h2>
        <form method="POST" action="{{ route('perusahaan.tim.store') }}" class="space-y-3">
            @csrf
            <div><label class="label">Nama Anggota *</label><input class="input" name="name" required></div>
            <div><label class="label">Email *</label><input class="input" type="email" name="email" required>@error('email')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror</div>
            <div><label class="label">Telepon</label><input class="input" name="phone"></div>
            <div>
                <label class="label">Peran</label>
                <select class="input" name="peran">
                    <option value="perekrut">Perekrut (Seleksi Pelamar &amp; Stan Job Fair)</option>
                    <option value="admin_perusahaan">Admin Perusahaan</option>
                </select>
            </div>
            <div><label class="label">Password Awal (min 8 karakter) *</label><input class="input" type="password" name="password" minlength="8" required></div>
            <button type="submit" class="btn-primary w-full">Tambah Anggota Tim</button>
        </form>
    </div>

    <div class="card lg:col-span-2">
        <h2 class="text-base font-bold text-slate-900 mb-3">Daftar Anggota Tim</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                        <th class="py-2 pr-3">Nama</th>
                        <th class="py-2 pr-3">Email</th>
                        <th class="py-2 pr-3">Peran</th>
                        <th class="py-2">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse($members as $m)
                    <tr>
                        <td class="py-2.5 pr-3">
                            <div class="font-semibold text-slate-900">{{ $m->user->name ?? '-' }}</div>
                            @if($m->user?->phone)<div class="text-xs text-slate-500">{{ $m->user->phone }}</div>@endif
                        </td>
                        <td class="py-2.5 pr-3 text-slate-600">{{ $m->user->email ?? '-' }}</td>
                        <td class="py-2.5 pr-3">
                            <span class="badge badge-blue">{{ $m->peran === 'admin_perusahaan' ? 'Admin' : 'Perekrut' }}</span>
                            @if($m->user && !$m->user->is_active)
                                <span class="badge badge-red ml-1">Nonaktif</span>
                            @endif
                        </td>
                        <td class="py-2.5 space-y-2">
                            <div class="flex flex-wrap items-center gap-3">
                                <details class="inline-block">
                                    <summary class="cursor-pointer text-xs font-semibold text-amber-600 hover:underline">Edit / Reset Password</summary>
                                    <form method="POST" action="{{ route('perusahaan.tim.update', $m) }}" class="mt-2 p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2 w-64">
                                        @csrf @method('PUT')
                                        <input class="input py-1 text-xs" name="name" value="{{ $m->user->name ?? '' }}" placeholder="Nama" required>
                                        <input class="input py-1 text-xs" name="phone" value="{{ $m->user->phone ?? '' }}" placeholder="Telepon">
                                        <select class="input py-1 text-xs" name="peran">
                                            <option value="perekrut" @selected($m->peran === 'perekrut')>Perekrut</option>
                                            <option value="admin_perusahaan" @selected($m->peran === 'admin_perusahaan')>Admin Perusahaan</option>
                                        </select>
                                        <input class="input py-1 text-xs" type="password" name="password" minlength="8" placeholder="Password baru (opsional)">
                                        <label class="flex items-center gap-1.5 text-xs text-slate-700">
                                            <input type="hidden" name="is_active" value="0">
                                            <input type="checkbox" name="is_active" value="1" @checked($m->user?->is_active ?? true)>
                                            <span>Akun Aktif</span>
                                        </label>
                                        <button type="submit" class="btn-primary py-1 px-2.5 text-xs w-full">Simpan Perubahan</button>
                                    </form>
                                </details>
                                <form method="POST" action="{{ route('perusahaan.tim.destroy', $m) }}" class="inline" onsubmit="return confirm('Nonaktifkan dan hapus anggota tim ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-6 text-center text-slate-500">Belum ada anggota tim tambahan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
