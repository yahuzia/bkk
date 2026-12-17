@extends('layouts.app')
@section('title', 'Impor Data Alumni')
@section('content')
<div class="max-w-5xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Impor Data Alumni (CSV)</h2>
            <p class="text-gray-600">Unggah file CSV, pratinjau hasil validasi, lalu konfirmasi impor. Baris bermasalah akan dilewati.</p>
        </div>
        <a href="{{ route('admin.alumni.index') }}" class="btn-secondary">Kembali</a>
    </div>

    <div class="card mb-6">
        <div class="flex flex-wrap gap-3 items-center mb-4">
            <a class="text-blue-600 hover:underline text-sm" href="{{ route('admin.alumni.template') }}">Unduh template CSV</a>
            <span class="text-gray-400 text-sm">|</span>
            <span class="text-sm text-gray-600">Kolom wajib: nama, email, nis, nisn, kode_jurusan, tahun_lulus.</span>
        </div>
        <form method="POST" action="{{ route('admin.alumni.import.preview') }}" enctype="multipart/form-data" class="flex flex-wrap gap-3 items-end">
            @csrf
            <div>
                <label class="label">File CSV</label>
                <input class="input" type="file" name="file" accept=".csv,.txt" required>
                @error('file')<p class="text-red-500 text-sm mt-1">{{ $message }}</p>@enderror
            </div>
            <button class="btn-primary" type="submit">Pratinjau</button>
        </form>
    </div>

    @if(is_array($errors) && count($errors) > 0)
        <div class="mb-4 bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3 rounded-xl text-sm">
            <div class="font-semibold mb-1">Ditemukan masalah (baris ini akan dilewati saat impor):</div>
            <ul class="list-disc pl-5">
                @foreach(array_slice($errors, 0, 20) as $e)<li>{{ $e }}</li>@endforeach
                @if(count($errors) > 20)<li>...dan {{ count($errors) - 20 }} lainnya.</li>@endif
            </ul>
        </div>
    @endif

    @isset($preview)
        <div class="card">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-semibold text-gray-900">Pratinjau ({{ count($preview) }} baris)</h3>
                <form method="POST" action="{{ route('admin.alumni.import.commit') }}">
                    @csrf
                    <button class="btn-primary" type="submit" onclick="return confirm('Impor baris yang valid sekarang?')">Konfirmasi Impor Baris Valid</button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr class="text-left text-gray-500 border-b"><th class="py-2 pr-2">Baris</th><th class="py-2 pr-2">Nama</th><th class="py-2 pr-2">Email</th><th class="py-2 pr-2">NIS/NISN</th><th class="py-2 pr-2">Jurusan</th><th class="py-2 pr-2">Tahun</th><th class="py-2">Hasil</th></tr></thead>
                    <tbody>
                    @foreach($preview as $r)
                        <tr class="border-b {{ $r['ok'] ? '' : 'bg-red-50' }}">
                            <td class="py-2 pr-2 text-gray-500">{{ $r['line'] }}</td>
                            <td class="py-2 pr-2">{{ $r['nama'] }}</td>
                            <td class="py-2 pr-2">{{ $r['email'] }}</td>
                            <td class="py-2 pr-2">{{ $r['nis'] }} / {{ $r['nisn'] }}</td>
                            <td class="py-2 pr-2">{{ $r['kode_jurusan'] }}</td>
                            <td class="py-2 pr-2">{{ $r['tahun_lulus'] }}</td>
                            <td class="py-2">{!! $r['ok'] ? '<span class="text-green-700">OK</span>' : '<span class="text-red-700">'.e(implode('; ',$r['errors'])).'</span>' !!}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endisset
</div>
@endsection
