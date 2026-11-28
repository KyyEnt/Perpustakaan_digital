<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Eksemplar Buku Fisik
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

            <!-- Form Tambah Eksemplar -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('copies.store') }}" class="grid grid-cols-1 md:grid-cols-6 gap-3">
                    @csrf
                    <div class="md:col-span-2">
                        <select name="id_buku" required class="w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                            <option value="">-- Pilih Buku --</option>
                            @foreach ($books as $book)
                                <option value="{{ $book->id }}" @selected(old('id_buku') == $book->id)>
                                    {{ $book->judul }} ({{ $book->isbn }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <select name="id_rak" required class="w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                            <option value="">-- Pilih Rak --</option>
                            @foreach ($racks as $rack)
                                <option value="{{ $rack->id }}" @selected(old('id_rak') == $rack->id)>
                                    {{ $rack->kode_rak }} - {{ $rack->nama_rak }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-text-input type="text" name="kode_barcode" value="{{ old('kode_barcode') }}" placeholder="Kode barcode unik" class="w-full text-sm" required />
                    </div>

                    <div class="flex gap-2">
                        <select name="kondisi" required class="w-1/2 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                            @foreach (['Bagus', 'Rusak', 'Hilang'] as $kondisi)
                                <option value="{{ $kondisi }}" @selected(old('kondisi', 'Bagus') === $kondisi)>{{ $kondisi }}</option>
                            @endforeach
                        </select>

                        <select name="status" required class="w-1/2 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                            @foreach (['Tersedia', 'Dipinjam', 'Perawatan'] as $status)
                                <option value="{{ $status }}" @selected(old('status', 'Tersedia') === $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-primary-button class="w-full justify-center">Tambah</x-primary-button>
                    </div>
                </form>
            </div>

            <!-- Filter & Tabel -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                <form method="GET" action="{{ route('copies.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <x-text-input type="text" name="search" value="{{ request('search') }}" placeholder="Cari barcode, judul, atau rak..." class="w-full" />

                    <select name="book_id" class="w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                        <option value="">Semua Buku</option>
                        @foreach ($books as $book)
                            <option value="{{ $book->id }}" @selected(request('book_id') == $book->id)>{{ $book->judul }}</option>
                        @endforeach
                    </select>

                    <select name="status" class="w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                        <option value="">Semua Status</option>
                        @foreach (['Tersedia', 'Dipinjam', 'Perawatan'] as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                        @endforeach
                    </select>

                    <div class="flex gap-2">
                        <x-primary-button class="w-full justify-center">Filter</x-primary-button>
                        @if (request()->hasAny(['search', 'book_id', 'status']))
                            <a href="{{ route('copies.index') }}" class="inline-flex items-center justify-center px-3 py-2 bg-gray-100 border border-gray-300 rounded-md text-xs font-semibold text-gray-700 uppercase">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                            <tr>
                                <th class="px-4 py-3 text-left">Buku</th>
                                <th class="px-4 py-3 text-left">Rak</th>
                                <th class="px-4 py-3 text-left">Barcode</th>
                                <th class="px-4 py-3 text-left">Kondisi</th>
                                <th class="px-4 py-3 text-left">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse ($copies as $copy)
                                <tr>
                                    <td colspan="6" class="px-4 py-3">
                                        <form method="POST" action="{{ route('copies.update', $copy) }}" class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center">
                                            @csrf
                                            @method('PUT')
                                            <div class="md:col-span-3">
                                                <select name="id_buku" class="w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-xs">
                                                    @foreach ($books as $book)
                                                        <option value="{{ $book->id }}" @selected($copy->id_buku == $book->id)>{{ $book->judul }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="md:col-span-2">
                                                <select name="id_rak" class="w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-xs">
                                                    @foreach ($racks as $rack)
                                                        <option value="{{ $rack->id }}" @selected($copy->id_rak == $rack->id)>{{ $rack->kode_rak }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="md:col-span-2">
                                                <x-text-input type="text" name="kode_barcode" value="{{ $copy->kode_barcode }}" class="w-full py-1.5 text-xs" required />
                                            </div>
                                            <div class="md:col-span-1">
                                                <select name="kondisi" class="w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-xs">
                                                    @foreach (['Bagus', 'Rusak', 'Hilang'] as $kondisi)
                                                        <option value="{{ $kondisi }}" @selected($copy->kondisi === $kondisi)>{{ $kondisi }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="md:col-span-2">
                                                <select name="status" class="w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-xs">
                                                    @foreach (['Tersedia', 'Dipinjam', 'Perawatan'] as $status)
                                                        <option value="{{ $status }}" @selected($copy->status === $status)>{{ $status }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="md:col-span-2 flex items-center justify-end gap-2">
                                                <button type="submit" class="px-2.5 py-1 text-xs font-semibold rounded bg-indigo-50 text-indigo-700 hover:bg-indigo-100">
                                                    Simpan
                                                </button>
                                                <button type="submit" form="delete-copy-{{ $copy->id }}"
                                                        onclick="return confirm('Hapus eksemplar ini?')"
                                                        class="text-rose-600 hover:text-rose-800 text-xs font-medium">
                                                    Hapus
                                                </button>
                                            </div>
                                        </form>
                                        <form id="delete-copy-{{ $copy->id }}" method="POST" action="{{ route('copies.destroy', $copy) }}" class="hidden">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-6 text-center text-gray-500">
                                        Belum ada data eksemplar buku.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($copies->hasPages())
                    <div class="pt-2">
                        {{ $copies->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>