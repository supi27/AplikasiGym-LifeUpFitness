<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Lifeup Fitness</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=4">
    <link rel="shortcut icon" type="image/png" href="{{ asset('favicon.png') }}?v=4">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-lifeup-fitness-192.png') }}?v=4">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#111111">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Lifeup Fitness">
    <script>
        (function () {
            try {
                const isFreshLogin = {{ session('fresh_login') ? 'true' : 'false' }};
                if (isFreshLogin) {
                    localStorage.setItem('lifeup_sidebar_collapsed', 'false');
                    document.documentElement.classList.remove('sidebar-collapsed');
                } else if (localStorage.getItem('lifeup_sidebar_collapsed') === 'true') {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $user = auth()->user();
    if ($user->isMember()) {
        $user->loadMissing('paket');
    }
    $role = $user->role;

    $selfCardPayload = [
        'username' => $user->username,
        'nama_lengkap' => $user->nama_lengkap,
        'role' => strtoupper($user->role),
        'jenis_kelamin' => $user->jenis_kelamin_label,
        'no_hp' => $user->no_hp,
        'foto' => $user->foto_profil_url,
        'info_1' => $user->isMember()
            ? 'Paket: '.($user->paket?->nama_paket ?? '-')
            : ($user->isTrainer()
                ? 'Spesialisasi: '.($user->spesialisasi ?: 'Personal Trainer')
                : 'Jabatan: Administrator Resmi'),
        'info_2' => $user->isMember()
            ? 'Berlaku s.d.: '.$user->tanggal_berakhir->translatedFormat('d M Y').' ('.ucfirst($user->status).')'
            : ($user->isTrainer()
                ? 'Tarif Sesi: Rp '.number_format((float) $user->tarif_sesi, 0, ',', '.')
                : 'Status: Aktif'),
        'print_url' => route('kartu-identitas.saya'),
    ];

    $navItems = match ($role) {
        'admin' => [
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => 'home'],
            ['label' => 'Kelola Pemberitahuan', 'route' => 'admin.pengumuman.index', 'icon' => 'bell'],
            ['label' => 'Kategori Paket', 'route' => 'admin.paket.index', 'icon' => 'tag'],
            ['label' => 'Data Member', 'route' => 'admin.member.index', 'icon' => 'users'],
            ['label' => 'Data Trainer', 'route' => 'admin.trainer.index', 'icon' => 'dumbbell'],
            ['label' => 'Jadwal Kelas', 'route' => 'admin.jadwal.index', 'icon' => 'calendar'],
            ['label' => 'Forum Kelas', 'route' => 'forum.kelas.index', 'icon' => 'chat'],
            ['label' => 'Laporan Transaksi', 'route' => 'admin.laporan.index', 'icon' => 'chart'],
            ['label' => 'Kritik & Saran', 'route' => 'admin.aspirasi.index', 'icon' => 'chat'],
            ['label' => 'Kelola Admin', 'route' => 'admin.kelola-admin.index', 'icon' => 'shield'],
            ['label' => 'Tentang Kami', 'route' => 'admin.tentang-kami.index', 'icon' => 'info'],
        ],
        'trainer' => [
            ['label' => 'Dashboard', 'route' => 'trainer.dashboard', 'icon' => 'home'],
            ['label' => 'Pemberitahuan', 'route' => 'trainer.pemberitahuan.index', 'icon' => 'bell'],
            ['label' => 'Pengajuan Member', 'route' => 'trainer.pengajuan.index', 'icon' => 'inbox'],
            ['label' => 'Chat Konsultasi PT', 'route' => 'chat.trainer.index', 'icon' => 'chat'],
            ['label' => 'Jadwal Mengajar', 'route' => 'trainer.jadwal.index', 'icon' => 'calendar'],
            ['label' => 'Forum Kelas', 'route' => 'forum.kelas.index', 'icon' => 'chat'],
            ['label' => 'Daftar Member', 'route' => 'trainer.member.index', 'icon' => 'users'],
            ['label' => 'Kalkulator TDEE Pro', 'route' => 'trainer.tdee.index', 'icon' => 'flame'],
            ['label' => 'Kritik & Saran', 'route' => 'trainer.aspirasi.index', 'icon' => 'chat'],
            ['label' => 'Tentang Kami', 'route' => 'trainer.tentang-kami.index', 'icon' => 'info'],
        ],
        'member' => [
            ['label' => 'Dashboard', 'route' => 'member.dashboard', 'icon' => 'home'],
            ['label' => 'Pemberitahuan', 'route' => 'member.pemberitahuan.index', 'icon' => 'bell'],
            ['label' => 'Paket Gym', 'route' => 'member.paket.index', 'icon' => 'tag'],
            ['label' => 'Pemesanan Trainer', 'route' => 'member.trainer.index', 'icon' => 'dumbbell'],
            ['label' => 'Chat Konsultasi PT', 'route' => 'chat.trainer.index', 'icon' => 'chat'],
            ['label' => 'Riwayat Transaksi', 'route' => 'member.riwayat.index', 'icon' => 'receipt'],
            ['label' => 'Jadwal Kelas', 'route' => 'member.jadwal.index', 'icon' => 'calendar'],
            ['label' => 'Forum Kelas', 'route' => 'forum.kelas.index', 'icon' => 'chat'],
            ['label' => 'Workout & Progres', 'route' => 'member.workout.index', 'icon' => 'chart'],
            ['label' => 'Kalkulator TDEE Pro', 'route' => 'member.tdee.index', 'icon' => 'flame'],
            ['label' => 'Kritik & Saran', 'route' => 'member.aspirasi.index', 'icon' => 'chat'],
            ['label' => 'Tentang Kami', 'route' => 'member.tentang-kami.index', 'icon' => 'info'],
        ],
    };
@endphp
<body class="sketch-bg text-[#111111]"
      x-data="dashboardShell({
          role: '{{ $role }}',
          realtimeUrl: '{{ route('realtime.status') }}',
          markReadUrl: '{{ route('realtime.notifications.read') }}',
          logoutUrl: '{{ route('logout') }}',
          openProfileOnLoad: {{ session('open_profile_modal') ? 'true' : 'false' }},
          showAutoLogoutOnLoad: {{ session('show_auto_logout_notice') ? 'true' : 'false' }},
          gymSchedule: {{ Js::from(\App\Models\TentangKami::operatingSchedule()) }},
          csrf: '{{ csrf_token() }}'
      })"
      x-init="init()">

    {{-- TOP PAGE TRANSITION PROGRESS BAR --}}
    <div id="page-progress-bar" class="page-progress-bar" aria-hidden="true"></div>

    {{-- FIXED TOP HEADER --}}
    <header class="vt-topbar fixed top-0 left-0 right-0 z-50 h-16 bg-[#111111] text-[#FFC400] border-b-[3px] border-[#FFC400] px-3 sm:px-5 flex items-center justify-between gap-2 shadow-md">
        {{-- Kiri: Toggle Sidebar + Logo + Nama Gym --}}
        <div class="flex items-center gap-2 sm:gap-3 min-w-0">
            {{-- Desktop Sidebar Collapse Button (Animated Icon) --}}
            <button type="button"
                    @click="toggleSidebar()"
                    class="hidden lg:inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[#FFC400] text-[#111111] border-2 border-[#111111] hover:bg-[#FFD43B] active:scale-90 transition-all duration-200 cursor-pointer shrink-0 group"
                    :title="sidebarCollapsed ? 'Buka Sidebar' : 'Tutup Sidebar'">
                <svg class="w-5 h-5 transition-transform duration-300 ease-out"
                     :class="sidebarCollapsed ? 'rotate-180 scale-110' : 'rotate-0'"
                     fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16" class="transition-all duration-200"/>
                    <path stroke-linecap="round" stroke-linejoin="round" :d="sidebarCollapsed ? 'M9 12h11m-4-4l4 4-4 4' : 'M4 12h16M4 18h10'"/>
                </svg>
            </button>

            {{-- Mobile Dropdown Menu Button (Animated Icon) --}}
            <button type="button"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                    class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[#FFC400] text-[#111111] border-2 border-[#111111] active:scale-90 transition-all duration-200 cursor-pointer shrink-0"
                    title="Menu Navigasi">
                <svg class="w-5 h-5 transition-transform duration-200"
                     :class="mobileMenuOpen ? 'rotate-90' : 'rotate-0'"
                     fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path x-show="!mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    <path x-show="mobileMenuOpen" x-cloak stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>

            {{-- Brand Logo & Name --}}
            <a href="{{ $user->dashboard_route }}" class="flex items-center gap-2 sm:gap-2.5 group min-w-0">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-2xl bg-[#FFFBF0] border-2 border-[#FF7A00] overflow-hidden flex items-center justify-center shadow-[2px_2px_0px_#FF7A00] group-hover:scale-105 transition shrink-0">
                    <img src="{{ asset('images/logo-lifeup-fitness.png') }}" alt="Lifeup Fitness" class="w-full h-full object-cover rounded-xl">
                </div>
                <div class="leading-none min-w-0">
                    <span class="font-display font-bold text-base sm:text-xl tracking-tight text-[#FFC400] block whitespace-nowrap truncate">Lifeup Fitness</span>
                    <span class="text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-white/80 block mt-0.5 whitespace-nowrap">{{ ucfirst($role) }} Panel</span>
                </div>
            </a>
        </div>

        {{-- Kanan: Kartu ID Saya (sm+), Notifikasi Realtime, Profile & Logout (sm+) --}}
        <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
            {{-- Tombol Lihat & Cetak Kartu Identitas Sendiri (Desktop/Tablet; di Mobile ada di Dropdown Menu) --}}
            <button type="button"
                    @click="$dispatch('open-id-card', {{ Js::from($selfCardPayload) }})"
                    class="hidden sm:inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-2 rounded-xl bg-[#222222] hover:bg-[#333333] border-2 border-[#FFC400] text-[#FFC400] font-bold text-xs transition cursor-pointer shrink-0"
                    title="Lihat & Cetak Kartu Identitas Saya">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/>
                </svg>
                <span class="hidden md:inline">Kartu ID</span>
            </button>

            {{-- Realtime Notification Bell --}}
            <div class="relative shrink-0" @click.away="notifOpen = false">
                <button type="button"
                        @click="notifOpen = !notifOpen"
                        class="relative w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-[#222222] hover:bg-[#333333] border-2 border-[#FFC400] flex items-center justify-center text-[#FFC400] transition cursor-pointer"
                        title="Notifikasi Realtime">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    <span x-show="unreadCount > 0"
                          x-cloak
                          x-text="unreadCount > 9 ? '9+' : unreadCount"
                          class="absolute -top-1.5 -right-1.5 min-w-[20px] h-5 px-1 rounded-full bg-[#FF7A00] text-[#111111] text-[11px] font-extrabold border-2 border-[#111111] flex items-center justify-center"></span>
                </button>

                <div x-show="notifOpen"
                     x-cloak
                     x-transition
                     data-lenis-prevent
                     class="fixed sm:absolute right-3 sm:right-0 left-3 sm:left-auto top-[70px] sm:top-auto sm:mt-2 sm:w-80 bg-white text-[#111111] border-[2.5px] border-[#111111] rounded-2xl shadow-[6px_6px_0px_#FF7A00] overflow-hidden z-50">
                    <div class="bg-[#FFC400] px-4 py-2.5 border-b-2 border-[#111111] flex items-center justify-between">
                        <span class="font-display font-bold text-sm">Notifikasi Realtime</span>
                        <button type="button" @click="markAllRead()" class="sketch-btn sketch-btn-white px-2.5 py-1 text-[11px]">Tandai dibaca</button>
                    </div>
                    <div class="max-h-72 overflow-y-auto divide-y divide-gray-200">
                        <template x-if="notifications.length === 0">
                            <p class="p-4 text-sm text-gray-600 text-center">Belum ada notifikasi baru.</p>
                        </template>
                        <template x-for="item in notifications" :key="item.id">
                            <a :href="item.url || '#'" class="block p-3 hover:bg-[#FFF8E1] transition">
                                <p class="font-bold text-sm text-[#111111]" x-text="item.judul"></p>
                                <p class="text-xs text-gray-700 mt-0.5" x-text="item.pesan"></p>
                                <span class="text-[10px] font-semibold text-[#C25400] mt-1 block" x-text="item.created_at"></span>
                            </a>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Profile Button (bulat rapi di mobile, pill lengkap di sm+) --}}
            <button type="button"
                    @click="profileModalOpen = true"
                    class="flex items-center justify-center gap-2 w-9 h-9 sm:w-auto sm:h-auto sm:px-2.5 sm:py-1.5 rounded-xl bg-[#222222] hover:bg-[#333333] border-2 border-[#FFC400] transition cursor-pointer shrink-0"
                    title="Edit Profil">
                @if ($user->foto_profil_url)
                    <img src="{{ $user->foto_profil_url }}" alt="{{ $user->nama_lengkap }}" class="w-7 h-7 sm:w-8 sm:h-8 rounded-full object-cover border-2 border-[#FFC400] shrink-0">
                @else
                    <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-[#FFC400] text-[#111111] font-display font-bold text-xs sm:text-sm flex items-center justify-center border-2 border-[#111111] shrink-0">
                        {{ strtoupper(substr($user->nama_lengkap, 0, 1)) }}
                    </div>
                @endif
                <div class="hidden sm:block text-left leading-tight">
                    <span class="text-xs font-bold text-white block max-w-[130px] truncate">{{ $user->nama_lengkap }}</span>
                    <span class="text-[11px] font-bold text-[#FFC400] block">{{ $user->username }}</span>
                </div>
            </button>

            {{-- Logout Button (Desktop/Tablet; di Mobile ada di Dropdown Menu) --}}
            <button type="button"
                    @click="logoutModalOpen = true"
                    class="group hidden sm:inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#FF7A00] hover:bg-[#FF8C1A] text-[#111111] font-bold text-xs sm:text-sm border-2 border-[#111111] shadow-[2px_2px_0px_#FFC400] hover:-translate-y-0.5 hover:shadow-[4px_4px_0px_#FFC400] active:translate-y-0 active:scale-95 transition-all duration-200 cursor-pointer shrink-0"
                    title="Keluar">
                <svg class="w-4 h-4 shrink-0 transition-transform duration-200 ease-out group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                <span class="hidden md:inline">Logout</span>
            </button>
        </div>
    </header>

    {{-- MOBILE DROPDOWN BACKDROP --}}
    <div x-show="mobileMenuOpen"
         x-cloak
         x-transition.opacity
         @click="mobileMenuOpen = false"
         class="lg:hidden fixed inset-0 top-16 z-35 bg-black/50 backdrop-blur-[1px]"></div>

    {{-- MOBILE DROPDOWN NAVIGATION MENU (SIDEBAR SEBAGAI DROPDOWN + AKSI CEPAT AKUN) --}}
    <div x-show="mobileMenuOpen"
         x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         data-lenis-prevent
         class="mobile-nav-drawer lg:hidden fixed top-16 left-0 right-0 z-40 bg-[#FFC400] border-b-[3px] border-[#111111] shadow-[0_8px_0px_#111111] p-3.5 pb-8 max-h-[calc(100dvh-4rem)] overflow-y-auto overscroll-contain touch-pan-y">
        {{-- Ringkasan Akun & Aksi Cepat Mobile (Kartu ID, Profil, Logout) --}}
        <div class="mobile-profile-box mb-3 p-3 rounded-xl bg-[#111111] text-white border-2 border-[#111111] flex flex-col gap-2.5">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                    @if ($user->foto_profil_url)
                        <img src="{{ $user->foto_profil_url }}" alt="{{ $user->nama_lengkap }}" class="w-9 h-9 rounded-full object-cover border-2 border-[#FFC400] shrink-0">
                    @else
                        <div class="w-9 h-9 rounded-full bg-[#FFC400] text-[#111111] font-display font-bold text-sm flex items-center justify-center border-2 border-[#111111] shrink-0">
                            {{ strtoupper(substr($user->nama_lengkap, 0, 1)) }}
                        </div>
                    @endif
                    <div class="min-w-0 leading-tight">
                        <p class="font-bold text-sm text-white truncate">{{ $user->nama_lengkap }}</p>
                        <p class="text-[11px] font-bold text-[#FFC400]">{{ $user->username }} • {{ ucfirst($role) }}</p>
                    </div>
                </div>
                <button type="button"
                        @click="mobileMenuOpen = false; profileModalOpen = true"
                        class="px-2.5 py-1.5 rounded-lg bg-[#222222] border border-[#FFC400] text-[#FFC400] font-bold text-[11px] shrink-0 cursor-pointer">
                    Profil
                </button>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <button type="button"
                        @click="mobileMenuOpen = false; $dispatch('open-id-card', {{ Js::from($selfCardPayload) }})"
                        class="flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg bg-[#FFC400] text-[#111111] font-bold text-xs border-2 border-[#FFC400] active:scale-95 transition cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/>
                    </svg>
                    <span>Kartu ID</span>
                </button>
                <button type="button"
                        @click="mobileMenuOpen = false; logoutModalOpen = true"
                        class="group flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg bg-[#FF7A00] hover:bg-[#FF8C1A] text-[#111111] font-bold text-xs border-2 border-[#FF7A00] active:scale-95 transition-all duration-200 cursor-pointer">
                    <svg class="w-4 h-4 shrink-0 transition-transform duration-200 group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    <span>Logout</span>
                </button>
            </div>
        </div>

        <nav class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
            @foreach ($navItems as $item)
                @php
                    $active = request()->routeIs($item['route']);
                    $badgeExpr = match ($item['route']) {
                        'trainer.pemberitahuan.index', 'member.pemberitahuan.index' => 'unreadCount',
                        'trainer.pengajuan.index' => 'pendingPengajuanCount',
                        'member.trainer.index' => 'menungguBayarSesi',
                        'chat.trainer.index' => 'unreadChatPtCount',
                        'admin.aspirasi.index' => '(aspirasiBaruCount + unreadAspirasiChatCount)',
                        'trainer.aspirasi.index', 'member.aspirasi.index' => 'unreadAspirasiChatCount',
                        default => null,
                    };
                @endphp
                <a href="{{ route($item['route']) }}"
                   @click="mobileMenuOpen = false"
                   class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl font-bold text-sm border-2 transition {{ $active ? 'bg-[#111111] text-[#FFC400] border-[#111111]' : 'bg-white/85 text-[#111111] border-[#111111] hover:bg-white' }}">
                    <span class="flex items-center gap-3 min-w-0">
                        @include('components.nav-icon', ['icon' => $item['icon']])
                        <span class="truncate">{{ $item['label'] }}</span>
                    </span>
                    @if ($badgeExpr)
                        <span x-show="{{ $badgeExpr }} > 0"
                              x-cloak
                              x-text="{{ $badgeExpr }} > 9 ? '9+' : {{ $badgeExpr }}"
                              class="min-w-[22px] h-5 px-1.5 rounded-full bg-[#FF7A00] text-[#111111] text-[11px] font-extrabold border-2 border-[#111111] flex items-center justify-center animate-pulse shrink-0"></span>
                    @endif
                </a>
            @endforeach
        </nav>

        @if (in_array($role, ['trainer', 'member'], true))
            <div x-show="showAutoLogoutNotice" x-cloak x-transition
                 class="mt-3 p-2.5 rounded-xl bg-[#111111] text-[#FFC400] border-2 border-[#111111] text-xs">
                <p class="font-bold flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-[#FF7A00] animate-pulse"></span>
                    Auto-Logout Aktif (10 menit tanpa aktivitas)
                </p>
            </div>
        @endif
    </div>

    {{-- DESKTOP COLLAPSIBLE SIDEBAR (WIDTH DIKONTROL OLEH CSS html.sidebar-collapsed) --}}
    <aside id="desktop-sidebar"
           data-lenis-prevent
           class="vt-sidebar no-scrollbar hidden lg:flex flex-col fixed top-16 bottom-11 left-0 z-30 bg-[#FFC400] border-r-[3px] border-[#111111] overflow-y-auto overflow-x-hidden overscroll-contain">
        <nav class="p-3 space-y-1.5 flex-1">
            @foreach ($navItems as $item)
                @php
                    $active = request()->routeIs($item['route']);
                    $badgeExpr = match ($item['route']) {
                        'trainer.pemberitahuan.index', 'member.pemberitahuan.index' => 'unreadCount',
                        'trainer.pengajuan.index' => 'pendingPengajuanCount',
                        'member.trainer.index' => 'menungguBayarSesi',
                        'chat.trainer.index' => 'unreadChatPtCount',
                        'admin.aspirasi.index' => '(aspirasiBaruCount + unreadAspirasiChatCount)',
                        'trainer.aspirasi.index', 'member.aspirasi.index' => 'unreadAspirasiChatCount',
                        default => null,
                    };
                @endphp
                <a href="{{ route($item['route']) }}"
                   title="{{ $item['label'] }}"
                   class="sidebar-link group relative flex items-center gap-3 py-2.5 rounded-xl font-bold text-sm border-2 {{ $active ? 'text-[#FFC400] border-transparent' : 'bg-transparent text-[#111111] border-transparent hover:bg-white/95 hover:border-[#111111] hover:shadow-[3px_3px_0px_#111111]' }}">
                    @if ($active)
                        <span aria-hidden="true" class="sidebar-active-pill absolute inset-0 rounded-xl bg-[#111111] border-2 border-[#111111] shadow-[3px_3px_0px_#FF7A00] pointer-events-none"></span>
                    @endif
                    <span class="relative z-10 shrink-0 transition-transform duration-200 ease-out group-hover:scale-115 group-hover:-rotate-6">
                        @include('components.nav-icon', ['icon' => $item['icon']])
                        @if ($badgeExpr)
                            <span x-show="{{ $badgeExpr }} > 0"
                                  x-cloak
                                  class="sidebar-badge-dot absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-[#FF7A00] border border-[#111111] animate-ping"></span>
                        @endif
                    </span>
                    <span class="sidebar-label relative z-10 truncate flex-1">{{ $item['label'] }}</span>
                    @if ($badgeExpr)
                        <span x-show="{{ $badgeExpr }} > 0"
                              x-cloak
                              x-text="{{ $badgeExpr }} > 9 ? '9+' : {{ $badgeExpr }}"
                              class="sidebar-badge-full relative z-10 min-w-[22px] h-5 px-1.5 rounded-full bg-[#FF7A00] text-[#111111] text-[11px] font-extrabold border-2 border-[#111111] flex items-center justify-center"></span>
                    @endif
                </a>
            @endforeach
        </nav>
        <script>
            (function () {
                const sb = document.getElementById('desktop-sidebar');
                if (!sb) return;
                try {
                    const saved = sessionStorage.getItem('lifeup_sidebar_scroll');
                    if (saved) sb.scrollTop = parseInt(saved, 10) || 0;
                    sb.addEventListener('scroll', () => {
                        sessionStorage.setItem('lifeup_sidebar_scroll', String(sb.scrollTop));
                    }, { passive: true });
                } catch (e) {}
            })();
        </script>

        @if (in_array($role, ['trainer', 'member'], true))
            <div x-show="!sidebarCollapsed && showAutoLogoutNotice" x-cloak x-transition
                 class="p-3 m-3 rounded-xl bg-[#111111] text-[#FFC400] border-2 border-[#111111] text-xs">
                <p class="font-bold flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-[#FF7A00] animate-pulse"></span>
                    Auto-Logout Aktif
                </p>
                <p class="text-white/80 mt-1">Keluar otomatis jika 10 menit tanpa aktivitas.</p>
            </div>
        @endif
    </aside>

    {{-- WRAPPER UTAMA KANAN (MARGIN DIKONTROL OLEH CSS html.sidebar-collapsed) --}}
    <div class="vt-stage pt-16 pb-16 min-h-screen flex flex-col">

        {{-- PAGE HEADER CONTAINER (STICKY DI DESKTOP LG+, FLOW NATURAL DI MOBILE — MUSTAHIL MENIMPA KONTEN) --}}
        <div class="page-header-strip relative lg:sticky lg:top-16 z-20 bg-[#FFFBF0]/95 backdrop-blur-xs border-b-2 border-[#111111]/10 px-3.5 sm:px-6 lg:px-10 py-3 sm:py-3.5">
            <div class="max-w-7xl mx-auto">
                <div class="page-transition-header bg-white border-[2.5px] border-[#111111] rounded-2xl shadow-[4px_4px_0px_#111111] px-4 sm:px-5 py-3 sm:py-3.5 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-3">
                    <div class="min-w-0 flex flex-col sm:flex-row sm:items-center sm:justify-between xl:block gap-2 flex-1">
                        <div class="min-w-0">
                            <h1 class="font-display font-bold text-lg sm:text-2xl text-[#111111] leading-snug">
                                @yield('page-title', View::getSection('title', 'Dashboard'))
                            </h1>
                            @hasSection('page-subtitle')
                                <p class="text-xs sm:text-sm font-medium text-gray-700 mt-0.5 leading-snug">@yield('page-subtitle')</p>
                            @endif
                        </div>
                        {{-- Jam Realtime Mobile/Tablet/Laptop (< xl) --}}
                        <div class="xl:hidden inline-flex items-center gap-1.5 self-start sm:self-center px-2.5 py-1 rounded-xl bg-[#FFC400] text-[#111111] border-2 border-[#111111] shadow-[2px_2px_0px_#111111] select-none shrink-0"
                             :title="gymStatusTooltip">
                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md border border-[#111111] text-[10px] font-extrabold uppercase tracking-wide"
                                  :class="gymStatus === 'buka' ? 'bg-emerald-400 text-[#111111]' : (gymStatus === 'istirahat' ? 'bg-amber-300 text-[#111111]' : 'bg-red-500 text-white')">
                                <span class="w-1.5 h-1.5 rounded-full" :class="gymStatus === 'tutup' ? 'bg-white' : 'bg-[#111111] animate-pulse'"></span>
                                <span x-text="gymStatusShort"></span>
                            </span>
                            <svg class="w-3.5 h-3.5 shrink-0 text-[#111111]" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span class="text-[11px] font-extrabold whitespace-nowrap sm:hidden" x-text="clockDateShort"></span>
                            <span class="text-xs font-extrabold whitespace-nowrap hidden sm:inline" x-text="clockDateFull"></span>
                            <span class="px-1.5 py-0.5 rounded-md bg-[#111111] text-[#FFC400] font-display font-bold text-[11px] tabular-nums tracking-wider" x-text="clockTime">--:--:--</span>
                        </div>
                    </div>

                    @hasSection('page-actions')
                        <div class="flex flex-wrap items-center gap-2 pt-2 xl:pt-0 border-t border-gray-200 xl:border-t-0 shrink-0">
                            @yield('page-actions')
                            {{-- Jam & Tanggal Realtime Desktop Lebar (xl+) --}}
                            <div class="hidden xl:inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-[#FFC400] text-[#111111] border-2 border-[#111111] shadow-[2px_2px_0px_#111111] select-none"
                                 :title="gymStatusTooltip">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border border-[#111111] text-[10px] font-extrabold uppercase tracking-wide"
                                      :class="gymStatus === 'buka' ? 'bg-emerald-400 text-[#111111]' : (gymStatus === 'istirahat' ? 'bg-amber-300 text-[#111111]' : 'bg-red-500 text-white')">
                                    <span class="w-1.5 h-1.5 rounded-full" :class="gymStatus === 'tutup' ? 'bg-white' : 'bg-[#111111] animate-pulse'"></span>
                                    <span x-text="gymStatusLabel"></span>
                                </span>
                                <svg class="w-4 h-4 shrink-0 text-[#111111]" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span class="text-xs font-extrabold whitespace-nowrap" x-text="clockDateFull"></span>
                                <span class="px-2 py-0.5 rounded-md bg-[#111111] text-[#FFC400] font-display font-bold text-xs tabular-nums tracking-wider" x-text="clockTime">--:--:--</span>
                            </div>
                        </div>
                    @else
                        {{-- Jam & Tanggal Realtime Desktop Lebar (xl+, halaman tanpa tombol aksi) --}}
                        <div class="hidden xl:inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-[#FFC400] text-[#111111] border-2 border-[#111111] shadow-[2px_2px_0px_#111111] select-none shrink-0"
                             :title="gymStatusTooltip">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border border-[#111111] text-[10px] font-extrabold uppercase tracking-wide"
                                  :class="gymStatus === 'buka' ? 'bg-emerald-400 text-[#111111]' : (gymStatus === 'istirahat' ? 'bg-amber-300 text-[#111111]' : 'bg-red-500 text-white')">
                                <span class="w-1.5 h-1.5 rounded-full" :class="gymStatus === 'tutup' ? 'bg-white' : 'bg-[#111111] animate-pulse'"></span>
                                <span x-text="gymStatusLabel"></span>
                            </span>
                            <svg class="w-4 h-4 shrink-0 text-[#111111]" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span class="text-xs font-extrabold whitespace-nowrap" x-text="clockDateFull"></span>
                            <span class="px-2 py-0.5 rounded-md bg-[#111111] text-[#FFC400] font-display font-bold text-xs tabular-nums tracking-wider" x-text="clockTime">--:--:--</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- MAIN CONTENT AREA (GAP PASTI SEIMBANG DI BAWAH PAGE HEADER, TIDAK PERNAH TERTUTUP) --}}
        <main class="page-transition-body flex-1 pt-5 pb-6 px-3.5 sm:px-6 lg:px-10">
        <div class="max-w-7xl mx-auto">
            {{-- MODAL POP-UP ALERT (Berhasil / Error / Peringatan / Info / Validasi — Admin, Trainer & Member) --}}
            @php
                $popupType = null;
                $popupTitle = '';
                $popupMessages = [];
                if (session('success')) {
                    $popupType = 'success';
                    $popupTitle = 'Berhasil!';
                    $popupMessages = [session('success')];
                } elseif (session('error')) {
                    $popupType = 'error';
                    $popupTitle = 'Terjadi Kesalahan';
                    $popupMessages = [session('error')];
                } elseif (session('warning')) {
                    $popupType = 'warning';
                    $popupTitle = 'Peringatan';
                    $popupMessages = [session('warning')];
                } elseif (session('info')) {
                    $popupType = 'info';
                    $popupTitle = 'Informasi';
                    $popupMessages = [session('info')];
                } elseif ($errors->any()) {
                    $popupType = 'error';
                    $popupTitle = 'Periksa Kembali Data Anda';
                    $popupMessages = $errors->all();
                }
            @endphp

            @if ($popupType)
                <div x-data="{ open: true }"
                     x-show="open"
                     x-transition.opacity.duration.150ms
                     @keydown.escape.window="open = false"
                     data-lenis-prevent
                     class="fixed inset-0 z-[70] flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
                    <div class="sketch-modal w-full max-w-md overflow-hidden" @click.away="open = false">
                        <div class="px-5 py-3.5 border-b-[2.5px] border-[#111111] flex items-center justify-between gap-3 {{ $popupType === 'error' ? 'bg-[#FF7A00] text-[#111111]' : 'bg-[#FFC400] text-[#111111]' }}">
                            <div class="flex items-center gap-2 min-w-0">
                                @if ($popupType === 'success')
                                    <span class="w-7 h-7 rounded-full bg-[#111111] text-[#FFC400] flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    </span>
                                @else
                                    <span class="w-7 h-7 rounded-full bg-[#111111] text-[#FFC400] flex items-center justify-center font-display font-bold text-sm shrink-0">!</span>
                                @endif
                                <h3 class="font-display font-bold text-base truncate">{{ $popupTitle }}</h3>
                            </div>
                            <button type="button"
                                    @click="open = false"
                                    title="Tutup pop-up"
                                    class="w-8 h-8 rounded-xl bg-white/80 hover:bg-[#111111] hover:text-[#FFC400] text-[#111111] border-2 border-[#111111] flex items-center justify-center transition shrink-0 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <div class="p-6 text-center space-y-4">
                            @if (count($popupMessages) === 1)
                                <p class="text-sm font-bold text-[#111111] leading-relaxed">{{ $popupMessages[0] }}</p>
                            @else
                                <ul class="text-left list-disc list-inside space-y-1.5 text-sm font-bold text-[#C25400]">
                                    @foreach ($popupMessages as $msg)
                                        <li>{{ $msg }}</li>
                                    @endforeach
                                </ul>
                            @endif

                            <div class="pt-1">
                                <button type="button"
                                        @click="open = false"
                                        class="sketch-btn {{ $popupType === 'error' ? 'sketch-btn-orange' : 'sketch-btn-yellow' }} px-6 py-2 text-sm">
                                    Oke, Mengerti
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- MODAL POP-UP PERINGATAN SESI HAMPIR BERAKHIR (30 detik sebelum auto-logout) --}}
            <div x-show="inactivityWarning"
                 x-cloak
                 x-transition.opacity.duration.150ms
                 @keydown.escape.window="inactivityWarning && resetInactivity()"
                 data-lenis-prevent
                 class="fixed inset-0 z-[75] flex items-center justify-center bg-black/65 backdrop-blur-xs p-4">
                <div class="sketch-modal w-full max-w-sm overflow-hidden">
                    <div class="bg-[#FF7A00] px-5 py-3.5 border-b-[2.5px] border-[#111111] flex items-center justify-between gap-2">
                        <h3 class="font-display font-bold text-base text-[#111111]">Sesi Hampir Berakhir!</h3>
                        <button type="button"
                                @click="resetInactivity()"
                                title="Tutup & lanjutkan sesi"
                                class="w-8 h-8 rounded-xl bg-white/85 hover:bg-[#111111] hover:text-[#FFC400] text-[#111111] border-2 border-[#111111] flex items-center justify-center transition shrink-0 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <div class="p-6 text-center space-y-4">
                        <p class="text-sm font-semibold text-[#111111]">
                            Tidak ada aktivitas terdeteksi. Anda akan logout otomatis dalam
                            <span class="font-display font-extrabold text-lg text-[#C25400]" x-text="inactivityCountdown"></span> detik.
                        </p>
                        <button type="button" @click="resetInactivity()" class="sketch-btn sketch-btn-yellow px-5 py-2 text-sm">
                            Saya Masih Aktif
                        </button>
                    </div>
                </div>
            </div>

            {{-- MODAL POP-UP KONFIRMASI & ALERT GLOBAL (PENGGANTI BROWSER confirm() / alert()) --}}
            <div x-show="confirmModal.open"
                 x-cloak
                 x-transition.opacity.duration.150ms
                 @keydown.escape.window="closeConfirmModal()"
                 data-lenis-prevent
                 class="fixed inset-0 z-[80] flex items-center justify-center bg-black/65 backdrop-blur-xs p-4">
                <div class="sketch-modal w-full max-w-md overflow-hidden" @click.away="closeConfirmModal()">
                    <div class="px-5 py-3.5 border-b-[2.5px] border-[#111111] flex items-center justify-between gap-3"
                         :class="confirmModal.mode === 'alert' ? 'bg-[#FF7A00] text-[#111111]' : 'bg-[#FFC400] text-[#111111]'">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-7 h-7 rounded-full bg-[#111111] text-[#FFC400] flex items-center justify-center font-display font-bold text-sm shrink-0">!</span>
                            <h3 class="font-display font-bold text-base truncate" x-text="confirmModal.title"></h3>
                        </div>
                        <button type="button"
                                @click="closeConfirmModal()"
                                title="Tutup"
                                class="w-8 h-8 rounded-xl bg-white/85 hover:bg-[#111111] hover:text-[#FFC400] text-[#111111] border-2 border-[#111111] flex items-center justify-center transition shrink-0 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <div class="p-6 text-center space-y-5">
                        <p class="text-sm font-bold text-[#111111] leading-relaxed" x-text="confirmModal.message"></p>
                        <div class="flex items-center justify-center gap-2.5">
                            <template x-if="confirmModal.mode === 'confirm'">
                                <button type="button" @click="closeConfirmModal()" class="sketch-btn sketch-btn-white px-5 py-2 text-sm">
                                    Batal
                                </button>
                            </template>
                            <button type="button"
                                    @click="acceptConfirmModal()"
                                    class="sketch-btn sketch-btn-orange px-5 py-2 text-sm"
                                    x-text="confirmModal.mode === 'alert' ? 'Oke, Mengerti' : 'Ya, Lanjutkan'">
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- MODAL POP-UP NOTIFIKASI REALTIME BARU --}}
            <div x-show="liveToast"
                 x-cloak
                 x-transition.opacity.duration.150ms
                 @keydown.escape.window="liveToast = null"
                 data-lenis-prevent
                 class="fixed inset-0 z-[65] flex items-center justify-center bg-black/55 backdrop-blur-xs p-4">
                <div class="sketch-modal w-full max-w-md overflow-hidden" @click.away="liveToast = null">
                    <div class="bg-[#FFC400] px-5 py-3.5 border-b-[2.5px] border-[#111111] flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-7 h-7 rounded-full bg-[#111111] text-[#FFC400] flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                            </span>
                            <h3 class="font-display font-bold text-base text-[#111111] truncate" x-text="liveToast?.judul || 'Notifikasi Baru'"></h3>
                        </div>
                        <button type="button"
                                @click="liveToast = null"
                                title="Tutup notifikasi"
                                class="w-8 h-8 rounded-xl bg-white/85 hover:bg-[#111111] hover:text-[#FFC400] text-[#111111] border-2 border-[#111111] flex items-center justify-center transition shrink-0 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <div class="p-6 text-center space-y-4">
                        <p class="text-sm font-semibold text-[#111111] leading-relaxed" x-text="liveToast?.pesan"></p>
                        <div class="flex items-center justify-center gap-2">
                            <template x-if="liveToast?.url">
                                <a :href="liveToast.url" @click="liveToast = null" class="sketch-btn sketch-btn-orange px-5 py-2 text-xs">Buka Halaman →</a>
                            </template>
                            <button type="button" @click="liveToast = null" class="sketch-btn sketch-btn-yellow px-5 py-2 text-xs">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>

            @yield('content')
            </div>
        </main>
    </div>

    {{-- FIXED FOOTER --}}
    <footer class="vt-footer fixed bottom-0 left-0 right-0 z-30 h-11 bg-[#111111] text-[#FFC400] border-t-[2.5px] border-[#FFC400] flex items-center justify-center px-4 text-xs font-bold">
        <p class="text-center">&copy; {{ date('Y') }} Lifeup Fitness. All rights reserved.</p>
    </footer>

    {{-- MODAL KONFIRMASI LOGOUT --}}
    <div x-show="logoutModalOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4"
         @keydown.escape.window="logoutModalOpen = false">
        <div class="sketch-modal w-full max-w-md overflow-hidden" @click.away="logoutModalOpen = false">
            <div class="bg-[#FFC400] px-5 py-3.5 border-b-[2.5px] border-[#111111] flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-[#111111]">Konfirmasi Logout</h3>
                <button type="button" @click="logoutModalOpen = false" class="font-bold text-2xl leading-none cursor-pointer">&times;</button>
            </div>
            <div class="p-6 text-center">
                <div class="w-14 h-14 mx-auto mb-3 rounded-2xl bg-[#FFF4CC] border-2 border-[#111111] flex items-center justify-center">
                    <svg class="w-7 h-7 text-[#111111]" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                </div>
                <p class="font-bold text-base text-[#111111]">Apakah Anda yakin ingin keluar dari Lifeup Fitness?</p>
                <p class="text-sm text-gray-600 mt-1">Anda perlu login kembali untuk mengakses dashboard.</p>
                <div class="mt-6 flex items-center justify-center gap-3">
                    <button type="button" @click="logoutModalOpen = false" class="sketch-btn sketch-btn-white px-5 py-2.5 text-sm">Batal</button>
                    <form method="POST" action="{{ route('logout') }}" id="logout-form-global">
                        @csrf
                        <button type="submit" class="sketch-btn sketch-btn-orange px-5 py-2.5 text-sm">Ya, Keluar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL PROFIL & CROP FOTO --}}
    @include('components.profile-modal')

    {{-- MODAL KARTU IDENTITAS (PREVIEW + CETAK PDF) --}}
    @include('components.id-card-modal')

    {{-- MODAL PEMBAYARAN QR (UNTUK MEMBER) --}}
    @if ($role === 'member')
        @include('components.qr-payment-modal')
    @endif

    <script>
        window.applyLiveTable = function (rootEl, q, sort, dir, dateFrom = '', dateTo = '') {
            const rawQuery = (q || '').trim().toLowerCase();
            const qrMatch = rawQuery.match(/^lifeup:([a-z0-9_-]+):[a-z]+$/i);
            const query = qrMatch ? qrMatch[1] : rawQuery;
            const counts = {};
            if (!rootEl) return counts;
            rootEl.querySelectorAll('tbody[data-live-tbody]').forEach((tbody) => {
                const key = tbody.dataset.liveTbody || 'default';
                const rows = Array.from(tbody.querySelectorAll('tr[data-search]'));
                rows.sort((a, b) => {
                    const va = a.getAttribute('data-' + sort) ?? '';
                    const vb = b.getAttribute('data-' + sort) ?? '';
                    const na = Number(va);
                    const nb = Number(vb);
                    const cmp = (!Number.isNaN(na) && !Number.isNaN(nb) && va !== '' && vb !== '')
                        ? (na - nb)
                        : va.localeCompare(vb, 'id');
                    return dir === 'desc' ? -cmp : cmp;
                });
                let visible = 0;
                rows.forEach((tr) => {
                    const matchQuery = query === '' || (tr.dataset.search || '').includes(query);
                    const rowDate = tr.getAttribute('data-date') || '';
                    const matchDate = (!dateFrom || (rowDate && rowDate >= dateFrom))
                        && (!dateTo || (rowDate && rowDate <= dateTo));
                    const match = matchQuery && matchDate;
                    tr.style.display = match ? '' : 'none';
                    if (match) visible++;
                    tbody.appendChild(tr);
                });
                const emptyRow = tbody.querySelector('tr[data-empty-row]');
                if (emptyRow) {
                    emptyRow.style.display = (rows.length > 0 && visible === 0) ? '' : 'none';
                    tbody.appendChild(emptyRow);
                }
                counts[key] = visible;
            });
            return counts;
        };

        function dashboardShell(config) {
            return {
                sidebarCollapsed: document.documentElement.classList.contains('sidebar-collapsed'),
                mobileMenuOpen: false,
                notifOpen: false,
                logoutModalOpen: false,
                profileModalOpen: config.openProfileOnLoad,
                unreadCount: 0,
                pendingPengajuanCount: 0,
                menungguBayarSesi: 0,
                aspirasiBaruCount: 0,
                unreadChatPtCount: 0,
                unreadAspirasiChatCount: 0,
                prevChatPtCount: null,
                notifications: [],
                confirmModal: {
                    open: false,
                    mode: 'confirm',
                    title: 'Konfirmasi',
                    message: '',
                    onConfirm: null,
                },
                lastNotifId: null,
                lastStateHash: null,
                liveToast: null,
                isPolling: false,
                clockTime: '--:--:--',
                clockDateShort: '',
                clockDateFull: '',
                gymStatus: 'buka',
                gymStatusLabel: 'Gym Buka',
                gymStatusShort: 'Buka',
                gymStatusTooltip: 'Waktu Realtime',
                inactivityWarning: false,
                inactivityCountdown: 30,
                showAutoLogoutNotice: config.showAutoLogoutOnLoad,
                inactivityTimer: null,
                warningTimer: null,
                countdownInterval: null,

                toggleSidebar() {
                    document.documentElement.classList.add('sidebar-ready');
                    this.sidebarCollapsed = !this.sidebarCollapsed;
                    document.documentElement.classList.toggle('sidebar-collapsed', this.sidebarCollapsed);
                    try {
                        localStorage.setItem('lifeup_sidebar_collapsed', this.sidebarCollapsed ? 'true' : 'false');
                    } catch (e) {}
                },

                init() {
                    requestAnimationFrame(() => {
                        document.documentElement.classList.add('sidebar-ready');
                    });

                    this.updateClock();
                    setInterval(() => this.updateClock(), 1000);

                    // Global custom modal replacement for browser confirm() / alert()
                    window.appConfirm = (message, onConfirm, title = 'Konfirmasi Tindakan') => {
                        this.confirmModal = {
                            open: true,
                            mode: 'confirm',
                            title,
                            message,
                            onConfirm,
                        };
                    };
                    window.appAlert = (message, title = 'Pemberitahuan') => {
                        this.confirmModal = {
                            open: true,
                            mode: 'alert',
                            title,
                            message,
                            onConfirm: null,
                        };
                    };

                    document.addEventListener('submit', (e) => {
                        const form = e.target;
                        if (!form || !form.matches('form[data-confirm]')) return;
                        if (form.dataset.confirmed === '1') {
                            delete form.dataset.confirmed;
                            return;
                        }
                        e.preventDefault();
                        const msg = form.getAttribute('data-confirm') || 'Lanjutkan tindakan ini?';
                        window.appConfirm(msg, () => {
                            form.dataset.confirmed = '1';
                            form.submit();
                        });
                    }, true);

                    this.fetchRealtime();
                    setInterval(() => {
                        if (!document.hidden) this.fetchRealtime();
                    }, 5000);

                    document.addEventListener('visibilitychange', () => {
                        if (!document.hidden) this.fetchRealtime();
                    });

                    if (config.role === 'trainer' || config.role === 'member') {
                        this.setupInactivityWatcher();
                        if (this.showAutoLogoutNotice) {
                            setTimeout(() => { this.showAutoLogoutNotice = false; }, 30000);
                        }
                    }
                },

                closeConfirmModal() {
                    this.confirmModal.open = false;
                    this.confirmModal.onConfirm = null;
                },

                acceptConfirmModal() {
                    const cb = this.confirmModal.onConfirm;
                    this.confirmModal.open = false;
                    this.confirmModal.onConfirm = null;
                    if (typeof cb === 'function') cb();
                },

                updateClock() {
                    const now = new Date();
                    const pad = (n) => String(n).padStart(2, '0');
                    this.clockTime = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
                    this.clockDateShort = new Intl.DateTimeFormat('id-ID', {
                        weekday: 'short',
                        day: '2-digit',
                        month: 'short',
                    }).format(now);
                    this.clockDateFull = new Intl.DateTimeFormat('id-ID', {
                        weekday: 'long',
                        day: '2-digit',
                        month: 'long',
                        year: 'numeric',
                    }).format(now);

                    const cfg = config.gymSchedule || {};
                    const override = cfg.override || 'otomatis';
                    const note = (cfg.override_note || '').trim();
                    const days = cfg.days || cfg;

                    if (override === 'tutup') {
                        this.gymStatus = 'tutup';
                        this.gymStatusLabel = note ? `Tutup: ${note.slice(0, 18)}` : 'Gym Tutup';
                        this.gymStatusShort = 'Tutup';
                        this.gymStatusTooltip = note ? `Gym Tutup Mendadak: ${note}` : 'Gym Tutup Mendadak oleh Admin';
                        return;
                    }
                    if (override === 'buka') {
                        this.gymStatus = 'buka';
                        this.gymStatusLabel = 'Gym Buka';
                        this.gymStatusShort = 'Buka';
                        this.gymStatusTooltip = note ? `Gym Buka Khusus: ${note}` : 'Gym Dibuka Mendadak oleh Admin';
                        return;
                    }

                    const today = days[now.getDay()] ?? null;
                    const curMin = now.getHours() * 60 + now.getMinutes();
                    const fmt = (m) => `${String(Math.floor(m / 60)).padStart(2, '0')}:${String(m % 60).padStart(2, '0')}`;

                    if (today && today.break_start !== null && today.break_end !== null && curMin >= today.break_start && curMin <= today.break_end) {
                        this.gymStatus = 'istirahat';
                        this.gymStatusLabel = `Istirahat (Buka ${fmt(today.break_end + 1)})`;
                        this.gymStatusShort = 'Istirahat';
                        this.gymStatusTooltip = `Istirahat / Tutup Sementara (${fmt(today.break_start)} - ${fmt(today.break_end)}), buka kembali ${fmt(today.break_end + 1)}`;
                    } else if (today && curMin >= today.open && curMin < today.close) {
                        this.gymStatus = 'buka';
                        this.gymStatusLabel = 'Gym Buka';
                        this.gymStatusShort = 'Buka';
                        this.gymStatusTooltip = `Gym Sedang Buka (${today.label})`;
                    } else {
                        this.gymStatus = 'tutup';
                        this.gymStatusLabel = 'Gym Tutup';
                        this.gymStatusShort = 'Tutup';
                        this.gymStatusTooltip = today
                            ? `Gym Sedang Tutup (Jam hari ini: ${today.label})`
                            : 'Gym Sedang Tutup (Libur hari ini)';
                    }
                },

                canAutoReload() {
                    const activeEl = document.activeElement;
                    const isTyping = activeEl && (
                        ['INPUT', 'TEXTAREA', 'SELECT'].includes(activeEl.tagName) ||
                        activeEl.isContentEditable
                    );
                    const hasOpenModal = document.querySelector('.sketch-modal') &&
                        Array.from(document.querySelectorAll('.sketch-modal')).some(el => el.offsetParent !== null);

                    if (isTyping || hasOpenModal || this.profileModalOpen || this.logoutModalOpen) {
                        return false;
                    }

                    return true;
                },

                async fetchRealtime() {
                    if (this.isPolling) return;
                    this.isPolling = true;
                    try {
                        const res = await fetch(config.realtimeUrl, {
                            headers: {
                                'Accept': 'application/json',
                                'X-Realtime-Poll': '1',
                            }
                        });
                        if (res.status === 401) {
                            let reason = '';
                            try {
                                const errData = await res.json();
                                reason = errData.reason || '';
                            } catch (e) {}
                            window.location.href = reason === 'logged_in_elsewhere'
                                ? '/?modal=login&reason=logged_in_elsewhere'
                                : '/?modal=login';
                            return;
                        }
                        if (!res.ok) return;
                        const data = await res.json();
                        this.unreadCount = data.unread_count || 0;
                        this.pendingPengajuanCount = data.pending_pengajuan_count || 0;
                        this.menungguBayarSesi = data.menunggu_bayar_sesi || 0;
                        this.aspirasiBaruCount = data.aspirasi_baru_count || 0;
                        this.unreadChatPtCount = data.unread_chat_pt_count || 0;
                        this.unreadAspirasiChatCount = data.unread_aspirasi_chat_count || 0;
                        this.notifications = data.notifications || [];

                        const inChatRoom = /^\/(forum-kelas|chat-trainer|aspirasi\/\d+\/chat)/.test(window.location.pathname);

                        if (!inChatRoom) {
                            if (this.notifications.length > 0) {
                                const newest = this.notifications[0];
                                if (this.lastNotifId && this.lastNotifId !== newest.id) {
                                    this.liveToast = newest;
                                    setTimeout(() => { this.liveToast = null; }, 5000);
                                }
                                this.lastNotifId = newest.id;
                            }

                            if (this.prevChatPtCount !== null && this.unreadChatPtCount > this.prevChatPtCount) {
                                this.liveToast = {
                                    judul: 'Pesan Chat Konsultasi Baru!',
                                    pesan: 'Anda memiliki pesan baru pada menu Chat Konsultasi PT.',
                                    url: '/chat-trainer',
                                };
                                setTimeout(() => { this.liveToast = null; }, 5000);
                            }
                        } else if (this.notifications.length > 0) {
                            this.lastNotifId = this.notifications[0].id;
                        }
                        this.prevChatPtCount = this.unreadChatPtCount;

                        // Auto-refresh halaman saat ada perubahan data realtime (jangan reload saat di ruang chat/forum atau sedang mengisi form)
                        if (this.lastStateHash && data.state_hash && this.lastStateHash !== data.state_hash) {
                            this.lastStateHash = data.state_hash;
                            if (!inChatRoom && this.canAutoReload()) {
                                setTimeout(() => window.location.reload(), 1200);
                            }
                        } else if (data.state_hash) {
                            this.lastStateHash = data.state_hash;
                        }
                    } catch (e) {
                    } finally {
                        this.isPolling = false;
                    }
                },

                async markAllRead() {
                    await fetch(config.markReadUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': config.csrf,
                            'Accept': 'application/json',
                        }
                    });
                    this.unreadCount = 0;
                    this.notifications = [];
                },

                setupInactivityWatcher() {
                    const events = ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'];
                    events.forEach(ev => window.addEventListener(ev, () => this.resetInactivity(), { passive: true }));
                    this.resetInactivity();
                },

                resetInactivity() {
                    this.inactivityWarning = false;
                    clearTimeout(this.warningTimer);
                    clearTimeout(this.inactivityTimer);
                    clearInterval(this.countdownInterval);

                    this.warningTimer = setTimeout(() => {
                        this.inactivityWarning = true;
                        this.inactivityCountdown = 30;
                        this.countdownInterval = setInterval(() => {
                            this.inactivityCountdown--;
                            if (this.inactivityCountdown <= 0) {
                                clearInterval(this.countdownInterval);
                            }
                        }, 1000);
                    }, 570000);

                    this.inactivityTimer = setTimeout(() => {
                        const form = document.getElementById('logout-form-global');
                        if (form) form.submit();
                    }, 600000);
                }
            };
        }
    </script>

    @stack('scripts')
</body>
</html>
