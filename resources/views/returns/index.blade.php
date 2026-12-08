<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-lg font-bold text-slate-900">
                Pengembalian Buku
            </h2>
            <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                <a href="{{ route('loans.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-slate-700 hover:bg-slate-50">
                    Peminjaman
                </a>
                <a href="{{ route('returns.index') }}" class="rounded-lg bg-blue-600 px-3 py-1.5 text-white">
                    Pengembalian
                </a>
                <a href="{{ route('fines.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-slate-700 hover:bg-slate-50">
                    Denda
                </a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if (session('success'))
            <div class="rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-900">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-900">
                <ul class="list-disc list-inside space-y-0.5 text-xs sm:text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="rounded-2xl border border-slate-300 bg-white p-5 sm:p-6 shadow-xs space-y-5">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-4 border-b border-slate-200">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Proses Pengembalian per Buku</h3>
                    <p class="text-xs text-slate-600 mt-0.5">Pilih buku yang dikembalikan hari ini dan atur kondisi masing-masing eksemplar.</p>
                </div>

                <form method="GET" action="{{ route('returns.index') }}" class="flex gap-2">
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Cari kode, anggota, atau judul..."
                           class="w-full sm:w-64 rounded-xl border-slate-300 bg-slate-50 text-xs sm:text-sm text-slate-900 focus:border-blue-600 focus:bg-white focus:ring-blue-600" />
                    <button type="submit"
                            class="rounded-xl border border-slate-300 bg-slate-100 px-4 py-2 text-xs font-bold text-slate-800 hover:bg-slate-200 transition cursor-pointer">
                        Cari
                    </button>
                </form>
            </div>

            <div class="space-y-4">
                @forelse ($activeLoans as $loan)
                    @php
                        $pendingDetails = $loan->details->where('status', 'dipinjam')->values();
                        $returnedCount = $loan->details->where('status', 'dikembalikan')->count();
                    @endphp

                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5 space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-sm font-bold text-slate-900">{{ $loan->kode_transaksi }}</span>
                                    <span class="text-xs text-slate-700">
                                        • <strong>{{ $loan->member?->user?->nama ?? '-' }}</strong> ({{ $loan->member?->no_kartu_member ?? '-' }})
                                    </span>
                                </div>
                                <div class="text-xs text-slate-600">
                                    Pinjam: <strong>{{ $loan->tgl_pinjam?->format('d/m/Y') }}</strong>
                                    • Jatuh Tempo Transaksi: <strong>{{ $loan->tgl_jatuh_tempo?->format('d/m/Y') }}</strong>
                                    @if ($returnedCount > 0)
                                        <span class="ml-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-bold text-emerald-800">
                                            {{ $returnedCount }} sudah kembali
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <span class="rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-bold text-blue-800">
                                {{ $pendingDetails->count() }} Belum Kembali
                            </span>
                        </div>

                        @if ($pendingDetails->isNotEmpty())
                            <form method="POST" action="{{ route('loans.return', $loan) }}"
                                  x-data="{
                                      checkedIds: @js($pendingDetails->pluck('id')->map(fn ($id) => (string) $id)->values()),
                                      toggleAll(checked) {
                                          this.checkedIds = checked ? @js($pendingDetails->pluck('id')->map(fn ($id) => (string) $id)->values()) : [];
                                      }
                                  }"
                                  class="rounded-xl border border-slate-300 bg-white p-4 space-y-3">
                                @csrf

                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-2 border-b border-slate-100">
                                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
                                        <input type="checkbox"
                                               :checked="checkedIds.length === {{ $pendingDetails->count() }}"
                                               @change="toggleAll($event.target.checked)"
                                               class="rounded border-slate-300 text-blue-600 focus:ring-blue-600">
                                        <span>Pilih Semua Buku (<span x-text="checkedIds.length"></span>/{{ $pendingDetails->count() }} dipilih)</span>
                                    </label>

                                    <div class="flex items-center gap-2 text-xs">
                                        <label for="tgl_kembali_{{ $loan->id }}" class="font-bold text-slate-700">Tanggal Kembali:</label>
                                        <input id="tgl_kembali_{{ $loan->id }}" type="date" name="tgl_kembali"
                                               value="{{ date('Y-m-d') }}"
                                               class="rounded-lg border-slate-300 bg-slate-50 py-1 px-2.5 text-xs font-medium text-slate-900 focus:border-blue-600 focus:bg-white focus:ring-blue-600">
                                    </div>
                                </div>

                                @foreach ($pendingDetails as $idx => $detail)
                                    @php
                                        $rawDue = ($hasItemDueDate && ! empty($detail->tgl_jatuh_tempo))
                                            ? $detail->tgl_jatuh_tempo
                                            : $loan->tgl_jatuh_tempo;
                                        $dueCarbon = $rawDue ? \Carbon\Carbon::parse($rawDue)->startOfDay() : null;
                                        $lateDays = $dueCarbon ? max(0, (int) $dueCarbon->diffInDays(\Carbon\Carbon::today(), false)) : 0;
                                    @endphp

                                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-center rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs">
                                        <input type="hidden" name="items[{{ $idx }}][loan_detail_id]" value="{{ $detail->id }}">

                                        <div class="lg:col-span-5 flex items-start gap-2.5">
                                            <input type="checkbox"
                                                   name="selected_detail_ids[]"
                                                   value="{{ $detail->id }}"
                                                   x-model="checkedIds"
                                                   class="mt-1 rounded border-slate-300 text-blue-600 focus:ring-blue-600 cursor-pointer">
                                            <div class="min-w-0">
                                                <p class="font-bold text-slate-900 text-xs sm:text-sm">
                                                    {{ $detail->copy?->book?->judul ?? 'Tanpa Judul' }}
                                                </p>
                                                <p class="font-mono text-[11px] text-slate-600">
                                                    {{ $detail->copy?->kode_barcode ?? '-' }}
                                                    @if ($dueCarbon)
                                                        <span class="font-sans ml-1 text-slate-700">• JT: <strong>{{ $dueCarbon->format('d/m/Y') }}</strong></span>
                                                    @endif
                                                </p>
                                                @if ($lateDays > 0)
                                                    <span class="mt-1 inline-block rounded-full bg-amber-100 border border-amber-300 px-2 py-0.5 text-[10px] font-bold text-amber-900">
                                                        Terlambat {{ $lateDays }} hari (Estimasi denda: Rp {{ number_format($lateDays * 2000, 0, ',', '.') }})
                                                    </span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="lg:col-span-3">
                                            <select name="items[{{ $idx }}][status_penyelesaian]"
                                                    class="w-full rounded-lg border-slate-300 bg-white text-xs font-medium text-slate-900 focus:border-blue-600 focus:ring-blue-600">
                                                <option value="Dikembalikan Bagus">Dikembalikan Bagus</option>
                                                <option value="Dikembalikan Rusak">Dikembalikan Rusak</option>
                                                <option value="Dinyatakan Hilang">Dinyatakan Hilang</option>
                                            </select>
                                        </div>

                                        <div class="lg:col-span-4">
                                            <input type="text" name="items[{{ $idx }}][catatan_kondisi]"
                                                   placeholder="Catatan kondisi fisik (opsional)"
                                                   class="w-full rounded-lg border-slate-300 bg-white py-1.5 text-xs text-slate-900 focus:border-blue-600 focus:ring-blue-600" />
                                        </div>
                                    </div>
                                @endforeach

                                <div class="flex justify-end pt-1">
                                    <button type="submit"
                                            :disabled="checkedIds.length === 0"
                                            :class="checkedIds.length === 0 ? 'opacity-50 cursor-not-allowed' : 'hover:bg-emerald-700 cursor-pointer'"
                                            class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold uppercase tracking-wider text-white transition">
                                        Proses Buku Terpilih
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 py-10 text-center text-sm text-slate-500">
                        Tidak ada peminjaman aktif yang menunggu pengembalian.
                    </div>
                @endforelse
            </div>

            @if ($activeLoans->hasPages())
                <div class="pt-2">
                    {{ $activeLoans->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>