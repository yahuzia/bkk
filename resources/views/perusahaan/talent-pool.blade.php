@extends('layouts.app')

@section('title', 'Talent Pool Alumni')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Talent Pool Alumni Berizin</h1>
    <p class="text-sm text-slate-600">Daftar alumni yang telah menyetujui profilnya dilihat perusahaan mitra untuk rekrutmen (data penghasilan tetap dirahasiakan).</p>
</div>

<div class="card mb-6">
    <form method="GET" class="grid grid-cols-1 md:grid-cols-6 gap-3">
        <input class="input md:col-span-2" name="q" value="{{ request('q') }}" placeholder="Cari nama, keahlian, atau bidang...">
        <select class="input" name="jurusan_id">
            <option value="">Semua jurusan</option>
            @foreach($jurusans as $j)
                <option value="{{ $j->id }}" {{ request('jurusan_id') == $j->id ? 'selected' : '' }}>{{ $j->nama }}</option>
            @endforeach
        </select>
        <select class="input" name="status">
            <option value="">Semua status kerja</option>
            @foreach(['belum_bekerja' => 'Belum Bekerja (Siap Rekrut)', 'bekerja' => 'Bekerja', 'kuliah' => 'Kuliah', 'wirausaha' => 'Wirausaha', 'lainnya' => 'Lainnya'] as $v => $l)
                <option value="{{ $v }}" {{ request('status') === $v ? 'selected' : '' }}>{{ $l }}</option>
            @endforeach
        </select>
        <input class="input" name="tahun_lulus" value="{{ request('tahun_lulus') }}" placeholder="Tahun lulus">
        <button class="btn-primary" type="submit">Cari Talenta</button>
    </form>
</div>

@if($alumnis->isEmpty())
    <div class="card text-center py-10 text-sm text-slate-500">Belum ada alumni yang membuka izin tampil profil atau sesuai filter.</div>
@else
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($alumnis as $a)
            <div class="card space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">{{ $a->user->name ?? '-' }}</h2>
                        <div class="text-xs text-slate-500">{{ $a->jurusan->nama ?? '-' }} &middot; Lulus {{ $a->tahun_lulus }}</div>
                    </div>
                    <span class="badge badge-blue">{{ $a->status_label }}</span>
                </div>
                @if($a->keahlian_text)
                    <div class="text-xs text-slate-700"><span class="font-semibold">Keahlian:</span> {{ $a->keahlian_text }}</div>
                @endif
                <div class="text-xs text-slate-500 pt-2 border-t border-slate-100 flex flex-wrap gap-x-4 gap-y-1">
                    <span><i class="far fa-envelope mr-1"></i>{{ $a->user->email ?? '-' }}</span>
                    @if($a->user?->phone)<span><i class="fas fa-phone mr-1"></i>{{ $a->user->phone }}</span>@endif
                    <span><i class="fas fa-certificate mr-1"></i>{{ $a->sertifikats->count() }} sertifikat</span>
                </div>
                <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex gap-2">
                        <a href="{{ route('perusahaan.talent-pool.cv', $a) }}" class="btn-secondary py-1.5 px-3 text-xs"><i class="fas fa-file-alt"></i><span>Lihat CV &amp; Sertifikat</span></a>
                        <a href="{{ route('perusahaan.talent-pool.cv.download', $a) }}" class="btn-secondary py-1.5 px-3 text-xs"><i class="fas fa-file-pdf"></i><span>PDF</span></a>
                    </div>
                    @if(($activeLowongans ?? collect())->isNotEmpty())
                        <details class="w-full mt-1">
                            <summary class="cursor-pointer font-semibold text-brand-600 hover:underline"><i class="fas fa-paper-plane mr-1"></i>Undang Melamar ke Lowongan</summary>
                            <form method="POST" action="{{ route('perusahaan.talent-pool.invite', $a) }}" class="mt-2 flex flex-wrap gap-1.5">
                                @csrf
                                <select name="lowongan_id" class="input py-1 text-xs flex-1 min-w-[160px]" required>
                                    @foreach($activeLowongans as $al)
                                        <option value="{{ $al->id }}">{{ $al->judul }}</option>
                                    @endforeach
                                </select>
                                <input name="pesan" class="input py-1 text-xs flex-1 min-w-[150px]" placeholder="Catatan singkat (opsional)">
                                <button type="submit" class="btn-primary py-1 px-3 text-xs">Kirim</button>
                            </form>
                        </details>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt-5">{{ $alumnis->links() }}</div>
@endif
@endsection
