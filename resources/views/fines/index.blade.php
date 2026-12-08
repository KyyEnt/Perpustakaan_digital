<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-lg font-bold text-slate-900">
                Denda Peminjaman
            </h2>
            <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                <a href="{{ route('loans.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-slate-700 hover:bg-slate-50">
                    Peminjaman
                </a>
                <a href="{{ route('returns.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-slate-700 hover:bg-slate-50">
                    Pengembalian
                </a>
                <a href="{{ route('fines.index') }}" class="rounded-lg bg-blue-600 px-3 py-1.5 text-white">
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
                    <h3 class="text-base font-bold text-slate-900">Daftar Denda Transaksi</h3>
                    <p class="text-xs text-slate-600 mt-0.5">Kelola pembayaran denda keterlambatan, kerusakan, atau kehilangan buku.</p>
                </div>

                <form method="GET" action="{{ route('fines.index') }}" class="flex flex-wrap gap-2">
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Cari anggota, buku, atau barcode..."
                           class="w-full sm:w-64 rounded-xl border-slate-300 bg-slate-50 text-xs sm:text-sm text-slate-900 focus:border-blue-600 focus:bg-white focus:ring-blue-600" />
                    <select name="status_pembayaran"
                            class="rounded-xl border-slate-300 bg-slate-50 text-xs sm:text-sm text-slate-900 focus:border-blue-600 focus:bg-white focus:ring-blue-600">
                        <option value="">Semua Status</option>
                        <option value="Belum Lunas" @selected(request('status_pembayaran') === 'Belum Lunas')>Belum Lunas</option>
                        <option value="Sebagian" @selected(request('status_pembayaran') === 'Sebagian')>Sebagian</option>
                        <option value="Lunas" @selected(request('status_pembayaran') === 'Lunas')>Lunas</option>
                    </select>
                    <button type="submit"
                            class="rounded-xl border border-slate-300 bg-slate-100 px-4 py-2 text-xs font-bold text-slate-800 hover:bg-slate-200 transition cursor-pointer">
                        Filter
                    </button>
                </form>
            </div>

            <div class="space-y-3">
                @forelse ($fines as $fine)
                    @php
                        $detail = $fine->returnDetail?->loanDetail;
                        $loan = $detail?->loan;
                        $member = $loan?->member;
                        $sisaNominal = max(0, (float) $fine->jumlah_denda - (float) $fine->jumlah_dibayar);
                        $sisaInput = max(1, (int) ceil($sisaNominal));
                        $isPaidOff = $fine->status_pembayaran === 'Lunas' || $sisaNominal <= 0;
                    @endphp

                    <div class="rounded-2xl border p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4 {{ $isPaidOff ? 'border-slate-200 bg-slate-50' : 'border-amber-300 bg-amber-50/50' }}">
                        <div class="space-y-1.5 text-xs">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-lg bg-slate-900 px-2.5 py-0.5 text-[11px] font-bold text-white">
                                    {{ $fine->jenis_denda }}
                                </span>
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold border {{ $isPaidOff ? 'border-emerald-300 bg-emerald-100 text-emerald-900' : 'border-amber-300 bg-white text-amber-900' }}">
                                    {{ $fine->status_pembayaran }}
                                </span>
                                @if ($loan)
                                    <span class="font-mono font-semibold text-slate-700">• {{ $loan->kode_transaksi }}</span>
                                @endif
                            </div>

                            <div class="text-slate-800">
                                Anggota: <strong>{{ $member?->user?->nama ?? '-' }}</strong> ({{ $member?->no_kartu_member ?? '-' }})
                                @if ($detail?->copy)
                                    • Buku: <strong>{{ $detail->copy->book?->judul ?? '-' }}</strong>
                                    <span class="font-mono text-slate-600">({{ $detail->copy->kode_barcode }})</span>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-slate-700">
                                <span>Total Denda: <strong class="text-slate-900">Rp {{ number_format((float) $fine->jumlah_denda, 0, ',', '.') }}</strong></span>
                                <span>Terbayar: <strong class="text-emerald-700">Rp {{ number_format((float) $fine->jumlah_dibayar, 0, ',', '.') }}</strong></span>
                                <span>Sisa: <strong class="{{ $sisaNominal > 0 ? 'text-rose-700' : 'text-slate-800' }}">Rp {{ number_format($sisaNominal, 0, ',', '.') }}</strong></span>
                            </div>
                        </div>

                        @unless ($isPaidOff)
                            <form method="POST" action="{{ route('fines.pay', $fine) }}" class="flex items-center gap-2 shrink-0">
                                @csrf
                                @method('PATCH')
                                <input type="number" name="bayar" min="1" step="1" value="{{ $sisaInput }}"
                                       placeholder="Nominal bayar"
                                       class="w-36 rounded-xl border-slate-300 bg-white py-1.5 px-3 text-xs font-semibold text-slate-900 focus:border-blue-600 focus:ring-blue-600" required>
                                <button type="submit"
                                        class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700 transition cursor-pointer">
                                    Bayar
                                </button>
                            </form>
                        @endunless
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 py-10 text-center text-sm text-slate-500">
                        Belum ada data denda.
                    </div>
                @endforelse
            </div>

            @if ($fines->hasPages())
                <div class="pt-2">
                    {{ $fines->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>