<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Manajemen Denda</h2>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('loans.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Peminjaman</a>
                <a href="{{ route('returns.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Pengembalian</a>
                <a href="{{ route('fines.index') }}" class="rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-200">Denda</a>
            </div>
        </div>
    </x-slot>

    <div
        x-data="finePaymentPage()"
        @keydown.escape.window="if (payOpen) closePay()"
        class="space-y-6 pb-6"
    >
        {{-- Notifikasi --}}
        @if (session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                <p class="font-bold">Pembayaran berhasil diproses</p>
                <p class="mt-1">{{ session('success') }}</p>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4">
                <p class="text-sm font-bold text-rose-800">Terjadi kesalahan</p>
                <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-rose-700">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Ringkasan --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-bold uppercase tracking-wide text-slate-600">Total Data Denda</p>
                <p class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900">{{ number_format($totalDataDenda, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-slate-500">Sesuai hasil pencarian/filter</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-bold uppercase tracking-wide text-slate-600">Total Tagihan</p>
                <p class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900">Rp {{ number_format($totalTagihan, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-slate-500">Akumulasi seluruh nominal denda</p>
            </div>
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-5 shadow-xs">
                <p class="text-xs font-bold uppercase tracking-wide text-emerald-800">Total Pemasukan</p>
                <p class="mt-2 text-2xl font-extrabold tracking-tight text-emerald-800">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-emerald-700">Termasuk pembayaran sebagian</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-bold uppercase tracking-wide text-slate-600">Sisa Tagihan</p>
                <p class="mt-2 text-2xl font-extrabold tracking-tight text-rose-600">Rp {{ number_format($sisaTagihan, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ number_format($jumlahLunas, 0, ',', '.') }} transaksi lunas</p>
            </div>
        </div>

        {{-- Pencarian member dan tombol tampilkan semua --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs sm:p-6">
            <div class="mb-4 border-b border-slate-100 pb-4">
                <h3 class="text-base font-bold text-slate-900">Cari Data Denda</h3>
                <p class="mt-0.5 text-xs text-slate-600">Masukkan nama atau nomor kartu member untuk melihat transaksi milik anggota tersebut.</p>
            </div>

            <form method="GET" action="{{ route('fines.index') }}" class="flex flex-col gap-3 md:flex-row">
                <div class="relative min-w-0 flex-1">
                    <svg class="absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="7" stroke-width="2"/><path stroke-linecap="round" stroke-width="2" d="m16 16 4 4"/>
                    </svg>
                    <input
                        type="text"
                        name="member"
                        value="{{ $memberSearch }}"
                        placeholder="Contoh: Ramdhan atau nomor kartu anggota..."
                        class="w-full rounded-xl border-slate-300 bg-slate-50 py-3 pl-11 pr-4 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:bg-white focus:ring-blue-600"
                    >
                </div>
                @if ($statusFilter !== '')
                    <input type="hidden" name="status_pembayaran" value="{{ $statusFilter }}">
                @endif
                <button type="submit" class="rounded-xl bg-blue-600 px-6 py-3 text-xs font-bold uppercase tracking-wider text-white transition hover:bg-blue-700 cursor-pointer">Cari Member</button>
                <a
                    href="{{ route('fines.index', ['tampilkan_semua' => 1, 'status_pembayaran' => $statusFilter ?: null]) }}"
                    class="rounded-xl border border-slate-300 bg-white px-6 py-3 text-center text-xs font-bold uppercase tracking-wider text-slate-700 transition hover:bg-slate-50"
                >
                    Tampilkan Semua
                </a>
                @if ($memberSearch !== '' || $showAll || $statusFilter !== '')
                    <a
                        href="{{ route('fines.index') }}"
                        class="rounded-xl border border-slate-300 bg-slate-100 px-5 py-3 text-center text-xs font-bold uppercase tracking-wider text-slate-700 transition hover:bg-slate-200"
                    >
                        Reset
                    </a>
                @endif
            </form>

            @if ($memberSearch !== '')
                <p class="mt-3 text-xs font-semibold text-blue-700">Hasil pencarian untuk: <span class="font-bold">{{ $memberSearch }}</span></p>
            @elseif ($showAll)
                <p class="mt-3 text-xs font-semibold text-emerald-700">Menampilkan seluruh transaksi denda.</p>
            @else
                <p class="mt-3 text-xs text-slate-500">Daftar transaksi belum ditampilkan. Cari member atau pilih “Tampilkan Semua”.</p>
            @endif
        </section>

        {{-- Daftar transaksi --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="flex flex-col gap-4 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Daftar Transaksi Denda</h3>
                    <p class="mt-0.5 text-xs text-slate-600">Rincian tagihan dan pembayaran anggota.</p>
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
                        class="rounded-xl border-slate-300 bg-slate-50 px-3 py-2.5 text-xs sm:text-sm font-medium text-slate-900 focus:border-blue-600 focus:bg-white focus:ring-blue-600"
                    >
                        <option value="">Semua Status</option>
                        <option value="Belum Bayar" @selected($statusFilter === 'Belum Bayar')>Belum Bayar</option>
                        <option value="Sebagian" @selected($statusFilter === 'Sebagian')>Sebagian</option>
                        <option value="Lunas" @selected($statusFilter === 'Lunas')>Lunas</option>
                    </select>
                    <button type="submit" class="rounded-xl border border-slate-300 bg-slate-100 px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-slate-800 transition hover:bg-slate-200 cursor-pointer">Filter</button>
                </form>
            </div>

            <div class="bg-slate-50/70 p-4 sm:p-6">
                @if (! $showAll && $memberSearch === '')
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-14 text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-50 text-blue-600">
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7" stroke-width="1.8"/><path stroke-linecap="round" stroke-width="1.8" d="m16 16 4 4"/></svg>
                        </div>
                        <h4 class="mt-4 text-sm font-bold text-slate-900">Pilih Data Member</h4>
                        <p class="mt-1 text-xs text-slate-500">Cari nama member atau tekan tombol Tampilkan Semua untuk melihat transaksi denda.</p>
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

                            <article class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs transition hover:border-blue-300">
                                <div class="flex items-start justify-between gap-3 border-b border-slate-100 p-5">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-sm font-extrabold text-blue-700">{{ strtoupper(substr($memberName, 0, 1)) }}</div>
                                        <div class="min-w-0">
                                            <h4 class="truncate text-sm font-bold text-slate-900">{{ $memberName }}</h4>
                                            <p class="mt-0.5 truncate text-xs text-slate-500">Kartu Anggota: <span class="font-mono font-semibold text-slate-700">{{ $memberCard }}</span></p>
                                        </div>
                                    </div>
                                    <span class="shrink-0 rounded-full px-3 py-1 text-[11px] font-bold {{ $status === 'Lunas' ? 'bg-emerald-100 text-emerald-800' : ($status === 'Sebagian' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800') }}">{{ $status }}</span>
                                </div>

                                <div class="flex-1 space-y-4 p-5">
                                    <div>
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Informasi Denda</p>
                                        <p class="mt-1.5 text-sm font-bold text-slate-900">{{ $fine->jenis_denda }}</p>
                                        <p class="mt-0.5 text-xs text-slate-600">{{ $bookTitle }}</p>
                                    </div>

                                    <div class="grid grid-cols-2 gap-3">
                                        <div class="rounded-xl border border-slate-200/80 bg-slate-50 p-3">
                                            <p class="text-[11px] font-semibold text-slate-500">Kode Transaksi</p>
                                            <p class="mt-1 truncate font-mono text-xs font-bold text-slate-900">{{ $loan?->kode_transaksi ?? '-' }}</p>
                                        </div>
                                        <div class="rounded-xl border border-slate-200/80 bg-slate-50 p-3">
                                            <p class="text-[11px] font-semibold text-slate-500">Jenis Tagihan</p>
                                            <p class="mt-1 truncate text-xs font-bold text-slate-900">{{ $fine->jenis_denda }}</p>
                                        </div>
                                    </div>

                                    <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="text-xs font-bold text-slate-700">Ringkasan Pembayaran</p>
                                            <span class="text-[11px] font-bold text-slate-600">{{ number_format($percentage, 0) }}% dibayar</span>
                                        </div>
                                        <div class="mt-2.5 h-2 overflow-hidden rounded-full bg-slate-200">
                                            <div class="h-full rounded-full bg-emerald-600" style="width: {{ $percentage }}%"></div>
                                        </div>
                                        <div class="mt-4 grid grid-cols-2 gap-3">
                                            <div>
                                                <p class="text-[11px] font-medium text-slate-500">Total Denda</p>
                                                <p class="mt-1 text-sm font-bold text-slate-900">Rp {{ number_format($total, 0, ',', '.') }}</p>
                                            </div>
                                            <div>
                                                <p class="text-[11px] font-medium text-slate-500">Sudah Dibayar</p>
                                                <p class="mt-1 text-sm font-bold text-emerald-700">Rp {{ number_format($dibayar, 0, ',', '.') }}</p>
                                            </div>
                                        </div>
                                        <div class="mt-3 flex items-center justify-between border-t border-dashed border-slate-200 pt-3">
                                            <span class="text-xs font-bold text-slate-700">Sisa Tagihan</span>
                                            <span class="text-base font-extrabold {{ $isPaidOff ? 'text-emerald-700' : 'text-rose-600' }}">Rp {{ number_format($sisaNominal, 0, ',', '.') }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/40 px-5 py-4">
                                    @if ($isPaidOff)
                                        <p class="text-xs font-bold text-emerald-700">✓ Pembayaran selesai</p>
                                    @else
                                        <p class="text-xs font-semibold text-slate-500">Menunggu pembayaran</p>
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
                                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-white transition hover:bg-emerald-700 cursor-pointer"
                                        >
                                            <span class="text-sm leading-none">+</span> Bayar Denda
                                        </button>
                                    @endif
                                </div>
                            </article>
                        @empty
                            <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-14 text-center">
                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h6l6 6v10a2 2 0 01-2 2z"/></svg>
                                </div>
                                <h4 class="mt-4 text-sm font-bold text-slate-900">Data Denda Tidak Ditemukan</h4>
                                <p class="mt-1 text-xs text-slate-500">Tidak ada transaksi yang sesuai dengan pencarian atau filter tersebut.</p>
                            </div>
                        @endforelse
                    </div>

                    @if ($fines->hasPages())
                        <div class="mt-6 border-t border-slate-200 pt-5">{{ $fines->links() }}</div>
                    @endif
                @endif
            </div>
        </section>

        {{-- POP-UP LAYAR PENUH INPUT PEMBAYARAN DENDA --}}
        <div
            x-show="payOpen"
            x-cloak
            @click.self="closePay()"
            style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99990; overflow-y: auto; background-color: rgba(2, 6, 23, 0.72);"
            class="flex items-start sm:items-center justify-center p-4 sm:py-6"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-pay-fine-title"
        >
            <div class="w-full max-w-2xl max-h-[90vh] flex flex-col my-auto rounded-2xl bg-white text-slate-900 shadow-2xl border border-slate-200/90 overflow-hidden">
                <div class="h-1.5 w-full shrink-0 bg-gradient-to-r from-emerald-500 via-teal-500 to-blue-600"></div>

                <div class="flex items-start justify-between gap-4 shrink-0 border-b border-slate-100 px-6 py-3.5 bg-slate-50/50">
                    <div class="flex items-start gap-3">
                        <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-200/80">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
                            </svg>
                        </div>
                        <div>
                            <h3 id="modal-pay-fine-title" class="text-base font-bold text-slate-900">
                                {{ __('Input Pembayaran Denda') }}
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                {{ __('Catat pembayaran penuh atau sebagian sesuai sisa tagihan anggota') }}
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="closePay()"
                        aria-label="Tutup pop-up"
                        class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition cursor-pointer"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-gradient-to-r from-emerald-50/90 to-teal-50/70 border border-emerald-200/70 px-4 py-2.5">
                        <span class="text-xs font-semibold text-emerald-950 flex items-center gap-2">
                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                            {{ __('Ringkasan Tagihan Transaksi') }}
                        </span>
                        <span class="text-xs font-mono font-bold text-emerald-800 bg-white/90 px-3 py-1 rounded-lg border border-emerald-200/60" x-text="fine.loanCode"></span>
                    </div>

                    <div class="rounded-2xl border border-slate-200/90 bg-slate-50/60 p-4 text-xs space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-slate-500">{{ __('Anggota') }}</span>
                            <strong class="text-slate-900" x-text="fine.member"></strong>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200/70 pt-2">
                            <span class="text-slate-500">{{ __('Jenis Denda') }}</span>
                            <strong class="text-slate-800" x-text="fine.fineType"></strong>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200/70 pt-2">
                            <span class="text-slate-500">{{ __('Buku') }}</span>
                            <strong class="text-slate-800 text-right" x-text="fine.book"></strong>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-rose-200 bg-rose-50/60 p-4 space-y-3">
                        <div class="grid grid-cols-2 gap-4 text-xs">
                            <div>
                                <p class="text-slate-500">{{ __('Total Denda') }}</p>
                                <p class="mt-1 text-sm font-bold text-slate-900" x-text="fine.total"></p>
                            </div>
                            <div>
                                <p class="text-slate-500">{{ __('Sudah Dibayar') }}</p>
                                <p class="mt-1 text-sm font-bold text-emerald-600" x-text="fine.paid"></p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between border-t border-rose-200/80 pt-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-rose-600">{{ __('Sisa Tagihan') }}</span>
                            <span class="text-xl font-extrabold tracking-tight text-rose-700" x-text="fine.remainingFormatted"></span>
                        </div>
                    </div>

                    <form id="payFineForm" x-ref="payForm" method="POST" :action="fine.action" @submit.prevent="submitPayment()" class="space-y-3">
                        @csrf
                        @method('PATCH')

                        <div class="flex items-center justify-between gap-2">
                            <label for="modalPayAmount" class="text-xs font-bold uppercase tracking-wider text-slate-700">
                                {{ __('Nominal Pembayaran') }}
                            </label>
                            <button
                                type="button"
                                @click="payAmount = String(fine.maxAmount); validateAmount()"
                                class="text-xs font-semibold text-emerald-600 hover:underline cursor-pointer"
                            >
                                {{ __('Isi lunas otomatis') }}
                            </button>
                        </div>

                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-sm font-bold text-slate-400">Rp</span>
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
                                class="w-full rounded-xl border-slate-300 bg-white py-3 pl-12 pr-4 text-base font-bold text-slate-900 shadow-sm placeholder:text-sm placeholder:font-normal placeholder:text-slate-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200"
                            >
                        </div>

                        <p x-show="amountError" x-cloak class="text-xs font-semibold text-rose-600">
                            {{ __('Nominal pembayaran harus lebih dari 0 dan tidak boleh melebihi sisa tagihan.') }}
                        </p>
                        <p class="text-xs text-slate-500">
                            {{ __('Pembayaran dapat dilakukan penuh maupun sebagian sesuai sisa tagihan.') }}
                        </p>
                    </form>
                </div>

                <div class="shrink-0 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-6 py-3.5 bg-slate-50/50">
                    <span class="text-xs text-slate-500">
                        {{ __('Maksimal bayar:') }} <strong class="font-mono text-slate-800" x-text="fine.remainingFormatted"></strong>
                    </span>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="closePay()"
                            class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-xl transition cursor-pointer"
                        >
                            {{ __('Tutup') }}
                        </button>
                        <button
                            type="button"
                            @click="submitPayment()"
                            :disabled="submitting || !isValidAmount"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-sm shadow-emerald-600/20 hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50 transition cursor-pointer"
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
                        cancelButtonColor: '#64748b',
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