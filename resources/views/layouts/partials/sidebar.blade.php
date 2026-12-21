@php
    $user = auth()->user();
    $isStaffOrAdmin = $user->hasAnyRole(['admin', 'staff_bkk', 'kepala_sekolah', 'guru_kaprog']);
    $isAlumni = $user->hasRole('alumni');
    $isPerusahaan = $user->hasRole('perusahaan');
    $linkClass = fn (bool $active) => $active
        ? 'flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-semibold bg-brand-600 text-white'
        : 'flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900';
@endphp

<div class="bg-white border border-slate-200 rounded-xl p-3 space-y-4">
    <div class="px-2 py-2 border-b border-slate-100">
        <div class="text-sm font-bold text-slate-900 truncate">{{ $user->name }}</div>
        <div class="text-xs text-slate-500 truncate">{{ $user->roles->pluck('display_name')->join(', ') ?: 'Pengguna' }}</div>
    </div>

    @if($isStaffOrAdmin)
        @php
            $isRootAdmin = $user->hasRole('admin');
            $isStaffBkk = $user->hasRole('staff_bkk');
        @endphp
        <div class="space-y-1">
            @if($isRootAdmin)
                <a href="{{ route('admin.dashboard') }}" class="{{ $linkClass(request()->routeIs('admin.dashboard')) }}">
                    <i class="fas fa-shield-alt w-4 text-center"></i><span>Ringkasan Sistem</span>
                </a>

                <div class="pt-3 px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Administrasi &amp; Sistem</div>
                <a href="{{ route('admin.users.index') }}" class="{{ $linkClass(request()->routeIs('admin.users.*')) }}">
                    <i class="fas fa-users-cog w-4 text-center"></i><span>Pengguna &amp; Peran</span>
                </a>
                <a href="{{ route('admin.jurusans.index') }}" class="{{ $linkClass(request()->routeIs('admin.jurusans.*')) }}">
                    <i class="fas fa-layer-group w-4 text-center"></i><span>Master Jurusan</span>
                </a>
                <a href="{{ route('admin.settings.edit') }}" class="{{ $linkClass(request()->routeIs('admin.settings.*')) }}">
                    <i class="fas fa-sliders-h w-4 text-center"></i><span>Pengaturan Situs</span>
                </a>
                <a href="{{ route('admin.sistem.index') }}" class="{{ $linkClass(request()->routeIs('admin.sistem.*')) }}">
                    <i class="fas fa-database w-4 text-center"></i><span>Backup &amp; Storage</span>
                </a>
                <a href="{{ route('admin.logs') }}" class="{{ $linkClass(request()->routeIs('admin.logs')) }}">
                    <i class="fas fa-history w-4 text-center"></i><span>Log Aktivitas</span>
                </a>
                <a href="{{ route('admin.email-logs') }}" class="{{ $linkClass(request()->routeIs('admin.email-logs')) }}">
                    <i class="fas fa-envelope-open-text w-4 text-center"></i><span>Riwayat Email</span>
                </a>

                <div class="pt-3 px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Supervisi BKK</div>
            @elseif($isStaffBkk)
                <a href="{{ route('admin.dashboard') }}" class="{{ $linkClass(request()->routeIs('admin.dashboard')) }}">
                    <i class="fas fa-home w-4 text-center"></i><span>Dashboard Staf BKK</span>
                </a>
                <div class="pt-3 px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Operasional BKK</div>
            @else
                <div class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Pemantauan BKK</div>
                <a href="{{ route('admin.dashboard') }}" class="{{ $linkClass(request()->routeIs('admin.dashboard')) }}">
                    <i class="fas fa-home w-4 text-center"></i><span>Ringkasan</span>
                </a>
            @endif

            <a href="{{ route('admin.alumni.index') }}" class="{{ $linkClass(request()->routeIs('admin.alumni.*')) }}">
                <i class="fas fa-user-graduate w-4 text-center"></i><span>Data Alumni</span>
            </a>
            <a href="{{ route('admin.tracer.index') }}" class="{{ $linkClass(request()->routeIs('admin.tracer.*')) }}">
                <i class="fas fa-poll w-4 text-center"></i><span>Tracer Study</span>
            </a>
            <a href="{{ route('admin.perusahaan.index') }}" class="{{ $linkClass(request()->routeIs('admin.perusahaan.*')) }}">
                <i class="fas fa-building w-4 text-center"></i><span>Perusahaan &amp; MoU</span>
            </a>
            @if($isRootAdmin || $isStaffBkk)
                <a href="{{ route('admin.mou.template') }}" class="{{ $linkClass(request()->routeIs('admin.mou.*')) }}">
                    <i class="fas fa-file-signature w-4 text-center"></i><span>Template MoU</span>
                </a>
            @endif
            <a href="{{ route('admin.lowongan.index') }}" class="{{ $linkClass(request()->routeIs('admin.lowongan.*')) }}">
                <i class="fas fa-briefcase w-4 text-center"></i><span>Lowongan &amp; Pelamar</span>
            </a>
            @php
                $pendingReferralCount = \App\Models\AlumniReferral::where('status', 'menunggu')
                    ->when($user->hasRole('guru_kaprog') && !$user->hasAnyRole(['admin', 'staff_bkk', 'kepala_sekolah']), function ($q) use ($user) {
                        $q->where(fn ($w) => $w->where('jurusan_id', $user->jurusan_id)->orWhereNull('jurusan_id'));
                    })
                    ->count();
            @endphp
            <a href="{{ route('admin.rekomendasi.index') }}" class="{{ $linkClass(request()->routeIs('admin.rekomendasi.*')) }} justify-between">
                <span class="flex items-center gap-2.5"><i class="fas fa-hand-holding-heart w-4 text-center"></i><span>Rekomendasi Alumni</span></span>
                @if($pendingReferralCount > 0)
                    <span class="badge badge-amber text-[10px] py-0 px-1.5">{{ $pendingReferralCount }}</span>
                @endif
            </a>
            <a href="{{ route('admin.penempatan.index') }}" class="{{ $linkClass(request()->routeIs('admin.penempatan.*')) }}">
                <i class="fas fa-user-check w-4 text-center"></i><span>Penempatan Kerja</span>
            </a>
            <a href="{{ route('admin.jobfair.index') }}" class="{{ $linkClass(request()->routeIs('admin.jobfair.*')) }}">
                <i class="fas fa-calendar-check w-4 text-center"></i><span>Job Fair &amp; QR</span>
            </a>
            <a href="{{ route('admin.pkl.index') }}" class="{{ $linkClass(request()->routeIs('admin.pkl.*')) }}">
                <i class="fas fa-id-badge w-4 text-center"></i><span>Data PKL</span>
            </a>
            <a href="{{ route('admin.laporan.index') }}" class="{{ $linkClass(request()->routeIs('admin.laporan.*')) }}">
                <i class="fas fa-chart-pie w-4 text-center"></i><span>Laporan &amp; Grafik</span>
            </a>
            <a href="{{ route('admin.lowongan-reports.index') }}" class="{{ $linkClass(request()->routeIs('admin.lowongan-reports.*')) }}">
                <i class="fas fa-flag w-4 text-center"></i><span>Laporan Lowongan</span>
            </a>

            @if($isRootAdmin || $isStaffBkk)
                <div class="pt-3 px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Konten &amp; Layanan Publik</div>
                <a href="{{ route('admin.posts.index') }}" class="{{ $linkClass(request()->routeIs('admin.posts.*')) }}">
                    <i class="fas fa-newspaper w-4 text-center"></i><span>Berita &amp; Agenda</span>
                </a>
                <a href="{{ route('admin.galeri.index') }}" class="{{ $linkClass(request()->routeIs('admin.galeri.*')) }}">
                    <i class="fas fa-images w-4 text-center"></i><span>Galeri Kegiatan</span>
                </a>
                <a href="{{ route('admin.pesan-kontak.index') }}" class="{{ $linkClass(request()->routeIs('admin.pesan-kontak.*')) }}">
                    <i class="fas fa-inbox w-4 text-center"></i><span>Pesan Masuk</span>
                </a>
            @endif
        </div>
    @endif

    @if($isAlumni)
        @php
            $isKelas12 = (bool) ($user->alumni?->is_siswa_kelas_12 ?? false);
        @endphp
        <div class="space-y-1">
            <div class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $isKelas12 ? 'Portal Siswa Kelas 12' : 'Portal Alumni' }}</div>
            <a href="{{ route('alumni.dashboard') }}" class="{{ $linkClass(request()->routeIs('alumni.dashboard')) }}">
                <i class="fas fa-home w-4 text-center"></i><span>Dashboard</span>
            </a>
            <a href="{{ route('alumni.profil.edit') }}" class="{{ $linkClass(request()->routeIs('alumni.profil.*')) }}">
                <i class="fas fa-user-edit w-4 text-center"></i><span>Profil Saya</span>
            </a>
            <a href="{{ route('alumni.sertifikat.index') }}" class="{{ $linkClass(request()->routeIs('alumni.sertifikat.*')) }}">
                <i class="fas fa-certificate w-4 text-center"></i><span>Sertifikat</span>
            </a>
            <a href="{{ route('alumni.cv') }}" class="{{ $linkClass(request()->routeIs('alumni.cv*')) }}">
                <i class="fas fa-file-alt w-4 text-center"></i><span>CV Otomatis</span>
            </a>
            <a href="{{ route('alumni.lowongan') }}" class="{{ $linkClass(request()->routeIs('alumni.lowongan')) }}">
                <i class="fas fa-briefcase w-4 text-center"></i><span>Lowongan Kerja</span>
            </a>
            <a href="{{ route('alumni.lamaran') }}" class="{{ $linkClass(request()->routeIs('alumni.lamaran')) }}">
                <i class="fas fa-paper-plane w-4 text-center"></i><span>Lamaran Saya</span>
            </a>
            <a href="{{ route('alumni.rekomendasi.index') }}" class="{{ $linkClass(request()->routeIs('alumni.rekomendasi.*')) }}">
                <i class="fas fa-hand-holding-heart w-4 text-center"></i><span>Rekomendasi Loker / PKL</span>
            </a>
            @if(!$isKelas12)
                @php
                    $pendingTracerCount = $user->alumni
                        ? \App\Models\TracerInvitation::where('alumni_id', $user->alumni->id)
                            ->whereNull('filled_at')
                            ->whereHas('period', fn ($q) => $q->where('is_active', true))
                            ->count()
                        : 0;
                @endphp
                <a href="{{ route('alumni.tracer.index') }}" class="{{ $linkClass(request()->routeIs('alumni.tracer.*') || request()->routeIs('tracer.*')) }} justify-between">
                    <span class="flex items-center gap-2.5"><i class="fas fa-poll w-4 text-center"></i><span>Tracer Study</span></span>
                    @if($pendingTracerCount > 0)
                        <span class="badge badge-amber text-[10px] py-0 px-1.5">{{ $pendingTracerCount }}</span>
                    @endif
                </a>
            @endif
            <a href="{{ route('jobfair.publik') }}" class="{{ $linkClass(request()->routeIs('jobfair.*') || request()->routeIs('alumni.jobfair.*')) }}">
                <i class="fas fa-ticket-alt w-4 text-center"></i><span>Job Fair</span>
            </a>
            @php
                $walkInActiveCount = $user->alumni
                    ? \App\Models\JobFairApplication::where('alumni_id', $user->alumni->id)
                        ->whereIn('status', ['antre_interview', 'sedang_interview'])
                        ->count()
                    : 0;
            @endphp
            <a href="{{ route('alumni.walk-in-interview') }}" class="{{ $linkClass(request()->routeIs('alumni.walk-in-interview*')) }} justify-between">
                <span class="flex items-center gap-2.5"><i class="fas fa-comments w-4 text-center"></i><span>Walk-In Interview</span></span>
                @if($walkInActiveCount > 0)
                    <span class="badge badge-amber text-[10px] py-0 px-1.5">{{ $walkInActiveCount }}</span>
                @endif
            </a>
        </div>
    @endif

    @if($isPerusahaan)
        @php
            $companyObj = $user->resolvePerusahaan();
            $isLpk = (bool) ($companyObj?->is_lpk ?? false);
            $teamRole = $user->perusahaanTeamRole();
            $isPerusahaanAdmin = $user->isPerusahaanAdmin();
            $companyActionCount = $companyObj
                ? \App\Models\Lamaran::whereHas('lowongan', fn ($q) => $q->where('perusahaan_id', $companyObj->id))
                    ->where('status', 'dikirim')
                    ->count()
                  + \App\Models\LamaranDocument::whereHas('lamaran.lowongan', fn ($q) => $q->where('perusahaan_id', $companyObj->id))
                    ->where('status', 'diunggah')
                    ->count()
                : 0;
        @endphp
        <div class="space-y-1">
            <div class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                {{ $isLpk ? 'Portal LPK' : 'Portal Perusahaan' }}
                @if(!$isPerusahaanAdmin)
                    <span class="block text-[10px] font-medium text-amber-600 normal-case mt-0.5">Peran: Perekrut (Terbatas)</span>
                @endif
            </div>
            <a href="{{ route('perusahaan.dashboard') }}" class="{{ $linkClass(request()->routeIs('perusahaan.dashboard')) }}">
                <i class="fas fa-home w-4 text-center"></i><span>Dashboard</span>
            </a>
            @if($isPerusahaanAdmin)
                <a href="{{ route('perusahaan.profil.edit') }}" class="{{ $linkClass(request()->routeIs('perusahaan.profil.*')) }}">
                    <i class="fas {{ $isLpk ? 'fa-globe-asia' : 'fa-building' }} w-4 text-center"></i><span>{{ $isLpk ? 'Profil & Izin LPK' : 'Profil & PIC' }}</span>
                </a>
            @endif
            <a href="{{ route('perusahaan.lowongan.index') }}" class="{{ $linkClass(request()->routeIs('perusahaan.lowongan.*') || request()->routeIs('perusahaan.lamaran.*')) }} justify-between">
                <span class="flex items-center gap-2.5"><i class="fas fa-briefcase w-4 text-center"></i><span>{{ $isLpk ? 'Program LPK & Pelamar' : 'Lowongan & Pelamar' }}</span></span>
                @if($companyActionCount > 0)
                    <span class="badge badge-amber text-[10px] py-0 px-1.5">{{ $companyActionCount }}</span>
                @endif
            </a>
            <a href="{{ route('perusahaan.talent-pool') }}" class="{{ $linkClass(request()->routeIs('perusahaan.talent-pool')) }}">
                <i class="fas fa-user-check w-4 text-center"></i><span>Talent Pool</span>
            </a>
            <a href="{{ route('perusahaan.evaluasi.index') }}" class="{{ $linkClass(request()->routeIs('perusahaan.evaluasi.*')) }}">
                <i class="fas fa-star-half-alt w-4 text-center"></i><span>Evaluasi Lulusan</span>
            </a>
            <a href="{{ route('perusahaan.jobfair.index') }}" class="{{ $linkClass(request()->routeIs('perusahaan.jobfair.*')) }}">
                <i class="fas fa-calendar-check w-4 text-center"></i><span>Job Fair &amp; Antrean</span>
            </a>
            <a href="{{ route('perusahaan.laporan.index') }}" class="{{ $linkClass(request()->routeIs('perusahaan.laporan.*')) }}">
                <i class="fas fa-chart-bar w-4 text-center"></i><span>Laporan Rekrutmen</span>
            </a>
            <a href="{{ route('perusahaan.akun.edit') }}" class="{{ $linkClass(request()->routeIs('perusahaan.akun.*')) }}">
                <i class="fas fa-user-lock w-4 text-center"></i><span>Akun &amp; Password Saya</span>
            </a>
            @if($teamRole === 'owner')
                <a href="{{ route('perusahaan.tim.index') }}" class="{{ $linkClass(request()->routeIs('perusahaan.tim.*')) }}">
                    <i class="fas fa-users w-4 text-center"></i><span>Tim Perekrut</span>
                </a>
            @endif
        </div>
    @endif

    <div class="pt-2 border-t border-slate-100">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium text-rose-600 hover:bg-rose-50">
                <i class="fas fa-sign-out-alt w-4 text-center"></i><span>Keluar</span>
            </button>
        </form>
    </div>
</div>
