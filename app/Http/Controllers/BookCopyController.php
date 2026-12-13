<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Rack;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookCopyController extends Controller
{
    public function index(Request $request): View
    {
        $query = BookCopy::query()
            ->with(['book', 'rack'])
            ->latest('id');

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($q) use ($search): void {
                $q->where('kode_barcode', 'like', "%{$search}%")
                    ->orWhereHas('book', fn ($b) => $b->where('judul', 'like', "%{$search}%")
                        ->orWhere('isbn', 'like', "%{$search}%"))
                    ->orWhereHas('rack', fn ($r) => $r->where('kode_rak', 'like', "%{$search}%")
                        ->orWhere('nama_rak', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('book_id')) {
            $query->where('id_buku', (int) $request->input('book_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->string('status'));
        }

        $copies = $query->paginate(10)->withQueryString();
        $books = Book::query()->with('categories')->withCount('copies')->orderBy('judul')->get();
        $racks = Rack::query()->orderBy('kode_rak')->get();

        // Hitung nomor urut berikutnya berdasarkan barcode otomatis yang sudah ada
        $existingCodes = BookCopy::query()
            ->pluck('kode_barcode')
            ->all();

        $maxByCodeKey = [];
        foreach ($existingCodes as $code) {
            // Mendukung format baru dengan menyertakan ID Buku (misal: LLL-DDD-B[id]-0001)
            if (preg_match('/^([A-Za-z]+)-([0-9]+)-B(\d+)-(\d+)/', (string) $code, $matches)) {
                $key = strtoupper($matches[1]) . '-' . $matches[2] . '-B' . $matches[3];
                $num = (int) $matches[4];
                if (! isset($maxByCodeKey[$key]) || $num > $maxByCodeKey[$key]) {
                    $maxByCodeKey[$key] = $num;
                }
            } elseif (preg_match('/^([A-Za-z]+)-([0-9]+)-(\d+)/', (string) $code, $matches)) {
                // Fallback untuk format lama
                $key = strtoupper($matches[1]) . '-' . $matches[2];
                $num = (int) $matches[3];
                if (! isset($maxByCodeKey[$key]) || $num > $maxByCodeKey[$key]) {
                    $maxByCodeKey[$key] = $num;
                }
            }
        }

        $nextStartNumbers = [];
        foreach ($maxByCodeKey as $key => $maxNum) {
            $nextStartNumbers[$key] = $maxNum + 1;
        }

        return view('copies.index', compact('copies', 'books', 'racks', 'nextStartNumbers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_buku' => ['required', 'integer', Rule::exists('books', 'id')],
            'id_rak' => ['required', 'integer', Rule::exists('rak_buku', 'id')],
            'kode_barcode' => ['required', 'string', 'max:255', Rule::unique('eksemplar_buku', 'kode_barcode')],
            'kondisi' => ['required', Rule::in(['Bagus', 'Rusak', 'Hilang'])],
            'status' => ['required', Rule::in(['Tersedia', 'Dipinjam', 'Perawatan'])],
        ]);

        $bookId = (int) $validated['id_buku'];

        try {
            DB::transaction(function () use ($validated, $bookId): void {
                $book = Book::query()->lockForUpdate()->findOrFail($bookId);
                $existingCopiesCount = BookCopy::query()->where('id_buku', $book->id)->count();

                if ((int) $book->total_stok > 0 && $existingCopiesCount >= (int) $book->total_stok) {
                    throw ValidationException::withMessages([
                        'id_buku' => "Jumlah eksemplar untuk buku \"{$book->judul}\" sudah mencapai batas total stok ({$book->total_stok}).",
                    ]);
                }

                BookCopy::query()->create($validated);
                $this->syncBookStock((int) $book->id);
            });
        } catch (ValidationException $e) {
            return $this->redirectToCopiesIndex($this->resolveRedirectBookId($request, $bookId))
                ->withInput()
                ->withErrors($e->errors())
                ->with('center_notification_title', 'Batas Total Stok Tercapai')
                ->with('center_notification', collect($e->errors())->flatten()->first());
        }

        return $this->redirectToCopiesIndex($this->resolveRedirectBookId($request, $bookId))
            ->with('success', 'Data eksemplar buku berhasil ditambahkan.');
    }

    public function bulkStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_buku' => ['required', 'integer', Rule::exists('books', 'id')],
            'id_rak' => ['required', 'integer', Rule::exists('rak_buku', 'id')],
            'jumlah_stok' => ['required', 'integer', 'min:1', 'max:2000'],
            'kondisi' => ['required', Rule::in(['Bagus', 'Rusak', 'Hilang'])],
            'status' => ['required', Rule::in(['Tersedia', 'Dipinjam', 'Perawatan'])],
        ], [
            'id_buku.required' => 'Pilih buku terlebih dahulu.',
            'id_rak.required' => 'Pilih rak terlebih dahulu.',
            'jumlah_stok.required' => 'Masukkan jumlah stok/eksemplar yang ingin ditambahkan.',
        ]);

        $bookId = (int) $validated['id_buku'];
        $rackId = (int) $validated['id_rak'];
        $quantity = (int) $validated['jumlah_stok'];
        $kondisi = (string) $validated['kondisi'];
        $status = (string) $validated['status'];
        $redirectBookId = $this->resolveRedirectBookId($request, $bookId);

        $book = Book::query()->findOrFail($bookId);

        // Generate otomatis 3 huruf dari judul & 3 angka dari ISBN
        $letters = $this->generateLettersFromTitle($book->judul);
        $isbnDigits = $this->generateDigitsFromIsbn($book->isbn);

        // Cek apakah buku ini sudah punya eksemplar sebelumnya untuk melanjutkan nomor urut
        $lastCopy = BookCopy::query()
            ->where('id_buku', $bookId)
            ->orderByDesc('id')
            ->first();

        if ($lastCopy && preg_match('/^([A-Z]+)-([0-9]+)-B(\d+)-(\d+)$/', $lastCopy->kode_barcode, $matches)) {
            $startNumber = (int) $matches[4] + 1;
        } elseif ($lastCopy && preg_match('/^([A-Z]+)-([0-9]+)-(\d+)$/', $lastCopy->kode_barcode, $matches)) {
            // Fallback untuk format barcode lama
            $startNumber = (int) $matches[3] + 1;
        } else {
            $startNumber = 1;
        }

        $barcodes = [];
        for ($i = 0; $i < $quantity; $i++) {
            $seq = $startNumber + $i;
            // Format BARU: [3 Huruf]-[3 Angka ISBN]-[B{ID Buku}]-[0001]
            // Contoh: PEM-978-B5-0001
            $barcodes[] = sprintf('%s-%s-B%d-%04d', $letters, $isbnDigits, $bookId, $seq);
        }

        // Validasi double-check pengaman jika barcode sudah terdaftar
        $existingBarcodes = BookCopy::query()
            ->whereIn('kode_barcode', $barcodes)
            ->pluck('kode_barcode')
            ->all();

        if ($existingBarcodes !== []) {
            $sample = implode(', ', array_slice($existingBarcodes, 0, 5));

            return $this->redirectToCopiesIndex($redirectBookId)
                ->withInput()
                ->with('center_notification_title', 'Barcode Bentrok')
                ->with('center_notification', "Gagal generate karena beberapa barcode sudah ada di database: {$sample}.");
        }

        $rows = [];
        foreach ($barcodes as $code) {
            $rows[] = [
                'id_buku' => $bookId,
                'id_rak' => $rackId,
                'kode_barcode' => $code,
                'kondisi' => $kondisi,
                'status' => $status,
            ];
        }

        DB::transaction(function () use ($rows, $bookId): void {
            foreach (array_chunk($rows, 200) as $chunk) {
                BookCopy::query()->insert($chunk);
            }
            $this->syncBookStock($bookId);
        });

        $firstCode = $barcodes[0];
        $lastCode = $barcodes[count($barcodes) - 1];

        return $this->redirectToCopiesIndex($redirectBookId)
            ->with('success', "{$quantity} eksemplar buku \"{$book->judul}\" berhasil ditambahkan otomatis ({$firstCode} s.d. {$lastCode}).");
    }

    public function update(Request $request, BookCopy $copy): RedirectResponse
    {
        $validated = $request->validate([
            'id_buku' => ['required', 'integer', Rule::exists('books', 'id')],
            'id_rak' => ['required', 'integer', Rule::exists('rak_buku', 'id')],
            'kode_barcode' => ['required', 'string', 'max:255', Rule::unique('eksemplar_buku', 'kode_barcode')->ignore($copy->id)],
            'kondisi' => ['required', Rule::in(['Bagus', 'Rusak', 'Hilang'])],
            'status' => ['required', Rule::in(['Tersedia', 'Dipinjam', 'Perawatan'])],
        ]);

        $oldBookId = (int) $copy->id_buku;
        $newBookId = (int) $validated['id_buku'];
        $redirectBookId = $this->resolveRedirectBookId($request, $newBookId);

        try {
            DB::transaction(function () use ($copy, $validated, $oldBookId, $newBookId): void {
                $copy->update($validated);
                $this->syncBookStock($oldBookId);

                if ($oldBookId !== $newBookId) {
                    $this->syncBookStock($newBookId);
                }
            });
        } catch (ValidationException $e) {
            return $this->redirectToCopiesIndex($redirectBookId)
                ->withInput()
                ->withErrors($e->errors());
        }

        return $this->redirectToCopiesIndex($redirectBookId)
            ->with('success', 'Data eksemplar buku berhasil diperbarui.');
    }

    public function destroy(Request $request, BookCopy $copy): RedirectResponse
    {
        $bookId = (int) $copy->id_buku;
        $redirectBookId = $this->resolveRedirectBookId($request, $bookId);

        try {
            DB::transaction(function () use ($copy, $bookId): void {
                $copy->delete();
                $this->syncBookStock($bookId);
            });
        } catch (QueryException) {
            return $this->redirectToCopiesIndex($redirectBookId)
                ->with('center_notification_title', 'Eksemplar Tidak Dapat Dihapus')
                ->with('center_notification', "Eksemplar dengan kode barcode {$copy->kode_barcode} tidak dapat dihapus karena sudah tercatat pada riwayat transaksi peminjaman.");
        }

        return $this->redirectToCopiesIndex($redirectBookId)
            ->with('success', 'Data eksemplar buku berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'copy_ids' => ['required', 'array', 'min:1'],
            'copy_ids.*' => ['integer', Rule::exists('eksemplar_buku', 'id')],
        ], [
            'copy_ids.required' => 'Pilih minimal satu eksemplar terlebih dahulu sebelum menghapus massal.',
            'copy_ids.min' => 'Pilih minimal satu eksemplar terlebih dahulu sebelum menghapus massal.',
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['copy_ids'])));
        $deletedCount = 0;
        $blockedBarcodes = [];
        $affectedBookIds = [];

        $copiesToDelete = BookCopy::query()->whereIn('id', $ids)->get();

        foreach ($copiesToDelete as $copy) {
            $bookId = (int) $copy->id_buku;
            $affectedBookIds[$bookId] = $bookId;

            try {
                DB::transaction(function () use ($copy, &$deletedCount): void {
                    $copy->delete();
                    $deletedCount++;
                });
            } catch (QueryException) {
                $blockedBarcodes[] = (string) $copy->kode_barcode;
            }
        }

        foreach ($affectedBookIds as $bookId) {
            $this->syncBookStock($bookId);
        }

        $fallbackBookId = count($affectedBookIds) === 1 ? (int) reset($affectedBookIds) : null;
        $redirectBookId = $this->resolveRedirectBookId($request, $fallbackBookId);

        if ($blockedBarcodes !== []) {
            $blockedList = implode(', ', $blockedBarcodes);
            $message = $deletedCount > 0
                ? "{$deletedCount} eksemplar berhasil dihapus, tetapi barcode berikut tidak dapat dihapus karena sudah ada di riwayat transaksi: {$blockedList}."
                : "Eksemplar dengan barcode ({$blockedList}) tidak dapat dihapus karena sudah tercatat pada riwayat transaksi peminjaman.";

            return $this->redirectToCopiesIndex($redirectBookId)
                ->with('center_notification_title', 'Sebagian / Seluruh Eksemplar Tidak Dapat Dihapus')
                ->with('center_notification', $message);
        }

        return $this->redirectToCopiesIndex($redirectBookId)
            ->with('success', "{$deletedCount} data eksemplar buku berhasil dihapus secara massal.");
    }

    public function bulkDestroyByCount(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target_book_id' => ['required', 'integer', Rule::exists('books', 'id')],
            'delete_count' => ['required', 'integer', 'min:1', 'max:5000'],
        ], [
            'target_book_id.required' => 'Pilih buku terlebih dahulu.',
            'delete_count.required' => 'Masukkan jumlah eksemplar yang ingin dihapus.',
            'delete_count.min' => 'Jumlah eksemplar yang dihapus minimal 1.',
        ]);

        $bookId = (int) $validated['target_book_id'];
        $requestedCount = (int) $validated['delete_count'];
        $deletedCount = 0;
        $blockedCount = 0;
        $redirectBookId = $this->resolveRedirectBookId($request, $bookId);

        $book = Book::query()->findOrFail($bookId);

        $candidates = BookCopy::query()
            ->where('id_buku', $bookId)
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

        $this->syncBookStock($bookId);

        if ($blockedCount > 0 || $deletedCount < $requestedCount) {
            $shortfall = $requestedCount - $deletedCount;
            $message = "Berhasil menghapus {$deletedCount} dari {$requestedCount} eksemplar untuk buku \"{$book->judul}\".";
            if ($blockedCount > 0) {
                $message .= " {$blockedCount} eksemplar dilewati karena terkait riwayat transaksi.";
            } elseif ($shortfall > 0) {
                $message .= " Sisa {$shortfall} tidak terhapus karena jumlah eksemplar buku sudah habis.";
            }

            return $this->redirectToCopiesIndex($redirectBookId)
                ->with('center_notification_title', 'Penghapusan Sebagian Selesai')
                ->with('center_notification', $message);
        }

        return $this->redirectToCopiesIndex($redirectBookId)
            ->with('success', "{$deletedCount} eksemplar buku \"{$book->judul}\" berhasil dipilih dan dihapus otomatis.");
    }

    private function resolveRedirectBookId(Request $request, ?int $defaultBookId = null): ?int
    {
        if ($request->filled('book_id')) {
            return (int) $request->input('book_id');
        }

        $referer = (string) $request->headers->get('referer', '');
        if ($referer !== '') {
            $queryString = parse_url($referer, PHP_URL_QUERY);
            if (is_string($queryString) && $queryString !== '') {
                parse_str($queryString, $params);
                if (! empty($params['book_id']) && is_numeric($params['book_id'])) {
                    return (int) $params['book_id'];
                }
            }
        }

        return $defaultBookId;
    }

    private function redirectToCopiesIndex(?int $bookId): RedirectResponse
    {
        return $bookId
            ? redirect()->route('copies.index', ['book_id' => $bookId])
            : redirect()->route('copies.index');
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