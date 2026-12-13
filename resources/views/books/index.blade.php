<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Katalog Buku
        </h2>
    </x-slot>

    <x-slot name="headerActions">
        <a href="{{ route('books.create') }}"
           title="Tambah Buku Baru"
           aria-label="Tambah Buku Baru"
           class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-white shadow-sm shadow-indigo-600/20 hover:bg-indigo-700 active:scale-[0.99] transition">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Tambah Buku</span>
        </a>
    </x-slot>

    <style>
        @keyframes eyeSoft {
            0%, 100% {
                transform: scale(1);
                opacity: 0.92;
            }
            50% {
                transform: scale(1.06);
                opacity: 0.65;
            }
        }

        @keyframes penSoft {
            0%, 100% {
                transform: translate(0, 0) rotate(0deg);
            }
            50% {
                transform: translate(0.75px, -0.75px) rotate(-3deg);
            }
        }

        @keyframes trashSoft {
            0%, 82%, 100% {
                transform: rotate(0deg);
            }
            87% {
                transform: rotate(-4deg);
            }
            93% {
                transform: rotate(4deg);
            }
        }

        .anim-icon-view {
            animation: eyeSoft 3.4s ease-in-out infinite;
            transform-origin: center;
        }

        .anim-icon-edit {
            animation: penSoft 3.2s ease-in-out infinite;
            transform-origin: center;
        }

        .anim-icon-delete {
            animation: trashSoft 4.6s ease-in-out infinite;
            transform-origin: center;
        }

        /* Jeda delay bertingkat per baris agar tidak ramai saat banyak buku */
        tbody tr:nth-child(2) .anim-icon-view,
        tbody tr:nth-child(2) .anim-icon-edit,
        tbody tr:nth-child(2) .anim-icon-delete {
            animation-delay: 0.35s;
        }
        tbody tr:nth-child(3) .anim-icon-view,
        tbody tr:nth-child(3) .anim-icon-edit,
        tbody tr:nth-child(3) .anim-icon-delete {
            animation-delay: 0.7s;
        }
        tbody tr:nth-child(4) .anim-icon-view,
        tbody tr:nth-child(4) .anim-icon-edit,
        tbody tr:nth-child(4) .anim-icon-delete {
            animation-delay: 1.05s;
        }
        tbody tr:nth-child(5) .anim-icon-view,
        tbody tr:nth-child(5) .anim-icon-edit,
        tbody tr:nth-child(5) .anim-icon-delete {
            animation-delay: 1.4s;
        }
        tbody tr:nth-child(6) .anim-icon-view,
        tbody tr:nth-child(6) .anim-icon-edit,
        tbody tr:nth-child(6) .anim-icon-delete {
            animation-delay: 1.75s;
        }
        tbody tr:nth-child(7) .anim-icon-view,
        tbody tr:nth-child(7) .anim-icon-edit,
        tbody tr:nth-child(7) .anim-icon-delete {
            animation-delay: 2.1s;
        }
        tbody tr:nth-child(8) .anim-icon-view,
        tbody tr:nth-child(8) .anim-icon-edit,
        tbody tr:nth-child(8) .anim-icon-delete {
            animation-delay: 2.45s;
        }
        tbody tr:nth-child(n+9) .anim-icon-view,
        tbody tr:nth-child(n+9) .anim-icon-edit,
        tbody tr:nth-child(n+9) .anim-icon-delete {
            animation-delay: 2.8s;
        }

        .action-icon-btn:hover .anim-icon-view,
        .action-icon-btn:hover .anim-icon-edit,
        .action-icon-btn:hover .anim-icon-delete {
            animation-duration: 0.9s;
            opacity: 1;
        }

        @media (prefers-reduced-motion: reduce) {
            .anim-icon-view,
            .anim-icon-edit,
            .anim-icon-delete {
                animation: none;
            }
        }
    </style>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if ($errors->any())
                <div class="p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="GET" action="{{ route('books.index') }}" id="filterForm" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="md:col-span-2">
                        <x-text-input
                            type="text"
                            id="searchInput"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Cari judul, ISBN, atau penulis..."
                            class="w-full"
                        />
                    </div>

                    <div>
                        <select name="category_id" id="categoryFilter"
                                class="w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            <option value="">Semua Kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>
                                    {{ $category->nama_kategori }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex gap-2">
                        <button type="submit"
                                title="Terapkan Filter Pencarian dan Kategori"
                                aria-label="Filter"
                                class="inline-flex items-center justify-center gap-1.5 w-full rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white shadow-xs hover:bg-indigo-700 transition cursor-pointer">
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 4.5h18M6.75 9.75h10.5M10.5 15h3m-1.5 4.5v-4.5" />
                            </svg>
                            <span>Filter</span>
                        </button>

                        @if (request()->hasAny(['search', 'category_id']))
                            <a href="{{ route('books.index') }}"
                               title="Reset Filter"
                               aria-label="Reset Filter"
                               class="inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-gray-100 border border-gray-300 rounded-md text-xs font-semibold text-gray-700 uppercase hover:bg-gray-200 transition">
                                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                                </svg>
                                <span>Reset</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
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
                        <tbody class="divide-y divide-gray-200">
                            @forelse ($books as $book)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3">
                                        @if ($book->cover_image)
                                            <img src="{{ asset('storage/' . $book->cover_image) }}"
                                                 alt="{{ $book->judul }}"
                                                 class="w-12 h-16 object-cover rounded border">
                                        @else
                                            <div class="w-12 h-16 rounded border bg-slate-100 text-slate-400 text-[10px] flex items-center justify-center">
                                                No Cover
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('books.show', $book) }}" class="font-semibold text-gray-900 hover:text-indigo-600 transition">
                                            {{ $book->judul }}
                                        </a>
                                        <div class="text-xs text-gray-500">ISBN: {{ $book->isbn ?? '-' }} • {{ $book->tahun_terbit ?? '-' }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-gray-700">
                                        {{ $book->authors->pluck('nama_penulis')->join(', ') ?: '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-gray-700">
                                        {{ $book->publisher?->nama_penerbit ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach ($book->categories as $cat)
                                                <span class="px-2 py-0.5 text-xs rounded-full bg-indigo-50 text-indigo-700">
                                                    {{ $cat->nama_kategori }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="font-semibold {{ $book->stok_tersedia > 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                            {{ $book->stok_tersedia }}
                                        </span>
                                        <span class="text-gray-400">/ {{ $book->total_stok }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <a href="{{ route('books.show', $book) }}"
                                               title="Detail & Stok"
                                               aria-label="Detail & Stok"
                                               class="action-icon-btn inline-flex items-center justify-center rounded-lg bg-emerald-50 border border-emerald-200/80 p-2 text-emerald-700 hover:bg-emerald-100 active:scale-95 transition">
                                                <svg class="anim-icon-view h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                </svg>
                                            </a>

                                            <a href="{{ route('books.edit', $book) }}"
                                               title="Edit"
                                               aria-label="Edit"
                                               class="action-icon-btn inline-flex items-center justify-center rounded-lg bg-indigo-50 border border-indigo-200/80 p-2 text-indigo-700 hover:bg-indigo-100 active:scale-95 transition">
                                                <svg class="anim-icon-edit h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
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
                                                        class="action-icon-btn inline-flex items-center justify-center rounded-lg bg-rose-50 border border-rose-200/80 p-2 text-rose-700 hover:bg-rose-100 active:scale-95 transition cursor-pointer">
                                                    <svg class="anim-icon-delete h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                                        Belum ada data buku.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($books->hasPages())
                    <div class="p-4 border-t border-gray-200">
                        {{ $books->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: @json(session('success')),
                    confirmButtonColor: '#4f46e5',
                    confirmButtonText: 'OK'
                });
            @endif

            @if (session('error'))
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal!',
                    text: @json(session('error')),
                    confirmButtonColor: '#e11d48',
                    confirmButtonText: 'Mengerti'
                });
            @endif

            document.querySelectorAll('.form-delete-book').forEach(form => {
                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    const title = form.dataset.bookTitle || 'buku ini';
                    const stock = parseInt(form.dataset.bookStock || '0', 10);

                    Swal.fire({
                        title: 'Hapus Buku Ini?',
                        html: `Buku <strong>${title}</strong> (Total stok: <strong>${stock}</strong>) beserta seluruh eksemplarnya akan dihapus permanen.`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#e11d48',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, Hapus!',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                });
            });

            const searchInput = document.getElementById('searchInput');
            let searchTimeout;
            if (searchInput) {
                searchInput.addEventListener('input', function () {
                    clearTimeout(searchTimeout);
                    searchTimeout = setTimeout(() => {
                        document.getElementById('filterForm').submit();
                    }, 500);
                });
            }

            const categoryFilter = document.getElementById('categoryFilter');
            if (categoryFilter) {
                categoryFilter.addEventListener('change', function () {
                    document.getElementById('filterForm').submit();
                });
            }
        });
    </script>
</x-app-layout>