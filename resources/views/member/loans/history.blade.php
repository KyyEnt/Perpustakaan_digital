@php
    use App\Models\Category;
    use App\Models\Fine;
    use App\Models\Loan;
    use App\Models\Member;
    use Carbon\Carbon;
    use Illuminate\Support\Facades\Auth;

    $authUser = Auth::user();

    $member = $member ?? Member::query()
        ->with('user')
        ->where('user_id', $authUser->id)
        ->whereNull('deleted_at')
        ->first();

    $navCategories = $categories ?? Category::query()
        ->withCount(['books' => fn ($q) => $q->whereNull('books.deleted_at')])
        ->orderByDesc('books_count')
        ->get();

    $statusFilter = request('status', 'semua'); // semua | aktif | selesai
    $searchQuery = trim((string) request('q', ''));

    if (!isset($loans)) {
        $loansQuery = Loan::query()
            ->with([
                'details.copy.book.authors',
                'details.copy.rack',
                'details.returnDetail.fine',
            ])
            ->when($member, function ($q) use ($member) {
                $q->where('id_member', $member->id);
            }, function ($q) {
                $q->whereRaw('1 = 0');
            })
            ->when(in_array($statusFilter, ['aktif', 'selesai'], true), function ($q) use ($statusFilter) {
                $q->where('status', $statusFilter);
            })
            ->when($searchQuery !== '', function ($q) use ($searchQuery) {
                $q->where(function ($sub) use ($searchQuery) {
                    $sub->where('kode_transaksi', 'like', "%{$searchQuery}%")
                        ->orWhereHas('details.copy.book', function ($bq) use ($searchQuery) {
                            $bq->where('judul', 'like', "%{$searchQuery}%")
                                ->orWhere('isbn', 'like', "%{$searchQuery}%");
                        });
                });
            })
            ->orderByDesc('id');

        $loans = $loansQuery->get();
    }

    $allMemberLoans = $allMemberLoans ?? ($member
        ? Loan::query()->with('details.returnDetail.fine')->where('id_member', $member->id)->get()
        : collect());

    $activeLoansCount = $activeLoansCount ?? $allMemberLoans->where('status', 'aktif')->count();
    $completedLoansCount = $completedLoansCount ?? $allMemberLoans->where('status', 'selesai')->count();

    $finesCollection = $fines ?? ($member
        ? Fine::query()
            ->with(['returnDetail.loanDetail.loan', 'returnDetail.loanDetail.copy.book'])
            ->whereHas('returnDetail.loanDetail.loan', function ($q) use ($member) {
                $q->where('id_member', $member->id);
            })
            ->orderByDesc('id')
            ->get()
        : collect());

    $unpaidFinesTotal = $unpaidFinesTotal ?? (float) $finesCollection
        ->where('status_pembayaran', '!=', 'Lunas')
        ->sum(function ($fine) {
            return max(0, (float) $fine->jumlah_denda - (float) $fine->jumlah_dibayar);
        });

    $paidFinesTotal = $paidFinesTotal ?? (float) $finesCollection
        ->sum(fn ($fine) => (float) $fine->jumlah_dibayar);
@endphp

