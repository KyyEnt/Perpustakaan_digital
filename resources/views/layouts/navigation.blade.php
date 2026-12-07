@php
    $authUser = Auth::user();
    $displayName = $authUser?->nama ?? $authUser?->name ?? __('Pengguna');
    $initials = collect(preg_split('/\s+/', trim($displayName)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
        
    $userRole = $authUser?->role?->role ?? ''; // Ambil nama role ('admin', 'petugas', 'anggota')

    $isCirculationActive = request()->routeIs(['loans.*', 'returns.*', 'fines.*']);
    $isMasterActive = request()->routeIs(['authors.*', 'publishers.*', 'categories.*', 'racks.*']);
@endphp

<nav x-data="{ open: false }" class="w-full">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16 gap-4">
            <!-- Kiri: Brand & Menu -->
            <div class="flex items-center gap-6 min-w-0">
                <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-3 shrink-0 group focus:outline-none">
                    <span class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center shadow-xs group-hover:bg-blue-700 transition-colors">
                        <x-application-logo class="block h-5 w-auto fill-current" />
                    </span>
                    <span class="leading-tight">
                        <span class="block text-sm font-bold tracking-tight text-slate-900 group-hover:text-blue-600 transition-colors">
                            {{ config('app.name', 'Perpustakaan Digital') }}
                        </span>
                        <span class="hidden md:block text-[11px] font-medium text-slate-400">
                            {{ __('Katalog & Layanan Literasi') }}
                        </span>
                    </span>
                </a>

                <!-- Desktop Navigation Links -->
                <div class="hidden sm:flex items-center gap-1.5">
                    
                    {{-- 1. MENU UNTUK ADMIN & PETUGAS --}}
                    @if(in_array($userRole, ['admin', 'petugas']))
                        <a
                            href="{{ route('dashboard') }}"
                            class="inline-flex items-center px-3.5 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-600 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100/80' }}"
                        >
                            {{ __('Dashboard') }}
                        </a>

                        <a
                            href="{{ route('books.index') }}"
                            class="inline-flex items-center px-3.5 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('books.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100/80' }}"
                        >
                            {{ __('Katalog') }}
                        </a>

                        <a
                            href="{{ route('copies.index') }}"
                            class="inline-flex items-center px-3.5 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('copies.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100/80' }}"
                        >
                            {{ __('Eksemplar') }}
                        </a>

                        <a
                            href="{{ route('ebooks.index') }}"
                            class="inline-flex items-center px-3.5 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('ebooks.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100/80' }}"
                        >
                            {{ __('E-Book') }}
                        </a>

                        <!-- Dropdown Sirkulasi -->
                        <x-dropdown align="left" width="48">
                            <x-slot name="trigger">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-sm transition-colors cursor-pointer focus:outline-none {{ $isCirculationActive ? 'bg-blue-50 text-blue-600 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100/80' }}"
                                >
                                    <span>{{ __('Sirkulasi') }}</span>
                                    <svg class="w-4 h-4 {{ $isCirculationActive ? 'text-blue-600' : 'text-slate-400' }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <div class="py-1">
                                    <x-dropdown-link
                                        :href="route('loans.index')"
                                        class="{{ request()->routeIs('loans.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-700 hover:bg-blue-50 hover:text-blue-600' }}"
                                    >
                                        {{ __('Peminjaman') }}
                                    </x-dropdown-link>
                                    <x-dropdown-link
                                        :href="route('returns.index')"
                                        class="{{ request()->routeIs('returns.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-700 hover:bg-blue-50 hover:text-blue-600' }}"
                                    >
                                        {{ __('Pengembalian') }}
                                    </x-dropdown-link>
                                    <x-dropdown-link
                                        :href="route('fines.index')"
                                        class="{{ request()->routeIs('fines.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-700 hover:bg-blue-50 hover:text-blue-600' }}"
                                    >
                                        {{ __('Denda') }}
                                    </x-dropdown-link>
                                </div>
                            </x-slot>
                        </x-dropdown>

                        <!-- Dropdown Master -->
                        <x-dropdown align="left" width="48">
                            <x-slot name="trigger">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-sm transition-colors cursor-pointer focus:outline-none {{ $isMasterActive ? 'bg-blue-50 text-blue-600 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100/80' }}"
                                >
                                    <span>{{ __('Master') }}</span>
                                    <svg class="w-4 h-4 {{ $isMasterActive ? 'text-blue-600' : 'text-slate-400' }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <div class="py-1">
                                    <x-dropdown-link
                                        :href="route('authors.index')"
                                        class="{{ request()->routeIs('authors.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-700 hover:bg-blue-50 hover:text-blue-600' }}"
                                    >
                                        {{ __('Penulis') }}
                                    </x-dropdown-link>
                                    <x-dropdown-link
                                        :href="route('publishers.index')"
                                        class="{{ request()->routeIs('publishers.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-700 hover:bg-blue-50 hover:text-blue-600' }}"
                                    >
                                        {{ __('Penerbit') }}
                                    </x-dropdown-link>
                                    <x-dropdown-link
                                        :href="route('categories.index')"
                                        class="{{ request()->routeIs('categories.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-700 hover:bg-blue-50 hover:text-blue-600' }}"
                                    >
                                        {{ __('Kategori') }}
                                    </x-dropdown-link>
                                    <x-dropdown-link
                                        :href="route('racks.index')"
                                        class="{{ request()->routeIs('racks.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-700 hover:bg-blue-50 hover:text-blue-600' }}"
                                    >
                                        {{ __('Rak') }}
                                    </x-dropdown-link>
                                </div>
                            </x-slot>
                        </x-dropdown>

                        <a
                            href="{{ route('admin.users.index') }}"
                            class="inline-flex items-center px-3.5 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('admin.users.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100/80' }}"
                        >
                            {{ __('Pengguna') }}
                        </a>
                    @endif

                    {{-- 2. MENU KHUSUS MEMBER / ANGGOTA --}}
                    @if($userRole === 'anggota')
                        <a
                            href="{{ route('member.dashboard') }}"
                            class="inline-flex items-center px-3.5 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('member.dashboard') ? 'bg-blue-50 text-blue-600 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100/80' }}"
                        >
                            {{ __('Dashboard') }}
                        </a>

                        <a
                            href="{{ route('member.books.index') }}"
                            class="inline-flex items-center px-3.5 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('member.books.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100/80' }}"
                        >
                            {{ __('Katalog Buku') }}
                        </a>

                        <a
                            href="{{ route('member.loans.history') }}"
                            class="inline-flex items-center px-3.5 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('member.loans.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100/80' }}"
                        >
                            {{ __('Riwayat Pinjam') }}
                        </a>
                    @endif

                </div>
            </div>

            <!-- Kanan: Profil User Dropdown -->
            <div class="hidden sm:flex sm:items-center shrink-0">
                <x-dropdown align="right" width="56">
                    <x-slot name="trigger">
                        <button
                            type="button"
                            class="inline-flex items-center gap-2.5 px-2.5 py-1.5 rounded-xl border border-slate-200/90 bg-white hover:border-blue-300 hover:bg-slate-50 text-sm font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-600/20 transition cursor-pointer"
                        >
                            <span class="w-7 h-7 rounded-lg bg-blue-600 text-white text-[11px] font-bold tracking-wide inline-flex items-center justify-center shrink-0">
                                {{ $initials ?: 'U' }}
                            </span>
                            <span class="max-w-[140px] truncate text-slate-800">{{ $displayName }}</span>
                            <svg class="w-4 h-4 text-slate-400 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <div class="px-3.5 py-2.5 border-b border-slate-100">
                            <p class="text-xs font-semibold text-slate-900 truncate">{{ $displayName }}</p>
                            <p class="text-[11px] text-slate-400 truncate">{{ $authUser?->email }}</p>
                        </div>

                        <div class="py-1">
                            <x-dropdown-link :href="route('profile.edit')" class="text-slate-700 hover:bg-blue-50 hover:text-blue-600">
                                {{ __('Profile') }}
                            </x-dropdown-link>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-dropdown-link
                                    :href="route('logout')"
                                    class="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                    onclick="event.preventDefault(); this.closest('form').submit();"
                                >
                                    {{ __('Log Out') }}
                                </x-dropdown-link>
                            </form>
                        </div>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger Mobile -->
            <div class="flex items-center sm:hidden">
                <button
                    type="button"
                    @click="open = ! open"
                    class="inline-flex items-center justify-center p-2 rounded-xl text-slate-500 hover:text-slate-800 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-600/20 transition"
                >
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu (Mobile) -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden border-t border-slate-200/80 bg-white">
        <div x-data="{ circulationOpen: {{ $isCirculationActive ? 'true' : 'false' }}, masterOpen: {{ $isMasterActive ? 'true' : 'false' }} }" class="pt-2 pb-3 px-3 space-y-1">
            
            {{-- MENU MOBILE UNTUK ADMIN & PETUGAS --}}
            @if(in_array($userRole, ['admin', 'petugas']))
                <a
                    href="{{ route('dashboard') }}"
                    class="block px-3.5 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                >
                    {{ __('Dashboard') }}
                </a>

                <a
                    href="{{ route('books.index') }}"
                    class="block px-3.5 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('books.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                >
                    {{ __('Katalog') }}
                </a>

                <a
                    href="{{ route('copies.index') }}"
                    class="block px-3.5 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('copies.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                >
                    {{ __('Eksemplar') }}
                </a>

                <a
                    href="{{ route('ebooks.index') }}"
                    class="block px-3.5 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('ebooks.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                >
                    {{ __('E-Book') }}
                </a>

                <!-- Accordion Sirkulasi Mobile -->
                <div>
                    <button
                        type="button"
                        @click="circulationOpen = ! circulationOpen"
                        class="w-full flex items-center justify-between px-3.5 py-2 rounded-lg text-sm transition-colors {{ $isCirculationActive ? 'bg-blue-50 text-blue-600 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                    >
                        <span>{{ __('Sirkulasi') }}</span>
                        <svg class="w-4 h-4 transition-transform" :class="{ 'rotate-180': circulationOpen }" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                        </svg>
                    </button>

                    <div x-show="circulationOpen" x-cloak class="mt-1 pl-4 space-y-1">
                        <a
                            href="{{ route('loans.index') }}"
                            class="block px-3.5 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('loans.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                        >
                            {{ __('Peminjaman') }}
                        </a>
                        <a
                            href="{{ route('returns.index') }}"
                            class="block px-3.5 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('returns.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                        >
                            {{ __('Pengembalian') }}
                        </a>
                        <a
                            href="{{ route('fines.index') }}"
                            class="block px-3.5 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('fines.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                        >
                            {{ __('Denda') }}
                        </a>
                    </div>
                </div>

                <!-- Accordion Master Mobile -->
                <div>
                    <button
                        type="button"
                        @click="masterOpen = ! masterOpen"
                        class="w-full flex items-center justify-between px-3.5 py-2 rounded-lg text-sm transition-colors {{ $isMasterActive ? 'bg-blue-50 text-blue-600 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                    >
                        <span>{{ __('Master') }}</span>
                        <svg class="w-4 h-4 transition-transform" :class="{ 'rotate-180': masterOpen }" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                        </svg>
                    </button>

                    <div x-show="masterOpen" x-cloak class="mt-1 pl-4 space-y-1">
                        <a
                            href="{{ route('authors.index') }}"
                            class="block px-3.5 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('authors.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                        >
                            {{ __('Penulis') }}
                        </a>
                        <a
                            href="{{ route('publishers.index') }}"
                            class="block px-3.5 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('publishers.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                        >
                            {{ __('Penerbit') }}
                        </a>
                        <a
                            href="{{ route('categories.index') }}"
                            class="block px-3.5 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('categories.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                        >
                            {{ __('Kategori') }}
                        </a>
                        <a
                            href="{{ route('racks.index') }}"
                            class="block px-3.5 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('racks.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                        >
                            {{ __('Rak') }}
                        </a>
                    </div>
                </div>

                <a
                    href="{{ route('admin.users.index') }}"
                    class="block px-3.5 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('admin.users.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                >
                    {{ __('Pengguna') }}
                </a>
            @endif

            {{-- MENU MOBILE KHUSUS MEMBER / ANGGOTA --}}
            @if($userRole === 'anggota')
                <a
                    href="{{ route('member.dashboard') }}"
                    class="block px-3.5 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('member.dashboard') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                >
                    {{ __('Dashboard') }}
                </a>

                <a
                    href="{{ route('member.books.index') }}"
                    class="block px-3.5 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('member.books.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                >
                    {{ __('Katalog Buku') }}
                </a>

                <a
                    href="{{ route('member.loans.history') }}"
                    class="block px-3.5 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('member.loans.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                >
                    {{ __('Riwayat Pinjam') }}
                </a>
            @endif

        </div>

        <div class="pt-3 pb-3 border-t border-slate-200/70 px-4">
            <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl bg-blue-600 text-white text-xs font-bold inline-flex items-center justify-center shrink-0">
                    {{ $initials ?: 'U' }}
                </span>
                <div class="min-w-0">
                    <div class="font-semibold text-sm text-slate-800 truncate">{{ $displayName }}</div>
                    <div class="font-medium text-xs text-slate-500 truncate">{{ $authUser?->email }}</div>
                </div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')" class="rounded-lg text-slate-700 hover:bg-blue-50 hover:text-blue-600">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-responsive-nav-link
                        :href="route('logout')"
                        class="rounded-lg text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                        onclick="event.preventDefault(); this.closest('form').submit();"
                    >
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>