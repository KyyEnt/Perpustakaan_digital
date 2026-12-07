<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Eksemplar Buku Fisik
            </h2>

            <!-- Tombol Aksi di Kanan -->
            <div class="flex flex-wrap items-center justify-end gap-3">
                <button
                    type="button"
                    onclick="window.dispatchEvent(new CustomEvent('open-bulk-add-modal'))"
                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-white shadow-sm shadow-indigo-600/20 hover:bg-indigo-700 active:scale-[0.99] transition cursor-pointer"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Generate & Tambah Stok</span>
                </button>

                <button
                    type="button"
                    onclick="window.dispatchEvent(new CustomEvent('open-bulk-delete-modal'))"
                    class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-white shadow-sm shadow-rose-600/20 hover:bg-rose-700 active:scale-[0.99] transition cursor-pointer"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                    </svg>
                    <span>Hapus Otomatis</span>
                </button>
            </div>
        </div>
    </x-slot>

    <!-- Notifikasi Jendela Mengambang di Tengah Layar -->
    @if (session('center_notification'))
        <div
            x-data="{ open: true }"
            x-show="open"
            x-cloak
            class="fixed inset-0 z-[99999] flex items-center justify-center bg-slate-950/70 p-4"
            role="alert"
        >
            <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl border border-rose-200/90 overflow-hidden animate-in fade-in zoom-in duration-200">
                <div class="h-1.5 w-full bg-gradient-to-r from-rose-500 via-pink-500 to-amber-500"></div>
                <div class="p-6">
                    <div class="flex items-start gap-4">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-rose-50 text-rose-600 ring-1 ring-rose-200/70">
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
                                    class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600 transition cursor-pointer"
                                >
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>

                            <p class="mt-1.5 text-xs sm:text-sm text-slate-600 leading-relaxed">
                                {{ session('center_notification') }}
                            </p>

                            <div class="mt-4 flex justify-end">
                                <button
                                    type="button"
                                    @click="open = false"
                                    class="inline-flex items-center rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700 transition cursor-pointer"
                                >
                                    Mengerti
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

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

        $openAddOnLoad = $errors->hasAny(['id_buku', 'id_rak', 'jumlah_stok', 'kondisi', 'status']);
        $openDeleteOnLoad = $errors->hasAny(['target_book_id', 'delete_count']);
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
                // Diperbarui agar menyertakan ID Buku (misal: PEM-978-B1)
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
            showModal() {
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
        @open-bulk-add-modal.window="showModal()"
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

            <form method="POST" action="{{ route('copies.bulk-store') }}" class="p-5 sm:p-6 space-y-4">
                @csrf

                <!-- Kotak Pratinjau Barcode Otomatis -->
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
            showModal() {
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
        @open-bulk-delete-modal.window="showModal()"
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

            <form method="POST" action="{{ route('copies.bulk-destroy-by-count') }}"
                  class="p-5 sm:p-6 space-y-4">
                @csrf
                @method('DELETE')

                <div>
                    <x-input-label for="target_book_id" value="Pilih Buku" class="text-xs" />
                    <select id="target_book_id" name="target_book_id" required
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

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="flex items-center gap-3 p-4 rounded-2xl bg-emerald-50/90 border border-emerald-200 text-emerald-800 text-xs sm:text-sm shadow-xs">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 font-bold">✓</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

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
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Eksemplar</p>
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

            <!-- Filter & Tabel Eksemplar -->
            <div class="bg-white shadow-xs sm:rounded-2xl border border-slate-200/80 overflow-hidden">
                <div class="h-1 w-full bg-gradient-to-r from-indigo-500/80 via-sky-400/80 to-emerald-400/80"></div>

                <div class="p-6 space-y-5">
                    <form method="GET" action="{{ route('copies.index') }}" id="filterForm" class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-center">
                        <div class="md:col-span-5">
                            <x-text-input type="text" id="searchInput" name="search" value="{{ request('search') }}" placeholder="Cari barcode, judul, atau rak..." class="w-full text-xs sm:text-sm rounded-xl" />
                        </div>

                        <div class="md:col-span-3">
                            <select name="book_id" id="bookFilter" class="w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl shadow-sm text-xs sm:text-sm">
                                <option value="">Semua Buku</option>
                                @foreach ($books as $book)
                                    <option value="{{ $book->id }}" @selected(request('book_id') == $book->id)>{{ $book->judul }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="md:col-span-2">
                            <select name="status" id="statusFilter" class="w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl shadow-sm text-xs sm:text-sm">
                                <option value="">Semua Status</option>
                                @foreach (['Tersedia', 'Dipinjam', 'Perawatan'] as $status)
                                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="md:col-span-2 flex items-center justify-end gap-2.5">
                            @if (request()->hasAny(['search', 'book_id', 'status']))
                                <a href="{{ route('copies.index') }}" class="w-full inline-flex items-center justify-center px-4 py-2.5 bg-slate-100 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 uppercase hover:bg-slate-200 transition">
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
                                    <th class="px-3 py-3 text-left w-10">Pilih</th>
                                    <th class="px-3 py-3 text-left">Buku</th>
                                    <th class="px-3 py-3 text-left">Rak</th>
                                    <th class="px-3 py-3 text-left">Barcode</th>
                                    <th class="px-3 py-3 text-left">Kondisi</th>
                                    <th class="px-3 py-3 text-left">Status</th>
                                    <th class="px-3 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200/80 bg-white">
                                @forelse ($copies as $copy)
                                    <tr class="hover:bg-indigo-50/25 transition-colors">
                                        <td class="px-3 py-2.5 align-middle">
                                            <input type="checkbox"
                                                   name="copy_ids[]"
                                                   value="{{ $copy->id }}"
                                                   form="bulk-delete-form"
                                                   class="copy-checkbox rounded border-gray-300 text-rose-600 focus:ring-rose-500 cursor-pointer">
                                        </td>
                                        <td colspan="6" class="px-3 py-2.5">
                                            <form method="POST" action="{{ route('copies.update', $copy) }}" class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-center">
                                                @csrf
                                                @method('PUT')
                                                <div class="md:col-span-3">
                                                    <select name="id_buku" class="w-full py-1.5 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-lg shadow-2xs text-xs">
                                                        @foreach ($books as $book)
                                                            <option value="{{ $book->id }}" @selected($copy->id_buku == $book->id)>{{ $book->judul }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="md:col-span-2">
                                                    <select name="id_rak" class="w-full py-1.5 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-lg shadow-2xs text-xs">
                                                        @foreach ($racks as $rack)
                                                            <option value="{{ $rack->id }}" @selected($copy->id_rak == $rack->id)>{{ $rack->kode_rak }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="md:col-span-2">
                                                    <x-text-input type="text" name="kode_barcode" value="{{ $copy->kode_barcode }}" class="w-full py-1.5 text-xs font-mono rounded-lg" required />
                                                </div>
                                                <div class="md:col-span-1">
                                                    <select name="kondisi" class="w-full py-1.5 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-lg shadow-2xs text-xs">
                                                        @foreach (['Bagus', 'Rusak', 'Hilang'] as $kondisi)
                                                            <option value="{{ $kondisi }}" @selected($copy->kondisi === $kondisi)>{{ $kondisi }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="md:col-span-2">
                                                    <select name="status" class="w-full py-1.5 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-lg shadow-2xs text-xs">
                                                        @foreach (['Tersedia', 'Dipinjam', 'Perawatan'] as $status)
                                                            <option value="{{ $status }}" @selected($copy->status === $status)>{{ $status }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="md:col-span-2 flex items-center justify-end gap-2">
                                                    <button type="submit" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition cursor-pointer">
                                                        Simpan
                                                    </button>
                                                    <button type="submit" form="delete-copy-{{ $copy->id }}"
                                                            class="px-2.5 py-1.5 text-xs font-medium rounded-lg text-rose-600 hover:bg-rose-50 hover:text-rose-800 transition cursor-pointer">
                                                        Hapus
                                                    </button>
                                                </div>
                                            </form>
                                            <form id="delete-copy-{{ $copy->id }}" method="POST" action="{{ route('copies.destroy', $copy) }}" class="form-delete-single hidden">
                                                @csrf
                                                @method('DELETE')
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-4 py-10 text-center text-slate-500">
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
    </div>

    <!-- SweetAlert2 Script -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

            // 1. Auto-submit Pencarian Real-time saat mengetik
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

            // 2. Auto-submit saat Filter Buku atau Status dipilih
            ['bookFilter', 'statusFilter'].forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    el.addEventListener('change', function () {
                        document.getElementById('filterForm').submit();
                    });
                }
            });

            // 3. Konfirmasi Hapus Satuan dengan SweetAlert2
            document.querySelectorAll('.form-delete-single').forEach(form => {
                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    Swal.fire({
                        title: 'Hapus Eksemplar Ini?',
                        text: "Data yang dihapus tidak dapat dikembalikan!",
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

            // 4. Konfirmasi Hapus Massal (Checkbox) dengan SweetAlert2
            const bulkDeleteForm = document.getElementById('bulk-delete-form');
            if (bulkDeleteForm) {
                bulkDeleteForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    Swal.fire({
                        title: 'Hapus Eksemplar Terpilih?',
                        text: "Stok buku terkait akan diperbarui secara otomatis.",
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

            // 5. Konfirmasi Hapus Otomatis Berdasarkan Jumlah dengan SweetAlert2
            const bulkDestroyByCountForm = document.querySelector('form[action="{{ route('copies.bulk-destroy-by-count') }}"]');
            if (bulkDestroyByCountForm) {
                bulkDestroyByCountForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    Swal.fire({
                        title: 'Yakin Hapus Otomatis?',
                        text: "Sistem akan memilih dan menghapus eksemplar terbaru dari buku yang dipilih.",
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