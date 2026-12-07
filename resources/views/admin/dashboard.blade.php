@php
    $user = Auth::user();
    $userName = $user?->nama ?? $user?->name ?? __('Anggota');
    $now = \Carbon\Carbon::now()->locale('id');
    $todayLabel = $now->translatedFormat('l, d F Y');
    $todayStart = \Carbon\Carbon::today();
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
    $alertLoans = $alertLoans ?? collect();
    $alertCount = $alertLoans->count();
    $canCreate = \Illuminate\Support\Facades\Route::has('books.create');
    $hasLoansRoute = \Illuminate\Support\Facades\Route::has('loans.index');
    $hasCopiesRoute = \Illuminate\Support\Facades\Route::has('copies.index');
    $hasEbooksRoute = \Illuminate\Support\Facades\Route::has('ebooks.index');

    $statCards = [
        [
            'label' => 'Judul Buku',
            'value' => number_format((int) ($stats['total_books'] ?? 0)),
            'note' => 'Terdaftar di katalog',
            'tone' => 'bg-blue-50 text-blue-600',
            'bar' => 'bg-blue-500',
            'icon' => 'M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25',
        ],
        [
            'label' => 'Stok Tersedia',
            'value' => number_format((int) ($stats['available_stock'] ?? 0)),
            'note' => 'Eksemplar siap dipinjam',
            'tone' => 'bg-emerald-50 text-emerald-600',
            'bar' => 'bg-emerald-500',
            'icon' => 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        [
            'label' => 'Kategori',
            'value' => number_format((int) ($stats['categories'] ?? 0)),
            'note' => 'Kelompok koleksi',
            'tone' => 'bg-violet-50 text-violet-600',
            'bar' => 'bg-violet-500',
            'icon' => 'M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z',
        ],
        [
            'label' => 'E-Book',
            'value' => number_format((int) ($stats['ebooks'] ?? 0)),
            'note' => 'Bahan digital',
            'tone' => 'bg-amber-50 text-amber-600',
            'bar' => 'bg-amber-500',
            'icon' => 'M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3',
        ],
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

    <div
        x-data="{
            alertOpen: false,
            openAlert() {
                this.alertOpen = true;
                document.documentElement.style.overflow = 'hidden';
                document.body.style.overflow = 'hidden';
            },
            closeAlert() {
                this.alertOpen = false;
                document.documentElement.style.overflow = '';
                document.body.style.overflow = '';
            }
        }"
        @keydown.escape.window="if (alertOpen) closeAlert()"
        class="space-y-8 pb-6"
    >
        {{-- POP-UP LAYAR PENUH PERINGATAN JATUH TEMPO --}}
        <div
            x-show="alertOpen"
            x-cloak
            @click.self="closeAlert()"
            style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.72);"
            class="flex items-start sm:items-center justify-center p-4 sm:py-6"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-due-alert-title"
        >
            <div class="w-full max-w-2xl max-h-[90vh] flex flex-col my-auto rounded-2xl bg-white text-slate-900 shadow-2xl border border-slate-200/90 overflow-hidden">
                <div class="h-1.5 w-full shrink-0 bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500"></div>

                <div class="flex items-start justify-between gap-4 shrink-0 border-b border-slate-100 px-6 py-3.5 bg-slate-50/50">
                    <div class="flex items-start gap-3">
                        <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-200/80">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                            </svg>
                        </div>
                        <div>
                            <h3 id="modal-due-alert-title" class="text-base font-bold text-slate-900">
                                {{ __('Peringatan Jatuh Tempo Peminjaman') }}
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                {{ __('Transaksi aktif yang sudah jatuh tempo atau mendekati jatuh tempo') }}
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="closeAlert()"
                        aria-label="Tutup pop-up"
                        class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition cursor-pointer"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-gradient-to-r from-amber-50/90 to-orange-50/70 border border-amber-200/70 px-4 py-2.5">
                        <span class="text-xs font-semibold text-amber-950 flex items-center gap-2">
                            <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                            {{ __('Ringkasan Transaksi Perlu Perhatian') }}
                        </span>
                        <span class="text-xs font-mono font-bold text-amber-800 bg-white/90 px-3 py-1 rounded-lg border border-amber-200/60">
                            {{ $alertCount }} {{ __('Transaksi') }}
                        </span>
                    </div>

                    @forelse ($alertLoans as $loan)
                        @php
                            $dueDate = \Carbon\Carbon::parse($loan->tgl_jatuh_tempo)->startOfDay();
                            $isOverdue = $dueDate->lt($todayStart);
                            $daysDiff = $dueDate->diffInDays($todayStart);
                            $borrowedTitles = optional($loan->details)
                                ->where('status', 'dipinjam')
                                ->map(fn ($d) => $d->copy?->book?->judul)
                                ->filter()
                                ->unique()
                                ->join(', ');
                        @endphp
                        <div class="rounded-2xl border {{ $isOverdue ? 'border-rose-200 bg-rose-50/60' : 'border-amber-200 bg-amber-50/60' }} p-4 text-xs space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-mono text-sm font-bold text-slate-900">{{ $loan->kode_transaksi }}</span>
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $isOverdue ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800' }}">
                                    @if ($isOverdue)
                                        Terlambat {{ $daysDiff }} hari
                                    @elseif ($dueDate->isToday())
                                        Jatuh tempo hari ini
                                    @else
                                        Jatuh tempo {{ $daysDiff }} hari lagi
                                    @endif
                                </span>
                            </div>

                            <p class="text-slate-700">
                                Peminjam: <strong class="text-slate-900">{{ $loan->member?->user?->nama ?? 'Anggota' }}</strong>
                                <span class="font-mono text-slate-500">({{ $loan->member?->no_kartu_member ?? '-' }})</span>
                            </p>

                            <p class="text-slate-600">
                                Jatuh tempo: <strong class="text-slate-800">{{ $dueDate->format('d/m/Y') }}</strong>
                                @if ($borrowedTitles)
                                    • Buku: <span class="font-medium text-slate-800">{{ $borrowedTitles }}</span>
                                @endif
                            </p>

                            @if ($hasLoansRoute)
                                <div class="pt-1 flex justify-end">
                                    <a
                                        href="{{ route('loans.index', ['loan_id' => $loan->id]) }}"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-semibold text-white shadow-sm shadow-indigo-600/20 hover:bg-indigo-700 transition"
                                    >
                                        <span>Buka Peminjaman #{{ $loan->id }}</span>
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                        </svg>
                                    </a>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-2xl border border-slate-200/80 bg-slate-50 p-6 text-center text-xs text-slate-500">
                            {{ __('Tidak ada peminjaman aktif yang mendekati atau melewati jatuh tempo.') }}
                        </div>
                    @endforelse
                </div>

                <div class="shrink-0 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-6 py-3.5 bg-slate-50/50">
                    @if ($hasLoansRoute)
                        <a href="{{ route('loans.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">
                            {{ __('Lihat semua transaksi peminjaman') }}
                        </a>
                    @else
                        <span></span>
                    @endif

                    <button
                        type="button"
                        @click="closeAlert()"
                        class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-xl transition cursor-pointer"
                    >
                        {{ __('Tutup') }}
                    </button>
                </div>
            </div>
        </div>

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
                        <button type="submit" class="absolute right-2 top-1/2 -translate-y-1/2 rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-500 cursor-pointer">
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
                        @if ($hasLoansRoute)
                            <a href="{{ route('loans.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-500">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" /></svg>
                                {{ __('Sirkulasi') }}
                            </a>

                            <button
                                type="button"
                                @click="openAlert()"
                                class="relative inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white ring-1 transition cursor-pointer {{ $alertCount > 0 ? 'bg-amber-500/90 hover:bg-amber-500 ring-amber-300/40' : 'bg-white/10 hover:bg-white/20 ring-white/20' }}"
                                title="{{ __('Peringatan Jatuh Tempo') }}"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                                </svg>
                                <span>{{ __('Jatuh Tempo') }}</span>
                                @if ($alertCount > 0)
                                    <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-600 px-1.5 text-[11px] font-bold text-white shadow">
                                        {{ $alertCount }}
                                    </span>
                                @endif
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- STATISTIK (4 KARTU MENYUSUN KE SAMPING) --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($statCards as $card)
                <div class="group relative overflow-hidden rounded-2xl border border-slate-200/70 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                    <span class="absolute inset-x-0 top-0 h-1 {{ $card['bar'] }} opacity-80"></span>
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __($card['label']) }}</p>
                            <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900">{{ $card['value'] }}</p>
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
                                $authorText = optional($book->authors)->pluck('nama_penulis')->filter()->join(', ')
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
                    @if ($hasCopiesRoute)
                        <a href="{{ route('copies.index') }}" class="group flex items-center gap-3 rounded-2xl px-3 py-3 text-sm font-semibold text-slate-700 transition hover:bg-sky-50 hover:text-sky-700">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-sky-600 transition group-hover:bg-sky-100"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" /></svg></span>
                            {{ __('Kelola Eksemplar') }}
                        </a>
                    @endif
                    @if ($hasEbooksRoute)
                        <a href="{{ route('ebooks.index') }}" class="group flex items-center gap-3 rounded-2xl px-3 py-3 text-sm font-semibold text-slate-700 transition hover:bg-amber-50 hover:text-amber-700">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600 transition group-hover:bg-amber-100"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg></span>
                            {{ __('Koleksi E-Book') }}
                        </a>
                    @endif
                    @if ($hasLoansRoute)
                        <a href="{{ route('loans.index') }}" class="group flex items-center gap-3 rounded-2xl px-3 py-3 text-sm font-semibold text-slate-700 transition hover:bg-indigo-50 hover:text-indigo-700">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 transition group-hover:bg-indigo-100"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" /></svg></span>
                            {{ __('Peminjaman & Denda') }}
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