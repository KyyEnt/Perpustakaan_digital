<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">

@php
    $appName = config('app.name', 'Perpustakaan Digital');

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
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%232563eb'/%3E%3Cpath fill='none' stroke='%23ffffff' stroke-linecap='round' stroke-linejoin='round' stroke-width='2.2' d='M8 9.5a2.5 2.5 0 0 1 2.5-2.5H16v18h-5.5A2.5 2.5 0 0 0 8 27.5v-18Zm16 0A2.5 2.5 0 0 0 21.5 7H16v18h5.5a2.5 2.5 0 0 1 2.5 2.5v-18Z'/%3E%3C/svg%3E">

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
            transition: opacity 0.75s var(--ease-cinematic);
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

<body class="font-sans antialiased bg-slate-100 text-slate-800 selection:bg-blue-600 selection:text-white overflow-x-hidden"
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
        $isUsersActive = request()->routeIs('admin.users.*');
        $currentUserTab = request('tab', $userRole === 'petugas' ? 'member' : 'staff');
    @endphp

    <div id="app-shell" class="app-shell min-h-screen flex">

        @if($isStaffOrAdmin)
        <!-- ================= SIDEBAR KIRI (ADMIN & PETUGAS) ================= -->
        <aside
            class="bg-slate-900 text-slate-300 flex flex-col fixed inset-y-0 left-0 z-50 border-r border-slate-800 shadow-2xl transition-all duration-300"
            :class="sidebarOpen ? 'w-64' : 'w-20'">
            <!-- Brand / Logo Header -->
            <div class="h-16 flex items-center px-5 border-b border-slate-800/80 text-white font-bold tracking-wider shrink-0 gap-3 bg-slate-950/40 overflow-hidden">
                <span class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center shadow-lg shadow-blue-600/40 shrink-0 transform transition hover:scale-105">
                    <x-application-logo class="block h-5 w-auto fill-current" />
                </span>
                <span class="truncate tracking-wide text-base font-bold transition-opacity duration-300" :class="sidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">
                    {{ $userRole === 'admin' ? 'Perpustakaan Digital' : 'PetugasPanel' }}
                </span>
            </div>

            <!-- Navigation Links Sidebar -->
            <div class="flex-1 overflow-y-auto py-5 px-3 space-y-1.5 text-sm font-medium scrollbar-thin scrollbar-thumb-slate-700 overflow-x-hidden">

                <!-- Dashboard -->
                <a href="{{ $dashboardRoute }}" title="Dashboard"
                    class="group relative flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ $isDashboardActive ? 'bg-gradient-to-r from-blue-600 to-blue-700 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800/80 hover:text-white text-slate-400 hover:translate-x-1' }}">
                    @if($isDashboardActive)
                    <span class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-5 bg-white rounded-r-full"></span>
                    @endif
                    <svg class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    <span class="transition-opacity duration-300 whitespace-nowrap" :class="sidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Dashboard</span>
                </a>

                <!-- Katalog Buku -->
                <a href="{{ route('books.index') }}" title="Katalog Buku" class="group relative flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('books.*') ? 'bg-gradient-to-r from-blue-600 to-blue-700 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800/80 hover:text-white text-slate-400 hover:translate-x-1' }}">
                    @if(request()->routeIs('books.*'))
                    <span class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-5 bg-white rounded-r-full"></span>
                    @endif
                    <svg class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                    <span class="transition-opacity duration-300 whitespace-nowrap" :class="sidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Katalog Buku</span>
                </a>

                <!-- E-Book -->
                <a href="{{ route('ebooks.index') }}" title="E-Book" class="group relative flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('ebooks.*') ? 'bg-gradient-to-r from-blue-600 to-blue-700 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800/80 hover:text-white text-slate-400 hover:translate-x-1' }}">
                    @if(request()->routeIs('ebooks.*'))
                    <span class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-5 bg-white rounded-r-full"></span>
                    @endif
                    <svg class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                    </svg>
                    <span class="transition-opacity duration-300 whitespace-nowrap" :class="sidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">E-Book</span>
                </a>

                <!-- Menu Sirkulasi (Accordion) -->
                <div x-data="{ subOpen: @js($isCirculationActive) }">
                    <button type="button" @click="if (!sidebarOpen) { sidebarOpen = true; subOpen = true; } else { subOpen = !subOpen; }" title="Sirkulasi" class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition-all duration-200 cursor-pointer {{ $isCirculationActive ? 'bg-slate-800/90 text-white font-semibold shadow-inner' : 'hover:bg-slate-800/80 hover:text-white text-slate-400' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-5 h-5 shrink-0 transition-transform duration-200 hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                            </svg>
                            <span class="transition-opacity duration-300 whitespace-nowrap" :class="sidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Sirkulasi</span>
                        </div>
                        <svg class="w-4 h-4 transition-transform duration-300 text-slate-500" :class="{ 'rotate-180': subOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-show="sidebarOpen">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="subOpen && sidebarOpen" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="pl-11 pt-1.5 space-y-1 text-xs">
                        <a href="{{ route('loans.index') }}" class="block px-3 py-2 rounded-lg transition-all duration-150 {{ request()->routeIs('loans.*') ? 'text-blue-400 font-semibold bg-slate-800/80 shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/40 hover:translate-x-1' }}">Peminjaman</a>
                        <a href="{{ route('returns.index') }}" class="block px-3 py-2 rounded-lg transition-all duration-150 {{ request()->routeIs('returns.*') ? 'text-blue-400 font-semibold bg-slate-800/80 shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/40 hover:translate-x-1' }}">Pengembalian</a>
                        <a href="{{ route('fines.index') }}" class="block px-3 py-2 rounded-lg transition-all duration-150 {{ request()->routeIs('fines.*') ? 'text-blue-400 font-semibold bg-slate-800/80 shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/40 hover:translate-x-1' }}">Denda</a>
                    </div>
                </div>

                <!-- Menu Master Data (Accordion) -->
                <div x-data="{ subOpen: @js($isMasterActive) }">
                    <button type="button" @click="if (!sidebarOpen) { sidebarOpen = true; subOpen = true; } else { subOpen = !subOpen; }" title="Master Data" class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition-all duration-200 cursor-pointer {{ $isMasterActive ? 'bg-slate-800/90 text-white font-semibold shadow-inner' : 'hover:bg-slate-800/80 hover:text-white text-slate-400' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-5 h-5 shrink-0 transition-transform duration-200 hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
                            </svg>
                            <span class="transition-opacity duration-300 whitespace-nowrap" :class="sidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Master Data</span>
                        </div>
                        <svg class="w-4 h-4 transition-transform duration-300 text-slate-500" :class="{ 'rotate-180': subOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-show="sidebarOpen">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="subOpen && sidebarOpen" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="pl-11 pt-1.5 space-y-1 text-xs">
                        <a href="{{ route('authors.index') }}" class="block px-3 py-2 rounded-lg transition-all duration-150 {{ request()->routeIs('authors.*') ? 'text-blue-400 font-semibold bg-slate-800/80 shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/40 hover:translate-x-1' }}">Penulis</a>
                        <a href="{{ route('publishers.index') }}" class="block px-3 py-2 rounded-lg transition-all duration-150 {{ request()->routeIs('publishers.*') ? 'text-blue-400 font-semibold bg-slate-800/80 shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/40 hover:translate-x-1' }}">Penerbit</a>
                        <a href="{{ route('categories.index') }}" class="block px-3 py-2 rounded-lg transition-all duration-150 {{ request()->routeIs('categories.*') ? 'text-blue-400 font-semibold bg-slate-800/80 shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/40 hover:translate-x-1' }}">Kategori</a>
                        <a href="{{ route('racks.index') }}" class="block px-3 py-2 rounded-lg transition-all duration-150 {{ request()->routeIs('racks.*') ? 'text-blue-400 font-semibold bg-slate-800/80 shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/40 hover:translate-x-1' }}">Rak</a>
                    </div>
                </div>

                <!-- Menu Pengguna -->
                @if($userRole === 'admin')
                    <div x-data="{ subOpen: @js($isUsersActive) }">
                        <button type="button" @click="if (!sidebarOpen) { sidebarOpen = true; subOpen = true; } else { subOpen = !subOpen; }" title="Pengguna" class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition-all duration-200 cursor-pointer {{ $isUsersActive ? 'bg-slate-800/90 text-white font-semibold shadow-inner' : 'hover:bg-slate-800/80 hover:text-white text-slate-400' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-5 h-5 shrink-0 transition-transform duration-200 hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                                <span class="transition-opacity duration-300 whitespace-nowrap" :class="sidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Pengguna</span>
                            </div>
                            <svg class="w-4 h-4 transition-transform duration-300 text-slate-500" :class="{ 'rotate-180': subOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-show="sidebarOpen">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="subOpen && sidebarOpen" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="pl-11 pt-1.5 space-y-1 text-xs">
                            <a href="{{ route('admin.users.index', ['tab' => 'staff']) }}" class="block px-3 py-2 rounded-lg transition-all duration-150 {{ $isUsersActive && $currentUserTab === 'staff' ? 'text-blue-400 font-semibold bg-slate-800/80 shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/40 hover:translate-x-1' }}">
                                Petugas
                            </a>
                            <a href="{{ route('admin.users.index', ['tab' => 'member']) }}" class="block px-3 py-2 rounded-lg transition-all duration-150 {{ $isUsersActive && $currentUserTab === 'member' ? 'text-blue-400 font-semibold bg-slate-800/80 shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/40 hover:translate-x-1' }}">
                                Member
                            </a>
                        </div>
                    </div>
                @else
                    <a href="{{ route('admin.users.index', ['tab' => 'member']) }}" title="Member" class="group relative flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ $isUsersActive ? 'bg-gradient-to-r from-blue-600 to-blue-700 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800/80 hover:text-white text-slate-400 hover:translate-x-1' }}">
                        @if($isUsersActive)
                        <span class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-5 bg-white rounded-r-full"></span>
                        @endif
                        <svg class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                        <span class="transition-opacity duration-300 whitespace-nowrap" :class="sidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">Member</span>
                    </a>
                @endif
            </div>

            <!-- User Footer di Sidebar -->
            <div class="p-4 border-t border-slate-800 flex items-center justify-between shrink-0 bg-slate-950/60 overflow-hidden">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white text-xs font-bold inline-flex items-center justify-center shrink-0 shadow-md">
                        {{ $initials ?: 'U' }}
                    </span>
                    <div class="truncate transition-opacity duration-300" :class="sidebarOpen ? 'opacity-100' : 'opacity-0 hidden'">
                        <p class="text-xs font-bold text-white truncate">{{ $displayName }}</p>
                        <p class="text-[10px] text-slate-400 uppercase tracking-wider font-semibold">{{ $userRole }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}" data-turbo="false" :class="sidebarOpen ? 'block' : 'hidden'">
                    @csrf
                    <button type="submit" class="p-2 rounded-xl bg-slate-800 hover:bg-rose-600 text-slate-300 hover:text-white transition-all duration-200 shadow-sm hover:shadow-rose-600/30 hover:scale-105 cursor-pointer" title="Log Out">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                    </button>
                </form>
            </div>
        </aside>
        @endif

        <!-- ================= KONTEN UTAMA DI KANAN ================= -->
        <div class="flex-1 flex flex-col transition-all duration-300 min-w-0" :class="{{ $isStaffOrAdmin ? "(sidebarOpen ? 'ml-64' : 'ml-20')" : "'ml-0'" }}">

            <!-- Top Navbar Horizontal -->
            <header class="sticky top-0 z-40 w-full min-h-16 bg-white/90 backdrop-blur-md border-b border-slate-200/80 flex items-center justify-between px-6 py-3 shadow-xs">

                <!-- Kiri Topbar: Tombol Toggle Sidebar & Judul Halaman -->
                <div class="flex items-center gap-4 min-w-0 flex-1">
                    @if($isStaffOrAdmin)
                    <button type="button" @click="sidebarOpen = !sidebarOpen" class="p-2 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-blue-600 transition-all duration-200 focus:outline-none shrink-0 cursor-pointer hover:scale-105 active:scale-95" title="Toggle Sidebar">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    @endif

                    @isset($header)
                    <div class="text-slate-800 font-semibold truncate">
                        {{ $header }}
                    </div>
                    @endisset
                </div>

                <!-- Kanan Topbar: Header Actions, Quick Access, Notifikasi, Fullscreen, Settings & Status -->
                <div class="flex items-center gap-2.5 shrink-0">
                    @isset($headerActions)
                    <div class="flex items-center gap-2 mr-1">
                        {{ $headerActions }}
                    </div>
                    @endisset

                    @if(!$isStaffOrAdmin)
                    <div class="hidden sm:flex items-center gap-4 text-sm font-medium mr-2">
                        <a href="{{ route('member.dashboard') }}" class="transition-colors hover:text-blue-600 {{ request()->routeIs('member.dashboard') ? 'text-blue-600 font-semibold' : 'text-slate-600' }}">Dashboard</a>
                        <a href="{{ route('member.books.index') }}" class="transition-colors hover:text-blue-600 {{ request()->routeIs('member.books.*') ? 'text-blue-600 font-semibold' : 'text-slate-600' }}">Katalog Buku</a>
                        <a href="{{ route('member.loans.history') }}" class="transition-colors hover:text-blue-600 {{ request()->routeIs('member.loans.*') ? 'text-blue-600 font-semibold' : 'text-slate-600' }}">Riwayat Pinjam</a>
                    </div>
                    @endif

                    <!-- ================= QUICK ACCESS DROPDOWN ================= -->
                    <div class="relative" x-data="{ quickAccessOpen: false }">
                        <button
                            type="button"
                            @click="quickAccessOpen = !quickAccessOpen"
                            @click.outside="quickAccessOpen = false"
                            class="p-2.5 rounded-xl border border-slate-200/80 bg-white hover:bg-slate-50 text-slate-600 hover:text-blue-600 transition-all duration-200 focus:outline-none shadow-xs hover:shadow-md hover:scale-105 active:scale-95 cursor-pointer"
                            title="Menu Cepat (Quick Access)">
                            <svg class="w-5 h-5 transition-transform duration-300" :class="{ 'rotate-90': quickAccessOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                            </svg>
                        </button>

                        <div
                            x-show="quickAccessOpen"
                            x-cloak
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-150"
                            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                            x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                            class="absolute right-0 mt-3 w-80 bg-white rounded-2xl shadow-2xl border border-slate-200/80 p-5 z-50 backdrop-blur-xl">
                            <div class="mb-4 pb-2 border-b border-slate-100 flex items-center justify-between">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-700">Quick Access</span>
                                <span class="text-[10px] bg-blue-50 text-blue-600 font-semibold px-2 py-0.5 rounded-full">Navigasi</span>
                            </div>

                            <div class="grid grid-cols-3 gap-3 text-center">
                                <a href="{{ $dashboardRoute }}" class="group p-3 rounded-xl bg-slate-50 hover:bg-blue-50 transition-all duration-200 flex flex-col items-center gap-2 hover:-translate-y-1 hover:shadow-md">
                                    <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 group-hover:bg-blue-600 group-hover:text-white transition-all duration-200 flex items-center justify-center shadow-xs">
                                        <svg class="w-5 h-5 transition-transform duration-200 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                        </svg>
                                    </div>
                                    <span class="text-[11px] font-semibold text-slate-700 group-hover:text-blue-600 truncate w-full">Dashboard</span>
                                </a>

                                <a href="{{ route('books.index') }}" class="group p-3 rounded-xl bg-slate-50 hover:bg-emerald-50 transition-all duration-200 flex flex-col items-center gap-2 hover:-translate-y-1 hover:shadow-md">
                                    <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white transition-all duration-200 flex items-center justify-center shadow-xs">
                                        <svg class="w-5 h-5 transition-transform duration-200 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                        </svg>
                                    </div>
                                    <span class="text-[11px] font-semibold text-slate-700 group-hover:text-emerald-600 truncate w-full">Katalog</span>
                                </a>

                                <a href="{{ route('ebooks.index') }}" class="group p-3 rounded-xl bg-slate-50 hover:bg-cyan-50 transition-all duration-200 flex flex-col items-center gap-2 hover:-translate-y-1 hover:shadow-md">
                                    <div class="w-10 h-10 rounded-xl bg-cyan-100 text-cyan-600 group-hover:bg-cyan-600 group-hover:text-white transition-all duration-200 flex items-center justify-center shadow-xs">
                                        <svg class="w-5 h-5 transition-transform duration-200 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                                        </svg>
                                    </div>
                                    <span class="text-[11px] font-semibold text-slate-700 group-hover:text-cyan-600 truncate w-full">E-Book</span>
                                </a>

                                @if($userRole === 'admin' || $userRole === 'petugas')
                                <a href="{{ route('admin.users.index', ['tab' => 'member']) }}" class="group p-3 rounded-xl bg-slate-50 hover:bg-amber-50 transition-all duration-200 flex flex-col items-center gap-2 hover:-translate-y-1 hover:shadow-md">
                                    <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-600 group-hover:bg-amber-600 group-hover:text-white transition-all duration-200 flex items-center justify-center shadow-xs">
                                        <svg class="w-5 h-5 transition-transform duration-200 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                        </svg>
                                    </div>
                                    <span class="text-[11px] font-semibold text-slate-700 group-hover:text-amber-600 truncate w-full">Member</span>
                                </a>
                                @endif

                                <a href="{{ route('loans.index') }}" class="group p-3 rounded-xl bg-slate-50 hover:bg-rose-50 transition-all duration-200 flex flex-col items-center gap-2 hover:-translate-y-1 hover:shadow-md">
                                    <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 group-hover:bg-rose-600 group-hover:text-white transition-all duration-200 flex items-center justify-center shadow-xs">
                                        <svg class="w-5 h-5 transition-transform duration-200 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012-2m-6 9l2 2 4-4" />
                                        </svg>
                                    </div>
                                    <span class="text-[11px] font-semibold text-slate-700 group-hover:text-rose-600 truncate w-full">Pinjaman</span>
                                </a>

                                <a href="{{ route('profile.edit') }}" class="group p-3 rounded-xl bg-slate-50 hover:bg-purple-50 transition-all duration-200 flex flex-col items-center gap-2 hover:-translate-y-1 hover:shadow-md">
                                    <div class="w-10 h-10 rounded-xl bg-purple-100 text-purple-600 group-hover:bg-purple-600 group-hover:text-white transition-all duration-200 flex items-center justify-center shadow-xs">
                                        <svg class="w-5 h-5 transition-transform duration-200 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                        </svg>
                                    </div>
                                    <span class="text-[11px] font-semibold text-slate-700 group-hover:text-purple-600 truncate w-full">Settings</span>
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
                            class="relative p-2.5 rounded-xl border border-slate-200/80 bg-white hover:bg-slate-50 text-slate-600 hover:text-blue-600 transition-all duration-200 focus:outline-none shadow-xs hover:shadow-md hover:scale-105 active:scale-95 cursor-pointer"
                            title="Notifikasi">
                            <svg class="w-5 h-5 transition-transform duration-200 hover:rotate-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            <span class="absolute -top-1 -right-1 w-5 h-5 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center shadow-md animate-pulse">
                                1
                            </span>
                        </button>

                        <div
                            x-show="notifOpen"
                            x-cloak
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-150"
                            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                            x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                            class="absolute right-0 mt-3 w-80 sm:w-96 bg-white rounded-2xl shadow-2xl border border-slate-200/80 overflow-hidden z-50 backdrop-blur-xl">
                            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold uppercase tracking-wider text-slate-700">Notifikasi</span>
                                    <span class="rounded-full bg-blue-100 text-blue-600 px-2 py-0.5 text-[10px] font-bold">Terbaru</span>
                                </div>
                                <span class="text-[11px] font-semibold text-slate-400">Sistem Aktif</span>
                            </div>

                            <div class="divide-y divide-slate-100 max-h-80 overflow-y-auto text-left">
                                <div class="p-4 hover:bg-slate-50 transition-colors duration-150 cursor-pointer">
                                    <div class="flex items-start gap-3">
                                        <span class="w-8 h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        </span>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-xs font-semibold text-slate-800">Selamat Datang di Sistem</p>
                                            <p class="text-[11px] text-slate-500 truncate">Sistem perpustakaan digital siap digunakan untuk sirkulasi dan katalog.</p>
                                            <p class="text-[10px] text-slate-400 mt-1">Hari ini</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="p-3 border-t border-slate-100 text-center bg-slate-50/50">
                                <span class="text-xs font-medium text-slate-500">Semua notifikasi telah dibaca</span>
                            </div>
                        </div>
                    </div>

                    <!-- ================= TOMBOL FULLSCREEN ================= -->
                    <button
                        type="button"
                        @click="toggleFullscreen()"
                        :title="isFullscreen ? 'Keluar Mode Layar Penuh' : 'Mode Layar Penuh (Fullscreen)'"
                        class="p-2.5 rounded-xl border border-slate-200/80 bg-white hover:bg-blue-50 text-slate-600 hover:text-blue-600 transition-all duration-200 focus:outline-none shadow-xs hover:shadow-md hover:scale-105 active:scale-95 cursor-pointer">
                        <svg x-show="!isFullscreen" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                        </svg>
                        <svg x-show="isFullscreen" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 9V4.5M9 9H4.5M9 9L3.75 3.75M9 15v4.5M9 15H4.5M9 15l-5.25 5.25M15 9h4.5M15 9V4.5M15 9l5.25-5.25M15 15h4.5M15 15v4.5m0-4.5l5.25 5.25" />
                        </svg>
                    </button>

                    <!-- ================= TOMBOL SETTINGS / PENGATURAN AKUN ================= -->
                    <a
                        href="{{ route('profile.edit') }}"
                        class="p-2.5 rounded-xl border border-slate-200/80 bg-white hover:bg-purple-50 text-slate-600 hover:text-purple-600 transition-all duration-200 focus:outline-none shadow-xs hover:shadow-md hover:scale-105 active:scale-95"
                        title="Pengaturan Akun (Settings)">
                        <svg class="w-5 h-5 transition-transform duration-300 hover:rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </a>

                    <!-- Status Online -->
                    <span class="hidden sm:inline-flex items-center px-2.5 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200/60 text-xs font-semibold shadow-xs">
                        Online
                    </span>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 w-full max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
                {{ $slot }}
            </main>

            <!-- Footer -->
            <footer class="mt-auto border-t border-slate-200/80 bg-white/90 py-6">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs sm:text-sm text-slate-500">
                    <p>
                        &copy; {{ date('Y') }}
                        {{ config('app.name', 'Perpustakaan Digital') }}.
                        {{ __('Seluruh hak cipta dilindungi.') }}
                    </p>
                    <p class="text-xs text-slate-400">
                        {{ __('Sistem Perpustakaan Digital & Katalog') }}
                    </p>
                </div>
            </footer>

        </div>

    </div>

</body>

</html>