<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">

@php
    $appName = config('app.name', 'Perpustakaan Digital');

    $isMemberRoute = request()->routeIs([
        'admin.users.create-member',
        'admin.users.store-member',
        'admin.users.edit-member',
        'admin.users.update-member',
        'admin.users.member.*',
    ]);

    $isStaffRoute = request()->routeIs([
        'admin.users.staff.*',
        'admin.users.create-staff',
        'admin.users.store-staff',
        'admin.users.edit-staff',
        'admin.users.update-staff',
    ]);

    $routeTitle = match (true) {
        request()->routeIs('admin.dashboard', 'petugas.dashboard', 'member.dashboard', 'dashboard') => 'Dashboard',
        request()->routeIs('books.*', 'member.books.*') => 'Katalog Buku',
        request()->routeIs('ebooks.*') => 'E-Book',
        request()->routeIs('loans.*') => 'Peminjaman',
        request()->routeIs('returns.*') => 'Pengembalian',
        request()->routeIs('fines.*') => 'Denda',
        request()->routeIs('member.loans.*') => 'Riwayat Pinjam',
        request()->routeIs('authors.*') => 'Penulis',
        request()->routeIs('publishers.*') => 'Penerbit',
        request()->routeIs('categories.*') => 'Kategori Buku',
        request()->routeIs('racks.*') => 'Rak Buku',
        $isMemberRoute => 'Tambah Akun Member',
        $isStaffRoute => 'Tambah Akun Petugas',
        request()->routeIs('admin.users.*') => 'Pengguna',
        request()->routeIs('profile.*') => 'Pengaturan Akun',
        default => null,
    };

    $sectionTitle = trim((string) $__env->yieldContent('title'));
    $customTitle = isset($pageTitle) && trim((string) $pageTitle) !== ''
        ? trim((string) $pageTitle)
        : ($sectionTitle !== '' ? $sectionTitle : $routeTitle);

    $documentTitle = $customTitle ? "{$customTitle} - {$appName}" : $appName;
@endphp

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $documentTitle }}</title>

    <!-- Website Icon / Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%230a0a0a'/%3E%3Cpath fill='none' stroke='%23ffffff' stroke-linecap='round' stroke-linejoin='round' stroke-width='2.2' d='M8 9.5a2.5 2.5 0 0 1 2.5-2.5H16v18h-5.5A2.5 2.5 0 0 0 8 27.5v-18Zm16 0A2.5 2.5 0 0 0 21.5 7H16v18h5.5a2.5 2.5 0 0 1 2.5 2.5v-18Z'/%3E%3C/svg%3E">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

    <!-- SweetAlert2 CDN -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Alpine.js (dimuat hanya jika app.js belum menginisialisasi window.Alpine) -->
    <script>
        if (!window.Alpine) {
            const alpineScript = document.createElement('script');
            alpineScript.src = 'https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js';
            alpineScript.defer = true;
            document.head.appendChild(alpineScript);
        }
    </script>

    <style>
        :root {
            --ease-cinematic: cubic-bezier(0.16, 1, 0.3, 1);
        }

        .app-shell {
            opacity: 1;
            transition: opacity 0.6s var(--ease-cinematic);
        }

        .app-shell.is-portal-entering {
            opacity: 0;
        }

        @media (prefers-reduced-motion: reduce) {
            .app-shell {
                transition-duration: 0.2s !important;
            }
        }

        [x-cloak] {
            display: none !important;
        }

        .swal2-container {
            z-index: 100000 !important;
        }
    </style>
</head>

