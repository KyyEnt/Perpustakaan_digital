<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-lg text-neutral-900 tracking-tight">
            Katalog Buku
        </h2>
    </x-slot>

    <x-slot name="headerActions">
        <a href="{{ route('books.create') }}"
           title="Tambah Buku Baru"
           aria-label="Tambah Buku Baru"
           class="inline-flex items-center gap-2 rounded-full bg-neutral-900 px-4 py-2 text-xs font-semibold text-white hover:bg-neutral-800 active:scale-[0.99] transition">
            <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Tambah Buku</span>
        </a>
    </x-slot>

    <style>
        .swal2-container {
            z-index: 100000 !important;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.72);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.85);
            box-shadow: 0 8px 24px -12px rgba(15, 23, 42, 0.08);
        }

        .glass-control {
            background: rgba(255, 255, 255, 0.82);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1px solid rgba(15, 23, 42, 0.12);
        }

        .glass-control:focus {
            background: rgba(255, 255, 255, 0.96);
            border-color: rgba(15, 23, 42, 0.45);
        }

        @keyframes eyeSoft {
            0%, 100% { transform: scale(1); opacity: 0.92; }
            50% { transform: scale(1.06); opacity: 0.65; }
        }

        @keyframes penSoft {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            50% { transform: translate(0.75px, -0.75px) rotate(-3deg); }
        }

        @keyframes trashSoft {
            0%, 82%, 100% { transform: rotate(0deg); }
            87% { transform: rotate(-4deg); }
            93% { transform: rotate(4deg); }
        }

        .anim-icon-view { animation: eyeSoft 3.4s ease-in-out infinite; transform-origin: center; }
        .anim-icon-edit { animation: penSoft 3.2s ease-in-out infinite; transform-origin: center; }
        .anim-icon-delete { animation: trashSoft 4.6s ease-in-out infinite; transform-origin: center; }

        tbody tr:nth-child(2) .anim-icon-view,
        tbody tr:nth-child(2) .anim-icon-edit,
        tbody tr:nth-child(2) .anim-icon-delete { animation-delay: 0.35s; }
        tbody tr:nth-child(3) .anim-icon-view,
        tbody tr:nth-child(3) .anim-icon-edit,
        tbody tr:nth-child(3) .anim-icon-delete { animation-delay: 0.7s; }
        tbody tr:nth-child(4) .anim-icon-view,
        tbody tr:nth-child(4) .anim-icon-edit,
        tbody tr:nth-child(4) .anim-icon-delete { animation-delay: 1.05s; }
        tbody tr:nth-child(5) .anim-icon-view,
        tbody tr:nth-child(5) .anim-icon-edit,
        tbody tr:nth-child(5) .anim-icon-delete { animation-delay: 1.4s; }
        tbody tr:nth-child(6) .anim-icon-view,
        tbody tr:nth-child(6) .anim-icon-edit,
        tbody tr:nth-child(6) .anim-icon-delete { animation-delay: 1.75s; }
        tbody tr:nth-child(7) .anim-icon-view,
        tbody tr:nth-child(7) .anim-icon-edit,
        tbody tr:nth-child(7) .anim-icon-delete { animation-delay: 2.1s; }
        tbody tr:nth-child(8) .anim-icon-view,
        tbody tr:nth-child(8) .anim-icon-edit,
        tbody tr:nth-child(8) .anim-icon-delete { animation-delay: 2.45s; }
        tbody tr:nth-child(n+9) .anim-icon-view,
        tbody tr:nth-child(n+9) .anim-icon-edit,
        tbody tr:nth-child(n+9) .anim-icon-delete { animation-delay: 2.8s; }

        .action-icon-btn:hover .anim-icon-view,
        .action-icon-btn:hover .anim-icon-edit,
        .action-icon-btn:hover .anim-icon-delete {
            animation-duration: 0.9s;
            opacity: 1;
        }

        @media (prefers-reduced-motion: reduce) {
            .anim-icon-view, .anim-icon-edit, .anim-icon-delete { animation: none; }
        }
    </style>

    <div class="max-w-7xl mx-auto space-y-4">
        @if ($errors->any())
            <div class="glass-card rounded-2xl p-4 text-sm text-rose-800 border-rose-200">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- FILTER & PENCARIAN --}}
        <div class="glass-card rounded-2xl p-4">
            <form method="GET" action="{{ route('books.index') }}" id="filterForm" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                <div class="md:col-span-6">
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-neutral-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.35-5.15a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                        </svg>
                        <input
                            type="text"
                            id="searchInput"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Cari judul, ISBN, atau penulis..."
                            class="glass-control w-full rounded-full py-2 pl-10 pr-4 text-sm text-neutral-900 placeholder:text-neutral-400 focus:outline-none transition"
                            autocomplete="off"
                        />
                    </div>
                </div>

                <div class="md:col-span-3">
                    <select name="category_id" id="categoryFilter"
                            class="glass-control w-full rounded-full py-2 px-4 text-sm font-medium text-neutral-900 focus:outline-none transition cursor-pointer">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>
                                {{ $category->nama_kategori }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-3 flex items-center gap-2">
                    <button type="submit"
                            title="Terapkan Filter Pencarian dan Kategori"
                            aria-label="Filter"
                            class="inline-flex items-center justify-center gap-1.5 flex-1 rounded-full bg-neutral-900 px-4 py-2 text-xs font-semibold text-white hover:bg-neutral-800 transition cursor-pointer">
                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4.5h18M6.75 9.75h10.5M10.5 15h3m-1.5 4.5v-4.5" />
                        </svg>
                        <span>Filter</span>
                    </button>

                    <a href="{{ route('books.index') }}"
                       id="btn-reset-book-filter"
                       title="Reset Filter"
                       aria-label="Reset Filter"
                       class="{{ request()->hasAny(['search', 'category_id']) ? 'inline-flex' : 'hidden' }} items-center justify-center gap-1.5 px-3.5 py-2 glass-control rounded-full text-xs font-semibold text-neutral-800 hover:bg-white transition">
                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                        <span>Reset</span>
                    </a>
                </div>
            </form>
        </div>

        {{-- TABEL KATALOG --}}
        <div class="glass-card rounded-2xl overflow-hidden">
            <div id="table-wrapper-book">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-neutral-200/80 text-sm">
                        <thead class="bg-white/60 text-neutral-600 text-[11px] font-semibold uppercase tracking-wider border-b border-neutral-200/80">
                            <tr>
                                <th class="px-4 py-3 text-left">Cover</th>
                                <th class="px-4 py-3 text-left">Judul & ISBN</th>
                                <th class="px-4 py-3 text-left">Penulis</th>
                                <th class="px-4 py-3 text-left">Penerbit</th>
                                <th class="px-4 py-3 text-left">Kategori</th>
                                <th class="px-4 py-3 text-center">Stok</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-book" class="divide-y divide-neutral-200/70">
                            @forelse ($books as $book)
                                <tr class="bg-white/30 hover:bg-white/80 transition-colors">
                                    <td class="px-4 py-3 align-middle">
                                        @if ($book->cover_image)
                                            <img src="{{ asset('storage/' . $book->cover_image) }}"
                                                 alt="{{ $book->judul }}"
                                                 class="w-11 h-14 object-cover rounded-lg border border-white/90 shadow-2xs">
                                        @else
                                            <div class="w-11 h-14 rounded-lg glass-control text-neutral-500 text-[10px] font-medium flex items-center justify-center text-center leading-tight px-1">
                                                No Cover
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 align-middle">
                                        <a href="{{ route('books.show', $book) }}" class="font-semibold text-neutral-900 hover:underline underline-offset-4 transition">
                                            {{ $book->judul }}
                                        </a>
                                        <div class="text-xs text-neutral-500 mt-0.5">
                                            ISBN: <span class="font-mono text-neutral-700">{{ $book->isbn ?? '-' }}</span> • {{ $book->tahun_terbit ?? '-' }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 align-middle text-neutral-700">
                                        {{ $book->authors->pluck('nama_penulis')->join(', ') ?: '-' }}
                                    </td>
                                    <td class="px-4 py-3 align-middle text-neutral-700">
                                        {{ $book->publisher?->nama_penerbit ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 align-middle">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach ($book->categories as $cat)
                                                <span class="glass-control px-2.5 py-0.5 text-xs font-medium rounded-full text-neutral-800">
                                                    {{ $cat->nama_kategori }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 align-middle text-center whitespace-nowrap font-mono">
                                        <span class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-semibold {{ $book->stok_tersedia > 0 ? 'bg-neutral-900 text-white' : 'bg-rose-100 text-rose-800 border border-rose-200' }}">
                                            {{ $book->stok_tersedia }}
                                            <span class="opacity-65">/ {{ $book->total_stok }}</span>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 align-middle text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <a href="{{ route('books.show', $book) }}"
                                               title="Detail & Stok"
                                               aria-label="Detail & Stok"
                                               class="action-icon-btn glass-control inline-flex items-center justify-center rounded-full p-2 text-neutral-700 hover:bg-neutral-900 hover:text-white active:scale-95 transition">
                                                <svg class="anim-icon-view h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                </svg>
                                            </a>

                                            <a href="{{ route('books.edit', $book) }}"
                                               title="Edit"
                                               aria-label="Edit"
                                               class="action-icon-btn glass-control inline-flex items-center justify-center rounded-full p-2 text-neutral-700 hover:bg-neutral-900 hover:text-white active:scale-95 transition">
                                                <svg class="anim-icon-edit h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                                </svg>
                                            </a>

                                            <form action="{{ route('books.destroy', $book) }}"
                                                  method="POST"
                                                  class="inline form-delete-book"
                                                  data-book-title="{{ $book->judul }}"
                                                  data-book-stock="{{ $book->total_stok }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        title="Hapus"
                                                        aria-label="Hapus"
                                                        class="action-icon-btn glass-control inline-flex items-center justify-center rounded-full p-2 text-rose-700 hover:bg-rose-600 hover:text-white active:scale-95 transition cursor-pointer">
                                                    <svg class="anim-icon-delete h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-10 text-center text-neutral-500">
                                        Belum ada data buku.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div id="pagination-book">
                    @if ($books->hasPages())
                        <div class="p-4 border-t border-neutral-200/80 bg-white/40">
                            {{ $books->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        (function () {
            if (window.__bookIndexInitialized) return;
            window.__bookIndexInitialized = true;

            function initBookIndexPage() {
                const filterForm = document.getElementById('filterForm');
                const searchInput = document.getElementById('searchInput');
                const categoryFilter = document.getElementById('categoryFilter');
                const resetBtn = document.getElementById('btn-reset-book-filter');
                if (!filterForm && !searchInput) return;

                @if (session('success'))
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: @json(session('success')),
                            confirmButtonColor: '#171717',
                            confirmButtonText: 'OK'
                        });
                    }
                @endif

                @if (session('error'))
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: @json(session('error')),
                            confirmButtonColor: '#e11d48',
                            confirmButtonText: 'Mengerti'
                        });
                    }
                @endif

                function syncResetVisibility() {
                    if (!resetBtn) return;
                    const hasKeyword = searchInput && searchInput.value.trim() !== '';
                    const hasCategory = categoryFilter && categoryFilter.value !== '';
                    if (hasKeyword || hasCategory) {
                        resetBtn.classList.remove('hidden');
                        resetBtn.classList.add('inline-flex');
                    } else {
                        resetBtn.classList.add('hidden');
                        resetBtn.classList.remove('inline-flex');
                    }
                }

                function bindRowActions() {
                    document.querySelectorAll('.form-delete-book').forEach((form) => {
                        if (form.dataset.bound) return;
                        form.dataset.bound = '1';
                        form.addEventListener('submit', function (e) {
                            e.preventDefault();
                            const title = form.dataset.bookTitle || 'buku ini';
                            const stock = parseInt(form.dataset.bookStock || '0', 10);

                            if (typeof Swal === 'undefined') {
                                if (confirm(`Hapus ${title}?`)) form.submit();
                                return;
                            }

                            Swal.fire({
                                title: 'Hapus Buku Ini?',
                                html: `Buku <strong>${title}</strong> (Total stok: <strong>${stock}</strong>) beserta seluruh eksemplarnya akan dihapus permanen.`,
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonColor: '#e11d48',
                                cancelButtonColor: '#525252',
                                confirmButtonText: 'Ya, Hapus!',
                                cancelButtonText: 'Batal'
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    form.submit();
                                }
                            });
                        });
                    });
                }

                async function performLiveSearch(customUrl = null) {
                    if (!filterForm) return;

                    if (window.__bookSearchController) {
                        window.__bookSearchController.abort();
                    }
                    window.__bookSearchController = new AbortController();

                    const url = customUrl
                        ? new URL(customUrl, window.location.origin)
                        : new URL(filterForm.action, window.location.origin);

                    if (!customUrl) {
                        const keyword = searchInput ? searchInput.value.trim() : '';
                        const categoryId = categoryFilter ? categoryFilter.value : '';

                        if (keyword) {
                            url.searchParams.set('search', keyword);
                        } else {
                            url.searchParams.delete('search');
                        }

                        if (categoryId) {
                            url.searchParams.set('category_id', categoryId);
                        } else {
                            url.searchParams.delete('category_id');
                        }
                    }

                    syncResetVisibility();
                    window.history.replaceState({}, '', url.toString());

                    try {
                        const response = await fetch(url.toString(), {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                            signal: window.__bookSearchController.signal
                        });
                        if (!response.ok) return;

                        const html = await response.text();
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const newTbody = doc.getElementById('tbody-book');
                        const currentTbody = document.getElementById('tbody-book');
                        const newPagination = doc.getElementById('pagination-book');
                        const currentPagination = document.getElementById('pagination-book');

                        if (newTbody && currentTbody) {
                            currentTbody.innerHTML = newTbody.innerHTML;
                        }
                        if (newPagination && currentPagination) {
                            currentPagination.innerHTML = newPagination.innerHTML;
                        }
                        bindRowActions();
                    } catch (err) {
                        if (err.name !== 'AbortError') console.error(err);
                    }
                }

                if (filterForm && !filterForm.dataset.searchBound) {
                    filterForm.dataset.searchBound = '1';
                    filterForm.addEventListener('submit', function (e) {
                        e.preventDefault();
                        clearTimeout(window.__bookSearchTimer);
                        performLiveSearch();
                    });
                }

                if (searchInput && !searchInput.dataset.searchBound) {
                    searchInput.dataset.searchBound = '1';
                    searchInput.addEventListener('input', function () {
                        clearTimeout(window.__bookSearchTimer);
                        window.__bookSearchTimer = setTimeout(() => {
                            performLiveSearch();
                        }, 250);
                    });
                }

                if (categoryFilter && !categoryFilter.dataset.searchBound) {
                    categoryFilter.dataset.searchBound = '1';
                    categoryFilter.addEventListener('change', function () {
                        clearTimeout(window.__bookSearchTimer);
                        performLiveSearch();
                    });
                }

                if (resetBtn && !resetBtn.dataset.searchBound) {
                    resetBtn.dataset.searchBound = '1';
                    resetBtn.addEventListener('click', function (e) {
                        e.preventDefault();
                        if (searchInput) searchInput.value = '';
                        if (categoryFilter) categoryFilter.value = '';
                        clearTimeout(window.__bookSearchTimer);
                        performLiveSearch(resetBtn.href);
                    });
                }

                bindRowActions();
                syncResetVisibility();
            }

            document.addEventListener('DOMContentLoaded', initBookIndexPage);
        })();
    </script>
</x-app-layout>