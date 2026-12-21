<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-neutral-950 tracking-tight leading-tight">
            Master Penerbit
        </h2>
    </x-slot>

    <x-slot name="headerActions">
        <button
            type="button"
            id="btn-open-create-publisher"
            class="inline-flex items-center gap-2 rounded-full bg-neutral-950 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-neutral-800 active:scale-[0.99] transition cursor-pointer"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Tambah Penerbit</span>
        </button>
    </x-slot>

    @php
        $hasErrors = $errors->any();
        $modalType = old('_modal_type');
        $initCreateOpen = $hasErrors && $modalType === 'create';
        $initEditOpen = $hasErrors && $modalType === 'edit';
        $initEditId = old('_edit_id', '');
        $initEditAction = old('_edit_action', '');
        $initEditNama = old('nama_penerbit', '');
        $initEditAlamat = old('alamat', '');
        $successMessage = session('success');

        $existingPublisherAddressRecords = isset($existingAddresses)
            ? collect($existingAddresses)->map(function ($item) {
                if (is_array($item) || is_object($item)) {
                    $arr = (array) $item;
                    return [
                        'id' => $arr['id'] ?? null,
                        'address' => mb_strtolower(trim((string) ($arr['alamat'] ?? $arr['address'] ?? ''))),
                    ];
                }
                return [
                    'id' => null,
                    'address' => mb_strtolower(trim((string) $item)),
                ];
            })
            : \App\Models\Publisher::select('id', 'alamat')->get()->map(function ($pub) {
                return [
                    'id' => $pub->id,
                    'address' => mb_strtolower(trim((string) $pub->alamat)),
                ];
            });

        $normalizedExistingAddresses = $existingPublisherAddressRecords
            ->filter(fn ($row) => $row['address'] !== '')
            ->unique('address')
            ->values();
    @endphp

    <style>
        .swal2-container {
            z-index: 100000 !important;
        }

        .master-glass-card {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.86), rgba(255, 255, 255, 0.68));
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1.5px solid rgba(115, 115, 115, 0.45);
            box-shadow:
                0 12px 28px -14px rgba(15, 23, 42, 0.16),
                inset 0 1px 0 0 rgba(255, 255, 255, 0.95);
        }

        .master-glass-input {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1.5px solid rgba(82, 82, 82, 0.45);
            color: #0a0a0a;
        }

        .master-glass-input:focus {
            background: rgba(255, 255, 255, 1);
            border-color: #0a0a0a;
            --tw-ring-color: rgba(10, 10, 10, 0.18);
        }

        @keyframes penSoftPublisher {
            0%, 100% {
                transform: translate(0, 0) rotate(0deg);
            }
            50% {
                transform: translate(0.75px, -0.75px) rotate(-3deg);
            }
        }

        @keyframes trashSoftPublisher {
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

        .anim-publisher-edit {
            animation: penSoftPublisher 3.2s ease-in-out infinite;
            transform-origin: center;
        }

        .anim-publisher-delete {
            animation: trashSoftPublisher 4.6s ease-in-out infinite;
            transform-origin: center;
        }

        tbody tr:nth-child(2) .anim-publisher-edit,
        tbody tr:nth-child(2) .anim-publisher-delete {
            animation-delay: 0.35s;
        }
        tbody tr:nth-child(3) .anim-publisher-edit,
        tbody tr:nth-child(3) .anim-publisher-delete {
            animation-delay: 0.7s;
        }
        tbody tr:nth-child(4) .anim-publisher-edit,
        tbody tr:nth-child(4) .anim-publisher-delete {
            animation-delay: 1.05s;
        }
        tbody tr:nth-child(5) .anim-publisher-edit,
        tbody tr:nth-child(5) .anim-publisher-delete {
            animation-delay: 1.4s;
        }
        tbody tr:nth-child(6) .anim-publisher-edit,
        tbody tr:nth-child(6) .anim-publisher-delete {
            animation-delay: 1.75s;
        }
        tbody tr:nth-child(7) .anim-publisher-edit,
        tbody tr:nth-child(7) .anim-publisher-delete {
            animation-delay: 2.1s;
        }
        tbody tr:nth-child(8) .anim-publisher-edit,
        tbody tr:nth-child(8) .anim-publisher-delete {
            animation-delay: 2.45s;
        }
        tbody tr:nth-child(n+9) .anim-publisher-edit,
        tbody tr:nth-child(n+9) .anim-publisher-delete {
            animation-delay: 2.8s;
        }

        .publisher-action-btn:hover .anim-publisher-edit,
        .publisher-action-btn:hover .anim-publisher-delete {
            animation-duration: 0.9s;
        }

        @media (prefers-reduced-motion: reduce) {
            .anim-publisher-edit,
            .anim-publisher-delete {
                animation: none;
            }
        }
    </style>

    <div class="py-6 sm:py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if ($successMessage)
                <div class="master-glass-card flex items-center gap-3 p-4 rounded-2xl border-emerald-500/50 text-emerald-900 text-xs sm:text-sm">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 font-bold">✓</span>
                    <span>{{ $successMessage }}</span>
                </div>
            @endif

            <div class="master-glass-card rounded-2xl overflow-hidden text-neutral-950">
                <div class="p-4 sm:p-6 space-y-4">
                    <form id="form-search-publisher" method="GET" action="{{ route('publishers.index') }}" class="flex flex-col sm:flex-row gap-2">
                        <div class="relative w-full sm:w-80">
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-neutral-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.35-5.15a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                            </svg>
                            <input
                                id="input-search-publisher"
                                type="text"
                                name="search"
                                value="{{ request('search') }}"
                                placeholder="Cari nama atau alamat penerbit..."
                                class="master-glass-input w-full rounded-full py-2 pl-10 pr-4 text-sm placeholder:text-neutral-400 focus:outline-none transition"
                                autocomplete="off"
                            />
                        </div>
                        <button id="btn-search-publisher" type="submit" class="rounded-full bg-neutral-950 px-5 py-2 text-xs font-semibold text-white hover:bg-neutral-800 transition justify-center shrink-0 cursor-pointer">
                            Cari
                        </button>
                    </form>

                    <div id="table-wrapper-publisher" class="space-y-4">
                        <div class="overflow-x-auto rounded-xl border border-neutral-300/90 bg-white/75">
                            <table class="min-w-full divide-y divide-neutral-300 text-sm">
                                <thead class="bg-neutral-100/90 text-neutral-700 text-xs font-semibold">
                                    <tr>
                                        <th class="px-4 py-3 text-left w-14">#</th>
                                        <th class="px-4 py-3 text-left">Nama Penerbit</th>
                                        <th class="px-4 py-3 text-left">Alamat</th>
                                        <th class="px-4 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-publisher" class="divide-y divide-neutral-200/90 bg-white/65">
                                    @if ($publishers->count() > 0)
                                        @foreach ($publishers as $index => $publisher)
                                            <tr class="hover:bg-white/95 transition-colors">
                                                <td class="px-4 py-3 font-mono text-xs text-neutral-500 whitespace-nowrap">{{ $publishers->firstItem() + $index }}</td>
                                                <td class="px-4 py-3 font-semibold text-neutral-950">{{ $publisher->nama_penerbit }}</td>
                                                <td class="px-4 py-3 text-neutral-700">{{ $publisher->alamat ?? '-' }}</td>
                                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                                    <div class="inline-flex items-center justify-end gap-1.5">
                                                        <button
                                                            type="button"
                                                            title="Edit"
                                                            aria-label="Edit"
                                                            class="publisher-action-btn btn-open-edit-publisher inline-flex items-center justify-center rounded-full bg-white border border-neutral-400 p-2 text-neutral-800 hover:bg-neutral-100 active:scale-95 transition cursor-pointer"
                                                            data-id="{{ $publisher->id }}"
                                                            data-action="{{ route('publishers.update', $publisher) }}"
                                                            data-nama="{{ $publisher->nama_penerbit }}"
                                                            data-alamat="{{ $publisher->alamat }}"
                                                        >
                                                            <svg class="anim-publisher-edit h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                                            </svg>
                                                        </button>

                                                        <form method="POST"
                                                              action="{{ route('publishers.destroy', $publisher) }}"
                                                              class="inline form-delete-publisher"
                                                              data-publisher-name="{{ $publisher->nama_penerbit }}">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit"
                                                                    title="Hapus"
                                                                    aria-label="Hapus"
                                                                    class="publisher-action-btn inline-flex items-center justify-center rounded-full bg-rose-50 border border-rose-300 p-2 text-rose-700 hover:bg-rose-100 active:scale-95 transition cursor-pointer">
                                                                <svg class="anim-publisher-delete h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                                </svg>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @else
                                        <tr>
                                            <td colspan="4" class="px-4 py-8 text-center text-neutral-500">
                                                Belum ada data penerbit.
                                            </td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>

                        <div id="pagination-publisher">
                            @if ($publishers->hasPages())
                                <div class="pt-2">
                                    {{ $publishers->links() }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Penerbit -->
    <div
        id="modal-create-publisher"
        style="display: {{ $initCreateOpen ? 'flex' : 'none' }}; position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.65);"
        class="items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-create-publisher-title"
    >
        <div class="master-glass-card w-full max-w-lg my-auto rounded-2xl text-neutral-950 shadow-2xl overflow-hidden max-h-[90vh] flex flex-col">
            <div class="flex items-start justify-between gap-4 border-b border-neutral-300/90 px-6 py-3.5 bg-white/60 shrink-0">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-neutral-950 text-white">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-create-publisher-title" class="text-base font-bold text-neutral-950">
                            Tambah Penerbit Baru
                        </h3>
                        <p class="text-xs text-neutral-600 mt-0.5">
                            Field bertanda <span class="text-rose-600 font-bold">*</span> wajib diisi.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    id="btn-close-create-publisher-x"
                    aria-label="Tutup pop-up"
                    class="rounded-full p-1.5 text-neutral-500 hover:bg-neutral-200/80 hover:text-neutral-900 transition cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form id="form-create-publisher" method="POST" action="{{ route('publishers.store') }}" class="p-5 sm:p-6 space-y-4 overflow-y-auto" novalidate>
                @csrf
                <input type="hidden" name="_modal_type" value="create">

                <div>
                    <label for="create-nama-penerbit" class="block text-xs font-semibold text-neutral-900 mb-1.5">
                        Nama Penerbit <span class="text-rose-600 font-bold">*</span>
                    </label>
                    <input
                        id="create-nama-penerbit"
                        type="text"
                        name="nama_penerbit"
                        value="{{ $modalType === 'create' ? old('nama_penerbit') : '' }}"
                        placeholder="Nama penerbit baru..."
                        class="master-glass-input w-full rounded-xl px-3.5 py-2 text-sm placeholder:text-neutral-400 focus:outline-none transition"
                    />
                    <p
                        id="create-nama-penerbit-error"
                        class="{{ ($initCreateOpen && $errors->has('nama_penerbit')) ? '' : 'hidden' }} mt-1.5 text-xs font-medium text-rose-600"
                    >
                        {{ ($initCreateOpen && $errors->has('nama_penerbit')) ? $errors->first('nama_penerbit') : 'Nama penerbit wajib diisi.' }}
                    </p>
                </div>

                <div>
                    <label for="create-alamat-penerbit" class="block text-xs font-semibold text-neutral-900 mb-1.5">
                        Alamat Penerbit (Unique) <span class="text-rose-600 font-bold">*</span>
                    </label>
                    <textarea
                        id="create-alamat-penerbit"
                        name="alamat"
                        rows="2"
                        placeholder="Alamat unik penerbit..."
                        class="master-glass-input w-full rounded-xl px-3.5 py-2 text-sm placeholder:text-neutral-400 focus:outline-none transition"
                    >{{ $modalType === 'create' ? old('alamat') : '' }}</textarea>
                    <p
                        id="create-alamat-penerbit-error"
                        class="{{ ($initCreateOpen && $errors->has('alamat')) ? '' : 'hidden' }} mt-1.5 text-xs font-medium text-rose-600"
                    >
                        {{ ($initCreateOpen && $errors->has('alamat')) ? $errors->first('alamat') : 'Alamat penerbit wajib diisi.' }}
                    </p>
                </div>

                <div class="pt-3 border-t border-neutral-300/90 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2">
                    <button
                        type="button"
                        id="btn-close-create-publisher-cancel"
                        class="px-4 py-2 text-xs font-semibold text-neutral-800 bg-white border border-neutral-400 hover:bg-neutral-100 rounded-full transition cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        id="btn-submit-create-publisher"
                        type="submit"
                        class="inline-flex items-center justify-center gap-1.5 rounded-full bg-neutral-950 px-5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-neutral-800 transition cursor-pointer"
                    >
                        Simpan Penerbit
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Penerbit -->
    <div
        id="modal-edit-publisher"
        style="display: {{ $initEditOpen ? 'flex' : 'none' }}; position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.65);"
        class="items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-edit-publisher-title"
    >
        <div class="master-glass-card w-full max-w-lg my-auto rounded-2xl text-neutral-950 shadow-2xl overflow-hidden max-h-[90vh] flex flex-col">
            <div class="flex items-start justify-between gap-4 border-b border-neutral-300/90 px-6 py-3.5 bg-white/60 shrink-0">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-neutral-950 text-white">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-edit-publisher-title" class="text-base font-bold text-neutral-950">
                            Edit Data Penerbit
                        </h3>
                        <p class="text-xs text-neutral-600 mt-0.5">
                            Field bertanda <span class="text-rose-600 font-bold">*</span> wajib diisi.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    id="btn-close-edit-publisher-x"
                    aria-label="Tutup pop-up"
                    class="rounded-full p-1.5 text-neutral-500 hover:bg-neutral-200/80 hover:text-neutral-900 transition cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form id="form-edit-publisher" method="POST" action="{{ $initEditAction }}" class="p-5 sm:p-6 space-y-4 overflow-y-auto" novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal_type" value="edit">
                <input type="hidden" id="edit-publisher-id" name="_edit_id" value="{{ $initEditId }}">
                <input type="hidden" id="edit-publisher-action" name="_edit_action" value="{{ $initEditAction }}">

                <div>
                    <label for="edit-nama-penerbit" class="block text-xs font-semibold text-neutral-900 mb-1.5">
                        Nama Penerbit <span class="text-rose-600 font-bold">*</span>
                    </label>
                    <input
                        id="edit-nama-penerbit"
                        type="text"
                        name="nama_penerbit"
                        value="{{ $initEditNama }}"
                        class="master-glass-input w-full rounded-xl px-3.5 py-2 text-sm focus:outline-none transition"
                    />
                    <p
                        id="edit-nama-penerbit-error"
                        class="{{ ($initEditOpen && $errors->has('nama_penerbit')) ? '' : 'hidden' }} mt-1.5 text-xs font-medium text-rose-600"
                    >
                        {{ ($initEditOpen && $errors->has('nama_penerbit')) ? $errors->first('nama_penerbit') : 'Nama penerbit wajib diisi.' }}
                    </p>
                </div>

                <div>
                    <label for="edit-alamat-penerbit" class="block text-xs font-semibold text-neutral-900 mb-1.5">
                        Alamat Penerbit (Unique) <span class="text-rose-600 font-bold">*</span>
                    </label>
                    <textarea
                        id="edit-alamat-penerbit"
                        name="alamat"
                        rows="2"
                        class="master-glass-input w-full rounded-xl px-3.5 py-2 text-sm focus:outline-none transition"
                    >{{ $initEditAlamat }}</textarea>
                    <p
                        id="edit-alamat-penerbit-error"
                        class="{{ ($initEditOpen && $errors->has('alamat')) ? '' : 'hidden' }} mt-1.5 text-xs font-medium text-rose-600"
                    >
                        {{ ($initEditOpen && $errors->has('alamat')) ? $errors->first('alamat') : 'Alamat penerbit wajib diisi.' }}
                    </p>
                </div>

                <div class="pt-3 border-t border-neutral-300/90 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2">
                    <button
                        type="button"
                        id="btn-close-edit-publisher-cancel"
                        class="px-4 py-2 text-xs font-semibold text-neutral-800 bg-white border border-neutral-400 hover:bg-neutral-100 rounded-full transition cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center gap-1.5 rounded-full bg-neutral-950 px-5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-neutral-800 transition cursor-pointer"
                    >
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            if (window.__publisherPageInitialized) return;
            window.__publisherPageInitialized = true;

            function confirmFormSubmit(form, options, onConfirmedCheck) {
                if (typeof Swal === 'undefined') {
                    if (confirm(options.fallbackText)) {
                        if (typeof onConfirmedCheck === 'function' && !onConfirmedCheck()) return;
                        form.submit();
                    }
                    return;
                }

                Swal.fire({
                    title: options.title,
                    text: options.text,
                    icon: options.icon || 'question',
                    showCancelButton: true,
                    confirmButtonColor: options.confirmColor || '#059669',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: options.confirmText || 'Ya, Lanjutkan',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        if (typeof onConfirmedCheck === 'function' && !onConfirmedCheck()) return;
                        form.submit();
                    }
                });
            }

            function initPublisherPage() {
                const createModal = document.getElementById('modal-create-publisher');
                const editModal = document.getElementById('modal-edit-publisher');
                if (!createModal && !editModal) return;

                const createNamaInput = document.getElementById('create-nama-penerbit');
                const createNamaError = document.getElementById('create-nama-penerbit-error');
                const createAlamatInput = document.getElementById('create-alamat-penerbit');
                const createAlamatError = document.getElementById('create-alamat-penerbit-error');
                const createForm = document.getElementById('form-create-publisher');

                const editForm = document.getElementById('form-edit-publisher');
                const editIdInput = document.getElementById('edit-publisher-id');
                const editActionInput = document.getElementById('edit-publisher-action');
                const editNamaInput = document.getElementById('edit-nama-penerbit');
                const editNamaError = document.getElementById('edit-nama-penerbit-error');
                const editAlamatInput = document.getElementById('edit-alamat-penerbit');
                const editAlamatError = document.getElementById('edit-alamat-penerbit-error');

                const searchForm = document.getElementById('form-search-publisher');
                const searchInput = document.getElementById('input-search-publisher');
                const existingAddresses = @json($normalizedExistingAddresses);

                function setFieldState(inputEl, errorEl, message) {
                    if (!inputEl || !errorEl) return;
                    if (message) {
                        errorEl.textContent = message;
                        errorEl.classList.remove('hidden');
                        inputEl.style.borderColor = '#e11d48';
                    } else {
                        errorEl.classList.add('hidden');
                        inputEl.style.borderColor = '';
                    }
                }

                function isDuplicateCreateAddress() {
                    if (!createAlamatInput) return false;
                    const normalized = createAlamatInput.value.trim().toLowerCase();
                    return normalized !== '' && existingAddresses.some((item) => item.address === normalized);
                }

                function isDuplicateEditAddress() {
                    if (!editAlamatInput) return false;
                    const normalized = editAlamatInput.value.trim().toLowerCase();
                    const currentId = editIdInput ? String(editIdInput.value || '') : '';

                    return normalized !== '' && existingAddresses.some((item) => {
                        if (item.address !== normalized) return false;
                        if (currentId && item.id !== null && String(item.id) === currentId) return false;
                        return true;
                    });
                }

                function validatePublisherForm(namaEl, namaErr, alamatEl, alamatErr) {
                    let firstInvalid = null;
                    const namaVal = namaEl ? namaEl.value.trim() : '';
                    const alamatVal = alamatEl ? alamatEl.value.trim() : '';

                    if (namaVal === '') {
                        setFieldState(namaEl, namaErr, 'Nama penerbit wajib diisi.');
                        if (!firstInvalid) firstInvalid = namaEl;
                    } else {
                        setFieldState(namaEl, namaErr, '');
                    }

                    if (alamatVal === '') {
                        setFieldState(alamatEl, alamatErr, 'Alamat penerbit wajib diisi.');
                        if (!firstInvalid) firstInvalid = alamatEl;
                    } else {
                        setFieldState(alamatEl, alamatErr, '');
                    }

                    if (firstInvalid) {
                        firstInvalid.focus();
                        return false;
                    }
                    return true;
                }

                createNamaInput?.addEventListener('input', () => {
                    if (createNamaInput.value.trim() !== '') setFieldState(createNamaInput, createNamaError, '');
                });
                createAlamatInput?.addEventListener('input', () => {
                    if (createAlamatInput.value.trim() !== '') setFieldState(createAlamatInput, createAlamatError, '');
                });
                editNamaInput?.addEventListener('input', () => {
                    if (editNamaInput.value.trim() !== '') setFieldState(editNamaInput, editNamaError, '');
                });
                editAlamatInput?.addEventListener('input', () => {
                    if (editAlamatInput.value.trim() !== '') setFieldState(editAlamatInput, editAlamatError, '');
                });

                function syncBodyScroll() {
                    const isCreateVisible = createModal && createModal.style.display !== 'none';
                    const isEditVisible = editModal && editModal.style.display !== 'none';
                    const locked = isCreateVisible || isEditVisible;
                    document.documentElement.style.overflow = locked ? 'hidden' : '';
                    document.body.style.overflow = locked ? 'hidden' : '';
                }

                function openCreateModal() {
                    if (!createModal) return;
                    setFieldState(createNamaInput, createNamaError, '');
                    setFieldState(createAlamatInput, createAlamatError, '');
                    createModal.style.display = 'flex';
                    syncBodyScroll();
                    if (createNamaInput) setTimeout(() => createNamaInput.focus(), 50);
                }

                function closeCreateModal() {
                    if (!createModal) return;
                    createModal.style.display = 'none';
                    syncBodyScroll();
                }

                function openEditModal(btn) {
                    if (!editModal || !btn) return;
                    const id = btn.dataset.id || '';
                    const action = btn.dataset.action || '';
                    const nama = btn.dataset.nama || '';
                    const alamat = btn.dataset.alamat || '';

                    if (editForm && action) editForm.action = action;
                    if (editIdInput) editIdInput.value = id;
                    if (editActionInput) editActionInput.value = action;
                    if (editNamaInput) editNamaInput.value = nama;
                    if (editAlamatInput) editAlamatInput.value = alamat;

                    setFieldState(editNamaInput, editNamaError, '');
                    setFieldState(editAlamatInput, editAlamatError, '');

                    editModal.style.display = 'flex';
                    syncBodyScroll();
                    if (editNamaInput) setTimeout(() => editNamaInput.focus(), 50);
                }

                function closeEditModal() {
                    if (!editModal) return;
                    editModal.style.display = 'none';
                    syncBodyScroll();
                }

                function bindRowActions() {
                    document.querySelectorAll('.btn-open-edit-publisher').forEach((btn) => {
                        if (btn.dataset.bound) return;
                        btn.dataset.bound = '1';
                        btn.addEventListener('click', () => openEditModal(btn));
                    });

                    document.querySelectorAll('.form-delete-publisher').forEach((form) => {
                        if (form.dataset.bound) return;
                        form.dataset.bound = '1';
                        form.addEventListener('submit', function (e) {
                            e.preventDefault();
                            const publisherName = form.dataset.publisherName || 'penerbit ini';
                            confirmFormSubmit(form, {
                                title: `Hapus ${publisherName}?`,
                                text: 'Data penerbit ini akan dihapus.',
                                icon: 'warning',
                                confirmColor: '#e11d48',
                                confirmText: 'Ya, Hapus!',
                                fallbackText: `Hapus ${publisherName}?`
                            });
                        });
                    });
                }

                async function performLiveSearch() {
                    if (!searchForm || !searchInput) return;

                    if (window.__publisherSearchController) {
                        window.__publisherSearchController.abort();
                    }
                    window.__publisherSearchController = new AbortController();

                    const url = new URL(searchForm.action, window.location.origin);
                    const keyword = searchInput.value.trim();
                    if (keyword) {
                        url.searchParams.set('search', keyword);
                    } else {
                        url.searchParams.delete('search');
                    }

                    window.history.replaceState({}, '', url.toString());

                    try {
                        const response = await fetch(url.toString(), {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                            signal: window.__publisherSearchController.signal
                        });
                        if (!response.ok) return;

                        const html = await response.text();
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const newTbody = doc.getElementById('tbody-publisher');
                        const currentTbody = document.getElementById('tbody-publisher');
                        const newPagination = doc.getElementById('pagination-publisher');
                        const currentPagination = document.getElementById('pagination-publisher');

                        if (newTbody && currentTbody) {
                            currentTbody.innerHTML = newTbody.innerHTML;
                        }
                        if (newPagination && currentPagination) {
                            currentPagination.innerHTML = newPagination.innerHTML;
                        }
                        bindRowActions();
                    } catch (err) {
                        if (err.name !== 'AbortError') console.error(err);
                    }
                }

                if (searchForm && !searchForm.dataset.searchBound) {
                    searchForm.dataset.searchBound = '1';
                    searchForm.addEventListener('submit', function (e) {
                        e.preventDefault();
                        clearTimeout(window.__publisherSearchTimer);
                        performLiveSearch();
                    });
                }

                if (searchInput && !searchInput.dataset.searchBound) {
                    searchInput.dataset.searchBound = '1';
                    searchInput.addEventListener('input', function () {
                        clearTimeout(window.__publisherSearchTimer);
                        window.__publisherSearchTimer = setTimeout(() => {
                            performLiveSearch();
                        }, 250);
                    });
                }

                const openCreateBtn = document.getElementById('btn-open-create-publisher');
                if (openCreateBtn && !openCreateBtn.dataset.bound) {
                    openCreateBtn.dataset.bound = '1';
                    openCreateBtn.addEventListener('click', openCreateModal);
                }

                ['btn-close-create-publisher-x', 'btn-close-create-publisher-cancel'].forEach((id) => {
                    const el = document.getElementById(id);
                    if (el && !el.dataset.bound) {
                        el.dataset.bound = '1';
                        el.addEventListener('click', closeCreateModal);
                    }
                });

                if (createModal && !createModal.dataset.boundBackdrop) {
                    createModal.dataset.boundBackdrop = '1';
                    createModal.addEventListener('click', (e) => {
                        if (e.target === createModal) closeCreateModal();
                    });
                }

                if (createForm && !createForm.dataset.bound) {
                    createForm.dataset.bound = '1';
                    createForm.addEventListener('submit', function (e) {
                        e.preventDefault();
                        if (!validatePublisherForm(createNamaInput, createNamaError, createAlamatInput, createAlamatError)) {
                            return;
                        }
                        confirmFormSubmit(
                            createForm,
                            {
                                title: 'Simpan data penerbit?',
                                text: 'Pastikan nama dan alamat penerbit sudah benar.',
                                icon: 'question',
                                confirmColor: '#059669',
                                confirmText: 'Ya, Simpan',
                                fallbackText: 'Simpan data penerbit ini?'
                            },
                            function () {
                                if (isDuplicateCreateAddress()) {
                                    setFieldState(
                                        createAlamatInput,
                                        createAlamatError,
                                        `Alamat "${createAlamatInput.value.trim()}" sudah ada.`
                                    );
                                    createAlamatInput.focus();
                                    return false;
                                }
                                return true;
                            }
                        );
                    });
                }

                ['btn-close-edit-publisher-x', 'btn-close-edit-publisher-cancel'].forEach((id) => {
                    const el = document.getElementById(id);
                    if (el && !el.dataset.bound) {
                        el.dataset.bound = '1';
                        el.addEventListener('click', closeEditModal);
                    }
                });

                if (editModal && !editModal.dataset.boundBackdrop) {
                    editModal.dataset.boundBackdrop = '1';
                    editModal.addEventListener('click', (e) => {
                        if (e.target === editModal) closeEditModal();
                    });
                }

                if (editForm && !editForm.dataset.bound) {
                    editForm.dataset.bound = '1';
                    editForm.addEventListener('submit', function (e) {
                        e.preventDefault();
                        if (!validatePublisherForm(editNamaInput, editNamaError, editAlamatInput, editAlamatError)) {
                            return;
                        }
                        confirmFormSubmit(
                            editForm,
                            {
                                title: 'Simpan perubahan penerbit?',
                                text: 'Perubahan data penerbit akan disimpan.',
                                icon: 'question',
                                confirmColor: '#059669',
                                confirmText: 'Ya, Simpan',
                                fallbackText: 'Simpan perubahan penerbit ini?'
                            },
                            function () {
                                if (isDuplicateEditAddress()) {
                                    setFieldState(
                                        editAlamatInput,
                                        editAlamatError,
                                        `Alamat "${editAlamatInput.value.trim()}" sudah ada.`
                                    );
                                    editAlamatInput.focus();
                                    return false;
                                }
                                return true;
                            }
                        );
                    });
                }

                bindRowActions();
                syncBodyScroll();

                const flashSuccess = @json($successMessage);
                if (flashSuccess && typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Berhasil!',
                        text: flashSuccess,
                        icon: 'success',
                        confirmButtonColor: '#059669',
                        confirmButtonText: 'OK'
                    });
                }
            }

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    const createModal = document.getElementById('modal-create-publisher');
                    const editModal = document.getElementById('modal-edit-publisher');
                    if (createModal) createModal.style.display = 'none';
                    if (editModal) editModal.style.display = 'none';
                    document.documentElement.style.overflow = '';
                    document.body.style.overflow = '';
                }
            });

            document.addEventListener('DOMContentLoaded', initPublisherPage);
        })();
    </script>
</x-app-layout>