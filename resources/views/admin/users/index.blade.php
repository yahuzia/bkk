@extends('layouts.app')

@section('title', 'Pengguna & Peran')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Pengguna &amp; Peran</h1>
        <p class="text-sm text-slate-600">Kelola akun staf BKK, kepala sekolah, guru/kaprog (beserta jurusan binaannya), dan status aktif akun.</p>
    </div>
</div>

<div class="card mb-6">
    <details>
        <summary class="cursor-pointer text-sm font-bold text-brand-600">+ Tambah Pengguna Internal / Staf / Kaprog</summary>
        <form method="POST" action="{{ route('admin.users.store') }}" class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4">
            @csrf
            <div><label class="label">Nama Lengkap *</label><input class="input" name="name" required></div>
            <div><label class="label">Email *</label><input class="input" type="email" name="email" required></div>
            <div><label class="label">Telepon</label><input class="input" name="phone"></div>
            <div>
                <label class="label">Peran *</label>
                <select class="input" name="role_id" required>
                    @foreach($roles as $r)
                        <option value="{{ $r->id }}">{{ $r->display_name }} ({{ $r->name }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Jurusan (wajib untuk Guru/Kaprog)</label>
                <select class="input" name="jurusan_id">
                    <option value="">- Semua / Tidak dibatasi -</option>
                    @foreach($jurusans as $j)
                        <option value="{{ $j->id }}">{{ $j->kode }} - {{ $j->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div><label class="label">Password Awal (min 8 karakter) *</label><input class="input" type="password" name="password" minlength="8" required></div>
            <div class="md:col-span-3"><button type="submit" class="btn-primary">Buat Akun</button></div>
        </form>
    </details>
</div>

<div class="card mb-6">
    <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-3">
        <input class="input md:col-span-2" name="q" value="{{ request('q') }}" placeholder="Cari nama atau email...">
        <select class="input" name="role">
            <option value="">Semua peran</option>
            @foreach($roles as $r)
                <option value="{{ $r->name }}" {{ request('role') == $r->name ? 'selected' : '' }}>{{ $r->display_name }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-primary">Filter</button>
    </form>
</div>

<div class="card">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                    <th class="py-2.5 pr-3">Pengguna</th>
                    <th class="py-2.5 pr-3">Peran &amp; Jurusan</th>
                    <th class="py-2.5 pr-3">Status</th>
                    <th class="py-2.5">Edit Data / Peran / Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @foreach($users as $u)
                @php $currentRoleId = $u->roles->first()?->id; @endphp
                <tr class="align-top">
                    <td class="py-3 pr-3">
                        <div class="font-semibold text-slate-900">{{ $u->name }}</div>
                        <div class="text-xs text-slate-500">{{ $u->email }}</div>
                    </td>
                    <td class="py-3 pr-3">
                        <span class="badge badge-blue">{{ $u->roles->pluck('display_name')->join(', ') ?: '-' }}</span>
                        @if($u->jurusan)
                            <div class="text-xs text-slate-500 mt-1">Jurusan: {{ $u->jurusan->kode }}</div>
                        @endif
                    </td>
                    <td class="py-3 pr-3">
                        <span class="badge {{ $u->is_active ? 'badge-green' : 'badge-red' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </td>
                    <td class="py-3 space-y-2">
                        <form method="POST" action="{{ route('admin.users.update', $u) }}" class="flex flex-wrap gap-1.5 items-center">
                            @csrf @method('PUT')
                            <input type="text" name="name" value="{{ $u->name }}" class="input py-1 text-xs w-32" title="Nama">
                            <input type="email" name="email" value="{{ $u->email }}" class="input py-1 text-xs w-40" title="Email">
                            <select name="role_id" class="input py-1 text-xs w-32">
                                @foreach($roles as $r)
                                    <option value="{{ $r->id }}" {{ $currentRoleId == $r->id ? 'selected' : '' }}>{{ $r->display_name }}</option>
                                @endforeach
                            </select>
                            <select name="jurusan_id" class="input py-1 text-xs w-28">
                                <option value="">Semua</option>
                                @foreach($jurusans as $j)
                                    <option value="{{ $j->id }}" {{ $u->jurusan_id == $j->id ? 'selected' : '' }}>{{ $j->kode }}</option>
                                @endforeach
                            </select>
                            <input type="password" name="new_password" placeholder="Password baru..." class="input py-1 text-xs w-28">
                            <label class="inline-flex items-center gap-1 text-xs text-slate-700">
                                <input type="checkbox" name="is_active" value="1" {{ $u->is_active ? 'checked' : '' }}> Aktif
                            </label>
                            <button type="submit" class="btn-secondary py-1 px-2.5 text-xs">Simpan</button>
                        </form>
                        @if($u->id !== auth()->id())
                            <form method="POST" action="{{ route('admin.users.destroy', $u) }}" onsubmit="return confirm('Hapus pengguna {{ $u->name }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus Pengguna</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</div>
@endsection
