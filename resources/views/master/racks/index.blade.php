<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-neutral-950 tracking-tight leading-tight">
            Master Rak Buku
        </h2>
    </x-slot>

    <x-slot name="headerActions">
        <button
            type="button"
            id="btn-open-create-rack"
            class="inline-flex items-center gap-2 rounded-full bg-neutral-950 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-neutral-800 active:scale-[0.99] transition cursor-pointer"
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

        $existingRackCodeList = isset($existingRackCodes)
            ? collect($existingRackCodes)
            : (isset($existingCodes) ? collect($existingCodes) : \App\Models\Rack::pluck('kode_rak'));

        $normalizedExistingRackCodes = $existingRackCodeList
            ->map(fn ($code) => strtoupper(trim((string) $code)))
            ->filter()
            ->unique()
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

        @keyframes penSoftRack {
            0%, 100% {
                transform: translate(0, 0) rotate(0deg);
            }
            50% {
                transform: translate(0.75px, -0.75px) rotate(-3deg);
            }
        }

        @keyframes trashSoftRack {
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

        .anim-rack-edit {
            animation: penSoftRack 3.2s ease-in-out infinite;
            transform-origin: center;
        }

        .anim-rack-delete {
            animation: trashSoftRack 4.6s ease-in-out infinite;
            transform-origin: center;
        }

        tbody tr:nth-child(2) .anim-rack-edit,
        tbody tr:nth-child(2) .anim-rack-delete {
            animation-delay: 0.35s;
        }
        tbody tr:nth-child(3) .anim-rack-edit,
        tbody tr:nth-child(3) .anim-rack-delete {
            animation-delay: 0.7s;
        }
        tbody tr:nth-child(4) .anim-rack-edit,
        tbody tr:nth-child(4) .anim-rack-delete {
            animation-delay: 1.05s;
        }
        tbody tr:nth-child(5) .anim-rack-edit,
        tbody tr:nth-child(5) .anim-rack-delete {
            animation-delay: 1.4s;
        }
        tbody tr:nth-child(6) .anim-rack-edit,
        tbody tr:nth-child(6) .anim-rack-delete {
            animation-delay: 1.75s;
        }
        tbody tr:nth-child(7) .anim-rack-edit,
        tbody tr:nth-child(7) .anim-rack-delete {
            animation-delay: 2.1s;
        }
        tbody tr:nth-child(8) .anim-rack-edit,
        tbody tr:nth-child(8) .anim-rack-delete {
            animation-delay: 2.45s;
        }
        tbody tr:nth-child(n+9) .anim-rack-edit,
        tbody tr:nth-child(n+9) .anim-rack-delete {
            animation-delay: 2.8s;
        }

        .rack-action-btn:hover .anim-rack-edit,
        .rack-action-btn:hover .anim-rack-delete {
            animation-duration: 0.9s;
        }

        @media (prefers-reduced-motion: reduce) {
            .anim-rack-edit,
            .anim-rack-delete {
                animation: none;
            }
        }
    </style>

    <div class="py-6 sm:py-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if ($successMessage)
                <div class="master-glass-card flex items-center gap-3 p-4 rounded-2xl border-emerald-500/50 text-emerald-900 text-xs sm:text-sm">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 font-bold">✓</span>
                    <span>{{ $successMessage }}</span>
                </div>
            @endif

            <div class="master-glass-card rounded-2xl overflow-hidden text-neutral-950">
                <div class="p-4 sm:p-6 space-y-4">
                    <form id="form-search-rack" method="GET" action="{{ route('racks.index') }}" class="flex flex-col sm:flex-row gap-2">
                        <div class="relative w-full sm:w-80">
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-neutral-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.35-5.15a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                            </svg>
                            <input
                                id="input-search-rack"
                                type="text"
                                name="search"
                                value="{{ request('search') }}"
                                placeholder="Cari kode, nama, atau lokasi rak..."
                                class="master-glass-input w-full rounded-full py-2 pl-10 pr-4 text-sm placeholder:text-neutral-400 focus:outline-none transition"
                                autocomplete="off"
                            />
                        </div>
                        <button id="btn-search-rack" type="submit" class="rounded-full bg-neutral-950 px-5 py-2 text-xs font-semibold text-white hover:bg-neutral-800 transition justify-center shrink-0 cursor-pointer">
                            Cari
                        </button>
                    </form>

                    <div id="table-wrapper-rack" class="space-y-4">
                        <div class="overflow-x-auto rounded-xl border border-neutral-300/90 bg-white/75">
                            <table class="min-w-full divide-y divide-neutral-300 text-sm">
                                <thead class="bg-neutral-100/90 text-neutral-700 text-xs font-semibold">
                                    <tr>
                                        <th class="px-4 py-3 text-left w-14">#</th>
                                        <th class="px-4 py-3 text-left">Kode Rak</th>
                                        <th class="px-4 py-3 text-left">Nama Rak</th>
                                        <th class="px-4 py-3 text-left">Deskripsi Lokasi</th>
                                        <th class="px-4 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-rack" class="divide-y divide-neutral-200/90 bg-white/65">
                                    @if ($racks->count() > 0)
                                        @foreach ($racks as $index => $rack)
                                            <tr class="hover:bg-white/95 transition-colors align-top">
                                                <td class="px-4 py-3 font-mono text-xs text-neutral-500 whitespace-nowrap">{{ $racks->firstItem() + $index }}</td>
                                                <td class="px-4 py-3 font-mono text-xs font-bold text-neutral-900 whitespace-nowrap">{{ $rack->kode_rak }}</td>
                                                <td class="px-4 py-3 font-semibold text-neutral-950">{{ $rack->nama_rak }}</td>
                                                <td class="px-4 py-3 text-neutral-700 whitespace-normal break-words max-w-md leading-relaxed">{{ $rack->deskripsi_lokasi ?: '-' }}</td>
                                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                                    <div class="inline-flex items-center justify-end gap-1.5">
                                                        <button
                                                            type="button"
                                                            title="Edit"
                                                            aria-label="Edit"
                                                            class="rack-action-btn btn-open-edit-rack inline-flex items-center justify-center rounded-full bg-white border border-neutral-400 p-2 text-neutral-800 hover:bg-neutral-100 active:scale-95 transition cursor-pointer"
                                                            data-id="{{ $rack->id }}"
                                                            data-action="{{ route('racks.update', $rack) }}"
                                                            data-kode="{{ $rack->kode_rak }}"
                                                            data-kode-asli="{{ $rack->kode_rak }}"
                                                            data-nama="{{ $rack->nama_rak }}"
                                                            data-lokasi="{{ $rack->deskripsi_lokasi }}"
                                                        >
                                                            <svg class="anim-rack-edit h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                                            </svg>
                                                        </button>

                                                        <form method="POST"
                                                              action="{{ route('racks.destroy', $rack) }}"
                                                              class="inline form-delete-rack"
                                                              data-rack-name="{{ $rack->nama_rak }} ({{ $rack->kode_rak }})">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit"
                                                                    title="Hapus"
                                                                    aria-label="Hapus"
                                                                    class="rack-action-btn inline-flex items-center justify-center rounded-full bg-rose-50 border border-rose-300 p-2 text-rose-700 hover:bg-rose-100 active:scale-95 transition cursor-pointer">
                                                                <svg class="anim-rack-delete h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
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
                                            <td colspan="5" class="px-4 py-8 text-center text-neutral-500">
                                                Belum ada data rak buku.
                                            </td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>

                        <div id="pagination-rack">
                            @if ($racks->hasPages())
                                <div class="pt-2">
                                    {{ $racks->links() }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Rak -->
    <div
        id="modal-create-rack"
        style="display: {{ $initCreateOpen ? 'flex' : 'none' }}; position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.65);"
        class="items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-create-rack-title"
    >
        <div class="master-glass-card w-full max-w-xl my-auto rounded-2xl text-neutral-950 shadow-2xl overflow-hidden max-h-[90vh] flex flex-col">
            <div class="flex items-start justify-between gap-4 border-b border-neutral-300/90 px-6 py-3.5 bg-white/60 shrink-0">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-neutral-950 text-white">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-create-rack-title" class="text-base font-bold text-neutral-950">
                            Tambah Rak Buku Baru
                        </h3>
                        <p class="text-xs text-neutral-600 mt-0.5">
                            Kode rak dibuat otomatis (<span class="font-mono font-bold text-neutral-900">RAK-XXX-001</span>); field bertanda <span class="text-rose-600 font-bold">*</span> wajib diisi.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    id="btn-close-create-rack-x"
                    aria-label="Tutup pop-up"
                    class="rounded-full p-1.5 text-neutral-500 hover:bg-neutral-200/80 hover:text-neutral-900 transition cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form id="form-create-rack" method="POST" action="{{ route('racks.store') }}" class="p-5 sm:p-6 space-y-4 overflow-y-auto" novalidate>
                @csrf
                <input type="hidden" name="_modal_type" value="create">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="create-nama-rak" class="block text-xs font-semibold text-neutral-900 mb-1.5">
                            Nama Rak <span class="text-rose-600 font-bold">*</span>
                        </label>
                        <input
                            id="create-nama-rak"
                            type="text"
                            name="nama_rak"
                            value="{{ $modalType === 'create' ? old('nama_rak') : '' }}"
                            placeholder="Contoh: Buku Cerita"
                            class="master-glass-input w-full rounded-xl px-3.5 py-2 text-sm placeholder:text-neutral-400 focus:outline-none transition"
                        />
                        <p
                            id="create-nama-rak-error"
                            class="{{ ($initCreateOpen && $errors->has('nama_rak')) ? '' : 'hidden' }} mt-1.5 text-xs font-medium text-rose-600"
                        >
                            {{ ($initCreateOpen && $errors->has('nama_rak')) ? $errors->first('nama_rak') : 'Nama rak wajib diisi.' }}
                        </p>
                    </div>

                    <div>
                        <label for="create-kode-rak" class="block text-xs font-semibold text-neutral-900 mb-1.5">
                            Kode Rak (Otomatis) <span class="text-rose-600 font-bold">*</span>
                        </label>
                        <input
                            id="create-kode-rak"
                            type="text"
                            name="kode_rak"
                            value="{{ $modalType === 'create' ? old('kode_rak') : '' }}"
                            placeholder="Otomatis terisi saat nama rak diinput"
                            readonly
                            aria-readonly="true"
                            tabindex="-1"
                            class="w-full rounded-xl border-[1.5px] border-neutral-300 bg-neutral-100/90 px-3.5 py-2 text-neutral-700 text-sm font-mono cursor-not-allowed select-all focus:outline-none"
                        />
                        <p
                            id="create-kode-rak-error"
                            class="{{ ($initCreateOpen && $errors->has('kode_rak')) ? '' : 'hidden' }} mt-1.5 text-xs font-medium text-rose-600"
                        >
                            {{ ($initCreateOpen && $errors->has('kode_rak')) ? $errors->first('kode_rak') : 'Kode rak otomatis belum terbentuk, isi nama rak terlebih dahulu.' }}
                        </p>
                    </div>
                </div>

                <div>
                    <label for="create-deskripsi-lokasi" class="block text-xs font-semibold text-neutral-900 mb-1.5">
                        Deskripsi Lokasi (Opsional)
                    </label>
                    <textarea
                        id="create-deskripsi-lokasi"
                        name="deskripsi_lokasi"
                        rows="3"
                        placeholder="Deskripsi lokasi (opsional), misalnya gedung, lantai, area, atau catatan detail..."
                        class="master-glass-input w-full rounded-xl px-3.5 py-2 text-sm placeholder:text-neutral-400 leading-relaxed resize-y focus:outline-none transition"
                    >{{ $modalType === 'create' ? old('deskripsi_lokasi') : '' }}</textarea>
                    <p
                        id="create-deskripsi-lokasi-error"
                        class="{{ ($initCreateOpen && $errors->has('deskripsi_lokasi')) ? '' : 'hidden' }} mt-1.5 text-xs font-medium text-rose-600"
                    >
                        {{ ($initCreateOpen && $errors->has('deskripsi_lokasi')) ? $errors->first('deskripsi_lokasi') : '' }}
                    </p>
                </div>

                <div class="pt-3 border-t border-neutral-300/90 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2">
                    <button
                        type="button"
                        id="btn-close-create-rack-cancel"
                        class="px-4 py-2 text-xs font-semibold text-neutral-800 bg-white border border-neutral-400 hover:bg-neutral-100 rounded-full transition cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center gap-1.5 rounded-full bg-neutral-950 px-5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-neutral-800 transition cursor-pointer"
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
        style="display: {{ $initEditOpen ? 'flex' : 'none' }}; position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.65);"
        class="items-start sm:items-center justify-center p-4 sm:py-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-edit-rack-title"
    >
        <div class="master-glass-card w-full max-w-xl my-auto rounded-2xl text-neutral-950 shadow-2xl overflow-hidden max-h-[90vh] flex flex-col">
            <div class="flex items-start justify-between gap-4 border-b border-neutral-300/90 px-6 py-3.5 bg-white/60 shrink-0">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-neutral-950 text-white">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-edit-rack-title" class="text-base font-bold text-neutral-950">
                            Edit Data Rak Buku
                        </h3>
                        <p class="text-xs text-neutral-600 mt-0.5">
                            Kode rak otomatis diperbarui saat nama rak diubah (<span class="font-mono font-bold text-neutral-900">RAK-XXX-001</span>); field bertanda <span class="text-rose-600 font-bold">*</span> wajib diisi.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    id="btn-close-edit-rack-x"
                    aria-label="Tutup pop-up"
                    class="rounded-full p-1.5 text-neutral-500 hover:bg-neutral-200/80 hover:text-neutral-900 transition cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form id="form-edit-rack" method="POST" action="{{ $initEditAction }}" class="p-5 sm:p-6 space-y-4 overflow-y-auto" novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal_type" value="edit">
                <input type="hidden" id="edit-rack-id" name="_edit_id" value="{{ $initEditId }}">
                <input type="hidden" id="edit-rack-action" name="_edit_action" value="{{ $initEditAction }}">
                <input type="hidden" id="edit-original-nama" value="{{ $initEditNamaRak }}">
                <input type="hidden" id="edit-original-kode" value="{{ $initEditKodeRak }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="edit-nama-rak" class="block text-xs font-semibold text-neutral-900 mb-1.5">
                            Nama Rak <span class="text-rose-600 font-bold">*</span>
                        </label>
                        <input
                            id="edit-nama-rak"
                            type="text"
                            name="nama_rak"
                            value="{{ $initEditNamaRak }}"
                            class="master-glass-input w-full rounded-xl px-3.5 py-2 text-sm focus:outline-none transition"
                        />
                        <p
                            id="edit-nama-rak-error"
                            class="{{ ($initEditOpen && $errors->has('nama_rak')) ? '' : 'hidden' }} mt-1.5 text-xs font-medium text-rose-600"
                        >
                            {{ ($initEditOpen && $errors->has('nama_rak')) ? $errors->first('nama_rak') : 'Nama rak wajib diisi.' }}
                        </p>
                    </div>

                    <div>
                        <label for="edit-kode-rak" class="block text-xs font-semibold text-neutral-900 mb-1.5">
                            Kode Rak (Otomatis) <span class="text-rose-600 font-bold">*</span>
                        </label>
                        <input
                            id="edit-kode-rak"
                            type="text"
                            name="kode_rak"
                            value="{{ $initEditKodeRak }}"
                            placeholder="Otomatis terisi saat nama rak diinput"
                            readonly
                            aria-readonly="true"
                            tabindex="-1"
                            class="w-full rounded-xl border-[1.5px] border-neutral-300 bg-neutral-100/90 px-3.5 py-2 text-neutral-700 text-sm font-mono cursor-not-allowed select-all focus:outline-none"
                        />
                        <p
                            id="edit-kode-rak-error"
                            class="{{ ($initEditOpen && $errors->has('kode_rak')) ? '' : 'hidden' }} mt-1.5 text-xs font-medium text-rose-600"
                        >
                            {{ ($initEditOpen && $errors->has('kode_rak')) ? $errors->first('kode_rak') : 'Kode rak otomatis belum terbentuk.' }}
                        </p>
                    </div>
                </div>

                <div>
                    <label for="edit-deskripsi-lokasi" class="block text-xs font-semibold text-neutral-900 mb-1.5">
                        Deskripsi Lokasi (Opsional)
                    </label>
                    <textarea
                        id="edit-deskripsi-lokasi"
                        name="deskripsi_lokasi"
                        rows="3"
                        placeholder="Deskripsi lokasi (opsional), misalnya gedung, lantai, area, atau catatan detail..."
                        class="master-glass-input w-full rounded-xl px-3.5 py-2 text-sm placeholder:text-neutral-400 leading-relaxed resize-y focus:outline-none transition"
                    >{{ $initEditDeskripsiLokasi }}</textarea>
                    <p
                        id="edit-deskripsi-lokasi-error"
                        class="{{ ($initEditOpen && $errors->has('deskripsi_lokasi')) ? '' : 'hidden' }} mt-1.5 text-xs font-medium text-rose-600"
                    >
                        {{ ($initEditOpen && $errors->has('deskripsi_lokasi')) ? $errors->first('deskripsi_lokasi') : '' }}
                    </p>
                </div>

                <div class="pt-3 border-t border-neutral-300/90 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2">
                    <button
                        type="button"
                        id="btn-close-edit-rack-cancel"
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
            if (window.__rackPageInitialized) return;
            window.__rackPageInitialized = true;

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
                    confirmButtonColor: options.confirmColor || '#059669',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: options.confirmText || 'Ya, Lanjutkan',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            }

            function initRackPage() {
                const createModal = document.getElementById('modal-create-rack');
                const editModal = document.getElementById('modal-edit-rack');
                if (!createModal && !editModal) return;

                const createKodeInput = document.getElementById('create-kode-rak');
                const createKodeError = document.getElementById('create-kode-rak-error');
                const createNamaInput = document.getElementById('create-nama-rak');
                const createNamaError = document.getElementById('create-nama-rak-error');
                const createForm = document.getElementById('form-create-rack');

                const editForm = document.getElementById('form-edit-rack');
                const editIdInput = document.getElementById('edit-rack-id');
                const editActionInput = document.getElementById('edit-rack-action');
                const editOriginalNamaInput = document.getElementById('edit-original-nama');
                const editOriginalKodeInput = document.getElementById('edit-original-kode');
                const editKodeInput = document.getElementById('edit-kode-rak');
                const editKodeError = document.getElementById('edit-kode-rak-error');
                const editNamaInput = document.getElementById('edit-nama-rak');
                const editNamaError = document.getElementById('edit-nama-rak-error');
                const editLokasiInput = document.getElementById('edit-deskripsi-lokasi');

                const searchForm = document.getElementById('form-search-rack');
                const searchInput = document.getElementById('input-search-rack');
                const existingRackCodes = @json($normalizedExistingRackCodes);

                function extractThreeLetterInitial(namaRak) {
                    const words = String(namaRak || '')
                        .replace(/[^a-zA-Z\s]/g, ' ')
                        .trim()
                        .toUpperCase()
                        .split(/\s+/)
                        .filter(Boolean);

                    if (words.length === 0) return '';

                    if (words.length === 1) {
                        return words[0].slice(0, 3).padEnd(3, 'X');
                    }

                    if (words.length === 2) {
                        const w1 = words[0];
                        const w2 = words[1];
                        const c1 = w1.slice(0, 1);
                        const c2 = w2.slice(0, 1);
                        const c3 = w2.length >= 3
                            ? w2.slice(2, 3)
                            : (w2.length >= 2 ? w2.slice(1, 2) : w1.slice(1, 2));
                        return (c1 + c2 + c3).slice(0, 3).padEnd(3, 'X');
                    }

                    return words
                        .slice(0, 3)
                        .map((w) => w.slice(0, 1))
                        .join('')
                        .padEnd(3, 'X');
                }

                function getAllKnownRackCodes() {
                    const codes = new Set(existingRackCodes.map((c) => String(c).toUpperCase()));
                    document.querySelectorAll('#tbody-rack tr td:nth-child(2)').forEach((td) => {
                        const val = td.textContent.trim().toUpperCase();
                        if (val) codes.add(val);
                    });
                    return Array.from(codes);
                }

                function buildRackCode(namaRak, ignoreCode = '') {
                    const initials = extractThreeLetterInitial(namaRak);
                    if (!initials) return '';

                    const prefix = `RAK-${initials}-`;
                    const normalizedIgnore = String(ignoreCode || '').trim().toUpperCase();
                    const allCodes = getAllKnownRackCodes().filter((c) => c !== normalizedIgnore);
                    let maxNumber = 0;

                    allCodes.forEach((code) => {
                        const regex = new RegExp(`^RAK-${initials}-(\\d+)$`, 'i');
                        const match = code.match(regex);
                        if (match) {
                            const num = parseInt(match[1], 10);
                            if (!Number.isNaN(num) && num > maxNumber) {
                                maxNumber = num;
                            }
                        }
                    });

                    const nextNum = maxNumber + 1;
                    return `${prefix}${String(nextNum).padStart(3, '0')}`;
                }

                function generateRackCodeFromName() {
                    if (!createKodeInput || !createNamaInput) return;

                    const code = buildRackCode(createNamaInput.value);
                    createKodeInput.value = code;
                    if (code) {
                        setFieldState(createKodeInput, createKodeError, '', true);
                    }
                }

                function syncEditRackCodeFromName() {
                    if (!editKodeInput || !editNamaInput) return;

                    const currentNama = editNamaInput.value.trim().toLowerCase();
                    const originalNama = (editOriginalNamaInput?.value || '').trim().toLowerCase();
                    const originalKode = (editOriginalKodeInput?.value || '').trim();

                    if (currentNama === '') {
                        editKodeInput.value = '';
                        return;
                    }

                    if (originalNama !== '' && currentNama === originalNama && originalKode !== '') {
                        editKodeInput.value = originalKode;
                    } else {
                        editKodeInput.value = buildRackCode(editNamaInput.value, originalKode);
                    }

                    setFieldState(editKodeInput, editKodeError, '', true);
                }

                function setFieldState(inputEl, errorEl, message, isReadonlyField = false) {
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

                function validateRackForm(kodeEl, kodeErr, namaEl, namaErr, isAutoField = false) {
                    let firstInvalid = null;
                    const kodeVal = kodeEl ? kodeEl.value.trim() : '';
                    const namaVal = namaEl ? namaEl.value.trim() : '';

                    if (namaVal === '') {
                        setFieldState(namaEl, namaErr, 'Nama rak wajib diisi.');
                        if (!firstInvalid) firstInvalid = namaEl;
                    } else {
                        setFieldState(namaEl, namaErr, '');
                    }

                    if (kodeVal === '') {
                        setFieldState(
                            kodeEl,
                            kodeErr,
                            isAutoField ? 'Kode rak otomatis belum terbentuk.' : 'Kode rak wajib diisi.',
                            isAutoField
                        );
                        if (!firstInvalid) firstInvalid = namaEl || kodeEl;
                    } else {
                        setFieldState(kodeEl, kodeErr, '', isAutoField);
                    }

                    if (firstInvalid) {
                        firstInvalid.focus();
                        return false;
                    }
                    return true;
                }

                createNamaInput?.addEventListener('input', () => {
                    if (createNamaInput.value.trim() !== '') {
                        setFieldState(createNamaInput, createNamaError, '');
                    }
                    generateRackCodeFromName();
                });

                editNamaInput?.addEventListener('input', () => {
                    if (editNamaInput.value.trim() !== '') {
                        setFieldState(editNamaInput, editNamaError, '');
                    }
                    syncEditRackCodeFromName();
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
                    generateRackCodeFromName();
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
                    const kode = btn.dataset.kode || '';
                    const originalKode = btn.dataset.kodeAsli || kode;
                    const nama = btn.dataset.nama || '';
                    const lokasi = btn.dataset.lokasi || '';

                    if (editForm && action) editForm.action = action;
                    if (editIdInput) editIdInput.value = id;
                    if (editActionInput) editActionInput.value = action;
                    if (editOriginalNamaInput) editOriginalNamaInput.value = nama;
                    if (editOriginalKodeInput) editOriginalKodeInput.value = originalKode;
                    if (editKodeInput) editKodeInput.value = kode;
                    if (editNamaInput) editNamaInput.value = nama;
                    if (editLokasiInput) editLokasiInput.value = lokasi;

                    setFieldState(editKodeInput, editKodeError, '', true);
                    setFieldState(editNamaInput, editNamaError, '');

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
                    document.querySelectorAll('.btn-open-edit-rack').forEach((btn) => {
                        if (btn.dataset.bound) return;
                        btn.dataset.bound = '1';
                        btn.addEventListener('click', () => openEditModal(btn));
                    });

                    document.querySelectorAll('.form-delete-rack').forEach((form) => {
                        if (form.dataset.bound) return;
                        form.dataset.bound = '1';
                        form.addEventListener('submit', function (e) {
                            e.preventDefault();
                            const rackName = form.dataset.rackName || 'rak ini';
                            confirmFormSubmit(form, {
                                title: `Hapus ${rackName}?`,
                                text: 'Data rak buku ini akan dihapus.',
                                icon: 'warning',
                                confirmColor: '#e11d48',
                                confirmText: 'Ya, Hapus!',
                                fallbackText: `Hapus ${rackName}?`
                            });
                        });
                    });
                }

                async function performLiveSearch() {
                    if (!searchForm || !searchInput) return;

                    if (window.__rackSearchController) {
                        window.__rackSearchController.abort();
                    }
                    window.__rackSearchController = new AbortController();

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
                            signal: window.__rackSearchController.signal
                        });
                        if (!response.ok) return;

                        const html = await response.text();
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const newTbody = doc.getElementById('tbody-rack');
                        const currentTbody = document.getElementById('tbody-rack');
                        const newPagination = doc.getElementById('pagination-rack');
                        const currentPagination = document.getElementById('pagination-rack');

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
                        clearTimeout(window.__rackSearchTimer);
                        performLiveSearch();
                    });
                }

                if (searchInput && !searchInput.dataset.searchBound) {
                    searchInput.dataset.searchBound = '1';
                    searchInput.addEventListener('input', function () {
                        clearTimeout(window.__rackSearchTimer);
                        window.__rackSearchTimer = setTimeout(() => {
                            performLiveSearch();
                        }, 250);
                    });
                }

                const openCreateBtn = document.getElementById('btn-open-create-rack');
                if (openCreateBtn && !openCreateBtn.dataset.bound) {
                    openCreateBtn.dataset.bound = '1';
                    openCreateBtn.addEventListener('click', openCreateModal);
                }

                ['btn-close-create-rack-x', 'btn-close-create-rack-cancel'].forEach((id) => {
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
                        generateRackCodeFromName();
                        if (!validateRackForm(createKodeInput, createKodeError, createNamaInput, createNamaError, true)) {
                            return;
                        }
                        confirmFormSubmit(createForm, {
                            title: 'Simpan data rak?',
                            text: 'Pastikan kode dan nama rak sudah benar.',
                            icon: 'question',
                            confirmColor: '#059669',
                            confirmText: 'Ya, Simpan',
                            fallbackText: 'Simpan data rak ini?'
                        });
                    });
                }

                ['btn-close-edit-rack-x', 'btn-close-edit-rack-cancel'].forEach((id) => {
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
                        syncEditRackCodeFromName();
                        if (!validateRackForm(editKodeInput, editKodeError, editNamaInput, editNamaError, true)) {
                            return;
                        }
                        confirmFormSubmit(editForm, {
                            title: 'Simpan perubahan rak?',
                            text: 'Perubahan data rak buku akan disimpan.',
                            icon: 'question',
                            confirmColor: '#059669',
                            confirmText: 'Ya, Simpan',
                            fallbackText: 'Simpan perubahan rak ini?'
                        });
                    });
                }

                bindRowActions();
                syncBodyScroll();
                generateRackCodeFromName();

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
                    const createModal = document.getElementById('modal-create-rack');
                    const editModal = document.getElementById('modal-edit-rack');
                    if (createModal) createModal.style.display = 'none';
                    if (editModal) editModal.style.display = 'none';
                    document.documentElement.style.overflow = '';
                    document.body.style.overflow = '';
                }
            });

            document.addEventListener('DOMContentLoaded', initRackPage);
        })();
    </script>
</x-app-layout>