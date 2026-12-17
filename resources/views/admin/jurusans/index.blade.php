@extends('layouts.app')

@section('title', 'Master Jurusan')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Master Jurusan / Program Keahlian</h1>
    <p class="text-sm text-slate-600">Kelola daftar jurusan yang digunakan pada profil alumni, impor CSV, lowongan, PKL, dan filter kaprog.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="card self-start">
        <h2 class="text-base font-bold text-slate-900 mb-3">Tambah Jurusan</h2>
        <form method="POST" action="{{ route('admin.jurusans.store') }}" class="space-y-3">
            @csrf
            <input type="hidden" name="form_mode" value="create">
            <div>
                <label class="label">Kode Jurusan *</label>
                <input class="input" name="kode" value="{{ old('form_mode') === 'create' ? old('kode') : '' }}" placeholder="Contoh: TKR" required>
                @if(old('form_mode') === 'create')
                    @error('kode')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                @endif
            </div>
            <div>
                <label class="label">Nama Program Keahlian *</label>
                <input class="input" name="nama" value="{{ old('form_mode') === 'create' ? old('nama') : '' }}" placeholder="Contoh: Teknik Kendaraan Ringan" required>
                @if(old('form_mode') === 'create')
                    @error('nama')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                @endif
            </div>
            <div>
                <label class="label">Deskripsi</label>
                <textarea class="input" name="deskripsi" rows="2">{{ old('form_mode') === 'create' ? old('deskripsi') : '' }}</textarea>
            </div>
            <button type="submit" class="btn-primary w-full">Simpan Jurusan</button>
        </form>
    </div>

    <div class="card lg:col-span-2">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                        <th class="py-2.5 pr-3">Kode</th>
                        <th class="py-2.5 pr-3">Nama Jurusan</th>
                        <th class="py-2.5 pr-3">Alumni</th>
                        <th class="py-2.5 pr-3">Status</th>
                        <th class="py-2.5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse($jurusans as $j)
                    @php
                        $isEditingThis = old('form_mode') === 'edit' && (int) old('edit_id') === $j->id;
                        $confirmMsg = $j->alumni_count > 0 || ($j->lowongans_count ?? 0) > 0 || ($j->pkls_count ?? 0) > 0
                            ? "Hapus jurusan {$j->kode} - {$j->nama}? Data alumni ({$j->alumni_count}), lowongan ({$j->lowongans_count}), atau PKL ({$j->pkls_count}) terkait tetap tersimpan namun relasi jurusannya akan dikosongkan."
                            : "Hapus jurusan {$j->kode} - {$j->nama}?";
                    @endphp
                    <tr class="align-top">
                        <td class="py-3 pr-3 font-bold text-brand-700 whitespace-nowrap">{{ $j->kode }}</td>
                        <td class="py-3 pr-3">
                            <div class="font-medium text-slate-900">{{ $j->nama }}</div>
                            @if($j->deskripsi)
                                <div class="text-xs text-slate-500 mt-0.5">{{ $j->deskripsi }}</div>
                            @endif
                        </td>
                        <td class="py-3 pr-3 tabular-nums">{{ $j->alumni_count }}</td>
                        <td class="py-3 pr-3 whitespace-nowrap">
                            <span class="badge {{ $j->is_active ? 'badge-green' : 'badge-slate' }}">{{ $j->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </td>
                        <td class="py-3">
                            <div class="flex flex-wrap items-center gap-3 whitespace-nowrap">
                                <button type="button"
                                        onclick="toggleEditJurusan({{ $j->id }})"
                                        class="text-xs font-semibold text-amber-700 hover:underline">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('admin.jurusans.toggle', $j) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="text-xs font-semibold text-brand-600 hover:underline">{{ $j->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.jurusans.destroy', $j) }}" onsubmit="return confirm(@js($confirmMsg))">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <tr id="edit-jurusan-{{ $j->id }}" class="{{ $isEditingThis ? '' : 'hidden' }} bg-slate-50/80">
                        <td colspan="5" class="p-4">
                            <form method="POST" action="{{ route('admin.jurusans.update', $j) }}" class="space-y-3">
                                @csrf @method('PUT')
                                <input type="hidden" name="form_mode" value="edit">
                                <input type="hidden" name="edit_id" value="{{ $j->id }}">
                                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                                    <div>
                                        <label class="label">Kode *</label>
                                        <input class="input py-1.5 text-sm" name="kode" value="{{ $isEditingThis ? old('kode') : $j->kode }}" maxlength="20" required>
                                        @if($isEditingThis)
                                            @error('kode')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                                        @endif
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label class="label">Nama Program Keahlian *</label>
                                        <input class="input py-1.5 text-sm" name="nama" value="{{ $isEditingThis ? old('nama') : $j->nama }}" required>
                                        @if($isEditingThis)
                                            @error('nama')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                                        @endif
                                    </div>
                                </div>
                                <div>
                                    <label class="label">Deskripsi</label>
                                    <textarea class="input py-1.5 text-sm" name="deskripsi" rows="2">{{ $isEditingThis ? old('deskripsi') : $j->deskripsi }}</textarea>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
                                        <input type="checkbox" name="is_active" value="1" {{ ($isEditingThis ? old('is_active') : $j->is_active) ? 'checked' : '' }}>
                                        Jurusan Aktif
                                    </label>
                                    <div class="flex items-center gap-2">
                                        <button type="button" onclick="toggleEditJurusan({{ $j->id }})" class="btn-secondary py-1.5 px-3 text-xs">Batal</button>
                                        <button type="submit" class="btn-primary py-1.5 px-3 text-xs">Simpan Perubahan</button>
                                    </div>
                                </div>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-6 text-center text-slate-500">Belum ada data jurusan.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function toggleEditJurusan(id) {
    const row = document.getElementById('edit-jurusan-' + id);
    if (row) {
        row.classList.toggle('hidden');
    }
}
</script>
@endsection
