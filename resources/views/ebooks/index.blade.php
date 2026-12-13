<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Koleksi E-Book
        </h2>
    </x-slot>

    <!-- Tombol Aksi di Kanan Topbar -->
    <x-slot name="headerActions">
        <button
            type="button"
            onclick="window.dispatchEvent(new CustomEvent('open-upload-ebook-modal'))"
            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-semibold uppercase tracking-wider text-white shadow-xs hover:bg-indigo-700 transition cursor-pointer"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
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
        style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.72);"
        class="flex items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-upload-ebook-title"
    >
        <div class="w-full max-w-xl my-auto rounded-2xl bg-white shadow-2xl border border-slate-200/90 overflow-hidden">
            <div class="h-1.5 w-full bg-gradient-to-r from-indigo-600 via-blue-500 to-sky-400"></div>

            <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-3.5 bg-slate-50/50">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-200/70">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-upload-ebook-title" class="text-base font-bold text-slate-900">
                            Unggah Berkas E-Book Baru
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            1. Cari &amp; pilih buku &rarr; 2. Pilih file e-book &rarr; 3. Format terisi otomatis.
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

            <form id="uploadEbookForm" method="POST" action="{{ route('ebooks.store') }}" enctype="multipart/form-data" class="p-5 sm:p-6 space-y-4">
                @csrf

                <!-- 1. Cari & Pilih Nama Buku -->
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <x-input-label for="book_search_input" value="1. Cari & Pilih Buku" class="text-xs" />
                        <button
                            type="button"
                            x-show="selectedBookId"
                            x-cloak
                            @click="clearSelectedBook()"
                            class="text-[11px] font-medium text-indigo-600 hover:text-indigo-800 cursor-pointer"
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
                        class="mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl shadow-sm text-xs sm:text-sm"
                    />

                    <div
                        x-show="selectedBookId"
                        x-cloak
                        class="mt-1.5 flex items-center justify-between gap-2 rounded-xl border border-indigo-200 bg-indigo-50/70 px-3 py-1.5 text-xs text-indigo-900"
                    >
                        <span class="truncate">
                            Buku terpilih: <strong x-text="selectedBookTitle"></strong>
                            <span
                                x-show="selectedBookBarcode"
                                class="ml-1 font-mono text-[11px] text-indigo-700"
                                x-text="`[${selectedBookBarcode}]`"
                            ></span>
                        </span>
                        <span class="font-semibold text-indigo-700 shrink-0">✓</span>
                    </div>

                    <div class="mt-2 max-h-40 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/50 divide-y divide-slate-200/70">
                        <template x-for="book in filteredBooks" :key="book.id">
                            <button
                                type="button"
                                @click="selectBook(book)"
                                :class="String(selectedBookId) === String(book.id)
                                    ? 'bg-indigo-600 text-white font-semibold'
                                    : 'bg-white text-slate-700 hover:bg-indigo-50/70'"
                                class="w-full px-3 py-2 text-left text-xs sm:text-sm flex items-center justify-between gap-2 transition cursor-pointer"
                            >
                                <span x-text="book.judul" class="truncate"></span>
                                <span class="flex items-center gap-2 shrink-0">
                                    <span
                                        :class="String(selectedBookId) === String(book.id)
                                            ? 'bg-indigo-500/80 text-indigo-50 border-indigo-400/60'
                                            : 'bg-slate-100 text-slate-600 border-slate-200'"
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
                            class="px-3 py-3 text-center text-xs text-slate-500"
                        >
                            Tidak ada buku yang cocok dengan pencarian.
                        </div>
                    </div>

                    <p class="mt-1 text-[11px] text-slate-400" x-show="!bookSearch.trim()">
                        Menampilkan daftar awal buku. Ketik judul atau barcode untuk menyaring otomatis.
                    </p>
                    <x-input-error :messages="$errors->get('id_buku')" class="mt-1" />
                </div>

                <!-- 2. Upload File E-Book -->
                <div>
                    <x-input-label for="file_ebook" value="2. Pilih File E-Book" class="text-xs" />
                    <div class="mt-1 rounded-xl border border-slate-300 bg-slate-50/60 p-2.5 focus-within:border-indigo-500 focus-within:ring-1 focus-within:ring-indigo-500">
                        <input
                            id="file_ebook"
                            type="file"
                            name="file_ebook"
                            accept=".pdf,.epub,.mobi"
                            @change="handleFileChange($event)"
                            required
                            class="w-full text-sm text-gray-700 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border file:border-indigo-200 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer"
                        />
                    </div>
                    <p class="mt-1 text-[11px] text-slate-500" x-show="fileName" x-cloak>
                        File terpilih: <span class="font-mono font-medium text-slate-700" x-text="fileName"></span>
                    </p>
                    <x-input-error :messages="$errors->get('file_ebook')" class="mt-1" />
                </div>

                <!-- 3. Format File Otomatis + Terkunci -->
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <x-input-label for="format_file" value="3. Format File (Otomatis)" class="text-xs" />
                        <span
                            x-show="matchStatus.state !== 'empty'"
                            x-cloak
                            :class="{
                                'bg-emerald-100 text-emerald-800 border-emerald-200': matchStatus.state === 'valid',
                                'bg-rose-100 text-rose-800 border-rose-200': matchStatus.state === 'invalid' || matchStatus.state === 'mismatch'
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
                        class="mt-1 w-full border-gray-300 bg-slate-100 text-slate-700 rounded-xl shadow-sm text-sm cursor-not-allowed"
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
                            'text-slate-500': matchStatus.state === 'empty',
                            'text-emerald-700 font-medium': matchStatus.state === 'valid',
                            'text-rose-700 font-medium': matchStatus.state === 'invalid' || matchStatus.state === 'mismatch'
                        }"
                        x-text="matchStatus.desc"
                    ></p>
                    <x-input-error :messages="$errors->get('format_file')" class="mt-1" />
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button"
                            @click="closeModal()"
                            class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-xl transition cursor-pointer">
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="!canSubmit"
                        class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-white shadow-xs hover:bg-indigo-700 disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"
                    >
                        Unggah E-Book
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Konten Utama Halaman -->
    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="flex items-center gap-3 p-4 rounded-2xl bg-emerald-50/90 border border-emerald-200 text-emerald-800 text-xs sm:text-sm shadow-xs">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 font-bold">✓</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if ($errors->any() && !$openUploadOnLoad)
                <div class="p-4 rounded-2xl bg-rose-50/90 border border-rose-200 text-rose-800 text-xs sm:text-sm shadow-xs">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Pencarian & Daftar E-Book -->
            <div class="bg-white shadow-xs sm:rounded-2xl border border-slate-200/80 overflow-hidden">
                <div class="h-1 w-full bg-gradient-to-r from-indigo-500/80 via-sky-400/80 to-emerald-400/80"></div>

                <div class="p-6 space-y-4">
                    <form method="GET" action="{{ route('ebooks.index') }}" class="flex flex-col sm:flex-row gap-2.5">
                        <x-text-input type="text" name="search" value="{{ request('search') }}" placeholder="Cari judul buku atau ISBN..." class="w-full sm:w-80 rounded-xl text-sm" />
                        <select name="format_file" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl shadow-sm text-sm">
                            <option value="">Semua Format</option>
                            @foreach (['pdf', 'epub', 'mobi'] as $fmt)
                                <option value="{{ $fmt }}" @selected(request('format_file') === $fmt)>{{ strtoupper($fmt) }}</option>
                            @endforeach
                        </select>
                        <x-secondary-button type="submit" class="rounded-xl">Filter</x-secondary-button>
                        @if (request()->hasAny(['search', 'format_file']))
                            <a href="{{ route('ebooks.index') }}" class="inline-flex items-center justify-center px-4 py-2 bg-slate-100 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 uppercase hover:bg-slate-200 transition">
                                Reset
                            </a>
                        @endif
                    </form>

                    <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-slate-600 uppercase text-xs">
                                <tr>
                                    <th class="px-4 py-3 text-left">Judul Buku</th>
                                    <th class="px-4 py-3 text-left">Format</th>
                                    <th class="px-4 py-3 text-left">Ukuran</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200/80 bg-white">
                                @forelse ($ebooks as $ebook)
                                    <tr class="hover:bg-indigo-50/25 transition-colors">
                                        <td class="px-4 py-3 font-medium text-slate-900">
                                            {{ $ebook->book?->judul ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3 uppercase text-xs font-semibold text-indigo-700">
                                            {{ $ebook->format_file }}
                                        </td>
                                        <td class="px-4 py-3 text-slate-600">
                                            {{ number_format((float) $ebook->ukuran_file, 2) }} MB
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                <a href="{{ route('ebooks.download', $ebook) }}"
                                                   title="Unduh E-Book"
                                                   aria-label="Unduh E-Book"
                                                   class="ebook-action-btn inline-flex items-center justify-center rounded-lg bg-indigo-50 border border-indigo-200/80 p-2 text-indigo-700 hover:bg-indigo-100 active:scale-95 transition">
                                                    <svg class="anim-ebook-download h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                                    </svg>
                                                </a>

                                                <form id="delete-form-{{ $ebook->id }}"
                                                      method="POST"
                                                      action="{{ route('ebooks.destroy', $ebook) }}"
                                                      class="inline"
                                                      data-ebook-title="{{ $ebook->book?->judul ?? 'e-book ini' }}"
                                                      data-ebook-format="{{ strtoupper((string) $ebook->format_file) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button"
                                                            title="Hapus E-Book"
                                                            aria-label="Hapus E-Book"
                                                            onclick="confirmDelete('{{ $ebook->id }}')"
                                                            class="ebook-action-btn inline-flex items-center justify-center rounded-lg bg-rose-50 border border-rose-200/80 p-2 text-rose-700 hover:bg-rose-100 active:scale-95 transition cursor-pointer">
                                                        <svg class="anim-ebook-delete h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-8 text-center text-slate-500">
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
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            @if (session('success'))
                Swal.fire({
                    title: 'Berhasil!',
                    text: @js(session('success')),
                    icon: 'success',
                    confirmButtonColor: '#4f46e5',
                    confirmButtonText: 'OK'
                });
            @endif

            @if (session('error'))
                Swal.fire({
                    title: 'Gagal!',
                    text: @js(session('error')),
                    icon: 'error',
                    confirmButtonColor: '#e11d48',
                    confirmButtonText: 'Mengerti'
                });
            @endif

            @if ($errors->any())
                Swal.fire({
                    title: 'Validasi Gagal',
                    html: `<ul style="text-align:left;margin:0;padding-left:1.25rem;">@foreach ($errors->all() as $error)<li>{{ e($error) }}</li>@endforeach</ul>`,
                    icon: 'error',
                    confirmButtonColor: '#e11d48',
                    confirmButtonText: 'Tutup'
                });
            @endif

            const uploadForm = document.getElementById('uploadEbookForm');
            if (uploadForm) {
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
                            confirmButtonColor: '#4f46e5',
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
                            confirmButtonColor: '#4f46e5',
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
                        confirmButtonColor: '#4f46e5',
                        cancelButtonColor: '#64748b',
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
        });

        function confirmDelete(id) {
            const form = document.getElementById('delete-form-' + id);
            const title = form?.dataset?.ebookTitle || 'e-book ini';
            const fmt = form?.dataset?.ebookFormat ? ` (${form.dataset.ebookFormat})` : '';

            Swal.fire({
                title: 'Apakah Anda yakin?',
                html: `File e-book <strong>${title}</strong>${fmt} yang dihapus tidak dapat dikembalikan!`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed && form) {
                    form.submit();
                }
            });
        }
    </script>
</x-app-layout>