<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Katalog Buku
            </h2>
            <a href="{{ route('books.create') }}"
            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-white shadow-sm shadow-indigo-600/20 hover:bg-indigo-700 active:scale-[0.99] transition">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Tambah Buku</span>
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">
                    {{ session('success') }}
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
                        <x-primary-button class="justify-center w-full">Filter</x-primary-button>
                        @if (request()->hasAny(['search', 'category_id']))
                            <a href="{{ route('books.index') }}"
                               class="inline-flex items-center justify-center px-4 py-2 bg-gray-100 border border-gray-300 rounded-md text-xs font-semibold text-gray-700 uppercase hover:bg-gray-200">
                                Reset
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
                                        <div class="font-semibold text-gray-900">{{ $book->judul }}</div>
                                        <div class="text-xs text-gray-500">ISBN: {{ $book->isbn }} • {{ $book->tahun_terbit }}</div>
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
                                    <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                        <a href="{{ route('copies.index', ['book_id' => $book->id]) }}"
                                           class="text-emerald-600 hover:text-emerald-800 font-medium">Stok</a>
                                        <a href="{{ route('books.edit', $book) }}"
                                           class="text-indigo-600 hover:text-indigo-900 font-medium">Edit</a>
                                        
                                        <form action="{{ route('books.destroy', $book) }}" method="POST" class="inline form-delete-book">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-600 hover:text-rose-800 font-medium cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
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

    <!-- SweetAlert2 Script -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // 1. Konfirmasi Hapus Buku dengan SweetAlert2
            document.querySelectorAll('.form-delete-book').forEach(form => {
                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    Swal.fire({
                        title: 'Hapus Buku Ini?',
                        text: "Data buku beserta relasinya akan dihapus permanen.",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#e11d48', // Warna merah (rose-600)
                        cancelButtonColor: '#64748b',   // Warna abu-abu (slate-500)
                        confirmButtonText: 'Ya, Hapus!',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                });
            });

            // 2. Auto-submit Pencarian Real-time saat mengetik
            const searchInput = document.getElementById('searchInput');
            let searchTimeout;
            if (searchInput) {
                searchInput.addEventListener('input', function () {
                    clearTimeout(searchTimeout);
                    searchTimeout = setTimeout(() => {
                        document.getElementById('filterForm').submit();
                    }, 500); // Jeda 500ms
                });
            }

            // 3. Auto-submit saat Kategori dipilih
            const categoryFilter = document.getElementById('categoryFilter');
            if (categoryFilter) {
                categoryFilter.addEventListener('change', function () {
                    document.getElementById('filterForm').submit();
                });
            }
        });
    </script>
</x-app-layout>