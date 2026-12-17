@extends('layouts.app')

@section('title', 'Tracer Study - '.$period->nama)

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="card mb-6">
        <span class="badge badge-blue mb-2">Kuesioner Tracer Study</span>
        <h1 class="text-2xl font-bold text-slate-900 mb-1">{{ $period->nama }}</h1>
        <p class="text-sm text-slate-600">
            Responden: <span class="font-semibold text-slate-900">{{ $inv->alumni->user->name ?? 'Alumni' }}</span>
            ({{ $inv->alumni->jurusan->nama ?? '-' }}, Lulus {{ $inv->alumni->tahun_lulus ?? '-' }})
        </p>
        <p class="text-xs text-slate-500 mt-2">Tautan ini bersifat pribadi dan dapat diisi langsung melalui ponsel tanpa login. Jawaban Anda membantu peningkatan mutu lulusan sekolah.</p>
        @if($inv->filled_at)
            <div class="mt-3 bg-emerald-50 border border-emerald-200 text-emerald-800 px-3 py-2 rounded-lg text-xs">
                Anda sudah mengisi pada {{ $inv->filled_at->format('d/m/Y H:i') }}. Anda tetap dapat memperbarui jawaban sebelum periode ditutup.
            </div>
        @endif
    </div>

    <form method="POST" action="{{ route('tracer.submit', $inv->token) }}" class="space-y-6">
        @csrf
        <div class="card space-y-5">
            @php $currentBagian = null; @endphp
            @foreach($questions as $q)
                @if($q->bagian !== $currentBagian)
                    @php $currentBagian = $q->bagian; @endphp
                    @if($currentBagian)
                        <div class="pt-3 first:pt-0 border-t first:border-t-0 border-slate-200">
                            <h2 class="text-sm font-bold uppercase tracking-wide text-brand-700">{{ $currentBagian }}</h2>
                        </div>
                    @endif
                @endif

                @php
                    $isStatusQ = $q->is_status_question || $q->bagian === 'Status' || $q->pertanyaan === 'Status Anda saat ini?';
                @endphp
                <div class="question-block" data-for-status="{{ $q->untuk_status ?? '' }}" @if($isStatusQ) data-status-question="1" @endif>
                    <label class="label">{{ $q->pertanyaan }} @if($q->wajib)<span class="text-rose-600">*</span>@endif</label>
                    @php $val = old('q_'.$q->id, $answers[$q->id] ?? ''); @endphp
                    @if($q->tipe === 'textarea')
                        <textarea class="input" name="q_{{ $q->id }}" rows="3">{{ $val }}</textarea>
                    @elseif($q->tipe === 'select')
                        <select class="input" name="q_{{ $q->id }}">
                            <option value="">- Pilih -</option>
                            @foreach(($q->opsi ?? []) as $opt)
                                <option value="{{ $opt }}" {{ $val == $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                    @elseif($q->tipe === 'radio')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                            @foreach(($q->opsi ?? []) as $opt)
                                <label class="flex items-center gap-2.5 text-sm text-slate-700 border border-slate-200 rounded-lg px-3 py-2 cursor-pointer hover:bg-slate-50">
                                    <input type="radio" name="q_{{ $q->id }}" value="{{ $opt }}" class="text-brand-600" {{ $val == $opt ? 'checked' : '' }}>
                                    <span>{{ $opt }}</span>
                                </label>
                            @endforeach
                        </div>
                    @elseif($q->tipe === 'number')
                        <input class="input" type="number" name="q_{{ $q->id }}" value="{{ $val }}">
                    @else
                        <input class="input" type="text" name="q_{{ $q->id }}" value="{{ $val }}">
                    @endif
                    @error('q_'.$q->id)<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                    @if($q->untuk_status)
                        <p class="text-[11px] text-slate-400 mt-1">Pertanyaan khusus status: {{ str_replace('_', ' ', $q->untuk_status) }}.</p>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="flex flex-wrap justify-end gap-3">
            <button class="btn-secondary px-5 py-2.5" type="submit" name="action" value="draft" formnovalidate><i class="far fa-save"></i><span>Simpan Draft (Sementara)</span></button>
            <button class="btn-primary px-6 py-2.5" type="submit" name="action" value="submit"><i class="fas fa-check"></i><span>Simpan &amp; Kirim Jawaban Final</span></button>
        </div>
    </form>
</div>

<script>
(function(){
    function resolveStatus(raw){
        const r = (raw || '').trim().toLowerCase();
        if (!r) return null;
        if (r.includes('belum')) return 'belum_bekerja';
        if (r.includes('wirausaha')) return 'wirausaha';
        if (r.includes('kuliah') || r.includes('studi')) return 'kuliah';
        if (r.includes('bekerja')) return 'bekerja';
        if (r.includes('lain')) return 'lainnya';
        return null;
    }
    function getStatus(){
        const sq = document.querySelector('[data-status-question="1"]');
        if (sq) {
            const radio = sq.querySelector('input[type="radio"]:checked');
            if (radio) return resolveStatus(radio.value);
            const sel = sq.querySelector('select');
            if (sel && sel.value) return resolveStatus(sel.value);
        }
        let val = null;
        document.querySelectorAll('input[type="radio"]:checked').forEach(r => { const mapped = resolveStatus(r.value); if (mapped) val = mapped; });
        return val;
    }
    function apply(){
        const status = getStatus();
        document.querySelectorAll('.question-block').forEach(b => {
            const f = b.getAttribute('data-for-status');
            if (!f) { b.style.display = ''; return; }
            b.style.display = (status === f) ? '' : 'none';
        });
    }
    document.addEventListener('change', apply);
    apply();
})();
</script>
@endsection
