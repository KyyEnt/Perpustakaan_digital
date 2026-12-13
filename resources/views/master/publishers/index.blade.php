<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Master Penerbit
        </h2>
    </x-slot>

    <x-slot name="headerActions">
        <button
            type="button"
            id="btn-open-create-publisher"
            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-semibold uppercase tracking-wider text-white shadow-xs shadow-indigo-600/20 hover:bg-indigo-700 active:scale-[0.99] transition cursor-pointer"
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
        $successMessage = session('success');
    @endphp

    <style>
        .swal2-container {
            z-index: 100000 !important;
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

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if ($successMessage)
                <div class="flex items-center gap-3 p-4 rounded-2xl bg-emerald-50/90 border border-emerald-200 text-emerald-800 text-xs sm:text-sm shadow-xs">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 font-bold">✓</span>
                    <span>{{ $successMessage }}</span>
                </div>
            @endif

            <div class="bg-white shadow-xs sm:rounded-2xl border border-slate-200/80 overflow-hidden">
                <div class="h-1 w-full bg-gradient-to-r from-indigo-500/80 via-sky-400/80 to-emerald-400/80"></div>

                <div class="p-6 space-y-4">
                    <form id="form-search-publisher" method="GET" action="{{ route('publishers.index') }}" class="flex gap-2">
                        <x-text-input
                            id="input-search-publisher"
                            type="text"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Cari nama penerbit..."
                            class="w-full sm:w-72 rounded-xl"
                            autocomplete="off"
                        />
                        <x-secondary-button id="btn-search-publisher" type="submit" class="rounded-xl">Cari</x-secondary-button>
                    </form>

                    <div id="table-wrapper-publisher" class="space-y-4">
                        <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                                    <tr>
                                        <th class="px-4 py-3 text-left w-16">#</th>
                                        <th class="px-4 py-3 text-left">Nama Penerbit</th>
                                        <th class="px-4 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-publisher" class="divide-y divide-gray-200 bg-white">
                                    @if ($publishers->count() > 0)
                                        @foreach ($publishers as $index => $publisher)
                                            <tr class="hover:bg-slate-50/70 transition-colors">
                                                <td class="px-4 py-3 text-gray-500">{{ $publishers->firstItem() + $index }}</td>
                                                <td class="px-4 py-3 font-medium text-slate-900">{{ $publisher->nama_penerbit }}</td>
                                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                                    <div class="inline-flex items-center justify-end gap-1.5">
                                                        <button
                                                            type="button"
                                                            title="Edit"
                                                            aria-label="Edit"
                                                            class="publisher-action-btn btn-open-edit-publisher inline-flex items-center justify-center rounded-lg bg-indigo-50 border border-indigo-200/80 p-2 text-indigo-700 hover:bg-indigo-100 active:scale-95 transition cursor-pointer"
                                                            data-id="{{ $publisher->id }}"
                                                            data-action="{{ route('publishers.update', $publisher) }}"
                                                            data-nama="{{ $publisher->nama_penerbit }}"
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
                                                                    class="publisher-action-btn inline-flex items-center justify-center rounded-lg bg-rose-50 border border-rose-200/80 p-2 text-rose-700 hover:bg-rose-100 active:scale-95 transition cursor-pointer">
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
                                            <td colspan="3" class="px-4 py-6 text-center text-gray-500">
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
        style="display: {{ $initCreateOpen ? 'flex' : 'none' }}; position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.72);"
        class="items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-create-publisher-title"
    >
        <div class="w-full max-w-lg my-auto rounded-2xl bg-white text-slate-900 shadow-2xl border border-slate-200/90 overflow-hidden">
            <div class="h-1.5 w-full bg-gradient-to-r from-indigo-600 via-blue-500 to-sky-400"></div>

            <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-3.5 bg-slate-50/50">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-200/80">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-create-publisher-title" class="text-base font-bold text-slate-900">
                            Tambah Penerbit Baru
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Masukkan nama penerbit untuk ditambahkan ke data master.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    id="btn-close-create-publisher-x"
                    aria-label="Tutup pop-up"
                    class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form id="form-create-publisher" method="POST" action="{{ route('publishers.store') }}" class="p-5 sm:p-6 space-y-4">
                @csrf
                <input type="hidden" name="_modal_type" value="create">

                @if ($initCreateOpen)
                    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div>
                    <label for="create-nama-penerbit" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Nama Penerbit
                    </label>
                    <input
                        id="create-nama-penerbit"
                        type="text"
                        name="nama_penerbit"
                        value="{{ $modalType === 'create' ? old('nama_penerbit') : '' }}"
                        placeholder="Nama penerbit baru..."
                        class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-xs text-sm"
                        required
                    />
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button
                        type="button"
                        id="btn-close-create-publisher-cancel"
                        class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-xl transition cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm shadow-indigo-600/20 hover:bg-indigo-700 transition cursor-pointer"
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
        style="display: {{ $initEditOpen ? 'flex' : 'none' }}; position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.72);"
        class="items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-edit-publisher-title"
    >
        <div class="w-full max-w-lg my-auto rounded-2xl bg-white text-slate-900 shadow-2xl border border-slate-200/90 overflow-hidden">
            <div class="h-1.5 w-full bg-gradient-to-r from-indigo-600 via-blue-500 to-sky-400"></div>

            <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-3.5 bg-slate-50/50">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-200/80">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-edit-publisher-title" class="text-base font-bold text-slate-900">
                            Edit Data Penerbit
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Perbarui nama penerbit lalu simpan perubahan.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    id="btn-close-edit-publisher-x"
                    aria-label="Tutup pop-up"
                    class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form id="form-edit-publisher" method="POST" action="{{ $initEditAction }}" class="p-5 sm:p-6 space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal_type" value="edit">
                <input type="hidden" id="edit-publisher-id" name="_edit_id" value="{{ $initEditId }}">
                <input type="hidden" id="edit-publisher-action" name="_edit_action" value="{{ $initEditAction }}">

                @if ($initEditOpen)
                    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div>
                    <label for="edit-nama-penerbit" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Nama Penerbit
                    </label>
                    <input
                        id="edit-nama-penerbit"
                        type="text"
                        name="nama_penerbit"
                        value="{{ $initEditNama }}"
                        class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-xs text-sm"
                        required
                    />
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button
                        type="button"
                        id="btn-close-edit-publisher-cancel"
                        class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-xl transition cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm shadow-indigo-600/20 hover:bg-indigo-700 transition cursor-pointer"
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

            function cleanupBeforeCache() {
                clearTimeout(window.__publisherSearchTimer);
                if (window.__publisherSearchController) {
                    window.__publisherSearchController.abort();
                }
                const createModal = document.getElementById('modal-create-publisher');
                const editModal = document.getElementById('modal-edit-publisher');
                if (createModal) createModal.style.display = 'none';
                if (editModal) editModal.style.display = 'none';
                document.documentElement.style.overflow = '';
                document.body.style.overflow = '';

                if (typeof Swal !== 'undefined' && Swal.isVisible()) {
                    Swal.close();
                }
            }

            function initPublisherPage() {
                const createModal = document.getElementById('modal-create-publisher');
                const editModal = document.getElementById('modal-edit-publisher');
                if (!createModal && !editModal) return;

                const createInput = document.getElementById('create-nama-penerbit');
                const createForm = document.getElementById('form-create-publisher');
                const editForm = document.getElementById('form-edit-publisher');
                const editIdInput = document.getElementById('edit-publisher-id');
                const editActionInput = document.getElementById('edit-publisher-action');
                const editNamaInput = document.getElementById('edit-nama-penerbit');
                const searchForm = document.getElementById('form-search-publisher');
                const searchInput = document.getElementById('input-search-publisher');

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
                    if (createInput) setTimeout(() => createInput.focus(), 50);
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

                    if (editForm && action) editForm.action = action;
                    if (editIdInput) editIdInput.value = id;
                    if (editActionInput) editActionInput.value = action;
                    if (editNamaInput) editNamaInput.value = nama;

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
                        confirmFormSubmit(createForm, {
                            title: 'Simpan data penerbit?',
                            text: 'Pastikan nama penerbit sudah benar.',
                            icon: 'question',
                            confirmColor: '#4f46e5',
                            confirmText: 'Ya, Simpan',
                            fallbackText: 'Simpan data penerbit ini?'
                        });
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
                        confirmFormSubmit(editForm, {
                            title: 'Simpan perubahan penerbit?',
                            text: 'Perubahan nama penerbit akan disimpan.',
                            icon: 'question',
                            confirmColor: '#4f46e5',
                            confirmText: 'Ya, Simpan',
                            fallbackText: 'Simpan perubahan penerbit ini?'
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
                    const createModal = document.getElementById('modal-create-publisher');
                    const editModal = document.getElementById('modal-edit-publisher');
                    if (createModal) createModal.style.display = 'none';
                    if (editModal) editModal.style.display = 'none';
                    document.documentElement.style.overflow = '';
                    document.body.style.overflow = '';
                }
            });

            document.addEventListener('turbo:load', initPublisherPage);
            document.addEventListener('DOMContentLoaded', initPublisherPage);
            document.addEventListener('turbo:before-cache', cleanupBeforeCache);
        })();
    </script>
</x-app-layout>