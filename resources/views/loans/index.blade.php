<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Peminjaman, Pengembalian & Denda
        </h2>
    </x-slot>

    <!-- Notifikasi Jendela Mengambang di Tengah Layar -->
    @if (session('center_notification'))
        <div
            x-data="{ open: true }"
            x-show="open"
            x-cloak
            style="position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: 9999;"
            class="w-[calc(100%-2rem)] max-w-md rounded-2xl bg-white p-5 shadow-2xl border border-rose-200 ring-1 ring-black/5"
            role="alert"
        >
            <div class="flex items-start gap-3.5">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                </div>

                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900">
                            {{ session('center_notification_title', 'Pemberitahuan Transaksi') }}
                        </h3>
                        <button
                            type="button"
                            @click="open = false"
                            aria-label="Tutup notifikasi"
                            class="text-slate-400 hover:text-slate-600 transition cursor-pointer"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <p class="mt-1 text-xs sm:text-sm text-slate-600 leading-relaxed">
                        {{ session('center_notification') }}
                    </p>

                    <div class="mt-3.5 flex justify-end">
                        <button
                            type="button"
                            @click="open = false"
                            class="inline-flex items-center rounded-lg bg-rose-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-rose-700 transition cursor-pointer"
                        >
                            Mengerti
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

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
    @endphp

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Form Peminjaman Baru -->
            <div class="bg-white shadow-sm sm:rounded-xl border border-slate-200/80 p-6"
                 x-data="{
                     copies: @js($copiesPickerData),
                     selectedIds: @js($oldCopyIds),
                     search: '',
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
                         }
                     },
                     removeCopy(id) {
                         this.selectedIds = this.selectedIds.filter((item) => item !== id);
                     }
                 }">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Buat Transaksi Peminjaman</h3>
                        <p class="text-xs text-slate-500">Pilih anggota, atur tanggal, lalu cari dan tambahkan eksemplar buku yang ingin dipinjam.</p>
                    </div>
                    <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 border border-indigo-200/70"
                          x-text="`${selectedIds.length} eksemplar dipilih`"></span>
                </div>

                <form method="POST" action="{{ route('loans.store') }}" class="space-y-5">
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <x-input-label for="id_member" value="Anggota" />
                            <select id="id_member" name="id_member" required
                                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-lg shadow-sm text-sm">
                                <option value="">-- Pilih Anggota --</option>
                                @foreach ($members as $member)
                                    <option value="{{ $member->id }}" @selected(old('id_member') == $member->id)>
                                        {{ $member->no_kartu_member }} - {{ $member->user?->nama ?? 'Anggota' }} (Limit: {{ $member->limit_pinjam_buku }} | Bisa pinjam lagi: {{ $member->sisa_kuota }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="tgl_pinjam" value="Tanggal Pinjam" />
                            <x-text-input id="tgl_pinjam" name="tgl_pinjam" type="date"
                                          :value="old('tgl_pinjam', date('Y-m-d'))" class="mt-1 block w-full text-sm" required />
                        </div>

                        <div>
                            <x-input-label for="tgl_jatuh_tempo" value="Tanggal Jatuh Tempo" />
                            <x-text-input id="tgl_jatuh_tempo" name="tgl_jatuh_tempo" type="date"
                                          :value="old('tgl_jatuh_tempo', date('Y-m-d', strtotime('+7 days')))" class="mt-1 block w-full text-sm" required />
                        </div>
                    </div>

                    <!-- Hidden inputs untuk copy_ids[] -->
                    <template x-for="id in selectedIds" :key="id">
                        <input type="hidden" name="copy_ids[]" :value="id">
                    </template>

                    <!-- Panel Pemilih Eksemplar -->
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                        <!-- Daftar Eksemplar Tersedia -->
                        <div class="lg:col-span-7 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-600">Eksemplar Tersedia</span>
                                <span class="text-[11px] text-slate-400" x-text="`${filteredCopies.length} tersedia`"></span>
                            </div>

                            <input type="text"
                                   x-model="search"
                                   placeholder="Ketik judul buku, kode barcode, atau kode rak..."
                                   class="w-full rounded-lg border-gray-300 bg-white text-xs sm:text-sm focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">

                            <div class="max-h-52 overflow-y-auto rounded-lg border border-slate-200 bg-white divide-y divide-slate-100">
                                <template x-for="copy in filteredCopies" :key="copy.id">
                                    <div class="flex items-center justify-between gap-3 px-3 py-2.5 hover:bg-indigo-50/40 transition">
                                        <div class="min-w-0">
                                            <p class="text-xs sm:text-sm font-semibold text-slate-900 truncate" x-text="copy.title"></p>
                                            <p class="text-[11px] text-slate-500">
                                                Barcode: <span class="font-mono font-semibold text-slate-700" x-text="copy.barcode"></span>
                                                • Rak: <span x-text="copy.rack"></span>
                                            </p>
                                        </div>
                                        <button type="button"
                                                @click="addCopy(copy.id)"
                                                class="shrink-0 inline-flex items-center gap-1 rounded-lg bg-indigo-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700 transition cursor-pointer">
                                            + Pilih
                                        </button>
                                    </div>
                                </template>

                                <div x-show="filteredCopies.length === 0" class="px-4 py-8 text-center text-xs text-slate-400">
                                    Tidak ada eksemplar tersedia yang cocok dengan pencarian.
                                </div>
                            </div>
                        </div>

                        <!-- Keranjang Eksemplar Terpilih -->
                        <div class="lg:col-span-5 flex flex-col justify-between rounded-xl border border-indigo-200/80 bg-white p-3.5">
                            <div class="space-y-2">
                                <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                    <span class="text-xs font-bold uppercase tracking-wider text-indigo-700">Buku Akan Dipinjam</span>
                                    <button type="button"
                                            x-show="selectedIds.length > 0"
                                            @click="selectedIds = []"
                                            class="text-[11px] font-semibold text-rose-600 hover:underline cursor-pointer">
                                        Kosongkan
                                    </button>
                                </div>

                                <div class="max-h-48 overflow-y-auto space-y-2 pr-0.5">
                                    <template x-for="item in selectedCopies" :key="item.id">
                                        <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                                            <div class="min-w-0">
                                                <p class="text-xs font-semibold text-slate-900 truncate" x-text="item.title"></p>
                                                <p class="text-[11px] font-mono text-slate-500" x-text="item.barcode"></p>
                                            </div>
                                            <button type="button"
                                                    @click="removeCopy(item.id)"
                                                    aria-label="Hapus pilihan"
                                                    class="shrink-0 rounded-md px-2 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition cursor-pointer">
                                                Hapus
                                            </button>
                                        </div>
                                    </template>

                                    <div x-show="selectedIds.length === 0" class="py-10 text-center text-xs text-slate-400">
                                        Belum ada eksemplar yang dipilih. Klik <strong class="text-slate-600">+ Pilih</strong> di panel kiri.
                                    </div>
                                </div>
                            </div>

                            <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                                <span>Total item:</span>
                                <strong class="text-slate-800" x-text="`${selectedIds.length} buku`"></strong>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <x-primary-button>Simpan Peminjaman</x-primary-button>
                    </div>
                </form>
            </div>

            <!-- Filter & Daftar Transaksi -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                <form method="GET" action="{{ route('loans.index') }}" class="flex flex-col sm:flex-row gap-2">
                    <x-text-input type="text" name="search" value="{{ request('search') }}"
                                  placeholder="Cari kode transaksi, kartu, atau nama..." class="w-full sm:w-72" />
                    <select name="status" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                        <option value="">Semua Status</option>
                        <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                        <option value="selesai" @selected(request('status') === 'selesai')>Selesai</option>
                    </select>
                    <x-secondary-button type="submit">Filter</x-secondary-button>
                </form>

                <div class="space-y-4">
                    @forelse ($loans as $loan)
                        <div class="border border-gray-200 rounded-lg p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="font-semibold text-gray-900">{{ $loan->kode_transaksi }}</span>
                                    <span class="text-xs text-gray-500 ml-2">
                                        Anggota: <strong>{{ $loan->member?->user?->nama }}</strong> ({{ $loan->member?->no_kartu_member }})
                                    </span>
                                    <div class="text-xs text-gray-500 mt-0.5">
                                        Pinjam: {{ $loan->tgl_pinjam?->format('d/m/Y') }} •
                                        Jatuh Tempo: {{ $loan->tgl_jatuh_tempo?->format('d/m/Y') }} •
                                        Kembali: {{ $loan->tgl_kembali?->format('d/m/Y') ?? '-' }}
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 text-xs font-semibold rounded-full {{ $loan->status === 'aktif' ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' }}">
                                    {{ strtoupper($loan->status) }}
                                </span>
                            </div>

                            @if ($loan->status === 'aktif')
                                <form method="POST" action="{{ route('loans.return', $loan) }}" class="bg-gray-50 p-3 rounded-md space-y-3">
                                    @csrf
                                    @foreach ($loan->details as $idx => $detail)
                                        @if ($detail->status === 'dipinjam')
                                            <div class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center text-xs">
                                                <input type="hidden" name="items[{{ $idx }}][loan_detail_id]" value="{{ $detail->id }}">
                                                <div class="md:col-span-4 font-medium text-gray-800">
                                                    {{ $detail->copy?->kode_barcode }} — {{ $detail->copy?->book?->judul }}
                                                </div>
                                                <div class="md:col-span-3">
                                                    <select name="items[{{ $idx }}][status_penyelesaian]"
                                                            class="w-full border-gray-300 rounded-md text-xs">
                                                        <option value="Dikembalikan Bagus">Dikembalikan Bagus</option>
                                                        <option value="Dikembalikan Rusak">Dikembalikan Rusak</option>
                                                        <option value="Dinyatakan Hilang">Dinyatakan Hilang</option>
                                                    </select>
                                                </div>
                                                <div class="md:col-span-5">
                                                    <x-text-input type="text" name="items[{{ $idx }}][catatan_kondisi]"
                                                                  placeholder="Catatan kondisi (opsional)" class="w-full py-1 text-xs" />
                                                </div>
                                            </div>
                                        @endif
                                    @endforeach
                                    <div class="flex justify-end">
                                        <x-primary-button class="text-xs">Proses Pengembalian</x-primary-button>
                                    </div>
                                </form>
                            @endif

                            <!-- Daftar Denda Terkait -->
                            @foreach ($loan->details as $detail)
                                @if ($detail->returnDetail && $detail->returnDetail->fines->isNotEmpty())
                                    <div class="border-t pt-2 space-y-2">
                                        @foreach ($detail->returnDetail->fines as $fine)
                                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs bg-rose-50/60 p-2.5 rounded">
                                                <div>
                                                    <span class="font-semibold text-rose-800">{{ $fine->jenis_denda }}</span>
                                                    — Denda: <strong>Rp {{ number_format($fine->jumlah_denda, 0, ',', '.') }}</strong>
                                                    (Dibayar: Rp {{ number_format((float) $fine->jumlah_dibayar, 0, ',', '.') }})
                                                    <span class="ml-1 px-2 py-0.5 rounded bg-white border text-[11px]">{{ $fine->status_pembayaran }}</span>
                                                </div>

                                                @if ($fine->status_pembayaran !== 'Lunas')
                                                    @php
                                                        $sisa = max(1, (int) ceil((float) $fine->jumlah_denda - (float) $fine->jumlah_dibayar));
                                                    @endphp
                                                    <form method="POST" action="{{ route('fines.pay', $fine) }}" class="flex items-center gap-1.5">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="number" name="bayar" min="1" step="1" value="{{ $sisa }}"
                                                               placeholder="Nominal bayar"
                                                               class="w-32 py-1 px-2 text-xs border-gray-300 rounded-md" required>
                                                        <button type="submit" class="px-2.5 py-1 bg-emerald-600 text-white rounded-md font-semibold hover:bg-emerald-700 cursor-pointer">
                                                            Bayar
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @empty
                        <p class="text-center text-gray-500 py-6 text-sm">Belum ada transaksi peminjaman.</p>
                    @endforelse
                </div>

                @if ($loans->hasPages())
                    <div class="pt-2">
                        {{ $loans->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>