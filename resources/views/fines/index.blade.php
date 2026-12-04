<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Denda Peminjaman
            </h2>
            <div class="flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('loans.index') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-white shadow-sm shadow-emerald-600/20 hover:bg-emerald-700 active:scale-[0.99] transition">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                    <span>Ke Halaman Peminjaman</span>
                </a>
                <a href="{{ route('returns.index') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-white shadow-sm shadow-indigo-600/20 hover:bg-indigo-700 active:scale-[0.99] transition">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
                    </svg>
                    <span>Ke Halaman Pengembalian</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-xl border border-slate-200/80 p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Daftar Denda Transaksi</h3>
                        <p class="text-xs text-slate-500">Kelola denda keterlambatan, kerusakan, atau kehilangan buku.</p>
                    </div>

                    <form method="GET" action="{{ route('fines.index') }}" class="flex flex-wrap gap-2">
                        <x-text-input type="text" name="search" value="{{ request('search') }}"
                                      placeholder="Cari anggota atau barcode..." class="w-full sm:w-56 text-xs sm:text-sm" />
                        <select name="status_pembayaran" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                            <option value="">Semua Status</option>
                            <option value="Belum Lunas" @selected(request('status_pembayaran') === 'Belum Lunas')>Belum Lunas</option>
                            <option value="Sebagian" @selected(request('status_pembayaran') === 'Sebagian')>Sebagian</option>
                            <option value="Lunas" @selected(request('status_pembayaran') === 'Lunas')>Lunas</option>
                        </select>
                        <x-secondary-button type="submit">Filter</x-secondary-button>
                    </form>
                </div>

                <div class="space-y-3">
                    @forelse ($fines as $fine)
                        @php
                            $detail = $fine->returnDetail?->loanDetail;
                            $loan = $detail?->loan;
                            $member = $loan?->member;
                            $sisa = max(1, (int) ceil((float) $fine->jumlah_denda - (float) $fine->jumlah_dibayar));
                        @endphp

                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 text-xs bg-rose-50/50 border border-rose-200/70 p-4 rounded-xl">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-rose-800">{{ $fine->jenis_denda }}</span>
                                    <span class="px-2 py-0.5 rounded-full bg-white border text-[11px] font-semibold text-slate-700">
                                        {{ $fine->status_pembayaran }}
                                    </span>
                                    @if ($loan)
                                        <span class="text-slate-500">• Transaksi: <strong>{{ $loan->kode_transaksi }}</strong></span>
                                    @endif
                                </div>
                                <div class="text-slate-700">
                                    Anggota: <strong>{{ $member?->user?->nama ?? '-' }}</strong> ({{ $member?->no_kartu_member ?? '-' }})
                                    @if ($detail?->copy)
                                        • Buku: <strong>{{ $detail->copy->book?->judul }}</strong> ({{ $detail->copy->kode_barcode }})
                                    @endif
                                </div>
                                <div class="text-slate-600">
                                    Denda: <strong>Rp {{ number_format($fine->jumlah_denda, 0, ',', '.') }}</strong>
                                    • Dibayar: <strong>Rp {{ number_format((float) $fine->jumlah_dibayar, 0, ',', '.') }}</strong>
                                </div>
                            </div>

                            @if ($fine->status_pembayaran !== 'Lunas')
                                <form method="POST" action="{{ route('fines.pay', $fine) }}" class="flex items-center gap-2 shrink-0">
                                    @csrf
                                    @method('PATCH')
                                    <input type="number" name="bayar" min="1" step="1" value="{{ $sisa }}"
                                           placeholder="Nominal bayar"
                                           class="w-32 py-1.5 px-2.5 text-xs bg-white border-gray-300 rounded-lg" required>
                                    <button type="submit" class="px-3.5 py-1.5 bg-emerald-600 text-white rounded-lg font-semibold hover:bg-emerald-700 transition cursor-pointer">
                                        Bayar
                                    </button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-center text-gray-500 py-8 text-sm">Belum ada data denda.</p>
                    @endforelse
                </div>

                @if ($fines->hasPages())
                    <div class="pt-2">
                        {{ $fines->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>