<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-neutral-950 tracking-tight leading-tight">
            Detail Buku & Eksemplar
        </h2>
    </x-slot>

    @php
        $totalCopiesCount = $copiesGroupedByStatus->flatten()->count();
        $openAddOnLoad = $errors->hasAny(['id_rak', 'jumlah_stok', 'kondisi', 'status']) && !old('_editing_copy_id');
        $openDeleteOnLoad = $errors->hasAny(['delete_count']);
        $openEditOnLoad = (bool) old('_editing_copy_id');

        $successMessage = session('success');
        $warningMessage = session('center_notification');
        $warningTitle = session('center_notification_title', 'Pemberitahuan');
        $flashToken = session()->getId() . ':' . md5((string) ($successMessage ?? '') . '|' . (string) ($warningMessage ?? '') . '|' . request()->fullUrl());
    @endphp

    <style>
        .swal2-container {
            z-index: 100000 !important;
        }

        .show-glass-card {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.86), rgba(255, 255, 255, 0.68));
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1.5px solid rgba(115, 115, 115, 0.45);
            box-shadow:
                0 12px 28px -14px rgba(15, 23, 42, 0.16),
                inset 0 1px 0 0 rgba(255, 255, 255, 0.95);
        }

        .show-glass-input {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1.5px solid rgba(82, 82, 82, 0.45);
            color: #0a0a0a;
        }

        .show-glass-input:focus {
            background: rgba(255, 255, 255, 1);
            border-color: #0a0a0a;
            --tw-ring-color: rgba(10, 10, 10, 0.18);
        }

        .show-glass-pill {
            background: rgba(255, 255, 255, 0.82);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1px solid rgba(82, 82, 82, 0.35);
        }

        @keyframes penSoftShow {
            0%, 100% {
                transform: translate(0, 0) rotate(0deg);
            }
            50% {
                transform: translate(0.75px, -0.75px) rotate(-3deg);
            }
        }

        @keyframes trashSoftShow {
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

        .anim-show-edit {
            animation: penSoftShow 3.2s ease-in-out infinite;
            transform-origin: center;
        }

        .anim-show-delete {
            animation: trashSoftShow 4.6s ease-in-out infinite;
            transform-origin: center;
        }

        tbody tr:nth-child(2) .anim-show-edit,
        tbody tr:nth-child(2) .anim-show-delete {
            animation-delay: 0.35s;
        }
        tbody tr:nth-child(3) .anim-show-edit,
        tbody tr:nth-child(3) .anim-show-delete {
            animation-delay: 0.7s;
        }
        tbody tr:nth-child(4) .anim-show-edit,
        tbody tr:nth-child(4) .anim-show-delete {
            animation-delay: 1.05s;
        }
        tbody tr:nth-child(5) .anim-show-edit,
        tbody tr:nth-child(5) .anim-show-delete {
            animation-delay: 1.4s;
        }
        tbody tr:nth-child(6) .anim-show-edit,
        tbody tr:nth-child(6) .anim-show-delete {
            animation-delay: 1.75s;
        }
        tbody tr:nth-child(7) .anim-show-edit,
        tbody tr:nth-child(7) .anim-show-delete {
            animation-delay: 2.1s;
        }
        tbody tr:nth-child(8) .anim-show-edit,
        tbody tr:nth-child(8) .anim-show-delete {
            animation-delay: 2.45s;
        }
        tbody tr:nth-child(n+9) .anim-show-edit,
        tbody tr:nth-child(n+9) .anim-show-delete {
            animation-delay: 2.8s;
        }

        .show-action-btn:hover .anim-show-edit,
        .show-action-btn:hover .anim-show-delete {
            animation-duration: 0.9s;
        }

        @media (prefers-reduced-motion: reduce) {
            .anim-show-edit,
            .anim-show-delete {
                animation: none;
            }
        }
    </style>

    <!-- Tombol-tombol aksi di kanan topbar -->
    <x-slot name="headerActions">
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('books.index') }}"
                class="show-glass-pill inline-flex items-center gap-2 rounded-full text-neutral-900 px-4 py-2 text-xs font-semibold hover:bg-white active:scale-[0.99] transition"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                <span>Kembali</span>
            </a>

            <div class="hidden sm:block sm:w-px sm:h-5 sm:bg-neutral-400/50 sm:mx-0.5"></div>

            <button
                type="button"
                onclick="window.dispatchEvent(new CustomEvent('open-bulk-add-modal'))"
                class="inline-flex items-center gap-2 rounded-full bg-neutral-950 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-neutral-800 active:scale-[0.99] transition cursor-pointer"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Generate & Tambah Stok</span>
                <span class="rounded-full bg-white/20 px-2 py-0.5 font-mono text-[10px] font-bold text-white">
                    {{ $totalCopiesCount }}
                </span>
            </button>

            <button
                type="button"
                onclick="window.dispatchEvent(new CustomEvent('open-bulk-delete-modal'))"
                class="show-glass-pill inline-flex items-center gap-2 rounded-full px-4 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-600 hover:text-white active:scale-[0.99] transition cursor-pointer"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                </svg>
                <span>Hapus Otomatis</span>
            </button>
        </div>
    </x-slot>

    <!-- Pop-up Modal 1: Generate & Tambah Stok -->
    <div
        id="bulk-add-copy-modal"
        x-data="{
            open: {{ $openAddOnLoad ? 'true' : 'false' }},
            letters: '{{ $letters }}',
            isbnDigits: '{{ $isbnDigits }}',
            bookId: '{{ $book->id }}',
            startNum: {{ (int) $nextStartNumber }},
            qty: {{ (int) old('jumlah_stok', 10) }},
            pad4(n) {
                return String(Math.max(1, parseInt(n || 1, 10))).padStart(4, '0');
            },
            get firstBarcode() {
                return `${this.letters}-${this.isbnDigits}-B${this.bookId}-${this.pad4(this.startNum)}`;
            },
            get lastBarcode() {
                const s = Math.max(1, parseInt(this.startNum || 1, 10));
                const q = Math.max(1, parseInt(this.qty || 1, 10));
                return `${this.letters}-${this.isbnDigits}-B${this.bookId}-${this.pad4(s + q - 1)}`;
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
            }
        }"
        @open-bulk-add-modal.window="showModal()"
        @close-bulk-add-modal.window="closeModal()"
        @click.self="closeModal()"
        @keydown.escape.window="if (open) closeModal()"
        x-show="open"
        x-cloak
        style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.65);"
        class="flex items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
    >
        <div class="show-glass-card w-full max-w-xl max-h-[90vh] flex flex-col my-auto rounded-2xl text-neutral-950 shadow-2xl overflow-hidden">
            <div class="flex items-start justify-between gap-4 shrink-0 border-b border-neutral-300/90 px-6 py-3.5 bg-white/60">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-neutral-950 text-white">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-neutral-950">Tambah Stok Eksemplar Otomatis</h3>
                        <p class="text-xs text-neutral-600 mt-0.5">Buku: <strong class="text-neutral-900">{{ $book->judul }}</strong> • Tanda <span class="font-bold text-rose-600">*</span> wajib diisi</p>
                    </div>
                </div>

                <button type="button" @click="closeModal()" aria-label="Tutup pop-up"
                        class="rounded-full p-1.5 text-neutral-500 hover:bg-neutral-200/80 hover:text-neutral-900 transition cursor-pointer">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('books.copies.bulk-store', $book) }}" id="formBulkAddCopy" class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-4">
                @csrf

                <div class="show-glass-pill flex flex-wrap items-center justify-between gap-2 rounded-xl px-4 py-2.5">
                    <span class="text-xs font-semibold text-neutral-900 flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-neutral-950"></span>
                        Pratinjau Barcode
                    </span>
                    <span class="text-xs font-mono font-bold text-neutral-950 bg-white px-3 py-1 rounded-lg border border-neutral-300">
                        <span x-text="firstBarcode"></span> s.d. <span x-text="lastBarcode"></span>
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="bulk_id_rak" class="block text-xs font-semibold text-neutral-900">
                            Pilih Rak Penyimpanan <span class="text-rose-600 font-bold">*</span>
                        </label>
                        <select id="bulk_id_rak" name="id_rak" required class="show-glass-input mt-1 w-full rounded-xl text-sm font-medium focus:outline-none transition">
                            <option value="">-- Pilih Rak --</option>
                            @foreach ($racks as $rack)
                                <option value="{{ $rack->id }}" @selected(old('id_rak') == $rack->id)>
                                    {{ $rack->kode_rak }} - {{ $rack->nama_rak }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="jumlah_stok" class="block text-xs font-semibold text-neutral-900">
                            Jumlah Eksemplar <span class="text-rose-600 font-bold">*</span>
                        </label>
                        <input id="jumlah_stok" type="number" name="jumlah_stok" x-model.number="qty" min="1" max="2000" required
                               class="show-glass-input mt-1 w-full rounded-xl text-sm font-mono focus:outline-none transition" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="bulk_kondisi" class="block text-xs font-semibold text-neutral-900">
                            Kondisi <span class="text-rose-600 font-bold">*</span>
                        </label>
                        <select id="bulk_kondisi" name="kondisi" required class="show-glass-input mt-1 w-full rounded-xl text-sm font-medium focus:outline-none transition">
                            @foreach (['Bagus', 'Rusak', 'Hilang'] as $kondisi)
                                <option value="{{ $kondisi }}" @selected(old('kondisi', 'Bagus') === $kondisi)>{{ $kondisi }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="bulk_status" class="block text-xs font-semibold text-neutral-900">
                            Status <span class="text-rose-600 font-bold">*</span>
                        </label>
                        <select id="bulk_status" name="status" required class="show-glass-input mt-1 w-full rounded-xl text-sm font-medium focus:outline-none transition">
                            @foreach (['Tersedia', 'Dipinjam', 'Perawatan'] as $status)
                                <option value="{{ $status }}" @selected(old('status', 'Tersedia') === $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pt-3 border-t border-neutral-300/90 flex items-center justify-end gap-2.5">
                    <button type="button" @click="closeModal()" class="px-4 py-2 text-xs font-semibold text-neutral-800 bg-white border border-neutral-400 hover:bg-neutral-100 rounded-full transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="inline-flex items-center justify-center rounded-full bg-neutral-950 px-5 py-2 text-xs font-semibold text-white hover:bg-neutral-800 transition cursor-pointer">
                        Generate & Tambah Stok
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Pop-up Modal 2: Hapus Otomatis Berdasarkan Jumlah -->
    <div
        id="bulk-delete-copy-modal"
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
        @close-bulk-delete-modal.window="closeModal()"
        @click.self="closeModal()"
        @keydown.escape.window="if (open) closeModal()"
        x-show="open"
        x-cloak
        style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.65);"
        class="flex items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
    >
        <div class="show-glass-card w-full max-w-md max-h-[90vh] flex flex-col my-auto rounded-2xl text-neutral-950 shadow-2xl overflow-hidden">
            <div class="flex items-start justify-between gap-4 shrink-0 border-b border-neutral-300/90 px-6 py-3.5 bg-white/60">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-700 border border-rose-300">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-neutral-950">Hapus Eksemplar Otomatis</h3>
                        <p class="text-xs text-neutral-600 mt-0.5">Buku: <strong class="text-neutral-900">{{ $book->judul }}</strong></p>
                    </div>
                </div>

                <button type="button" @click="closeModal()" aria-label="Tutup pop-up"
                        class="rounded-full p-1.5 text-neutral-500 hover:bg-neutral-200/80 hover:text-neutral-900 transition cursor-pointer">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('books.copies.bulk-destroy-by-count', $book) }}" id="formBulkDestroyByCount" class="p-5 sm:p-6 space-y-4">
                @csrf
                @method('DELETE')

                <div>
                    <label for="delete_count" class="block text-xs font-semibold text-neutral-900">
                        Jumlah Eksemplar Dihapus <span class="text-rose-600 font-bold">*</span>
                    </label>
                    <input id="delete_count" type="number" name="delete_count" min="1" max="5000"
                           value="{{ old('delete_count') }}" placeholder="Contoh: 10"
                           class="show-glass-input mt-1 w-full rounded-xl text-sm font-mono placeholder:font-sans focus:outline-none transition" required />
                </div>

                <div class="pt-3 border-t border-neutral-300/90 flex items-center justify-end gap-2.5">
                    <button type="button" @click="closeModal()" class="px-4 py-2 text-xs font-semibold text-neutral-800 bg-white border border-neutral-400 hover:bg-neutral-100 rounded-full transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="inline-flex items-center justify-center rounded-full bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700 transition cursor-pointer">
                        Pilih & Hapus Otomatis
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Pop-up Modal 3: Edit Eksemplar -->
    <div
        id="edit-copy-modal"
        x-data="{
            open: {{ $openEditOnLoad ? 'true' : 'false' }},
            copyId: '{{ old('_editing_copy_id', '') }}',
            actionUrl: '{{ old('_editing_copy_id') ? route('books.copies.update', [$book, old('_editing_copy_id')]) : '' }}',
            idRak: '{{ old('id_rak', '') }}',
            kodeBarcode: '{{ old('kode_barcode', '') }}',
            kondisi: '{{ old('kondisi', 'Bagus') }}',
            status: '{{ old('status', 'Tersedia') }}',
            showModal(detail = {}) {
                this.copyId = String(detail.id ?? '');
                this.actionUrl = String(detail.updateUrl ?? '');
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
        @close-edit-copy-modal.window="closeModal()"
        @click.self="closeModal()"
        @keydown.escape.window="if (open) closeModal()"
        x-show="open"
        x-cloak
        style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99995; overflow-y: auto; background-color: rgba(2, 6, 23, 0.65);"
        class="flex items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
    >
        <div class="show-glass-card w-full max-w-lg max-h-[90vh] flex flex-col my-auto rounded-2xl text-neutral-950 shadow-2xl overflow-hidden">
            <div class="flex items-start justify-between gap-4 shrink-0 border-b border-neutral-300/90 px-6 py-3.5 bg-white/60">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-neutral-950 text-white">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-neutral-950">Edit Eksemplar Buku</h3>
                        <p class="text-xs text-neutral-600 mt-0.5">Buku: <strong class="text-neutral-900">{{ $book->judul }}</strong> • Tanda <span class="font-bold text-rose-600">*</span> wajib diisi</p>
                    </div>
                </div>

                <button type="button" @click="closeModal()" aria-label="Tutup pop-up"
                        class="rounded-full p-1.5 text-neutral-500 hover:bg-neutral-200/80 hover:text-neutral-900 transition cursor-pointer">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" :action="actionUrl" id="formEditCopyModal" class="p-5 sm:p-6 space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="_editing_copy_id" :value="copyId">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="edit_id_rak" class="block text-xs font-semibold text-neutral-900">
                            Rak Penyimpanan <span class="text-rose-600 font-bold">*</span>
                        </label>
                        <select id="edit_id_rak" name="id_rak" x-model="idRak" required class="show-glass-input mt-1 w-full rounded-xl text-sm font-medium focus:outline-none transition">
                            @foreach ($racks as $rack)
                                <option value="{{ $rack->id }}">{{ $rack->kode_rak }} - {{ $rack->nama_rak }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="edit_kode_barcode" class="block text-xs font-semibold text-neutral-900">
                            Kode Barcode <span class="text-rose-600 font-bold">*</span>
                        </label>
                        <input id="edit_kode_barcode" type="text" name="kode_barcode" x-model="kodeBarcode" required
                               class="show-glass-input mt-1 w-full rounded-xl text-sm font-mono focus:outline-none transition" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="edit_kondisi" class="block text-xs font-semibold text-neutral-900">
                            Kondisi <span class="text-rose-600 font-bold">*</span>
                        </label>
                        <select id="edit_kondisi" name="kondisi" x-model="kondisi" required class="show-glass-input mt-1 w-full rounded-xl text-sm font-medium focus:outline-none transition">
                            @foreach (['Bagus', 'Rusak', 'Hilang'] as $kondisi)
                                <option value="{{ $kondisi }}">{{ $kondisi }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="edit_status" class="block text-xs font-semibold text-neutral-900">
                            Status <span class="text-rose-600 font-bold">*</span>
                        </label>
                        <select id="edit_status" name="status" x-model="status" required class="show-glass-input mt-1 w-full rounded-xl text-sm font-medium focus:outline-none transition">
                            @foreach (['Tersedia', 'Dipinjam', 'Perawatan'] as $status)
                                <option value="{{ $status }}">{{ $status }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pt-3 border-t border-neutral-300/90 flex items-center justify-end gap-2.5">
                    <button type="button" @click="closeModal()" class="px-4 py-2 text-xs font-semibold text-neutral-800 bg-white border border-neutral-400 hover:bg-neutral-100 rounded-full transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="inline-flex items-center justify-center rounded-full bg-neutral-950 px-5 py-2 text-xs font-semibold text-white hover:bg-neutral-800 transition cursor-pointer">
                        Update Eksemplar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="max-w-7xl mx-auto space-y-5">
        @if ($successMessage)
            <div data-flash-alert="1" class="show-glass-card flex items-center gap-3 p-4 rounded-2xl border-emerald-500/50 text-emerald-900 text-xs sm:text-sm">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white font-bold">✓</span>
                <span>{{ $successMessage }}</span>
            </div>
        @endif

        @if ($warningMessage)
            <div data-flash-alert="1" class="show-glass-card p-4 rounded-2xl border-rose-500/50 text-rose-900 text-xs sm:text-sm">
                {{ $warningMessage }}
            </div>
        @endif

        @if ($errors->any())
            <div class="show-glass-card p-4 rounded-2xl border-rose-500/50 text-rose-900 text-xs sm:text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Kartu Informasi Utama Buku -->
        <div class="show-glass-card rounded-2xl overflow-hidden">
            <div class="p-5 sm:p-6 flex flex-col md:flex-row gap-6 items-start">
                @if ($book->cover_image)
                    <img src="{{ asset('storage/' . $book->cover_image) }}" alt="{{ $book->judul }}"
                         class="w-24 h-32 object-cover rounded-xl border border-neutral-400/70 shrink-0 shadow-xs">
                @else
                    <div class="show-glass-pill w-24 h-32 rounded-xl text-neutral-500 text-xs font-medium flex items-center justify-center shrink-0">
                        No Cover
                    </div>
                @endif

                <div class="flex-1 min-w-0 space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0 space-y-1">
                            <h3 class="text-lg sm:text-xl font-bold text-neutral-950">{{ $book->judul }}</h3>
                            <p class="text-xs text-neutral-600 flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span>ISBN: <span class="font-mono font-semibold text-neutral-900">{{ $book->isbn ?? '-' }}</span></span>
                                <span>&bull;</span>
                                <span>Penerbit: <strong class="text-neutral-900">{{ $book->publisher?->nama_penerbit ?? '-' }}</strong></span>
                                <span>&bull;</span>
                                <span>Tahun: <span class="text-neutral-900 font-mono">{{ $book->tahun_terbit ?? '-' }}</span></span>
                            </p>
                        </div>

                        <a href="{{ route('books.edit', $book) }}"
                           class="show-glass-pill inline-flex items-center rounded-full px-4 py-1.5 text-xs font-semibold text-neutral-900 hover:bg-neutral-950 hover:text-white transition shrink-0">
                            Edit Buku
                        </a>
                    </div>

                    <p class="text-xs text-neutral-700">
                        <span class="font-semibold text-neutral-900">Penulis:</span>
                        {{ $book->authors->pluck('nama_penulis')->join(', ') ?: '-' }}
                    </p>

                    <!-- Ringkasan Pengelompokan Eksemplar -->
                    <div class="pt-1 flex flex-wrap items-center gap-2">
                        @foreach (['Tersedia', 'Dipinjam', 'Perawatan'] as $st)
                            @php $cnt = $copiesGroupedByStatus->get($st)?->count() ?? 0; @endphp
                            <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold border
                                {{ $st === 'Tersedia' ? 'bg-emerald-50/90 text-emerald-800 border-emerald-300' : ($st === 'Dipinjam' ? 'bg-neutral-950 text-white border-neutral-950' : 'bg-amber-50/90 text-amber-800 border-amber-300') }}">
                                <span>{{ $st }}:</span>
                                <span class="font-mono font-bold">{{ $cnt }}</span>
                            </span>
                        @endforeach

                        @foreach ($copiesGroupedByRack as $rackCode => $rackItems)
                            <span class="show-glass-pill inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold text-neutral-800">
                                <span>Rak {{ $rackCode }}:</span>
                                <span class="font-mono font-bold text-neutral-950">{{ $rackItems->count() }}</span>
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel Daftar Eksemplar Buku -->
        <div class="show-glass-card rounded-2xl overflow-hidden">
            <div class="p-5 sm:p-6 space-y-4">
                <!-- Bagian atas tabel: Pencarian, Filter, dan Hapus Massal -->
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <form method="GET" action="{{ route('books.show', $book) }}" id="filterForm" class="flex flex-col sm:flex-row gap-2.5">
                        <input
                            type="text"
                            id="searchInput"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Cari kode barcode atau rak..."
                            class="show-glass-input w-full sm:w-72 rounded-full px-4 py-2 text-sm placeholder:text-neutral-400 focus:outline-none transition"
                            autocomplete="off"
                        />

                        <select name="status" id="statusFilter" class="show-glass-input rounded-full px-4 py-2 text-sm font-medium focus:outline-none transition cursor-pointer">
                            <option value="">Semua Status</option>
                            @foreach (['Tersedia', 'Dipinjam', 'Perawatan'] as $status)
                                <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                            @endforeach
                        </select>

                        <button type="submit" class="inline-flex items-center justify-center rounded-full bg-neutral-950 px-4 py-2 text-xs font-semibold text-white hover:bg-neutral-800 transition cursor-pointer">
                            Cari
                        </button>

                        @if (request()->hasAny(['search', 'status']) && (request('search') !== '' || request('status') !== ''))
                            <a href="{{ route('books.show', $book) }}"
                               class="show-glass-pill inline-flex items-center justify-center px-4 py-2 rounded-full text-xs font-semibold text-neutral-800 hover:bg-white transition">
                                Reset
                            </a>
                        @endif
                    </form>

                    <!-- Hapus Massal Checkbox -->
                    <form id="bulk-delete-form" method="POST" action="{{ route('books.copies.bulk-destroy', $book) }}"
                          class="show-glass-pill flex flex-wrap items-center justify-between gap-3 rounded-2xl px-4 py-2 border-rose-300/80">
                        @csrf
                        @method('DELETE')
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-neutral-800 cursor-pointer">
                            <input type="checkbox" id="select-all-copies" class="rounded border-neutral-400 text-rose-600 focus:ring-rose-500 cursor-pointer">
                            <span>Pilih semua</span>
                            <span id="selected-copies-count" class="rounded-full bg-white px-2.5 py-0.5 font-mono text-[11px] font-semibold text-neutral-800 border border-neutral-300">0 dipilih</span>
                        </label>
                        <button type="submit" id="bulk-delete-btn" disabled
                                class="inline-flex items-center rounded-full bg-rose-600 px-4 py-1.5 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer">
                            Hapus Terpilih
                        </button>
                    </form>
                </div>

                <div class="overflow-x-auto rounded-2xl border border-neutral-300/90 bg-white/55">
                    <table class="min-w-full divide-y divide-neutral-300/80 text-sm">
                        <thead class="bg-white/75 text-neutral-700 uppercase text-[11px] font-semibold tracking-wider border-b border-neutral-300/80">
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
                        <tbody class="divide-y divide-neutral-200/85">
                            @forelse ($copies as $idx => $copy)
                                @php
                                    $rowNumber = method_exists($copies, 'firstItem') ? ($copies->firstItem() + $idx) : ($idx + 1);
                                @endphp
                                <tr class="bg-white/35 hover:bg-white/85 transition-colors">
                                    <td class="px-4 py-3 align-middle">
                                        <input type="checkbox" name="copy_ids[]" value="{{ $copy->id }}" form="bulk-delete-form"
                                               class="copy-checkbox rounded border-neutral-400 text-rose-600 focus:ring-rose-500 cursor-pointer">
                                    </td>
                                    <td class="px-4 py-3 text-neutral-600 font-mono text-xs font-medium">{{ $rowNumber }}</td>
                                    <td class="px-4 py-3 font-mono text-xs font-semibold text-neutral-950">{{ $copy->kode_barcode }}</td>
                                    <td class="px-4 py-3 text-neutral-800">
                                        {{ $copy->rack ? ($copy->rack->kode_rak . ' - ' . $copy->rack->nama_rak) : '-' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold border
                                            {{ $copy->kondisi === 'Bagus' ? 'bg-emerald-50 text-emerald-800 border-emerald-300' : ($copy->kondisi === 'Rusak' ? 'bg-amber-50 text-amber-800 border-amber-300' : 'bg-rose-50 text-rose-800 border-rose-300') }}">
                                            {{ $copy->kondisi }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold border
                                            {{ $copy->status === 'Tersedia' ? 'bg-emerald-50 text-emerald-800 border-emerald-300' : ($copy->status === 'Dipinjam' ? 'bg-neutral-900 text-white border-neutral-900' : 'bg-amber-50 text-amber-800 border-amber-300') }}">
                                            {{ $copy->status }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <button
                                                type="button"
                                                title="Edit Eksemplar"
                                                aria-label="Edit Eksemplar"
                                                onclick="window.dispatchEvent(new CustomEvent('open-edit-copy-modal', { detail: {
                                                    id: '{{ $copy->id }}',
                                                    updateUrl: '{{ route('books.copies.update', [$book, $copy]) }}',
                                                    idRak: '{{ $copy->id_rak }}',
                                                    kodeBarcode: @js($copy->kode_barcode),
                                                    kondisi: @js($copy->kondisi),
                                                    status: @js($copy->status)
                                                } }))"
                                                class="show-action-btn show-glass-pill inline-flex items-center justify-center rounded-full p-2 text-neutral-800 hover:bg-neutral-950 hover:text-white active:scale-95 transition cursor-pointer"
                                            >
                                                <svg class="anim-show-edit h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                                </svg>
                                            </button>

                                            <form method="POST"
                                                  action="{{ route('books.copies.destroy', [$book, $copy]) }}"
                                                  class="inline form-delete-single"
                                                  data-barcode="{{ $copy->kode_barcode }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        title="Hapus Eksemplar"
                                                        aria-label="Hapus Eksemplar"
                                                        class="show-action-btn show-glass-pill inline-flex items-center justify-center rounded-full p-2 text-rose-700 hover:bg-rose-600 hover:text-white active:scale-95 transition cursor-pointer">
                                                    <svg class="anim-show-delete h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-neutral-500 text-sm">
                                        Belum ada eksemplar fisik untuk buku ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($copies->hasPages())
                    <div class="pt-2">
                        {{ $copies->appends(request()->only(['search', 'status']))->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
        (function () {
            window.__shownBookShowFlashKeys = window.__shownBookShowFlashKeys || new Set();

            function showFlashOnce(token, message, title = 'Berhasil!', icon = 'success', confirmColor = '#0a0a0a') {
                if (!message || typeof Swal === 'undefined') return;
                const cleanMsg = String(message).trim();
                if (!cleanMsg) return;

                const storageKey = `swal_book_show_${token}_${icon}`;
                if (window.__shownBookShowFlashKeys.has(storageKey) || sessionStorage.getItem(storageKey)) {
                    return;
                }

                window.__shownBookShowFlashKeys.add(storageKey);
                sessionStorage.setItem(storageKey, '1');
                document.querySelectorAll('[data-flash-alert="1"]').forEach((el) => el.remove());

                Swal.fire({
                    title,
                    text: cleanMsg,
                    icon,
                    confirmButtonColor: confirmColor,
                    confirmButtonText: 'OK'
                });
            }

            function confirmFormSubmit(form, options) {
                if (typeof Swal === 'undefined') {
                    if (confirm(options.fallbackText)) {
                        if (typeof options.beforeSubmit === 'function') options.beforeSubmit();
                        form.submit();
                    }
                    return;
                }

                Swal.fire({
                    target: options.target || document.body,
                    title: options.title,
                    html: options.html,
                    icon: options.icon || 'question',
                    showCancelButton: true,
                    confirmButtonColor: options.confirmColor || '#0a0a0a',
                    cancelButtonColor: '#525252',
                    confirmButtonText: options.confirmText || 'Ya, Lanjutkan',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        if (typeof options.beforeSubmit === 'function') options.beforeSubmit();
                        form.submit();
                    }
                });
            }

            function initBookShowPage() {
                const selectAll = document.getElementById('select-all-copies');
                const checkboxes = Array.from(document.querySelectorAll('.copy-checkbox'));
                const countBadge = document.getElementById('selected-copies-count');
                const deleteBtn = document.getElementById('bulk-delete-btn');

                const syncSelectionState = () => {
                    const checkedCount = checkboxes.filter((cb) => cb.checked).length;
                    if (countBadge) countBadge.textContent = `${checkedCount} dipilih`;
                    if (deleteBtn) deleteBtn.disabled = checkedCount === 0;
                    if (selectAll) {
                        selectAll.checked = checkboxes.length > 0 && checkedCount === checkboxes.length;
                        selectAll.indeterminate = checkedCount > 0 && checkedCount < checkboxes.length;
                    }
                };

                if (selectAll && !selectAll.dataset.bound) {
                    selectAll.dataset.bound = '1';
                    selectAll.addEventListener('change', () => {
                        checkboxes.forEach((cb) => { cb.checked = selectAll.checked; });
                        syncSelectionState();
                    });
                }

                checkboxes.forEach((cb) => {
                    if (!cb.dataset.bound) {
                        cb.dataset.bound = '1';
                        cb.addEventListener('change', syncSelectionState);
                    }
                });
                syncSelectionState();

                const searchInput = document.getElementById('searchInput');
                let searchTimeout;
                if (searchInput && !searchInput.dataset.bound) {
                    searchInput.dataset.bound = '1';
                    searchInput.addEventListener('input', function () {
                        clearTimeout(searchTimeout);
                        searchTimeout = setTimeout(() => {
                            document.getElementById('filterForm')?.submit();
                        }, 500);
                    });
                }

                const statusFilter = document.getElementById('statusFilter');
                if (statusFilter && !statusFilter.dataset.bound) {
                    statusFilter.dataset.bound = '1';
                    statusFilter.addEventListener('change', function () {
                        document.getElementById('filterForm')?.submit();
                    });
                }

                const editCopyForm = document.getElementById('formEditCopyModal');
                if (editCopyForm && !editCopyForm.dataset.bound) {
                    editCopyForm.dataset.bound = '1';
                    editCopyForm.addEventListener('submit', function (e) {
                        e.preventDefault();
                        const codeVal = (document.getElementById('edit_kode_barcode')?.value || '').trim();
                        const rackVal = document.getElementById('edit_id_rak')?.value || '';
                        const modalEl = document.getElementById('edit-copy-modal');

                        if (!codeVal || !rackVal) {
                            Swal.fire({
                                target: modalEl || document.body,
                                icon: 'warning',
                                title: 'Data Belum Lengkap',
                                text: 'Kode barcode dan rak penyimpanan wajib diisi.',
                                confirmButtonColor: '#0a0a0a'
                            });
                            return;
                        }

                        confirmFormSubmit(editCopyForm, {
                            target: modalEl || document.body,
                            title: 'Konfirmasi Update Eksemplar?',
                            html: `Simpan perubahan untuk barcode <strong>${codeVal}</strong>?`,
                            icon: 'question',
                            confirmColor: '#0a0a0a',
                            confirmText: 'Ya, Update!',
                            fallbackText: `Simpan perubahan untuk barcode ${codeVal}?`,
                            beforeSubmit: () => {
                                window.dispatchEvent(new CustomEvent('close-edit-copy-modal'));
                            }
                        });
                    });
                }

                document.querySelectorAll('.form-delete-single').forEach(form => {
                    if (form.dataset.bound) return;
                    form.dataset.bound = '1';
                    form.addEventListener('submit', function (e) {
                        e.preventDefault();
                        const barcode = form.dataset.barcode || 'eksemplar ini';
                        confirmFormSubmit(form, {
                            title: 'Hapus Eksemplar Ini?',
                            html: `Barcode <strong>${barcode}</strong> akan dihapus permanen.`,
                            icon: 'warning',
                            confirmColor: '#e11d48',
                            confirmText: 'Ya, Hapus!',
                            fallbackText: `Hapus barcode ${barcode}?`
                        });
                    });
                });

                const bulkDeleteForm = document.getElementById('bulk-delete-form');
                if (bulkDeleteForm && !bulkDeleteForm.dataset.bound) {
                    bulkDeleteForm.dataset.bound = '1';
                    bulkDeleteForm.addEventListener('submit', function (e) {
                        e.preventDefault();
                        const checkedCount = checkboxes.filter((cb) => cb.checked).length;
                        if (checkedCount === 0) return;

                        confirmFormSubmit(bulkDeleteForm, {
                            title: 'Hapus Eksemplar Terpilih?',
                            html: `<strong>${checkedCount}</strong> eksemplar terpilih akan dihapus.`,
                            icon: 'warning',
                            confirmColor: '#e11d48',
                            confirmText: 'Ya, Hapus Semua!',
                            fallbackText: `Hapus ${checkedCount} eksemplar terpilih?`
                        });
                    });
                }

                const bulkAddForm = document.getElementById('formBulkAddCopy');
                if (bulkAddForm && !bulkAddForm.dataset.bound) {
                    bulkAddForm.dataset.bound = '1';
                    bulkAddForm.addEventListener('submit', function (e) {
                        e.preventDefault();
                        const rackVal = document.getElementById('bulk_id_rak')?.value || '';
                        const qtyVal = parseInt(document.getElementById('jumlah_stok')?.value || '0', 10);
                        const modalEl = document.getElementById('bulk-add-copy-modal');

                        if (!rackVal || Number.isNaN(qtyVal) || qtyVal < 1) {
                            Swal.fire({
                                target: modalEl || document.body,
                                icon: 'warning',
                                title: 'Data Belum Lengkap',
                                text: 'Pilih rak dan masukkan jumlah stok minimal 1.',
                                confirmButtonColor: '#0a0a0a'
                            });
                            return;
                        }

                        confirmFormSubmit(bulkAddForm, {
                            target: modalEl || document.body,
                            title: 'Generate & Tambah Stok?',
                            html: `Tambahkan <strong>${qtyVal}</strong> eksemplar baru untuk buku ini?`,
                            icon: 'question',
                            confirmColor: '#0a0a0a',
                            confirmText: 'Ya, Proses!',
                            fallbackText: `Tambahkan ${qtyVal} eksemplar baru?`,
                            beforeSubmit: () => {
                                window.dispatchEvent(new CustomEvent('close-bulk-add-modal'));
                            }
                        });
                    });
                }

                const bulkDestroyByCountForm = document.getElementById('formBulkDestroyByCount');
                if (bulkDestroyByCountForm && !bulkDestroyByCountForm.dataset.bound) {
                    bulkDestroyByCountForm.dataset.bound = '1';
                    bulkDestroyByCountForm.addEventListener('submit', function (e) {
                        e.preventDefault();
                        const countVal = parseInt(document.getElementById('delete_count')?.value || '0', 10);
                        const modalEl = document.getElementById('bulk-delete-copy-modal');

                        if (Number.isNaN(countVal) || countVal < 1) {
                            Swal.fire({
                                target: modalEl || document.body,
                                icon: 'warning',
                                title: 'Input Tidak Valid',
                                text: 'Masukkan jumlah eksemplar yang ingin dihapus (minimal 1).',
                                confirmButtonColor: '#e11d48'
                            });
                            return;
                        }

                        confirmFormSubmit(bulkDestroyByCountForm, {
                            target: modalEl || document.body,
                            title: 'Yakin Hapus Otomatis?',
                            html: `Hapus hingga <strong>${countVal}</strong> eksemplar terbaru dari buku ini?`,
                            icon: 'warning',
                            confirmColor: '#e11d48',
                            confirmText: 'Ya, Proses Hapus!',
                            fallbackText: `Hapus hingga ${countVal} eksemplar terbaru?`,
                            beforeSubmit: () => {
                                window.dispatchEvent(new CustomEvent('close-bulk-delete-modal'));
                            }
                        });
                    });
                }

                const flashToken = @json($flashToken);
                const flashSuccess = @json($successMessage);
                if (flashSuccess) {
                    showFlashOnce(flashToken, flashSuccess, 'Berhasil!', 'success', '#0a0a0a');
                }

                const flashWarning = @json($warningMessage);
                const flashWarningTitle = @json($warningTitle);
                if (flashWarning) {
                    showFlashOnce(flashToken, flashWarning, flashWarningTitle, 'warning', '#e11d48');
                }
            }

            document.addEventListener('turbo:load', initBookShowPage);
            document.addEventListener('DOMContentLoaded', initBookShowPage);
        })();
    </script>
</x-app-layout>