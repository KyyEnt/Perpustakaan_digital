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

    $totalBooks = (int) ($stats['total_books'] ?? 0);
    $availableStock = (int) ($stats['available_stock'] ?? 0);
    $totalCategories = (int) ($stats['categories'] ?? 0);
    $totalEbooks = (int) ($stats['ebooks'] ?? 0);

    $recentBooks = $recentBooks ?? collect();
    $featuredBook = $recentBooks->first();
    $alertLoans = $alertLoans ?? collect();
    $alertCount = $alertLoans->count();

    $canCreate = \Illuminate\Support\Facades\Route::has('books.create');
    $hasLoansRoute = \Illuminate\Support\Facades\Route::has('loans.index');
    $hasCopiesRoute = \Illuminate\Support\Facades\Route::has('copies.index');
    $hasEbooksRoute = \Illuminate\Support\Facades\Route::has('ebooks.index');

    $availabilityRatio = $totalBooks > 0
        ? min(100, round(($availableStock / max($totalBooks * 5, $availableStock, 1)) * 100, 1))
        : 0;
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3 w-full">
            <div class="flex items-center gap-3">
                <h2 class="text-lg font-semibold tracking-tight text-neutral-950">{{ __('Management') }}</h2>
                <span class="hidden sm:inline-flex items-center gap-1.5 rounded-full border border-neutral-200 bg-white px-3 py-1 text-xs text-neutral-600">
                    <span class="h-1.5 w-1.5 rounded-full bg-neutral-900"></span>
                    {{ $todayLabel }}
                </span>
            </div>

            <form action="{{ route('books.index') }}" method="GET" class="flex items-center gap-2">
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-neutral-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.35-5.15a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                    </svg>
                    <input
                        type="text"
                        name="search"
                        placeholder="{{ __('Type searching...') }}"
                        class="w-44 sm:w-60 rounded-full border border-neutral-200 bg-white py-1.5 pl-8 pr-3.5 text-xs text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:outline-none"
                    >
                </div>
            </form>
        </div>
    </x-slot>

    <div
        x-data="{
            period: 'Week',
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
        class="space-y-5 pb-6"
    >
        {{-- MODAL PERINGATAN JATUH TEMPO --}}
        <div
            x-show="alertOpen"
            x-cloak
            @click.self="closeAlert()"
            style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(10, 10, 10, 0.55);"
            class="flex items-start sm:items-center justify-center p-4 sm:py-6"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-due-alert-title"
        >
            <div class="w-full max-w-2xl max-h-[90vh] flex flex-col my-auto rounded-3xl bg-white text-neutral-900 shadow-2xl border border-neutral-200 overflow-hidden">
                <div class="flex items-start justify-between gap-4 shrink-0 border-b border-neutral-200/80 px-6 py-4 bg-neutral-50">
                    <div>
                        <h3 id="modal-due-alert-title" class="text-base font-semibold text-neutral-950">
                            {{ __('Peringatan Jatuh Tempo Peminjaman') }}
                        </h3>
                        <p class="text-xs text-neutral-500 mt-0.5">
                            {{ __('Transaksi aktif yang sudah jatuh tempo atau mendekati jatuh tempo') }}
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="closeAlert()"
                        aria-label="Tutup pop-up"
                        class="rounded-full p-2 text-neutral-500 hover:bg-neutral-200/70 hover:text-neutral-950 transition cursor-pointer"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-6 space-y-3">
                    <div class="flex items-center justify-between gap-2 rounded-2xl border border-neutral-200 bg-neutral-50 px-4 py-2.5">
                        <span class="text-xs font-medium text-neutral-700">{{ __('Ringkasan Transaksi Perlu Perhatian') }}</span>
                        <span class="rounded-full bg-neutral-950 px-3 py-1 font-mono text-xs font-medium text-white">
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
                        <div class="rounded-2xl border border-neutral-200 bg-white p-4 text-xs space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-mono text-sm font-semibold text-neutral-950">{{ $loan->kode_transaksi }}</span>
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-medium {{ $isOverdue ? 'bg-neutral-950 text-white' : 'bg-neutral-100 text-neutral-700 border border-neutral-200' }}">
                                    @if ($isOverdue)
                                        Terlambat {{ $daysDiff }} hari
                                    @elseif ($dueDate->isToday())
                                        Jatuh tempo hari ini
                                    @else
                                        Jatuh tempo {{ $daysDiff }} hari lagi
                                    @endif
                                </span>
                            </div>

                            <p class="text-neutral-600">
                                Peminjam: <strong class="font-medium text-neutral-950">{{ $loan->member?->user?->nama ?? 'Anggota' }}</strong>
                                <span class="font-mono text-neutral-500">({{ $loan->member?->no_kartu_member ?? '-' }})</span>
                            </p>

                            <p class="text-neutral-600">
                                Jatuh tempo: <strong class="font-medium text-neutral-950">{{ $dueDate->format('d/m/Y') }}</strong>
                                @if ($borrowedTitles)
                                    • Buku: <span class="font-medium text-neutral-800">{{ $borrowedTitles }}</span>
                                @endif
                            </p>

                            @if ($hasLoansRoute)
                                <div class="pt-1 flex justify-end">
                                    <a href="{{ route('loans.index', ['loan_id' => $loan->id]) }}"
                                       class="inline-flex items-center gap-1.5 rounded-full bg-neutral-950 px-3.5 py-1.5 text-xs font-medium text-white hover:bg-neutral-800 transition">
                                        <span>Buka Peminjaman #{{ $loan->id }}</span>
                                        <span>&rarr;</span>
                                    </a>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-2xl border border-neutral-200 bg-neutral-50 p-6 text-center text-xs text-neutral-500">
                            {{ __('Tidak ada peminjaman aktif yang mendekati atau melewati jatuh tempo.') }}
                        </div>
                    @endforelse
                </div>

                <div class="shrink-0 flex items-center justify-between gap-3 border-t border-neutral-200/80 px-6 py-3.5 bg-neutral-50">
                    @if ($hasLoansRoute)
                        <a href="{{ route('loans.index') }}" class="text-xs font-medium text-neutral-700 underline underline-offset-4 hover:text-neutral-950">
                            {{ __('Lihat semua transaksi peminjaman') }}
                        </a>
                    @else
                        <span></span>
                    @endif

                    <button
                        type="button"
                        @click="closeAlert()"
                        class="px-4 py-2 text-xs font-medium text-neutral-800 bg-white border border-neutral-300 hover:bg-neutral-100 rounded-full transition cursor-pointer"
                    >
                        {{ __('Tutup') }}
                    </button>
                </div>
            </div>
        </div>

        {{-- BARIS ATAS BENTO: TIMELINE/KOLEKSI + METRIK TREN + PREVIEW SAMPUL --}}
        <section class="grid grid-cols-1 gap-5 lg:grid-cols-12">

            {{-- KARTU 1 (6 KOLOM): RINGKASAN KOLEKSI & AKTIVITAS BAR PILL --}}
            <div class="lg:col-span-6 rounded-3xl border border-neutral-200/90 bg-white p-5 sm:p-6 flex flex-col justify-between">
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-neutral-100">
                        <div>
                            <p class="text-xs text-neutral-500">{{ $greeting }}, {{ $userName }}</p>
                            <h3 class="text-base font-semibold text-neutral-950 mt-0.5">{{ __('Ringkasan Koleksi & Sirkulasi') }}</h3>
                        </div>

                        <div class="inline-flex items-center rounded-full border border-neutral-200 bg-neutral-50 p-1 text-[11px]">
                            @foreach (['Day', 'Week', 'Month', 'Year'] as $tab)
                                <button
                                    type="button"
                                    @click="period = '{{ $tab }}'"
                                    :class="period === '{{ $tab }}' ? 'bg-neutral-950 text-white font-medium' : 'text-neutral-600 hover:text-neutral-950'"
                                    class="rounded-full px-2.5 py-1 transition cursor-pointer"
                                >
                                    {{ $tab }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-4 space-y-3">
                        @forelse ($recentBooks->take(4) as $book)
                            @php
                                $total = max(1, (int) ($book->total_stok ?? 1));
                                $avail = (int) ($book->stok_tersedia ?? 0);
                                $widthPct = max(18, min(100, round(($avail / $total) * 100)));
                            @endphp
                            <div class="grid grid-cols-[110px_1fr] sm:grid-cols-[135px_1fr] items-center gap-3">
                                <span class="truncate text-xs font-medium text-neutral-600" title="{{ $book->judul }}">
                                    {{ $book->judul }}
                                </span>
                                <div class="flex items-center gap-2">
                                    <div class="h-7 rounded-full bg-neutral-950 text-white px-3 flex items-center justify-between text-[11px] font-mono transition-all"
                                         style="width: {{ $widthPct }}%; min-width: 110px;">
                                        <span class="truncate">{{ $avail }}/{{ $book->total_stok ?? 0 }}</span>
                                        <span class="h-4 w-4 rounded-full bg-white text-neutral-950 text-[10px] font-semibold inline-flex items-center justify-center shrink-0">
                                            {{ mb_strtoupper(mb_substr($book->judul, 0, 1)) }}
                                        </span>
                                    </div>
                                    <span class="text-[11px] font-mono text-neutral-400 shrink-0">{{ $widthPct }}%</span>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-neutral-400 py-6 text-center">{{ __('Belum ada data buku untuk ditampilkan.') }}</p>
                        @endforelse
                    </div>
                </div>

                <div class="mt-5 pt-3.5 border-t border-neutral-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2">
                        @if ($canCreate)
                            <a href="{{ route('books.create') }}" class="rounded-full bg-neutral-950 px-3.5 py-1.5 text-xs font-medium text-white hover:bg-neutral-800 transition">
                                + {{ __('Tambah Buku') }}
                            </a>
                        @endif
                        <a href="{{ route('books.index') }}" class="rounded-full border border-neutral-200 bg-white px-3.5 py-1.5 text-xs font-medium text-neutral-700 hover:bg-neutral-50 transition">
                            {{ __('Katalog') }}
                        </a>
                    </div>

                    @if ($hasLoansRoute)
                        <button
                            type="button"
                            @click="openAlert()"
                            class="rounded-full border border-neutral-200 bg-neutral-50 px-3.5 py-1.5 text-xs font-medium text-neutral-800 hover:bg-neutral-100 transition cursor-pointer"
                        >
                            {{ __('Jatuh Tempo') }} ({{ $alertCount }})
                        </button>
                    @endif
                </div>
            </div>

            {{-- KARTU 2 (3 KOLOM): STATISTIK UTAMA & TREN STOK --}}
            <div class="lg:col-span-3 rounded-3xl border border-neutral-200/90 bg-white p-5 sm:p-6 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-neutral-500">{{ __('Catalog Overview') }}</span>
                        <span class="rounded-full border border-neutral-200 bg-neutral-50 px-2.5 py-0.5 font-mono text-[11px] text-neutral-700">
                            {{ $availabilityRatio }}%
                        </span>
                    </div>

                    <p class="mt-2 font-mono text-3xl font-semibold tracking-tight text-neutral-950 tabular-nums">
                        {{ number_format($totalBooks) }}
                    </p>
                    <p class="text-xs text-neutral-400 mt-0.5">{{ __('Total judul buku terdaftar') }}</p>

                    {{-- Garis Tren Tipis --}}
                    <div class="mt-4 rounded-2xl border border-neutral-100 bg-neutral-50/70 p-3">
                        <svg viewBox="0 0 200 44" class="w-full h-9 text-neutral-900" fill="none">
                            <path d="M2 34 C 36 32, 54 14, 88 20 C 122 26, 146 9, 198 14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                            <path d="M2 38 C 40 36, 62 28, 96 31 C 130 34, 152 24, 198 26" stroke="#A3A3A3" stroke-width="1.2" stroke-dasharray="3 3" stroke-linecap="round"/>
                        </svg>
                    </div>
                </div>

                <div class="mt-4 space-y-2 text-xs border-t border-neutral-100 pt-3">
                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-2 text-neutral-600">
                            <span class="h-1.5 w-1.5 rounded-full bg-neutral-950"></span>
                            {{ __('Stok Tersedia') }}
                        </span>
                        <span class="font-mono font-semibold text-neutral-950">{{ number_format($availableStock) }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-2 text-neutral-600">
                            <span class="h-1.5 w-1.5 rounded-full bg-neutral-500"></span>
                            {{ __('Kategori') }}
                        </span>
                        <span class="font-mono font-semibold text-neutral-950">{{ number_format($totalCategories) }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-2 text-neutral-600">
                            <span class="h-1.5 w-1.5 rounded-full bg-neutral-300"></span>
                            {{ __('E-Book') }}
                        </span>
                        <span class="font-mono font-semibold text-neutral-950">{{ number_format($totalEbooks) }}</span>
                    </div>
                </div>
            </div>

            {{-- KARTU 3 (3 KOLOM): BOOK PREVIEW CARD (GELAP / MONOKROM) --}}
            <div class="lg:col-span-3 rounded-3xl border border-neutral-800 bg-neutral-950 text-white p-5 sm:p-6 flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-neutral-300">{{ __('Book Preview') }}</span>
                    <a href="{{ route('books.index') }}" class="text-[11px] text-neutral-400 hover:text-white transition">
                        {{ __('Katalog') }} &rarr;
                    </a>
                </div>

                @if ($featuredBook)
                    <div class="my-3 flex flex-col items-center text-center">
                        @if ($featuredBook->cover_image)
                            <img src="{{ asset('storage/' . $featuredBook->cover_image) }}"
                                 alt="{{ $featuredBook->judul }}"
                                 class="h-28 w-20 rounded-xl object-cover border border-neutral-700 shadow-lg">
                        @else
                            <div class="h-28 w-20 rounded-xl border border-neutral-700 bg-neutral-900 flex items-center justify-center text-neutral-400">
                                <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />
                                </svg>
                            </div>
                        @endif

                        <h4 class="mt-3 line-clamp-1 text-sm font-semibold text-white" title="{{ $featuredBook->judul }}">
                            {{ $featuredBook->judul }}
                        </h4>
                        <p class="mt-0.5 line-clamp-1 text-xs text-neutral-400">
                            {{ optional($featuredBook->authors)->pluck('nama_penulis')->filter()->join(', ') ?: ($featuredBook->publisher?->nama_penerbit ?? __('Koleksi Terbaru')) }}
                        </p>
                    </div>

                    <div class="pt-2.5 border-t border-neutral-800 flex items-center justify-between text-[11px] font-mono text-neutral-400">
                        <span>{{ __('Stok') }}: {{ $featuredBook->stok_tersedia ?? 0 }}/{{ $featuredBook->total_stok ?? 0 }}</span>
                        <span class="rounded-full bg-white text-neutral-950 px-2 py-0.5 font-sans font-medium text-[10px]">
                            {{ ($featuredBook->stok_tersedia ?? 0) > 0 ? __('Tersedia') : __('Kosong') }}
                        </span>
                    </div>
                @else
                    <div class="my-8 text-center text-xs text-neutral-400">
                        {{ __('Belum ada buku unggulan.') }}
                    </div>
                @endif
            </div>
        </section>

        {{-- BARIS BAWAH BENTO: DAFTAR KOLEKSI / PILL ITEMS + PANEL AKSI & RINGKASAN --}}
        <section class="grid grid-cols-1 gap-5 lg:grid-cols-12">

            {{-- DAFTAR BUKU TERBARU GAYA PILL LIST (4 KOLOM) --}}
            <div class="lg:col-span-4 rounded-3xl border border-neutral-200/90 bg-white p-5 sm:p-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-sm font-semibold text-neutral-950">{{ __('Recent Collections') }}</h3>
                        <p class="text-xs text-neutral-400">{{ __('Akses cepat buku terbaru') }}</p>
                    </div>
                    <a href="{{ route('books.index') }}" class="text-xs font-medium text-neutral-600 hover:text-neutral-950">
                        {{ __('Semua') }}
                    </a>
                </div>

                <div class="space-y-2.5">
                    @forelse ($recentBooks->take(4) as $book)
                        <a href="{{ route('books.index') }}"
                           class="flex items-center justify-between gap-3 rounded-full border border-neutral-200/90 bg-neutral-50/50 hover:bg-neutral-950 hover:text-white hover:border-neutral-950 px-4 py-2 transition group">
                            <span class="truncate text-xs font-medium">{{ $book->judul }}</span>
                            <span class="shrink-0 rounded-full bg-white group-hover:bg-neutral-800 text-neutral-700 group-hover:text-neutral-200 border border-neutral-200/80 group-hover:border-neutral-700 px-2.5 py-0.5 font-mono text-[10px]">
                                {{ $book->stok_tersedia ?? 0 }}/{{ $book->total_stok ?? 0 }}
                            </span>
                        </a>
                    @empty
                        <p class="text-xs text-neutral-400 py-4 text-center">{{ __('Belum ada koleksi.') }}</p>
                    @endforelse
                </div>
            </div>

            {{-- PANEL AKSI & RINGKASAN OPERASIONAL (8 KOLOM) --}}
            <div class="lg:col-span-8 rounded-3xl border border-neutral-200/90 bg-white p-5 sm:p-6 flex flex-col justify-between gap-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-semibold text-neutral-950">{{ __('Quick Actions & Circulation') }}</h3>
                        <p class="text-xs text-neutral-400">{{ __('Navigasi utama operasional perpustakaan') }}</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        @if ($hasCopiesRoute)
                            <a href="{{ route('copies.index') }}" class="rounded-full border border-neutral-200 bg-neutral-50 hover:bg-neutral-100 px-3.5 py-1.5 font-medium text-neutral-700 transition">
                                {{ __('Eksemplar') }}
                            </a>
                        @endif
                        @if ($hasEbooksRoute)
                            <a href="{{ route('ebooks.index') }}" class="rounded-full border border-neutral-200 bg-neutral-50 hover:bg-neutral-100 px-3.5 py-1.5 font-medium text-neutral-700 transition">
                                {{ __('E-Book') }}
                            </a>
                        @endif
                        @if ($hasLoansRoute)
                            <a href="{{ route('loans.index') }}" class="rounded-full bg-neutral-950 hover:bg-neutral-800 px-3.5 py-1.5 font-medium text-white transition">
                                {{ __('Sirkulasi') }}
                            </a>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <div class="rounded-2xl border border-neutral-200/80 bg-neutral-50/60 p-4">
                        <p class="text-[11px] text-neutral-500">{{ __('Stok Tersedia') }}</p>
                        <p class="mt-1 font-mono text-2xl font-semibold text-neutral-950 tabular-nums">{{ number_format($availableStock) }}</p>
                        <p class="mt-1 text-[11px] text-neutral-400">{{ __('Eksemplar siap dipinjam') }}</p>
                    </div>

                    <div class="rounded-2xl border border-neutral-200/80 bg-neutral-50/60 p-4">
                        <p class="text-[11px] text-neutral-500">{{ __('Peringatan Jatuh Tempo') }}</p>
                        <p class="mt-1 font-mono text-2xl font-semibold text-neutral-950 tabular-nums">{{ number_format($alertCount) }}</p>
                        <p class="mt-1 text-[11px] text-neutral-400">{{ __('Perlu ditindaklanjuti') }}</p>
                    </div>

                    <div class="rounded-2xl border border-neutral-200/80 bg-neutral-50/60 p-4">
                        <p class="text-[11px] text-neutral-500">{{ __('Koleksi Digital') }}</p>
                        <p class="mt-1 font-mono text-2xl font-semibold text-neutral-950 tabular-nums">{{ number_format($totalEbooks) }}</p>
                        <p class="mt-1 text-[11px] text-neutral-400">{{ __('E-Book tersedia') }}</p>
                    </div>
                </div>
            </div>
        </section>
    </div>
</x-app-layout>