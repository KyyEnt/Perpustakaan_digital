<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard Petugas') }}
        </h2>
    </x-slot>

    <!-- Tombol Aksi Cepat di Kanan Topbar -->
    <x-slot name="headerActions">
        <a href="{{ route('petugas.loans.index') }}"
           class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-3.5 py-2 text-xs font-semibold uppercase tracking-wider text-white shadow-xs hover:bg-blue-700 transition cursor-pointer">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Catat Peminjaman</span>
        </a>

        <a href="{{ route('admin.member.requests') }}"
           class="inline-flex items-center gap-2 rounded-xl bg-amber-500 px-3.5 py-2 text-xs font-semibold uppercase tracking-wider text-white shadow-xs hover:bg-amber-600 transition cursor-pointer">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>Persetujuan Member</span>
            @if(isset($pendingCount) && $pendingCount > 0)
                <span class="rounded-full bg-white/20 px-2 py-0.5 text-[10px] font-bold text-white">
                    {{ $pendingCount }}
                </span>
            @endif
        </a>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            
            <!-- Banner Selamat Datang yang Elegan -->
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-blue-600 via-indigo-600 to-sky-600 p-6 sm:p-8 text-white shadow-lg">
                <div class="relative z-10 max-w-2xl">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/25 px-3 py-1 text-xs font-semibold backdrop-blur-md mb-3">
                        <span class="h-2 w-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        Panel Operasional Aktif
                    </span>
                    <h3 class="text-xl sm:text-2xl font-bold tracking-tight">
                        Selamat Datang, {{ Auth::user()->nama ?? Auth::user()->name }}! 👋
                    </h3>
                    <p class="mt-2 text-sm sm:text-base text-blue-100 leading-relaxed">
                        Kelola sirkulasi buku, validasi pendaftaran anggota baru, dan pantau aktivitas perpustakaan dengan cepat melalui panel kontrol di bawah ini.
                    </p>
                </div>
                <!-- Efek Dekorasi Background -->
                <div class="absolute right-0 top-0 -mt-10 -mr-10 h-64 w-64 rounded-full bg-white/10 blur-3xl pointer-events-none"></div>
            </div>

            <!-- Kartu Statistik Cepat (Metrics Cards) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Card 1 -->
                <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Peminjaman Aktif</p>
                        <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ $activeLoansCount ?? '0' }}</p>
                        <p class="mt-1 text-xs text-emerald-600 font-semibold flex items-center gap-1">Sedang dipinjam member</p>
                    </div>
                    <span class="h-12 w-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                    </span>
                </div>

                <!-- Card 2 -->
                <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Menunggu Persetujuan</p>
                        <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ $pendingCount ?? '0' }}</p>
                        <p class="mt-1 text-xs text-amber-600 font-semibold flex items-center gap-1">Pendaftaran member baru</p>
                    </div>
                    <span class="h-12 w-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                    </span>
                </div>

                <!-- Card 3 -->
                <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Katalog Buku</p>
                        <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ $totalBooksCount ?? '0' }}</p>
                        <p class="mt-1 text-xs text-indigo-600 font-semibold flex items-center gap-1">Judul buku terdaftar</p>
                    </div>
                    <span class="h-12 w-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    </span>
                </div>

                <!-- Card 4 -->
                <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Status Sistem</p>
                        <p class="mt-1.5 text-xl font-extrabold text-emerald-600">Online</p>
                        <p class="mt-1 text-xs text-slate-500 font-medium">Server & Database normal</p>
                    </div>
                    <span class="h-12 w-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </span>
                </div>
            </div>

            <!-- Menu Akses Navigasi Utama -->
            <div class="bg-white shadow-xs sm:rounded-2xl border border-slate-200/80 p-6 space-y-4">
                <div class="border-b border-slate-100 pb-4">
                    <h3 class="text-base font-bold text-slate-900">Menu Utama Pengelolaan</h3>
                    <p class="text-xs text-slate-500">Pilih menu di bawah ini untuk mulai mengoperasikan sistem perpustakaan.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Menu 1 -->
                    <a href="{{ route('petugas.loans.index') }}" class="group p-5 rounded-xl bg-slate-50 hover:bg-blue-50/70 border border-slate-200/60 hover:border-blue-200 transition flex flex-col justify-between gap-4">
                        <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 group-hover:bg-blue-600 group-hover:text-white transition flex items-center justify-center shadow-xs">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012-2m-6 9l2 2 4-4"/></svg>
                        </div>
                        <div>
                            <h4 class="font-bold text-slate-800 group-hover:text-blue-700 text-sm">Peminjaman Buku</h4>
                            <p class="text-xs text-slate-500 mt-1">Catat transaksi pinjam dan pantau masa tenggat.</p>
                        </div>
                    </a>

                    <!-- Menu 2 -->
                    <a href="{{ route('petugas.returns.index') }}" class="group p-5 rounded-xl bg-slate-50 hover:bg-emerald-50/70 border border-slate-200/60 hover:border-emerald-200 transition flex flex-col justify-between gap-4">
                        <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white transition flex items-center justify-center shadow-xs">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3"/></svg>
                        </div>
                        <div>
                            <h4 class="font-bold text-slate-800 group-hover:text-emerald-700 text-sm">Pengembalian Buku</h4>
                            <p class="text-xs text-slate-500 mt-1">Proses pengembalian buku dan perhitungan denda.</p>
                        </div>
                    </a>

                    <!-- Menu 3 -->
                    <a href="{{ route('books.index') }}" class="group p-5 rounded-xl bg-slate-50 hover:bg-purple-50/70 border border-slate-200/60 hover:border-purple-200 transition flex flex-col justify-between gap-4">
                        <div class="w-10 h-10 rounded-xl bg-purple-100 text-purple-600 group-hover:bg-purple-600 group-hover:text-white transition flex items-center justify-center shadow-xs">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                        </div>
                        <div>
                            <h4 class="font-bold text-slate-800 group-hover:text-purple-700 text-sm">Kelola Buku & Stok</h4>
                            <p class="text-xs text-slate-500 mt-1">Tambah katalog baru atau perbarui data eksemplar.</p>
                        </div>
                    </a>

                    <!-- Menu 4 -->
                    <a href="{{ route('admin.member.requests') }}" class="group p-5 rounded-xl bg-slate-50 hover:bg-amber-50/70 border border-slate-200/60 hover:border-amber-200 transition flex flex-col justify-between gap-4">
                        <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-600 group-hover:bg-amber-600 group-hover:text-white transition flex items-center justify-center shadow-xs">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        </div>
                        <div>
                            <h4 class="font-bold text-slate-800 group-hover:text-amber-700 text-sm">Persetujuan Member</h4>
                            <p class="text-xs text-slate-500 mt-1">Tinjau dan setujui pendaftaran anggota baru.</p>
                        </div>
                    </a>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>