<body class="font-sans antialiased bg-[#F2F3F5] text-neutral-900 selection:bg-neutral-950 selection:text-white overflow-x-hidden"
    x-data="{
        sidebarOpen: true,
        mobileOpen: false,
        isFullscreen: !!document.fullscreenElement,
        toggleFullscreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen?.().catch(() => {});
            } else {
                document.exitFullscreen?.().catch(() => {});
            }
        }
    }"
    @fullscreenchange.window="isFullscreen = !!document.fullscreenElement"
    @turbo:load.window="isFullscreen = !!document.fullscreenElement">

    @php
        $authUser = Auth::user();
        $displayName = $authUser?->nama ?? $authUser?->name ?? __('Pengguna');
        $initials = collect(preg_split('/\s+/', trim($displayName)))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        $userRole = strtolower(trim((string) ($authUser?->role?->role ?? '')));
        $isStaffOrAdmin = in_array($userRole, ['admin', 'petugas'], true);
        $dashboardRoute = $userRole === 'petugas' ? route('petugas.dashboard') : route('admin.dashboard');
        $isDashboardActive = $userRole === 'petugas'
            ? request()->routeIs('petugas.dashboard')
            : request()->routeIs('admin.dashboard');

        $isCirculationActive = request()->routeIs(['loans.*', 'returns.*', 'fines.*']);
        $isMasterActive = request()->routeIs(['authors.*', 'publishers.*', 'categories.*', 'racks.*']);
        $isUsersActive = request()->routeIs('admin.users.*') || $isMemberRoute || $isStaffRoute;

        $activeSubTab = match (true) {
            $isMemberRoute => 'member',
            $isStaffRoute => 'staff',
            request()->filled('tab') => request('tab'),
            $userRole === 'petugas' => 'member',
            default => 'staff',
        };
    @endphp

    <div id="app-shell" class="app-shell min-h-screen flex">

        @if($isStaffOrAdmin)
        <!-- ================= SIDEBAR KIRI PUTIH MINIMALIS (ADMIN & PETUGAS) ================= -->
        <aside
            class="bg-white text-neutral-700 flex flex-col fixed inset-y-0 left-0 z-50 border-r border-neutral-200/90 transition-all duration-300"
            :class="sidebarOpen ? 'w-64' : 'w-20'">

            <!-- Brand / Logo Header -->
            <div class="h-16 flex items-center px-4 border-b border-neutral-200/80 text-neutral-950 font-semibold shrink-0 gap-3 bg-white overflow-hidden">
                <a href="{{ $dashboardRoute }}" class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-full bg-neutral-950 text-white flex items-center justify-center shrink-0">
                        <x-application-logo class="block h-4 w-auto fill-current" />
                    </span>
                    <span class="truncate text-sm font-semibold tracking-tight transition-opacity duration-200"
                          :class="sidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">
                        {{ $userRole === 'admin' ? 'Perpustakaan Digital' : 'PetugasPanel' }}
                    </span>
                </a>
            </div>

            <!-- Navigation Links Sidebar -->
            <div class="flex-1 overflow-y-auto py-4 px-3 space-y-1 text-[13px] font-medium overflow-x-hidden">

                <!-- Dashboard -->
                <a href="{{ $dashboardRoute }}" title="Dashboard"
                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-full transition-colors {{ $isDashboardActive ? 'bg-neutral-950 text-white font-semibold' : 'text-neutral-600 hover:bg-neutral-100 hover:text-neutral-950' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    <span class="truncate whitespace-nowrap" :class="sidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Dashboard</span>
                </a>

                <!-- Katalog Buku -->
                <a href="{{ route('books.index') }}" title="Katalog Buku"
                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-full transition-colors {{ request()->routeIs('books.*') ? 'bg-neutral-950 text-white font-semibold' : 'text-neutral-600 hover:bg-neutral-100 hover:text-neutral-950' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                    <span class="truncate whitespace-nowrap" :class="sidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Katalog Buku</span>
                </a>

                <!-- E-Book -->
                <a href="{{ route('ebooks.index') }}" title="E-Book"
                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-full transition-colors {{ request()->routeIs('ebooks.*') ? 'bg-neutral-950 text-white font-semibold' : 'text-neutral-600 hover:bg-neutral-100 hover:text-neutral-950' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                    </svg>
                    <span class="truncate whitespace-nowrap" :class="sidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">E-Book</span>
                </a>

                <!-- Menu Sirkulasi (Accordion) -->
                <div x-data="{ subOpen: @js($isCirculationActive) }" class="pt-0.5">
                    <button type="button"
                        @click="if (!sidebarOpen) { sidebarOpen = true; subOpen = true; } else { subOpen = !subOpen; }"
                        title="Sirkulasi"
                        class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-full transition-colors cursor-pointer {{ $isCirculationActive ? 'bg-neutral-100 text-neutral-950 font-semibold' : 'text-neutral-600 hover:bg-neutral-100 hover:text-neutral-950' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                            </svg>
                            <span class="whitespace-nowrap" :class="sidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Sirkulasi</span>
                        </div>
                        <svg class="w-3.5 h-3.5 transition-transform text-neutral-400" :class="{ 'rotate-180': subOpen }" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" x-show="sidebarOpen">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="subOpen && sidebarOpen" x-cloak class="mt-1 ml-6 pl-3 border-l border-neutral-200 space-y-1 text-xs">
                        <a href="{{ route('loans.index') }}" class="block px-3 py-1.5 rounded-full transition-colors {{ request()->routeIs('loans.*') ? 'bg-neutral-950 text-white font-medium' : 'text-neutral-600 hover:bg-neutral-100 hover:text-neutral-950' }}">Peminjaman</a>
                        <a href="{{ route('returns.index') }}" class="block px-3 py-1.5 rounded-full transition-colors {{ request()->routeIs('returns.*') ? 'bg-neutral-950 text-white font-medium' : 'text-neutral-600 hover:bg-neutral-100 hover:text-neutral-950' }}">Pengembalian</a>
                        <a href="{{ route('fines.index') }}" class="block px-3 py-1.5 rounded-full transition-colors {{ request()->routeIs('fines.*') ? 'bg-neutral-950 text-white font-medium' : 'text-neutral-600 hover:bg-neutral-100 hover:text-neutral-950' }}">Denda</a>
                    </div>
                </div>

                <!-- Menu Master Data (Accordion) -->
                <div x-data="{ subOpen: @js($isMasterActive) }">
                    <button type="button"
                        @click="if (!sidebarOpen) { sidebarOpen = true; subOpen = true; } else { subOpen = !subOpen; }"
                        title="Master Data"
                        class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-full transition-colors cursor-pointer {{ $isMasterActive ? 'bg-neutral-100 text-neutral-950 font-semibold' : 'text-neutral-600 hover:bg-neutral-100 hover:text-neutral-950' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
                            </svg>
                            <span class="whitespace-nowrap" :class="sidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Master Data</span>
                        </div>
                        <svg class="w-3.5 h-3.5 transition-transform text-neutral-400" :class="{ 'rotate-180': subOpen }" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" x-show="sidebarOpen">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="subOpen && sidebarOpen" x-cloak class="mt-1 ml-6 pl-3 border-l border-neutral-200 space-y-1 text-xs">
                        <a href="{{ route('authors.index') }}" class="block px-3 py-1.5 rounded-full transition-colors {{ request()->routeIs('authors.*') ? 'bg-neutral-950 text-white font-medium' : 'text-neutral-600 hover:bg-neutral-100 hover:text-neutral-950' }}">Penulis</a>
                        <a href="{{ route('publishers.index') }}" class="block px-3 py-1.5 rounded-full transition-colors {{ request()->routeIs('publishers.*') ? 'bg-neutral-950 text-white font-medium' : 'text-neutral-600 hover:bg-neutral-100 hover:text-neutral-950' }}">Penerbit</a>
                        <a href="{{ route('categories.index') }}" class="block px-3 py-1.5 rounded-full transition-colors {{ request()->routeIs('categories.*') ? 'bg-neutral-950 text-white font-medium' : 'text-neutral-600 hover:bg-neutral-100 hover:text-neutral-950' }}">Kategori</a>
                        <a href="{{ route('racks.index') }}" class="block px-3 py-1.5 rounded-full transition-colors {{ request()->routeIs('racks.*') ? 'bg-neutral-950 text-white font-medium' : 'text-neutral-600 hover:bg-neutral-100 hover:text-neutral-950' }}">Rak</a>
                    </div>
                </div>

                <!-- Menu Pengguna -->
                @if($userRole === 'admin')
                    <div x-data="{ subOpen: @js($isUsersActive) }">
                        <button type="button"
                            @click="if (!sidebarOpen) { sidebarOpen = true; subOpen = true; } else { subOpen = !subOpen; }"
                            title="Pengguna"
                            class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-full transition-colors cursor-pointer {{ $isUsersActive ? 'bg-neutral-100 text-neutral-950 font-semibold' : 'text-neutral-600 hover:bg-neutral-100 hover:text-neutral-950' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                                <span class="whitespace-nowrap" :class="sidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Pengguna</span>
                            </div>
                            <svg class="w-3.5 h-3.5 transition-transform text-neutral-400" :class="{ 'rotate-180': subOpen }" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" x-show="sidebarOpen">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="subOpen && sidebarOpen" x-cloak class="mt-1 ml-6 pl-3 border-l border-neutral-200 space-y-1 text-xs">
                            <a href="{{ route('admin.users.index', ['tab' => 'staff']) }}" class="block px-3 py-1.5 rounded-full transition-colors {{ $isUsersActive && $activeSubTab === 'staff' ? 'bg-neutral-950 text-white font-medium' : 'text-neutral-600 hover:bg-neutral-100 hover:text-neutral-950' }}">
                                Petugas
                            </a>
                            <a href="{{ route('admin.users.index', ['tab' => 'member']) }}" class="block px-3 py-1.5 rounded-full transition-colors {{ $isUsersActive && $activeSubTab === 'member' ? 'bg-neutral-950 text-white font-medium' : 'text-neutral-600 hover:bg-neutral-100 hover:text-neutral-950' }}">
                                Member
                            </a>
                        </div>
                    </div>
                @else
                    <a href="{{ route('admin.users.index', ['tab' => 'member']) }}" title="Member"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-full transition-colors {{ $isUsersActive ? 'bg-neutral-950 text-white font-semibold' : 'text-neutral-600 hover:bg-neutral-100 hover:text-neutral-950' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                        <span class="truncate whitespace-nowrap" :class="sidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Member</span>
                    </a>
                @endif
            </div>

            <!-- User Footer di Sidebar -->
            <div class="p-3.5 border-t border-neutral-200/80 flex items-center justify-between shrink-0 bg-neutral-50/70 overflow-hidden">
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 min-w-0 rounded-full p-1 hover:bg-neutral-100 transition">
                    <span class="w-8 h-8 rounded-full bg-neutral-950 text-white text-xs font-semibold inline-flex items-center justify-center shrink-0">
                        {{ $initials ?: 'U' }}
                    </span>
                    <div class="truncate transition-opacity duration-200" :class="sidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">
                        <p class="text-xs font-semibold text-neutral-950 truncate">{{ $displayName }}</p>
                        <p class="text-[10px] text-neutral-500 uppercase tracking-wider font-medium">{{ $userRole }}</p>
                    </div>
                </a>
                <form method="POST" action="{{ route('logout') }}" data-turbo="false" :class="sidebarOpen ? 'block' : 'hidden'">
                    @csrf
                    <button type="submit" class="w-8 h-8 rounded-full border border-neutral-200 bg-white hover:bg-neutral-950 text-neutral-600 hover:text-white inline-flex items-center justify-center transition cursor-pointer" title="Log Out">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                    </button>
                </form>
            </div>
        </aside>
        @endif

        <!-- ================= KONTEN UTAMA DI KANAN ================= -->
        <div class="flex-1 flex flex-col transition-all duration-300 min-w-0" :class="{{ $isStaffOrAdmin ? "(sidebarOpen ? 'ml-64' : 'ml-20')" : "'ml-0'" }}">

            <!-- Top Navbar Horizontal -->
            <header class="sticky top-0 z-40 w-full min-h-16 bg-[#F2F3F5]/95 backdrop-blur-sm border-b border-neutral-200/80 flex items-center justify-between px-6 py-3">

                <!-- Kiri Topbar: Tombol Toggle Sidebar & Judul Halaman -->
                <div class="flex items-center gap-3 min-w-0 flex-1">
                    @if($isStaffOrAdmin)
                    <button type="button" @click="sidebarOpen = !sidebarOpen" class="w-9 h-9 rounded-full border border-neutral-200 bg-white text-neutral-700 hover:bg-neutral-100 hover:text-neutral-950 inline-flex items-center justify-center transition focus:outline-none shrink-0 cursor-pointer" title="Toggle Sidebar">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    @endif

                    @isset($header)
                    <div class="text-neutral-950 font-semibold truncate">
                        {{ $header }}
                    </div>
                    @endisset
                </div>

                <!-- Kanan Topbar: Header Actions, Quick Access, Notifikasi, Fullscreen, Settings & Status -->
                <div class="flex items-center gap-2 shrink-0">
                    @isset($headerActions)
                    <div class="flex items-center gap-2 mr-1">
                        {{ $headerActions }}
                    </div>
                    @endisset

                    @if(!$isStaffOrAdmin)
                    <div class="hidden sm:flex items-center gap-2 text-xs font-medium mr-2">
                        <a href="{{ route('member.dashboard') }}" class="px-3.5 py-1.5 rounded-full transition-colors {{ request()->routeIs('member.dashboard') ? 'bg-neutral-950 text-white' : 'bg-white border border-neutral-200 text-neutral-700 hover:bg-neutral-100' }}">Dashboard</a>
                        <a href="{{ route('member.books.index') }}" class="px-3.5 py-1.5 rounded-full transition-colors {{ request()->routeIs('member.books.*') ? 'bg-neutral-950 text-white' : 'bg-white border border-neutral-200 text-neutral-700 hover:bg-neutral-100' }}">Katalog Buku</a>
                        <a href="{{ route('member.loans.history') }}" class="px-3.5 py-1.5 rounded-full transition-colors {{ request()->routeIs('member.loans.*') ? 'bg-neutral-950 text-white' : 'bg-white border border-neutral-200 text-neutral-700 hover:bg-neutral-100' }}">Riwayat Pinjam</a>
                    </div>
                    @endif

                    <!-- ================= QUICK ACCESS DROPDOWN ================= -->
                    <div class="relative" x-data="{ quickAccessOpen: false }">
                        <button
                            type="button"
                            @click="quickAccessOpen = !quickAccessOpen"
                            @click.outside="quickAccessOpen = false"
                            class="w-9 h-9 rounded-full border border-neutral-200 bg-white hover:bg-neutral-100 text-neutral-700 hover:text-neutral-950 inline-flex items-center justify-center transition focus:outline-none cursor-pointer"
                            title="Menu Cepat (Quick Access)">
                            <svg class="w-4 h-4 transition-transform duration-200" :class="{ 'rotate-90': quickAccessOpen }" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                            </svg>
                        </button>

                        <div
                            x-show="quickAccessOpen"
                            x-cloak
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                            x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                            class="absolute right-0 mt-2 w-80 bg-white rounded-3xl shadow-xl border border-neutral-200 p-4 z-50">
                            <div class="mb-3 pb-2 border-b border-neutral-100 flex items-center justify-between">
                                <span class="text-xs font-semibold text-neutral-900">Quick Access</span>
                                <span class="text-[11px] bg-neutral-100 text-neutral-600 font-medium px-2.5 py-0.5 rounded-full">Navigasi</span>
                            </div>

                            <div class="grid grid-cols-3 gap-2.5 text-center">
                                <a href="{{ $dashboardRoute }}" class="group p-2.5 rounded-2xl border border-neutral-200/80 bg-neutral-50/60 hover:bg-neutral-950 hover:border-neutral-950 transition flex flex-col items-center gap-1.5">
                                    <div class="w-8 h-8 rounded-full bg-white text-neutral-800 group-hover:bg-neutral-800 group-hover:text-white border border-neutral-200/80 group-hover:border-neutral-700 transition flex items-center justify-center">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                        </svg>
                                    </div>
                                    <span class="text-[11px] font-medium text-neutral-700 group-hover:text-white truncate w-full">Dashboard</span>
                                </a>

                                <a href="{{ route('books.index') }}" class="group p-2.5 rounded-2xl border border-neutral-200/80 bg-neutral-50/60 hover:bg-neutral-950 hover:border-neutral-950 transition flex flex-col items-center gap-1.5">
                                    <div class="w-8 h-8 rounded-full bg-white text-neutral-800 group-hover:bg-neutral-800 group-hover:text-white border border-neutral-200/80 group-hover:border-neutral-700 transition flex items-center justify-center">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                        </svg>
                                    </div>
                                    <span class="text-[11px] font-medium text-neutral-700 group-hover:text-white truncate w-full">Katalog</span>
                                </a>

                                <a href="{{ route('ebooks.index') }}" class="group p-2.5 rounded-2xl border border-neutral-200/80 bg-neutral-50/60 hover:bg-neutral-950 hover:border-neutral-950 transition flex flex-col items-center gap-1.5">
                                    <div class="w-8 h-8 rounded-full bg-white text-neutral-800 group-hover:bg-neutral-800 group-hover:text-white border border-neutral-200/80 group-hover:border-neutral-700 transition flex items-center justify-center">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                                        </svg>
                                    </div>
                                    <span class="text-[11px] font-medium text-neutral-700 group-hover:text-white truncate w-full">E-Book</span>
                                </a>

                                @if($userRole === 'admin' || $userRole === 'petugas')
                                <a href="{{ route('admin.users.index', ['tab' => 'member']) }}" class="group p-2.5 rounded-2xl border border-neutral-200/80 bg-neutral-50/60 hover:bg-neutral-950 hover:border-neutral-950 transition flex flex-col items-center gap-1.5">
                                    <div class="w-8 h-8 rounded-full bg-white text-neutral-800 group-hover:bg-neutral-800 group-hover:text-white border border-neutral-200/80 group-hover:border-neutral-700 transition flex items-center justify-center">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                        </svg>
                                    </div>
                                    <span class="text-[11px] font-medium text-neutral-700 group-hover:text-white truncate w-full">Member</span>
                                </a>
                                @endif

                                <a href="{{ route('loans.index') }}" class="group p-2.5 rounded-2xl border border-neutral-200/80 bg-neutral-50/60 hover:bg-neutral-950 hover:border-neutral-950 transition flex flex-col items-center gap-1.5">
                                    <div class="w-8 h-8 rounded-full bg-white text-neutral-800 group-hover:bg-neutral-800 group-hover:text-white border border-neutral-200/80 group-hover:border-neutral-700 transition flex items-center justify-center">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012-2m-6 9l2 2 4-4" />
                                        </svg>
                                    </div>
                                    <span class="text-[11px] font-medium text-neutral-700 group-hover:text-white truncate w-full">Pinjaman</span>
                                </a>

                                <a href="{{ route('profile.edit') }}" class="group p-2.5 rounded-2xl border border-neutral-200/80 bg-neutral-50/60 hover:bg-neutral-950 hover:border-neutral-950 transition flex flex-col items-center gap-1.5">
                                    <div class="w-8 h-8 rounded-full bg-white text-neutral-800 group-hover:bg-neutral-800 group-hover:text-white border border-neutral-200/80 group-hover:border-neutral-700 transition flex items-center justify-center">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                        </svg>
                                    </div>
                                    <span class="text-[11px] font-medium text-neutral-700 group-hover:text-white truncate w-full">Settings</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- ================= NOTIFIKASI INTERAKTIF ================= -->
                    <div class="relative" x-data="{ notifOpen: false }">
                        <button
                            type="button"
                            @click="notifOpen = !notifOpen"
                            @click.outside="notifOpen = false"
                            class="relative w-9 h-9 rounded-full border border-neutral-200 bg-white hover:bg-neutral-100 text-neutral-700 hover:text-neutral-950 inline-flex items-center justify-center transition focus:outline-none cursor-pointer"
                            title="Notifikasi">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            <span class="absolute -top-0.5 -right-0.5 w-4 h-4 rounded-full bg-neutral-950 text-white text-[9px] font-semibold flex items-center justify-center">
                                1
                            </span>
                        </button>

                        <div
                            x-show="notifOpen"
                            x-cloak
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                            x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                            class="absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-3xl shadow-xl border border-neutral-200 overflow-hidden z-50">
                            <div class="px-5 py-3.5 border-b border-neutral-100 flex items-center justify-between bg-neutral-50/70">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-semibold text-neutral-900">Notifikasi</span>
                                    <span class="rounded-full bg-neutral-950 text-white px-2.5 py-0.5 text-[10px] font-medium">Terbaru</span>
                                </div>
                                <span class="text-[11px] font-medium text-neutral-500">Sistem Aktif</span>
                            </div>

                            <div class="divide-y divide-neutral-100 max-h-80 overflow-y-auto text-left">
                                <div class="p-4 hover:bg-neutral-50 transition-colors cursor-pointer">
                                    <div class="flex items-start gap-3">
                                        <span class="w-8 h-8 rounded-full border border-neutral-200 bg-neutral-100 text-neutral-800 flex items-center justify-center shrink-0 mt-0.5">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        </span>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-xs font-semibold text-neutral-900">Selamat Datang di Sistem</p>
                                            <p class="text-[11px] text-neutral-500 truncate">Sistem perpustakaan digital siap digunakan untuk sirkulasi dan katalog.</p>
                                            <p class="text-[10px] text-neutral-400 mt-1">Hari ini</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="p-3 border-t border-neutral-100 text-center bg-neutral-50/70">
                                <span class="text-xs font-medium text-neutral-500">Semua notifikasi telah dibaca</span>
                            </div>
                        </div>
                    </div>

                    <!-- ================= TOMBOL FULLSCREEN ================= -->
                    <button
                        type="button"
                        @click="toggleFullscreen()"
                        :title="isFullscreen ? 'Keluar Mode Layar Penuh' : 'Mode Layar Penuh (Fullscreen)'"
                        class="w-9 h-9 rounded-full border border-neutral-200 bg-white hover:bg-neutral-100 text-neutral-700 hover:text-neutral-950 inline-flex items-center justify-center transition focus:outline-none cursor-pointer">
                        <svg x-show="!isFullscreen" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                        </svg>
                        <svg x-show="isFullscreen" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 9V4.5M9 9H4.5M9 9L3.75 3.75M9 15v4.5M9 15H4.5M9 15l-5.25 5.25M15 9h4.5M15 9V4.5M15 9l5.25-5.25M15 15h4.5M15 15v4.5m0-4.5l5.25 5.25" />
                        </svg>
                    </button>

                    <!-- ================= TOMBOL SETTINGS / PENGATURAN AKUN ================= -->
                    <a
                        href="{{ route('profile.edit') }}"
                        class="w-9 h-9 rounded-full border border-neutral-200 bg-white hover:bg-neutral-100 text-neutral-700 hover:text-neutral-950 inline-flex items-center justify-center transition focus:outline-none"
                        title="Pengaturan Akun (Settings)">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </a>

                    <!-- Status Online -->
                    <span class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white text-neutral-800 border border-neutral-200 text-xs font-medium">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                        Online
                    </span>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 w-full max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
                {{ $slot }}
            </main>

            <!-- Footer -->
            <footer class="mt-auto border-t border-neutral-200/80 bg-white/90 py-5">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-neutral-500">
                    <p>
                        &copy; {{ date('Y') }}
                        {{ config('app.name', 'Perpustakaan Digital') }}.
                        {{ __('Seluruh hak cipta dilindungi.') }}
                    </p>
                    <p class="text-xs text-neutral-400">
                        {{ __('Sistem Perpustakaan Digital & Katalog') }}
                    </p>
                </div>
            </footer>

        </div>

    </div>

</body>

</html>