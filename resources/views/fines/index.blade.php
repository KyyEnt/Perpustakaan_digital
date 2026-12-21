<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-neutral-950 tracking-tight leading-tight">Manajemen Denda</h2>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('loans.index') }}" class="fine-glass-pill rounded-full px-4 py-2 text-xs font-semibold text-neutral-800 transition hover:bg-white">Peminjaman</a>
                <a href="{{ route('returns.index') }}" class="fine-glass-pill rounded-full px-4 py-2 text-xs font-semibold text-neutral-800 transition hover:bg-white">Pengembalian</a>
                <a href="{{ route('fines.index') }}" class="rounded-full bg-neutral-950 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-neutral-800 transition">Denda</a>
            </div>
        </div>
    </x-slot>

    <style>
        .swal2-container {
            z-index: 100000 !important;
        }

        .fine-glass-card {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.86), rgba(255, 255, 255, 0.68));
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1.5px solid rgba(115, 115, 115, 0.45);
            box-shadow:
                0 12px 28px -14px rgba(15, 23, 42, 0.16),
                inset 0 1px 0 0 rgba(255, 255, 255, 0.95);
        }

        .fine-glass-subcard {
            background: rgba(255, 255, 255, 0.65);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1.5px solid rgba(115, 115, 115, 0.35);
        }

        .fine-glass-input {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1.5px solid rgba(82, 82, 82, 0.45);
            color: #0a0a0a;
        }

        .fine-glass-input:focus {
            background: rgba(255, 255, 255, 1);
            border-color: #0a0a0a;
            --tw-ring-color: rgba(10, 10, 10, 0.18);
        }

        .fine-glass-pill {
            background: rgba(255, 255, 255, 0.82);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1px solid rgba(82, 82, 82, 0.35);
        }
    </style>

    <div
        x-data="finePaymentPage()"
        @keydown.escape.window="if (payOpen) closePay()"
        class="max-w-7xl mx-auto space-y-6 pb-6"
    >
        {{-- Notifikasi --}}
        @if (session('success'))
            <div class="fine-glass-card rounded-2xl border-emerald-500/50 p-4 text-sm text-emerald-900">
                <p class="font-bold">Pembayaran berhasil diproses</p>
                <p class="mt-1 text-emerald-800">{{ session('success') }}</p>
            </div>
        @endif

        @if ($errors->any())
            <div class="fine-glass-card rounded-2xl border-rose-500/50 p-4">
                <p class="text-sm font-bold text-rose-900">Terjadi kesalahan</p>
                <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-rose-800">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Ringkasan --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="fine-glass-card rounded-2xl p-5 text-neutral-950">
                <p class="text-xs font-semibold text-neutral-600">Total Data Denda</p>
                <p class="mt-2 font-mono text-3xl font-extrabold tracking-tight text-neutral-950">{{ number_format($totalDataDenda, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-neutral-500">Sesuai hasil pencarian/filter</p>
            </div>
            <div class="fine-glass-card rounded-2xl p-5 text-neutral-950">
                <p class="text-xs font-semibold text-neutral-600">Total Tagihan</p>
                <p class="mt-2 font-mono text-2xl font-extrabold tracking-tight text-neutral-950">Rp {{ number_format($totalTagihan, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-neutral-500">Akumulasi seluruh nominal denda</p>
            </div>
            <div class="fine-glass-card rounded-2xl border-emerald-500/50 p-5 text-emerald-950">
                <p class="text-xs font-semibold text-emerald-800">Total Pemasukan</p>
                <p class="mt-2 font-mono text-2xl font-extrabold tracking-tight text-emerald-800">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-emerald-700">Termasuk pembayaran sebagian</p>
            </div>
            <div class="fine-glass-card rounded-2xl p-5 text-neutral-950">
                <p class="text-xs font-semibold text-neutral-600">Sisa Tagihan</p>
                <p class="mt-2 font-mono text-2xl font-extrabold tracking-tight text-rose-600">Rp {{ number_format($sisaTagihan, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-neutral-500"><span class="font-mono font-semibold text-neutral-800">{{ number_format($jumlahLunas, 0, ',', '.') }}</span> transaksi lunas</p>
            </div>
        </div>

        {{-- Pencarian member dan tombol tampilkan semua --}}
        <section class="fine-glass-card rounded-2xl p-5 sm:p-6 text-neutral-950">
            <div class="mb-4 border-b border-neutral-300/90 pb-4">
                <h3 class="text-base font-bold text-neutral-950">Cari Data Denda</h3>
                <p class="mt-0.5 text-xs text-neutral-600">Masukkan nama atau nomor kartu member untuk melihat transaksi milik anggota tersebut.</p>
            </div>

            <form method="GET" action="{{ route('fines.index') }}" class="flex flex-col gap-3 md:flex-row">
                <div class="relative min-w-0 flex-1">
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="7" stroke-width="2"/><path stroke-linecap="round" stroke-width="2" d="m16 16 4 4"/>
                    </svg>
                    <input
                        type="text"
                        name="member"
                        value="{{ $memberSearch }}"
                        placeholder="Contoh: Ramdhan atau nomor kartu anggota..."
                        class="fine-glass-input w-full rounded-full py-2.5 pl-10 pr-4 text-sm placeholder:text-neutral-400 focus:outline-none transition"
                    >
                </div>
                @if ($statusFilter !== '')
                    <input type="hidden" name="status_pembayaran" value="{{ $statusFilter }}">
                @endif
                <button type="submit" class="rounded-full bg-neutral-950 px-6 py-2.5 text-xs font-semibold text-white transition hover:bg-neutral-800 cursor-pointer">Cari Member</button>
                <a
                    href="{{ route('fines.index', ['tampilkan_semua' => 1, 'status_pembayaran' => $statusFilter ?: null]) }}"
                    class="fine-glass-pill rounded-full px-6 py-2.5 text-center text-xs font-semibold text-neutral-900 transition hover:bg-white"
                >
                    Tampilkan Semua
                </a>
                @if ($memberSearch !== '' || $showAll || $statusFilter !== '')
                    <a
                        href="{{ route('fines.index') }}"
                        class="fine-glass-pill rounded-full px-5 py-2.5 text-center text-xs font-semibold text-neutral-700 transition hover:bg-white"
                    >
                        Reset
                    </a>
                @endif
            </form>

            @if ($memberSearch !== '')
                <p class="mt-3 text-xs font-semibold text-neutral-900">Hasil pencarian untuk: <span class="font-bold">{{ $memberSearch }}</span></p>
            @elseif ($showAll)
                <p class="mt-3 text-xs font-semibold text-emerald-800">Menampilkan seluruh transaksi denda.</p>
            @else
                <p class="mt-3 text-xs text-neutral-500">Daftar transaksi belum ditampilkan. Cari member atau pilih “Tampilkan Semua”.</p>
            @endif
        </section>

        {{-- Daftar transaksi --}}
        <section class="fine-glass-card overflow-hidden rounded-2xl text-neutral-950">
            <div class="flex flex-col gap-4 border-b border-neutral-300/90 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6 bg-white/50">
                <div>
                    <h3 class="text-base font-bold text-neutral-950">Daftar Transaksi Denda</h3>
                    <p class="mt-0.5 text-xs text-neutral-600">Rincian tagihan dan pembayaran anggota.</p>
                </div>

                <form method="GET" action="{{ route('fines.index') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    @if ($memberSearch !== '')
                        <input type="hidden" name="member" value="{{ $memberSearch }}">
                    @endif
                    @if ($showAll)
                        <input type="hidden" name="tampilkan_semua" value="1">
                    @endif
                    <label for="status_pembayaran" class="sr-only">Filter status pembayaran</label>
                    <select
                        id="status_pembayaran"
                        name="status_pembayaran"
                        class="fine-glass-input rounded-full px-4 py-2 text-xs sm:text-sm font-medium focus:outline-none transition cursor-pointer"
                    >
                        <option value="">Semua Status</option>
                        <option value="Belum Bayar" @selected($statusFilter === 'Belum Bayar')>Belum Bayar</option>
                        <option value="Sebagian" @selected($statusFilter === 'Sebagian')>Sebagian</option>
                        <option value="Lunas" @selected($statusFilter === 'Lunas')>Lunas</option>
                    </select>
                    <button type="submit" class="rounded-full bg-neutral-950 px-5 py-2 text-xs font-semibold text-white transition hover:bg-neutral-800 cursor-pointer">Filter</button>
                </form>
            </div>

            <div class="p-4 sm:p-6">
                @if (! $showAll && $memberSearch === '')
                    <div class="fine-glass-subcard rounded-2xl border-dashed px-5 py-14 text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-white text-neutral-800 border border-neutral-300">
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7" stroke-width="1.8"/><path stroke-linecap="round" stroke-width="1.8" d="m16 16 4 4"/></svg>
                        </div>
                        <h4 class="mt-4 text-sm font-bold text-neutral-950">Pilih Data Member</h4>
                        <p class="mt-1 text-xs text-neutral-500">Cari nama member atau tekan tombol Tampilkan Semua untuk melihat transaksi denda.</p>
                    </div>
                @else
                    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                        @forelse ($fines as $fine)
                            @php
                                $detail = $fine->returnDetail?->loanDetail;
                                $loan = $detail?->loan;
                                $member = $loan?->member;
                                $total = (float) $fine->jumlah_denda;
                                $dibayar = (float) $fine->jumlah_dibayar;
                                $sisaNominal = max(0, $total - $dibayar);
                                $sisaInput = (int) floor($sisaNominal);
                                $isPaidOff = $fine->status_pembayaran === 'Lunas' || $sisaNominal <= 0;
                                $memberName = $member?->user?->nama ?? '-';
                                $memberCard = $member?->no_kartu_member ?? '-';
                                $bookTitle = $detail?->copy?->book?->judul ?? '-';
                                $status = $isPaidOff ? 'Lunas' : ($dibayar > 0 ? 'Sebagian' : 'Belum Bayar');
                                $percentage = $total > 0 ? min(100, ($dibayar / $total) * 100) : 0;
                            @endphp

                            <article class="fine-glass-subcard flex flex-col overflow-hidden rounded-2xl transition hover:bg-white/85">
                                <div class="flex items-start justify-between gap-3 border-b border-neutral-300/80 p-5">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-neutral-950 text-sm font-extrabold text-white">{{ strtoupper(substr($memberName, 0, 1)) }}</div>
                                        <div class="min-w-0">
                                            <h4 class="truncate text-sm font-bold text-neutral-950">{{ $memberName }}</h4>
                                            <p class="mt-0.5 truncate text-xs text-neutral-600">Kartu Anggota: <span class="font-mono font-semibold text-neutral-900">{{ $memberCard }}</span></p>
                                        </div>
                                    </div>
                                    <span class="shrink-0 rounded-full px-3 py-0.5 text-[11px] font-semibold border {{ $status === 'Lunas' ? 'bg-emerald-50 text-emerald-800 border-emerald-300' : ($status === 'Sebagian' ? 'bg-amber-50 text-amber-800 border-amber-300' : 'bg-rose-50 text-rose-800 border-rose-300') }}">{{ $status }}</span>
                                </div>

                                <div class="flex-1 space-y-4 p-5">
                                    <div>
                                        <p class="text-[11px] font-semibold text-neutral-500">Informasi Denda</p>
                                        <p class="mt-1 text-sm font-bold text-neutral-950">{{ $fine->jenis_denda }}</p>
                                        <p class="mt-0.5 text-xs text-neutral-700">{{ $bookTitle }}</p>
                                    </div>

                                    <div class="grid grid-cols-2 gap-3">
                                        <div class="fine-glass-pill rounded-xl p-3">
                                            <p class="text-[11px] font-medium text-neutral-500">Kode Transaksi</p>
                                            <p class="mt-1 truncate font-mono text-xs font-bold text-neutral-950">{{ $loan?->kode_transaksi ?? '-' }}</p>
                                        </div>
                                        <div class="fine-glass-pill rounded-xl p-3">
                                            <p class="text-[11px] font-medium text-neutral-500">Jenis Tagihan</p>
                                            <p class="mt-1 truncate text-xs font-bold text-neutral-950">{{ $fine->jenis_denda }}</p>
                                        </div>
                                    </div>

                                    <div class="rounded-xl border border-neutral-300/85 bg-white/80 p-4">
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="text-xs font-bold text-neutral-900">Ringkasan Pembayaran</p>
                                            <span class="font-mono text-[11px] font-bold text-neutral-700">{{ number_format($percentage, 0) }}% dibayar</span>
                                        </div>
                                        <div class="mt-2.5 h-2 overflow-hidden rounded-full bg-neutral-200">
                                            <div class="h-full rounded-full bg-emerald-600" style="width: {{ $percentage }}%"></div>
                                        </div>
                                        <div class="mt-4 grid grid-cols-2 gap-3">
                                            <div>
                                                <p class="text-[11px] font-medium text-neutral-500">Total Denda</p>
                                                <p class="mt-1 font-mono text-sm font-bold text-neutral-950">Rp {{ number_format($total, 0, ',', '.') }}</p>
                                            </div>
                                            <div>
                                                <p class="text-[11px] font-medium text-neutral-500">Sudah Dibayar</p>
                                                <p class="mt-1 font-mono text-sm font-bold text-emerald-700">Rp {{ number_format($dibayar, 0, ',', '.') }}</p>
                                            </div>
                                        </div>
                                        <div class="mt-3 flex items-center justify-between border-t border-dashed border-neutral-300 pt-3">
                                            <span class="text-xs font-bold text-neutral-900">Sisa Tagihan</span>
                                            <span class="font-mono text-base font-extrabold {{ $isPaidOff ? 'text-emerald-700' : 'text-rose-600' }}">Rp {{ number_format($sisaNominal, 0, ',', '.') }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between gap-3 border-t border-neutral-300/80 bg-white/50 px-5 py-4">
                                    @if ($isPaidOff)
                                        <p class="text-xs font-bold text-emerald-700">✓ Pembayaran selesai</p>
                                    @else
                                        <p class="text-xs font-medium text-neutral-600">Menunggu pembayaran</p>
                                        <button
                                            type="button"
                                            @click="openPay($event.currentTarget)"
                                            data-action="{{ route('fines.pay', $fine) }}"
                                            data-member="{{ $memberName }} ({{ $memberCard }})"
                                            data-fine-type="{{ $fine->jenis_denda }}"
                                            data-book="{{ $bookTitle }}"
                                            data-loan-code="{{ $loan?->kode_transaksi ?? '-' }}"
                                            data-total="Rp {{ number_format($total, 0, ',', '.') }}"
                                            data-paid="Rp {{ number_format($dibayar, 0, ',', '.') }}"
                                            data-remaining-formatted="Rp {{ number_format($sisaNominal, 0, ',', '.') }}"
                                            data-default-amount="{{ $sisaInput }}"
                                            data-max-amount="{{ $sisaInput }}"
                                            class="inline-flex items-center gap-1.5 rounded-full bg-neutral-950 px-4 py-2 text-xs font-semibold text-white transition hover:bg-neutral-800 cursor-pointer"
                                        >
                                            <span class="text-sm leading-none">+</span> Bayar Denda
                                        </button>
                                    @endif
                                </div>
                            </article>
                        @empty
                            <div class="fine-glass-subcard col-span-full rounded-2xl border-dashed px-5 py-14 text-center">
                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-white text-neutral-500 border border-neutral-300">
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h6l6 6v10a2 2 0 01-2 2z"/></svg>
                                </div>
                                <h4 class="mt-4 text-sm font-bold text-neutral-950">Data Denda Tidak Ditemukan</h4>
                                <p class="mt-1 text-xs text-neutral-500">Tidak ada transaksi yang sesuai dengan pencarian atau filter tersebut.</p>
                            </div>
                        @endforelse
                    </div>

                    @if ($fines->hasPages())
                        <div class="mt-6 border-t border-neutral-300/90 pt-5">{{ $fines->links() }}</div>
                    @endif
                @endif
            </div>
        </section>

        {{-- POP-UP LAYAR PENUH INPUT PEMBAYARAN DENDA --}}
        <div
            x-show="payOpen"
            x-cloak
            @click.self="closePay()"
            style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.65);"
            class="flex items-start sm:items-center justify-center p-4 sm:py-6"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-pay-fine-title"
        >
            <div class="fine-glass-card w-full max-w-2xl max-h-[90vh] flex flex-col my-auto rounded-2xl text-neutral-950 shadow-2xl overflow-hidden">
                <div class="flex items-start justify-between gap-4 shrink-0 border-b border-neutral-300/90 px-6 py-3.5 bg-white/60">
                    <div class="flex items-start gap-3">
                        <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-neutral-950 text-white">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
                            </svg>
                        </div>
                        <div>
                            <h3 id="modal-pay-fine-title" class="text-base font-bold text-neutral-950">
                                {{ __('Input Pembayaran Denda') }}
                            </h3>
                            <p class="text-xs text-neutral-600 mt-0.5">
                                {{ __('Catat pembayaran penuh atau sebagian sesuai sisa tagihan anggota') }} • Tanda <span class="font-bold text-rose-600">*</span> wajib diisi
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="closePay()"
                        aria-label="Tutup pop-up"
                        class="rounded-full p-1.5 text-neutral-500 hover:bg-neutral-200/80 hover:text-neutral-900 transition cursor-pointer"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-4">
                    <div class="fine-glass-pill flex flex-wrap items-center justify-between gap-2 rounded-xl px-4 py-2.5">
                        <span class="text-xs font-semibold text-neutral-900 flex items-center gap-2">
                            <span class="h-2 w-2 rounded-full bg-neutral-950"></span>
                            {{ __('Ringkasan Tagihan Transaksi') }}
                        </span>
                        <span class="text-xs font-mono font-bold text-neutral-950 bg-white px-3 py-1 rounded-lg border border-neutral-300" x-text="fine.loanCode"></span>
                    </div>

                    <div class="fine-glass-subcard rounded-2xl p-4 text-xs space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-neutral-600">{{ __('Anggota') }}</span>
                            <strong class="text-neutral-950" x-text="fine.member"></strong>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-neutral-200/80 pt-2">
                            <span class="text-neutral-600">{{ __('Jenis Denda') }}</span>
                            <strong class="text-neutral-900" x-text="fine.fineType"></strong>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-neutral-200/80 pt-2">
                            <span class="text-neutral-600">{{ __('Buku') }}</span>
                            <strong class="text-neutral-900 text-right" x-text="fine.book"></strong>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-rose-300 bg-rose-50/80 p-4 space-y-3">
                        <div class="grid grid-cols-2 gap-4 text-xs">
                            <div>
                                <p class="text-neutral-600">{{ __('Total Denda') }}</p>
                                <p class="mt-1 font-mono text-sm font-bold text-neutral-950" x-text="fine.total"></p>
                            </div>
                            <div>
                                <p class="text-neutral-600">{{ __('Sudah Dibayar') }}</p>
                                <p class="mt-1 font-mono text-sm font-bold text-emerald-700" x-text="fine.paid"></p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between border-t border-rose-300/80 pt-3">
                            <span class="text-xs font-bold text-rose-700">{{ __('Sisa Tagihan') }}</span>
                            <span class="font-mono text-xl font-extrabold tracking-tight text-rose-700" x-text="fine.remainingFormatted"></span>
                        </div>
                    </div>

                    <form id="payFineForm" x-ref="payForm" method="POST" :action="fine.action" @submit.prevent="submitPayment()" class="space-y-3">
                        @csrf
                        @method('PATCH')

                        <div class="flex items-center justify-between gap-2">
                            <label for="modalPayAmount" class="text-xs font-semibold text-neutral-900">
                                {{ __('Nominal Pembayaran') }} <span class="text-rose-600 font-bold">*</span>
                            </label>
                            <button
                                type="button"
                                @click="payAmount = String(fine.maxAmount); validateAmount()"
                                class="text-xs font-semibold text-neutral-950 underline underline-offset-2 hover:text-neutral-600 cursor-pointer"
                            >
                                {{ __('Isi lunas otomatis') }}
                            </button>
                        </div>

                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-sm font-mono font-bold text-neutral-500">Rp</span>
                            <input
                                type="number"
                                id="modalPayAmount"
                                x-ref="amountInput"
                                name="bayar"
                                x-model="payAmount"
                                @input="validateAmount()"
                                min="1"
                                :max="fine.maxAmount"
                                step="1"
                                required
                                placeholder="Masukkan nominal pembayaran"
                                class="fine-glass-input w-full rounded-xl py-2.5 pl-11 pr-4 text-base font-mono font-bold placeholder:font-sans placeholder:text-sm placeholder:font-normal placeholder:text-neutral-400 focus:outline-none transition"
                            >
                        </div>

                        <p x-show="amountError" x-cloak class="text-xs font-semibold text-rose-600">
                            {{ __('Nominal pembayaran harus lebih dari 0 dan tidak boleh melebihi sisa tagihan.') }}
                        </p>
                        <p class="text-xs text-neutral-600">
                            {{ __('Pembayaran dapat dilakukan penuh maupun sebagian sesuai sisa tagihan.') }}
                        </p>
                    </form>
                </div>

                <div class="shrink-0 flex flex-wrap items-center justify-between gap-3 border-t border-neutral-300/90 px-6 py-3.5 bg-white/60">
                    <span class="text-xs text-neutral-600">
                        {{ __('Maksimal bayar:') }} <strong class="font-mono text-neutral-950" x-text="fine.remainingFormatted"></strong>
                    </span>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="closePay()"
                            class="px-4 py-2 text-xs font-semibold text-neutral-800 bg-white border border-neutral-400 hover:bg-neutral-100 rounded-full transition cursor-pointer"
                        >
                            {{ __('Tutup') }}
                        </button>
                        <button
                            type="button"
                            @click="submitPayment()"
                            :disabled="submitting || !isValidAmount"
                            class="inline-flex items-center gap-1.5 rounded-full bg-neutral-950 px-5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-neutral-800 disabled:cursor-not-allowed disabled:opacity-50 transition cursor-pointer"
                        >
                            <span x-text="submitting ? 'Menyimpan...' : 'Simpan Pembayaran'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function finePaymentPage() {
            return {
                payOpen: false,
                submitting: false,
                amountError: false,
                isValidAmount: false,
                payAmount: '',
                previousFocus: null,
                fine: {
                    action: '',
                    member: '-',
                    fineType: '-',
                    loanCode: '-',
                    book: '-',
                    total: 'Rp 0',
                    paid: 'Rp 0',
                    remainingFormatted: 'Rp 0',
                    maxAmount: 0,
                },

                openPay(button) {
                    this.previousFocus = button;
                    this.fine = {
                        action: button.dataset.action || '',
                        member: button.dataset.member || '-',
                        fineType: button.dataset.fineType || '-',
                        loanCode: button.dataset.loanCode || '-',
                        book: button.dataset.book || '-',
                        total: button.dataset.total || 'Rp 0',
                        paid: button.dataset.paid || 'Rp 0',
                        remainingFormatted: button.dataset.remainingFormatted || 'Rp 0',
                        maxAmount: Number(button.dataset.maxAmount || 0),
                    };

                    this.payAmount = button.dataset.defaultAmount || '';
                    this.submitting = false;
                    this.validateAmount();
                    this.payOpen = true;
                    document.documentElement.style.overflow = 'hidden';
                    document.body.style.overflow = 'hidden';

                    this.$nextTick(() => {
                        if (this.$refs.amountInput) {
                            this.$refs.amountInput.focus();
                            this.$refs.amountInput.select();
                        }
                    });
                },

                closePay() {
                    this.payOpen = false;
                    this.amountError = false;
                    this.submitting = false;
                    this.payAmount = '';
                    document.documentElement.style.overflow = '';
                    document.body.style.overflow = '';

                    if (this.previousFocus) {
                        this.previousFocus.focus();
                        this.previousFocus = null;
                    }
                },

                validateAmount() {
                    const value = Number(this.payAmount);
                    const valid = this.payAmount !== '' && Number.isFinite(value) && value > 0 && value <= this.fine.maxAmount;
                    this.isValidAmount = valid;
                    this.amountError = !valid;
                    return valid;
                },

                async submitPayment() {
                    if (!this.validateAmount()) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Nominal tidak valid',
                            text: 'Masukkan nominal lebih dari Rp 0 dan tidak melebihi sisa tagihan.',
                            confirmButtonColor: '#e11d48',
                            customClass: {
                                popup: 'rounded-2xl',
                                confirmButton: 'rounded-xl px-4 py-2 text-xs font-semibold',
                            },
                        });
                        this.$refs.amountInput?.focus();
                        return;
                    }

                    const formattedAmount = 'Rp ' + Number(this.payAmount).toLocaleString('id-ID');
                    const confirmResult = await Swal.fire({
                        icon: 'question',
                        title: 'Konfirmasi Pembayaran',
                        html: `Catat pembayaran sebesar <strong>${formattedAmount}</strong> untuk <strong>${this.fine.member}</strong>?`,
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Simpan',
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

                    if (!confirmResult.isConfirmed) return;

                    this.submitting = true;
                    this.$refs.payForm?.submit();
                },
            };
        }

        document.addEventListener('DOMContentLoaded', () => {
            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Pembayaran berhasil diproses',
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
                    html: `{!! collect($errors->all())->map(fn ($e) => '<p class="text-left text-xs py-0.5">• ' . e($e) . '</p>')->implode('') !!}`,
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