<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Peminjaman &amp; Denda | Pustaka.id Member</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="bg-slate-50/60 text-slate-800 antialiased">

    {{-- Top Utility Bar --}}
    <div class="border-b border-slate-100 bg-white">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-2 text-xs text-slate-500">
            <div class="flex flex-wrap items-center gap-2">
                @if($member)
                    <span class="rounded bg-blue-50 px-2 py-0.5 font-semibold text-blue-700">
                        {{ $member->no_kartu_member }}
                    </span>
                    <span>•</span>
                    <span>
                        Kuota Aktif: <strong class="text-slate-700">{{ $activeLoansCount }}/{{ $member->limit_pinjam_buku }}</strong>
                    </span>
                    @if($unpaidFinesTotal > 0)
                        <span>•</span>
                        <span class="font-semibold text-rose-600">
                            Sisa Denda: Rp{{ number_format($unpaidFinesTotal, 0, ',', '.') }}
                        </span>
                    @endif
                @endif
            </div>

            <div class="flex items-center gap-6 text-slate-500">
                <a href="{{ route('member.dashboard') }}" class="hover:text-blue-600">Beranda Member</a>
                <a href="{{ route('member.books.index') }}" class="hover:text-blue-600">Katalog Buku</a>
                <a href="{{ route('profile.edit') }}" class="hover:text-blue-600">Profil Member</a>
            </div>
        </div>
    </div>

    {{-- Main Sticky Header Ala Gramedia --}}
    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto max-w-7xl px-4 py-3">
            <div class="flex flex-wrap items-center gap-4">
                {{-- Logo --}}
                <a href="{{ route('member.dashboard') }}" class="flex shrink-0 items-center gap-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-600 text-lg font-black text-white">
                        P
                    </span>
                    <span class="text-xl font-extrabold tracking-tight text-slate-900">
                        Pustaka<span class="font-semibold text-blue-600">.id</span>
                    </span>
                </a>

                {{-- Dropdown Kategori --}}
                <div class="group relative shrink-0">
                    <button type="button"
                            class="flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        <span>Kategori</span>
                        <svg class="h-4 w-4 text-slate-500 transition group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div class="invisible absolute left-0 top-full z-50 mt-1 w-60 rounded-xl border border-slate-200 bg-white py-2 opacity-0 shadow-xl transition group-hover:visible group-hover:opacity-100">
                        <a href="{{ route('member.dashboard') }}"
                           class="block px-4 py-2 text-sm text-slate-700 hover:bg-blue-50 hover:text-blue-700">
                            Semua Kategori
                        </a>
                        @foreach($navCategories as $cat)
                            <a href="{{ route('member.dashboard', ['category' => $cat->id]) }}"
                               class="flex items-center justify-between px-4 py-2 text-sm text-slate-700 hover:bg-blue-50 hover:text-blue-700">
                                <span>{{ $cat->nama_kategori }}</span>
                                <span class="text-xs text-slate-400">{{ $cat->books_count }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                {{-- Search Riwayat Transaksi / Judul Buku --}}
                <form action="{{ route('member.loans.history') }}" method="GET" class="min-w-[230px] flex-1">
                    @if($statusFilter !== 'semua')
                        <input type="hidden" name="status" value="{{ $statusFilter }}">
                    @endif

                    <div class="relative flex items-center">
                        <svg class="pointer-events-none absolute left-4 h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z"/>
                        </svg>
                        <input type="text" name="q" value="{{ $searchQuery }}"
                               placeholder="Cari kode transaksi (PJM-...) atau judul buku..."
                               class="w-full rounded-full border border-slate-200 bg-white py-2.5 pl-11 pr-20 text-sm text-slate-800 placeholder-slate-400 focus:border-blue-500 focus:outline-none">

                        @if($searchQuery !== '' || $statusFilter !== 'semua')
                            <a href="{{ route('member.loans.history') }}"
                               class="absolute right-4 text-xs font-semibold text-blue-600 hover:underline">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>

                {{-- Aksi Kanan --}}
                <div class="flex shrink-0 items-center gap-2.5">
                    <a href="{{ route('member.dashboard') }}"
                       class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-bold text-slate-800 hover:bg-slate-50">
                        ← Beranda
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-bold text-white hover:bg-blue-700">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl space-y-8 px-4 py-6">

        {{-- 1. Hero Header Riwayat Peminjaman --}}
        <section class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            <div class="flex flex-col justify-between rounded-2xl bg-gradient-to-r from-blue-950 via-blue-800 to-indigo-700 p-6 text-white sm:p-8 lg:col-span-8">
                <div>
                    <span class="inline-block rounded-md bg-amber-400 px-2.5 py-1 text-[11px] font-extrabold text-slate-950">
                        RIWAYAT SIRKULASI MEMBER
                    </span>
                    <h1 class="mt-3 text-2xl font-black leading-tight sm:text-3xl">
                        Riwayat Peminjaman &amp; Status Denda
                    </h1>
                    <p class="mt-2 max-w-2xl text-sm text-blue-100">
                        Pantau transaksi peminjaman buku yang sedang aktif, tanggal jatuh tempo, status pengembalian eksemplar, serta rincian denda keterlambatan, kerusakan, atau kehilangan.
                    </p>
                </div>

                <div class="mt-5 flex flex-wrap items-center gap-3 text-xs">
                    @if($member)
                        <span class="rounded-lg bg-white/15 px-3 py-1.5 font-semibold">
                            Kartu: {{ $member->no_kartu_member }}
                        </span>
                        <span class="rounded-lg bg-white/15 px-3 py-1.5 font-semibold">
                            Batas Pinjam: {{ $member->limit_pinjam_buku }} Buku
                        </span>
                        <span class="rounded-lg bg-white/15 px-3 py-1.5 font-semibold">
                            Nama: {{ $authUser->nama }}
                        </span>
                    @endif
                </div>
            </div>

            {{-- Ringkasan Cepat (4 Kartu Mini) --}}
            <div class="grid grid-cols-2 gap-3 lg:col-span-4">
                <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-4">
                    <span class="text-[11px] font-bold uppercase text-slate-400">Pinjaman Aktif</span>
                    <p class="mt-2 text-2xl font-black text-blue-700">{{ $activeLoansCount }}</p>
                    <span class="text-[11px] text-slate-500">Transaksi berjalan</span>
                </div>

                <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-4">
                    <span class="text-[11px] font-bold uppercase text-slate-400">Selesai</span>
                    <p class="mt-2 text-2xl font-black text-emerald-600">{{ $completedLoansCount }}</p>
                    <span class="text-[11px] text-slate-500">Transaksi dikembalikan</span>
                </div>

                <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-4">
                    <span class="text-[11px] font-bold uppercase text-slate-400">Sisa Denda</span>
                    <p class="mt-2 text-lg font-black {{ $unpaidFinesTotal > 0 ? 'text-rose-600' : 'text-slate-900' }}">
                        Rp{{ number_format($unpaidFinesTotal, 0, ',', '.') }}
                    </p>
                    <span class="text-[11px] text-slate-500">Belum lunas / sebagian</span>
                </div>

                <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-4">
                    <span class="text-[11px] font-bold uppercase text-slate-400">Denda Dibayar</span>
                    <p class="mt-2 text-lg font-black text-slate-900">
                        Rp{{ number_format($paidFinesTotal, 0, ',', '.') }}
                    </p>
                    <span class="text-[11px] text-slate-500">Total terbayar</span>
                </div>
            </div>
        </section>

        {{-- 2. Filter Tab Status --}}
        <section class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('member.loans.history', array_filter(['q' => $searchQuery])) }}"
                   class="rounded-xl border px-4 py-2 text-xs font-bold transition {{ $statusFilter === 'semua' ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                    Semua ({{ $allMemberLoans->count() }})
                </a>
                <a href="{{ route('member.loans.history', array_filter(['status' => 'aktif', 'q' => $searchQuery])) }}"
                   class="rounded-xl border px-4 py-2 text-xs font-bold transition {{ $statusFilter === 'aktif' ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                    Aktif ({{ $activeLoansCount }})
                </a>
                <a href="{{ route('member.loans.history', array_filter(['status' => 'selesai', 'q' => $searchQuery])) }}"
                   class="rounded-xl border px-4 py-2 text-xs font-bold transition {{ $statusFilter === 'selesai' ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                    Selesai ({{ $completedLoansCount }})
                </a>
            </div>

            <a href="{{ route('member.books.index') }}" class="text-xs font-bold text-blue-600 hover:underline">
                + Cari Buku di Katalog
            </a>
        </section>

        {{-- 3. Daftar Transaksi Peminjaman --}}
        <section class="space-y-4">
            @forelse($loans as $loan)
                @php
                    $isActive = $loan->status === 'aktif';
                    $dueDate = $loan->tgl_jatuh_tempo ? Carbon::parse($loan->tgl_jatuh_tempo) : null;
                    $isOverdue = $isActive && $dueDate && $dueDate->isPast() && !$dueDate->isToday();
                    $isDueSoon = $isActive && $dueDate && !$isOverdue && Carbon::today()->diffInDays($dueDate, false) <= 2;

                    $loanFines = collect($loan->details ?? [])
                        ->map(fn ($d) => optional($d->returnDetail)->fine)
                        ->filter();
                @endphp

                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xs transition hover:border-blue-200">
                    {{-- Header Transaksi --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-3.5">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="text-sm font-black text-slate-900">
                                {{ $loan->kode_transaksi }}
                            </span>

                            @if($isActive)
                                <span class="rounded-full bg-blue-100 px-2.5 py-0.5 text-[11px] font-bold text-blue-700">
                                    Aktif Dipinjam
                                </span>
                            @else
                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                                    Selesai
                                </span>
                            @endif

                            @if($isOverdue)
                                <span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold text-rose-700">
                                    Terlambat Jatuh Tempo
                                </span>
                            @elseif($isDueSoon)
                                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                                    Mendekati Jatuh Tempo
                                </span>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-4 text-xs text-slate-500">
                            <span>Pinjam: <strong class="text-slate-700">{{ \Carbon\Carbon::parse($loan->tgl_pinjam)->translatedFormat('d M Y') }}</strong></span>
                            <span>Jatuh Tempo: <strong class="{{ $isOverdue ? 'text-rose-600' : 'text-slate-700' }}">{{ $dueDate ? $dueDate->translatedFormat('d M Y') : '-' }}</strong></span>
                            <span>Kembali: <strong class="text-slate-700">{{ $loan->tgl_kembali ? \Carbon\Carbon::parse($loan->tgl_kembali)->translatedFormat('d M Y') : 'Belum kembali' }}</strong></span>
                        </div>
                    </div>

                    {{-- Detail Eksemplar Buku dalam Transaksi --}}
                    <div class="divide-y divide-slate-100 px-5">
                        @forelse($loan->details ?? [] as $detail)
                            @php
                                $copy = $detail->copy ?? null;
                                $book = $copy->book ?? null;
                                $authorNames = $book && $book->authors ? $book->authors->pluck('nama_penulis')->implode(', ') : 'Penulis tidak tercatat';
                                $rackName = $copy && $copy->rack ? ($copy->rack->kode_rak . ' - ' . $copy->rack->nama_rak) : null;
                                $returnDetail = $detail->returnDetail ?? null;
                                $itemFine = $returnDetail->fine ?? null;
                            @endphp

                            <div class="flex flex-col gap-4 py-4 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex items-start gap-3.5">
                                    <div class="h-20 w-14 shrink-0 overflow-hidden rounded-lg border border-slate-200 bg-slate-100">
                                        @if($book && $book->cover_image)
                                            <img src="{{ asset('storage/' . $book->cover_image) }}"
                                                 alt="{{ $book->judul }}"
                                                 class="h-full w-full object-cover">
                                        @else
                                            <div class="flex h-full w-full items-center justify-center p-1 text-center text-[10px] font-semibold text-slate-400">
                                                No Cover
                                            </div>
                                        @endif
                                    </div>

                                    <div>
                                        <p class="text-[11px] font-medium text-slate-400">{{ $authorNames }}</p>
                                        <h3 class="text-sm font-bold text-slate-900">
                                            {{ $book->judul ?? 'Judul buku tidak tersedia' }}
                                        </h3>

                                        <div class="mt-1.5 flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
                                            @if($copy && $copy->kode_barcode)
                                                <span class="rounded bg-slate-100 px-2 py-0.5 font-mono font-semibold text-slate-700">
                                                    Barcode: {{ $copy->kode_barcode }}
                                                </span>
                                            @endif
                                            @if($rackName)
                                                <span>Rak: <strong class="text-slate-700">{{ $rackName }}</strong></span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                                    @if($detail->status === 'dipinjam')
                                        <span class="rounded-lg bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-700">
                                            Status: Dipinjam
                                        </span>
                                    @else
                                        <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700">
                                            Status: Dikembalikan
                                        </span>
                                    @endif

                                    @if($returnDetail && $returnDetail->status_penyelesaian)
                                        <span class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                            {{ $returnDetail->status_penyelesaian }}
                                        </span>
                                    @endif

                                    @if($itemFine)
                                        @php
                                            $sisaItem = max(0, (float) $itemFine->jumlah_denda - (float) $itemFine->jumlah_dibayar);
                                        @endphp
                                        <span class="rounded-lg px-2.5 py-1 text-xs font-bold {{ $itemFine->status_pembayaran === 'Lunas' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700' }}">
                                            Denda {{ $itemFine->jenis_denda }}: Rp{{ number_format((float) $itemFine->jumlah_denda, 0, ',', '.') }}
                                            ({{ $itemFine->status_pembayaran }}{{ $sisaItem > 0 ? ', sisa Rp' . number_format($sisaItem, 0, ',', '.') : '' }})
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="py-4 text-xs text-slate-500">
                                Tidak ada rincian eksemplar pada transaksi ini.
                            </div>
                        @endforelse
                    </div>

                    {{-- Footer Info Denda Transaksi Jika Ada --}}
                    @if($loanFines->isNotEmpty())
                        <div class="border-t border-rose-100 bg-rose-50/50 px-5 py-2.5 text-xs text-rose-800">
                            @foreach($loanFines as $lf)
                                <div class="flex flex-wrap items-center justify-between gap-2 py-0.5">
                                    <span>
                                        <strong>{{ $lf->jenis_denda }}</strong> — {{ $lf->keterangan ?: 'Catatan denda perpustakaan' }}
                                    </span>
                                    <span class="font-bold">
                                        Total: Rp{{ number_format((float) $lf->jumlah_denda, 0, ',', '.') }} • Dibayar: Rp{{ number_format((float) $lf->jumlah_dibayar, 0, ',', '.') }} • {{ $lf->status_pembayaran }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                    <p class="text-sm font-bold text-slate-800">Belum ada riwayat peminjaman</p>
                    <p class="mt-1 text-xs text-slate-500">
                        Transaksi peminjaman buku milik akun membermu akan muncul di halaman ini.
                    </p>
                    <a href="{{ route('member.books.index') }}"
                       class="mt-4 inline-block rounded-lg bg-blue-600 px-4 py-2 text-xs font-bold text-white hover:bg-blue-700">
                        Jelajahi Katalog Buku
                    </a>
                </div>
            @endforelse
        </section>

        {{-- 4. Rekap Rincian Denda Member --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900">Rekap Denda Anggota</h2>
                    <p class="text-xs text-slate-500">Daftar seluruh denda dari transaksi peminjaman kamu.</p>
                </div>
                <span class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-700">
                    Total Sisa Belum Dibayar: Rp{{ number_format($unpaidFinesTotal, 0, ',', '.') }}
                </span>
            </div>

            @if($finesCollection->isEmpty())
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-6 text-center text-xs text-slate-500">
                    Tidak ada catatan denda pada akun member ini.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 text-[11px] font-extrabold uppercase text-slate-400">
                                <th class="py-2.5 pr-4">Kode Transaksi</th>
                                <th class="py-2.5 pr-4">Buku</th>
                                <th class="py-2.5 pr-4">Jenis</th>
                                <th class="py-2.5 pr-4">Jumlah Denda</th>
                                <th class="py-2.5 pr-4">Dibayar</th>
                                <th class="py-2.5 pr-4">Sisa</th>
                                <th class="py-2.5">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($finesCollection as $fine)
                                @php
                                    $detailP = $fine->returnDetail->loanDetail ?? null;
                                    $trx = $detailP->loan ?? null;
                                    $bk = $detailP->copy->book ?? null;
                                    $sisa = max(0, (float) $fine->jumlah_denda - (float) $fine->jumlah_dibayar);
                                @endphp
                                <tr class="text-slate-700">
                                    <td class="py-3 pr-4 font-bold text-slate-900">{{ $trx->kode_transaksi ?? '-' }}</td>
                                    <td class="py-3 pr-4">{{ $bk->judul ?? '-' }}</td>
                                    <td class="py-3 pr-4 font-semibold">{{ $fine->jenis_denda }}</td>
                                    <td class="py-3 pr-4 font-semibold">Rp{{ number_format((float) $fine->jumlah_denda, 0, ',', '.') }}</td>
                                    <td class="py-3 pr-4 text-emerald-700">Rp{{ number_format((float) $fine->jumlah_dibayar, 0, ',', '.') }}</td>
                                    <td class="py-3 pr-4 font-bold {{ $sisa > 0 ? 'text-rose-600' : 'text-slate-500' }}">
                                        Rp{{ number_format($sisa, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3">
                                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $fine->status_pembayaran === 'Lunas' ? 'bg-emerald-100 text-emerald-800' : ($fine->status_pembayaran === 'Sebagian' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                                            {{ $fine->status_pembayaran }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

    </main>

    {{-- Footer --}}
    <footer class="mt-10 border-t border-slate-200 bg-white pt-8 pb-7 text-xs text-slate-500">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-4 sm:flex-row">
            <div class="flex items-center gap-2">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-600 text-xs font-black text-white">P</span>
                <span class="font-extrabold text-slate-900">Pustaka<span class="text-blue-600">.id</span></span>
            </div>
            <p>© {{ date('Y') }} Perpustakaan Digital • Riwayat Peminjaman Khusus Member</p>
        </div>
    </footer>

</body>
</html>