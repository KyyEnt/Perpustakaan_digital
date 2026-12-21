<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-neutral-950 tracking-tight leading-tight">Peminjaman Buku</h2>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('loans.index') }}" class="rounded-full bg-neutral-950 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-neutral-800 transition">Peminjaman</a>
                <a href="{{ route('returns.index') }}" class="loan-glass-pill rounded-full px-4 py-2 text-xs font-semibold text-neutral-800 transition hover:bg-white">Pengembalian</a>
                <a href="{{ route('fines.index') }}" class="loan-glass-pill rounded-full px-4 py-2 text-xs font-semibold text-neutral-800 transition hover:bg-white">Denda</a>
            </div>
        </div>
    </x-slot>

    @php
        $copiesPickerData = $availableCopies->map(function ($c) {
            return [
                'id' => (string) $c->id,
                'barcode' => (string) $c->kode_barcode,
                'title' => (string) ($c->book?->judul ?? 'Tanpa Judul'),
                'rack' => (string) ($c->rack?->kode_rak ?? '-'),
            ];
        })->values();
        $oldCopyIds = collect(old('copy_ids', []))->map(fn ($v) => (string) $v)->values();
        $oldDueDates = collect(old('item_due_dates', []))->toArray();
    @endphp

    <style>
        .swal2-container {
            z-index: 100000 !important;
        }

        .loan-glass-card {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.86), rgba(255, 255, 255, 0.68));
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1.5px solid rgba(115, 115, 115, 0.45);
            box-shadow:
                0 12px 28px -14px rgba(15, 23, 42, 0.16),
                inset 0 1px 0 0 rgba(255, 255, 255, 0.95);
        }

        .loan-glass-subcard {
            background: rgba(255, 255, 255, 0.65);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1.5px solid rgba(115, 115, 115, 0.35);
        }

        .loan-glass-input {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1.5px solid rgba(82, 82, 82, 0.45);
            color: #0a0a0a;
        }

        .loan-glass-input:focus {
            background: rgba(255, 255, 255, 1);
            border-color: #0a0a0a;
            --tw-ring-color: rgba(10, 10, 10, 0.18);
        }

        .loan-glass-pill {
            background: rgba(255, 255, 255, 0.82);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1px solid rgba(82, 82, 82, 0.35);
        }

        @keyframes penSoftLoan {
            0%, 100% {
                transform: translate(0, 0) rotate(0deg);
            }
            50% {
                transform: translate(0.75px, -0.75px) rotate(-3deg);
            }
        }

        @keyframes trashSoftLoan {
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

        .anim-loan-edit {
            animation: penSoftLoan 3.2s ease-in-out infinite;
            transform-origin: center;
        }

        .anim-loan-delete {
            animation: trashSoftLoan 4.6s ease-in-out infinite;
            transform-origin: center;
        }

        article:nth-child(2) .anim-loan-edit,
        article:nth-child(2) .anim-loan-delete {
            animation-delay: 0.35s;
        }
        article:nth-child(3) .anim-loan-edit,
        article:nth-child(3) .anim-loan-delete {
            animation-delay: 0.7s;
        }
        article:nth-child(4) .anim-loan-edit,
        article:nth-child(4) .anim-loan-delete {
            animation-delay: 1.05s;
        }
        article:nth-child(5) .anim-loan-edit,
        article:nth-child(5) .anim-loan-delete {
            animation-delay: 1.4s;
        }
        article:nth-child(6) .anim-loan-edit,
        article:nth-child(6) .anim-loan-delete {
            animation-delay: 1.75s;
        }
        article:nth-child(7) .anim-loan-edit,
        article:nth-child(7) .anim-loan-delete {
            animation-delay: 2.1s;
        }
        article:nth-child(8) .anim-loan-edit,
        article:nth-child(8) .anim-loan-delete {
            animation-delay: 2.45s;
        }
        article:nth-child(n+9) .anim-loan-edit,
        article:nth-child(n+9) .anim-loan-delete {
            animation-delay: 2.8s;
        }

        .loan-action-btn:hover .anim-loan-edit,
        .loan-action-btn:hover .anim-loan-delete {
            animation-duration: 0.9s;
        }

        @media (prefers-reduced-motion: reduce) {
            .anim-loan-edit,
            .anim-loan-delete {
                animation: none;
            }
        }
    </style>

    <div class="max-w-7xl mx-auto space-y-6 pb-6">
        @if (session('success'))
            <div class="loan-glass-card rounded-2xl border-emerald-500/50 p-4 text-sm text-emerald-900">
                <p class="font-bold">Transaksi berhasil diproses</p>
                <p class="mt-1 text-emerald-800">{{ session('success') }}</p>
            </div>
        @endif

        @if ($errors->any())
            <div class="loan-glass-card rounded-2xl border-rose-500/50 p-4">
                <p class="text-sm font-bold text-rose-900">Terjadi kesalahan</p>
                <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-rose-800">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Form Buat Peminjaman Baru -->
        <section
            class="loan-glass-card rounded-2xl p-5 sm:p-6 text-neutral-950"
            x-data="{
                copies: @js($copiesPickerData),
                selectedIds: @js($oldCopyIds),
                customDueMode: {{ $hasItemDueDate ? 'true' : 'false' }},
                itemDueDates: @js($oldDueDates),
                search: '',
                loanDate: @js(old('tgl_pinjam', date('Y-m-d'))),
                dueDate: @js(old('tgl_jatuh_tempo', date('Y-m-d', strtotime('+7 days')))),
                syncDueDate() {
                    if (!this.loanDate) return;
                    const d = new Date(this.loanDate + 'T00:00:00');
                    if (!isNaN(d.getTime())) {
                        d.setDate(d.getDate() + 7);
                        this.dueDate = d.toISOString().slice(0, 10);
                    }
                },
                get filteredCopies() {
                    const q = this.search.trim().toLowerCase();
                    return this.copies.filter((item) => {
                        if (this.selectedIds.includes(item.id)) return false;
                        if (!q) return true;
                        return item.barcode.toLowerCase().includes(q)
                            || item.title.toLowerCase().includes(q)
                            || item.rack.toLowerCase().includes(q);
                    });
                },
                get selectedCopies() {
                    return this.selectedIds
                        .map((id) => this.copies.find((c) => c.id === id))
                        .filter(Boolean);
                },
                addCopy(id) {
                    if (!this.selectedIds.includes(id)) {
                        this.selectedIds.push(id);
                        if (!this.itemDueDates[id]) {
                            this.itemDueDates[id] = this.dueDate;
                        }
                    }
                },
                removeCopy(id) {
                    this.selectedIds = this.selectedIds.filter((item) => item !== id);
                    delete this.itemDueDates[id];
                },
                async submitCreate(event) {
                    if (this.selectedIds.length === 0) {
                        if (window.Swal) {
                            await Swal.fire({
                                icon: 'error',
                                title: 'Eksemplar belum dipilih',
                                text: 'Pilih minimal satu eksemplar buku sebelum menyimpan peminjaman.',
                                confirmButtonColor: '#e11d48',
                                customClass: {
                                    popup: 'rounded-2xl',
                                    confirmButton: 'rounded-xl px-4 py-2 text-xs font-semibold',
                                },
                            });
                        }
                        return;
                    }

                    if (!window.Swal) {
                        event.target.submit();
                        return;
                    }

                    const res = await Swal.fire({
                        icon: 'question',
                        title: 'Simpan Peminjaman?',
                        html: `Buat transaksi peminjaman dengan <strong>${this.selectedIds.length} eksemplar</strong> buku?`,
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Simpan',
                        cancelButtonText: 'Batal',
                        confirmButtonColor: '#0a0a0a',
                        cancelButtonColor: '#525252',
                        reverseButtons: true,
                        customClass: {
                            popup: 'rounded-2xl',
                            confirmButton: 'rounded-xl px-4 py-2 text-xs font-semibold',
                            cancelButton: 'rounded-xl px-4 py-2 text-xs font-semibold',
                        },
                    });

                    if (res.isConfirmed) {
                        event.target.submit();
                    }
                }
            }"
        >
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-neutral-300/90 pb-4">
                <div>
                    <h3 class="text-base font-bold text-neutral-950">Buat Transaksi Peminjaman</h3>
                    <p class="mt-0.5 text-xs sm:text-sm text-neutral-600">Pilih anggota, tanggal, dan eksemplar buku yang dipinjam. Tanda <span class="font-bold text-rose-600">*</span> wajib diisi.</p>
                </div>
                <span
                    class="rounded-full bg-neutral-950 px-3.5 py-1.5 text-xs font-semibold text-white"
                    x-text="`${selectedIds.length} eksemplar dipilih`"
                ></span>
            </div>

            <form method="POST" action="{{ route('loans.store') }}" @submit.prevent="submitCreate($event)" class="mt-5 space-y-5">
                @csrf

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label for="id_member" class="block text-xs font-semibold text-neutral-900">
                            Anggota <span class="text-rose-600 font-bold">*</span>
                        </label>
                        <select
                            id="id_member"
                            name="id_member"
                            required
                            class="loan-glass-input mt-1.5 block w-full rounded-xl py-2.5 text-sm font-medium focus:outline-none transition"
                        >
                            <option value="">-- Pilih Anggota --</option>
                            @foreach ($members as $member)
                                <option value="{{ $member->id }}" @selected(old('id_member') == $member->id)>
                                    {{ $member->no_kartu_member }} — {{ $member->user?->nama ?? 'Anggota' }} (Sisa: {{ $member->sisa_kuota }}/{{ $member->limit_pinjam_buku }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="tgl_pinjam" class="block text-xs font-semibold text-neutral-900">
                            Tanggal Pinjam <span class="text-rose-600 font-bold">*</span>
                        </label>
                        <input
                            id="tgl_pinjam"
                            name="tgl_pinjam"
                            type="date"
                            x-model="loanDate"
                            @change="syncDueDate()"
                            class="loan-glass-input mt-1.5 block w-full rounded-xl py-2.5 text-sm font-mono font-medium focus:outline-none transition"
                            required
                        />
                    </div>

                    <div>
                        <label for="tgl_jatuh_tempo" class="block text-xs font-semibold text-neutral-900">
                            Jatuh Tempo Default <span class="text-rose-600 font-bold">*</span>
                        </label>
                        <input
                            id="tgl_jatuh_tempo"
                            name="tgl_jatuh_tempo"
                            type="date"
                            x-model="dueDate"
                            class="loan-glass-input mt-1.5 block w-full rounded-xl py-2.5 text-sm font-mono font-medium focus:outline-none transition"
                            required
                        />
                    </div>
                </div>

                <template x-for="id in selectedIds" :key="id">
                    <input type="hidden" name="copy_ids[]" :value="id">
                </template>

                <div class="loan-glass-subcard grid grid-cols-1 gap-4 rounded-2xl p-4 lg:grid-cols-12">
                    <div class="space-y-2.5 lg:col-span-6">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-neutral-900">
                                Eksemplar Tersedia <span class="text-rose-600 font-bold">*</span>
                            </span>
                            <span class="rounded-full bg-white/90 px-2.5 py-0.5 font-mono text-xs font-semibold text-neutral-800 border border-neutral-300" x-text="`${filteredCopies.length} tersedia`"></span>
                        </div>

                        <div class="relative">
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-neutral-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.35-5.15a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                            </svg>
                            <input
                                type="text"
                                x-model="search"
                                placeholder="Cari judul buku, barcode, atau rak..."
                                class="loan-glass-input w-full rounded-full py-2 pl-10 pr-4 text-sm placeholder:text-neutral-400 focus:outline-none transition"
                            >
                        </div>

                        <div class="max-h-60 divide-y divide-neutral-200/80 overflow-y-auto rounded-xl border border-neutral-300/90 bg-white/85">
                            <template x-for="copy in filteredCopies" :key="copy.id">
                                <div class="flex items-center justify-between gap-3 px-3.5 py-2.5 transition hover:bg-neutral-100/80">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-neutral-950" x-text="copy.title"></p>
                                        <p class="mt-0.5 text-xs text-neutral-600">
                                            Barcode: <span class="font-mono font-bold text-neutral-900" x-text="copy.barcode"></span>
                                            <span class="mx-1.5 text-neutral-400">·</span>
                                            Rak: <span class="font-semibold text-neutral-900" x-text="copy.rack"></span>
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        @click="addCopy(copy.id)"
                                        class="shrink-0 rounded-full bg-neutral-950 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-neutral-800 cursor-pointer"
                                    >
                                        + Pilih
                                    </button>
                                </div>
                            </template>

                            <div x-show="filteredCopies.length === 0" class="px-4 py-8 text-center text-xs text-neutral-500">
                                Tidak ada eksemplar tersedia yang cocok.
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col justify-between rounded-xl border border-neutral-300/90 bg-white/85 p-3.5 lg:col-span-6">
                        <div class="space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-neutral-200/80 pb-2.5">
                                <span class="text-xs font-semibold text-neutral-950">Daftar Buku Dipinjam</span>
                                <div class="flex items-center gap-3">
                                    @if ($hasItemDueDate)
                                        <label class="inline-flex items-center gap-1.5 text-xs font-medium text-neutral-700 cursor-pointer">
                                            <input type="checkbox" x-model="customDueMode" class="rounded border-neutral-400 text-neutral-950 focus:ring-neutral-900">
                                            <span>Jatuh tempo beda tiap buku</span>
                                        </label>
                                    @endif
                                    <button
                                        type="button"
                                        x-show="selectedIds.length > 0"
                                        @click="selectedIds = []"
                                        class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer"
                                    >
                                        Kosongkan
                                    </button>
                                </div>
                            </div>

                            <div class="max-h-56 space-y-2 overflow-y-auto pr-0.5">
                                <template x-for="item in selectedCopies" :key="item.id">
                                    <div class="flex flex-col justify-between gap-2 rounded-xl border border-neutral-300/80 bg-white px-3 py-2.5 sm:flex-row sm:items-center">
                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-bold text-neutral-950" x-text="item.title"></p>
                                            <p class="mt-0.5 font-mono text-[11px] text-neutral-600" x-text="item.barcode"></p>
                                        </div>
                                        <div class="flex shrink-0 items-center gap-2">
                                            @if ($hasItemDueDate)
                                                <input
                                                    type="date"
                                                    x-show="customDueMode"
                                                    :name="`item_due_dates[${item.id}]`"
                                                    x-model="itemDueDates[item.id]"
                                                    class="loan-glass-input rounded-lg py-1 px-2 text-xs font-mono focus:outline-none"
                                                >
                                            @endif
                                            <button
                                                type="button"
                                                @click="removeCopy(item.id)"
                                                class="rounded-full bg-rose-50 border border-rose-200 px-2.5 py-1 text-xs font-semibold text-rose-700 transition hover:bg-rose-600 hover:text-white cursor-pointer"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                    </div>
                                </template>

                                <div x-show="selectedIds.length === 0" class="py-10 text-center text-xs text-neutral-500">
                                    Belum ada buku dipilih. Klik <strong class="text-neutral-900">+ Pilih</strong> di panel kiri.
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 flex items-center justify-between border-t border-neutral-200/80 pt-2.5 text-xs text-neutral-600">
                            <span>Total eksemplar:</span>
                            <strong class="font-mono font-bold text-neutral-950" x-text="`${selectedIds.length} buku`"></strong>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button
                        type="submit"
                        class="rounded-full bg-neutral-950 px-6 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-neutral-800 cursor-pointer"
                    >
                        Simpan Transaksi Peminjaman
                    </button>
                </div>
            </form>
        </section>

        <!-- Daftar & Kelola Transaksi Peminjaman (Edit & Hapus) -->
        <section class="loan-glass-card overflow-hidden rounded-2xl text-neutral-950">
            <div class="flex flex-col justify-between gap-4 border-b border-neutral-300/90 p-5 sm:flex-row sm:items-center sm:p-6 bg-white/50">
                <div>
                    <h3 class="text-base sm:text-lg font-bold text-neutral-950">Daftar Transaksi Peminjaman</h3>
                    <p class="mt-0.5 text-xs sm:text-sm text-neutral-600">
                        Menampilkan <span class="font-mono font-semibold text-neutral-900">{{ $loans->firstItem() ?? 0 }}–{{ $loans->lastItem() ?? 0 }}</span> dari <span class="font-mono font-semibold text-neutral-900">{{ $loans->total() }}</span> transaksi.
                    </p>
                </div>

                <form method="GET" action="{{ route('loans.index') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-neutral-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.35-5.15a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                        </svg>
                        <input
                            type="text"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Cari kode, anggota, atau judul..."
                            class="loan-glass-input w-full rounded-full py-2 pl-10 pr-4 text-sm placeholder:text-neutral-400 focus:outline-none transition sm:w-64"
                        />
                    </div>
                    <select
                        name="status"
                        class="loan-glass-input rounded-full px-4 py-2 text-sm font-medium focus:outline-none transition cursor-pointer"
                    >
                        <option value="">Semua Status</option>
                        <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                        <option value="selesai" @selected(request('status') === 'selesai')>Selesai</option>
                    </select>
                    <button
                        type="submit"
                        class="rounded-full bg-neutral-950 px-5 py-2 text-xs font-semibold text-white transition hover:bg-neutral-800 cursor-pointer"
                    >
                        Filter
                    </button>
                </form>
            </div>

            <div class="space-y-3 p-4 sm:p-6">
                @forelse ($loans as $loan)
                    @php
                        $hasReturned = $loan->details->where('status', 'dikembalikan')->isNotEmpty();
                        $canModify = $loan->status === 'aktif' && ! $hasReturned;
                        $currentCopyIds = $loan->details->pluck('id_eksemplar')->map(fn ($v) => (string) $v)->values();
                        $currentDueMap = $loan->details->mapWithKeys(function ($d) use ($loan, $hasItemDueDate) {
                            $val = ($hasItemDueDate && ! empty($d->tgl_jatuh_tempo))
                                ? \Carbon\Carbon::parse($d->tgl_jatuh_tempo)->format('Y-m-d')
                                : ($loan->tgl_jatuh_tempo?->format('Y-m-d') ?? date('Y-m-d'));
                            return [(string) $d->id_eksemplar => $val];
                        })->toArray();

                        $loanDetailCopies = $loan->details->map(function ($d) {
                            return [
                                'id' => (string) ($d->copy?->id ?? ''),
                                'barcode' => (string) ($d->copy?->kode_barcode ?? ''),
                                'title' => (string) ($d->copy?->book?->judul ?? 'Tanpa Judul'),
                                'rack' => (string) ($d->copy?->rack?->kode_rak ?? '-'),
                            ];
                        });

                        $loanAllCopies = $copiesPickerData
                            ->concat($loanDetailCopies)
                            ->filter(fn ($item) => $item['id'] !== '')
                            ->unique('id')
                            ->values();
                    @endphp

                    <article x-data="{ editing: false }" class="loan-glass-subcard rounded-2xl p-5 transition hover:bg-white/85">
                        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                            <div class="min-w-0 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-sm font-extrabold text-neutral-950">{{ $loan->kode_transaksi }}</span>
                                    <span class="rounded-full px-3 py-0.5 text-[11px] font-semibold border {{ $loan->status === 'aktif' ? 'bg-amber-50 text-amber-800 border-amber-300' : 'bg-emerald-50 text-emerald-800 border-emerald-300' }}">
                                        {{ $loan->status === 'aktif' ? 'Aktif' : 'Selesai' }}
                                    </span>
                                    <span class="text-xs font-bold text-neutral-900">
                                        {{ $loan->member?->user?->nama ?? '-' }}
                                        <span class="font-mono font-normal text-neutral-600">({{ $loan->member?->no_kartu_member ?? '-' }})</span>
                                    </span>
                                </div>

                                <p class="text-xs text-neutral-600">
                                    Pinjam <span class="font-mono font-semibold text-neutral-900">{{ $loan->tgl_pinjam?->format('d/m/Y') }}</span>
                                    <span class="mx-1.5 text-neutral-400">·</span>
                                    Jatuh tempo <span class="font-mono font-semibold text-neutral-900">{{ $loan->tgl_jatuh_tempo?->format('d/m/Y') }}</span>
                                    <span class="mx-1.5 text-neutral-400">·</span>
                                    <span class="font-mono font-semibold text-neutral-900">{{ $loan->details->count() }} buku</span>
                                </p>

                                <div class="flex flex-wrap gap-2 pt-1 text-xs text-neutral-800">
                                    @foreach ($loan->details as $d)
                                        @php
                                            $itemDue = ($hasItemDueDate && ! empty($d->tgl_jatuh_tempo))
                                                ? \Carbon\Carbon::parse($d->tgl_jatuh_tempo)->format('d/m/Y')
                                                : null;
                                        @endphp
                                        <div class="loan-glass-pill inline-flex items-center gap-1.5 rounded-full px-3 py-1">
                                            <span class="h-1.5 w-1.5 rounded-full {{ $d->status === 'dikembalikan' ? 'bg-emerald-600' : 'bg-neutral-950' }}"></span>
                                            <span class="font-semibold text-neutral-950">{{ $d->copy?->book?->judul ?? 'Buku' }}</span>
                                            <span class="font-mono text-[11px] text-neutral-500">{{ $d->copy?->kode_barcode }}</span>
                                            @if ($itemDue)
                                                <span class="font-mono text-[11px] text-neutral-600">(JT {{ $itemDue }})</span>
                                            @endif
                                            <span class="text-[11px] font-semibold {{ $d->status === 'dikembalikan' ? 'text-emerald-700' : 'text-neutral-900' }}">
                                                {{ $d->status === 'dikembalikan' ? 'Kembali' : 'Dipinjam' }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            @if ($canModify)
                                <div class="flex shrink-0 items-center gap-1.5">
                                    <button
                                        type="button"
                                        @click="editing = !editing"
                                        :title="editing ? 'Batal Edit' : 'Edit'"
                                        :aria-label="editing ? 'Batal Edit' : 'Edit'"
                                        class="loan-action-btn loan-glass-pill inline-flex items-center justify-center rounded-full p-2 text-neutral-800 transition hover:bg-neutral-950 hover:text-white active:scale-95 cursor-pointer"
                                    >
                                        <svg x-show="!editing" class="anim-loan-edit h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                        </svg>
                                        <svg x-show="editing" x-cloak class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('loans.destroy', $loan) }}"
                                        @submit.prevent="confirmDeleteLoan($event, '{{ $loan->kode_transaksi }}')"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            title="Hapus"
                                            aria-label="Hapus"
                                            class="loan-action-btn loan-glass-pill inline-flex items-center justify-center rounded-full p-2 text-rose-700 transition hover:bg-rose-600 hover:text-white active:scale-95 cursor-pointer"
                                        >
                                            <svg class="anim-loan-delete h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>

                        @if ($canModify)
                            <div
                                x-show="editing"
                                x-cloak
                                x-data="{
                                    editCopyIds: @js($currentCopyIds),
                                    editDueDates: @js($currentDueMap),
                                    editLoanDate: '{{ $loan->tgl_pinjam?->format('Y-m-d') }}',
                                    editDueDate: '{{ $loan->tgl_jatuh_tempo?->format('Y-m-d') }}',
                                    allCopies: @js($loanAllCopies)
                                }"
                                class="loan-glass-card mt-4 space-y-3.5 rounded-2xl p-4"
                            >
                                <p class="text-xs font-bold text-neutral-950">Ubah Transaksi {{ $loan->kode_transaksi }} • Tanda <span class="font-bold text-rose-600">*</span> wajib diisi</p>

                                <form method="POST" action="{{ route('loans.update', $loan) }}" class="space-y-3.5">
                                    @csrf
                                    @method('PATCH')

                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div>
                                            <label class="block text-xs font-semibold text-neutral-900">
                                                Tanggal Pinjam <span class="text-rose-600 font-bold">*</span>
                                            </label>
                                            <input
                                                type="date"
                                                name="tgl_pinjam"
                                                x-model="editLoanDate"
                                                required
                                                class="loan-glass-input mt-1 block w-full rounded-xl text-sm font-mono focus:outline-none transition"
                                            >
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-neutral-900">
                                                Jatuh Tempo Default <span class="text-rose-600 font-bold">*</span>
                                            </label>
                                            <input
                                                type="date"
                                                name="tgl_jatuh_tempo"
                                                x-model="editDueDate"
                                                required
                                                class="loan-glass-input mt-1 block w-full rounded-xl text-sm font-mono focus:outline-none transition"
                                            >
                                        </div>
                                    </div>

                                    <div class="space-y-1.5">
                                        <label class="block text-xs font-semibold text-neutral-900">
                                            Eksemplar Buku <span class="text-rose-600 font-bold">*</span>
                                        </label>
                                        <div class="grid max-h-44 grid-cols-1 gap-2 overflow-y-auto rounded-xl border border-neutral-300/90 bg-white/85 p-2.5 md:grid-cols-2">
                                            <template x-for="c in allCopies" :key="c.id">
                                                <label class="flex items-center justify-between gap-2 rounded-xl border border-neutral-200/80 bg-white px-2.5 py-2 text-xs cursor-pointer">
                                                    <span class="flex min-w-0 items-center gap-2">
                                                        <input
                                                            type="checkbox"
                                                            name="copy_ids[]"
                                                            :value="c.id"
                                                            x-model="editCopyIds"
                                                            class="rounded border-neutral-400 text-neutral-950 focus:ring-neutral-900"
                                                        >
                                                        <span class="truncate font-semibold text-neutral-900" x-text="`${c.title} (${c.barcode})`"></span>
                                                    </span>
                                                    @if ($hasItemDueDate)
                                                        <input
                                                            type="date"
                                                            :name="`item_due_dates[${c.id}]`"
                                                            x-model="editDueDates[c.id]"
                                                            class="loan-glass-input rounded-lg py-0.5 px-1.5 text-[11px] font-mono focus:outline-none"
                                                        >
                                                    @endif
                                                </label>
                                            </template>
                                        </div>
                                    </div>

                                    <div class="flex justify-end gap-2">
                                        <button
                                            type="button"
                                            @click="editing = false"
                                            class="rounded-full border border-neutral-400 bg-white px-4 py-2 text-xs font-semibold text-neutral-800 transition hover:bg-neutral-100 cursor-pointer"
                                        >
                                            Batal
                                        </button>
                                        <button
                                            type="submit"
                                            class="rounded-full bg-neutral-950 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-neutral-800 cursor-pointer"
                                        >
                                            Simpan
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @endif
                    </article>
                @empty
                    <div class="loan-glass-subcard rounded-2xl border-dashed px-5 py-14 text-center text-sm text-neutral-500">
                        Belum ada transaksi peminjaman.
                    </div>
                @endforelse
            </div>

            @if ($loans->hasPages())
                <div class="border-t border-neutral-300/90 bg-white/50 px-5 py-4 sm:px-6">
                    {{ $loans->links() }}
                </div>
            @endif
        </section>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        async function confirmDeleteLoan(event, code) {
            if (!window.Swal) {
                if (confirm(`Hapus transaksi ${code} dan kembalikan stok eksemplar?`)) {
                    event.target.submit();
                }
                return;
            }

            const result = await Swal.fire({
                icon: 'warning',
                title: 'Hapus Transaksi?',
                html: `Hapus transaksi <strong>${code}</strong> dan kembalikan stok eksemplar?`,
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#525252',
                reverseButtons: true,
                customClass: {
                    popup: 'rounded-2xl',
                    confirmButton: 'rounded-xl px-4 py-2 text-xs font-semibold',
                    cancelButton: 'rounded-xl px-4 py-2 text-xs font-semibold',
                },
            });

            if (result.isConfirmed) {
                event.target.submit();
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            if (!window.Swal) return;

            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: @json(session('success')),
                    confirmButtonColor: '#059669',
                    customClass: {
                        popup: 'rounded-2xl',
                        confirmButton: 'rounded-xl px-4 py-2 text-xs font-semibold',
                    },
                });
            @endif

            @if ($errors->any())
                Swal.fire({
                    icon: 'error',
                    title: 'Terjadi kesalahan',
                    html: `{!! collect($errors->all())->map(fn ($e) => '<p class="py-0.5 text-left text-xs">• ' . e($e) . '</p>')->implode('') !!}`,
                    confirmButtonColor: '#e11d48',
                    customClass: {
                        popup: 'rounded-2xl',
                        confirmButton: 'rounded-xl px-4 py-2 text-xs font-semibold',
                    },
                });
            @endif
        });
    </script>
</x-app-layout>