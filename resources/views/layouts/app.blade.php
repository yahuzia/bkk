<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', config('school.short_name')) - {{ config('school.name') }}</title>
    <meta name="description" content="@yield('og_description', 'Layanan Bursa Kerja Khusus (BKK) '.config('school.name').': tracer study, lowongan kerja, kemitraan industri, dan job fair.')">
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', config('school.short_name')) - {{ config('school.name') }}">
    <meta property="og:description" content="@yield('og_description', 'Portal resmi BKK '.config('school.name').' untuk alumni, siswa, dan perusahaan mitra.')">
    <meta property="og:url" content="{{ url()->current() }}">
    @hasSection('og_image')<meta property="og:image" content="@yield('og_image')">@endif
    <meta name="twitter:card" content="summary_large_image">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
    @php $tabLogo = config('school.bkk_logo_path') ?: config('school.logo_path'); @endphp
    @if($tabLogo)
        <link rel="icon" href="{{ route('media.show', $tabLogo) }}">
        <link rel="shortcut icon" href="{{ route('media.show', $tabLogo) }}">
    @endif
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col antialiased">
    @php
        $inPortal = auth()->check() && !request()->routeIs('tracer.*', 'alumni.contact.*');
        $unreadPreview = auth()->check() ? auth()->user()->unreadNotifications()->latest()->limit(5)->get() : collect();
        $unreadCount = auth()->check()
            ? ($unreadPreview->count() < 5 ? $unreadPreview->count() : auth()->user()->unreadNotifications()->count())
            : 0;
    @endphp

    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                @if($inPortal)
                    <button type="button" id="sidebarToggle" class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100" aria-label="Buka menu">
                        <i class="fas fa-bars"></i>
                    </button>
                @endif
                <a href="{{ auth()->check() ? route('dashboard') : route('home') }}" class="flex items-center gap-3">
                    @php
                        $headerLogo = config('school.bkk_logo_path') ?: config('school.logo_path');
                    @endphp
                    @if($headerLogo)
                        <img src="{{ route('media.show', $headerLogo) }}" alt="Logo {{ config('school.short_name') }}" class="w-9 h-9 rounded-lg object-contain bg-white border border-slate-200 p-0.5 shrink-0">
                    @else
                        <div class="w-9 h-9 bg-brand-600 rounded-lg flex items-center justify-center text-white shrink-0">
                            <i class="fas fa-briefcase text-sm"></i>
                        </div>
                    @endif
                    <div class="leading-tight">
                        <div class="text-base font-bold text-slate-900 tracking-tight">{{ config('school.short_name') }}</div>
                        <div class="text-xs text-slate-500 hidden sm:block">{{ config('school.name') }}</div>
                    </div>
                </a>
            </div>

            @guest
                <nav class="hidden md:flex items-center gap-1 text-sm font-medium">
                    <a href="{{ route('home') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('home') ? 'bg-brand-50 text-brand-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">Beranda</a>
                    <a href="{{ route('lowongan.publik') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('lowongan.*') ? 'bg-brand-50 text-brand-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">Lowongan</a>
                    <a href="{{ route('jobfair.publik') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('jobfair.*') ? 'bg-brand-50 text-brand-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">Job Fair</a>
                    <a href="{{ route('berita.publik') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('berita.*') ? 'bg-brand-50 text-brand-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">Berita</a>
                    <a href="{{ route('galeri.publik') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('galeri.*') ? 'bg-brand-50 text-brand-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">Galeri</a>
                    <a href="{{ route('tentang') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('tentang') ? 'bg-brand-50 text-brand-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">Mitra</a>
                    <a href="{{ route('kontak') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('kontak') ? 'bg-brand-50 text-brand-600' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">Kontak</a>
                </nav>
            @else
                <div class="hidden md:flex items-center gap-2 text-xs">
                    <span class="badge badge-blue">
                        <i class="fas fa-user-shield mr-1"></i>
                        {{ auth()->user()->roles->pluck('display_name')->join(', ') ?: 'Pengguna' }}
                    </span>
                    <a href="{{ route('berita.publik') }}" class="px-2.5 py-1.5 rounded-lg font-medium {{ request()->routeIs('berita.*') ? 'bg-slate-100 text-slate-900' : 'text-slate-500 hover:text-slate-800 hover:bg-slate-100' }}">Berita</a>
                    <a href="{{ route('galeri.publik') }}" class="px-2.5 py-1.5 rounded-lg font-medium {{ request()->routeIs('galeri.*') ? 'bg-slate-100 text-slate-900' : 'text-slate-500 hover:text-slate-800 hover:bg-slate-100' }}">Galeri</a>
                </div>
            @endguest

            <div class="flex items-center gap-2">
                @auth
                    <div class="relative">
                        <button type="button" id="notifToggle" class="relative w-9 h-9 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100 flex items-center justify-center" aria-label="Notifikasi">
                            <i class="far fa-bell"></i>
                            @if($unreadCount > 0)
                                <span class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
                            @endif
                        </button>
                        <div id="notifPanel" class="hidden absolute right-0 mt-2 w-80 bg-white border border-slate-200 rounded-xl p-3 z-40">
                            <div class="flex items-center justify-between pb-2 mb-2 border-b border-slate-100">
                                <span class="text-xs font-bold uppercase tracking-wide text-slate-500">Notifikasi ({{ $unreadCount }})</span>
                                @if($unreadCount > 0)
                                    <form method="POST" action="{{ route('notifications.read-all') }}">
                                        @csrf
                                        <button type="submit" class="text-xs text-brand-600 hover:underline font-medium">Tandai dibaca</button>
                                    </form>
                                @endif
                            </div>
                            <div class="space-y-2 max-h-64 overflow-y-auto">
                                @forelse($unreadPreview as $n)
                                    <form method="POST" action="{{ route('notifications.read', $n->id) }}">
                                        @csrf
                                        <button type="submit" class="w-full text-left p-2 rounded-lg hover:bg-slate-50 border border-slate-100">
                                            <div class="text-xs font-semibold text-slate-900">{{ $n->data['title'] ?? 'Notifikasi' }}</div>
                                            <div class="text-xs text-slate-600 mt-0.5">{{ $n->data['message'] ?? '' }}</div>
                                        </button>
                                    </form>
                                @empty
                                    <div class="text-xs text-slate-500 py-4 text-center">Tidak ada notifikasi baru.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <a href="{{ route('dashboard') }}" class="hidden sm:inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-sm font-semibold">
                        <i class="fas fa-th-large text-xs text-brand-600"></i>
                        <span>Dashboard</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="hidden md:inline">
                        @csrf
                        <button type="submit" class="px-3 py-2 rounded-lg text-sm font-medium text-slate-600 hover:text-rose-600 hover:bg-rose-50">Keluar</button>
                    </form>
                @else
                    <a id="guestTicketNavPill" href="#" class="hidden items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-brand-600 text-white text-xs font-bold hover:bg-brand-700 shrink-0">
                        <i class="fas fa-ticket-alt"></i><span>Tiket Saya</span>
                    </a>
                    <a href="{{ route('login') }}" class="px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-100">Masuk</a>
                    <a href="{{ route('register.alumni') }}" class="btn-primary hidden sm:inline-flex">Daftar Siswa / Alumni</a>
                @endauth

                @if(!$inPortal)
                    <button type="button" id="mobileNavToggle" class="md:hidden inline-flex items-center justify-center w-9 h-9 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100" aria-label="Menu navigasi">
                        <i class="fas fa-bars"></i>
                    </button>
                @endif
            </div>
        </div>

        @if(!$inPortal)
            <div id="mobileNavDrawer" class="hidden md:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-1 text-sm">
                <a href="{{ route('home') }}" class="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-100 font-medium">Beranda</a>
                <a href="{{ route('lowongan.publik') }}" class="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-100 font-medium">Lowongan Kerja</a>
                <a href="{{ route('jobfair.publik') }}" class="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-100 font-medium">Job Fair</a>
                <a href="{{ route('berita.publik') }}" class="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-100 font-medium">Berita &amp; Agenda</a>
                <a href="{{ route('galeri.publik') }}" class="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-100 font-medium">Galeri</a>
                <a href="{{ route('tentang') }}" class="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-100 font-medium">Mitra &amp; Profil BKK</a>
                <a href="{{ route('kontak') }}" class="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-100 font-medium">Kontak</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="block px-3 py-2 rounded-lg bg-brand-50 text-brand-600 font-semibold">Buka Portal</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full text-left px-3 py-2 rounded-lg text-rose-600 hover:bg-rose-50 font-medium">Keluar</button>
                    </form>
                @else
                    <div class="pt-2 flex gap-2">
                        <a href="{{ route('register.alumni') }}" class="btn-primary flex-1 text-center">Daftar Siswa / Alumni</a>
                        <a href="{{ route('register.perusahaan') }}" class="btn-secondary flex-1 text-center">Mitra</a>
                    </div>
                @endauth
            </div>
        @endif
    </header>

    @if($inPortal)
        <div class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 flex gap-6 relative">
            <div id="sidebarBackdrop" class="hidden fixed inset-0 bg-slate-900/30 z-30 lg:hidden"></div>
            <aside id="portalSidebar" class="hidden lg:block fixed lg:static inset-y-0 left-0 z-40 w-64 shrink-0 bg-white lg:bg-transparent border-r lg:border-r-0 border-slate-200 p-4 lg:p-0 overflow-y-auto">
                @include('layouts.partials.sidebar')
            </aside>
            <main class="flex-1 min-w-0">
                @if(session('success'))
                    <div class="mb-5 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm flex items-start gap-2.5 no-print">
                        <i class="fas fa-check-circle mt-0.5 text-emerald-600"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif
                @if(session('error'))
                    <div class="mb-5 bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm flex items-start gap-2.5 no-print">
                        <i class="fas fa-exclamation-circle mt-0.5 text-rose-600"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    @else
        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-8">
            @guest
                @if(!request()->routeIs('jobfair.public.ticket*') && !request()->routeIs('login') && !request()->routeIs('register.*'))
                    <div id="guestTicketBanner" class="hidden mb-6 rounded-2xl border border-brand-300 bg-brand-50 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 no-print">
                        <div class="flex items-start gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center shrink-0">
                                <i class="fas fa-ticket-alt"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-slate-900">Tiket &amp; Antrean Job Fair Anda Masih Tersimpan</div>
                                <div class="text-xs text-slate-600 mt-0.5 truncate">
                                    <span id="guestTicketNama" class="font-semibold text-slate-800"></span>
                                    &bull; Kode: <span id="guestTicketToken" class="font-mono font-bold text-brand-700"></span>
                                    &bull; <span id="guestTicketEvent"></span>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a id="guestTicketLink" href="#" class="btn-primary text-xs py-2 px-3.5">
                                <span>Buka Kembali Tiket &amp; Antrean</span>
                                <i class="fas fa-arrow-right"></i>
                            </a>
                            <button type="button" id="guestTicketDismiss" title="Hapus pengingat tiket di HP ini (jika ganti peserta)" class="px-2.5 py-2 rounded-lg text-xs font-semibold text-slate-500 hover:text-rose-700 hover:bg-white border border-transparent hover:border-slate-200 cursor-pointer">
                                Peserta Lain
                            </button>
                        </div>
                    </div>
                @endif
            @endguest
            @if(session('success'))
                <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm flex items-start gap-2.5 no-print">
                    <i class="fas fa-check-circle mt-0.5 text-emerald-600"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if(session('error'))
                <div class="mb-6 bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm flex items-start gap-2.5 no-print">
                    <i class="fas fa-exclamation-circle mt-0.5 text-rose-600"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif
            @yield('content')
        </main>
    @endif

    <footer class="bg-white border-t border-slate-200 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-sm text-slate-600">
                <div>
                    <div class="font-bold text-slate-900 mb-1.5">{{ config('school.name') }}</div>
                    <p class="text-slate-500 leading-relaxed">{{ config('school.address') }}</p>
                    <p class="text-xs text-slate-400 mt-2">Tahun Ajaran {{ config('school.tahun_ajaran') }}</p>
                </div>
                <div>
                    <div class="font-semibold text-slate-900 mb-1.5">Layanan BKK</div>
                    <p>Email: {{ config('school.bkk_email') }}</p>
                    <p>Telp: {{ config('school.phone') }}</p>
                </div>
                <div>
                    <div class="font-semibold text-slate-900 mb-1.5">Informasi & Privasi</div>
                    <div class="flex flex-col gap-1">
                        <a href="{{ route('tentang') }}" class="hover:text-brand-600">Profil BKK & Mitra Industri</a>
                        <a href="{{ route('bantuan') }}" class="hover:text-brand-600">Pusat Bantuan / FAQ</a>
                        <a href="{{ route('kebijakan-privasi') }}" class="hover:text-brand-600">Kebijakan Privasi</a>
                        <a href="{{ route('syarat-ketentuan') }}" class="hover:text-brand-600">Syarat & Ketentuan</a>
                    </div>
                </div>
            </div>
            <div class="border-t border-slate-100 mt-6 pt-5 flex flex-col sm:flex-row justify-between items-center text-xs text-slate-400 gap-2">
                <span>&copy; {{ date('Y') }} {{ config('school.name') }}. Bursa Kerja Khusus Sekolah.</span>
                <span>Layanan Alumni, Tracer Study & Penyaluran Kerja</span>
            </div>
        </div>
    </footer>

    <script>
        (function () {
            const notifBtn = document.getElementById('notifToggle');
            const notifPanel = document.getElementById('notifPanel');
            if (notifBtn && notifPanel) {
                notifBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    notifPanel.classList.toggle('hidden');
                });
                document.addEventListener('click', () => notifPanel.classList.add('hidden'));
                notifPanel.addEventListener('click', (e) => e.stopPropagation());
            }

            const mobileBtn = document.getElementById('mobileNavToggle');
            const mobileDrawer = document.getElementById('mobileNavDrawer');
            if (mobileBtn && mobileDrawer) {
                mobileBtn.addEventListener('click', () => mobileDrawer.classList.toggle('hidden'));
            }

            const sideBtn = document.getElementById('sidebarToggle');
            const sidebar = document.getElementById('portalSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            if (sideBtn && sidebar && backdrop) {
                const close = () => {
                    sidebar.classList.add('hidden');
                    backdrop.classList.add('hidden');
                };
                sideBtn.addEventListener('click', () => {
                    sidebar.classList.remove('hidden');
                    backdrop.classList.remove('hidden');
                });
                backdrop.addEventListener('click', close);
            }

            // Client-side image resize & WebP compression before upload (UPL-01)
            document.addEventListener('change', async function (e) {
                const input = e.target;
                if (!input || input.tagName !== 'INPUT' || input.type !== 'file' || !input.files || !input.files[0]) return;
                const file = input.files[0];
                if (!/^image\/(jpeg|png|webp)$/i.test(file.type) || typeof DataTransfer === 'undefined') return;
                try {
                    const img = await new Promise((resolve, reject) => {
                        const image = new Image();
                        image.onload = () => resolve(image);
                        image.onerror = reject;
                        image.src = URL.createObjectURL(file);
                    });
                    const maxDim = 1400;
                    let w = img.naturalWidth, h = img.naturalHeight;
                    if (w > maxDim || h > maxDim) {
                        const scale = Math.min(maxDim / w, maxDim / h);
                        w = Math.round(w * scale);
                        h = Math.round(h * scale);
                    }
                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d');
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, w, h);
                    ctx.drawImage(img, 0, 0, w, h);
                    URL.revokeObjectURL(img.src);
                    const blob = await new Promise((res) => canvas.toBlob(res, 'image/webp', 0.82));
                    if (blob && blob.size > 0 && blob.size < file.size) {
                        const base = file.name.replace(/\.[^.]+$/, '');
                        const webpFile = new File([blob], base + '.webp', { type: 'image/webp' });
                        const dt = new DataTransfer();
                        dt.items.add(webpFile);
                        input.files = dt.files;
                    }
                } catch (_) {
                    // Fallback silently to original file if browser canvas fails
                }
            });

            // Global show/hide toggle icon on all password fields
            document.querySelectorAll('input[type="password"]').forEach((input) => {
                if (input.dataset.pwToggleInit || input.dataset.noToggle !== undefined) return;
                input.dataset.pwToggleInit = '1';

                const wrapper = document.createElement('div');
                const hasFixedWidth = /\bw-(?!full\b)\S+/.test(input.className);
                wrapper.className = hasFixedWidth ? 'relative inline-block' : 'relative w-full';

                input.parentNode.insertBefore(wrapper, input);
                wrapper.appendChild(input);
                input.style.paddingRight = '2.25rem';

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'absolute inset-y-0 right-0 flex items-center px-2.5 text-slate-400 hover:text-slate-700 focus:outline-none cursor-pointer';
                btn.setAttribute('aria-label', 'Tampilkan password');
                btn.setAttribute('aria-pressed', 'false');
                btn.title = 'Tampilkan / sembunyikan password';
                btn.innerHTML = '<i class="far fa-eye text-sm" aria-hidden="true"></i>';

                btn.addEventListener('click', () => {
                    const show = input.type === 'password';
                    input.type = show ? 'text' : 'password';
                    btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
                    btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                    btn.innerHTML = show
                        ? '<i class="far fa-eye-slash text-sm text-brand-600" aria-hidden="true"></i>'
                        : '<i class="far fa-eye text-sm" aria-hidden="true"></i>';
                    input.focus({ preventScroll: true });
                });

                wrapper.appendChild(btn);
            });

            // Automatic recovery banner for public Job Fair ticket holders (survives Back button & bfcache)
            const TICKET_KEY = 'bkk_public_jobfair_ticket';
            function syncGuestTicketReminder() {
                const pill = document.getElementById('guestTicketNavPill');
                const banner = document.getElementById('guestTicketBanner');
                if (!pill && !banner) return;
                let saved = null;
                try {
                    const raw = localStorage.getItem(TICKET_KEY);
                    if (raw) saved = JSON.parse(raw);
                } catch (_) {}

                const isValid = saved
                    && typeof saved.url === 'string'
                    && (saved.url.startsWith(window.location.origin) || saved.url.startsWith('/job-fair/tiket/'))
                    && (!saved.expiresAt || saved.expiresAt > Date.now());

                if (!isValid) {
                    if (saved) {
                        try { localStorage.removeItem(TICKET_KEY); } catch (_) {}
                    }
                    pill?.classList.add('hidden');
                    pill?.classList.remove('inline-flex');
                    banner?.classList.add('hidden');
                    return;
                }

                if (pill) {
                    pill.href = saved.url;
                    pill.classList.remove('hidden');
                    pill.classList.add('inline-flex');
                }
                if (banner) {
                    const namaEl = document.getElementById('guestTicketNama');
                    const tokenEl = document.getElementById('guestTicketToken');
                    const eventEl = document.getElementById('guestTicketEvent');
                    const linkEl = document.getElementById('guestTicketLink');
                    if (namaEl) namaEl.textContent = saved.nama || 'Peserta Umum';
                    if (tokenEl) tokenEl.textContent = saved.token || '-';
                    if (eventEl) eventEl.textContent = saved.event || 'Job Fair';
                    if (linkEl) linkEl.href = saved.url;
                    banner.classList.remove('hidden');
                }
            }

            document.getElementById('guestTicketDismiss')?.addEventListener('click', () => {
                try { localStorage.removeItem(TICKET_KEY); } catch (_) {}
                syncGuestTicketReminder();
            });
            syncGuestTicketReminder();
            window.addEventListener('pageshow', syncGuestTicketReminder);
        })();
    </script>
    @stack('scripts')
</body>
</html>
