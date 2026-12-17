@extends('layouts.app')
@section('title','Impor PKL')
@section('content')
<div class="max-w-5xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <div><h2 class="text-2xl font-bold text-gray-900">Impor Data PKL (CSV)</h2><p class="text-gray-600">Unggah CSV, pratinjau, lalu konfirmasi.</p></div>
        <a href="{{ route('admin.pkl.index') }}" class="btn-secondary">Kembali</a>
    </div>
    <div class="card mb-6">
        <div class="flex gap-3 items-center mb-4"><a class="text-blue-600 hover:underline text-sm" href="{{ route('admin.pkl.template') }}">Unduh template CSV</a><span class="text-sm text-gray-500">Kolom wajib: nama_siswa.</span></div>
        <form method="POST" action="{{ route('admin.pkl.import.preview') }}" enctype="multipart/form-data" class="flex gap-3 items-end">@csrf
            <div><label class="label">File CSV</label><input class="input" type="file" name="file" accept=".csv,.txt" required></div>
            <button class="btn-primary" type="submit">Pratinjau</button>
        </form>
    </div>
    @if(is_array($errors) && count($errors) > 0)<div class="mb-4 bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3 rounded-xl text-sm"><ul class="list-disc pl-5">@foreach(array_slice($errors,0,15) as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    @isset($preview)
    <div class="card">
        <div class="flex items-center justify-between mb-4"><h3 class="font-semibold">Pratinjau ({{ count($preview) }} baris)</h3><form method="POST" action="{{ route('admin.pkl.import.commit') }}">@csrf <button class="btn-primary" type="submit">Konfirmasi Impor</button></form></div>
        <div class="overflow-x-auto"><table class="w-full text-sm"><thead><tr class="text-left text-gray-500 border-b"><th class="py-2 pr-2">Baris</th><th class="py-2 pr-2">Nama</th><th class="py-2 pr-2">NIS</th><th class="py-2 pr-2">Perusahaan</th><th class="py-2">Hasil</th></tr></thead><tbody>
        @foreach($preview as $r)<tr class="border-b {{ $r['ok']?'':'bg-red-50' }}"><td class="py-2 pr-2">{{ $r['line'] }}</td><td class="py-2 pr-2">{{ $r['raw']['nama_siswa'] ?? '' }}</td><td class="py-2 pr-2">{{ $r['raw']['nis'] ?? '' }}</td><td class="py-2 pr-2">{{ $r['raw']['nama_perusahaan'] ?? '' }}</td><td class="py-2">{!! $r['ok'] ? '<span class="text-green-700">OK</span>' : '<span class="text-red-700">'.e(implode('; ',$r['errors'])).'</span>' !!}</td></tr>@endforeach
        </tbody></table></div>
    </div>
    @endisset
</div>
@endsection
