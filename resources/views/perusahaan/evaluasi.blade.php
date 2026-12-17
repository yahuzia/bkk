@extends('layouts.app')

@section('title', 'Evaluasi & Survei Kepuasan Lulusan')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Evaluasi &amp; Survei Kepuasan Pengguna Lulusan</h1>
    <p class="text-sm text-slate-600">Berikan penilaian kinerja alumni SMK yang bekerja atau magang di perusahaan Anda sebagai masukan penyelarasan kurikulum sekolah.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="card">
        <h2 class="text-base font-bold text-slate-900 mb-3">Kirim Evaluasi Baru</h2>
        <form method="POST" action="{{ route('perusahaan.evaluasi.store') }}" class="space-y-3">
            @csrf
            @if($knownAlumnis->isNotEmpty())
                <div>
                    <label class="label">Pilih Alumni (jika tercatat di sistem)</label>
                    <select class="input" name="alumni_id" onchange="fillAlumniEval(this)">
                        <option value="">-- Input manual nama lulusan --</option>
                        @foreach($knownAlumnis as $ka)
                            <option value="{{ $ka->id }}"
                                    data-nama="{{ $ka->user->name ?? '' }}"
                                    data-jurusan="{{ $ka->jurusan_id }}"
                                    data-tahun="{{ $ka->tahun_lulus }}">
                                {{ $ka->user->name ?? '-' }} ({{ $ka->jurusan->kode ?? '-' }} {{ $ka->tahun_lulus }})
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <label class="label">Nama Lulusan / Karyawan *</label>
                <input id="evalNama" class="input" name="nama_lulusan" value="{{ old('nama_lulusan') }}" required placeholder="Contoh: Ahmad Fauzi">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label">Jurusan Asal</label>
                    <select id="evalJurusan" class="input" name="jurusan_id">
                        <option value="">- Pilih -</option>
                        @foreach($jurusans as $j)
                            <option value="{{ $j->id }}">{{ $j->kode }} - {{ $j->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Tahun Lulus</label>
                    <input id="evalTahun" class="input" type="number" name="tahun_lulus" min="1990" max="2100" placeholder="2025">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-1">
                @foreach([
                    'sikap_kerja' => 'Sikap / Etika Kerja',
                    'kompetensi_teknis' => 'Kompetensi Teknis',
                    'komunikasi' => 'Komunikasi & Tim',
                    'disiplin' => 'Kedisiplinan',
                    'kepuasan_umum' => 'Kepuasan Umum',
                ] as $field => $label)
                    <div class="{{ $field === 'kepuasan_umum' ? 'col-span-2' : '' }}">
                        <label class="label">{{ $label }} (1-5) *</label>
                        <select class="input" name="{{ $field }}" required>
                            <option value="5">5 - Sangat Baik</option>
                            <option value="4" selected>4 - Baik</option>
                            <option value="3">3 - Cukup</option>
                            <option value="2">2 - Kurang</option>
                            <option value="1">1 - Sangat Kurang</option>
                        </select>
                    </div>
                @endforeach
            </div>

            <div>
                <label class="label">Kesesuaian Kompetensi dengan Industri *</label>
                <select class="input" name="kesesuaian_kurikulum" required>
                    <option value="sangat_sesuai">Sangat Sesuai</option>
                    <option value="sesuai" selected>Sesuai</option>
                    <option value="cukup">Cukup Sesuai</option>
                    <option value="kurang">Kurang Sesuai</option>
                </select>
            </div>

            <label class="flex items-center gap-2 text-xs font-medium text-slate-700 pt-1">
                <input type="checkbox" name="rekrut_lagi" value="1" checked>
                <span>Perusahaan bersedia merekrut kembali lulusan sekolah ini</span>
            </label>

            <div>
                <label class="label">Saran Perbaikan Kurikulum / Keterampilan</label>
                <textarea class="input" name="saran_kurikulum" rows="3" placeholder="Contoh: Perbanyak praktik K3, pengoperasian CNC, atau komunikasi pelanggan.">{{ old('saran_kurikulum') }}</textarea>
            </div>

            <button type="submit" class="btn-primary w-full">Kirim Evaluasi</button>
        </form>
    </div>

    <div class="card lg:col-span-2">
        <h2 class="text-base font-bold text-slate-900 mb-3">Riwayat Evaluasi Terkirim ({{ $evaluations->count() }})</h2>
        @if($evaluations->isEmpty())
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-8 text-center text-sm text-slate-500">
                Belum ada evaluasi lulusan yang dikirimkan oleh {{ $perusahaan->nama_perusahaan }}.
            </div>
        @else
            <div class="divide-y divide-slate-100 space-y-3">
                @foreach($evaluations as $ev)
                    <div class="pt-3 first:pt-0">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-bold text-slate-900">{{ $ev->nama_lulusan }}</span>
                                <span class="text-xs text-slate-500 ml-1">{{ $ev->jurusan->kode ?? '-' }} {{ $ev->tahun_lulus ? '('.$ev->tahun_lulus.')' : '' }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="badge badge-blue">Rata-rata: {{ $ev->rata_rata_skor }}/5</span>
                                <span class="badge {{ $ev->rekrut_lagi ? 'badge-green' : 'badge-slate' }}">{{ $ev->rekrut_lagi ? 'Siap Rekrut Lagi' : 'Tidak' }}</span>
                            </div>
                        </div>
                        <div class="text-xs text-slate-600 mt-1 flex flex-wrap gap-3">
                            <span>Sikap: {{ $ev->sikap_kerja }}</span>
                            <span>Teknis: {{ $ev->kompetensi_teknis }}</span>
                            <span>Komunikasi: {{ $ev->komunikasi }}</span>
                            <span>Disiplin: {{ $ev->disiplin }}</span>
                            <span>Kepuasan: {{ $ev->kepuasan_umum }}</span>
                        </div>
                        @if($ev->saran_kurikulum)
                            <p class="text-xs text-slate-500 mt-1.5 bg-slate-50 p-2 rounded-lg border border-slate-100">Saran: {{ $ev->saran_kurikulum }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

<script>
function fillAlumniEval(sel) {
    const opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) return;
    if (opt.dataset.nama) document.getElementById('evalNama').value = opt.dataset.nama;
    if (opt.dataset.jurusan) document.getElementById('evalJurusan').value = opt.dataset.jurusan;
    if (opt.dataset.tahun) document.getElementById('evalTahun').value = opt.dataset.tahun;
}
</script>
@endsection
