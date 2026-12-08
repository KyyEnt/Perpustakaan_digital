<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Perpustakaan Digital') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- SweetAlert2 CDN -->
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

        <!-- Alpine.js (Jika belum dimuat via Vite) -->
        <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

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
            [x-cloak] { display: none !important; }
        </style>
    </head>

    <body class="font-sans antialiased bg-slate-100 text-slate-800 selection:bg-blue-600 selection:text-white overflow-x-hidden">

        @php
            $authUser = Auth::user();
            $displayName = $authUser?->nama ?? $authUser?->name ?? __('Pengguna');
            $initials = collect(preg_split('/\s+/', trim($displayName)))
                ->filter()
                ->take(2)
                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                ->implode('');
                
            $userRole = $authUser?->role?->role ?? '';
            $isStaffOrAdmin = in_array($userRole, ['admin', 'petugas']);

            $isCirculationActive = request()->routeIs(['loans.*', 'returns.*', 'fines.*']);
            $isMasterActive = request()->routeIs(['authors.*', 'publishers.*', 'categories.*', 'racks.*']);
        @endphp

        <div id="app-shell" class="app-shell min-h-screen flex">

            @if($isStaffOrAdmin)
                <!-- ================= SIDEBAR KIRI (ADMIN & PETUGAS) ================= -->
                <aside class="w-64 bg-slate-900 text-slate-300 flex flex-col fixed inset-y-0 left-0 z-50 border-r border-slate-800">
                    <!-- Brand / Logo Header -->
                    <div class="h-16 flex items-center px-6 border-b border-slate-800 text-white font-bold text-lg tracking-wider shrink-0 gap-3">
                        <span class="w-8 h-8 rounded-lg bg-blue-600 text-white flex items-center justify-center">
                            <x-application-logo class="block h-4 w-auto fill-current" />
                        </span>
                        <span class="truncate">{{ $userRole === 'admin' ? 'ModernAdmin' : 'PetugasPanel' }}</span>
                    </div>

                    <!-- Navigation Links Sidebar -->
                    <div class="flex-1 overflow-y-auto py-4 px-3 space-y-1.5 text-sm font-medium" 
                         x-data="{ circulationOpen: {{ $isCirculationActive ? 'true' : 'false' }}, masterOpen: {{ $isMasterActive ? 'true' : 'false' }} }">
                        
                        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                            <span>Dashboard</span>
                        </a>

                        <a href="{{ route('books.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('books.*') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            <span>Katalog</span>
                        </a>

                        <a href="{{ route('copies.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('copies.*') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                            <span>Eksemplar</span>
                        </a>

                        <a href="{{ route('ebooks.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('ebooks.*') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg>
                            <span>E-Book</span>
                        </a>

                        <!-- Menu Sirkulasi (Accordion) -->
                        <div>
                            <button @click="circulationOpen = !circulationOpen" class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition {{ $isCirculationActive ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800 hover:text-white' }}">
                                <div class="flex items-center gap-3">
                                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                                    <span>Sirkulasi</span>
                                </div>
                                <svg class="w-4 h-4 transition-transform" :class="{ 'rotate-180': circulationOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="circulationOpen" x-cloak class="pl-9 pt-1 space-y-1 text-xs">
                                <a href="{{ route('loans.index') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs('loans.*') ? 'text-blue-400 font-semibold bg-slate-800/50' : 'text-slate-400 hover:text-white' }}">Peminjaman</a>
                                <a href="{{ route('returns.index') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs('returns.*') ? 'text-blue-400 font-semibold bg-slate-800/50' : 'text-slate-400 hover:text-white' }}">Pengembalian</a>
                                <a href="{{ route('fines.index') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs('fines.*') ? 'text-blue-400 font-semibold bg-slate-800/50' : 'text-slate-400 hover:text-white' }}">Denda</a>
                            </div>
                        </div>

                        <!-- Menu Master Data (Accordion) -->
                        <div>
                            <button @click="masterOpen = !masterOpen" class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition {{ $isMasterActive ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800 hover:text-white' }}">
                                <div class="flex items-center gap-3">
                                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/></svg>
                                    <span>Master Data</span>
                                </div>
                                <svg class="w-4 h-4 transition-transform" :class="{ 'rotate-180': masterOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="masterOpen" x-cloak class="pl-9 pt-1 space-y-1 text-xs">
                                <a href="{{ route('authors.index') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs('authors.*') ? 'text-blue-400 font-semibold bg-slate-800/50' : 'text-slate-400 hover:text-white' }}">Penulis</a>
                                <a href="{{ route('publishers.index') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs('publishers.*') ? 'text-blue-400 font-semibold bg-slate-800/50' : 'text-slate-400 hover:text-white' }}">Penerbit</a>
                                <a href="{{ route('categories.index') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs('categories.*') ? 'text-blue-400 font-semibold bg-slate-800/50' : 'text-slate-400 hover:text-white' }}">Kategori</a>
                                <a href="{{ route('racks.index') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs('racks.*') ? 'text-blue-400 font-semibold bg-slate-800/50' : 'text-slate-400 hover:text-white' }}">Rak</a>
                            </div>
                        </div>

                        <!-- Menu Pengguna -->
                        <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.users.*') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                            <span>Pengguna</span>
                        </a>
                    </div>

                    <!-- User Footer di Sidebar -->
                    <div class="p-4 border-t border-slate-800 flex items-center justify-between shrink-0 bg-slate-950/50">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-8 h-8 rounded-lg bg-blue-600 text-white text-xs font-bold inline-flex items-center justify-center shrink-0">
                                {{ $initials ?: 'U' }}
                            </span>
                            <div class="truncate">
                                <p class="text-xs font-bold text-white truncate">{{ $displayName }}</p>
                                <p class="text-[10px] text-slate-400 uppercase tracking-wider">{{ $userRole }}</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="p-2 rounded-lg bg-slate-800 hover:bg-rose-600 text-slate-300 hover:text-white transition" title="Log Out">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                            </button>
                        </form>
                    </div>
                </aside>
            @endif

            <!-- ================= KONTEN UTAMA DI KANAN ================= -->
            <div class="flex-1 flex flex-col {{ $isStaffOrAdmin ? 'ml-64' : '' }}">

                <!-- Top Navbar (Horizontal untuk Member, atau Minimal Header Bar untuk Admin/Petugas) -->
                <header class="sticky top-0 z-40 w-full h-16 bg-white/95 backdrop-blur-md border-b border-slate-200 flex items-center justify-between px-6">
                    <div class="text-lg font-bold tracking-tight text-slate-900">
                        @isset($header)
                            {{ $header }}
                        @else
                            {{ config('app.name', 'Perpustakaan Digital') }}
                        @endisset
                    </div>

                    <!-- Jika user adalah Member (Anggota), tampilkan navigasi atas mereka di sini -->
                    @if(!$isStaffOrAdmin)
                        <div class="hidden sm:flex items-center gap-4 text-sm font-medium">
                            <a href="{{ route('member.dashboard') }}" class="{{ request()->routeIs('member.dashboard') ? 'text-blue-600 font-semibold' : 'text-slate-600 hover:text-slate-900' }}">Dashboard</a>
                            <a href="{{ route('member.books.index') }}" class="{{ request()->routeIs('member.books.*') ? 'text-blue-600 font-semibold' : 'text-slate-600 hover:text-slate-900' }}">Katalog Buku</a>
                            <a href="{{ route('member.loans.history') }}" class="{{ request()->routeIs('member.loans.*') ? 'text-blue-600 font-semibold' : 'text-slate-600 hover:text-slate-900' }}">Riwayat Pinjam</a>
                        </div>
                    @else
                        <div class="text-xs text-slate-500 font-medium">
                            Panel Akses Staf Perpustakaan
                        </div>
                    @endif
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