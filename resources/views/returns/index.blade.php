<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Pengembalian Buku</h2>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('loans.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Peminjaman</a>
                <a href="{{ route('returns.index') }}" class="rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-200">Pengembalian</a>
                <a href="{{ route('fines.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Denda</a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6 pb-6">
        @if (session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800 shadow-sm">
                <p class="font-bold">Pengembalian berhasil diproses</p>
                <p class="mt-1">{{ session('success') }}</p>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 shadow-sm">
                <p class="text-sm font-bold text-rose-800">Terjadi kesalahan</p>
                <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-rose-700">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col justify-between gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:p-6">
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Proses Pengembalian per Buku</h3>
                    <p class="mt-1 text-sm text-slate-500">Pilih buku yang dikembalikan hari ini dan atur kondisi masing-masing eksemplar.</p>
                </div>

                <form method="GET" action="{{ route('returns.index') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari kode, anggota, atau judul..."
                        class="w-full rounded-xl border-slate-200 bg-slate-50 py-2.5 text-sm text-slate-700 placeholder:text-slate-400 focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-100 sm:w-64"
                    />
                    <button
                        type="submit"
                        class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-slate-700 cursor-pointer"
                    >
                        Cari
                    </button>
                </form>
            </div>

            <div class="space-y-4 bg-slate-50/60 p-4 sm:p-6">
                @forelse ($activeLoans as $loan)
                    @php
                        $pendingDetails = $loan->details->where('status', 'dipinjam')->values();
                        $returnedCount = $loan->details->where('status', 'dikembalikan')->count();
                    @endphp

                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4 transition hover:border-blue-200">
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-sm font-extrabold text-slate-900">{{ $loan->kode_transaksi }}</span>
                                    <span class="text-xs font-bold text-slate-800">
                                        {{ $loan->member?->user?->nama ?? '-' }}
                                        <span class="font-mono font-normal text-slate-500">({{ $loan->member?->no_kartu_member ?? '-' }})</span>
                                    </span>
                                </div>
                                <div class="text-xs text-slate-500">
                                    Pinjam: <strong class="text-slate-700">{{ $loan->tgl_pinjam?->format('d/m/Y') }}</strong>
                                    <span class="mx-1.5 text-slate-300">·</span>
                                    Jatuh Tempo Transaksi: <strong class="text-slate-700">{{ $loan->tgl_jatuh_tempo?->format('d/m/Y') }}</strong>
                                    @if ($returnedCount > 0)
                                        <span class="ml-2 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                                            {{ $returnedCount }} sudah kembali
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <span class="rounded-full bg-blue-50 px-3.5 py-1.5 text-xs font-bold text-blue-700">
                                {{ $pendingDetails->count() }} Belum Kembali
                            </span>
                        </div>

                        @if ($pendingDetails->isNotEmpty())
                            <form
                                method="POST"
                                action="{{ route('loans.return', $loan) }}"
                                x-data="{
                                    checkedIds: @js($pendingDetails->pluck('id')->map(fn ($id) => (string) $id)->values()),
                                    toggleAll(checked) {
                                        this.checkedIds = checked ? @js($pendingDetails->pluck('id')->map(fn ($id) => (string) $id)->values()) : [];
                                    },
                                    async confirmReturn(event) {
                                        if (this.checkedIds.length === 0) {
                                            if (window.Swal) {
                                                await Swal.fire({
                                                    icon: 'error',
                                                    title: 'Belum ada buku dipilih',
                                                    text: 'Centang minimal satu buku yang ingin diproses pengembaliannya.',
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
                                            title: 'Konfirmasi Pengembalian',
                                            html: `Proses pengembalian <strong>${this.checkedIds.length} buku</strong> untuk transaksi <strong>{{ $loan->kode_transaksi }}</strong>?`,
                                            showCancelButton: true,
                                            confirmButtonText: 'Ya, Proses',
                                            cancelButtonText: 'Batal',
                                            confirmButtonColor: '#059669',
                                            cancelButtonColor: '#64748b',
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
                                @submit.prevent="confirmReturn($event)"
                                class="space-y-3 rounded-2xl border border-slate-100 bg-slate-50/70 p-4"
                            >
                                @csrf

                                <div class="flex flex-col justify-between gap-3 border-b border-slate-200/80 pb-3 sm:flex-row sm:items-center">
                                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
                                        <input
                                            type="checkbox"
                                            :checked="checkedIds.length === {{ $pendingDetails->count() }}"
                                            @change="toggleAll($event.target.checked)"
                                            class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                        >
                                        <span>Pilih Semua Buku (<span x-text="checkedIds.length"></span>/{{ $pendingDetails->count() }} dipilih)</span>
                                    </label>

                                    <div class="flex items-center gap-2 text-xs">
                                        <label for="tgl_kembali_{{ $loan->id }}" class="font-bold text-slate-600">Tanggal Kembali:</label>
                                        <input
                                            id="tgl_kembali_{{ $loan->id }}"
                                            type="date"
                                            name="tgl_kembali"
                                            value="{{ date('Y-m-d') }}"
                                            class="rounded-xl border-slate-200 bg-white py-1.5 px-3 text-xs font-bold text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                                        >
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

                                    <div class="grid grid-cols-1 items-center gap-3 rounded-xl border border-slate-200 bg-white p-3.5 text-xs lg:grid-cols-12">
                                        <input type="hidden" name="items[{{ $idx }}][loan_detail_id]" value="{{ $detail->id }}">

                                        <div class="flex items-start gap-2.5 lg:col-span-5">
                                            <input
                                                type="checkbox"
                                                name="selected_detail_ids[]"
                                                value="{{ $detail->id }}"
                                                x-model="checkedIds"
                                                class="mt-1 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer"
                                            >
                                            <div class="min-w-0">
                                                <p class="text-sm font-bold text-slate-900">
                                                    {{ $detail->copy?->book?->judul ?? 'Tanpa Judul' }}
                                                </p>
                                                <p class="mt-0.5 font-mono text-[11px] text-slate-500">
                                                    {{ $detail->copy?->kode_barcode ?? '-' }}
                                                    @if ($dueCarbon)
                                                        <span class="ml-1 font-sans text-slate-600">• JT: <strong class="text-slate-800">{{ $dueCarbon->format('d/m/Y') }}</strong></span>
                                                    @endif
                                                </p>
                                                @if ($lateDays > 0)
                                                    <span class="mt-1.5 inline-block rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold text-amber-700">
                                                        Terlambat {{ $lateDays }} hari (Estimasi denda: Rp {{ number_format($lateDays * 2000, 0, ',', '.') }})
                                                    </span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="lg:col-span-3">
                                            <select
                                                name="items[{{ $idx }}][status_penyelesaian]"
                                                class="w-full rounded-xl border-slate-200 bg-slate-50 py-2 text-xs font-bold text-slate-800 focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-100"
                                            >
                                                <option value="Dikembalikan Bagus">Dikembalikan Bagus</option>
                                                <option value="Dikembalikan Rusak">Dikembalikan Rusak</option>
                                                <option value="Dinyatakan Hilang">Dinyatakan Hilang</option>
                                            </select>
                                        </div>

                                        <div class="lg:col-span-4">
                                            <input
                                                type="text"
                                                name="items[{{ $idx }}][catatan_kondisi]"
                                                placeholder="Catatan kondisi fisik (opsional)"
                                                class="w-full rounded-xl border-slate-200 bg-slate-50 py-2 text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-100"
                                            />
                                        </div>
                                    </div>
                                @endforeach

                                <div class="flex justify-end pt-1">
                                    <button
                                        type="submit"
                                        :disabled="checkedIds.length === 0"
                                        :class="checkedIds.length === 0 ? 'cursor-not-allowed opacity-50' : 'hover:bg-emerald-700 cursor-pointer'"
                                        class="rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white shadow-sm transition"
                                    >
                                        Proses Buku Terpilih
                                    </button>
                                </div>
                            </form>
                        @endif
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-14 text-center text-sm text-slate-500">
                        Tidak ada peminjaman aktif yang menunggu pengembalian.
                    </div>
                @endforelse
            </div>

            @if ($activeLoans->hasPages())
                <div class="border-t border-slate-100 bg-white px-5 py-4 sm:px-6">
                    {{ $activeLoans->links() }}
                </div>
            @endif
        </section>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (!window.Swal) return;

            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Pengembalian berhasil diproses',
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