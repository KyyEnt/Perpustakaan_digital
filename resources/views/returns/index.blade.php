<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-neutral-950 tracking-tight leading-tight">Pengembalian Buku</h2>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('loans.index') }}" class="return-glass-pill rounded-full px-4 py-2 text-xs font-semibold text-neutral-800 transition hover:bg-white">Peminjaman</a>
                <a href="{{ route('returns.index') }}" class="rounded-full bg-neutral-950 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-neutral-800 transition">Pengembalian</a>
                <a href="{{ route('fines.index') }}" class="return-glass-pill rounded-full px-4 py-2 text-xs font-semibold text-neutral-800 transition hover:bg-white">Denda</a>
            </div>
        </div>
    </x-slot>

    <style>
        .swal2-container {
            z-index: 100000 !important;
        }

        .return-glass-card {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.86), rgba(255, 255, 255, 0.68));
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1.5px solid rgba(115, 115, 115, 0.45);
            box-shadow:
                0 12px 28px -14px rgba(15, 23, 42, 0.16),
                inset 0 1px 0 0 rgba(255, 255, 255, 0.95);
        }

        .return-glass-subcard {
            background: rgba(255, 255, 255, 0.65);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1.5px solid rgba(115, 115, 115, 0.35);
        }

        .return-glass-input {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1.5px solid rgba(82, 82, 82, 0.45);
            color: #0a0a0a;
        }

        .return-glass-input:focus {
            background: rgba(255, 255, 255, 1);
            border-color: #0a0a0a;
            --tw-ring-color: rgba(10, 10, 10, 0.18);
        }

        .return-glass-pill {
            background: rgba(255, 255, 255, 0.82);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1px solid rgba(82, 82, 82, 0.35);
        }
    </style>

    <div class="max-w-7xl mx-auto space-y-6 pb-6">
        @if (session('success'))
            <div class="return-glass-card rounded-2xl border-emerald-500/50 p-4 text-sm text-emerald-900">
                <p class="font-bold">Pengembalian berhasil diproses</p>
                <p class="mt-1 text-emerald-800">{{ session('success') }}</p>
            </div>
        @endif

        @if ($errors->any())
            <div class="return-glass-card rounded-2xl border-rose-500/50 p-4">
                <p class="text-sm font-bold text-rose-900">Terjadi kesalahan</p>
                <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-rose-800">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="return-glass-card overflow-hidden rounded-2xl text-neutral-950">
            <div class="flex flex-col justify-between gap-4 border-b border-neutral-300/90 p-5 sm:flex-row sm:items-center sm:p-6 bg-white/50">
                <div>
                    <h3 class="text-base sm:text-lg font-bold text-neutral-950">Proses Pengembalian per Buku</h3>
                    <p class="mt-0.5 text-xs sm:text-sm text-neutral-600">Pilih buku yang dikembalikan hari ini dan atur kondisi masing-masing eksemplar. Tanda <span class="font-bold text-rose-600">*</span> wajib diisi.</p>
                </div>

                <form method="GET" action="{{ route('returns.index') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-neutral-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.35-5.15a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                        </svg>
                        <input
                            type="text"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Cari kode, anggota, atau judul..."
                            class="return-glass-input w-full rounded-full py-2 pl-10 pr-4 text-sm placeholder:text-neutral-400 focus:outline-none transition sm:w-64"
                        />
                    </div>
                    <button
                        type="submit"
                        class="rounded-full bg-neutral-950 px-5 py-2 text-xs font-semibold text-white transition hover:bg-neutral-800 cursor-pointer"
                    >
                        Cari
                    </button>
                </form>
            </div>

            <div class="space-y-4 p-4 sm:p-6">
                @forelse ($activeLoans as $loan)
                    @php
                        $pendingDetails = $loan->details->where('status', 'dipinjam')->values();
                        $returnedCount = $loan->details->where('status', 'dikembalikan')->count();
                    @endphp

                    <article class="return-glass-subcard rounded-2xl p-5 space-y-4 transition hover:bg-white/85">
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-neutral-300/80 pb-4">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-sm font-extrabold text-neutral-950">{{ $loan->kode_transaksi }}</span>
                                    <span class="text-xs font-bold text-neutral-900">
                                        {{ $loan->member?->user?->nama ?? '-' }}
                                        <span class="font-mono font-normal text-neutral-600">({{ $loan->member?->no_kartu_member ?? '-' }})</span>
                                    </span>
                                </div>
                                <div class="text-xs text-neutral-600">
                                    Pinjam: <strong class="font-mono text-neutral-900">{{ $loan->tgl_pinjam?->format('d/m/Y') }}</strong>
                                    <span class="mx-1.5 text-neutral-400">·</span>
                                    Jatuh Tempo Transaksi: <strong class="font-mono text-neutral-900">{{ $loan->tgl_jatuh_tempo?->format('d/m/Y') }}</strong>
                                    @if ($returnedCount > 0)
                                        <span class="ml-2 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800 border border-emerald-300">
                                            {{ $returnedCount }} sudah kembali
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <span class="rounded-full bg-neutral-950 px-3.5 py-1 text-xs font-semibold text-white">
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
                                @submit.prevent="confirmReturn($event)"
                                class="return-glass-card space-y-3 rounded-2xl p-4"
                            >
                                @csrf

                                <div class="flex flex-col justify-between gap-3 border-b border-neutral-300/80 pb-3 sm:flex-row sm:items-center">
                                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-neutral-900 cursor-pointer">
                                        <input
                                            type="checkbox"
                                            :checked="checkedIds.length === {{ $pendingDetails->count() }}"
                                            @change="toggleAll($event.target.checked)"
                                            class="rounded border-neutral-400 text-neutral-950 focus:ring-neutral-900"
                                        >
                                        <span>Pilih Semua Buku (<span class="font-mono font-bold" x-text="checkedIds.length"></span>/{{ $pendingDetails->count() }} dipilih) <span class="text-rose-600 font-bold">*</span></span>
                                    </label>

                                    <div class="flex items-center gap-2 text-xs">
                                        <label for="tgl_kembali_{{ $loan->id }}" class="font-semibold text-neutral-900">
                                            Tanggal Kembali <span class="text-rose-600 font-bold">*</span>:
                                        </label>
                                        <input
                                            id="tgl_kembali_{{ $loan->id }}"
                                            type="date"
                                            name="tgl_kembali"
                                            value="{{ date('Y-m-d') }}"
                                            required
                                            class="return-glass-input rounded-xl py-1.5 px-3 text-xs font-mono font-semibold focus:outline-none transition"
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

                                    <div class="grid grid-cols-1 items-center gap-3 rounded-xl border border-neutral-300/85 bg-white/85 p-3.5 text-xs lg:grid-cols-12">
                                        <input type="hidden" name="items[{{ $idx }}][loan_detail_id]" value="{{ $detail->id }}">

                                        <div class="flex items-start gap-2.5 lg:col-span-5">
                                            <input
                                                type="checkbox"
                                                name="selected_detail_ids[]"
                                                value="{{ $detail->id }}"
                                                x-model="checkedIds"
                                                class="mt-1 rounded border-neutral-400 text-neutral-950 focus:ring-neutral-900 cursor-pointer"
                                            >
                                            <div class="min-w-0">
                                                <p class="text-sm font-bold text-neutral-950">
                                                    {{ $detail->copy?->book?->judul ?? 'Tanpa Judul' }}
                                                </p>
                                                <p class="mt-0.5 font-mono text-[11px] text-neutral-600">
                                                    {{ $detail->copy?->kode_barcode ?? '-' }}
                                                    @if ($dueCarbon)
                                                        <span class="ml-1 font-sans text-neutral-700">• JT: <strong class="font-mono text-neutral-900">{{ $dueCarbon->format('d/m/Y') }}</strong></span>
                                                    @endif
                                                </p>
                                                @if ($lateDays > 0)
                                                    <span class="mt-1.5 inline-block rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800 border border-amber-300">
                                                        Terlambat {{ $lateDays }} hari (Estimasi denda: Rp {{ number_format($lateDays * 2000, 0, ',', '.') }})
                                                    </span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="lg:col-span-3">
                                            <label class="block text-[11px] font-semibold text-neutral-800 mb-1 lg:sr-only">
                                                Status Penyelesaian <span class="text-rose-600 font-bold">*</span>
                                            </label>
                                            <select
                                                name="items[{{ $idx }}][status_penyelesaian]"
                                                required
                                                class="return-glass-input w-full rounded-xl py-2 text-xs font-semibold focus:outline-none transition cursor-pointer"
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
                                                class="return-glass-input w-full rounded-xl py-2 text-xs placeholder:text-neutral-400 focus:outline-none transition"
                                            />
                                        </div>
                                    </div>
                                @endforeach

                                <div class="flex justify-end pt-1">
                                    <button
                                        type="submit"
                                        :disabled="checkedIds.length === 0"
                                        :class="checkedIds.length === 0 ? 'cursor-not-allowed opacity-50' : 'hover:bg-neutral-800 cursor-pointer'"
                                        class="rounded-full bg-neutral-950 px-5 py-2.5 text-xs font-semibold text-white shadow-xs transition"
                                    >
                                        Proses Buku Terpilih
                                    </button>
                                </div>
                            </form>
                        @endif
                    </article>
                @empty
                    <div class="return-glass-subcard rounded-2xl border-dashed px-5 py-14 text-center text-sm text-neutral-500">
                        Tidak ada peminjaman aktif yang menunggu pengembalian.
                    </div>
                @endforelse
            </div>

            @if ($activeLoans->hasPages())
                <div class="border-t border-neutral-300/90 bg-white/50 px-5 py-4 sm:px-6">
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