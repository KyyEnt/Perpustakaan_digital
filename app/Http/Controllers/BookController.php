<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Publisher;
use App\Models\Rack;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookController extends Controller
{
    public function index(Request $request): View
    {
        $query = Book::query()
            ->with(['authors', 'publisher', 'categories'])
            ->withCount('copies')
            ->latest('id');

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($q) use ($search): void {
                $q->where('judul', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%")
                    ->orWhereHas('authors', fn ($a) => $a->where('nama_penulis', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('category_id')) {
            $query->whereHas('categories', fn ($c) => $c->where('categories.id', (int) $request->input('category_id')));
        }

        $books = $query->paginate(10)->withQueryString();
        $categories = Category::query()->orderBy('nama_kategori')->get();

        return view('books.index', compact('books', 'categories'));
    }

    public function create(): View
    {
        $authors = Author::query()->orderBy('nama_penulis')->get();
        $publishers = Publisher::query()->orderBy('nama_penerbit')->get();
        $categories = Category::query()->orderBy('nama_kategori')->get();

        return view('books.create', compact('authors', 'publishers', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            [
                'judul' => ['required', 'string', 'max:255'],
                'isbn' => ['nullable', 'string', 'max:100', Rule::unique('books', 'isbn')],
                'tahun_terbit' => ['nullable', 'integer', 'min:1000', 'max:' . (date('Y') + 1)],
                'publisher_id' => ['nullable', 'integer', Rule::exists('publishers', 'id')],
                'edisi' => ['nullable', 'string', 'max:100'],
                'jumlah_halaman' => ['nullable', 'integer', 'min:1'],
                'bahasa' => ['nullable', 'string', 'max:100'],
                'sinopsis' => ['nullable', 'string'],
                'author_ids' => ['nullable', 'array'],
                'author_ids.*' => ['integer', Rule::exists('authors', 'id')],
                'category_ids' => ['required', 'array', 'min:1'],
                'category_ids.*' => ['integer', Rule::exists('categories', 'id')],
                'cover_image' => ['nullable', 'image', 'max:2048'],
            ],
            [],
            [
                'judul' => 'judul buku',
                'category_ids' => 'kategori buku',
                'author_ids' => 'penulis buku',
                'publisher_id' => 'penerbit',
                'tahun_terbit' => 'tahun terbit',
                'jumlah_halaman' => 'jumlah halaman',
            ]
        );

        $coverPath = null;
        if ($request->hasFile('cover_image')) {
            $coverPath = $request->file('cover_image')->store('covers', 'public');
        }

        DB::transaction(function () use ($validated, $coverPath): void {
            $book = Book::query()->create([
                'judul' => $validated['judul'],
                'isbn' => $validated['isbn'] ?? null,
                'tahun_terbit' => $validated['tahun_terbit'] ?? null,
                'publisher_id' => isset($validated['publisher_id']) ? (int) $validated['publisher_id'] : null,
                'edisi' => $validated['edisi'] ?? null,
                'jumlah_halaman' => $validated['jumlah_halaman'] ?? null,
                'bahasa' => $validated['bahasa'] ?? null,
                'sinopsis' => $validated['sinopsis'] ?? null,
                'cover_image' => $coverPath,
                'total_stok' => 0,
                'stok_tersedia' => 0,
            ]);

            if (! empty($validated['author_ids'])) {
                $book->authors()->sync($validated['author_ids']);
            }

            if (! empty($validated['category_ids'])) {
                $book->categories()->sync($validated['category_ids']);
            }
        });

        return redirect()
            ->route('books.index')
            ->with('success', 'Data buku baru berhasil ditambahkan.');
    }

    public function show(Request $request, Book $book): View
    {
        $book->load(['authors', 'publisher', 'categories']);
        $racks = Rack::query()->orderBy('kode_rak')->get();

        $allBookCopies = BookCopy::query()
            ->with('rack')
            ->where('id_buku', $book->id)
            ->orderBy('id')
            ->get();

        $copiesGroupedByStatus = $allBookCopies->groupBy('status');
        $copiesGroupedByRack = $allBookCopies->groupBy(fn ($copy) => $copy->rack?->kode_rak ?? 'Tanpa Rak');

        $copiesQuery = BookCopy::query()
            ->with('rack')
            ->where('id_buku', $book->id)
            ->orderByDesc('id');

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $copiesQuery->where(function ($q) use ($search): void {
                $q->where('kode_barcode', 'like', "%{$search}%")
                    ->orWhereHas('rack', fn ($r) => $r->where('kode_rak', 'like', "%{$search}%")
                        ->orWhere('nama_rak', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status')) {
            $copiesQuery->where('status', (string) $request->string('status'));
        }

        $copies = $copiesQuery->paginate(10)->withQueryString();

        $letters = $this->generateLettersFromTitle($book->judul);
        $isbnDigits = $this->generateDigitsFromIsbn($book->isbn);
        $prefixKey = "{$letters}-{$isbnDigits}-B{$book->id}";

        $maxSeq = 0;
        foreach ($allBookCopies as $copy) {
            if (preg_match('/^([A-Za-z]+)-([0-9]+)-B(\d+)-(\d+)/', (string) $copy->kode_barcode, $matches)) {
                $num = (int) $matches[4];
                if ($num > $maxSeq) {
                    $maxSeq = $num;
                }
            } elseif (preg_match('/^([A-Za-z]+)-([0-9]+)-(\d+)/', (string) $copy->kode_barcode, $matches)) {
                $num = (int) $matches[3];
                if ($num > $maxSeq) {
                    $maxSeq = $num;
                }
            }
        }

        $nextStartNumber = $maxSeq + 1;

        return view('books.show', compact(
            'book',
            'racks',
            'copies',
            'copiesGroupedByStatus',
            'copiesGroupedByRack',
            'letters',
            'isbnDigits',
            'prefixKey',
            'nextStartNumber'
        ));
    }

    public function edit(Book $book): View
    {
        $book->load(['authors', 'categories']);
        $authors = Author::query()->orderBy('nama_penulis')->get();
        $publishers = Publisher::query()->orderBy('nama_penerbit')->get();
        $categories = Category::query()->orderBy('nama_kategori')->get();

        return view('books.edit', compact('book', 'authors', 'publishers', 'categories'));
    }

    public function update(Request $request, Book $book): RedirectResponse
    {
        $validated = $request->validate(
            [
                'judul' => ['required', 'string', 'max:255'],
                'isbn' => ['nullable', 'string', 'max:100', Rule::unique('books', 'isbn')->ignore($book->id)],
                'tahun_terbit' => ['nullable', 'integer', 'min:1000', 'max:' . (date('Y') + 1)],
                'publisher_id' => ['nullable', 'integer', Rule::exists('publishers', 'id')],
                'edisi' => ['nullable', 'string', 'max:100'],
                'jumlah_halaman' => ['nullable', 'integer', 'min:1'],
                'bahasa' => ['nullable', 'string', 'max:100'],
                'sinopsis' => ['nullable', 'string'],
                'author_ids' => ['nullable', 'array'],
                'author_ids.*' => ['integer', Rule::exists('authors', 'id')],
                'category_ids' => ['required', 'array', 'min:1'],
                'category_ids.*' => ['integer', Rule::exists('categories', 'id')],
                'cover_image' => ['nullable', 'image', 'max:2048'],
            ],
            [],
            [
                'judul' => 'judul buku',
                'category_ids' => 'kategori buku',
                'author_ids' => 'penulis buku',
                'publisher_id' => 'penerbit',
                'tahun_terbit' => 'tahun terbit',
                'jumlah_halaman' => 'jumlah halaman',
            ]
        );

        $coverPath = $book->cover_image;
        if ($request->hasFile('cover_image')) {
            if ($coverPath && Storage::disk('public')->exists($coverPath)) {
                Storage::disk('public')->delete($coverPath);
            }
            $coverPath = $request->file('cover_image')->store('covers', 'public');
        }

        DB::transaction(function () use ($book, $validated, $coverPath): void {
            $book->update([
                'judul' => $validated['judul'],
                'isbn' => $validated['isbn'] ?? null,
                'tahun_terbit' => $validated['tahun_terbit'] ?? null,
                'publisher_id' => isset($validated['publisher_id']) ? (int) $validated['publisher_id'] : null,
                'edisi' => $validated['edisi'] ?? null,
                'jumlah_halaman' => $validated['jumlah_halaman'] ?? null,
                'bahasa' => $validated['bahasa'] ?? null,
                'sinopsis' => $validated['sinopsis'] ?? null,
                'cover_image' => $coverPath,
            ]);

            $book->authors()->sync($validated['author_ids'] ?? []);
            $book->categories()->sync($validated['category_ids'] ?? []);
        });

        return redirect()
            ->route('books.show', $book)
            ->with('success', 'Data buku berhasil diperbarui.');
    }

    public function destroy(Book $book): RedirectResponse
    {
        try {
            $coverPath = $book->cover_image;

            DB::transaction(function () use ($book): void {
                $book->copies()->delete();
                $book->delete();
            });

            if ($coverPath && Storage::disk('public')->exists($coverPath)) {
                Storage::disk('public')->delete($coverPath);
            }
        } catch (QueryException) {
            return redirect()
                ->route('books.index')
                ->with('error', 'Buku tidak dapat dihapus karena eksemplarnya masih tercatat pada transaksi peminjaman.');
        }

        return redirect()
            ->route('books.index')
            ->with('success', 'Data buku dan eksemplarnya berhasil dihapus.');
    }

    public function bulkStoreCopies(Request $request, Book $book): RedirectResponse
    {
        $validated = $request->validate([
            'id_rak' => ['required', 'integer', Rule::exists('rak_buku', 'id')],
            'jumlah_stok' => ['required', 'integer', 'min:1', 'max:2000'],
            'kondisi' => ['required', Rule::in(['Bagus', 'Rusak', 'Hilang'])],
            'status' => ['required', Rule::in(['Tersedia', 'Dipinjam', 'Perawatan'])],
        ]);

        $rackId = (int) $validated['id_rak'];
        $quantity = (int) $validated['jumlah_stok'];
        $kondisi = (string) $validated['kondisi'];
        $status = (string) $validated['status'];

        $letters = $this->generateLettersFromTitle($book->judul);
        $isbnDigits = $this->generateDigitsFromIsbn($book->isbn);

        $lastCopy = BookCopy::query()
            ->where('id_buku', $book->id)
            ->orderByDesc('id')
            ->first();

        if ($lastCopy && preg_match('/^([A-Z]+)-([0-9]+)-B(\d+)-(\d+)$/', $lastCopy->kode_barcode, $matches)) {
            $startNumber = (int) $matches[4] + 1;
        } elseif ($lastCopy && preg_match('/^([A-Z]+)-([0-9]+)-(\d+)$/', $lastCopy->kode_barcode, $matches)) {
            $startNumber = (int) $matches[3] + 1;
        } else {
            $startNumber = 1;
        }

        $barcodes = [];
        for ($i = 0; $i < $quantity; $i++) {
            $seq = $startNumber + $i;
            $barcodes[] = sprintf('%s-%s-B%d-%04d', $letters, $isbnDigits, $book->id, $seq);
        }

        $existingBarcodes = BookCopy::query()
            ->whereIn('kode_barcode', $barcodes)
            ->pluck('kode_barcode')
            ->all();

        if ($existingBarcodes !== []) {
            $sample = implode(', ', array_slice($existingBarcodes, 0, 5));

            return redirect()
                ->route('books.show', $book)
                ->withInput()
                ->with('center_notification_title', 'Barcode Bentrok')
                ->with('center_notification', "Gagal generate karena beberapa barcode sudah ada: {$sample}.");
        }

        $rows = [];
        foreach ($barcodes as $code) {
            $rows[] = [
                'id_buku' => $book->id,
                'id_rak' => $rackId,
                'kode_barcode' => $code,
                'kondisi' => $kondisi,
                'status' => $status,
            ];
        }

        DB::transaction(function () use ($rows, $book): void {
            foreach (array_chunk($rows, 200) as $chunk) {
                BookCopy::query()->insert($chunk);
            }
            $this->syncBookStock((int) $book->id);
        });

        $firstCode = $barcodes[0];
        $lastCode = $barcodes[count($barcodes) - 1];

        return redirect()
            ->route('books.show', $book)
            ->with('success', "{$quantity} eksemplar berhasil ditambahkan ({$firstCode} s.d. {$lastCode}).");
    }

    public function updateCopy(Request $request, Book $book, BookCopy $copy): RedirectResponse
    {
        if ((int) $copy->id_buku !== (int) $book->id) {
            abort(404);
        }

        $validated = $request->validate([
            'id_rak' => ['required', 'integer', Rule::exists('rak_buku', 'id')],
            'kode_barcode' => ['required', 'string', 'max:255', Rule::unique('eksemplar_buku', 'kode_barcode')->ignore($copy->id)],
            'kondisi' => ['required', Rule::in(['Bagus', 'Rusak', 'Hilang'])],
            'status' => ['required', Rule::in(['Tersedia', 'Dipinjam', 'Perawatan'])],
        ]);

        DB::transaction(function () use ($copy, $validated, $book): void {
            $copy->update($validated);
            $this->syncBookStock((int) $book->id);
        });

        return redirect()
            ->route('books.show', $book)
            ->with('success', 'Data eksemplar buku berhasil diperbarui.');
    }

    public function destroyCopy(Book $book, BookCopy $copy): RedirectResponse
    {
        if ((int) $copy->id_buku !== (int) $book->id) {
            abort(404);
        }

        try {
            DB::transaction(function () use ($copy, $book): void {
                $copy->delete();
                $this->syncBookStock((int) $book->id);
            });
        } catch (QueryException) {
            return redirect()
                ->route('books.show', $book)
                ->with('center_notification_title', 'Eksemplar Tidak Dapat Dihapus')
                ->with('center_notification', "Eksemplar {$copy->kode_barcode} tidak dapat dihapus karena sudah tercatat pada riwayat transaksi.");
        }

        return redirect()
            ->route('books.show', $book)
            ->with('success', 'Data eksemplar buku berhasil dihapus.');
    }

    public function bulkDestroyCopies(Request $request, Book $book): RedirectResponse
    {
        $validated = $request->validate([
            'copy_ids' => ['required', 'array', 'min:1'],
            'copy_ids.*' => ['integer', Rule::exists('eksemplar_buku', 'id')],
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['copy_ids'])));
        $deletedCount = 0;
        $blockedBarcodes = [];

        $copiesToDelete = BookCopy::query()
            ->where('id_buku', $book->id)
            ->whereIn('id', $ids)
            ->get();

        foreach ($copiesToDelete as $copy) {
            try {
                DB::transaction(function () use ($copy, &$deletedCount): void {
                    $copy->delete();
                    $deletedCount++;
                });
            } catch (QueryException) {
                $blockedBarcodes[] = (string) $copy->kode_barcode;
            }
        }

        $this->syncBookStock((int) $book->id);

        if ($blockedBarcodes !== []) {
            $blockedList = implode(', ', $blockedBarcodes);
            $message = $deletedCount > 0
                ? "{$deletedCount} eksemplar dihapus, namun barcode berikut terkait transaksi: {$blockedList}."
                : "Eksemplar ({$blockedList}) tidak dapat dihapus karena terkait riwayat transaksi.";

            return redirect()
                ->route('books.show', $book)
                ->with('center_notification_title', 'Penghapusan Sebagian')
                ->with('center_notification', $message);
        }

        return redirect()
            ->route('books.show', $book)
            ->with('success', "{$deletedCount} eksemplar berhasil dihapus secara massal.");
    }

    public function bulkDestroyCopiesByCount(Request $request, Book $book): RedirectResponse
    {
        $validated = $request->validate([
            'delete_count' => ['required', 'integer', 'min:1', 'max:5000'],
        ]);

        $requestedCount = (int) $validated['delete_count'];
        $deletedCount = 0;
        $blockedCount = 0;

        $candidates = BookCopy::query()
            ->where('id_buku', $book->id)
            ->orderByRaw("CASE WHEN status = 'Dipinjam' THEN 1 ELSE 0 END ASC")
            ->orderByDesc('id')
            ->limit($requestedCount)
            ->get();

        foreach ($candidates as $copy) {
            try {
                DB::transaction(function () use ($copy, &$deletedCount): void {
                    $copy->delete();
                    $deletedCount++;
                });
            } catch (QueryException) {
                $blockedCount++;
            }
        }

        $this->syncBookStock((int) $book->id);

        if ($blockedCount > 0 || $deletedCount < $requestedCount) {
            $shortfall = $requestedCount - $deletedCount;
            $message = "Berhasil menghapus {$deletedCount} dari {$requestedCount} eksemplar.";
            if ($blockedCount > 0) {
                $message .= " {$blockedCount} dilewati karena terkait riwayat transaksi.";
            } elseif ($shortfall > 0) {
                $message .= " Sisa {$shortfall} tidak terhapus karena stok sudah habis.";
            }

            return redirect()
                ->route('books.show', $book)
                ->with('center_notification_title', 'Penghapusan Sebagian Selesai')
                ->with('center_notification', $message);
        }

        return redirect()
            ->route('books.show', $book)
            ->with('success', "{$deletedCount} eksemplar berhasil dihapus otomatis.");
    }

    private function syncBookStock(int $bookId): void
    {
        $book = Book::query()->find($bookId);
        if (! $book) {
            return;
        }

        $totalStok = BookCopy::query()->where('id_buku', $bookId)->count();
        $stokTersedia = BookCopy::query()
            ->where('id_buku', $bookId)
            ->where('status', 'Tersedia')
            ->where('kondisi', '!=', 'Hilang')
            ->count();

        $book->update([
            'total_stok' => $totalStok,
            'stok_tersedia' => $stokTersedia,
        ]);
    }

    private function generateLettersFromTitle(string $title): string
    {
        $clean = preg_replace('/[^A-Za-z]/', '', $title) ?? '';
        if (strlen($clean) >= 3) {
            return strtoupper(substr($clean, 0, 3));
        }
        return str_pad(strtoupper($clean), 3, 'X');
    }

    private function generateDigitsFromIsbn(?string $isbn): string
    {
        $clean = preg_replace('/[^0-9]/', '', (string) $isbn) ?? '';
        if (strlen($clean) >= 3) {
            return substr($clean, 0, 3);
        }
        return str_pad($clean, 3, '0', STR_PAD_LEFT);
    }
}