<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Koleksi E-Book
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Form Unggah E-Book -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('ebooks.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-center">
                    @csrf
                    <select name="id_buku" required class="w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                        <option value="">-- Pilih Buku --</option>
                        @foreach ($books as $book)
                            <option value="{{ $book->id }}" @selected(old('id_buku') == $book->id)>
                                {{ $book->judul }}
                            </option>
                        @endforeach
                    </select>

                    <select name="format_file" required class="w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                        @foreach (['pdf', 'epub', 'mobi'] as $fmt)
                            <option value="{{ $fmt }}" @selected(old('format_file', 'pdf') === $fmt)>
                                {{ strtoupper($fmt) }}
                            </option>
                        @endforeach
                    </select>

                    <input type="file" name="file_ebook" required
                           class="w-full text-sm text-gray-700 file:mr-3 file:py-2 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100" />

                    <x-primary-button class="justify-center">Unggah E-Book</x-primary-button>
                </form>
            </div>

            <!-- Pencarian & Daftar E-Book -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                <form method="GET" action="{{ route('ebooks.index') }}" class="flex flex-col sm:flex-row gap-2">
                    <x-text-input type="text" name="search" value="{{ request('search') }}" placeholder="Cari judul buku atau ISBN..." class="w-full sm:w-72" />
                    <select name="format_file" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                        <option value="">Semua Format</option>
                        @foreach (['pdf', 'epub', 'mobi'] as $fmt)
                            <option value="{{ $fmt }}" @selected(request('format_file') === $fmt)>{{ strtoupper($fmt) }}</option>
                        @endforeach
                    </select>
                    <x-secondary-button type="submit">Filter</x-secondary-button>
                </form>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                            <tr>
                                <th class="px-4 py-3 text-left">Judul Buku</th>
                                <th class="px-4 py-3 text-left">Format</th>
                                <th class="px-4 py-3 text-left">Ukuran</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse ($ebooks as $ebook)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-gray-900">
                                        {{ $ebook->book?->judul ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 uppercase text-xs font-semibold text-indigo-700">
                                        {{ $ebook->format_file }}
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">
                                        {{ number_format((float) $ebook->ukuran_file, 2) }} MB
                                    </td>
                                    <td class="px-4 py-3 text-right space-x-3 whitespace-nowrap">
                                        <a href="{{ route('ebooks.download', $ebook) }}" class="text-indigo-600 hover:text-indigo-900 font-medium">
                                            Unduh
                                        </a>
                                        
                                        <!-- Form Hapus dengan SweetAlert2 -->
                                        <form id="delete-form-{{ $ebook->id }}" method="POST" action="{{ route('ebooks.destroy', $ebook) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" onclick="confirmDelete('{{ $ebook->id }}')" class="text-rose-600 hover:text-rose-800 font-medium">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-6 text-center text-gray-500">
                                        Belum ada file e-book.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($ebooks->hasPages())
                    <div class="pt-2">
                        {{ $ebooks->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Script JavaScript SweetAlert2 -->
    <script>
        function confirmDelete(id) {
            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: "File e-book yang dihapus tidak dapat dikembalikan!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48', // Warna merah (rose-600)
                cancelButtonColor: '#6b7280',  // Warna abu-abu (gray-500)
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete-form-' + id).submit();
                }
            });
        }
    </script>
</x-app-layout>