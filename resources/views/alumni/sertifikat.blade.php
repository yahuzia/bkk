@extends('layouts.app')
@section('title', 'Sertifikat Saya')
@section('content')
<div class="max-w-4xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
        <div>
            <h2 class="text-2xl font-bold text-slate-900">Sertifikat Saya</h2>
            <p class="text-sm text-slate-600">Unggah sertifikat kompetensi/pelatihan (maks 10 MB; gambar JPG/PNG/WebP otomatis dikompresi server ke WebP hemat ruang).</p>
        </div>
        <div class="text-xs bg-white border border-slate-200 rounded-lg px-3 py-2 text-slate-600">
            Kuota terpakai: <strong class="text-slate-900">{{ number_format(($usedBytes ?? 0) / 1048576, 2) }} MB</strong> / {{ number_format(($quotaBytes ?? 26214400) / 1048576, 0) }} MB
        </div>
    </div>

    <div class="card mb-6">
        <h3 class="font-semibold text-gray-900 mb-4">Unggah Sertifikat</h3>
        <form method="POST" action="{{ route('alumni.sertifikat.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="label">Nama Sertifikat *</label>
                    <input class="input" name="nama" value="{{ old('nama') }}" required>
                    @error('nama')<p class="text-red-500 text-sm mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Penerbit</label>
                    <input class="input" name="penerbit" value="{{ old('penerbit') }}">
                </div>
                <div>
                    <label class="label">Jenis</label>
                    <input class="input" name="jenis" value="{{ old('jenis') }}" placeholder="Kompetensi / Pelatihan / Lainnya">
                </div>
                <div>
                    <label class="label">Nomor Sertifikat</label>
                    <input class="input" name="nomor" value="{{ old('nomor') }}">
                </div>
                <div>
                    <label class="label">Tahun</label>
                    <input class="input" type="number" name="tahun" value="{{ old('tahun') }}" min="1990" max="{{ date('Y')+1 }}">
                </div>
                <div>
                    <label class="label">Berlaku Sampai</label>
                    <input class="input" type="date" name="berlaku_sampai" value="{{ old('berlaku_sampai') }}">
                </div>
                <div class="md:col-span-2">
                    <label class="label">File Sertifikat *</label>
                    <input class="input" type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.webp" required>
                    @error('file')<p class="text-red-500 text-sm mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="mt-4"><button class="btn-primary" type="submit">Unggah</button></div>
        </form>
    </div>

    <div class="card">
        <h3 class="font-semibold text-gray-900 mb-4">Daftar Sertifikat</h3>
        @if($sertifikats->isEmpty())
            <p class="text-gray-600 text-sm">Belum ada sertifikat yang diunggah.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr class="text-left text-gray-500 border-b">
                        <th class="py-2 pr-3">Nama</th><th class="py-2 pr-3">Penerbit</th><th class="py-2 pr-3">Tahun</th><th class="py-2 pr-3">Ukuran</th><th class="py-2 pr-3">File</th><th class="py-2">Aksi</th>
                    </tr></thead>
                    <tbody>
                    @foreach($sertifikats as $s)
                        <tr class="border-b">
                            <td class="py-2 pr-3 font-medium text-gray-800">{{ $s->nama }}</td>
                            <td class="py-2 pr-3 text-gray-600">{{ $s->penerbit ?? '-' }}</td>
                            <td class="py-2 pr-3 text-gray-600">{{ $s->tahun ?? '-' }}</td>
                            <td class="py-2 pr-3 text-xs text-slate-500 tabular-nums">{{ $s->file_size_label }}</td>
                            <td class="py-2 pr-3 space-x-2">
                                <a class="text-brand-600 hover:underline" href="{{ route('sertifikat.preview', $s) }}" target="_blank">Lihat</a>
                                <a class="text-blue-600 hover:underline" href="{{ route('alumni.sertifikat.download', $s) }}">Unduh</a>
                            </td>
                            <td class="py-2">
                                <form method="POST" action="{{ route('alumni.sertifikat.destroy', $s) }}" onsubmit="return confirm('Hapus sertifikat ini?')">
                                    @csrf @method('DELETE')
                                    <button class="text-red-600 hover:underline" type="submit">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
