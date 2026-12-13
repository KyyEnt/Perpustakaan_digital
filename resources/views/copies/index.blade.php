<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Eksemplar Buku Fisik
        </h2>
    </x-slot>

    @php
        $selectedBookId = (string) request('book_id', '');
        $selectedBook = $selectedBookId !== ''
            ? $books->first(fn ($b) => (string) $b->id === $selectedBookId)
            : null;
        $isDetailMode = !is_null($selectedBook);
    @endphp

    <!-- Tombol Aksi lengkap dengan ikon di Kanan Topbar -->
    <x-slot name="headerActions">
        <button
            type="button"
            onclick="window.dispatchEvent(new CustomEvent('open-bulk-add-modal', { detail: { bookId: '{{ $selectedBook?->id ?? '' }}' } }))"
            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-semibold uppercase tracking-wider text-white shadow-xs hover:bg-indigo-700 transition cursor-pointer"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Generate & Tambah Stok</span>
        </button>

        <button
            type="button"
            onclick="window.dispatchEvent(new CustomEvent('open-bulk-delete-modal', { detail: { bookId: '{{ $selectedBook?->id ?? '' }}' } }))"
            class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-3.5 py-2 text-xs font-semibold uppercase tracking-wider text-white shadow-xs hover:bg-rose-700 transition cursor-pointer"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
            </svg>
            <span>Hapus Otomatis</span>
        </button>
    </x-slot>

    @php
        $booksMeta = $books->map(function ($b) {
            $cleanTitle = preg_replace('/[^A-Za-z]/', '', $b->judul ?? '');
            $letters = strlen($cleanTitle) >= 3 ? strtoupper(substr($cleanTitle, 0, 3)) : str_pad(strtoupper($cleanTitle), 3, 'X');

            $cleanIsbn = preg_replace('/[^0-9]/', '', $b->isbn ?? '');
            $isbnDigits = strlen($cleanIsbn) >= 3 ? substr($cleanIsbn, 0, 3) : str_pad($cleanIsbn, 3, '0', STR_PAD_LEFT);

            return [
                'id' => (string) $b->id,
                'letters' => $letters,
                'isbnDigits' => $isbnDigits,
            ];
        })->keyBy('id');

        $nextStartMap = $nextStartNumbers ?? [];

        $openAddOnLoad = $errors->hasAny(['id_buku', 'id_rak', 'jumlah_stok', 'kondisi', 'status']) && !old('_editing_copy_id');
        $openDeleteOnLoad = $errors->hasAny(['target_book_id', 'delete_count']);
        $openEditOnLoad = (bool) old('_editing_copy_id');

        $searchKeyword = strtolower(trim((string) request('search', '')));
        $filteredBooks = $books->filter(function ($b) use ($searchKeyword) {
            if ($searchKeyword === '') {
                return true;
            }
            $publisherName = $b->publisher?->nama_penerbit ?? '';
            $haystack = strtolower(($b->judul ?? '') . ' ' . ($b->isbn ?? '') . ' ' . $publisherName);
            return str_contains($haystack, $searchKeyword);
        })->values();
    @endphp

    <!-- Pop-up 1: Generate & Tambah Stok Otomatis -->
    <div
        x-data="{
            open: {{ $openAddOnLoad ? 'true' : 'false' }},
            booksMeta: @js($booksMeta),
            nextStartMap: @js($nextStartMap),
            selectedBookId: '{{ old('id_buku', request('book_id', '')) }}',
            qty: {{ (int) old('jumlah_stok', 10) }},
            get activeLetters() {
                if (this.selectedBookId && this.booksMeta[this.selectedBookId]) {
                    return this.booksMeta[this.selectedBookId].letters;
                }
                return 'BKS';
            },
            get activeIsbnDigits() {
                if (this.selectedBookId && this.booksMeta[this.selectedBookId]) {
                    return this.booksMeta[this.selectedBookId].isbnDigits;
                }
                return '000';
            },
            get codeKey() {
                if (this.selectedBookId) {
                    return `${this.activeLetters}-${this.activeIsbnDigits}-B${this.selectedBookId}`;
                }
                return `${this.activeLetters}-${this.activeIsbnDigits}`;
            },
            get suggestedStartNum() {
                const raw = this.nextStartMap ? this.nextStartMap[this.codeKey] : undefined;
                const next = parseInt(raw, 10);
                return Number.isNaN(next) || next < 1 ? 1 : next;
            },
            showModal(detail = {}) {
                if (detail && detail.bookId) {
                    this.selectedBookId = String(detail.bookId);
                }
                this.open = true;
                document.documentElement.style.overflow = 'hidden';
                document.body.style.overflow = 'hidden';
            },
            closeModal() {
                this.open = false;
                document.documentElement.style.overflow = '';
                document.body.style.overflow = '';
            },
            init() {
                if (this.open) {
                    document.documentElement.style.overflow = 'hidden';
                    document.body.style.overflow = 'hidden';
                }
            },
            pad4(n) {
                const num = Math.max(1, parseInt(n || 1, 10));
                return String(num).padStart(4, '0');
            },
            get firstBarcode() {
                const bookId = this.selectedBookId ? this.selectedBookId : '0';
                return `${this.activeLetters}-${this.activeIsbnDigits}-B${bookId}-${this.pad4(this.suggestedStartNum)}`;
            },
            get lastBarcode() {
                const bookId = this.selectedBookId ? this.selectedBookId : '0';
                const s = Math.max(1, parseInt(this.suggestedStartNum || 1, 10));
                const q = Math.max(1, parseInt(this.qty || 1, 10));
                return `${this.activeLetters}-${this.activeIsbnDigits}-B${bookId}-${this.pad4(s + q - 1)}`;
            }
        }"
        @open-bulk-add-modal.window="showModal($event.detail)"
        x-show="open"
        x-cloak
        style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.72);"
        class="flex items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-bulk-add-title"
    >
        <div class="w-full max-w-2xl my-auto rounded-2xl bg-white shadow-2xl border border-slate-200/90 overflow-hidden">
            <div class="h-1.5 w-full bg-gradient-to-r from-indigo-600 via-blue-500 to-sky-400"></div>

            <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-3.5 bg-slate-50/50">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-200/70">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-bulk-add-title" class="text-base font-bold text-slate-900">
                            Tambah Stok & Generate Kode Otomatis
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Sistem merangkai kode dari Judul Buku, ISBN & ID Buku secara otomatis.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    @click="closeModal()"
                    aria-label="Tutup pop-up"
                    class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('copies.bulk-store') }}" id="formBulkAddCopy" class="p-5 sm:p-6 space-y-4">
                @csrf
                @if ($selectedBook)
                    <input type="hidden" name="book_id" value="{{ $selectedBook->id }}">
                @endif

                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-gradient-to-r from-indigo-50/90 to-blue-50/70 border border-indigo-200/70 px-4 py-3">
                    <span class="text-xs font-semibold text-indigo-950 flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-indigo-500 animate-pulse"></span>
                        Pratinjau Kode Otomatis
                    </span>
                    <span class="text-xs sm:text-sm font-mono font-bold text-indigo-700 bg-white/90 px-3 py-1 rounded-lg border border-indigo-200/60">
                        <span x-text="firstBarcode"></span> s.d. <span x-text="lastBarcode"></span>
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="bulk_id_buku" value="Pilih Buku" class="text-xs" />
                        <select id="bulk_id_buku" name="id_buku" x-model="selectedBookId" required
                                class="mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl shadow-sm text-sm">
                            <option value="">-- Pilih Buku --</option>
                            @foreach ($books as $book)
                                <option value="{{ $book->id }}" @selected(old('id_buku', request('book_id')) == $book->id)>
                                    {{ $book->judul }} (Stok: {{ $book->copies_count ?? 0 }})
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('id_buku')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="bulk_id_rak" value="Pilih Rak Penyimpanan" class="text-xs" />
                        <select id="bulk_id_rak" name="id_rak" required
                                class="mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl shadow-sm text-sm">
                            <option value="">-- Pilih Rak --</option>
                            @foreach ($racks as $rack)
                                <option value="{{ $rack->id }}" @selected(old('id_rak') == $rack->id)>
                                    {{ $rack->kode_rak }} - {{ $rack->nama_rak }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('id_rak')" class="mt-1" />
                    </div>
                </div>

                <div>
                    <x-input-label for="jumlah_stok" value="Jumlah Eksemplar yang Ingin Ditambahkan" class="text-xs" />
                    <input id="jumlah_stok" type="number" name="jumlah_stok" x-model.number="qty" min="1" max="2000" required
                           class="mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl shadow-sm text-sm" />
                    <x-input-error :messages="$errors->get('jumlah_stok')" class="mt-1" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="bulk_kondisi" value="Kondisi Buku" class="text-xs" />
                        <select id="bulk_kondisi" name="kondisi" required
                                class="mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl shadow-sm text-sm">
                            @foreach (['Bagus', 'Rusak', 'Hilang'] as $kondisi)
                                <option value="{{ $kondisi }}" @selected(old('kondisi', 'Bagus') === $kondisi)>{{ $kondisi }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-input-label for="bulk_status" value="Status Buku" class="text-xs" />
                        <select id="bulk_status" name="status" required
                                class="mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl shadow-sm text-sm">
                            @foreach (['Tersedia', 'Dipinjam', 'Perawatan'] as $status)
                                <option value="{{ $status }}" @selected(old('status', 'Tersedia') === $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button"
                            @click="closeModal()"
                            class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-xl transition cursor-pointer">
                        Batal
                    </button>
                    <x-primary-button class="justify-center rounded-xl">Generate & Tambah Stok</x-primary-button>
                </div>
            </form>
        </div>
    </div>

    <!-- Pop-up 2: Hapus Otomatis Berdasarkan Jumlah -->
    <div
        x-data="{
            open: {{ $openDeleteOnLoad ? 'true' : 'false' }},
            targetBookId: '{{ old('target_book_id', request('book_id', '')) }}',
            showModal(detail = {}) {
                if (detail && detail.bookId) {
                    this.targetBookId = String(detail.bookId);
                }
                this.open = true;
                document.documentElement.style.overflow = 'hidden';
                document.body.style.overflow = 'hidden';
            },
            closeModal() {
                this.open = false;
                document.documentElement.style.overflow = '';
                document.body.style.overflow = '';
            },
            init() {
                if (this.open) {
                    document.documentElement.style.overflow = 'hidden';
                    document.body.style.overflow = 'hidden';
                }
            }
        }"
        @open-bulk-delete-modal.window="showModal($event.detail)"
        x-show="open"
        x-cloak
        style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.72);"
        class="flex items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-bulk-delete-title"
    >
        <div class="w-full max-w-lg my-auto rounded-2xl bg-white shadow-2xl border border-slate-200/90 overflow-hidden">
            <div class="h-1.5 w-full bg-gradient-to-r from-rose-600 via-pink-500 to-amber-500"></div>

            <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-3.5 bg-rose-50/40">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-600 ring-1 ring-rose-200/80">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-bulk-delete-title" class="text-base font-bold text-slate-900">
                            Hapus Eksemplar Otomatis Berdasarkan Jumlah
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Sistem otomatis memilih eksemplar terbaru yang tidak sedang dipinjam.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    @click="closeModal()"
                    aria-label="Tutup pop-up"
                    class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('copies.bulk-destroy-by-count') }}" id="formBulkDestroyByCount"
                  class="p-5 sm:p-6 space-y-4">
                @csrf
                @method('DELETE')
                @if ($selectedBook)
                    <input type="hidden" name="book_id" value="{{ $selectedBook->id }}">
                @endif

                <div>
                    <x-input-label for="target_book_id" value="Pilih Buku" class="text-xs" />
                    <select id="target_book_id" name="target_book_id" x-model="targetBookId" required
                            class="mt-1 w-full border-gray-300 focus:border-rose-500 focus:ring-rose-500 rounded-xl shadow-sm text-sm">
                        <option value="">-- Pilih Buku yang Eksemplarnya Ingin Dihapus --</option>
                        @foreach ($books as $book)
                            <option value="{{ $book->id }}" @selected(old('target_book_id', request('book_id')) == $book->id)>
                                {{ $book->judul }} (Eksemplar terdaftar: {{ $book->copies_count ?? 0 }})
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('target_book_id')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="delete_count" value="Jumlah Eksemplar Dihapus" class="text-xs" />
                    <x-text-input id="delete_count" type="number" name="delete_count" min="1" max="5000"
                                  value="{{ old('delete_count') }}" placeholder="Contoh: 90"
                                  class="mt-1 w-full text-sm" required />
                    <x-input-error :messages="$errors->get('delete_count')" class="mt-1" />
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button"
                            @click="closeModal()"
                            class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-xl transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="inline-flex items-center justify-center rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-white hover:bg-rose-700 transition cursor-pointer">
                        Pilih & Hapus Otomatis
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Pop-up 3: Modal Edit Eksemplar -->
    <div
        x-data="{
            open: {{ $openEditOnLoad ? 'true' : 'false' }},
            copyId: '{{ old('_editing_copy_id', '') }}',
            actionUrl: '{{ old('_editing_copy_id') ? route('copies.update', old('_editing_copy_id')) : '' }}',
            idBuku: '{{ old('id_buku', $selectedBook?->id ?? '') }}',
            idRak: '{{ old('id_rak', '') }}',
            kodeBarcode: '{{ old('kode_barcode', '') }}',
            kondisi: '{{ old('kondisi', 'Bagus') }}',
            status: '{{ old('status', 'Tersedia') }}',
            showModal(detail = {}) {
                this.copyId = String(detail.id ?? '');
                this.actionUrl = String(detail.updateUrl ?? '');
                this.idBuku = String(detail.idBuku ?? '{{ $selectedBook?->id ?? '' }}');
                this.idRak = String(detail.idRak ?? '');
                this.kodeBarcode = String(detail.kodeBarcode ?? '');
                this.kondisi = String(detail.kondisi ?? 'Bagus');
                this.status = String(detail.status ?? 'Tersedia');
                this.open = true;
                document.documentElement.style.overflow = 'hidden';
                document.body.style.overflow = 'hidden';
            },
            closeModal() {
                this.open = false;
                document.documentElement.style.overflow = '';
                document.body.style.overflow = '';
            },
            init() {
                if (this.open) {
                    document.documentElement.style.overflow = 'hidden';
                    document.body.style.overflow = 'hidden';
                }
            }
        }"
        @open-edit-copy-modal.window="showModal($event.detail)"
        x-show="open"
        x-cloak
        style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99995; overflow-y: auto; background-color: rgba(2, 6, 23, 0.72);"
        class="flex items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-edit-copy-title"
    >
        <div class="w-full max-w-lg my-auto rounded-2xl bg-white shadow-2xl border border-slate-200/90 overflow-hidden">
            <div class="h-1.5 w-full bg-gradient-to-r from-indigo-600 via-sky-500 to-emerald-400"></div>

            <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-3.5 bg-slate-50/50">
                <div>
                    <h3 id="modal-edit-copy-title" class="text-base font-bold text-slate-900">
                        Edit Eksemplar Buku
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Perbarui kode barcode, rak penyimpanan, kondisi, atau status eksemplar.
                    </p>
                </div>

                <button
                    type="button"
                    @click="closeModal()"
                    aria-label="Tutup modal edit"
                    class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" :action="actionUrl" id="formEditCopyModal" class="p-5 sm:p-6 space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="_editing_copy_id" :value="copyId">
                @if ($selectedBook)
                    <input type="hidden" name="book_id" value="{{ $selectedBook->id }}">
                @endif

                <div>
                    <x-input-label for="edit_id_buku" value="Buku" class="text-xs" />
                    <select id="edit_id_buku" name="id_buku" x-model="idBuku" required
                            class="mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl shadow-sm text-sm">
                        @foreach ($books as $book)
                            <option value="{{ $book->id }}">{{ $book->judul }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="edit_id_rak" value="Rak Penyimpanan" class="text-xs" />
                        <select id="edit_id_rak" name="id_rak" x-model="idRak" required
                                class="mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl shadow-sm text-sm">
                            @foreach ($racks as $rack)
                                <option value="{{ $rack->id }}">{{ $rack->kode_rak }} - {{ $rack->nama_rak }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-input-label for="edit_kode_barcode" value="Kode Barcode" class="text-xs" />
                        <input id="edit_kode_barcode" type="text" name="kode_barcode" x-model="kodeBarcode" required
                               class="mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl shadow-sm text-sm font-mono" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="edit_kondisi" value="Kondisi" class="text-xs" />
                        <select id="edit_kondisi" name="kondisi" x-model="kondisi" required
                                class="mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl shadow-sm text-sm">
                            @foreach (['Bagus', 'Rusak', 'Hilang'] as $kondisi)
                                <option value="{{ $kondisi }}">{{ $kondisi }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-input-label for="edit_status" value="Status" class="text-xs" />
                        <select id="edit_status" name="status" x-model="status" required
                                class="mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl shadow-sm text-sm">
                            @foreach (['Tersedia', 'Dipinjam', 'Perawatan'] as $status)
                                <option value="{{ $status }}">{{ $status }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button"
                            @click="closeModal()"
                            class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-xl transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" id="btnConfirmUpdateCopy"
                            class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700 transition cursor-pointer">
                        Update Eksemplar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if ($errors->any())
                <div class="p-4 rounded-2xl bg-rose-50/90 border border-rose-200 text-rose-800 text-xs sm:text-sm shadow-xs">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Ringkasan Cepat -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="rounded-2xl bg-white border border-slate-200/80 p-4 shadow-xs flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            {{ $isDetailMode ? 'Eksemplar Buku Ini' : 'Total Eksemplar' }}
                        </p>
                        <p class="mt-1 text-xl font-bold text-slate-900">
                            {{ method_exists($copies, 'total') ? $copies->total() : $copies->count() }}
                        </p>
                    </div>
                    <span class="h-10 w-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm font-bold">
                        #
                    </span>
                </div>

                <div class="rounded-2xl bg-white border border-slate-200/80 p-4 shadow-xs flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Judul Buku Terdaftar</p>
                        <p class="mt-1 text-xl font-bold text-slate-900">{{ $books->count() }}</p>
                    </div>
                    <span class="h-10 w-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm font-bold">
                        BK
                    </span>
                </div>

                <div class="rounded-2xl bg-white border border-slate-200/80 p-4 shadow-xs flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Lokasi Rak Aktif</p>
                        <p class="mt-1 text-xl font-bold text-slate-900">{{ $racks->count() }}</p>
                    </div>
                    <span class="h-10 w-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-sm font-bold">
                        RK
                    </span>
                </div>
            </div>

            @if (! $isDetailMode)
                <!-- MODE 1: DAFTAR INFORMASI PER BUKU -->
                <div class="bg-white shadow-xs sm:rounded-2xl border border-slate-200/80 overflow-hidden">
                    <div class="h-1 w-full bg-gradient-to-r from-indigo-500/80 via-sky-400/80 to-emerald-400/80"></div>

                    <div class="p-6 space-y-5">
                        <form method="GET" action="{{ route('copies.index') }}" id="bookSearchForm" class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center justify-between">
                            <div class="w-full sm:max-w-md">
                                <x-text-input
                                    type="text"
                                    id="bookListSearchInput"
                                    name="search"
                                    value="{{ request('search') }}"
                                    placeholder="Cari judul buku, ISBN, atau penerbit..."
                                    class="w-full text-xs sm:text-sm rounded-xl"
                                />
                            </div>

                            <div class="flex items-center gap-2.5">
                                @if (request()->filled('search'))
                                    <a href="{{ route('copies.index') }}"
                                       class="inline-flex items-center justify-center px-4 py-2.5 bg-slate-100 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 uppercase hover:bg-slate-200 transition">
                                        Reset
                                    </a>
                                @endif
                            </div>
                        </form>

                        <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] tracking-wider">
                                    <tr>
                                        <th class="px-4 py-3 text-left w-12">No</th>
                                        <th class="px-4 py-3 text-left">Informasi Buku</th>
                                        <th class="px-4 py-3 text-left">ISBN</th>
                                        <th class="px-4 py-3 text-center">Total Stok</th>
                                        <th class="px-4 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200/80 bg-white">
                                    @forelse ($filteredBooks as $index => $book)
                                        @php
                                            $totalEksemplarBuku = (int) ($book->copies_count ?? 0);
                                            $namaPenerbit = $book->publisher?->nama_penerbit ?? '-';
                                        @endphp
                                        <tr class="hover:bg-indigo-50/25 transition-colors">
                                            <td class="px-4 py-3.5 text-slate-500 font-medium">{{ $index + 1 }}</td>
                                            <td class="px-4 py-3.5">
                                                <div class="font-semibold text-slate-900 text-sm">{{ $book->judul }}</div>
                                                <div class="text-[11px] text-slate-500 mt-0.5">
                                                    Penerbit: {{ $namaPenerbit }}
                                                </div>
                                            </td>
                                            <td class="px-4 py-3.5 font-mono text-slate-700">
                                                {{ $book->isbn ?? '-' }}
                                            </td>
                                            <td class="px-4 py-3.5 text-center">
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $totalEksemplarBuku > 0 ? 'bg-indigo-50 text-indigo-700 border border-indigo-200/70' : 'bg-slate-100 text-slate-500 border border-slate-200' }}">
                                                    {{ $totalEksemplarBuku }} Eksemplar
                                                </span>
                                            </td>
                                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                                <a href="{{ route('copies.index', ['book_id' => $book->id]) }}"
                                                   class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white shadow-2xs hover:bg-indigo-700 transition">
                                                    <span>Lihat Eksemplar</span>
                                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                                    </svg>
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                                                Tidak ada data buku yang sesuai dengan pencarian.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @else
                <!-- MODE 2: TABEL EKSEMPLAR BUKU TERPILIH (BERSIH + MODAL EDIT + SWEETALERT) -->
                <div class="bg-white shadow-xs sm:rounded-2xl border border-slate-200/80 overflow-hidden">
                    <div class="h-1 w-full bg-gradient-to-r from-indigo-500/80 via-sky-400/80 to-emerald-400/80"></div>

                    <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <a href="{{ route('copies.index') }}"
                               class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600 hover:text-indigo-800 mb-1 transition">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                                </svg>
                                <span>Kembali ke Daftar Buku</span>
                            </a>
                            <h3 class="text-base font-bold text-slate-900">
                                Eksemplar Buku: {{ $selectedBook->judul }}
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                ISBN: <span class="font-mono">{{ $selectedBook->isbn ?? '-' }}</span>
                                &bull; Penerbit: {{ $selectedBook->publisher?->nama_penerbit ?? '-' }}
                            </p>
                        </div>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                onclick="window.dispatchEvent(new CustomEvent('open-bulk-add-modal', { detail: { bookId: '{{ $selectedBook->id }}' } }))"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-indigo-700 transition cursor-pointer"
                            >
                                + Tambah Stok Buku Ini
                            </button>
                        </div>
                    </div>

                    <div class="p-6 space-y-5">
                        <form method="GET" action="{{ route('copies.index') }}" id="filterForm" class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-center">
                            <input type="hidden" name="book_id" value="{{ $selectedBook->id }}">

                            <div class="md:col-span-6">
                                <x-text-input type="text" id="searchInput" name="search" value="{{ request('search') }}" placeholder="Cari kode barcode atau rak..." class="w-full text-xs sm:text-sm rounded-xl" />
                            </div>

                            <div class="md:col-span-4">
                                <select name="status" id="statusFilter" class="w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl shadow-sm text-xs sm:text-sm">
                                    <option value="">Semua Status</option>
                                    @foreach (['Tersedia', 'Dipinjam', 'Perawatan'] as $status)
                                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="md:col-span-2 flex items-center justify-end gap-2.5">
                                @if (request()->hasAny(['search', 'status']))
                                    <a href="{{ route('copies.index', ['book_id' => $selectedBook->id]) }}" class="w-full inline-flex items-center justify-center px-4 py-2.5 bg-slate-100 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 uppercase hover:bg-slate-200 transition">
                                        Reset
                                    </a>
                                @endif
                            </div>
                        </form>

                        <!-- Bar Hapus Massal Checkbox -->
                        <form id="bulk-delete-form" method="POST" action="{{ route('copies.bulk-destroy') }}"
                              class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-rose-200/70 bg-rose-50/50 px-4 py-3">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="book_id" value="{{ $selectedBook->id }}">
                            <label class="inline-flex items-center gap-2.5 text-xs font-medium text-slate-700 cursor-pointer">
                                <input type="checkbox" id="select-all-copies" class="rounded border-gray-300 text-rose-600 focus:ring-rose-500">
                                <span>Pilih semua di halaman ini</span>
                                <span id="selected-copies-count" class="rounded-full bg-white px-2.5 py-0.5 text-[11px] font-semibold text-slate-700 border border-rose-200/70">0 dipilih</span>
                            </label>
                            <button type="submit" id="bulk-delete-btn" disabled
                                    class="inline-flex items-center rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-rose-700 disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer">
                                Hapus Terpilih
                            </button>
                        </form>

                        <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] tracking-wider">
                                    <tr>
                                        <th class="px-4 py-3 text-left w-10">Pilih</th>
                                        <th class="px-4 py-3 text-left w-12">No</th>
                                        <th class="px-4 py-3 text-left">Kode Barcode</th>
                                        <th class="px-4 py-3 text-left">Lokasi Rak</th>
                                        <th class="px-4 py-3 text-left">Kondisi</th>
                                        <th class="px-4 py-3 text-left">Status</th>
                                        <th class="px-4 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200/80 bg-white">
                                    @forelse ($copies as $idx => $copy)
                                        @php
                                            $rowNumber = method_exists($copies, 'firstItem') ? ($copies->firstItem() + $idx) : ($idx + 1);
                                        @endphp
                                        <tr class="hover:bg-indigo-50/25 transition-colors">
                                            <td class="px-4 py-3.5 align-middle">
                                                <input type="checkbox"
                                                       name="copy_ids[]"
                                                       value="{{ $copy->id }}"
                                                       form="bulk-delete-form"
                                                       class="copy-checkbox rounded border-gray-300 text-rose-600 focus:ring-rose-500 cursor-pointer">
                                            </td>
                                            <td class="px-4 py-3.5 text-slate-500 font-medium">{{ $rowNumber }}</td>
                                            <td class="px-4 py-3.5 font-mono font-semibold text-slate-900">
                                                {{ $copy->kode_barcode }}
                                            </td>
                                            <td class="px-4 py-3.5 text-slate-700">
                                                @if ($copy->rack)
                                                    <span class="font-semibold text-slate-800">{{ $copy->rack->kode_rak }}</span>
                                                    @if (!empty($copy->rack->nama_rak))
                                                        <span class="text-slate-500"> - {{ $copy->rack->nama_rak }}</span>
                                                    @endif
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td class="px-4 py-3.5">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold
                                                    {{ $copy->kondisi === 'Bagus' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/70' : ($copy->kondisi === 'Rusak' ? 'bg-amber-50 text-amber-700 border border-amber-200/70' : 'bg-rose-50 text-rose-700 border border-rose-200/70') }}">
                                                    {{ $copy->kondisi }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3.5">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold
                                                    {{ $copy->status === 'Tersedia' ? 'bg-sky-50 text-sky-700 border border-sky-200/70' : ($copy->status === 'Dipinjam' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200/70' : 'bg-slate-100 text-slate-700 border border-slate-200') }}">
                                                    {{ $copy->status }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                                <div class="inline-flex items-center justify-end gap-2">
                                                    <button
                                                        type="button"
                                                        onclick="window.dispatchEvent(new CustomEvent('open-edit-copy-modal', { detail: {
                                                            id: '{{ $copy->id }}',
                                                            updateUrl: '{{ route('copies.update', $copy) }}',
                                                            idBuku: '{{ $copy->id_buku }}',
                                                            idRak: '{{ $copy->id_rak }}',
                                                            kodeBarcode: @js($copy->kode_barcode),
                                                            kondisi: @js($copy->kondisi),
                                                            status: @js($copy->status)
                                                        } }))"
                                                        class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition cursor-pointer"
                                                    >
                                                        Edit
                                                    </button>

                                                    <form method="POST"
                                                          action="{{ route('copies.destroy', $copy) }}"
                                                          class="inline form-delete-single"
                                                          data-barcode="{{ $copy->kode_barcode }}">
                                                        @csrf
                                                        @method('DELETE')
                                                        <input type="hidden" name="book_id" value="{{ $selectedBook->id }}">
                                                        <button type="submit"
                                                                class="px-2.5 py-1.5 text-xs font-medium rounded-lg text-rose-600 hover:bg-rose-50 hover:text-rose-800 transition cursor-pointer">
                                                            Hapus
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="px-4 py-10 text-center text-slate-500">
                                                Belum ada eksemplar fisik untuk buku ini.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        @if ($copies->hasPages())
                            <div class="pt-2">
                                {{ $copies->appends(request()->only(['book_id', 'search', 'status']))->links() }}
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- SweetAlert2 Script -->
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

            @if (session('center_notification'))
                Swal.fire({
                    icon: 'warning',
                    title: @json(session('center_notification_title', 'Pemberitahuan')),
                    text: @json(session('center_notification')),
                    confirmButtonColor: '#e11d48',
                    confirmButtonText: 'Mengerti'
                });
            @endif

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

            // 1a. Auto-submit pencarian daftar buku pada mode tabel per buku
            const bookListSearchInput = document.getElementById('bookListSearchInput');
            let bookSearchTimeout;
            if (bookListSearchInput) {
                bookListSearchInput.addEventListener('input', function () {
                    clearTimeout(bookSearchTimeout);
                    bookSearchTimeout = setTimeout(() => {
                        document.getElementById('bookSearchForm')?.submit();
                    }, 400);
                });
            }

            // 1b. Auto-submit Pencarian Real-time eksemplar saat mengetik
            const searchInput = document.getElementById('searchInput');
            let searchTimeout;
            if (searchInput) {
                searchInput.addEventListener('input', function () {
                    clearTimeout(searchTimeout);
                    searchTimeout = setTimeout(() => {
                        document.getElementById('filterForm')?.submit();
                    }, 500);
                });
            }

            // 2. Auto-submit saat Filter Status dipilih
            ['statusFilter'].forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    el.addEventListener('change', function () {
                        document.getElementById('filterForm')?.submit();
                    });
                }
            });

            // 3. Validasi & Konfirmasi Update pada Modal Edit dengan SweetAlert2
            const editCopyForm = document.getElementById('formEditCopyModal');
            if (editCopyForm) {
                editCopyForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    const barcodeInput = document.getElementById('edit_kode_barcode');
                    const rackSelect = document.getElementById('edit_id_rak');
                    const codeVal = (barcodeInput?.value || '').trim();

                    if (!codeVal || !rackSelect?.value) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Data Belum Lengkap',
                            text: 'Kode barcode dan rak penyimpanan wajib diisi sebelum menyimpan perubahan.',
                            confirmButtonColor: '#4f46e5',
                            confirmButtonText: 'Lengkapi Dulu'
                        });
                        return;
                    }

                    Swal.fire({
                        title: 'Konfirmasi Update Eksemplar?',
                        html: `Simpan perubahan data untuk barcode <strong>${codeVal}</strong>?`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#4f46e5',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, Update!',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            editCopyForm.submit();
                        }
                    });
                });
            }

            // 4. Konfirmasi Hapus Satuan dengan SweetAlert2
            document.querySelectorAll('.form-delete-single').forEach(form => {
                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    const barcode = form.dataset.barcode || 'eksemplar ini';
                    Swal.fire({
                        title: 'Hapus Eksemplar Ini?',
                        html: `Barcode <strong>${barcode}</strong> yang dihapus tidak dapat dikembalikan!`,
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

            // 5. Validasi & Konfirmasi Hapus Massal (Checkbox) dengan SweetAlert2
            const bulkDeleteForm = document.getElementById('bulk-delete-form');
            if (bulkDeleteForm) {
                bulkDeleteForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    const checkedCount = checkboxes.filter((cb) => cb.checked).length;

                    if (checkedCount === 0) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Belum Ada Eksemplar Dipilih',
                            text: 'Centang minimal satu eksemplar terlebih dahulu sebelum menghapus massal.',
                            confirmButtonColor: '#e11d48',
                            confirmButtonText: 'Mengerti'
                        });
                        return;
                    }

                    Swal.fire({
                        title: 'Hapus Eksemplar Terpilih?',
                        html: `<strong>${checkedCount}</strong> eksemplar terpilih akan dihapus dan stok buku diperbarui otomatis.`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#e11d48',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, Hapus Semua!',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            bulkDeleteForm.submit();
                        }
                    });
                });
            }

            // 6. Validasi & Konfirmasi Generate & Tambah Stok dengan SweetAlert2
            const bulkAddForm = document.getElementById('formBulkAddCopy');
            if (bulkAddForm) {
                bulkAddForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    const bookSelect = document.getElementById('bulk_id_buku');
                    const rackSelect = document.getElementById('bulk_id_rak');
                    const qtyInput = document.getElementById('jumlah_stok');
                    const qtyVal = parseInt(qtyInput?.value || '0', 10);

                    if (!bookSelect?.value || !rackSelect?.value || Number.isNaN(qtyVal) || qtyVal < 1) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Data Belum Lengkap',
                            text: 'Pastikan buku, rak penyimpanan, dan jumlah stok (minimal 1) sudah diisi dengan benar.',
                            confirmButtonColor: '#4f46e5',
                            confirmButtonText: 'Lengkapi Dulu'
                        });
                        return;
                    }

                    Swal.fire({
                        title: 'Generate & Tambah Stok?',
                        html: `Sistem akan membuat <strong>${qtyVal}</strong> barcode baru untuk buku <strong>${bookSelect.options[bookSelect.selectedIndex]?.text || ''}</strong>.`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#4f46e5',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, Proses!',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            bulkAddForm.submit();
                        }
                    });
                });
            }

            // 7. Validasi & Konfirmasi Hapus Otomatis Berdasarkan Jumlah dengan SweetAlert2
            const bulkDestroyByCountForm = document.getElementById('formBulkDestroyByCount');
            if (bulkDestroyByCountForm) {
                bulkDestroyByCountForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    const targetBook = document.getElementById('target_book_id');
                    const countInput = document.getElementById('delete_count');
                    const countVal = parseInt(countInput?.value || '0', 10);

                    if (!targetBook?.value || Number.isNaN(countVal) || countVal < 1) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Input Tidak Valid',
                            text: 'Pilih buku target dan masukkan jumlah eksemplar yang ingin dihapus (minimal 1).',
                            confirmButtonColor: '#e11d48',
                            confirmButtonText: 'Mengerti'
                        });
                        return;
                    }

                    Swal.fire({
                        title: 'Yakin Hapus Otomatis?',
                        html: `Sistem akan memilih dan menghapus hingga <strong>${countVal}</strong> eksemplar terbaru dari buku terpilih.`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#e11d48',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, Proses Hapus!',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            bulkDestroyByCountForm.submit();
                        }
                    });
                });
            }
        });
    </script>
</x-app-layout>