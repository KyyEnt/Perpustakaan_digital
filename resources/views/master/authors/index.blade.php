<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Master Penulis
        </h2>
    </x-slot>

    <x-slot name="headerActions">
        <button
            type="button"
            id="btn-open-create-author"
            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-semibold uppercase tracking-wider text-white shadow-xs shadow-indigo-600/20 hover:bg-indigo-700 active:scale-[0.99] transition cursor-pointer"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Tambah Penulis</span>
        </button>
    </x-slot>

    @php
        $hasErrors = $errors->any();
        $modalType = old('_modal_type');
        $initCreateOpen = $hasErrors && $modalType === 'create';
        $initEditOpen = $hasErrors && $modalType === 'edit';
        $initEditId = old('_edit_id', '');
        $initEditAction = old('_edit_action', '');
        $initEditNama = old('nama_penulis', '');
        $initEditEmail = old('email', '');
        $successMessage = session('success');
    @endphp

    <style>
        .swal2-container {
            z-index: 100000 !important;
        }

        @keyframes penSoftAuthor {
            0%, 100% {
                transform: translate(0, 0) rotate(0deg);
            }
            50% {
                transform: translate(0.75px, -0.75px) rotate(-3deg);
            }
        }

        @keyframes trashSoftAuthor {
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

        .anim-author-edit {
            animation: penSoftAuthor 3.2s ease-in-out infinite;
            transform-origin: center;
        }

        .anim-author-delete {
            animation: trashSoftAuthor 4.6s ease-in-out infinite;
            transform-origin: center;
        }

        tbody tr:nth-child(2) .anim-author-edit,
        tbody tr:nth-child(2) .anim-author-delete {
            animation-delay: 0.35s;
        }
        tbody tr:nth-child(3) .anim-author-edit,
        tbody tr:nth-child(3) .anim-author-delete {
            animation-delay: 0.7s;
        }
        tbody tr:nth-child(4) .anim-author-edit,
        tbody tr:nth-child(4) .anim-author-delete {
            animation-delay: 1.05s;
        }
        tbody tr:nth-child(5) .anim-author-edit,
        tbody tr:nth-child(5) .anim-author-delete {
            animation-delay: 1.4s;
        }
        tbody tr:nth-child(6) .anim-author-edit,
        tbody tr:nth-child(6) .anim-author-delete {
            animation-delay: 1.75s;
        }
        tbody tr:nth-child(7) .anim-author-edit,
        tbody tr:nth-child(7) .anim-author-delete {
            animation-delay: 2.1s;
        }
        tbody tr:nth-child(8) .anim-author-edit,
        tbody tr:nth-child(8) .anim-author-delete {
            animation-delay: 2.45s;
        }
        tbody tr:nth-child(n+9) .anim-author-edit,
        tbody tr:nth-child(n+9) .anim-author-delete {
            animation-delay: 2.8s;
        }

        .author-action-btn:hover .anim-author-edit,
        .author-action-btn:hover .anim-author-delete {
            animation-duration: 0.9s;
        }

        @media (prefers-reduced-motion: reduce) {
            .anim-author-edit,
            .anim-author-delete {
                animation: none;
            }
        }
    </style>

    <div class="py-6 sm:py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if ($successMessage)
                <div class="flex items-center gap-3 p-4 rounded-2xl bg-emerald-50/90 border border-emerald-200 text-emerald-800 text-xs sm:text-sm shadow-xs">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 font-bold">✓</span>
                    <span>{{ $successMessage }}</span>
                </div>
            @endif

            <div class="bg-white shadow-xs rounded-2xl border border-slate-200/80 overflow-hidden">
                <div class="h-1 w-full bg-gradient-to-r from-indigo-500/80 via-sky-400/80 to-emerald-400/80"></div>

                <div class="p-4 sm:p-6 space-y-4">
                    <form id="form-search-author" method="GET" action="{{ route('authors.index') }}" class="flex flex-col sm:flex-row gap-2">
                        <x-text-input
                            id="input-search-author"
                            type="text"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Cari nama atau email penulis..."
                            class="w-full sm:w-80 rounded-xl"
                            autocomplete="off"
                        />
                        <x-secondary-button id="btn-search-author" type="submit" class="rounded-xl justify-center shrink-0">Cari</x-secondary-button>
                    </form>

                    <div id="table-wrapper-author" class="space-y-4">
                        <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                                    <tr>
                                        <th class="px-4 py-3 text-left w-14">#</th>
                                        <th class="px-4 py-3 text-left">Nama Penulis</th>
                                        <th class="px-4 py-3 text-left">Email</th>
                                        <th class="px-4 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-author" class="divide-y divide-gray-200 bg-white">
                                    @if ($authors->isNotEmpty())
                                        @foreach ($authors as $index =>$author)
                                            <tr class="hover:bg-slate-50/70 transition-colors">
                                                <td class="px-4 py-3 text-gray-500 whitespace-nowrap">{{ $authors->firstItem() +$index }}</td>
                                                <td class="px-4 py-3 font-medium text-slate-900">{{ $author->nama_penulis }}</td>
                                                <td class="px-4 py-3 text-slate-600">{{ $author->email ?? '-' }}</td>
                                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                                    <div class="inline-flex items-center justify-end gap-1.5">
                                                        <button
                                                            type="button"
                                                            title="Edit"
                                                            aria-label="Edit"
                                                            class="author-action-btn btn-open-edit-author inline-flex items-center justify-center rounded-lg bg-indigo-50 border border-indigo-200/80 p-2 text-indigo-700 hover:bg-indigo-100 active:scale-95 transition cursor-pointer"
                                                            data-id="{{ $author->id }}"
                                                            data-action="{{ route('authors.update', $author) }}"
                                                            data-nama="{{ $author->nama_penulis }}"
                                                            data-email="{{ $author->email }}"
                                                        >
                                                            <svg class="anim-author-edit h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                                            </svg>
                                                        </button>

                                                        <form method="POST"
                                                              action="{{ route('authors.destroy', $author) }}"
                                                              class="inline form-delete-author"
                                                              data-author-name="{{ $author->nama_penulis }}">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit"
                                                                    title="Hapus"
                                                                    aria-label="Hapus"
                                                                    class="author-action-btn inline-flex items-center justify-center rounded-lg bg-rose-50 border border-rose-200/80 p-2 text-rose-700 hover:bg-rose-100 active:scale-95 transition cursor-pointer">
                                                                <svg class="anim-author-delete h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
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
                                            <td colspan="4" class="px-4 py-6 text-center text-gray-500">
                                                Belum ada data penulis.
                                            </td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>

                        <div id="pagination-author">
                            @if ($authors->hasPages())
                                <div class="pt-2">
                                    {{ $authors->links() }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Penulis -->
    <div
        id="modal-create-author"
        style="display: {{ $initCreateOpen ? 'flex' : 'none' }}; position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.72);"
        class="items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-create-author-title"
    >
        <div class="w-full max-w-lg my-auto rounded-2xl bg-white text-slate-900 shadow-2xl border border-slate-200/90 overflow-hidden max-h-[90vh] flex flex-col">
            <div class="h-1.5 w-full bg-gradient-to-r from-indigo-600 via-blue-500 to-sky-400 shrink-0"></div>

            <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-3.5 bg-slate-50/50 shrink-0">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-200/80">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-create-author-title" class="text-base font-bold text-slate-900">
                            Tambah Penulis Baru
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Field bertanda <span class="text-rose-600 font-semibold">*</span> wajib diisi.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    id="btn-close-create-author-x"
                    aria-label="Tutup pop-up"
                    class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form id="form-create-author" method="POST" action="{{ route('authors.store') }}" class="p-5 sm:p-6 space-y-4 overflow-y-auto" novalidate>
                @csrf
                <input type="hidden" name="_modal_type" value="create">

                <div>
                    <label for="create-nama-penulis" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Nama Penulis <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="create-nama-penulis"
                        type="text"
                        name="nama_penulis"
                        value="{{ $modalType === 'create' ? old('nama_penulis') : '' }}"
                        placeholder="Nama penulis baru..."
                        class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-xs text-sm"
                    />
                    <p
                        id="create-nama-penulis-error"
                        class="{{ ($initCreateOpen &&$errors->has('nama_penulis')) ? '' : 'hidden' }} mt-1.5 text-xs font-medium text-rose-600"
                    >
                        {{ ($initCreateOpen && $errors->has('nama_penulis')) ?$errors->first('nama_penulis') : 'Nama penulis wajib diisi.' }}
                    </p>
                </div>

                <div>
                    <label for="create-email-penulis" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Email Penulis (Unique) <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="create-email-penulis"
                        type="email"
                        name="email"
                        value="{{ $modalType === 'create' ? old('email') : '' }}"
                        placeholder="penulis@email.com"
                        class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-xs text-sm"
                    />
                    <p
                        id="create-email-penulis-error"
                        class="{{ ($initCreateOpen &&$errors->has('email')) ? '' : 'hidden' }} mt-1.5 text-xs font-medium text-rose-600"
                    >
                        {{ ($initCreateOpen && $errors->has('email')) ?$errors->first('email') : 'Email penulis wajib diisi.' }}
                    </p>
                </div>

                <div class="pt-3 border-t border-slate-100 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2">
                    <button
                        type="button"
                        id="btn-close-create-author-cancel"
                        class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-xl transition cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm shadow-indigo-600/20 hover:bg-indigo-700 transition cursor-pointer"
                    >
                        Simpan Penulis
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Penulis -->
    <div
        id="modal-edit-author"
        style="display: {{ $initEditOpen ? 'flex' : 'none' }}; position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.72);"
        class="items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-edit-author-title"
    >
        <div class="w-full max-w-lg my-auto rounded-2xl bg-white text-slate-900 shadow-2xl border border-slate-200/90 overflow-hidden max-h-[90vh] flex flex-col">
            <div class="h-1.5 w-full bg-gradient-to-r from-indigo-600 via-blue-500 to-sky-400 shrink-0"></div>

            <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-3.5 bg-slate-50/50 shrink-0">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-200/80">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-edit-author-title" class="text-base font-bold text-slate-900">
                            Edit Data Penulis
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Field bertanda <span class="text-rose-600 font-semibold">*</span> wajib diisi.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    id="btn-close-edit-author-x"
                    aria-label="Tutup pop-up"
                    class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form id="form-edit-author" method="POST" action="{{ $initEditAction }}" class="p-5 sm:p-6 space-y-4 overflow-y-auto" novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal_type" value="edit">
                <input type="hidden" id="edit-author-id" name="_edit_id" value="{{ $initEditId }}">
                <input type="hidden" id="edit-author-action" name="_edit_action" value="{{ $initEditAction }}">

                <div>
                    <label for="edit-nama-penulis" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Nama Penulis <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="edit-nama-penulis"
                        type="text"
                        name="nama_penulis"
                        value="{{ $initEditNama }}"
                        class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-xs text-sm"
                    />
                    <p
                        id="edit-nama-penulis-error"
                        class="{{ ($initEditOpen &&$errors->has('nama_penulis')) ? '' : 'hidden' }} mt-1.5 text-xs font-medium text-rose-600"
                    >
                        {{ ($initEditOpen && $errors->has('nama_penulis')) ?$errors->first('nama_penulis') : 'Nama penulis wajib diisi.' }}
                    </p>
                </div>

                <div>
                    <label for="edit-email-penulis" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Email Penulis (Unique) <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="edit-email-penulis"
                        type="email"
                        name="email"
                        value="{{ $initEditEmail }}"
                        class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-xs text-sm"
                    />
                    <p
                        id="edit-email-penulis-error"
                        class="{{ ($initEditOpen &&$errors->has('email')) ? '' : 'hidden' }} mt-1.5 text-xs font-medium text-rose-600"
                    >
                        {{ ($initEditOpen && $errors->has('email')) ?$errors->first('email') : 'Email penulis wajib diisi.' }}
                    </p>
                </div>

                <div class="pt-3 border-t border-slate-100 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2">
                    <button
                        type="button"
                        id="btn-close-edit-author-cancel"
                        class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-xl transition cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm shadow-indigo-600/20 hover:bg-indigo-700 transition cursor-pointer"
                    >
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            if (window.__authorPageInitialized) return;
            window.__authorPageInitialized = true;

            function confirmFormSubmit(form, options) {
                if (typeof Swal === 'undefined') {
                    if (confirm(options.fallbackText)) form.submit();
                    return;
                }

                Swal.fire({
                    title: options.title,
                    text: options.text,
                    icon: options.icon || 'question',
                    showCancelButton: true,
                    confirmButtonColor: options.confirmColor || '#4f46e5',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: options.confirmText || 'Ya, Lanjutkan',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            }

            function initAuthorPage() {
                const createModal = document.getElementById('modal-create-author');
                const editModal = document.getElementById('modal-edit-author');
                if (!createModal && !editModal) return;

                const createNamaInput = document.getElementById('create-nama-penulis');
                const createNamaError = document.getElementById('create-nama-penulis-error');
                const createEmailInput = document.getElementById('create-email-penulis');
                const createEmailError = document.getElementById('create-email-penulis-error');
                const createForm = document.getElementById('form-create-author');

                const editForm = document.getElementById('form-edit-author');
                const editIdInput = document.getElementById('edit-author-id');
                const editActionInput = document.getElementById('edit-author-action');
                const editNamaInput = document.getElementById('edit-nama-penulis');
                const editNamaError = document.getElementById('edit-nama-penulis-error');
                const editEmailInput = document.getElementById('edit-email-penulis');
                const editEmailError = document.getElementById('edit-email-penulis-error');

                const searchForm = document.getElementById('form-search-author');
                const searchInput = document.getElementById('input-search-author');

                function setFieldState(inputEl, errorEl, message) {
                    if (!inputEl || !errorEl) return;
                    if (message) {
                        errorEl.textContent = message;
                        errorEl.classList.remove('hidden');
                        inputEl.classList.remove('border-gray-300');
                        inputEl.classList.add('border-rose-500', 'focus:border-rose-500', 'focus:ring-rose-500');
                    } else {
                        errorEl.classList.add('hidden');
                        inputEl.classList.remove('border-rose-500', 'focus:border-rose-500', 'focus:ring-rose-500');
                        inputEl.classList.add('border-gray-300', 'focus:border-indigo-500', 'focus:ring-indigo-500');
                    }
                }

                function validateAuthorForm(namaEl, namaErr, emailEl, emailErr) {
                    let firstInvalid = null;
                    const namaVal = namaEl ? namaEl.value.trim() : '';
                    const emailVal = emailEl ? emailEl.value.trim() : '';
                    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

                    if (namaVal === '') {
                        setFieldState(namaEl, namaErr, 'Nama penulis wajib diisi.');
                        if (!firstInvalid) firstInvalid = namaEl;
                    } else {
                        setFieldState(namaEl, namaErr, '');
                    }

                    if (emailVal === '') {
                        setFieldState(emailEl, emailErr, 'Email penulis wajib diisi.');
                        if (!firstInvalid) firstInvalid = emailEl;
                    } else if (!emailRegex.test(emailVal)) {
                        setFieldState(emailEl, emailErr, 'Format email penulis tidak valid.');
                        if (!firstInvalid) firstInvalid = emailEl;
                    } else {
                        setFieldState(emailEl, emailErr, '');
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
                createEmailInput?.addEventListener('input', () => {
                    if (createEmailInput.value.trim() !== '') setFieldState(createEmailInput, createEmailError, '');
                });
                editNamaInput?.addEventListener('input', () => {
                    if (editNamaInput.value.trim() !== '') setFieldState(editNamaInput, editNamaError, '');
                });
                editEmailInput?.addEventListener('input', () => {
                    if (editEmailInput.value.trim() !== '') setFieldState(editEmailInput, editEmailError, '');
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
                    const email = btn.dataset.email || '';

                    if (editForm && action) editForm.action = action;
                    if (editIdInput) editIdInput.value = id;
                    if (editActionInput) editActionInput.value = action;
                    if (editNamaInput) editNamaInput.value = nama;
                    if (editEmailInput) editEmailInput.value = email;

                    setFieldState(editNamaInput, editNamaError, '');
                    setFieldState(editEmailInput, editEmailError, '');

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
                    document.querySelectorAll('.btn-open-edit-author').forEach((btn) => {
                        if (btn.dataset.bound) return;
                        btn.dataset.bound = '1';
                        btn.addEventListener('click', () => openEditModal(btn));
                    });

                    document.querySelectorAll('.form-delete-author').forEach((form) => {
                        if (form.dataset.bound) return;
                        form.dataset.bound = '1';
                        form.addEventListener('submit', function (e) {
                            e.preventDefault();
                            const authorName = form.dataset.authorName || 'penulis ini';
                            confirmFormSubmit(form, {
                                title: `Hapus ${authorName}?`,
                                text: 'Data penulis ini akan dihapus.',
                                icon: 'warning',
                                confirmColor: '#e11d48',
                                confirmText: 'Ya, Hapus!',
                                fallbackText: `Hapus ${authorName}?`
                            });
                        });
                    });
                }

                async function performLiveSearch() {
                    if (!searchForm || !searchInput) return;

                    if (window.__authorSearchController) {
                        window.__authorSearchController.abort();
                    }
                    window.__authorSearchController = new AbortController();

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
                            signal: window.__authorSearchController.signal
                        });
                        if (!response.ok) return;

                        const html = await response.text();
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const newTbody = doc.getElementById('tbody-author');
                        const currentTbody = document.getElementById('tbody-author');
                        const newPagination = doc.getElementById('pagination-author');
                        const currentPagination = document.getElementById('pagination-author');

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
                        clearTimeout(window.__authorSearchTimer);
                        performLiveSearch();
                    });
                }

                if (searchInput && !searchInput.dataset.searchBound) {
                    searchInput.dataset.searchBound = '1';
                    searchInput.addEventListener('input', function () {
                        clearTimeout(window.__authorSearchTimer);
                        window.__authorSearchTimer = setTimeout(() => {
                            performLiveSearch();
                        }, 250);
                    });
                }

                const openCreateBtn = document.getElementById('btn-open-create-author');
                if (openCreateBtn && !openCreateBtn.dataset.bound) {
                    openCreateBtn.dataset.bound = '1';
                    openCreateBtn.addEventListener('click', openCreateModal);
                }

                ['btn-close-create-author-x', 'btn-close-create-author-cancel'].forEach((id) => {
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
                        if (!validateAuthorForm(createNamaInput, createNamaError, createEmailInput, createEmailError)) {
                            return;
                        }
                        confirmFormSubmit(createForm, {
                            title: 'Simpan data penulis?',
                            text: 'Pastikan nama dan email penulis sudah benar.',
                            icon: 'question',
                            confirmColor: '#4f46e5',
                            confirmText: 'Ya, Simpan',
                            fallbackText: 'Simpan data penulis ini?'
                        });
                    });
                }

                ['btn-close-edit-author-x', 'btn-close-edit-author-cancel'].forEach((id) => {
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
                        if (!validateAuthorForm(editNamaInput, editNamaError, editEmailInput, editEmailError)) {
                            return;
                        }
                        confirmFormSubmit(editForm, {
                            title: 'Simpan perubahan penulis?',
                            text: 'Perubahan data penulis akan disimpan.',
                            icon: 'question',
                            confirmColor: '#4f46e5',
                            confirmText: 'Ya, Simpan',
                            fallbackText: 'Simpan perubahan penulis ini?'
                        });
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
                        confirmButtonColor: '#4f46e5',
                        confirmButtonText: 'OK'
                    });
                }
            }

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    const createModal = document.getElementById('modal-create-author');
                    const editModal = document.getElementById('modal-edit-author');
                    if (createModal) createModal.style.display = 'none';
                    if (editModal) editModal.style.display = 'none';
                    document.documentElement.style.overflow = '';
                    document.body.style.overflow = '';
                }
            });

            document.addEventListener('DOMContentLoaded', initAuthorPage);
        })();
    </script>
</x-app-layout>