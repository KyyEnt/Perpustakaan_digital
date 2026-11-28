@php
    $user = Auth::user();
    $userName = $user?->nama ?? $user?->name ?? __('Anggota');
    $now = \Carbon\Carbon::now()->locale('id');
    $todayLabel = $now->translatedFormat('l, d F Y');
    $hour = (int) $now->format('H');
    $greeting = match (true) {
        $hour < 11 => 'Selamat pagi',
        $hour < 15 => 'Selamat siang',
        $hour < 18 => 'Selamat sore',
        default => 'Selamat malam',
    };
    $stats = $stats ?? [
        'total_books' => 0,
        'available_stock' => 0,
        'categories' => 0,
        'ebooks' => 0,
    ];
    $recentBooks = $recentBooks ?? collect();
    $canCreate = \Illuminate\Support\Facades\Route::has('books.create');

    $statCards = [
        ['label' => 'Judul Buku', 'value' => $stats['total_books'] ?? 0, 'note' => 'Terdaftar di katalog',
         'tone' => 'bg-blue-50 text-blue-600', 'bar' => 'bg-blue-500',
         'icon' => 'M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25'],
        ['label' => 'Stok Tersedia', 'value' => $stats['available_stock'] ?? 0, 'note' => 'Eksemplar siap dipinjam',
         'tone' => 'bg-emerald-50 text-emerald-600', 'bar' => 'bg-emerald-500',
         'icon' => 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['label' => 'Kategori', 'value' => $stats['categories'] ?? 0, 'note' => 'Kelompok koleksi',
         'tone' => 'bg-violet-50 text-violet-600', 'bar' => 'bg-violet-500',
         'icon' => 'M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z'],
        ['label' => 'E-Book', 'value' => $stats['ebooks'] ?? 0, 'note' => 'Bahan digital',
         'tone' => 'bg-amber-50 text-amber-600', 'bar' => 'bg-amber-500',
         'icon' => 'M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3'],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-xl font-bold tracking-tight text-slate-900">{{ __('Dashboard') }}</h2>
            <span class="inline-flex self-start items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-medium text-slate-600 shadow-sm sm:self-auto">
                <svg class="h-3.5 w-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" /></svg>
                {{ $todayLabel }}
            </span>
        </div>
    </x-slot>

    <div class="space-y-8 pb-6">

        {{-- HERO --}}
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-900 px-6 py-8 text-white shadow-xl shadow-slate-900/10 sm:px-10 sm:py-10">
            <div class="pointer-events-none absolute -right-24 -top-28 h-72 w-72 rounded-full bg-blue-500/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-1/3 h-64 w-64 rounded-full bg-indigo-400/20 blur-3xl"></div>

            <div class="relative grid gap-8 lg:grid-cols-[1.2fr_1fr] lg:items-center">
                <div class="space-y-4">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/10 px-3 py-1 text-xs font-semibold text-blue-100">
                        <span class="relative flex h-2 w-2">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-400"></span>
                        </span>
                        {{ __('Sesi Aktif') }}
                    </span>
                    <div>
                        <p class="text-sm font-medium text-slate-300">{{ $greeting }},</p>
                        <h1 class="mt-1 text-3xl font-bold tracking-tight sm:text-4xl">{{ $userName }}</h1>
                    </div>
                    <p class="max-w-md text-sm leading-6 text-slate-300">
                        {{ __('Kelola koleksi, pantau ketersediaan, dan buka katalog perpustakaan dari satu tempat.') }}
                    </p>
                </div>

                <div class="space-y-4">
                    <form action="{{ route('books.index') }}" method="GET" class="relative">
                        <label for="dashboard-search" class="sr-only">{{ __('Cari buku') }}</label>
                        <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.35-5.15a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" /></svg>
                        <input id="dashboard-search" type="text" name="search" placeholder="{{ __('Cari judul, penulis, atau kategori...') }}"
                               class="w-full rounded-2xl border-0 bg-white py-3.5 pl-12 pr-28 text-sm text-slate-900 shadow-lg placeholder:text-slate-400 focus:ring-2 focus:ring-blue-400">
                        <button type="submit" class="absolute right-2 top-1/2 -translate-y-1/2 rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-500">
                            {{ __('Cari') }}
                        </button>
                    </form>

                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('books.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2.5 text-sm font-semibold text-white ring-1 ring-white/20 transition hover:bg-white/25">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" /></svg>
                            {{ __('Buka Katalog') }}
                        </a>
                        @if ($canCreate)
                            <a href="{{ route('books.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-500">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                                {{ __('Tambah Buku') }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- STATISTIK --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($statCards as $card)
                <div class="group relative overflow-hidden rounded-2xl border border-slate-200/70 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                    <span class="absolute inset-x-0 top-0 h-1 {{ $card['bar'] }} opacity-80"></span>
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __($card['label']) }}</p>
                            <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900">{{ number_format($card['value']) }}</p>
                        </div>
                        <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl {{ $card['tone'] }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $card['icon'] }}" /></svg>
                        </span>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">{{ __($card['note']) }}</p>
                </div>
            @endforeach
        </section>

        {{-- KONTEN UTAMA --}}
        <section class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1.8fr)_minmax(280px,0.7fr)]">

            {{-- Buku Terbaru --}}
            <div class="rounded-3xl border border-slate-200/70 bg-white shadow-sm">
                <div class="flex items-center justify-between gap-4 px-6 pb-2 pt-6">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">{{ __('Buku Terbaru') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('Koleksi yang baru ditambahkan') }}</p>
                    </div>
                    <a href="{{ route('books.index') }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-bold text-blue-600 transition hover:bg-blue-50">
                        {{ __('Lihat semua') }}
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg>
                    </a>
                </div>

                @if ($recentBooks->isNotEmpty())
                    <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2">
                        @foreach ($recentBooks as $book)
                            @php
                                $total = (int) ($book->total_stok ?? 0);
                                $avail = (int) ($book->stok_tersedia ?? 0);
                                $percent = $total > 0 ? min(100, round($avail / $total * 100)) : 0;
                                $authorText = $book->authors->pluck('nama_penulis')->join(', ')
                                    ?: ($book->publisher?->nama_penerbit ?? __('Penulis belum tersedia'));
                            @endphp
                            <article class="flex gap-4 rounded-2xl border border-slate-100 bg-slate-50/50 p-3.5 transition hover:border-blue-200 hover:bg-white hover:shadow-md">
                                @if ($book->cover_image)
                                    <img src="{{ asset('storage/' . $book->cover_image) }}" alt="{{ $book->judul }}" loading="lazy"
                                         onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
                                         class="h-28 w-20 shrink-0 rounded-xl border border-slate-200 object-cover shadow-sm">
                                    <span style="display:none" class="h-28 w-20 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-blue-50 to-indigo-100 text-blue-500">
                                        <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" /></svg>
                                    </span>
                                @else
                                    <span class="flex h-28 w-20 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-blue-50 to-indigo-100 text-blue-500">
                                        <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" /></svg>
                                    </span>
                                @endif

                                <div class="flex min-w-0 flex-1 flex-col justify-between">
                                    <div class="min-w-0">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $avail > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                            {{ $avail > 0 ? __('Tersedia') : __('Kosong') }}
                                        </span>
                                        <h3 class="mt-1.5 line-clamp-2 text-sm font-bold leading-snug text-slate-900" title="{{ $book->judul }}">{{ $book->judul }}</h3>
                                        <p class="mt-1 truncate text-xs text-slate-500">{{ $authorText }}</p>
                                    </div>
                                    <div class="mt-3">
                                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                                            <div class="h-full rounded-full {{ $avail > 0 ? 'bg-emerald-500' : 'bg-rose-400' }}" style="width: {{ $percent }}%"></div>
                                        </div>
                                        <p class="mt-1 text-[11px] text-slate-400">{{ $avail }}/{{ $total }} {{ __('eksemplar') }}</p>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="px-6 py-14 text-center">
                        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" /></svg>
                        </span>
                        <p class="mt-4 text-sm font-semibold text-slate-700">{{ __('Belum ada buku') }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ __('Tambahkan buku pertama untuk mulai mengisi katalog.') }}</p>
                        @if ($canCreate)
                            <a href="{{ route('books.create') }}" class="mt-5 inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-500">
                                {{ __('Tambah Buku') }}
                            </a>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Aksi Cepat --}}
            <aside class="h-fit rounded-3xl border border-slate-200/70 bg-white shadow-sm">
                <div class="px-6 pb-2 pt-6">
                    <h2 class="text-base font-bold text-slate-900">{{ __('Aksi Cepat') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('Akses fitur yang sering digunakan') }}</p>
                </div>
                <div class="grid grid-cols-1 gap-1.5 p-3">
                    <a href="{{ route('books.index') }}" class="group flex items-center gap-3 rounded-2xl px-3 py-3 text-sm font-semibold text-slate-700 transition hover:bg-blue-50 hover:text-blue-700">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600 transition group-hover:bg-blue-100"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.35-5.15a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" /></svg></span>
                        {{ __('Cari Buku') }}
                    </a>
                    @if ($canCreate)
                        <a href="{{ route('books.create') }}" class="group flex items-center gap-3 rounded-2xl px-3 py-3 text-sm font-semibold text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-700">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 transition group-hover:bg-emerald-100"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg></span>
                            {{ __('Tambah Koleksi') }}
                        </a>
                    @endif
                    <a href="{{ route('profile.edit') }}" class="group flex items-center gap-3 rounded-2xl px-3 py-3 text-sm font-semibold text-slate-700 transition hover:bg-violet-50 hover:text-violet-700">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-50 text-violet-600 transition group-hover:bg-violet-100"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" /></svg></span>
                        {{ __('Pengaturan Akun') }}
                    </a>
                </div>
            </aside>
        </section>
    </div>
</x-app-layout>