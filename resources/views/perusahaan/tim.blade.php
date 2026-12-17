@extends('layouts.app')

@section('title', 'Tim Perekrut Perusahaan')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Tim Perekrut ({{ $perusahaan->nama_perusahaan }})</h1>
    <p class="text-sm text-slate-600">Tambahkan akun anggota tim HR/perekrut agar dapat ikut memasang lowongan dan meninjau pelamar.</p>
    <div class="mt-3 bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-600 flex flex-wrap gap-x-5 gap-y-1">
        <span><strong class="text-slate-900">Akun Utama (Owner):</strong> akses penuh + kelola tim</span>
        <span><strong class="text-slate-900">Admin Perusahaan:</strong> edit profil, NIB &amp; hapus lowongan</span>
        <span><strong class="text-slate-900">Perekrut:</strong> buat/edit lowongan, seleksi pelamar, verifikasi berkas, talent pool &amp; stan job fair</span>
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
                    <option value="perekrut">Perekrut (Lowongan &amp; Pelamar)</option>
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
                        <td class="py-2.5 pr-3 font-semibold text-slate-900">{{ $m->user->name ?? '-' }}</td>
                        <td class="py-2.5 pr-3 text-slate-600">{{ $m->user->email ?? '-' }}</td>
                        <td class="py-2.5 pr-3"><span class="badge badge-blue">{{ $m->peran === 'admin_perusahaan' ? 'Admin' : 'Perekrut' }}</span></td>
                        <td class="py-2.5">
                            <form method="POST" action="{{ route('perusahaan.tim.destroy', $m) }}" onsubmit="return confirm('Nonaktifkan dan hapus anggota tim ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                            </form>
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
