<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name', 'E - Library Ku') }}</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,500;0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            <script src="https://cdn.tailwindcss.com"></script>
        @endif

        <style>
            body {
                font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
                background-color: #FAF9F6;
                color: #1F2421;
            }
            .font-serif-editorial {
                font-family: 'Lora', Georgia, Cambria, serif;
            }
        </style>
    </head>
    <body class="antialiased selection:bg-[#1E3A2F] selection:text-white flex flex-col min-h-screen">

        <!-- Navbar -->
        <header class="w-full border-b border-[#E6E2D8] bg-[#FAF9F6]/90 backdrop-blur-sm sticky top-0 z-50">
            <div class="max-w-6xl mx-auto px-6 h-16 flex items-center justify-between">
                <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                    <div class="w-8 h-8 bg-[#1E3A2F] text-[#FAF9F6] flex items-center justify-center rounded-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"/>
                        </svg>
                    </div>
                    <span class="font-serif-editorial font-semibold text-lg tracking-tight text-[#1F2421]">
                        E - Library Ku
                    </span>
                </a>

                <nav class="hidden md:flex items-center gap-8 text-sm text-[#5C615E]">
                    <a href="#koleksi" class="hover:text-[#1E3A2F] transition-colors">Koleksi</a>
                    <a href="#kategori" class="hover:text-[#1E3A2F] transition-colors">Kategori</a>
                    <a href="#cara-pinjam" class="hover:text-[#1E3A2F] transition-colors">Cara Meminjam</a>
                </nav>

                @if (Route::has('login'))
                    <nav class="flex items-center gap-3 text-sm">
                        @auth
                            <a href="{{ url('/dashboard') }}" class="px-4 py-2 bg-[#1E3A2F] text-white rounded-sm hover:bg-[#162C23] transition-colors font-medium">
                                Dashboard
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="px-3.5 py-2 text-[#1F2421] hover:text-[#1E3A2F] font-medium transition-colors">
                                Masuk
                            </a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="px-4 py-2 bg-[#1E3A2F] text-[#FAF9F6] rounded-sm hover:bg-[#162C23] transition-colors font-medium">
                                    Daftar
                                </a>
                            @endif
                        @endauth
                    </nav>
                @endif
            </div>
        </header>

        <main class="flex-grow">
            <!-- Hero Section -->
            <section class="max-w-6xl mx-auto px-6 pt-16 pb-20 md:pt-24 md:pb-28 border-b border-[#E6E2D8]">
                <div class="grid md:grid-cols-12 gap-12 items-center">
                    <div class="md:col-span-7">
                        <p class="text-xs uppercase tracking-[0.18em] text-[#6B706C] font-medium mb-4">
                            Perpustakaan Digital Terpadu
                        </p>
                        <h1 class="font-serif-editorial text-4xl sm:text-5xl md:text-[54px] leading-[1.15] font-semibold text-[#1F2421] mb-6">
                            Akses koleksi bacaan bermutu dari mana saja.
                        </h1>
                        <p class="text-base sm:text-lg text-[#545A56] leading-relaxed mb-8 max-w-xl">
                            Cari judul buku, nama penulis, atau ISBN dari katalog perpustakaan dan temukan bacaan yang sesuai untuk Anda.
                        </p>

                        <!-- Form Pencarian -->
                        <form action="{{ url('/') }}#koleksi" method="GET" class="flex flex-col sm:flex-row gap-2 max-w-lg mb-6">
                            @if(!empty($categoryId))
                                <input type="hidden" name="category" value="{{ $categoryId }}">
                            @endif
                            <input
                                type="text"
                                name="q"
                                value="{{ $search }}"
                                placeholder="Cari judul, penulis, atau ISBN..."
                                class="flex-1 px-4 py-3 bg-white border border-[#D4CFC4] rounded-sm text-sm text-[#1F2421] placeholder:text-[#8E938F] focus:outline-none focus:border-[#1E3A2F]"
                            >
                            <button
                                type="submit"
                                class="px-6 py-3 bg-[#1E3A2F] text-[#FAF9F6] text-sm font-medium rounded-sm hover:bg-[#162C23] transition-colors shrink-0"
                            >
                                Cari Buku
                            </button>
                        </form>

                        <!-- Statistik Dinamis dari Database -->
                        <div class="flex flex-wrap items-center gap-x-8 gap-y-2 text-sm text-[#6B706C]">
                            <span><strong class="text-[#1F2421] font-semibold">{{ number_format($totalBooks) }}</strong> Judul Buku</span>
                            <span><strong class="text-[#1F2421] font-semibold">{{ number_format($totalCategories) }}</strong> Kategori</span>
                            <span><strong class="text-[#1F2421] font-semibold">{{ number_format($totalEbooks) }}</strong> E-Book Tersedia</span>
                        </div>
                    </div>

                    <!-- Kartu Buku Sorotan dari Database -->
                    <div class="md:col-span-5 hidden md:block">
                        @if($featuredBook)
                            <div class="bg-[#F2EFE9] border border-[#E2DDD2] p-8 rounded-sm">
                                <div class="flex items-center justify-between text-xs text-[#6B706C] border-b border-[#DED9CD] pb-3 mb-5">
                                    <span class="uppercase tracking-wider font-medium">Sorotan Koleksi</span>
                                    <span>{{ $featuredBook->tahun_terbit ?? date('Y') }}</span>
                                </div>
                                <div class="aspect-[3/4] bg-[#1E3A2F] text-[#FAF9F6] p-7 flex flex-col justify-between rounded-[2px] shadow-sm">
                                    <div>
                                        <p class="text-[11px] uppercase tracking-[0.2em] text-[#A8B8B0] mb-3">
                                            {{ $featuredAuthors->isNotEmpty() ? $featuredAuthors->implode(', ') : 'Koleksi Perpustakaan' }}
                                        </p>
                                        <h3 class="font-serif-editorial text-2xl leading-snug font-medium mb-3">
                                            {{ $featuredBook->judul }}
                                        </h3>
                                        @if($featuredBook->sinopsis)
                                            <p class="text-xs text-[#DCE5E0] leading-relaxed line-clamp-5">
                                                {{ $featuredBook->sinopsis }}
                                            </p>
                                        @endif
                                    </div>
                                    <div class="border-t border-[#325245] pt-4 flex items-end justify-between text-xs text-[#A8B8B0]">
                                        <span>Stok tersedia: {{ $featuredBook->stok_tersedia }}</span>
                                        <span>E - Library Ku</span>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </section>

            <!-- Kategori dari Database -->
            <section id="kategori" class="max-w-6xl mx-auto px-6 py-16 border-b border-[#E6E2D8]">
                <div class="flex items-end justify-between mb-8">
                    <div>
                        <h2 class="font-serif-editorial text-2xl md:text-3xl font-semibold text-[#1F2421]">Telusuri Kategori</h2>
                        <p class="text-sm text-[#6B706C] mt-1">Pilih kategori untuk menyaring koleksi buku di perpustakaan.</p>
                    </div>
                    @if(!empty($categoryId))
                        <a href="{{ url('/') }}#koleksi" class="text-sm text-[#1E3A2F] hover:underline underline-offset-4">
                            Reset kategori
                        </a>
                    @endif
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    @forelse($categories as $category)
                        @php
                            $isActive = (string) $categoryId === (string) $category->id;
                        @endphp
                        <a
                            href="{{ url('/?category=' . $category->id . ($search !== '' ? '&q=' . urlencode($search) : '')) }}#koleksi"
                            class="group p-5 bg-white border {{ $isActive ? 'border-[#1E3A2F] ring-1 ring-[#1E3A2F]' : 'border-[#E6E2D8] hover:border-[#1E3A2F]' }} transition-colors rounded-sm"
                        >
                            <p class="font-medium text-[#1F2421] group-hover:text-[#1E3A2F] transition-colors">
                                {{ $category->nama_kategori }}
                            </p>
                            <p class="text-xs text-[#787E7A] mt-1">{{ $category->books_count }} buku</p>
                        </a>
                    @empty
                        <p class="col-span-full text-sm text-[#6B706C]">Belum ada kategori terdaftar.</p>
                    @endforelse
                </div>
            </section>

            <!-- Koleksi Buku dari Database -->
            <section id="koleksi" class="max-w-6xl mx-auto px-6 py-16 border-b border-[#E6E2D8]">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
                    <div>
                        <h2 class="font-serif-editorial text-2xl md:text-3xl font-semibold text-[#1F2421]">
                            @if($search !== '' || !empty($categoryId))
                                Hasil Penelusuran Koleksi
                            @else
                                Koleksi Terbaru
                            @endif
                        </h2>
                        <p class="text-sm text-[#6B706C] mt-1">
                            @if($search !== '')
                                Menampilkan hasil untuk kata kunci "<span class="text-[#1F2421] font-medium">{{ $search }}</span>".
                            @else
                                Buku-buku aktif yang tercatat di sistem perpustakaan.
                            @endif
                        </p>
                    </div>
                    @if($search !== '' || !empty($categoryId))
                        <a href="{{ url('/') }}#koleksi" class="text-sm font-medium text-[#1E3A2F] hover:underline underline-offset-4">
                            Tampilkan koleksi terbaru &rarr;
                        </a>
                    @endif
                </div>

                @if($books->isEmpty())
                    <div class="p-10 bg-white border border-[#E6E2D8] rounded-sm text-center">
                        <p class="text-sm text-[#545A56] mb-3">Tidak ada buku yang cocok dengan pencarian Anda.</p>
                        <a href="{{ url('/') }}#koleksi" class="inline-block px-4 py-2 text-sm border border-[#1E3A2F] text-[#1E3A2F] rounded-sm hover:bg-[#1E3A2F] hover:text-white transition-colors">
                            Kembali ke koleksi
                        </a>
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                        @php
                            $palette = ['bg-[#2D3B4E]', 'bg-[#6E473B]', 'bg-[#3E4C3E]', 'bg-[#4A4642]'];
                        @endphp
                        @foreach($books as $index => $book)
                            @php
                                $bookAuthors = $authorsByBook->get($book->id, collect())->pluck('nama_penulis');
                                $bookCats = $categoriesByBook->get($book->id, collect())->pluck('nama_kategori');
                                $hasEbook = in_array($book->id, $ebookBookIds);
                                $coverPath = $book->cover_image ? 'storage/' . ltrim($book->cover_image, '/') : null;
                                $hasCoverFile = $coverPath && file_exists(public_path($coverPath));
                                $fallbackBg = $palette[$index % count($palette)];
                            @endphp

                            <article class="flex flex-col">
                                <div class="aspect-[3/4] {{ $fallbackBg }} rounded-sm mb-3 overflow-hidden border border-[#E6E2D8] relative">
                                    @if($hasCoverFile)
                                        <img
                                            src="{{ asset($coverPath) }}"
                                            alt="Sampul {{ $book->judul }}"
                                            class="w-full h-full object-cover"
                                        >
                                    @else
                                        <div class="w-full h-full p-5 flex flex-col justify-between text-[#F4F3EF]">
                                            <span class="text-[11px] uppercase tracking-wider opacity-80">
                                                {{ $bookCats->first() ?? 'Koleksi' }}
                                            </span>
                                            <h3 class="font-serif-editorial text-lg leading-snug">
                                                {{ $book->judul }}
                                            </h3>
                                            <span class="text-[11px] opacity-75">
                                                {{ $bookAuthors->first() ?? ($book->publisher->nama_penerbit ?? 'E - Library Ku') }}
                                            </span>
                                        </div>
                                    @endif

                                    @if($hasEbook)
                                        <span class="absolute top-2.5 right-2.5 bg-[#FAF9F6]/95 text-[#1E3A2F] text-[10px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded-[2px] border border-[#DED9CD]">
                                            E-Book
                                        </span>
                                    @endif
                                </div>

                                <h4 class="font-medium text-[#1F2421] text-sm line-clamp-1">{{ $book->judul }}</h4>
                                <p class="text-xs text-[#6B706C] mt-0.5 line-clamp-1">
                                    {{ $bookAuthors->isNotEmpty() ? $bookAuthors->implode(', ') : ($book->publisher->nama_penerbit ?? 'Penulis belum tercatat') }}
                                    @if($book->tahun_terbit)
                                        &bull; {{ $book->tahun_terbit }}
                                    @endif
                                </p>
                                <p class="text-[11px] text-[#787E7A] mt-1">
                                    Stok tersedia: <span class="text-[#1F2421] font-medium">{{ $book->stok_tersedia }}</span> / {{ $book->total_stok }}
                                </p>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            <!-- Cara Menggunakan -->
            <section id="cara-pinjam" class="max-w-6xl mx-auto px-6 py-16">
                <h2 class="font-serif-editorial text-2xl md:text-3xl font-semibold text-[#1F2421] mb-10">
                    Cara Menggunakan Perpustakaan
                </h2>

                <div class="grid md:grid-cols-3 gap-8">
                    <div class="border-t border-[#1F2421] pt-5">
                        <span class="text-xs font-medium text-[#6B706C]">01</span>
                        <h3 class="font-medium text-lg text-[#1F2421] mt-2 mb-2">Daftar atau Masuk Akun</h3>
                        <p class="text-sm text-[#545A56] leading-relaxed">
                            Gunakan akun anggota Anda untuk masuk ke sistem dan memantau status peminjaman maupun koleksi bacaan.
                        </p>
                    </div>

                    <div class="border-t border-[#1F2421] pt-5">
                        <span class="text-xs font-medium text-[#6B706C]">02</span>
                        <h3 class="font-medium text-lg text-[#1F2421] mt-2 mb-2">Cari &amp; Filter Koleksi</h3>
                        <p class="text-sm text-[#545A56] leading-relaxed">
                            Temukan buku berdasarkan judul, penulis, ISBN, atau kategori yang tersedia di katalog perpustakaan.
                        </p>
                    </div>

                    <div class="border-t border-[#1F2421] pt-5">
                        <span class="text-xs font-medium text-[#6B706C]">03</span>
                        <h3 class="font-medium text-lg text-[#1F2421] mt-2 mb-2">Pinjam &amp; Baca</h3>
                        <p class="text-sm text-[#545A56] leading-relaxed">
                            Periksa ketersediaan stok fisik atau akses versi e-book yang tersedia sesuai ketentuan perpustakaan.
                        </p>
                    </div>
                </div>
            </section>
        </main>

        <!-- Footer -->
        <footer class="border-t border-[#E6E2D8] bg-[#F4F2EC]">
            <div class="max-w-6xl mx-auto px-6 py-10 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm text-[#6B706C]">
                <div>
                    <span class="font-serif-editorial font-semibold text-[#1F2421]">E - Library Ku</span>
                    <span class="mx-2">&bull;</span>
                    <span>&copy; {{ date('Y') }}. Hak cipta dilindungi.</span>
                </div>
                <div class="flex items-center gap-6">
                    <a href="#koleksi" class="hover:text-[#1F2421] transition-colors">Koleksi</a>
                    <a href="#kategori" class="hover:text-[#1F2421] transition-colors">Kategori</a>
                    <a href="#cara-pinjam" class="hover:text-[#1F2421] transition-colors">Panduan</a>
                </div>
            </div>
        </footer>

    </body>
</html>