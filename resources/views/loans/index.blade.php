<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-lg font-bold text-slate-900">
                Peminjaman Buku
            </h2>
            <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                <a href="{{ route('loans.index') }}" class="rounded-lg bg-blue-600 px-3 py-1.5 text-white">
                    Peminjaman
                </a>
                <a href="{{ route('returns.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-slate-700 hover:bg-slate-50">
                    Pengembalian
                </a>
                <a href="{{ route('fines.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-slate-700 hover:bg-slate-50">
                    Denda
                </a>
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

    <div class="space-y-6">
        @if (session('success'))
            <div class="rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-900">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-900">
                <p class="font-bold mb-1">Periksa kembali input:</p>
                <ul class="list-disc list-inside space-y-0.5 text-xs sm:text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Form Buat Peminjaman Baru -->
        <div class="rounded-2xl border border-slate-300 bg-white p-5 sm:p-6 shadow-xs"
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
                 }
             }">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-slate-200">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Buat Transaksi Peminjaman</h3>
                    <p class="text-xs text-slate-600 mt-0.5">Pilih anggota, tanggal, dan eksemplar buku yang dipinjam.</p>
                </div>
                <span class="rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-bold text-blue-800"
                      x-text="`${selectedIds.length} eksemplar dipilih`"></span>
            </div>

            <form method="POST" action="{{ route('loans.store') }}" class="mt-5 space-y-5">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="id_member" class="block text-xs font-bold uppercase tracking-wide text-slate-700">Anggota</label>
                        <select id="id_member" name="id_member" required
                                class="mt-1.5 block w-full rounded-xl border-slate-300 bg-slate-50 text-sm font-medium text-slate-900 focus:border-blue-600 focus:bg-white focus:ring-blue-600">
                            <option value="">-- Pilih Anggota --</option>
                            @foreach ($members as $member)
                                <option value="{{ $member->id }}" @selected(old('id_member') == $member->id)>
                                    {{ $member->no_kartu_member }} — {{ $member->user?->nama ?? 'Anggota' }} (Sisa: {{ $member->sisa_kuota }}/{{ $member->limit_pinjam_buku }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="tgl_pinjam" class="block text-xs font-bold uppercase tracking-wide text-slate-700">Tanggal Pinjam</label>
                        <input id="tgl_pinjam" name="tgl_pinjam" type="date"
                               x-model="loanDate"
                               @change="syncDueDate()"
                               class="mt-1.5 block w-full rounded-xl border-slate-300 bg-slate-50 text-sm font-medium text-slate-900 focus:border-blue-600 focus:bg-white focus:ring-blue-600" required />
                    </div>

                    <div>
                        <label for="tgl_jatuh_tempo" class="block text-xs font-bold uppercase tracking-wide text-slate-700">Jatuh Tempo Default</label>
                        <input id="tgl_jatuh_tempo" name="tgl_jatuh_tempo" type="date"
                               x-model="dueDate"
                               class="mt-1.5 block w-full rounded-xl border-slate-300 bg-slate-50 text-sm font-medium text-slate-900 focus:border-blue-600 focus:bg-white focus:ring-blue-600" required />
                    </div>
                </div>

                <template x-for="id in selectedIds" :key="id">
                    <input type="hidden" name="copy_ids[]" :value="id">
                </template>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <div class="lg:col-span-6 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-700">Eksemplar Tersedia</span>
                            <span class="text-xs font-semibold text-slate-600" x-text="`${filteredCopies.length} tersedia`"></span>
                        </div>

                        <input type="text" x-model="search"
                               placeholder="Cari judul buku, barcode, atau rak..."
                               class="w-full rounded-xl border-slate-300 bg-white text-xs sm:text-sm text-slate-900 focus:border-blue-600 focus:ring-blue-600">

                        <div class="max-h-60 overflow-y-auto rounded-xl border border-slate-200 bg-white divide-y divide-slate-100">
                            <template x-for="copy in filteredCopies" :key="copy.id">
                                <div class="flex items-center justify-between gap-3 px-3.5 py-2.5 hover:bg-blue-50/60 transition">
                                    <div class="min-w-0">
                                        <p class="text-xs sm:text-sm font-bold text-slate-900 truncate" x-text="copy.title"></p>
                                        <p class="text-[11px] text-slate-600">
                                            Barcode: <span class="font-mono font-bold text-slate-800" x-text="copy.barcode"></span>
                                            • Rak: <span class="font-semibold text-slate-800" x-text="copy.rack"></span>
                                        </p>
                                    </div>
                                    <button type="button" @click="addCopy(copy.id)"
                                            class="shrink-0 rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-blue-700 transition cursor-pointer">
                                        + Pilih
                                    </button>
                                </div>
                            </template>

                            <div x-show="filteredCopies.length === 0" class="px-4 py-8 text-center text-xs text-slate-500">
                                Tidak ada eksemplar tersedia yang cocok.
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-6 flex flex-col justify-between rounded-xl border border-slate-300 bg-white p-3.5">
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-blue-800">Daftar Buku Dipinjam</span>
                                <div class="flex items-center gap-3">
                                    @if ($hasItemDueDate)
                                        <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-700 cursor-pointer">
                                            <input type="checkbox" x-model="customDueMode" class="rounded border-slate-300 text-blue-600 focus:ring-blue-600">
                                            <span>Jatuh tempo beda tiap buku</span>
                                        </label>
                                    @endif
                                    <button type="button" x-show="selectedIds.length > 0" @click="selectedIds = []"
                                            class="text-xs font-bold text-rose-600 hover:underline cursor-pointer">
                                        Kosongkan
                                    </button>
                                </div>
                            </div>

                            <div class="max-h-56 overflow-y-auto space-y-2 pr-0.5">
                                <template x-for="item in selectedCopies" :key="item.id">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-slate-900 truncate" x-text="item.title"></p>
                                            <p class="text-[11px] font-mono text-slate-600" x-text="item.barcode"></p>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            @if ($hasItemDueDate)
                                                <input type="date"
                                                       x-show="customDueMode"
                                                       :name="`item_due_dates[${item.id}]`"
                                                       x-model="itemDueDates[item.id]"
                                                       class="rounded-lg border-slate-300 bg-white py-1 px-2 text-xs text-slate-900 focus:border-blue-600 focus:ring-blue-600">
                                            @endif
                                            <button type="button" @click="removeCopy(item.id)"
                                                    class="rounded-lg bg-rose-50 border border-rose-200 px-2.5 py-1 text-xs font-bold text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                                                Hapus
                                            </button>
                                        </div>
                                    </div>
                                </template>

                                <div x-show="selectedIds.length === 0" class="py-10 text-center text-xs text-slate-500">
                                    Belum ada buku dipilih. Klik <strong class="text-slate-800">+ Pilih</strong> di panel kiri.
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 pt-2.5 border-t border-slate-200 flex items-center justify-between text-xs text-slate-600">
                            <span>Total eksemplar:</span>
                            <strong class="text-slate-900" x-text="`${selectedIds.length} buku`"></strong>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                            class="rounded-xl bg-blue-600 px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white shadow-xs hover:bg-blue-700 transition cursor-pointer">
                        Simpan Transaksi Peminjaman
                    </button>
                </div>
            </form>
        </div>

        <!-- Daftar & Kelola Transaksi Peminjaman (Edit & Hapus) -->
        <div class="rounded-2xl border border-slate-300 bg-white p-5 sm:p-6 shadow-xs space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-4 border-b border-slate-200">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Daftar Transaksi Peminjaman</h3>
                    <p class="text-xs text-slate-600">Menampilkan {{ $loans->firstItem() ?? 0 }}–{{ $loans->lastItem() ?? 0 }} dari {{ $loans->total() }} transaksi.</p>
                </div>

                <form method="GET" action="{{ route('loans.index') }}" class="flex flex-wrap gap-2">
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Cari kode, anggota, atau judul..."
                           class="w-full sm:w-64 rounded-xl border-slate-300 bg-slate-50 text-xs sm:text-sm text-slate-900 focus:border-blue-600 focus:bg-white focus:ring-blue-600" />
                    <select name="status"
                            class="rounded-xl border-slate-300 bg-slate-50 text-xs sm:text-sm text-slate-900 focus:border-blue-600 focus:bg-white focus:ring-blue-600">
                        <option value="">Semua Status</option>
                        <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                        <option value="selesai" @selected(request('status') === 'selesai')>Selesai</option>
                    </select>
                    <button type="submit"
                            class="rounded-xl border border-slate-300 bg-slate-100 px-4 py-2 text-xs font-bold text-slate-800 hover:bg-slate-200 transition cursor-pointer">
                        Filter
                    </button>
                </form>
            </div>

            <div class="space-y-3">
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

                    <div x-data="{ editing: false }" class="rounded-xl border border-slate-200 bg-white p-4 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                            <div class="space-y-1.5 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-sm font-bold text-slate-900">{{ $loan->kode_transaksi }}</span>
                                    <span class="rounded-md px-2 py-0.5 text-[11px] font-semibold {{ $loan->status === 'aktif' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ $loan->status === 'aktif' ? 'Aktif' : 'Selesai' }}
                                    </span>
                                    <span class="text-xs text-slate-700">
                                        {{ $loan->member?->user?->nama ?? '-' }}
                                        <span class="font-mono text-slate-500">({{ $loan->member?->no_kartu_member ?? '-' }})</span>
                                    </span>
                                </div>

                                <p class="text-xs text-slate-600">
                                    Pinjam <span class="font-semibold text-slate-800">{{ $loan->tgl_pinjam?->format('d/m/Y') }}</span>
                                    <span class="mx-1.5 text-slate-400">·</span>
                                    Jatuh tempo <span class="font-semibold text-slate-800">{{ $loan->tgl_jatuh_tempo?->format('d/m/Y') }}</span>
                                    <span class="mx-1.5 text-slate-400">·</span>
                                    <span class="font-semibold text-slate-800">{{ $loan->details->count() }} buku</span>
                                </p>

                                <div class="pt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-700">
                                    @foreach ($loan->details as $d)
                                        @php
                                            $itemDue = ($hasItemDueDate && ! empty($d->tgl_jatuh_tempo))
                                                ? \Carbon\Carbon::parse($d->tgl_jatuh_tempo)->format('d/m/Y')
                                                : null;
                                        @endphp
                                        <div class="inline-flex items-center gap-1.5">
                                            <span class="h-1.5 w-1.5 rounded-full {{ $d->status === 'dikembalikan' ? 'bg-emerald-600' : 'bg-blue-600' }}"></span>
                                            <span class="font-medium text-slate-900">{{ $d->copy?->book?->judul ?? 'Buku' }}</span>
                                            <span class="font-mono text-[11px] text-slate-500">{{ $d->copy?->kode_barcode }}</span>
                                            @if ($itemDue)
                                                <span class="text-[11px] text-slate-600">(JT {{ $itemDue }})</span>
                                            @endif
                                            <span class="text-[11px] font-medium {{ $d->status === 'dikembalikan' ? 'text-emerald-700' : 'text-blue-700' }}">
                                                {{ $d->status === 'dikembalikan' ? 'Kembali' : 'Dipinjam' }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            @if ($canModify)
                                <div class="flex items-center gap-2 shrink-0">
                                    <button type="button" @click="editing = !editing"
                                            class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-bold text-blue-700 hover:bg-blue-100 transition cursor-pointer">
                                        <span x-text="editing ? 'Batal' : 'Edit'"></span>
                                    </button>

                                    <form method="POST" action="{{ route('loans.destroy', $loan) }}"
                                          onsubmit="return confirm('Hapus transaksi {{ $loan->kode_transaksi }} dan kembalikan stok eksemplar?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-600 hover:text-white transition cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>

                        @if ($canModify)
                            <div x-show="editing" x-cloak
                                 x-data="{
                                     editCopyIds: @js($currentCopyIds),
                                     editDueDates: @js($currentDueMap),
                                     editLoanDate: '{{ $loan->tgl_pinjam?->format('Y-m-d') }}',
                                     editDueDate: '{{ $loan->tgl_jatuh_tempo?->format('Y-m-d') }}',
                                     allCopies: @js($loanAllCopies)
                                 }"
                                 class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-3.5">
                                <p class="text-xs font-bold text-slate-800">Ubah Transaksi {{ $loan->kode_transaksi }}</p>

                                <form method="POST" action="{{ route('loans.update', $loan) }}" class="space-y-3.5">
                                    @csrf
                                    @method('PATCH')

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs font-medium text-slate-700">Tanggal Pinjam</label>
                                            <input type="date" name="tgl_pinjam" x-model="editLoanDate" required
                                                   class="mt-1 block w-full rounded-lg border-slate-300 bg-white text-xs sm:text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-700">Jatuh Tempo Default</label>
                                            <input type="date" name="tgl_jatuh_tempo" x-model="editDueDate" required
                                                   class="mt-1 block w-full rounded-lg border-slate-300 bg-white text-xs sm:text-sm">
                                        </div>
                                    </div>

                                    <div class="space-y-1.5">
                                        <label class="block text-xs font-medium text-slate-700">Eksemplar Buku</label>
                                        <div class="max-h-44 overflow-y-auto rounded-lg border border-slate-200 bg-white p-2 grid grid-cols-1 md:grid-cols-2 gap-2">
                                            <template x-for="c in allCopies" :key="c.id">
                                                <label class="flex items-center justify-between gap-2 rounded-lg border border-slate-100 bg-slate-50/70 px-2.5 py-2 text-xs cursor-pointer">
                                                    <span class="flex items-center gap-2 min-w-0">
                                                        <input type="checkbox" name="copy_ids[]" :value="c.id" x-model="editCopyIds"
                                                               class="rounded border-slate-300 text-blue-600 focus:ring-blue-600">
                                                        <span class="truncate font-medium text-slate-800" x-text="`${c.title} (${c.barcode})`"></span>
                                                    </span>
                                                    @if ($hasItemDueDate)
                                                        <input type="date" :name="`item_due_dates[${c.id}]`"
                                                               x-model="editDueDates[c.id]"
                                                               class="rounded border-slate-300 bg-white py-0.5 px-1.5 text-[11px]">
                                                    @endif
                                                </label>
                                            </template>
                                        </div>
                                    </div>

                                    <div class="flex justify-end gap-2">
                                        <button type="button" @click="editing = false"
                                                class="rounded-lg border border-slate-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
                                            Batal
                                        </button>
                                        <button type="submit"
                                                class="rounded-lg bg-blue-600 px-4 py-1.5 text-xs font-semibold text-white hover:bg-blue-700 cursor-pointer">
                                            Simpan
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 py-10 text-center text-sm text-slate-500">
                        Belum ada transaksi peminjaman.
                    </div>
                @endforelse
            </div>

            @if ($loans->hasPages())
                <div class="pt-2">
                    {{ $loans->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>