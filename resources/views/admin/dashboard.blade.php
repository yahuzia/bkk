@extends('layouts.app')

@section('title', $roleView === 'admin' ? 'Dashboard Admin Utama' : ($roleView === 'staff_bkk' ? 'Dashboard Staf BKK' : 'Dashboard BKK'))

@section('content')
@if(($availableYears ?? collect())->isNotEmpty())
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2 bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs">
        <div class="font-semibold text-slate-600">
            <i class="fas fa-filter mr-1.5 text-brand-600"></i>Filter Angkatan Alumni:
            <span class="text-slate-900">{{ $selectedTahun ? 'Lulusan '.$selectedTahun : 'Semua Angkatan' }}</span>
        </div>
        <form method="GET" action="{{ route('admin.dashboard') }}" class="flex items-center gap-2">
            <select name="tahun_lulus" class="input py-1 text-xs w-40" onchange="this.form.submit()">
                <option value="">Semua Angkatan</option>
                @foreach($availableYears as $yr)
                    <option value="{{ $yr }}" {{ ($selectedTahun ?? null) === (int) $yr ? 'selected' : '' }}>Angkatan {{ $yr }}</option>
                @endforeach
            </select>
            @if($selectedTahun)
                <a href="{{ route('admin.dashboard') }}" class="text-slate-500 hover:underline">Reset</a>
            @endif
        </form>
    </div>
@endif

