@php
    $user = Auth::user();
    $userName = $user?->nama ?? $user?->name ?? 'Anggota';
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

    $defaultStats = [
        'total_books' => 0,
        'available_stock' => 0,
        'categories' => 0,
        'ebooks' => 0,
    ];

    $baseStats = array_merge($defaultStats, (array) ($stats ?? []));

    $periodStats = [
        'Day'   => array_merge($baseStats, (array) ($statsByPeriod['Day'] ?? [])),
        'Week'  => array_merge($baseStats, (array) ($statsByPeriod['Week'] ?? [])),
        'Month' => array_merge($baseStats, (array) ($statsByPeriod['Month'] ?? [])),
        'Year'  => array_merge($baseStats, (array) ($statsByPeriod['Year'] ?? [])),
    ];

    $totalBooks = (int) $baseStats['total_books'];
    $availableStock = (int) $baseStats['available_stock'];
    $totalCategories = (int) $baseStats['categories'];
    $totalEbooks = (int) $baseStats['ebooks'];

    $recentBooks = $recentBooks ?? collect();
    $alertLoans = $alertLoans ?? collect();
    $alertCount = $alertLoans->count();

    $catalogSource = $books ?? $recentBooks;
    $allBooksCollection = ($catalogSource instanceof \Illuminate\Pagination\AbstractPaginator
        ? collect($catalogSource->items())
        : collect($catalogSource))->filter(fn ($item) => is_object($item))->values();

    $previewBooks = $allBooksCollection->map(function ($item) {
        $authorsText = optional($item->authors)->pluck('nama_penulis')->filter()->join(', ');
        $publisherText = $item->publisher?->nama_penerbit ?? 'Koleksi Perpustakaan';
        $avail = (int) ($item->stok_tersedia ?? 0);
        $total = (int) ($item->total_stok ?? 0);

        return [
            'id' => $item->id ?? null,
            'judul' => $item->judul ?? 'Tanpa Judul',
            'subtitle' => $authorsText ?: $publisherText,
            'cover_url' => !empty($item->cover_image) ? asset('storage/' . $item->cover_image) : null,
            'stok_tersedia' => $avail,
            'total_stok' => $total,
            'is_available' => $avail > 0,
        ];
    })->values();

    $canCreateBook = \Illuminate\Support\Facades\Route::has('books.create');
    $hasBooksIndex = \Illuminate\Support\Facades\Route::has('books.index');
    $hasLoansRoute = \Illuminate\Support\Facades\Route::has('loans.index');
    $hasCopiesRoute = \Illuminate\Support\Facades\Route::has('copies.index');
    $hasEbooksRoute = \Illuminate\Support\Facades\Route::has('ebooks.index');

    $availabilityRatio = $totalBooks > 0
        ? min(100, round(($availableStock / max($totalBooks * 5, $availableStock, 1)) * 100, 1))
        : 0;

    $periodLabels = [
        'Day'   => 'Hari',
        'Week'  => 'Minggu',
        'Month' => 'Bulan',
        'Year'  => 'Tahun',
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="font-semibold text-xl text-neutral-950 tracking-tight leading-tight">
                Manajemen Perpustakaan
            </h2>
            <span class="hidden sm:inline-flex items-center gap-1.5 rounded-full border border-neutral-300/90 bg-white/80 px-3 py-1 text-xs font-medium text-neutral-700">
                <span class="h-1.5 w-1.5 rounded-full bg-neutral-950"></span>
                {{ $todayLabel }}
            </span>
        </div>
    </x-slot>

    <style>
        .master-glass-card {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.86), rgba(255, 255, 255, 0.68));
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1.5px solid rgba(115, 115, 115, 0.45);
            box-shadow:
                0 12px 28px -14px rgba(15, 23, 42, 0.16),
                inset 0 1px 0 0 rgba(255, 255, 255, 0.95);
        }

        .master-glass-input {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1.5px solid rgba(82, 82, 82, 0.45);
            color: #0a0a0a;
        }

        .master-glass-input:focus {
            background: rgba(255, 255, 255, 1);
            border-color: #0a0a0a;
            --tw-ring-color: rgba(10, 10, 10, 0.18);
        }
    </style>

    <!-- Tombol aksi di kanan topbar -->
    <x-slot name="headerActions">
        <div class="flex flex-wrap items-center gap-2.5">
            @if ($hasLoansRoute)
                <button
                    type="button"
                    onclick="window.dispatchEvent(new CustomEvent('open-due-alert-modal'))"
                    class="inline-flex items-center gap-2 rounded-full bg-amber-500 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-amber-600 active:scale-[0.99] transition cursor-pointer"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Jatuh Tempo</span>
                    @if ($alertCount > 0)
                        <span class="rounded-full bg-white/25 px-2 py-0.5 text-[10px] font-bold text-white">
                            {{ $alertCount }}
                        </span>
                    @endif
                </button>
            @endif

            @if ($canCreateBook)
                <a
                    href="{{ route('books.create') }}"
                    class="inline-flex items-center gap-1.5 rounded-full bg-neutral-950 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-neutral-800 active:scale-[0.99] transition"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Tambah Buku</span>
                </a>
            @endif
        </div>
    </x-slot>

    <!-- Pop-up Modal: Peringatan Jatuh Tempo -->
    <div
        id="due-alert-modal"
        x-data="{
            open: false,
            showModal() {
                this.open = true;
                document.documentElement.style.overflow = 'hidden';
                document.body.style.overflow = 'hidden';
                window.dispatchEvent(new CustomEvent('pause-book-carousel'));
            },
            closeModal() {
                this.open = false;
                document.documentElement.style.overflow = '';
                document.body.style.overflow = '';
                window.dispatchEvent(new CustomEvent('resume-book-carousel'));
            }
        }"
        @open-due-alert-modal.window="showModal()"
        @close-due-alert-modal.window="closeModal()"
        @click.self="closeModal()"
        @keydown.escape.window="if (open) closeModal()"
        x-show="open"
        x-cloak
        style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.65);"
        class="flex items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-due-alert-title"
    >
        <div class="master-glass-card w-full max-w-2xl max-h-[90vh] flex flex-col my-auto rounded-2xl text-neutral-950 shadow-2xl overflow-hidden">
            <div class="flex items-start justify-between gap-4 shrink-0 border-b border-neutral-300/90 px-6 py-4 bg-white/60">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-neutral-950 text-white">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-due-alert-title" class="text-base font-bold text-neutral-950">
                            Peringatan Jatuh Tempo Peminjaman
                        </h3>
                        <p class="text-xs text-neutral-600 mt-0.5">
                            Daftar transaksi aktif yang sudah melewati atau mendekati tanggal jatuh tempo.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    @click="closeModal()"
                    aria-label="Tutup pop-up"
                    class="rounded-full p-1.5 text-neutral-500 hover:bg-neutral-200/80 hover:text-neutral-900 transition cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-6 space-y-3.5">
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white/80 border border-neutral-300/90 px-4 py-3">
                    <span class="text-xs font-semibold text-neutral-900 flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                        Ringkasan Transaksi Perlu Diperhatikan
                    </span>
                    <span class="text-xs font-mono font-bold text-neutral-950 bg-white px-3 py-1 rounded-full border border-neutral-300">
                        {{ $alertCount }} Transaksi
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

                    <div class="rounded-2xl border border-neutral-300/90 bg-white/75 p-4 text-xs space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-mono text-sm font-bold text-neutral-950">{{ $loan->kode_transaksi }}</span>
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $isOverdue ? 'bg-rose-100 text-rose-800 border border-rose-300' : 'bg-amber-100 text-amber-900 border border-amber-300' }}">
                                @if ($isOverdue)
                                    Terlambat {{ $daysDiff }} hari
                                @elseif ($dueDate->isToday())
                                    Jatuh tempo hari ini
                                @else
                                    Jatuh tempo {{ $daysDiff }} hari lagi
                                @endif
                            </span>
                        </div>

                        <p class="text-neutral-700">
                            Peminjam: <strong class="text-neutral-950">{{ $loan->member?->user?->nama ?? 'Anggota' }}</strong>
                            <span class="font-mono text-neutral-600">({{ $loan->member?->no_kartu_member ?? '-' }})</span>
                        </p>

                        <p class="text-neutral-700">
                            Jatuh tempo: <strong class="font-semibold text-neutral-950">{{ $dueDate->format('d/m/Y') }}</strong>
                            @if ($borrowedTitles)
                                <span class="text-neutral-400 mx-1">&bull;</span>
                                Buku: <span class="font-semibold text-neutral-900">{{ $borrowedTitles }}</span>
                            @endif
                        </p>

                        @if ($hasLoansRoute)
                            <div class="pt-1 flex justify-end">
                                <a href="{{ route('loans.index', ['loan_id' => $loan->id]) }}"
                                   class="inline-flex items-center gap-1.5 rounded-full bg-neutral-950 px-4 py-1.5 text-xs font-semibold text-white hover:bg-neutral-800 transition">
                                    <span>Kelola Peminjaman #{{ $loan->id }}</span>
                                    <span>&rarr;</span>
                                </a>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="rounded-2xl border border-neutral-300/90 bg-white/65 p-6 text-center text-xs text-neutral-600">
                        Tidak ada peminjaman aktif yang mendekati atau melewati jatuh tempo.
                    </div>
                @endforelse
            </div>

            <div class="shrink-0 flex flex-wrap items-center justify-between gap-3 border-t border-neutral-300/90 px-6 py-4 bg-white/60">
                @if ($hasLoansRoute)
                    <a href="{{ route('loans.index') }}" class="text-xs font-semibold text-neutral-800 underline underline-offset-4 hover:text-neutral-950">
                        Lihat semua transaksi peminjaman
                    </a>
                @else
                    <span></span>
                @endif

                <button
                    type="button"
                    @click="closeModal()"
                    class="px-4 py-2 text-xs font-semibold text-neutral-800 bg-white border border-neutral-400 hover:bg-neutral-100 rounded-full transition cursor-pointer"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <div
        x-data="{
            period: 'Week',
            statsByPeriod: @js($periodStats),
            get activeStats() {
                return this.statsByPeriod[this.period] || this.statsByPeriod.Week;
            },
            barPercent(val) {
                const n = Number(val || 0);
                const maxVal = Math.max(
                    1,
                    Number(this.activeStats.total_books || 0),
                    Number(this.activeStats.available_stock || 0),
                    Number(this.activeStats.categories || 0),
                    Number(this.activeStats.ebooks || 0)
                );
                return n > 0 ? Math.max(10, Math.min(100, Math.round((n / maxVal) * 100))) : 0;
            }
        }"
        class="py-7 sm:py-9"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-7">

            {{-- BAR SAPAAN & PENCARIAN --}}
            @if ($hasBooksIndex)
                <div class="master-glass-card rounded-2xl p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="space-y-1">
                        <p class="text-sm font-medium text-neutral-600">{{ $greeting }}, <strong class="text-neutral-950">{{ $userName }}</strong></p>
                        <p class="text-xs text-neutral-500">Kelola katalog buku, eksemplar, dan sirkulasi perpustakaan.</p>
                    </div>

                    <form action="{{ route('books.index') }}" method="GET" class="flex flex-col sm:flex-row gap-2.5 w-full sm:w-auto">
                        <div class="relative w-full sm:w-80">
                            <svg class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 h-4 w-4 text-neutral-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.35-5.15a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                            </svg>
                            <input
                                type="text"
                                name="search"
                                value="{{ request('search') }}"
                                placeholder="Cari judul atau kata kunci..."
                                aria-label="Cari buku"
                                class="master-glass-input w-full rounded-full py-2.5 pl-11 pr-4 text-xs sm:text-sm placeholder:text-neutral-400 focus:outline-none transition"
                                autocomplete="off"
                            >
                        </div>
                        <button type="submit" class="rounded-full bg-neutral-950 px-5 py-2.5 text-xs font-semibold text-white hover:bg-neutral-800 transition justify-center shrink-0 cursor-pointer">
                            Cari
                        </button>
                    </form>
                </div>
            @endif

            {{-- BARIS ATAS: KETERSEDIAAN BUKU + GRAFIK KATALOG + PRATINJAU BUKU --}}
            <section class="grid grid-cols-1 gap-6 lg:grid-cols-12 items-stretch">

                {{-- KARTU 1 (5 KOLOM): KETERSEDIAAN BUKU TERBARU --}}
                <div class="lg:col-span-5 master-glass-card rounded-2xl p-6 sm:p-7 flex flex-col justify-between text-neutral-950 space-y-6">
                    <div class="space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-neutral-300/80">
                            <div>
                                <h3 class="text-base font-bold text-neutral-950">Ketersediaan Stok</h3>
                                <p class="text-xs text-neutral-500 mt-0.5">Buku siap pinjam pada koleksi terbaru</p>
                            </div>

                            <div class="inline-flex items-center rounded-full border border-neutral-300/90 bg-white/80 p-1 text-xs" role="tablist" aria-label="Rentang waktu statistik">
                                @foreach ($periodLabels as $key => $label)
                                    <button
                                        type="button"
                                        @click="period = '{{ $key }}'"
                                        :class="period === '{{ $key }}' ? 'bg-neutral-950 text-white font-semibold' : 'text-neutral-600 hover:text-neutral-950'"
                                        class="rounded-full px-3 py-1 transition cursor-pointer"
                                    >
                                        {{ $label }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="space-y-4">
                            @forelse ($recentBooks->take(4) as $book)
                                @php
                                    $total = max(1, (int) ($book->total_stok ?? 1));
                                    $avail = (int) ($book->stok_tersedia ?? 0);
                                    $widthPct = max(22, min(100, (int) round(($avail / $total) * 100)));
                                @endphp

                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between gap-3 text-xs">
                                        <span class="truncate font-semibold text-neutral-800" title="{{ $book->judul }}">
                                            {{ $book->judul }}
                                        </span>
                                        <span class="shrink-0 font-mono font-semibold text-neutral-600">
                                            {{ $avail }} / {{ $book->total_stok ?? 0 }} ({{ $widthPct }}%)
                                        </span>
                                    </div>
                                    <div class="h-3 w-full rounded-full bg-neutral-200/80 overflow-hidden">
                                        <div
                                            class="h-full rounded-full bg-neutral-950 transition-all duration-500"
                                            style="width: {{ $widthPct }}%;"
                                        ></div>
                                    </div>
                                </div>
                            @empty
                                <p class="text-xs text-neutral-500 py-8 text-center">Belum ada data buku untuk ditampilkan.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="pt-4 border-t border-neutral-300/80 flex items-center justify-between gap-3">
                        @if ($hasBooksIndex)
                            <a href="{{ route('books.index') }}" class="rounded-full bg-white border border-neutral-400 px-4 py-2 text-xs font-semibold text-neutral-800 hover:bg-neutral-100 transition">
                                Buka Katalog
                            </a>
                        @endif

                        @if ($hasLoansRoute)
                            <button
                                type="button"
                                onclick="window.dispatchEvent(new CustomEvent('open-due-alert-modal'))"
                                class="rounded-full bg-amber-100 border border-amber-300 px-4 py-2 text-xs font-semibold text-amber-900 hover:bg-amber-200/70 transition cursor-pointer"
                            >
                                Jatuh Tempo ({{ $alertCount }})
                            </button>
                        @endif
                    </div>
                </div>

                {{-- KARTU 2 (4 KOLOM): GRAFIK RINGKASAN KATALOG YANG LEGA --}}
                <div class="lg:col-span-4 master-glass-card rounded-2xl p-6 sm:p-7 flex flex-col justify-between text-neutral-950 space-y-6">
                    <div class="space-y-5">
                        <div class="flex items-center justify-between gap-2 pb-4 border-b border-neutral-300/80">
                            <div>
                                <h3 class="text-base font-bold text-neutral-950">Ringkasan Katalog</h3>
                                <p class="text-xs text-neutral-500 mt-0.5">Perbandingan jumlah utama koleksi</p>
                            </div>
                            <span class="rounded-full border border-neutral-300 bg-white px-3 py-1 font-mono text-xs font-bold text-neutral-900">
                                {{ $availabilityRatio }}%
                            </span>
                        </div>

                        <div class="flex items-baseline justify-between gap-3">
                            <div>
                                <p class="text-xs text-neutral-500">Total Judul Buku</p>
                                <p
                                    x-text="Number(activeStats.total_books || 0).toLocaleString('id-ID')"
                                    class="mt-1 font-mono text-3xl sm:text-4xl font-bold tracking-tight text-neutral-950 tabular-nums"
                                >
                                    {{ number_format($totalBooks, 0, ',', '.') }}
                                </p>
                            </div>
                            <span class="rounded-full bg-white/80 border border-neutral-300 px-3 py-1 text-xs font-semibold text-neutral-700" x-text="periodLabels[period] ?? period">
                                {{ $periodLabels['Week'] }}
                            </span>
                        </div>

                        <div class="rounded-2xl border border-neutral-300/80 bg-white/75 p-4 space-y-4">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-neutral-700">Stok Tersedia</span>
                                    <span x-text="Number(activeStats.available_stock || 0).toLocaleString('id-ID')" class="font-mono font-bold text-neutral-950">
                                        {{ number_format($availableStock, 0, ',', '.') }}
                                    </span>
                                </div>
                                <div class="h-3 w-full rounded-full bg-neutral-200/90 overflow-hidden">
                                    <div
                                        class="h-full rounded-full bg-neutral-950 transition-all duration-500"
                                        :style="`width: ${barPercent(activeStats.available_stock)}%`"
                                        style="width: {{ $totalBooks > 0 ? max(10, min(100, round(($availableStock / max($totalBooks, $availableStock, $totalCategories, $totalEbooks, 1)) * 100))) : 0 }}%;"
                                    ></div>
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-neutral-700">Kategori</span>
                                    <span x-text="Number(activeStats.categories || 0).toLocaleString('id-ID')" class="font-mono font-bold text-teal-800">
                                        {{ number_format($totalCategories, 0, ',', '.') }}
                                    </span>
                                </div>
                                <div class="h-3 w-full rounded-full bg-neutral-200/90 overflow-hidden">
                                    <div
                                        class="h-full rounded-full bg-teal-600 transition-all duration-500"
                                        :style="`width: ${barPercent(activeStats.categories)}%`"
                                        style="width: {{ $totalCategories > 0 ? max(10, min(100, round(($totalCategories / max($totalBooks, $availableStock, $totalCategories, $totalEbooks, 1)) * 100))) : 0 }}%;"
                                    ></div>
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-neutral-700">E-Book</span>
                                    <span x-text="Number(activeStats.ebooks || 0).toLocaleString('id-ID')" class="font-mono font-bold text-amber-800">
                                        {{ number_format($totalEbooks, 0, ',', '.') }}
                                    </span>
                                </div>
                                <div class="h-3 w-full rounded-full bg-neutral-200/90 overflow-hidden">
                                    <div
                                        class="h-full rounded-full bg-amber-500 transition-all duration-500"
                                        :style="`width: ${barPercent(activeStats.ebooks)}%`"
                                        style="width: {{ $totalEbooks > 0 ? max(10, min(100, round(($totalEbooks / max($totalBooks, $availableStock, $totalCategories, $totalEbooks, 1)) * 100))) : 0 }}%;"
                                    ></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-neutral-300/80 flex items-center justify-between text-xs text-neutral-500">
                        <span>Skala relatif terhadap nilai tertinggi</span>
                        <span class="font-semibold text-neutral-800">Aktif</span>
                    </div>
                </div>

                {{-- KARTU 3 (3 KOLOM): PRATINJAU SEMUA BUKU (GESER MANUAL & OTOMATIS) --}}
                <div
                    x-data="{
                        books: @js($previewBooks),
                        currentIndex: 0,
                        timer: null,
                        paused: false,
                        init() {
                            if (this.books.length > 1) {
                                this.startAuto();
                            }
                            window.addEventListener('pause-book-carousel', () => {
                                this.paused = true;
                                this.stopAuto();
                            });
                            window.addEventListener('resume-book-carousel', () => {
                                this.paused = false;
                                if (this.books.length > 1) {
                                    this.startAuto();
                                }
                            });
                        },
                        get activeBook() {
                            if (!this.books.length) return null;
                            return this.books[this.currentIndex] || this.books[0];
                        },
                        startAuto() {
                            this.stopAuto();
                            if (this.books.length <= 1 || this.paused) return;
                            this.timer = setInterval(() => {
                                this.next();
                            }, 3500);
                        },
                        stopAuto() {
                            if (this.timer) {
                                clearInterval(this.timer);
                                this.timer = null;
                            }
                        },
                        next() {
                            if (!this.books.length) return;
                            this.currentIndex = (this.currentIndex + 1) % this.books.length;
                        },
                        prev() {
                            if (!this.books.length) return;
                            this.currentIndex = (this.currentIndex - 1 + this.books.length) % this.books.length;
                        }
                    }"
                    @mouseenter="stopAuto()"
                    @mouseleave="startAuto()"
                    class="lg:col-span-3 rounded-2xl border border-neutral-800 bg-neutral-950 text-white p-6 flex flex-col justify-between shadow-lg space-y-5"
                >
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-neutral-800">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-bold text-white">Pratinjau Buku</span>
                            @if ($previewBooks->count() > 0)
                                <span class="rounded-full bg-neutral-800 px-2.5 py-0.5 font-mono text-[11px] text-neutral-300" x-text="`${currentIndex + 1}/${books.length}`">
                                    1/{{ $previewBooks->count() }}
                                </span>
                            @endif
                        </div>

                        <div class="flex items-center gap-1.5">
                            <template x-if="books.length > 1">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        @click="prev(); startAuto();"
                                        aria-label="Buku sebelumnya"
                                        title="Buku sebelumnya"
                                        class="h-7 w-7 rounded-full border border-neutral-700 bg-neutral-900 hover:bg-neutral-800 text-neutral-300 hover:text-white inline-flex items-center justify-center text-sm transition cursor-pointer"
                                    >
                                        &lsaquo;
                                    </button>
                                    <button
                                        type="button"
                                        @click="next(); startAuto();"
                                        aria-label="Buku berikutnya"
                                        title="Buku berikutnya"
                                        class="h-7 w-7 rounded-full border border-neutral-700 bg-neutral-900 hover:bg-neutral-800 text-neutral-300 hover:text-white inline-flex items-center justify-center text-sm transition cursor-pointer"
                                    >
                                        &rsaquo;
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <template x-if="activeBook">
                        <div class="my-auto py-2 flex flex-col items-center text-center space-y-3">
                            <template x-if="activeBook.cover_url">
                                <img
                                    :src="activeBook.cover_url"
                                    :alt="'Sampul ' + activeBook.judul"
                                    class="h-32 w-24 rounded-xl object-cover border border-neutral-700 shadow-lg"
                                >
                            </template>
                            <template x-if="!activeBook.cover_url">
                                <div class="h-32 w-24 rounded-xl border border-neutral-700 bg-neutral-900 flex items-center justify-center text-neutral-400">
                                    <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />
                                    </svg>
                                </div>
                            </template>

                            <div class="space-y-1 px-1">
                                <h4 class="line-clamp-1 text-sm font-bold text-white" :title="activeBook.judul" x-text="activeBook.judul"></h4>
                                <p class="line-clamp-1 text-xs text-neutral-400" x-text="activeBook.subtitle"></p>
                            </div>
                        </div>
                    </template>

                    <template x-if="!activeBook">
                        <div class="my-auto py-8 text-center text-xs text-neutral-400">
                            Belum ada buku untuk ditampilkan.
                        </div>
                    </template>

                    <template x-if="activeBook">
                        <div class="pt-3.5 border-t border-neutral-800 flex items-center justify-between text-xs font-mono text-neutral-300">
                            <span x-text="`Stok: ${activeBook.stok_tersedia}/${activeBook.total_stok}`"></span>
                            <span
                                class="rounded-full px-3 py-0.5 font-sans font-semibold text-[11px]"
                                :class="activeBook.is_available ? 'bg-emerald-100 text-emerald-900' : 'bg-rose-100 text-rose-900'"
                                x-text="activeBook.is_available ? 'Tersedia' : 'Kosong'"
                            ></span>
                        </div>
                    </template>
                </div>
            </section>

            {{-- BARIS BAWAH: KOLEKSI TERBARU + AKSI CEPAT & RINGKASAN OPERASIONAL --}}
            <section class="grid grid-cols-1 gap-6 lg:grid-cols-12 items-stretch">

                {{-- KOLEKSI TERBARU (5 KOLOM) --}}
                <div class="lg:col-span-5 master-glass-card rounded-2xl p-6 sm:p-7 flex flex-col justify-between text-neutral-950 space-y-5">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between pb-4 border-b border-neutral-300/80">
                            <div>
                                <h3 class="text-base font-bold text-neutral-950">Koleksi Terbaru</h3>
                                <p class="text-xs text-neutral-500 mt-0.5">Akses cepat daftar buku masuk</p>
                            </div>
                            @if ($hasBooksIndex)
                                <a href="{{ route('books.index') }}" class="text-xs font-semibold text-neutral-700 hover:text-neutral-950 underline underline-offset-4">
                                    Semua
                                </a>
                            @endif
                        </div>

                        <div class="space-y-3">
                            @forelse ($recentBooks->take(4) as $book)
                                <a
                                    href="{{ $hasBooksIndex ? route('books.index', ['search' => $book->judul]) : '#' }}"
                                    class="flex items-center justify-between gap-3 rounded-2xl border border-neutral-300/90 bg-white/80 hover:bg-neutral-950 hover:text-white hover:border-neutral-950 px-4 py-3 transition group"
                                >
                                    <span class="truncate text-xs sm:text-sm font-semibold">{{ $book->judul }}</span>
                                    <span class="shrink-0 rounded-full bg-white group-hover:bg-neutral-800 text-neutral-800 group-hover:text-neutral-200 border border-neutral-300 group-hover:border-neutral-700 px-3 py-0.5 font-mono text-xs font-bold">
                                        {{ $book->stok_tersedia ?? 0 }}/{{ $book->total_stok ?? 0 }}
                                    </span>
                                </a>
                            @empty
                                <p class="text-xs text-neutral-500 py-6 text-center">Belum ada koleksi terbaru.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- AKSI CEPAT & RINGKASAN OPERASIONAL (7 KOLOM) --}}
                <div class="lg:col-span-7 master-glass-card rounded-2xl p-6 sm:p-7 flex flex-col justify-between gap-6 text-neutral-950">
                    <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-neutral-300/80">
                        <div>
                            <h3 class="text-base font-bold text-neutral-950">Aksi Cepat &amp; Sirkulasi</h3>
                            <p class="text-xs text-neutral-500 mt-0.5">Navigasi utama operasional perpustakaan</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            @if ($hasCopiesRoute)
                                <a href="{{ route('copies.index') }}" class="rounded-full bg-white border border-neutral-400 hover:bg-neutral-100 px-4 py-2 font-semibold text-neutral-800 transition">
                                    Eksemplar
                                </a>
                            @endif

                            @if ($hasEbooksRoute)
                                <a href="{{ route('ebooks.index') }}" class="rounded-full bg-teal-600 hover:bg-teal-700 px-4 py-2 font-semibold text-white transition">
                                    E-Book
                                </a>
                            @endif

                            @if ($hasLoansRoute)
                                <a href="{{ route('loans.index') }}" class="rounded-full bg-neutral-950 hover:bg-neutral-800 px-4 py-2 font-semibold text-white transition">
                                    Sirkulasi Peminjaman
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 my-auto">
                        <div class="rounded-2xl border border-neutral-300/90 bg-white/75 p-5 space-y-1.5">
                            <p class="text-xs font-semibold text-neutral-600">Stok Tersedia</p>
                            <p class="font-mono text-2xl sm:text-3xl font-bold text-neutral-950 tabular-nums">
                                {{ number_format($availableStock, 0, ',', '.') }}
                            </p>
                            <p class="text-xs text-neutral-500">Eksemplar siap dipinjam</p>
                        </div>

                        <div class="rounded-2xl border border-amber-300/80 bg-amber-50/75 p-5 space-y-1.5">
                            <p class="text-xs font-semibold text-amber-900">Peringatan Jatuh Tempo</p>
                            <p class="font-mono text-2xl sm:text-3xl font-bold text-amber-950 tabular-nums">
                                {{ number_format($alertCount, 0, ',', '.') }}
                            </p>
                            <p class="text-xs text-amber-800/80">Perlu ditindaklanjuti</p>
                        </div>

                        <div class="rounded-2xl border border-teal-300/80 bg-teal-50/75 p-5 space-y-1.5">
                            <p class="text-xs font-semibold text-teal-900">Koleksi Digital</p>
                            <p class="font-mono text-2xl sm:text-3xl font-bold text-teal-950 tabular-nums">
                                {{ number_format($totalEbooks, 0, ',', '.') }}
                            </p>
                            <p class="text-xs text-teal-800/80">E-Book aktif tersedia</p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>