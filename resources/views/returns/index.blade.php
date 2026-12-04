<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Pengembalian Buku
            </h2>
            <div class="flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('loans.index') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-white shadow-sm shadow-emerald-600/20 hover:bg-emerald-700 active:scale-[0.99] transition">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                    <span>Ke Halaman Peminjaman</span>
                </a>
                <a href="{{ route('fines.index') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-amber-600 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-white shadow-sm shadow-amber-600/20 hover:bg-amber-700 active:scale-[0.99] transition">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Ke Halaman Denda</span>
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
                        <h3 class="text-base font-bold text-slate-900">Proses Pengembalian Peminjaman Aktif</h3>
                        <p class="text-xs text-slate-500">Pilih kondisi fisik tiap eksemplar saat dikembalikan.</p>
                    </div>

                    <form method="GET" action="{{ route('returns.index') }}" class="flex gap-2">
                        <x-text-input type="text" name="search" value="{{ request('search') }}"
                                      placeholder="Cari kode transaksi atau anggota..." class="w-full sm:w-64 text-xs sm:text-sm" />
                        <x-secondary-button type="submit">Cari</x-secondary-button>
                    </form>
                </div>

                <div class="space-y-4">
                    @forelse ($activeLoans as $loan)
                        <div class="border border-gray-200 rounded-xl p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="font-semibold text-gray-900">{{ $loan->kode_transaksi }}</span>
                                    <span class="text-xs text-gray-500 ml-2">
                                        Anggota: <strong>{{ $loan->member?->user?->nama }}</strong> ({{ $loan->member?->no_kartu_member }})
                                    </span>
                                    <div class="text-xs text-gray-500 mt-0.5">
                                        Pinjam: {{ $loan->tgl_pinjam?->format('d/m/Y') }} •
                                        Jatuh Tempo: {{ $loan->tgl_jatuh_tempo?->format('d/m/Y') }}
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-50 text-amber-700">
                                    AKTIF
                                </span>
                            </div>

                            <form method="POST" action="{{ route('loans.return', $loan) }}" class="bg-gray-50 p-3.5 rounded-xl space-y-3">
                                @csrf
                                @foreach ($loan->details as $idx => $detail)
                                    @if ($detail->status === 'dipinjam')
                                        <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-center text-xs">
                                            <input type="hidden" name="items[{{ $idx }}][loan_detail_id]" value="{{ $detail->id }}">
                                            <div class="md:col-span-4 font-medium text-gray-800">
                                                {{ $detail->copy?->kode_barcode }} — {{ $detail->copy?->book?->judul }}
                                            </div>
                                            <div class="md:col-span-3">
                                                <select name="items[{{ $idx }}][status_penyelesaian]"
                                                        class="w-full border-gray-300 rounded-lg text-xs">
                                                    <option value="Dikembalikan Bagus">Dikembalikan Bagus</option>
                                                    <option value="Dikembalikan Rusak">Dikembalikan Rusak</option>
                                                    <option value="Dinyatakan Hilang">Dinyatakan Hilang</option>
                                                </select>
                                            </div>
                                            <div class="md:col-span-5">
                                                <x-text-input type="text" name="items[{{ $idx }}][catatan_kondisi]"
                                                              placeholder="Catatan kondisi (opsional)" class="w-full py-1.5 text-xs" />
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                                <div class="flex justify-end pt-1">
                                    <x-primary-button class="text-xs">Proses Pengembalian</x-primary-button>
                                </div>
                            </form>
                        </div>
                    @empty
                        <p class="text-center text-gray-500 py-8 text-sm">Tidak ada peminjaman aktif yang menunggu pengembalian.</p>
                    @endforelse
                </div>

                @if ($activeLoans->hasPages())
                    <div class="pt-2">
                        {{ $activeLoans->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>