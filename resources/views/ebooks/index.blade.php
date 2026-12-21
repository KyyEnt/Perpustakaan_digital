<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-neutral-950 tracking-tight leading-tight">
            Koleksi E-Book
        </h2>
    </x-slot>

    <!-- Tombol Aksi di Kanan Topbar -->
    <x-slot name="headerActions">
        <button
            type="button"
            onclick="window.dispatchEvent(new CustomEvent('open-upload-ebook-modal'))"
            class="inline-flex items-center gap-2 rounded-full bg-neutral-950 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-neutral-800 active:scale-[0.99] transition cursor-pointer"
        >
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Unggah E-Book</span>
        </button>
    </x-slot>

    @php
        $openUploadOnLoad = $errors->any();
        $booksPayload = $books->map(fn ($b) => [
            'id' => (string) $b->id,
            'judul' => $b->judul,
            'barcode' => (string) ($b->barcode ?? $b->kode_barcode ?? $b->isbn ?? ''),
        ])->values();
    @endphp

    <style>
        .swal2-container {
            z-index: 100000 !important;
        }

        .ebook-glass-card {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.86), rgba(255, 255, 255, 0.68));
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1.5px solid rgba(115, 115, 115, 0.45);
            box-shadow:
                0 12px 28px -14px rgba(15, 23, 42, 0.16),
                inset 0 1px 0 0 rgba(255, 255, 255, 0.95);
        }

        .ebook-glass-input {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1.5px solid rgba(82, 82, 82, 0.45);
            color: #0a0a0a;
        }

        .ebook-glass-input:focus {
            background: rgba(255, 255, 255, 1);
            border-color: #0a0a0a;
            --tw-ring-color: rgba(10, 10, 10, 0.18);
        }

        .ebook-glass-pill {
            background: rgba(255, 255, 255, 0.82);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1px solid rgba(82, 82, 82, 0.35);
        }

        @keyframes downloadSoft {
            0%, 100% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(1.75px);
            }
        }

        @keyframes trashSoftEbook {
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

        .anim-ebook-download {
            animation: downloadSoft 3.2s ease-in-out infinite;
            transform-origin: center;
        }

        .anim-ebook-delete {
            animation: trashSoftEbook 4.6s ease-in-out infinite;
            transform-origin: center;
        }

        tbody tr:nth-child(2) .anim-ebook-download,
        tbody tr:nth-child(2) .anim-ebook-delete {
            animation-delay: 0.35s;
        }
        tbody tr:nth-child(3) .anim-ebook-download,
        tbody tr:nth-child(3) .anim-ebook-delete {
            animation-delay: 0.7s;
        }
        tbody tr:nth-child(4) .anim-ebook-download,
        tbody tr:nth-child(4) .anim-ebook-delete {
            animation-delay: 1.05s;
        }
        tbody tr:nth-child(5) .anim-ebook-download,
        tbody tr:nth-child(5) .anim-ebook-delete {
            animation-delay: 1.4s;
        }
        tbody tr:nth-child(6) .anim-ebook-download,
        tbody tr:nth-child(6) .anim-ebook-delete {
            animation-delay: 1.75s;
        }
        tbody tr:nth-child(7) .anim-ebook-download,
        tbody tr:nth-child(7) .anim-ebook-delete {
            animation-delay: 2.1s;
        }
        tbody tr:nth-child(8) .anim-ebook-download,
        tbody tr:nth-child(8) .anim-ebook-delete {
            animation-delay: 2.45s;
        }
        tbody tr:nth-child(n+9) .anim-ebook-download,
        tbody tr:nth-child(n+9) .anim-ebook-delete {
            animation-delay: 2.8s;
        }

        .ebook-action-btn:hover .anim-ebook-download,
        .ebook-action-btn:hover .anim-ebook-delete {
            animation-duration: 0.9s;
        }

        @media (prefers-reduced-motion: reduce) {
            .anim-ebook-download,
            .anim-ebook-delete {
                animation: none;
            }
        }
    </style>

    <!-- Pop-up Modal: Unggah E-Book -->
    <div
        id="upload-ebook-modal"
        x-data="{
            open: {{ $openUploadOnLoad ? 'true' : 'false' }},
            books: @js($booksPayload),
            bookSearch: '',
            selectedBookId: '{{ old('id_buku', '') }}',
            formatFile: '{{ old('format_file', '') }}',
            detectedExt: '{{ old('format_file', '') }}',
            fileName: '',
            allowedFormats: ['pdf', 'epub', 'mobi'],

            get filteredBooks() {
                const q = this.bookSearch.trim().toLowerCase();
                if (!q) return this.books.slice(0, 8);
                return this.books.filter(b =>
                    b.judul.toLowerCase().includes(q) ||
                    (b.barcode && b.barcode.toLowerCase().includes(q))
                );
            },

            get selectedBook() {
                return this.books.find(b => String(b.id) === String(this.selectedBookId)) || null;
            },

            get selectedBookTitle() {
                return this.selectedBook ? this.selectedBook.judul : '';
            },

            get selectedBookBarcode() {
                return this.selectedBook ? this.selectedBook.barcode : '';
            },

            get isFormatLocked() {
                return Boolean(this.detectedExt) && this.allowedFormats.includes(this.detectedExt);
            },

            get matchStatus() {
                if (!this.fileName) {
                    return {
                        state: 'empty',
                        label: 'Menunggu file dipilih',
                        desc: 'Pilih file e-book (.pdf, .epub, .mobi) untuk mendeteksi format otomatis.'
                    };
                }

                if (!this.detectedExt || !this.allowedFormats.includes(this.detectedExt)) {
                    return {
                        state: 'invalid',
                        label: 'Format tidak cocok',
                        desc: `Ekstensi '.${this.detectedExt || 'tidak diketahui'}' tidak didukung. Gunakan PDF, EPUB, atau MOBI.`
                    };
                }

                if (this.formatFile && this.formatFile !== this.detectedExt) {
                    return {
                        state: 'mismatch',
                        label: 'Format tidak cocok',
                        desc: `File terdeteksi ${this.detectedExt.toUpperCase()}, tetapi format yang dipilih ${this.formatFile.toUpperCase()}.`
                    };
                }

                return {
                    state: 'valid',
                    label: 'Bisa diunggah',
                    desc: `Format ${this.detectedExt.toUpperCase()} terdeteksi otomatis dan terkunci.`
                };
            },

            get canSubmit() {
                return Boolean(this.selectedBookId) && this.matchStatus.state === 'valid';
            },

            selectBook(book) {
                this.selectedBookId = String(book.id);
                this.bookSearch = book.barcode ? `${book.judul} (${book.barcode})` : book.judul;
            },

            clearSelectedBook() {
                this.selectedBookId = '';
                this.bookSearch = '';
            },

            handleFileChange(event) {
                const file = event.target.files?.[0];
                if (!file) {
                    this.fileName = '';
                    this.detectedExt = '';
                    this.formatFile = '';
                    return;
                }

                this.fileName = file.name;
                const parts = file.name.split('.');
                const ext = parts.length > 1 ? parts.pop().toLowerCase() : '';
                this.detectedExt = ext;

                if (this.allowedFormats.includes(ext)) {
                    this.formatFile = ext;
                } else {
                    this.formatFile = '';
                }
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
                if (this.selectedBookId && !this.bookSearch && this.selectedBook) {
                    this.bookSearch = this.selectedBookBarcode
                        ? `${this.selectedBookTitle} (${this.selectedBookBarcode})`
                        : this.selectedBookTitle;
                }
                if (this.open) {
                    document.documentElement.style.overflow = 'hidden';
                    document.body.style.overflow = 'hidden';
                }
            }
        }"
        @open-upload-ebook-modal.window="showModal()"
        @close-upload-ebook-modal.window="closeModal()"
        x-show="open"
        x-cloak
        style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.65);"
        class="flex items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-upload-ebook-title"
    >
        <div class="ebook-glass-card w-full max-w-xl my-auto rounded-2xl text-neutral-950 shadow-2xl overflow-hidden">
            <div class="flex items-start justify-between gap-4 border-b border-neutral-300/90 px-6 py-4 bg-white/60">
                <div>
                    <h3 id="modal-upload-ebook-title" class="text-base font-bold text-neutral-950">
                        Unggah Berkas E-Book Baru
                    </h3>
                    <p class="text-xs text-neutral-600 mt-0.5">
                        1. Cari &amp; pilih buku &rarr; 2. Pilih file e-book &rarr; 3. Format terisi otomatis. Tanda <span class="font-bold text-rose-600">*</span> wajib diisi.
                    </p>
                </div>

                <button
                    type="button"
                    @click="closeModal()"
                    aria-label="Tutup pop-up"
                    class="rounded-full p-1.5 text-neutral-500 hover:bg-neutral-200/80 hover:text-neutral-900 transition cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form id="uploadEbookForm" method="POST" action="{{ route('ebooks.store') }}" enctype="multipart/form-data" class="p-5 sm:p-6 space-y-4">
                @csrf

                <!-- 1. Cari & Pilih Nama Buku -->
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <label for="book_search_input" class="block text-xs font-semibold text-neutral-900">
                            1. Cari &amp; Pilih Buku <span class="text-rose-600 font-bold">*</span>
                        </label>
                        <button
                            type="button"
                            x-show="selectedBookId"
                            x-cloak
                            @click="clearSelectedBook()"
                            class="text-[11px] font-semibold text-neutral-900 underline underline-offset-2 hover:text-neutral-600 cursor-pointer"
                        >
                            Ganti buku
                        </button>
                    </div>

                    <input id="id_buku_input" type="hidden" name="id_buku" :value="selectedBookId" required />

                    <input
                        id="book_search_input"
                        type="text"
                        x-model="bookSearch"
                        @input="selectedBookId = ''"
                        placeholder="Ketik judul atau barcode buku untuk langsung melihat hasil..."
                        autocomplete="off"
                        class="ebook-glass-input mt-1.5 w-full rounded-xl px-3.5 py-2 text-xs sm:text-sm placeholder:text-neutral-400 focus:outline-none transition"
                    />

                    <div
                        x-show="selectedBookId"
                        x-cloak
                        class="ebook-glass-pill mt-1.5 flex items-center justify-between gap-2 rounded-xl px-3 py-1.5 text-xs text-neutral-950"
                    >
                        <span class="truncate">
                            Buku terpilih: <strong x-text="selectedBookTitle"></strong>
                            <span
                                x-show="selectedBookBarcode"
                                class="ml-1 font-mono text-[11px] text-neutral-700"
                                x-text="`[${selectedBookBarcode}]`"
                            ></span>
                        </span>
                        <span class="font-bold text-emerald-700 shrink-0">✓</span>
                    </div>

                    <div class="mt-2 max-h-40 overflow-y-auto rounded-xl border border-neutral-300/90 bg-white/75 divide-y divide-neutral-200/80">
                        <template x-for="book in filteredBooks" :key="book.id">
                            <button
                                type="button"
                                @click="selectBook(book)"
                                :class="String(selectedBookId) === String(book.id)
                                    ? 'bg-neutral-950 text-white font-semibold'
                                    : 'bg-transparent text-neutral-800 hover:bg-neutral-100'"
                                class="w-full px-3 py-2 text-left text-xs sm:text-sm flex items-center justify-between gap-2 transition cursor-pointer"
                            >
                                <span x-text="book.judul" class="truncate"></span>
                                <span class="flex items-center gap-2 shrink-0">
                                    <span
                                        :class="String(selectedBookId) === String(book.id)
                                            ? 'bg-white/15 text-white border-white/20'
                                            : 'bg-white text-neutral-700 border-neutral-300'"
                                        class="font-mono text-[11px] px-2 py-0.5 rounded-md border"
                                        x-text="book.barcode ? `Barcode: ${book.barcode}` : 'Tanpa barcode'"
                                    ></span>
                                    <span
                                        x-show="String(selectedBookId) === String(book.id)"
                                        class="text-[11px]"
                                    >
                                        Dipilih
                                    </span>
                                </span>
                            </button>
                        </template>

                        <div
                            x-show="filteredBooks.length === 0"
                            x-cloak
                            class="px-3 py-3 text-center text-xs text-neutral-500"
                        >
                            Tidak ada buku yang cocok dengan pencarian.
                        </div>
                    </div>

                    <p class="mt-1 text-[11px] text-neutral-600" x-show="!bookSearch.trim()">
                        Menampilkan daftar awal buku. Ketik judul atau barcode untuk menyaring otomatis.
                    </p>
                    <x-input-error :messages="$errors->get('id_buku')" class="mt-1" />
                </div>

                <!-- 2. Upload File E-Book -->
                <div>
                    <label for="file_ebook" class="block text-xs font-semibold text-neutral-900">
                        2. Pilih File E-Book <span class="text-rose-600 font-bold">*</span>
                    </label>
                    <div class="ebook-glass-input mt-1.5 rounded-xl p-2.5 focus-within:border-neutral-950">
                        <input
                            id="file_ebook"
                            type="file"
                            name="file_ebook"
                            accept=".pdf,.epub,.mobi"
                            @change="handleFileChange($event)"
                            required
                            class="w-full text-sm text-neutral-800 file:mr-3 file:py-1.5 file:px-3.5 file:rounded-full file:border file:border-neutral-300 file:text-xs file:font-semibold file:bg-neutral-950 file:text-white hover:file:bg-neutral-800 cursor-pointer"
                        />
                    </div>
                    <p class="mt-1 text-[11px] text-neutral-600" x-show="fileName" x-cloak>
                        File terpilih: <span class="font-mono font-semibold text-neutral-900" x-text="fileName"></span>
                    </p>
                    <x-input-error :messages="$errors->get('file_ebook')" class="mt-1" />
                </div>

                <!-- 3. Format File Otomatis + Terkunci -->
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <label for="format_file" class="block text-xs font-semibold text-neutral-900">
                            3. Format File (Otomatis) <span class="text-rose-600 font-bold">*</span>
                        </label>
                        <span
                            x-show="matchStatus.state !== 'empty'"
                            x-cloak
                            :class="{
                                'bg-emerald-100 text-emerald-800 border-emerald-300': matchStatus.state === 'valid',
                                'bg-rose-100 text-rose-800 border-rose-300': matchStatus.state === 'invalid' || matchStatus.state === 'mismatch'
                            }"
                            class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                            x-text="matchStatus.label"
                        ></span>
                    </div>

                    <input id="format_file_input" type="hidden" name="format_file" :value="formatFile" required />

                    <select
                        id="format_file"
                        :value="formatFile"
                        disabled
                        class="mt-1.5 w-full rounded-xl border border-neutral-300 bg-neutral-200/80 px-3.5 py-2 text-sm font-mono font-semibold text-neutral-800 cursor-not-allowed"
                    >
                        <option value="">-- Terisi otomatis setelah pilih file --</option>
                        @foreach (['pdf', 'epub', 'mobi'] as $fmt)
                            <option value="{{ $fmt }}">
                                {{ strtoupper($fmt) }}
                            </option>
                        @endforeach
                    </select>

                    <p
                        class="mt-1.5 text-xs"
                        :class="{
                            'text-neutral-600': matchStatus.state === 'empty',
                            'text-emerald-800 font-semibold': matchStatus.state === 'valid',
                            'text-rose-800 font-semibold': matchStatus.state === 'invalid' || matchStatus.state === 'mismatch'
                        }"
                        x-text="matchStatus.desc"
                    ></p>
                    <x-input-error :messages="$errors->get('format_file')" class="mt-1" />
                </div>

                <div class="pt-3 border-t border-neutral-300/90 flex items-center justify-end gap-2.5">
                    <button type="button"
                            @click="closeModal()"
                            class="px-4 py-2 text-xs font-semibold text-neutral-800 bg-white border border-neutral-400 hover:bg-neutral-100 rounded-full transition cursor-pointer">
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="!canSubmit"
                        class="inline-flex items-center justify-center rounded-full bg-neutral-950 px-5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-neutral-800 disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"
                    >
                        Unggah E-Book
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Konten Utama Halaman -->
    <div class="max-w-7xl mx-auto space-y-5">
        @if ($errors->any() && !$openUploadOnLoad)
            <div class="ebook-glass-card p-4 rounded-2xl border-rose-500/50 text-rose-900 text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Card Filter & Live Search -->
        <div class="ebook-glass-card rounded-2xl p-4 sm:p-5">
            <form method="GET" action="{{ route('ebooks.index') }}" id="ebookFilterForm" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                <div class="md:col-span-6">
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-neutral-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.35-5.15a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                        </svg>
                        <input
                            type="text"
                            id="ebookSearchInput"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Cari judul buku atau ISBN..."
                            class="ebook-glass-input w-full rounded-full py-2 pl-10 pr-4 text-sm placeholder:text-neutral-400 focus:outline-none transition"
                            autocomplete="off"
                        />
                    </div>
                </div>

                <div class="md:col-span-3">
                    <select
                        name="format_file"
                        id="ebookFormatFilter"
                        class="ebook-glass-input w-full rounded-full py-2 px-4 text-sm font-medium focus:outline-none transition cursor-pointer"
                    >
                        <option value="">Semua Format</option>
                        @foreach (['pdf', 'epub', 'mobi'] as $fmt)
                            <option value="{{ $fmt }}" @selected(request('format_file') === $fmt)>{{ strtoupper($fmt) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-3 flex items-center gap-2">
                    <button
                        type="submit"
                        title="Terapkan Filter Pencarian dan Format E-Book"
                        aria-label="Filter"
                        class="inline-flex items-center justify-center gap-1.5 flex-1 rounded-full bg-neutral-950 px-4 py-2 text-xs font-semibold text-white hover:bg-neutral-800 transition cursor-pointer"
                    >
                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4.5h18M6.75 9.75h10.5M10.5 15h3m-1.5 4.5v-4.5" />
                        </svg>
                        <span>Filter</span>
                    </button>

                    <a
                        href="{{ route('ebooks.index') }}"
                        id="btn-reset-ebook-filter"
                        title="Reset Filter"
                        aria-label="Reset Filter"
                        class="{{ request()->hasAny(['search', 'format_file']) ? 'inline-flex' : 'hidden' }} ebook-glass-pill items-center justify-center gap-1.5 px-3.5 py-2 rounded-full text-xs font-semibold text-neutral-900 hover:bg-white transition"
                    >
                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                        <span>Reset</span>
                    </a>
                </div>
            </form>
        </div>

        <!-- Card Tabel E-Book -->
        <div class="ebook-glass-card rounded-2xl overflow-hidden">
            <div id="table-wrapper-ebook">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-neutral-300/80 text-sm">
                        <thead class="bg-white/75 text-neutral-700 uppercase text-[11px] font-semibold tracking-wider border-b border-neutral-300/80">
                            <tr>
                                <th class="px-5 py-3.5 text-left">Judul Buku</th>
                                <th class="px-5 py-3.5 text-left">Format</th>
                                <th class="px-5 py-3.5 text-left">Ukuran</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-ebook" class="divide-y divide-neutral-200/85">
                            @forelse ($ebooks as $ebook)
                                <tr class="bg-white/35 hover:bg-white/85 transition-colors">
                                    <td class="px-5 py-3.5 font-semibold text-neutral-950">
                                        {{ $ebook->book?->judul ?? '-' }}
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-mono font-semibold uppercase rounded-full bg-neutral-950 text-white">
                                            {{ $ebook->format_file }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 font-mono text-xs font-semibold text-neutral-800">
                                        {{ number_format((float) $ebook->ukuran_file, 2) }} MB
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <a href="{{ route('ebooks.download', $ebook) }}"
                                               title="Unduh E-Book"
                                               aria-label="Unduh E-Book"
                                               class="ebook-action-btn ebook-glass-pill inline-flex items-center justify-center rounded-full p-2 text-emerald-700 hover:bg-emerald-600 hover:text-white active:scale-95 transition">
                                                <svg class="anim-ebook-download h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                                </svg>
                                            </a>

                                            <form id="delete-form-{{ $ebook->id }}"
                                                  method="POST"
                                                  action="{{ route('ebooks.destroy', $ebook) }}"
                                                  class="inline form-delete-ebook"
                                                  data-ebook-title="{{ $ebook->book?->judul ?? 'e-book ini' }}"
                                                  data-ebook-format="{{ strtoupper((string) $ebook->format_file) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button"
                                                        title="Hapus E-Book"
                                                        aria-label="Hapus E-Book"
                                                        onclick="confirmDelete('{{ $ebook->id }}')"
                                                        class="ebook-action-btn ebook-glass-pill inline-flex items-center justify-center rounded-full p-2 text-rose-700 hover:bg-rose-600 hover:text-white active:scale-95 transition cursor-pointer">
                                                    <svg class="anim-ebook-delete h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-10 text-center text-neutral-500">
                                        Belum ada file e-book.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div id="pagination-ebook">
                    @if ($ebooks->hasPages())
                        <div class="p-4 border-t border-neutral-300/80 bg-white/50">
                            {{ $ebooks->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        (function () {
            if (window.__ebookIndexInitialized) return;
            window.__ebookIndexInitialized = true;

            window.confirmDelete = function (id) {
                const form = document.getElementById('delete-form-' + id);
                const title = form?.dataset?.ebookTitle || 'e-book ini';
                const fmt = form?.dataset?.ebookFormat ? ` (${form.dataset.ebookFormat})` : '';

                if (typeof Swal === 'undefined') {
                    if (confirm(`Hapus e-book ${title}${fmt}?`) && form) form.submit();
                    return;
                }

                Swal.fire({
                    title: 'Apakah Anda yakin?',
                    html: `File e-book <strong>${title}</strong>${fmt} yang dihapus tidak dapat dikembalikan!`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#525252',
                    confirmButtonText: 'Ya, Hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed && form) {
                        form.submit();
                    }
                });
            };

            function initEbookIndexPage() {
                const filterForm = document.getElementById('ebookFilterForm');
                const searchInput = document.getElementById('ebookSearchInput');
                const formatFilter = document.getElementById('ebookFormatFilter');
                const resetBtn = document.getElementById('btn-reset-ebook-filter');
                if (!filterForm && !searchInput) return;

                @if (session('success'))
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Berhasil!',
                            text: @json(session('success')),
                            icon: 'success',
                            confirmButtonColor: '#0a0a0a',
                            confirmButtonText: 'OK'
                        });
                    }
                @endif

                @if (session('error'))
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Gagal!',
                            text: @json(session('error')),
                            icon: 'error',
                            confirmButtonColor: '#e11d48',
                            confirmButtonText: 'Mengerti'
                        });
                    }
                @endif

                @if ($errors->any())
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Validasi Gagal',
                            html: `<ul style="text-align:left;margin:0;padding-left:1.25rem;">@foreach ($errors->all() as $error)<li>{{ e($error) }}</li>@endforeach</ul>`,
                            icon: 'error',
                            confirmButtonColor: '#e11d48',
                            confirmButtonText: 'Tutup'
                        });
                    }
                @endif

                function syncResetVisibility() {
                    if (!resetBtn) return;
                    const hasKeyword = searchInput && searchInput.value.trim() !== '';
                    const hasFormat = formatFilter && formatFilter.value !== '';
                    if (hasKeyword || hasFormat) {
                        resetBtn.classList.remove('hidden');
                        resetBtn.classList.add('inline-flex');
                    } else {
                        resetBtn.classList.add('hidden');
                        resetBtn.classList.remove('inline-flex');
                    }
                }

                async function performLiveSearch(customUrl = null) {
                    if (!filterForm) return;

                    if (window.__ebookSearchController) {
                        window.__ebookSearchController.abort();
                    }
                    window.__ebookSearchController = new AbortController();

                    const url = customUrl
                        ? new URL(customUrl, window.location.origin)
                        : new URL(filterForm.action, window.location.origin);

                    if (!customUrl) {
                        const keyword = searchInput ? searchInput.value.trim() : '';
                        const formatVal = formatFilter ? formatFilter.value : '';

                        if (keyword) {
                            url.searchParams.set('search', keyword);
                        } else {
                            url.searchParams.delete('search');
                        }

                        if (formatVal) {
                            url.searchParams.set('format_file', formatVal);
                        } else {
                            url.searchParams.delete('format_file');
                        }
                    }

                    syncResetVisibility();
                    window.history.replaceState({}, '', url.toString());

                    try {
                        const response = await fetch(url.toString(), {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                            signal: window.__ebookSearchController.signal
                        });
                        if (!response.ok) return;

                        const html = await response.text();
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const newTbody = doc.getElementById('tbody-ebook');
                        const currentTbody = document.getElementById('tbody-ebook');
                        const newPagination = doc.getElementById('pagination-ebook');
                        const currentPagination = document.getElementById('pagination-ebook');

                        if (newTbody && currentTbody) {
                            currentTbody.innerHTML = newTbody.innerHTML;
                        }
                        if (newPagination && currentPagination) {
                            currentPagination.innerHTML = newPagination.innerHTML;
                        }
                    } catch (err) {
                        if (err.name !== 'AbortError') console.error(err);
                    }
                }

                if (filterForm && !filterForm.dataset.searchBound) {
                    filterForm.dataset.searchBound = '1';
                    filterForm.addEventListener('submit', function (e) {
                        e.preventDefault();
                        clearTimeout(window.__ebookSearchTimer);
                        performLiveSearch();
                    });
                }

                if (searchInput && !searchInput.dataset.searchBound) {
                    searchInput.dataset.searchBound = '1';
                    searchInput.addEventListener('input', function () {
                        clearTimeout(window.__ebookSearchTimer);
                        window.__ebookSearchTimer = setTimeout(() => {
                            performLiveSearch();
                        }, 250);
                    });
                }

                if (formatFilter && !formatFilter.dataset.searchBound) {
                    formatFilter.dataset.searchBound = '1';
                    formatFilter.addEventListener('change', function () {
                        clearTimeout(window.__ebookSearchTimer);
                        performLiveSearch();
                    });
                }

                if (resetBtn && !resetBtn.dataset.searchBound) {
                    resetBtn.dataset.searchBound = '1';
                    resetBtn.addEventListener('click', function (e) {
                        e.preventDefault();
                        if (searchInput) searchInput.value = '';
                        if (formatFilter) formatFilter.value = '';
                        clearTimeout(window.__ebookSearchTimer);
                        performLiveSearch(resetBtn.href);
                    });
                }

                const uploadForm = document.getElementById('uploadEbookForm');
                if (uploadForm && !uploadForm.dataset.bound) {
                    uploadForm.dataset.bound = '1';
                    uploadForm.addEventListener('submit', function (e) {
                        e.preventDefault();
                        const modalEl = document.getElementById('upload-ebook-modal');
                        const bookId = (document.getElementById('id_buku_input')?.value || '').trim();
                        const fileInput = document.getElementById('file_ebook');
                        const file = fileInput?.files?.[0] || null;
                        const formatVal = (document.getElementById('format_file_input')?.value || '').trim().toLowerCase();
                        const allowed = ['pdf', 'epub', 'mobi'];

                        if (!bookId) {
                            Swal.fire({
                                target: modalEl || document.body,
                                icon: 'warning',
                                title: 'Buku Belum Dipilih',
                                text: 'Silakan cari dan pilih buku terlebih dahulu.',
                                confirmButtonColor: '#0a0a0a',
                                confirmButtonText: 'Mengerti'
                            });
                            return;
                        }

                        if (!file) {
                            Swal.fire({
                                target: modalEl || document.body,
                                icon: 'warning',
                                title: 'File Belum Dipilih',
                                text: 'Silakan pilih file e-book (.pdf, .epub, atau .mobi) terlebih dahulu.',
                                confirmButtonColor: '#0a0a0a',
                                confirmButtonText: 'Mengerti'
                            });
                            return;
                        }

                        const parts = file.name.split('.');
                        const ext = parts.length > 1 ? parts.pop().toLowerCase() : '';
                        if (!allowed.includes(ext) || formatVal !== ext) {
                            Swal.fire({
                                target: modalEl || document.body,
                                icon: 'error',
                                title: 'Format File Tidak Cocok',
                                text: 'Pastikan file berformat PDF, EPUB, atau MOBI dan sesuai dengan format terdeteksi.',
                                confirmButtonColor: '#e11d48',
                                confirmButtonText: 'Perbaiki'
                            });
                            return;
                        }

                        Swal.fire({
                            target: modalEl || document.body,
                            title: 'Unggah E-Book Ini?',
                            html: `File <strong>${file.name}</strong> (${ext.toUpperCase()}) akan diunggah ke koleksi e-book.`,
                            icon: 'question',
                            showCancelButton: true,
                            confirmButtonColor: '#0a0a0a',
                            cancelButtonColor: '#525252',
                            confirmButtonText: 'Ya, Unggah!',
                            cancelButtonText: 'Batal'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.dispatchEvent(new CustomEvent('close-upload-ebook-modal'));
                                uploadForm.submit();
                            }
                        });
                    });
                }

                syncResetVisibility();
            }

            document.addEventListener('DOMContentLoaded', initEbookIndexPage);
        })();
    </script>
</x-app-layout>