<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda Member | Perpustakaan Digital</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="bg-white text-slate-800 antialiased">

    {{-- Top Utility Bar (Kanan Atas Mirip Promo / Toko Kami / Hubungi Kami) --}}
    <div class="bg-white">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 pt-2.5 pb-1 text-xs text-slate-500">
            <div class="flex flex-wrap items-center gap-2">
                @if($member)
                    <span class="font-semibold text-blue-700">{{ $member->no_kartu_member }}</span>
                    <span>•</span>
                    <span>Aktif: <strong class="text-slate-700">{{ $activeLoansCount }}/{{ $member->limit_pinjam_buku }}</strong></span>
                    @if($unpaidFinesTotal > 0)
                        <span>•</span>
                        <span class="font-semibold text-rose-600">Denda: Rp{{ number_format($unpaidFinesTotal, 0, ',', '.') }}</span>
                    @endif
                @endif
            </div>

            <div class="flex items-center gap-6 text-slate-500">
                <a href="{{ route('member.loans.history') }}" class="hover:text-blue-600">Riwayat Pinjam</a>
                <a href="{{ route('member.books.index') }}" class="hover:text-blue-600">Katalog Buku</a>
                <a href="{{ route('profile.edit') }}" class="hover:text-blue-600">Profil Member</a>
            </div>
        </div>
    </div>

    {{-- Main Sticky Header Ala Gramedia --}}
    <header class="sticky top-0 z-40 border-b border-slate-100 bg-white/95 backdrop-blur">
        <div class="mx-auto max-w-7xl px-4 py-3">
            <div class="flex flex-wrap items-center gap-4">
                {{-- Logo --}}
                <a href="{{ route('member.dashboard') }}" class="flex shrink-0 items-center gap-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-600 text-lg font-black text-white">
                        P
                    </span>
                    <span class="text-xl font-extrabold tracking-tight text-slate-900">
                        Pustaka<span class="font-semibold text-blue-600">.id</span>
                    </span>
                </a>

                {{-- Dropdown Kategori --}}
                <div class="group relative shrink-0">
                    <button type="button"
                            class="flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        <span>Kategori</span>
                        <svg class="h-4 w-4 text-slate-500 transition group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div class="invisible absolute left-0 top-full z-50 mt-1 w-60 rounded-xl border border-slate-200 bg-white py-2 opacity-0 shadow-xl transition group-hover:visible group-hover:opacity-100">
                        <a href="{{ route('member.dashboard') }}"
                           class="block px-4 py-2 text-sm hover:bg-blue-50 hover:text-blue-700 {{ empty($selectedCategoryId) ? 'bg-blue-50 font-semibold text-blue-700' : 'text-slate-700' }}">
                            Semua Kategori
                        </a>
                        @foreach($categories as $cat)
                            <a href="{{ route('member.dashboard', ['category' => $cat->id]) }}"
                               class="flex items-center justify-between px-4 py-2 text-sm hover:bg-blue-50 hover:text-blue-700 {{ (string)$selectedCategoryId === (string)$cat->id ? 'bg-blue-50 font-semibold text-blue-700' : 'text-slate-700' }}">
                                <span>{{ $cat->nama_kategori }}</span>
                                <span class="text-xs text-slate-400">{{ $cat->books_count }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                {{-- Search Bar Bulat Ala Screenshot --}}
                <form action="{{ route('member.dashboard') }}" method="GET" class="min-w-[230px] flex-1">
                    @if($selectedCategoryId)
                        <input type="hidden" name="category" value="{{ $selectedCategoryId }}">
                    @endif
                    @if($selectedPublisherId)
                        <input type="hidden" name="publisher" value="{{ $selectedPublisherId }}">
                    @endif

                    <div class="relative flex items-center">
                        <svg class="pointer-events-none absolute left-4 h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z"/>
                        </svg>
                        <input type="text" name="q" value="{{ $search }}"
                               placeholder="Cari Judul Buku, ISBN, atau Penulis"
                               class="w-full rounded-full border border-slate-200 bg-white py-2.5 pl-11 pr-20 text-sm text-slate-800 placeholder-slate-400 focus:border-blue-500 focus:outline-none">

                        @if($search !== '' || $selectedCategoryId || $selectedPublisherId)
                            <a href="{{ route('member.dashboard') }}"
                               class="absolute right-4 text-xs font-semibold text-blue-600 hover:underline">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>

                {{-- Ikon Pinjaman Aktif & Tombol Keluar --}}
                <div class="flex shrink-0 items-center gap-3">
                    <a href="{{ route('member.loans.history') }}"
                       class="relative flex h-10 w-10 items-center justify-center rounded-full text-slate-700 hover:bg-slate-100"
                       title="Pinjaman Aktif">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        <span class="absolute -right-0.5 -top-0.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-blue-600 px-1 text-[10px] font-bold text-white">
                            {{ $activeLoansCount }}
                        </span>
                    </a>

                    <a href="{{ route('profile.edit') }}"
                       class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-800 hover:bg-slate-50">
                        {{ \Illuminate\Support\Str::limit(Auth::user()->nama, 12) }}
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-bold text-white hover:bg-blue-700">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>

            {{-- Shortcut Teks Kecil di Bawah Search Bar (Mirip Screenshot) --}}
            <div class="mt-1.5 flex items-center gap-6 pl-0 sm:pl-[255px] text-[11px] text-slate-500 overflow-x-auto no-scrollbar">
                @foreach($categories->take(4) as $cat)
                    <a href="{{ route('member.dashboard', ['category' => $cat->id]) }}" class="shrink-0 hover:text-blue-600">
                        {{ $cat->nama_kategori }}
                    </a>
                @endforeach
                <a href="#section-ebook" class="shrink-0 hover:text-blue-600">E-Book Member</a>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl space-y-11 px-4 pt-4 pb-10">

        {{-- 1. Hero Banner (8 Kolom) + 2 Side Promo Banners (4 Kolom) --}}
        <section class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            <div class="relative flex min-h-[295px] flex-col justify-between overflow-hidden rounded-2xl bg-gradient-to-r from-blue-950 via-blue-800 to-cyan-700 p-7 text-white sm:p-9 lg:col-span-8">
                <div class="z-10 max-w-xl">
                    <span class="inline-block rounded-md bg-amber-400 px-2.5 py-1 text-[11px] font-extrabold text-slate-950">
                        MEMBER SPECIAL • {{ strtoupper(Auth::user()->nama) }}
                    </span>
                    <h1 class="mt-3.5 text-2xl font-black leading-tight sm:text-4xl">
                        Koleksi Buku &amp; E-Book Pilihan Anggota
                    </h1>
                    <p class="mt-2.5 text-sm text-blue-100">
                        Cek ketersediaan buku di rak, telusuri kategori favorit, dan akses e-book perpustakaan kapan saja.
                    </p>
                </div>

                <div class="z-10 mt-6 flex flex-wrap items-center gap-3">
                    <a href="{{ route('member.books.index') }}"
                       class="rounded-lg bg-white px-4 py-2.5 text-xs font-extrabold text-blue-900 shadow-xs hover:bg-blue-50">
                        Lihat Katalog Buku
                    </a>
                    <a href="{{ route('member.loans.history') }}"
                       class="rounded-lg bg-white/15 px-4 py-2.5 text-xs font-bold text-white backdrop-blur-xs hover:bg-white/25">
                        Riwayat Peminjaman
                    </a>
                </div>
            </div>

            <div class="flex flex-col gap-4 lg:col-span-4">
                <div class="flex flex-1 flex-col justify-between rounded-2xl bg-gradient-to-r from-violet-600 via-purple-600 to-indigo-600 p-5 text-white">
                    <div>
                        <span class="rounded bg-white/20 px-2 py-0.5 text-[10px] font-extrabold uppercase">E-Book Digital</span>
                        <h2 class="mt-2 text-lg font-extrabold leading-snug">
                            {{ $ebooks->count() }} Koleksi E-Book Siap Diunduh
                        </h2>
                    </div>
                    <a href="#section-ebook" class="mt-3 text-xs font-bold underline underline-offset-4 hover:text-purple-100">
                        Akses E-Book →
                    </a>
                </div>

                <div class="flex flex-1 flex-col justify-between rounded-2xl bg-gradient-to-r from-rose-600 via-red-500 to-orange-500 p-5 text-white">
                    <div>
                        <span class="rounded bg-white/20 px-2 py-0.5 text-[10px] font-extrabold uppercase">Info Kartu Member</span>
                        <h2 class="mt-2 text-lg font-extrabold leading-snug">
                            Batas Pinjam {{ $member->limit_pinjam_buku ?? 3 }} Buku / Transaksi
                        </h2>
                    </div>
                    <a href="{{ route('member.loans.history') }}" class="mt-3 text-xs font-bold underline underline-offset-4 hover:text-orange-100">
                        Cek Status Pinjam →
                    </a>
                </div>
            </div>
        </section>

        {{-- 2. Quick Category Pills (Mirip Deretan Kotak Ikon di Bawah Banner) --}}
        <section class="no-scrollbar flex items-center gap-3 overflow-x-auto pb-1">
            <a href="{{ route('member.dashboard') }}"
               class="flex shrink-0 items-center gap-2 rounded-xl border px-4 py-2.5 text-xs font-bold transition {{ empty($selectedCategoryId) && empty($selectedPublisherId) ? 'border-blue-600 bg-blue-50/70 text-blue-700' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300' }}">
                <span class="flex h-6 w-6 items-center justify-center rounded-md bg-blue-100 text-blue-700">★</span>
                <span>Semua</span>
            </a>

            @foreach($categories as $cat)
                <a href="{{ route('member.dashboard', ['category' => $cat->id]) }}"
                   class="flex shrink-0 items-center gap-2 rounded-xl border px-4 py-2.5 text-xs font-bold transition {{ (string)$selectedCategoryId === (string)$cat->id ? 'border-blue-600 bg-blue-50/70 text-blue-700' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300' }}">
                    <span class="flex h-6 w-6 items-center justify-center rounded-md bg-slate-100 text-slate-700">
                        {{ strtoupper(substr($cat->nama_kategori, 0, 1)) }}
                    </span>
                    <span>{{ $cat->nama_kategori }}</span>
                </a>
            @endforeach

            <a href="#section-ebook"
               class="flex shrink-0 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:border-slate-300">
                <span class="flex h-6 w-6 items-center justify-center rounded-md bg-emerald-100 text-emerald-700">PDF</span>
                <span>E-Book</span>
            </a>
        </section>

        {{-- Hasil Pencarian / Filter --}}
        @if($search !== '' || !empty($selectedCategoryId) || !empty($selectedPublisherId))
            <section class="rounded-2xl border border-slate-200 bg-slate-50/50 p-5">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-lg font-extrabold text-slate-900">
                        Hasil Pencarian {{ $search !== '' ? "\"{$search}\"" : '' }}
                    </h2>
                    <a href="{{ route('member.dashboard') }}" class="text-xs font-bold text-blue-600 hover:underline">
                        Reset Filter
                    </a>
                </div>

                @if($filteredBooks->isEmpty())
                    <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                        Buku tidak ditemukan.
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">
                        @foreach($filteredBooks as $book)
                            @include('member.partials.book-card', ['book' => $book])
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        {{-- 3. Kategori Terlaris (5 Kartu Bergambar Overlay Gelap di Bawah) --}}
        <section>
            <h2 class="mb-4 text-lg font-extrabold text-slate-900">Kategori Terlaris</h2>
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                @foreach($categories->take(5) as $cat)
                    @php
                        $sampleCover = optional($cat->books->first())->cover_image;
                    @endphp
                    <a href="{{ route('member.dashboard', ['category' => $cat->id]) }}"
                       class="group relative h-36 overflow-hidden rounded-xl bg-slate-900">
                        @if($sampleCover)
                            <img src="{{ asset('storage/' . $sampleCover) }}"
                                 alt="{{ $cat->nama_kategori }}"
                                 class="h-full w-full object-cover opacity-80 transition duration-300 group-hover:scale-105">
                        @else
                            <div class="h-full w-full bg-gradient-to-br from-slate-700 to-slate-900"></div>
                        @endif
                        <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/30 to-transparent"></div>
                        <div class="absolute bottom-3 left-3 right-3 text-white">
                            <p class="text-sm font-extrabold leading-snug">{{ $cat->nama_kategori }}</p>
                            <p class="text-[11px] text-slate-200">{{ $cat->books_count }} Buku</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- 4. Koleksi Terbaru (Side Banner Kiri + Carousel Kartu + Panah Kanan) --}}
        <section>
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-lg font-extrabold text-slate-900">Koleksi Terbaru</h2>
                <a href="{{ route('member.books.index') }}" class="text-xs font-bold text-blue-600 hover:underline">
                    Lihat Semua
                </a>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
                <div class="flex min-h-[270px] flex-col justify-between rounded-2xl bg-gradient-to-b from-emerald-600 to-teal-700 p-5 text-white lg:col-span-2">
                    <div>
                        <span class="rounded bg-white/20 px-2 py-0.5 text-[10px] font-extrabold uppercase">New Arrival</span>
                        <h3 class="mt-3 text-xl font-black leading-snug">Buku Baru Masuk Rak</h3>
                        <p class="mt-2 text-xs text-emerald-100">Koleksi terbaru untuk dibaca &amp; dipinjam.</p>
                    </div>
                    <a href="{{ route('member.books.index') }}" class="text-xs font-bold underline underline-offset-4">
                        Jelajahi →
                    </a>
                </div>

                <div class="relative lg:col-span-10">
                    <div id="new-arrivals-track" class="no-scrollbar flex gap-3.5 overflow-x-auto scroll-smooth pr-8">
                        @forelse($newArrivalBooks as $book)
                            <div class="w-44 shrink-0 sm:w-48">
                                @include('member.partials.book-card', ['book' => $book])
                            </div>
                        @empty
                            <div class="w-full rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">
                                Belum ada koleksi terbaru.
                            </div>
                        @endforelse
                    </div>

                    <button type="button"
                            onclick="scrollCarousel('new-arrivals-track', 340)"
                            class="absolute right-1 top-1/2 z-10 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full border border-slate-200 bg-white text-lg font-bold text-slate-700 shadow-md hover:bg-slate-50"
                            aria-label="Geser Kanan">
                        ›
                    </button>
                </div>
            </div>
        </section>

        {{-- 5. Buku Terlaris (Side Banner Kiri + Carousel Kartu + Panah Kanan) --}}
        <section>
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-lg font-extrabold text-slate-900">Buku Terlaris</h2>
                <a href="{{ route('member.books.index') }}" class="text-xs font-bold text-blue-600 hover:underline">
                    Lihat Semua
                </a>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
                <div class="flex min-h-[270px] flex-col justify-between rounded-2xl bg-gradient-to-b from-blue-700 to-indigo-900 p-5 text-white lg:col-span-2">
                    <div>
                        <span class="rounded bg-amber-400 px-2 py-0.5 text-[10px] font-extrabold text-slate-950">POPULER</span>
                        <h3 class="mt-3 text-xl font-black leading-snug">Paling Banyak Dipinjam</h3>
                        <p class="mt-2 text-xs text-blue-100">Judul favorit pilihan anggota perpustakaan.</p>
                    </div>
                    <a href="{{ route('member.books.index') }}" class="text-xs font-bold underline underline-offset-4">
                        Lihat Semua →
                    </a>
                </div>

                <div class="relative lg:col-span-10">
                    <div id="bestsellers-track" class="no-scrollbar flex gap-3.5 overflow-x-auto scroll-smooth pr-8">
                        @forelse($bestSellerBooks as $book)
                            <div class="w-44 shrink-0 sm:w-48">
                                @include('member.partials.book-card', ['book' => $book])
                            </div>
                        @empty
                            <div class="w-full rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">
                                Belum ada data buku terlaris.
                            </div>
                        @endforelse
                    </div>

                    <button type="button"
                            onclick="scrollCarousel('bestsellers-track', 340)"
                            class="absolute right-1 top-1/2 z-10 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full border border-slate-200 bg-white text-lg font-bold text-slate-700 shadow-md hover:bg-slate-50"
                            aria-label="Geser Kanan">
                        ›
                    </button>
                </div>
            </div>
        </section>

        {{-- 6. Penerbit Pilihan (Setara Official Store) --}}
        <section>
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-lg font-extrabold text-slate-900">Penerbit Pilihan</h2>
                <a href="{{ route('member.books.index') }}" class="text-xs font-bold text-blue-600 hover:underline">
                    Lihat Semua
                </a>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-7">
                @foreach($publishers->take(7) as $pub)
                    <a href="{{ route('member.dashboard', ['publisher' => $pub->id]) }}"
                       class="flex flex-col items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-6 text-center transition hover:border-blue-400 hover:shadow-xs">
                        <div class="mb-2.5 flex h-12 w-12 items-center justify-center rounded-full bg-blue-50 text-sm font-extrabold text-blue-700">
                            {{ strtoupper(substr($pub->nama_penerbit, 0, 2)) }}
                        </div>
                        <span class="line-clamp-2 text-xs font-bold text-slate-800">{{ $pub->nama_penerbit }}</span>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- 7. Banner Koleksi E-Book & Pintasan Member --}}
        <section id="section-ebook" class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            <div class="flex flex-col justify-center rounded-2xl bg-gradient-to-r from-amber-50 via-amber-100/70 to-orange-100 p-7 lg:col-span-7">
                <span class="text-xs font-extrabold uppercase tracking-wider text-amber-800">Digital Library</span>
                <h2 class="mt-1 text-2xl font-black text-slate-900">E-Book Member Siap Diunduh</h2>
                <p class="mt-1.5 text-sm text-slate-600">
                    Unduh langsung file e-book yang tersedia pada katalog perpustakaan.
                </p>

                <div class="mt-4 flex flex-wrap gap-2">
                    @forelse($ebooks->take(4) as $eb)
                        <a href="{{ route('member.ebooks.download', $eb->id) }}"
                           class="rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-bold text-white hover:bg-slate-800">
                            {{ \Illuminate\Support\Str::limit($eb->book->judul ?? 'E-Book', 24) }} ({{ strtoupper($eb->format_file) }})
                        </a>
                    @empty
                        <span class="text-xs text-slate-500">Belum ada file e-book.</span>
                    @endforelse
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:col-span-5">
                <a href="{{ route('member.loans.history') }}"
                   class="flex items-center justify-between rounded-2xl bg-sky-100 p-5 transition hover:bg-sky-200/70">
                    <div>
                        <p class="text-base font-extrabold text-sky-950">Riwayat &amp; Status Pinjam</p>
                        <p class="text-xs text-sky-800">Cek buku aktif, tanggal jatuh tempo, dan denda</p>
                    </div>
                    <span class="text-xl font-bold text-sky-900">→</span>
                </a>

                <a href="{{ route('profile.edit') }}"
                   class="flex items-center justify-between rounded-2xl bg-purple-100 p-5 transition hover:bg-purple-200/70">
                    <div>
                        <p class="text-base font-extrabold text-purple-950">Profil &amp; Akun Member</p>
                        <p class="text-xs text-purple-800">Kelola data akun dan kata sandi anggota</p>
                    </div>
                    <span class="text-xl font-bold text-purple-900">→</span>
                </a>
            </div>
        </section>

    </main>

    {{-- Footer Ala Gramedia --}}
    <footer class="mt-10 border-t border-slate-200 bg-white pt-10 pb-8 text-sm text-slate-600">
        <div class="mx-auto max-w-7xl px-4">
            <div class="flex flex-col justify-between gap-4 border-b border-slate-100 pb-6 md:flex-row md:items-center">
                <div class="flex items-center gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-600 text-sm font-black text-white">P</span>
                    <span class="text-lg font-extrabold text-slate-900">Pustaka<span class="text-blue-600">.id</span></span>
                </div>
                <p class="text-xs font-medium text-slate-500">Portal anggota perpustakaan terlengkap untuk buku fisik &amp; e-book.</p>
            </div>

            <div class="grid grid-cols-2 gap-8 py-8 sm:grid-cols-4">
                <div>
                    <h3 class="mb-3 text-xs font-extrabold text-slate-900">Layanan Member</h3>
                    <ul class="space-y-2 text-xs">
                        <li><a href="{{ route('member.dashboard') }}" class="hover:text-blue-600">Beranda Member</a></li>
                        <li><a href="{{ route('member.books.index') }}" class="hover:text-blue-600">Katalog Buku</a></li>
                        <li><a href="{{ route('member.loans.history') }}" class="hover:text-blue-600">Riwayat Peminjaman</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="mb-3 text-xs font-extrabold text-slate-900">Kategori</h3>
                    <ul class="space-y-2 text-xs">
                        @foreach($categories->take(4) as $cat)
                            <li>
                                <a href="{{ route('member.dashboard', ['category' => $cat->id]) }}" class="hover:text-blue-600">
                                    {{ $cat->nama_kategori }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div>
                    <h3 class="mb-3 text-xs font-extrabold text-slate-900">Akun</h3>
                    <ul class="space-y-2 text-xs">
                        <li><a href="{{ route('profile.edit') }}" class="hover:text-blue-600">Pengaturan Profil</a></li>
                        <li><a href="{{ route('member.loans.history') }}" class="hover:text-blue-600">Cek Denda</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="mb-3 text-xs font-extrabold text-slate-900">Informasi</h3>
                    <p class="text-xs text-slate-500">
                        Perhatikan tanggal jatuh tempo peminjaman agar tidak dikenakan denda keterlambatan.
                    </p>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-5 text-center text-xs text-slate-400">
                © {{ date('Y') }} Perpustakaan Digital • Halaman Khusus Member
            </div>
        </div>
    </footer>

    <script>
        function scrollCarousel(elementId, offset) {
            const el = document.getElementById(elementId);
            if (!el) return;
            el.scrollBy({ left: offset, behavior: 'smooth' });
        }
    </script>
</body>
</html>