@extends('layouts.app')

@section('title', 'CV Saya')

@section('content')
<div class="max-w-4xl mx-auto space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 no-print">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">CV / Resume Otomatis</h1>
            <p class="text-sm text-slate-600">Pilih gaya template CV (Profesional 2 Kolom atau Deskriptif ATS 1 Kolom), atur sertifikat, lalu cetak atau unduh PDF.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('alumni.cv.download', array_merge(request()->only(['sertifikat_ids', 'urutan']), ['template' => $template ?? 'profesional'])) }}" class="btn-primary"><i class="fas fa-file-pdf"></i><span>Unduh PDF Resmi</span></a>
            @if($alumni->portofolio_path)
                <a href="{{ route('alumni.portofolio.preview', $alumni) }}" target="_blank" class="btn-secondary"><i class="fas fa-folder-open text-indigo-600"></i><span>Lihat Portofolio (PDF)</span></a>
            @endif
            <button type="button" onclick="window.print()" class="btn-secondary"><i class="fas fa-print"></i><span>Cetak</span></button>
            <a href="{{ route('alumni.profil.edit') }}" class="btn-secondary">Edit Profil</a>
        </div>
    </div>

    <div class="card no-print flex flex-col sm:flex-row sm:items-center justify-between gap-3 py-3.5">
        <div class="text-xs">
            <span class="font-bold text-slate-800 block">Gaya Template CV</span>
            <span class="text-slate-500">Bandingkan langsung tampilannya di bawah sebelum mencetak atau mengunduh PDF.</span>
        </div>
        <div class="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200 self-start sm:self-center">
            <a href="{{ route('alumni.cv', array_merge(request()->only(['sertifikat_ids', 'urutan']), ['template' => 'profesional'])) }}"
               class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-colors {{ ($template ?? 'profesional') === 'profesional' ? 'bg-white text-brand-700 shadow-xs border border-slate-200' : 'text-slate-600 hover:text-slate-900' }}">
                <i class="fas fa-columns mr-1.5"></i>Profesional (2 Kolom)
            </a>
            <a href="{{ route('alumni.cv', array_merge(request()->only(['sertifikat_ids', 'urutan']), ['template' => 'deskriptif'])) }}"
               class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-colors {{ ($template ?? 'profesional') === 'deskriptif' ? 'bg-white text-brand-700 shadow-xs border border-slate-200' : 'text-slate-600 hover:text-slate-900' }}">
                <i class="fas fa-align-left mr-1.5"></i>Deskriptif ATS (1 Kolom)
            </a>
        </div>
    </div>

    @if(!empty($cvAdvisor))
        <div class="card no-print border-indigo-200 bg-indigo-50/50 space-y-2 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="font-bold text-indigo-950 text-sm">
                    <i class="fas fa-magic text-indigo-600 mr-1.5"></i>Smart CV Advisor: Skor Kesiapan {{ $cvAdvisor['score'] }}%
                </div>
                <span class="badge {{ $cvAdvisor['score'] >= 80 ? 'badge-green' : ($cvAdvisor['score'] >= 55 ? 'badge-blue' : 'badge-amber') }}">{{ $cvAdvisor['level'] }}</span>
            </div>
            @if(!empty($cvAdvisor['missing_keywords']))
                <div class="text-indigo-900">
                    Keahlian yang sering dicari lowongan jurusan Anda (tambahkan bila Anda menguasainya):
                    <span class="inline-flex flex-wrap gap-1 ml-1">
                        @foreach($cvAdvisor['missing_keywords'] as $mkw)
                            <span class="px-2 py-0.5 rounded bg-white border border-indigo-200 font-semibold text-indigo-800">{{ $mkw }}</span>
                        @endforeach
                    </span>
                </div>
            @endif
            @if(!empty($cvAdvisor['tips']))
                <ul class="list-disc pl-4 text-indigo-900 space-y-0.5">
                    @foreach(array_slice($cvAdvisor['tips'], 0, 2) as $tip)
                        <li>{{ $tip }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    @if($alumni->sertifikats->isNotEmpty())
        <div class="card no-print">
            <details>
                <summary class="cursor-pointer text-sm font-bold text-brand-600">Pilih &amp; Urutkan Lampiran Sertifikat ({{ $selectedSertifikats->count() }}/{{ $alumni->sertifikats->count() }} dipilih)</summary>
                <form method="GET" action="{{ route('alumni.cv') }}" class="mt-4 space-y-2.5">
                    <input type="hidden" name="template" value="{{ $template ?? 'profesional' }}">
                    @php $selectedIds = $selectedSertifikats->pluck('id')->all(); @endphp
                    @foreach($alumni->sertifikats as $idx => $s)
                        <div class="flex items-center justify-between gap-3 border border-slate-200 rounded-lg px-3 py-2 text-sm">
                            <label class="flex items-center gap-2.5 cursor-pointer">
                                <input type="checkbox" name="sertifikat_ids[]" value="{{ $s->id }}" {{ in_array($s->id, $selectedIds) ? 'checked' : '' }} class="rounded border-slate-300 text-brand-600">
                                <span class="font-medium text-slate-900">{{ $s->nama }}</span>
                                <span class="text-xs text-slate-500">({{ $s->penerbit ?? '-' }})</span>
                            </label>
                            <div class="flex items-center gap-1.5 text-xs text-slate-500">
                                <span>Urutan:</span>
                                <input type="number" name="urutan[{{ $s->id }}]" value="{{ request('urutan.'.$s->id, $idx + 1) }}" min="1" class="input py-1 w-16 text-xs">
                            </div>
                        </div>
                    @endforeach
                    <div class="pt-2">
                        <button type="submit" class="btn-primary text-xs">Terapkan ke CV</button>
                    </div>
                </form>
            </details>
        </div>
    @endif

    <div class="card no-print">
        <details>
            <summary class="cursor-pointer text-sm font-bold text-emerald-700"><i class="fas fa-plus-circle mr-1.5"></i>Tambah / Unggah Sertifikat Baru Langsung ke CV</summary>
            <form method="POST" action="{{ route('alumni.sertifikat.store') }}" enctype="multipart/form-data" class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
                @csrf
                <div><label class="label">Nama Sertifikat *</label><input class="input" name="nama" placeholder="Contoh: Uji Kompetensi Keahlian" required></div>
                <div><label class="label">Penerbit / Lembaga</label><input class="input" name="penerbit" placeholder="Contoh: LSP P1 / BNSP"></div>
                <div><label class="label">Tahun</label><input class="input" type="number" name="tahun" min="1990" max="{{ date('Y') + 1 }}" value="{{ date('Y') }}"></div>
                <div class="sm:col-span-2"><label class="label">File Bukti Sertifikat (JPG/PNG/WEBP otomatis dikompresi, atau PDF maks 10 MB) *</label><input class="input" type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.webp" required></div>
                <div class="flex items-end"><button type="submit" class="btn-primary w-full"><i class="fas fa-upload"></i><span>Unggah &amp; Tampilkan di Bawah CV</span></button></div>
            </form>
        </details>
    </div>

    <div class="card print-plain">
        @include('alumni.cv-body', ['alumni' => $alumni, 'selectedSertifikats' => $selectedSertifikats, 'template' => $template ?? 'profesional'])
    </div>
</div>
@endsection
