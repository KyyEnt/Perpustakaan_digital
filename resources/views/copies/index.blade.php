<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Eksemplar Buku Fisik
        </h2>
    </x-slot>

    <!-- Notifikasi Jendela Mengambang di Tengah Layar -->
    @if (session('center_notification'))
        <div
            x-data="{ open: true }"
            x-show="open"
            x-cloak
            style="position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: 9999;"
            class="w-[calc(100%-2rem)] max-w-md rounded-2xl bg-white p-5 shadow-2xl border border-rose-200 ring-1 ring-black/5"
            role="alert"
        >
            <div class="flex items-start gap-3.5">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                </div>

                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900">
                            {{ session('center_notification_title', 'Pemberitahuan') }}
                        </h3>
                        <button
                            type="button"
                            @click="open = false"
                            aria-label="Tutup notifikasi"
                            class="text-slate-400 hover:text-slate-600 transition cursor-pointer"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <p class="mt-1 text-xs sm:text-sm text-slate-600 leading-relaxed">
                        {{ session('center_notification') }}
                    </p>

                    <div class="mt-3.5 flex justify-end">
                        <button
                            type="button"
                            @click="open = false"
                            class="inline-flex items-center rounded-lg bg-rose-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-rose-700 transition cursor-pointer"
                        >
                            Mengerti
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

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
                                    {{ $book->judul }} ({{ $book->isbn }}) — Terdaftar: {{ $book->copies_count ?? 0 }}/{{ $book->total_stok }}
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

            <!-- Hapus Otomatis Berdasarkan Buku & Jumlah -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="mb-3">
                    <h3 class="text-sm font-bold text-slate-800">Hapus Eksemplar Otomatis Berdasarkan Jumlah</h3>
                    <p class="text-xs text-slate-500">Pilih buku dan masukkan jumlah eksemplar yang ingin dihapus; sistem otomatis memilih eksemplar terbaru yang tidak sedang dipinjam.</p>
                </div>
                <form method="POST" action="{{ route('copies.bulk-destroy-by-count') }}"
                      onsubmit="return confirm('Yakin ingin menghapus otomatis sejumlah eksemplar dari buku yang dipilih?');"
                      class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                    @csrf
                    @method('DELETE')
                    <div class="md:col-span-6">
                        <select name="target_book_id" required class="w-full border-gray-300 focus:border-rose-500 focus:ring-rose-500 rounded-md shadow-sm text-sm">
                            <option value="">-- Pilih Buku yang Eksemplarnya Ingin Dihapus --</option>
                            @foreach ($books as $book)
                                <option value="{{ $book->id }}" @selected(old('target_book_id', request('book_id')) == $book->id)>
                                    {{ $book->judul }} (Eksemplar terdaftar: {{ $book->copies_count ?? 0 }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-3">
                        <x-text-input type="number" name="delete_count" min="1" max="5000" value="{{ old('delete_count') }}" placeholder="Jumlah dihapus (cth: 90)" class="w-full text-sm" required />
                    </div>
                    <div class="md:col-span-3">
                        <button type="submit" class="w-full inline-flex items-center justify-center rounded-md bg-rose-600 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-white hover:bg-rose-700 transition cursor-pointer">
                            Pilih & Hapus Otomatis
                        </button>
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

                <!-- Form Hapus Massal Checkbox -->
                <form id="bulk-delete-form" method="POST" action="{{ route('copies.bulk-destroy') }}"
                      onsubmit="return confirm('Hapus semua eksemplar yang dipilih? Stok buku terkait akan diperbarui otomatis.');"
                      class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-rose-100 bg-rose-50/40 px-4 py-2.5">
                    @csrf
                    @method('DELETE')
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                        <input type="checkbox" id="select-all-copies" class="rounded border-gray-300 text-rose-600 focus:ring-rose-500">
                        <span>Pilih semua di halaman ini</span>
                        <span id="selected-copies-count" class="rounded-full bg-white px-2 py-0.5 text-[11px] font-semibold text-slate-600 border">0 dipilih</span>
                    </label>
                    <button type="submit" id="bulk-delete-btn" disabled
                            class="inline-flex items-center rounded-md bg-rose-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer">
                        Hapus Terpilih
                    </button>
                </form>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                            <tr>
                                <th class="px-3 py-3 text-left w-10">Pilih</th>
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
                                    <td class="px-3 py-3 align-middle">
                                        <input type="checkbox"
                                               name="copy_ids[]"
                                               value="{{ $copy->id }}"
                                               form="bulk-delete-form"
                                               class="copy-checkbox rounded border-gray-300 text-rose-600 focus:ring-rose-500 cursor-pointer">
                                    </td>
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
                                                <button type="submit" class="px-2.5 py-1 text-xs font-semibold rounded bg-indigo-50 text-indigo-700 hover:bg-indigo-100 cursor-pointer">
                                                    Simpan
                                                </button>
                                                <button type="submit" form="delete-copy-{{ $copy->id }}"
                                                        onclick="return confirm('Hapus eksemplar ini?')"
                                                        class="text-rose-600 hover:text-rose-800 text-xs font-medium cursor-pointer">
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
                                    <td colspan="7" class="px-4 py-6 text-center text-gray-500">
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

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const selectAll = document.getElementById('select-all-copies');
            const checkboxes = Array.from(document.querySelectorAll('.copy-checkbox'));
            const countBadge = document.getElementById('selected-copies-count');
            const deleteBtn = document.getElementById('bulk-delete-btn');

            const syncSelectionState = () => {
                const checkedCount = checkboxes.filter((cb) => cb.checked).length;
                if (countBadge) {
                    countBadge.textContent = `${checkedCount} dipilih`;
                }
                if (deleteBtn) {
                    deleteBtn.disabled = checkedCount === 0;
                }
                if (selectAll) {
                    selectAll.checked = checkboxes.length > 0 && checkedCount === checkboxes.length;
                    selectAll.indeterminate = checkedCount > 0 && checkedCount < checkboxes.length;
                }
            };

            selectAll?.addEventListener('change', () => {
                checkboxes.forEach((cb) => {
                    cb.checked = selectAll.checked;
                });
                syncSelectionState();
            });

            checkboxes.forEach((cb) => {
                cb.addEventListener('change', syncSelectionState);
            });

            syncSelectionState();
        });
    </script>
</x-app-layout>