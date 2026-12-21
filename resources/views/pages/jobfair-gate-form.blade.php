@extends('layouts.app')

@section('title', 'Check-In Gerbang Peserta Umum - '.$event->nama)

@section('content')
<div class="max-w-xl mx-auto space-y-5">
    <div class="card">
        <div class="text-center border-b border-slate-200 pb-4 mb-5">
            <span class="badge badge-green mb-2"><i class="fas fa-door-open mr-1"></i>Check-In Gerbang Peserta Umum</span>
            <h1 class="text-2xl font-bold text-slate-900">{{ $event->nama }}</h1>
            <p class="text-xs text-slate-500 mt-1">{{ $event->tanggal_mulai->format('d/m/Y H:i') }} &middot; {{ $event->lokasi ?? config('school.name') }}</p>
        </div>

        @if($event->status !== 'dibuka' || !$event->terbuka_untuk_umum)
            <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-sm text-amber-900 text-center space-y-2">
                <i class="fas fa-exclamation-triangle text-amber-600 text-xl"></i>
                <div class="font-bold">Check-In Gerbang Peserta Umum Tidak Aktif</div>
                <p class="text-xs">Event ini sedang tidak dibuka untuk pendaftaran peserta umum. Silakan hubungi panitia BKK di meja registrasi.</p>
                <a href="{{ route('jobfair.publik') }}" class="btn-secondary text-xs inline-flex mt-2">Lihat Agenda Job Fair</a>
            </div>
        @else
            <div class="bg-blue-50 border border-blue-200 rounded-xl p-3.5 text-xs text-blue-900 mb-5 leading-relaxed">
                <strong><i class="fas fa-info-circle mr-1"></i>Isi Mandiri di Gerbang:</strong>
                Lengkapi data diri &amp; unggah CV PDF Anda di bawah ini. Begitu dikirim, Anda otomatis tercatat <strong>HADIR (Check-In)</strong> dan langsung dapat memindai barcode QR Stan perusahaan.
                <div class="mt-1 text-blue-800">Sudah daftar online dari rumah? Masukkan <strong>No. HP / NIK</strong> yang sama untuk mengaktifkan status Hadir.</div>
            </div>

            <form method="POST" action="{{ route('jobfair.gate.store', $event->gate_token) }}" enctype="multipart/form-data" class="space-y-4" onsubmit="const b=this.querySelector('button[type=submit]');if(b){b.disabled=true;b.classList.add('opacity-70');b.innerHTML='<span>Memproses Check-In...</span>';}">
                @csrf
                <div>
                    <label class="label">Nama Lengkap *</label>
                    <input class="input" name="umum_nama" value="{{ old('umum_nama') }}" placeholder="Sesuai KTP / identitas" required autofocus>
                    @error('umum_nama')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="label">No. HP / WhatsApp *</label>
                        <input class="input" name="umum_phone" value="{{ old('umum_phone') }}" placeholder="08xxxxxxxxxx" required>
                        @error('umum_phone')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="label">NIK / No. Identitas</label>
                        <input class="input" name="umum_nik" value="{{ old('umum_nik') }}" placeholder="16 digit NIK (opsional)">
                        @error('umum_nik')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="label">Pendidikan Terakhir *</label>
                        <select class="input" name="umum_pendidikan" required>
                            @foreach(['SMK / SMA / Sederajat', 'D1 / D2 / D3', 'D4 / S1', 'SMP / Sederajat', 'Lainnya'] as $pend)
                                <option value="{{ $pend }}" {{ old('umum_pendidikan') === $pend ? 'selected' : '' }}>{{ $pend }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Email</label>
                        <input class="input" type="email" name="umum_email" value="{{ old('umum_email') }}" placeholder="nama@email.com">
                    </div>
                </div>

                <div>
                    <label class="label">Asal Sekolah / Domisili</label>
                    <input class="input" name="umum_asal_sekolah" value="{{ old('umum_asal_sekolah') }}" placeholder="Contoh: SMKN 2 Bandung / Kec. Coblong">
                </div>

                <div>
                    <label class="label">Keahlian / Posisi yang Diminati</label>
                    <input class="input" name="umum_keahlian" value="{{ old('umum_keahlian') }}" placeholder="Contoh: Operator Produksi, Administrasi, Las, Jaringan">
                </div>

                <div>
                    <label class="label">Unggah CV PDF / Foto CV (Opsional, maks 5MB &mdash; otomatis dikompres)</label>
                    <input class="input text-xs" type="file" name="umum_cv" accept="application/pdf,image/jpeg,image/png,image/webp">
                    <p class="text-[11px] text-slate-500 mt-1">Jika ingin menyertakan sertifikat atau ijazah pendukung, gabungkan ke dalam 1 file PDF.</p>
                    @error('umum_cv')<p class="text-rose-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <button type="submit" class="btn-primary w-full justify-center py-3 text-sm">
                    <i class="fas fa-check-circle"></i><span>Kirim Data &amp; Check-In Gerbang Sekarang</span>
                </button>
            </form>
        @endif
    </div>
</div>
@endsection
