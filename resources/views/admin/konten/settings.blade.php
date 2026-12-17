@extends('layouts.app')

@section('title', 'Pengaturan Situs')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="card">
        <div class="mb-5 pb-4 border-b border-slate-100">
            <h1 class="text-2xl font-bold text-slate-900">Pengaturan Identitas Sekolah &amp; BKK</h1>
            <p class="text-sm text-slate-500 mt-1">Perubahan di sini langsung tampil di header, halaman Profil BKK, kop laporan PDF, kartu Job Fair, dan footer CV.</p>
        </div>

        <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-slate-50 border border-slate-200 rounded-xl p-4">
                <div class="space-y-2">
                    <label class="label">Logo Sekolah</label>
                    <div class="flex items-center gap-3">
                        @if(!empty($settings['logo_path']))
                            <img src="{{ route('media.show', $settings['logo_path']) }}" alt="Logo Sekolah" class="w-14 h-14 rounded-xl border border-slate-200 bg-white object-contain p-1">
                        @else
                            <div class="w-14 h-14 rounded-xl border border-dashed border-slate-300 bg-white flex items-center justify-center text-slate-400 text-xs">Kosong</div>
                        @endif
                        <div class="flex-1">
                            <input type="file" name="logo_sekolah" accept=".jpg,.jpeg,.png,.webp" class="input text-xs py-1.5">
                            @if(!empty($settings['logo_path']))
                                <label class="inline-flex items-center gap-1.5 text-xs text-rose-600 mt-1.5 cursor-pointer">
                                    <input type="checkbox" name="remove_logo_sekolah" value="1">
                                    <span>Hapus logo sekolah</span>
                                </label>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="label">Logo BKK</label>
                    <div class="flex items-center gap-3">
                        @if(!empty($settings['bkk_logo_path']))
                            <img src="{{ route('media.show', $settings['bkk_logo_path']) }}" alt="Logo BKK" class="w-14 h-14 rounded-xl border border-slate-200 bg-white object-contain p-1">
                        @else
                            <div class="w-14 h-14 rounded-xl border border-dashed border-slate-300 bg-white flex items-center justify-center text-slate-400 text-xs">Kosong</div>
                        @endif
                        <div class="flex-1">
                            <input type="file" name="logo_bkk" accept=".jpg,.jpeg,.png,.webp" class="input text-xs py-1.5">
                            @if(!empty($settings['bkk_logo_path']))
                                <label class="inline-flex items-center gap-1.5 text-xs text-rose-600 mt-1.5 cursor-pointer">
                                    <input type="checkbox" name="remove_logo_bkk" value="1">
                                    <span>Hapus logo BKK</span>
                                </label>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="label">Nama Sekolah *</label>
                    <input class="input" name="name" value="{{ old('name', $settings['name']) }}" required>
                </div>
                <div>
                    <label class="label">Nama Singkat BKK *</label>
                    <input class="input" name="short_name" value="{{ old('short_name', $settings['short_name']) }}" required>
                </div>
                <div>
                    <label class="label">Tahun Ajaran *</label>
                    <input class="input" name="tahun_ajaran" value="{{ old('tahun_ajaran', $settings['tahun_ajaran']) }}" required>
                </div>
                <div>
                    <label class="label">No. Telepon Sekolah</label>
                    <input class="input" name="phone" value="{{ old('phone', $settings['phone']) }}">
                </div>
                <div>
                    <label class="label">Email Resmi BKK</label>
                    <input class="input" type="email" name="bkk_email" value="{{ old('bkk_email', $settings['bkk_email']) }}">
                </div>
                <div>
                    <label class="label">Email Sekolah</label>
                    <input class="input" type="email" name="email" value="{{ old('email', $settings['email']) }}">
                </div>
                <div class="md:col-span-2">
                    <label class="label">Alamat Lengkap Sekolah *</label>
                    <textarea class="input" name="address" rows="2" required>{{ old('address', $settings['address']) }}</textarea>
                </div>
                <div class="md:col-span-2">
                    <label class="label">Visi Layanan BKK</label>
                    <textarea class="input" name="visi" rows="2">{{ old('visi', $settings['visi']) }}</textarea>
                </div>
                <div class="md:col-span-2">
                    <label class="label">Misi Layanan BKK (1 baris per poin)</label>
                    <textarea class="input" name="misi" rows="3">{{ old('misi', $settings['misi']) }}</textarea>
                </div>
                <div class="md:col-span-2">
                    <label class="label">Struktur Pengurus BKK (format per baris: <code>Jabatan | Nama</code>)</label>
                    <textarea class="input font-mono text-xs" name="struktur_pengurus" rows="5" placeholder="Ketua BKK | Nama Pengurus">{{ old('struktur_pengurus', $settings['struktur_pengurus']) }}</textarea>
                </div>
            </div>
            <div class="pt-2">
                <button type="submit" class="btn-primary">Simpan Pengaturan</button>
            </div>
        </form>
    </div>
</div>
@endsection
