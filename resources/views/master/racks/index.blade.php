<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Master Rak Buku
        </h2>
    </x-slot>

    <x-slot name="headerActions">
        <button
            type="button"
            id="btn-open-create-rack"
            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-semibold uppercase tracking-wider text-white shadow-xs shadow-indigo-600/20 hover:bg-indigo-700 active:scale-[0.99] transition cursor-pointer"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Tambah Rak</span>
        </button>
    </x-slot>

    @php
        $hasErrors = $errors->any();
        $modalType = old('_modal_type');
        $initCreateOpen = $hasErrors && $modalType === 'create';
        $initEditOpen = $hasErrors && $modalType === 'edit';
        $initEditId = old('_edit_id', '');
        $initEditAction = old('_edit_action', '');
        $initEditKodeRak = old('kode_rak', '');
        $initEditNamaRak = old('nama_rak', '');
        $initEditDeskripsiLokasi = old('deskripsi_lokasi', '');
        $successMessage = session('success');
    @endphp

    <style>
        .swal2-container {
            z-index: 100000 !important;
        }
    </style>

    <div class="py-8">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if ($successMessage)
                <div class="flex items-center gap-3 p-4 rounded-2xl bg-emerald-50/90 border border-emerald-200 text-emerald-800 text-xs sm:text-sm shadow-xs">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 font-bold">✓</span>
                    <span>{{ $successMessage }}</span>
                </div>
            @endif

            <!-- Pencarian & Tabel -->
            <div class="bg-white shadow-xs sm:rounded-2xl border border-slate-200/80 overflow-hidden">
                <div class="h-1 w-full bg-gradient-to-r from-indigo-500/80 via-sky-400/80 to-emerald-400/80"></div>

                <div class="p-6 space-y-4">
                    <form method="GET" action="{{ route('racks.index') }}" class="flex gap-2">
                        <x-text-input
                            type="text"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Cari kode, nama, atau lokasi rak..."
                            class="w-full sm:w-80 rounded-xl"
                        />
                        <x-secondary-button type="submit" class="rounded-xl">Cari</x-secondary-button>
                    </form>

                    <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                                <tr>
                                    <th class="px-4 py-3 text-left w-14">#</th>
                                    <th class="px-4 py-3 text-left">Kode Rak</th>
                                    <th class="px-4 py-3 text-left">Nama Rak</th>
                                    <th class="px-4 py-3 text-left">Deskripsi Lokasi</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @if ($racks->count() > 0)
                                    @foreach ($racks as $index => $rack)
                                        <tr class="hover:bg-slate-50/70 transition-colors align-top">
                                            <td class="px-4 py-3 text-gray-500">{{ $racks->firstItem() + $index }}</td>
                                            <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-800 whitespace-nowrap">{{ $rack->kode_rak }}</td>
                                            <td class="px-4 py-3 font-medium text-slate-900">{{ $rack->nama_rak }}</td>
                                            <td class="px-4 py-3 text-slate-600 whitespace-normal break-words max-w-md leading-relaxed">{{ $rack->deskripsi_lokasi ?: '-' }}</td>
                                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                                <button
                                                    type="button"
                                                    class="btn-open-edit-rack inline-flex items-center rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 transition cursor-pointer"
                                                    data-id="{{ $rack->id }}"
                                                    data-action="{{ route('racks.update', $rack) }}"
                                                    data-kode="{{ $rack->kode_rak }}"
                                                    data-nama="{{ $rack->nama_rak }}"
                                                    data-lokasi="{{ $rack->deskripsi_lokasi }}"
                                                >
                                                    Edit
                                                </button>

                                                <form method="POST"
                                                      action="{{ route('racks.destroy', $rack) }}"
                                                      class="inline form-delete-rack"
                                                      data-rack-name="{{ $rack->nama_rak }} ({{ $rack->kode_rak }})">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="inline-flex items-center rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                                                        Hapus
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                                            Belum ada data rak buku.
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>

                    @if ($racks->hasPages())
                        <div class="pt-2">
                            {{ $racks->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Rak -->
    <div
        id="modal-create-rack"
        style="display: {{ $initCreateOpen ? 'flex' : 'none' }}; position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.72);"
        class="items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-create-rack-title"
    >
        <div class="w-full max-w-xl my-auto rounded-2xl bg-white text-slate-900 shadow-2xl border border-slate-200/90 overflow-hidden">
            <div class="h-1.5 w-full bg-gradient-to-r from-indigo-600 via-blue-500 to-sky-400"></div>

            <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-3.5 bg-slate-50/50">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-200/80">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-create-rack-title" class="text-base font-bold text-slate-900">
                            Tambah Rak Buku Baru
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Lengkapi kode, nama, dan lokasi rak penyimpanan buku.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    id="btn-close-create-rack-x"
                    aria-label="Tutup pop-up"
                    class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('racks.store') }}" class="p-5 sm:p-6 space-y-4">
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

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="create-kode-rak" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                            Kode Rak
                        </label>
                        <input
                            id="create-kode-rak"
                            type="text"
                            name="kode_rak"
                            value="{{ $modalType === 'create' ? old('kode_rak') : '' }}"
                            placeholder="Mis. RK-A1"
                            class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-xs text-sm"
                            required
                        />
                    </div>

                    <div>
                        <label for="create-nama-rak" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                            Nama Rak
                        </label>
                        <input
                            id="create-nama-rak"
                            type="text"
                            name="nama_rak"
                            value="{{ $modalType === 'create' ? old('nama_rak') : '' }}"
                            placeholder="Nama rak"
                            class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-xs text-sm"
                            required
                        />
                    </div>
                </div>

                <div>
                    <label for="create-deskripsi-lokasi" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Deskripsi Lokasi (Opsional)
                    </label>
                    <textarea
                        id="create-deskripsi-lokasi"
                        name="deskripsi_lokasi"
                        rows="3"
                        placeholder="Deskripsi lokasi (opsional), misalnya gedung, lantai, area, atau catatan detail..."
                        class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-xs text-sm leading-relaxed resize-y"
                    >{{ $modalType === 'create' ? old('deskripsi_lokasi') : '' }}</textarea>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button
                        type="button"
                        id="btn-close-create-rack-cancel"
                        class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-xl transition cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm shadow-indigo-600/20 hover:bg-indigo-700 transition cursor-pointer"
                    >
                        Simpan Rak
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Rak -->
    <div
        id="modal-edit-rack"
        style="display: {{ $initEditOpen ? 'flex' : 'none' }}; position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.72);"
        class="items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-edit-rack-title"
    >
        <div class="w-full max-w-xl my-auto rounded-2xl bg-white text-slate-900 shadow-2xl border border-slate-200/90 overflow-hidden">
            <div class="h-1.5 w-full bg-gradient-to-r from-indigo-600 via-blue-500 to-sky-400"></div>

            <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-3.5 bg-slate-50/50">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-200/80">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-edit-rack-title" class="text-base font-bold text-slate-900">
                            Edit Data Rak Buku
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Perbarui informasi rak buku lalu simpan perubahan.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    id="btn-close-edit-rack-x"
                    aria-label="Tutup pop-up"
                    class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form id="form-edit-rack" method="POST" action="{{ $initEditAction }}" class="p-5 sm:p-6 space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal_type" value="edit">
                <input type="hidden" id="edit-rack-id" name="_edit_id" value="{{ $initEditId }}">
                <input type="hidden" id="edit-rack-action" name="_edit_action" value="{{ $initEditAction }}">

                @if ($initEditOpen)
                    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="edit-kode-rak" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                            Kode Rak
                        </label>
                        <input
                            id="edit-kode-rak"
                            type="text"
                            name="kode_rak"
                            value="{{ $initEditKodeRak }}"
                            class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-xs text-sm"
                            required
                        />
                    </div>

                    <div>
                        <label for="edit-nama-rak" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                            Nama Rak
                        </label>
                        <input
                            id="edit-nama-rak"
                            type="text"
                            name="nama_rak"
                            value="{{ $initEditNamaRak }}"
                            class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-xs text-sm"
                            required
                        />
                    </div>
                </div>

                <div>
                    <label for="edit-deskripsi-lokasi" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Deskripsi Lokasi (Opsional)
                    </label>
                    <textarea
                        id="edit-deskripsi-lokasi"
                        name="deskripsi_lokasi"
                        rows="3"
                        placeholder="Deskripsi lokasi (opsional), misalnya gedung, lantai, area, atau catatan detail..."
                        class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-xs text-sm leading-relaxed resize-y"
                    >{{ $initEditDeskripsiLokasi }}</textarea>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button
                        type="button"
                        id="btn-close-edit-rack-cancel"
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
        document.addEventListener('DOMContentLoaded', () => {
            const createModal = document.getElementById('modal-create-rack');
            const editModal = document.getElementById('modal-edit-rack');
            const createKodeInput = document.getElementById('create-kode-rak');
            const editForm = document.getElementById('form-edit-rack');
            const editIdInput = document.getElementById('edit-rack-id');
            const editActionInput = document.getElementById('edit-rack-action');
            const editKodeInput = document.getElementById('edit-kode-rak');
            const editNamaInput = document.getElementById('edit-nama-rak');
            const editLokasiInput = document.getElementById('edit-deskripsi-lokasi');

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
                if (createKodeInput) setTimeout(() => createKodeInput.focus(), 50);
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
                const kode = btn.dataset.kode || '';
                const nama = btn.dataset.nama || '';
                const lokasi = btn.dataset.lokasi || '';

                if (editForm && action) editForm.action = action;
                if (editIdInput) editIdInput.value = id;
                if (editActionInput) editActionInput.value = action;
                if (editKodeInput) editKodeInput.value = kode;
                if (editNamaInput) editNamaInput.value = nama;
                if (editLokasiInput) editLokasiInput.value = lokasi;

                editModal.style.display = 'flex';
                syncBodyScroll();
                if (editKodeInput) setTimeout(() => editKodeInput.focus(), 50);
            }

            function closeEditModal() {
                if (!editModal) return;
                editModal.style.display = 'none';
                syncBodyScroll();
            }

            document.getElementById('btn-open-create-rack')?.addEventListener('click', openCreateModal);
            document.getElementById('btn-close-create-rack-x')?.addEventListener('click', closeCreateModal);
            document.getElementById('btn-close-create-rack-cancel')?.addEventListener('click', closeCreateModal);

            createModal?.addEventListener('click', (e) => {
                if (e.target === createModal) closeCreateModal();
            });

            document.querySelectorAll('.btn-open-edit-rack').forEach((btn) => {
                btn.addEventListener('click', () => openEditModal(btn));
            });

            document.getElementById('btn-close-edit-rack-x')?.addEventListener('click', closeEditModal);
            document.getElementById('btn-close-edit-rack-cancel')?.addEventListener('click', closeEditModal);

            editModal?.addEventListener('click', (e) => {
                if (e.target === editModal) closeEditModal();
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeCreateModal();
                    closeEditModal();
                }
            });

            syncBodyScroll();

            const flashSuccess = {!! json_encode($successMessage) !!};
            if (flashSuccess && typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Berhasil!',
                    text: flashSuccess,
                    icon: 'success',
                    confirmButtonColor: '#4f46e5',
                    confirmButtonText: 'OK'
                });
            }

            document.querySelectorAll('.form-delete-rack').forEach((form) => {
                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    const rackName = form.dataset.rackName || 'rak ini';

                    if (typeof Swal === 'undefined') {
                        if (confirm(`Hapus ${rackName}?`)) form.submit();
                        return;
                    }

                    Swal.fire({
                        title: `Hapus ${rackName}?`,
                        text: 'Data rak buku ini akan dihapus.',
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
        });
    </script>
</x-app-layout>