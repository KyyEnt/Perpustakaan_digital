@php
    $authorNames = $book->authors->pluck('nama_penulis')->implode(', ');
@endphp

<div class="group relative flex h-full flex-col justify-between rounded-xl border border-slate-200 bg-white p-3 transition hover:border-blue-300 hover:shadow-md">
    <div>
        <div class="relative aspect-[3/4] w-full overflow-hidden rounded-lg bg-slate-100">
            @if($book->cover_image)
                <img src="{{ asset('storage/' . $book->cover_image) }}"
                     alt="{{ $book->judul }}"
                     class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
            @else
                <div class="flex h-full w-full flex-col items-center justify-center bg-gradient-to-br from-slate-100 to-slate-200 p-3 text-center">
                    <span class="line-clamp-3 text-xs font-bold text-slate-600">{{ $book->judul }}</span>
                    <span class="mt-1 text-[10px] text-slate-400">Tanpa Cover</span>
                </div>
            @endif

            {{-- Badge Pojok Kiri Atas (Mirip ID / Tag Promo di Screenshot) --}}
            <div class="absolute left-2 top-2 flex items-center gap-1">
                <span class="rounded bg-white/95 px-1.5 py-0.5 text-[10px] font-extrabold text-blue-700 shadow-2xs">
                    {{ $book->ebook ? 'E-BOOK' : 'RAK' }}
                </span>
            </div>

            {{-- Ikon Hati / Simpan Pojok Kanan Atas --}}
            <button type="button"
                    onclick="this.classList.toggle('text-rose-600'); this.classList.toggle('text-slate-700');"
                    class="absolute right-2 top-2 flex h-7 w-7 items-center justify-center rounded-full bg-white/90 text-slate-700 shadow-2xs transition hover:bg-white"
                    title="Tandai Buku">
                <svg class="h-4 w-4 fill-current" viewBox="0 0 24 24">
                    <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                </svg>
            </button>
        </div>

        {{-- Info Meta Kecil (Mirip Rating + Terjual di Screenshot) --}}
        <div class="mt-2.5 flex items-center gap-1 text-[11px] text-slate-500">
            <span class="text-amber-400">★</span>
            <span class="font-semibold text-slate-700">{{ $book->tahun_terbit }}</span>
            <span>•</span>
            <span class="truncate">{{ $book->total_dipinjam ?? 0 }}x dipinjam</span>
        </div>

        <p class="mt-0.5 line-clamp-1 text-[11px] text-slate-400">
            {{ $authorNames ?: 'Penulis tidak tercatat' }}
        </p>

        <h3 class="mt-0.5 line-clamp-2 min-h-[2.35rem] text-xs font-bold leading-snug text-slate-900">
            {{ $book->judul }}
        </h3>
    </div>

    <div class="mt-2.5 flex items-center justify-between gap-1 border-t border-slate-100 pt-2">
        @if($book->stok_tersedia > 0)
            <span class="text-xs font-extrabold text-slate-900">
                Stok {{ $book->stok_tersedia }}
            </span>
            <span class="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold text-rose-600">
                Tersedia
            </span>
        @else
            <span class="text-xs font-bold text-slate-400">Stok 0</span>
            <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-500">
                Habis
            </span>
        @endif

        <a href="{{ route('member.books.index', ['search' => $book->judul]) }}"
           class="text-[11px] font-bold text-blue-600 hover:underline">
            Detail
        </a>
    </div>
</div>