@if($roleView === 'admin')
    {{-- ==================== DASHBOARD ADMIN UTAMA (SISTEM & TATA KELOLA) ==================== --}}
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-2xl font-bold text-slate-900">Dashboard Admin Utama</h1>
                <span class="badge badge-blue">Administrator Sistem</span>
            </div>
            <p class="text-sm text-slate-600 mt-0.5">
                Kelola pengguna &amp; peran, master jurusan, identitas situs, backup database, dan audit log sistem.
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.users.index') }}" class="btn-primary"><i class="fas fa-users-cog"></i><span>Pengguna &amp; Peran</span></a>
            <a href="{{ route('admin.jurusans.index') }}" class="btn-secondary"><i class="fas fa-layer-group"></i><span>Master Jurusan</span></a>
            <a href="{{ route('admin.settings.edit') }}" class="btn-secondary"><i class="fas fa-sliders-h"></i><span>Pengaturan Situs</span></a>
            <a href="{{ route('admin.sistem.index') }}" class="btn-secondary"><i class="fas fa-database"></i><span>Backup</span></a>
        </div>
    </div>

    @if(($stats['jobfair_company_pending'] ?? 0) > 0)
        <div class="mb-6 bg-amber-50 border border-amber-200 rounded-xl p-4 flex flex-wrap items-center gap-3 text-xs text-amber-900">
            <span class="font-bold"><i class="fas fa-store mr-1.5 text-amber-600"></i>Penempatan Tenant Job Fair:</span>
            <a href="{{ route('admin.jobfair.index') }}" class="underline font-semibold">{{ $stats['jobfair_company_pending'] }} perusahaan menunggu pengisian tenant / ruangan interview</a>
        </div>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="card">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Akun Pengguna</span>
                <span class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-xs"><i class="fas fa-users-cog"></i></span>
            </div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tabular-nums mt-2">{{ $adminSummary['total_users'] ?? 0 }}</div>
            <div class="text-xs text-emerald-700 font-medium mt-1">{{ $adminSummary['active_users'] ?? 0 }} akun aktif</div>
        </div>

        <div class="card">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Master Jurusan</span>
                <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-xs"><i class="fas fa-layer-group"></i></span>
            </div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tabular-nums mt-2">{{ $adminSummary['jurusans_active'] ?? 0 }}</div>
            <div class="text-xs text-slate-500 mt-1">dari {{ $adminSummary['jurusans_total'] ?? 0 }} jurusan terdaftar</div>
        </div>

        <div class="card">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Log Aktivitas Hari Ini</span>
                <span class="w-8 h-8 rounded-lg bg-brand-50 text-brand-500 flex items-center justify-center text-xs"><i class="fas fa-history"></i></span>
            </div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tabular-nums mt-2">{{ $adminSummary['logs_today'] ?? 0 }}</div>
            <div class="text-xs text-slate-500 mt-1">audit kejadian tercatat</div>
        </div>

        <div class="card">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Database &amp; Situs</span>
                <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs"><i class="fas fa-server"></i></span>
            </div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tabular-nums mt-2">{{ $adminSummary['db_size_kb'] ?? 0 }} KB</div>
            <div class="text-xs text-slate-500 truncate mt-1">{{ config('school.short_name') }} ({{ config('school.tahun_ajaran') }})</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <div class="card h-full">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Distribusi Peran Pengguna</h2>
                    <p class="text-xs text-slate-500">Jumlah akun terdaftar per hak akses.</p>
                </div>
                <a href="{{ route('admin.users.index') }}" class="text-xs font-semibold text-brand-600 hover:underline">Kelola &rarr;</a>
            </div>
            <div class="divide-y divide-slate-100 text-sm">
                @foreach(($adminSummary['role_breakdown'] ?? collect()) as $r)
                    <div class="py-2 flex items-center justify-between">
                        <span class="font-medium text-slate-700">{{ $r->display_name }}</span>
                        <span class="badge badge-slate tabular-nums">{{ $r->users_count }} akun</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card">
            <h2 class="text-base font-bold text-slate-900 mb-1">Komposisi Status Lulusan</h2>
            <p class="text-xs text-slate-500 mb-4">Ringkasan agregat status alumni.</p>
            <div class="h-52 flex items-center justify-center">
                <canvas id="adminStatusChart"></canvas>
            </div>
        </div>

        <div class="card">
            <h2 class="text-base font-bold text-slate-900 mb-3">Ringkasan Data Operasional</h2>
            <div class="space-y-3 text-sm">
                <div class="flex items-center justify-between p-2.5 rounded-lg bg-slate-50">
                    <span class="text-slate-600">Total Alumni</span>
                    <span class="font-bold text-slate-900 tabular-nums">{{ $stats['alumni'] }}</span>
                </div>
                <div class="flex items-center justify-between p-2.5 rounded-lg bg-slate-50">
                    <span class="text-slate-600">Perusahaan Mitra (Pending)</span>
                    <span class="font-bold text-slate-900 tabular-nums">{{ $stats['perusahaan'] }} ({{ $stats['perusahaan_pending'] }})</span>
                </div>
                <div class="flex items-center justify-between p-2.5 rounded-lg bg-slate-50">
                    <span class="text-slate-600">Lowongan Aktif</span>
                    <span class="font-bold text-slate-900 tabular-nums">{{ $stats['lowongan_aktif'] }}</span>
                </div>
                <div class="flex items-center justify-between p-2.5 rounded-lg bg-slate-50">
                    <span class="text-slate-600">Respons Tracer Study</span>
                    <span class="font-bold text-slate-900 tabular-nums">{{ $stats['tracer_percent'] }}%</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="flex items-center justify-between mb-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">Log Aktivitas Sistem Terbaru</h2>
                <p class="text-xs text-slate-500">Jejak audit tindakan admin, staf BKK, dan pengguna.</p>
            </div>
            <a href="{{ route('admin.logs') }}" class="text-xs font-semibold text-brand-600 hover:underline">Semua log &rarr;</a>
        </div>
        @if($recentLogs->isEmpty())
            <p class="text-sm text-slate-500">Belum ada catatan aktivitas.</p>
        @else
            <div class="divide-y divide-slate-100 text-sm">
                @foreach($recentLogs as $log)
                    <div class="py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                        <div>
                            <span class="font-semibold text-slate-900">{{ $log->user->name ?? 'Sistem' }}</span>
                            <span class="text-slate-600">&mdash; {{ $log->description }}</span>
                        </div>
                        <span class="text-xs text-slate-400 tabular-nums shrink-0">{{ $log->created_at->format('d/m/Y H:i') }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

@elseif($roleView === 'staff_bkk')
    {{-- ==================== DASHBOARD STAF BKK (OPERASIONAL & KONTEN) ==================== --}}
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-2xl font-bold text-slate-900">Dashboard Operasional Staf BKK</h1>
                <span class="badge badge-green">Staf Pelaksana BKK</span>
            </div>
            <p class="text-sm text-slate-600 mt-0.5">
                Kelola data alumni, verifikasi perusahaan &amp; MoU, lowongan, tracer study, job fair, PKL, dan konten publik.
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.alumni.import') }}" class="btn-primary"><i class="fas fa-file-import"></i><span>Impor Alumni</span></a>
            <a href="{{ route('admin.tracer.index') }}" class="btn-secondary"><i class="fas fa-poll"></i><span>Tracer Study</span></a>
            <a href="{{ route('admin.posts.index') }}" class="btn-secondary"><i class="fas fa-newspaper"></i><span>Berita &amp; Agenda</span></a>
            <a href="{{ route('admin.laporan.index', ['format' => 'dinas']) }}" class="btn-secondary"><i class="fas fa-university"></i><span>Laporan Dinas</span></a>
        </div>
    </div>

    @if(($stats['perusahaan_pending'] ?? 0) > 0 || ($stats['alumni_perlu_verifikasi'] ?? 0) > 0 || ($stats['jobfair_company_pending'] ?? 0) > 0 || ($stats['pesan_baru'] ?? 0) > 0 || ($stats['laporan_lowongan_baru'] ?? 0) > 0 || ($stats['hapus_data_pending'] ?? 0) > 0)
        <div class="mb-6 bg-amber-50 border border-amber-200 rounded-xl p-4 flex flex-wrap items-center gap-4 text-xs text-amber-900">
            <span class="font-bold"><i class="fas fa-tasks mr-1.5 text-amber-600"></i>Antrean Tugas Staf:</span>
            @if(($stats['perusahaan_pending'] ?? 0) > 0)
                <a href="{{ route('admin.perusahaan.index') }}" class="underline font-semibold">{{ $stats['perusahaan_pending'] }} perusahaan menunggu verifikasi</a>
            @endif
            @if(($stats['alumni_perlu_verifikasi'] ?? 0) > 0)
                <a href="{{ route('admin.alumni.index', ['perlu_verifikasi' => 1]) }}" class="underline font-semibold">{{ $stats['alumni_perlu_verifikasi'] }} alumni lama (tanpa NIS/NISN) menunggu verifikasi</a>
            @endif
            @if(($stats['jobfair_company_pending'] ?? 0) > 0)
                <a href="{{ route('admin.jobfair.index') }}" class="underline font-semibold">{{ $stats['jobfair_company_pending'] }} peserta perusahaan job fair belum diberi tenant/ruangan</a>
            @endif
            @if(($stats['pesan_baru'] ?? 0) > 0)
                <a href="{{ route('admin.pesan-kontak.index') }}" class="underline font-semibold">{{ $stats['pesan_baru'] }} pesan kontak baru</a>
            @endif
            @if(($stats['laporan_lowongan_baru'] ?? 0) > 0)
                <a href="{{ route('admin.lowongan-reports.index') }}" class="underline font-semibold">{{ $stats['laporan_lowongan_baru'] }} laporan lowongan baru</a>
            @endif
            @if(($stats['hapus_data_pending'] ?? 0) > 0)
                <a href="{{ route('admin.alumni.index') }}" class="underline font-semibold">{{ $stats['hapus_data_pending'] }} permintaan hapus data alumni</a>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="card">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Total Alumni</span>
                <span class="w-8 h-8 rounded-lg bg-brand-50 text-brand-500 flex items-center justify-center text-xs"><i class="fas fa-user-graduate"></i></span>
            </div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tabular-nums mt-2">{{ $stats['alumni'] }}</div>
            <div class="text-xs text-emerald-700 font-medium mt-1">{{ $stats['alumni_bekerja'] }} tercatat bekerja</div>
        </div>

        <div class="card">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Perusahaan Mitra</span>
                <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs"><i class="fas fa-building"></i></span>
            </div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tabular-nums mt-2">{{ $stats['perusahaan'] }}</div>
            <div class="text-xs {{ $stats['perusahaan_pending'] > 0 ? 'text-amber-700 font-semibold' : 'text-slate-500' }} mt-1">
                {{ $stats['perusahaan_pending'] }} perlu verifikasi
            </div>
        </div>

        <div class="card">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Lowongan &amp; Job Fair</span>
                <span class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-xs"><i class="fas fa-briefcase"></i></span>
            </div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tabular-nums mt-2">{{ $stats['lowongan_aktif'] }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ $staffQueue['jobfair_upcoming'] ?? 0 }} job fair aktif &bull; {{ $staffQueue['pkl_berjalan'] ?? 0 }} PKL berjalan</div>
        </div>

        <div class="card">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Respons Tracer Study</span>
                <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-xs"><i class="fas fa-poll"></i></span>
            </div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tabular-nums mt-2">{{ $stats['tracer_percent'] }}%</div>
            <div class="text-xs text-slate-500 truncate mt-1">{{ $stats['tracer_name'] ?? 'Belum ada periode aktif' }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <div class="card h-full">
            <h2 class="text-base font-bold text-slate-900 mb-1">Komposisi Status Lulusan</h2>
            <p class="text-xs text-slate-500 mb-4">Distribusi status alumni saat ini.</p>
            <div class="h-56 flex items-center justify-center">
                <canvas id="adminStatusChart"></canvas>
            </div>
        </div>

        <div class="card lg:col-span-2">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Antrean Verifikasi Perusahaan</h2>
                    <p class="text-xs text-slate-500">Mitra baru yang menunggu persetujuan staf BKK sebelum lowongannya tayang.</p>
                </div>
                <a href="{{ route('admin.perusahaan.index') }}" class="text-xs font-semibold text-brand-600 hover:underline">Buka Perusahaan &amp; MoU &rarr;</a>
            </div>
            @if(($staffQueue['perusahaan_pending_list'] ?? collect())->isEmpty())
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-5 text-center text-sm text-slate-500">
                    Semua perusahaan pendaftar sudah diverifikasi.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                                <th class="py-2 pr-3">Perusahaan</th>
                                <th class="py-2 pr-3">Bidang Usaha</th>
                                <th class="py-2">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($staffQueue['perusahaan_pending_list'] as $p)
                                <tr>
                                    <td class="py-2.5 pr-3 font-semibold text-slate-900">{{ $p->nama_perusahaan }}</td>
                                    <td class="py-2.5 pr-3 text-slate-600">{{ $p->bidang_usaha ?? '-' }}</td>
                                    <td class="py-2.5"><a href="{{ route('admin.perusahaan.index') }}" class="text-xs font-semibold text-brand-600 hover:underline">Tinjau &amp; Verifikasi</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="card">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-bold text-slate-900">Lowongan Terbaru</h2>
                <a href="{{ route('admin.lowongan.index') }}" class="text-xs font-semibold text-brand-600 hover:underline">Kelola Lowongan &rarr;</a>
            </div>
            @if(($staffQueue['recent_lowongans'] ?? collect())->isEmpty())
                <p class="text-sm text-slate-500">Belum ada lowongan masuk.</p>
            @else
                <div class="divide-y divide-slate-100 text-sm">
                    @foreach($staffQueue['recent_lowongans'] as $l)
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-semibold text-slate-900 truncate">{{ $l->judul }}</div>
                                <div class="text-xs text-slate-500 truncate">{{ $l->perusahaan?->nama_perusahaan ?? '-' }}</div>
                            </div>
                            <span class="badge {{ $l->status === 'aktif' ? 'badge-green' : ($l->status === 'draft' ? 'badge-amber' : 'badge-slate') }} shrink-0">{{ ucfirst($l->status) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="card">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-bold text-slate-900">Pengingat MoU &amp; Pesan Masuk</h2>
                <a href="{{ route('admin.pesan-kontak.index') }}" class="text-xs font-semibold text-brand-600 hover:underline">Pesan Masuk &rarr;</a>
            </div>
            @if($mouExpiringList->isEmpty() && ($staffQueue['recent_messages'] ?? collect())->isEmpty())
                <p class="text-sm text-slate-500">Tidak ada MoU mendekati berakhir maupun pesan kontak baru.</p>
            @else
                <div class="space-y-2 text-sm">
                    @foreach($mouExpiringList as $m)
                        <div class="p-2.5 rounded-lg bg-amber-50/70 border border-amber-100 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-semibold text-slate-900">{{ $m->jenis }}: {{ $m->nama_perusahaan }}</div>
                                <div class="text-xs text-slate-500">No. {{ $m->nomor ?? '-' }}</div>
                            </div>
                            <span class="badge {{ $m->berakhir->isPast() ? 'badge-red' : 'badge-amber' }}">{{ $m->berakhir->format('d/m/Y') }}</span>
                        </div>
                    @endforeach
                    @foreach(($staffQueue['recent_messages'] ?? collect()) as $msg)
                        <div class="p-2.5 rounded-lg bg-slate-50 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-semibold text-slate-900 truncate">{{ $msg->subjek ?? 'Pesan Kontak' }}</div>
                                <div class="text-xs text-slate-500 truncate">Dari {{ $msg->nama }} ({{ $msg->email }})</div>
                            </div>
                            <span class="badge badge-blue shrink-0">Baru</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

@else
    {{-- ==================== DASHBOARD KEPALA SEKOLAH / GURU KAPROG ==================== --}}
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Ringkasan BKK Sekolah</h1>
            <p class="text-sm text-slate-600">
                Halo, <span class="font-semibold text-slate-800">{{ auth()->user()->name }}</span>.
                @if($isKaprogOnly)
                    <span class="badge badge-blue ml-1">Filter Jurusan: {{ auth()->user()->jurusan?->nama ?? '-' }}</span>
                @else
                    <span class="badge badge-slate ml-1">Akses Monitoring (Read-Only)</span>
                @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.laporan.index', ['format' => 'dinas']) }}" class="btn-secondary"><i class="fas fa-university"></i><span>Laporan Dinas</span></a>
            <a href="{{ route('admin.laporan.index') }}" class="btn-secondary"><i class="fas fa-chart-pie"></i><span>Laporan Lengkap</span></a>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="card">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Total Alumni</span>
                <span class="w-8 h-8 rounded-lg bg-brand-50 text-brand-500 flex items-center justify-center text-xs"><i class="fas fa-user-graduate"></i></span>
            </div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tabular-nums mt-2">{{ $stats['alumni'] }}</div>
            <div class="text-xs text-emerald-700 font-medium mt-1">{{ $stats['alumni_bekerja'] }} tercatat bekerja</div>
        </div>

        <div class="card">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Perusahaan Mitra</span>
                <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs"><i class="fas fa-building"></i></span>
            </div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tabular-nums mt-2">{{ $stats['perusahaan'] }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ $stats['perusahaan_pending'] }} menunggu verifikasi</div>
        </div>

        <div class="card">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Lowongan Aktif</span>
                <span class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-xs"><i class="fas fa-briefcase"></i></span>
            </div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tabular-nums mt-2">{{ $stats['lowongan_aktif'] }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ $stats['mou_expiring'] }} MoU berakhir &le;60 hari</div>
        </div>

        <div class="card">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Respons Tracer</span>
                <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-xs"><i class="fas fa-poll"></i></span>
            </div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tabular-nums mt-2">{{ $stats['tracer_percent'] }}%</div>
            <div class="text-xs text-slate-500 truncate mt-1">{{ $stats['tracer_name'] ?? 'Belum ada periode aktif' }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="card h-full">
            <h2 class="text-base font-bold text-slate-900 mb-1">Komposisi Status Lulusan</h2>
            <p class="text-xs text-slate-500 mb-4">Distribusi status alumni saat ini.</p>
            <div class="h-56 flex items-center justify-center">
                <canvas id="adminStatusChart"></canvas>
            </div>
        </div>

        <div class="card lg:col-span-2">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Pengingat MoU Perusahaan</h2>
                    <p class="text-xs text-slate-500">Mitra dengan masa berlaku MoU mendekati atau melewati batas waktu.</p>
                </div>
                <a href="{{ route('admin.perusahaan.index') }}" class="text-xs font-semibold text-brand-600 hover:underline">Lihat Mitra &rarr;</a>
            </div>
            @if($mouExpiringList->isEmpty())
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-6 text-center text-sm text-slate-500">
                    Tidak ada MoU yang mendekati masa berakhir dalam 60 hari ke depan.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                                <th class="py-2 pr-3">Perusahaan</th>
                                <th class="py-2 pr-3">Nomor MoU</th>
                                <th class="py-2">Berakhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($mouExpiringList as $m)
                                <tr>
                                    <td class="py-2.5 pr-3 font-semibold text-slate-900">
                                        {{ $m->nama_perusahaan }}
                                        <span class="badge badge-slate ml-1">{{ $m->jenis }}</span>
                                    </td>
                                    <td class="py-2.5 pr-3 text-slate-600">{{ $m->nomor ?? '-' }}</td>
                                    <td class="py-2.5">
                                        <span class="badge {{ $m->berakhir->isPast() ? 'badge-red' : 'badge-amber' }}">
                                            {{ $m->berakhir->format('d/m/Y') }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script src="{{ asset('vendor/chart/chart.umd.min.js') }}"></script>
<script>
    (function () {
        const ctx = document.getElementById('adminStatusChart');
        if (!ctx || typeof Chart === 'undefined') return;
        const counts = @json($statusCounts);
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Bekerja', 'Kuliah', 'Wirausaha', 'Belum Bekerja', 'Lainnya'],
                datasets: [{
                    data: [counts.bekerja || 0, counts.kuliah || 0, counts.wirausaha || 0, counts.belum_bekerja || 0, counts.lainnya || 0],
                    backgroundColor: ['#059669', '#1d4ed8', '#d97706', '#94a3b8', '#64748b'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } },
                cutout: '64%'
            }
        });
    })();
</script>
@endpush
