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

        // Hitung nomor urut berikutnya berdasarkan barcode terakhir per kombinasi PREFIX-KATEGORI
        $existingCodes = BookCopy::query()
            ->pluck('kode_barcode')
            ->all();

        $maxByCodeKey = [];
        foreach ($existingCodes as $code) {
            if (preg_match('/^([A-Za-z0-9]+)-([A-Za-z0-9]+)-(\d+)/', (string) $code, $matches)) {
                $key = strtoupper($matches[1]) . '-' . strtoupper($matches[2]);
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

        try {
            DB::transaction(function () use ($validated): void {
                $book = Book::query()->lockForUpdate()->findOrFail((int) $validated['id_buku']);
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
            return redirect()
                ->route('copies.index')
                ->withInput()
                ->withErrors($e->errors())
                ->with('center_notification_title', 'Batas Total Stok Tercapai')
                ->with('center_notification', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('copies.index')->with('success', 'Data eksemplar buku berhasil ditambahkan.');
    }

    public function bulkStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_buku' => ['required', 'integer', Rule::exists('books', 'id')],
            'id_rak' => ['required', 'integer', Rule::exists('rak_buku', 'id')],
            'prefix_kode' => ['nullable', 'string', 'max:10', 'alpha_num'],
            'kode_kategori' => ['nullable', 'string', 'max:6', 'alpha_num'],
            'start_number' => ['required', 'integer', 'min:1', 'max:999999'],
            'jumlah_stok' => ['required', 'integer', 'min:1', 'max:2000'],
            'kondisi' => ['required', Rule::in(['Bagus', 'Rusak', 'Hilang'])],
            'status' => ['required', Rule::in(['Tersedia', 'Dipinjam', 'Perawatan'])],
        ], [
            'id_buku.required' => 'Pilih buku terlebih dahulu.',
            'id_rak.required' => 'Pilih rak terlebih dahulu.',
            'start_number.required' => 'Masukkan angka awal barcode.',
            'jumlah_stok.required' => 'Masukkan jumlah stok/eksemplar yang ingin dibuat.',
        ]);

        $bookId = (int) $validated['id_buku'];
        $rackId = (int) $validated['id_rak'];
        $startNumber = (int) $validated['start_number'];
        $quantity = (int) $validated['jumlah_stok'];
        $prefix = strtoupper(trim((string) ($validated['prefix_kode'] ?? 'BK'))) ?: 'BK';
        $kondisi = (string) $validated['kondisi'];
        $status = (string) $validated['status'];

        $book = Book::query()->with('categories')->findOrFail($bookId);

        // Gunakan kode kategori manual jika diisi, jika tidak ambil 1 kategori pertama buku
        $catCodeInput = strtoupper(trim((string) ($validated['kode_kategori'] ?? '')));
        if ($catCodeInput !== '') {
            $categoryCode = $catCodeInput;
        } else {
            $firstCategoryName = (string) ($book->categories->sortBy('id')->first()?->nama_kategori ?? '');
            $lettersOnly = preg_replace('/[^A-Za-z]/', '', $firstCategoryName) ?? '';
            $categoryCode = $lettersOnly !== ''
                ? strtoupper(substr(str_pad($lettersOnly, 3, 'X'), 0, 3))
                : 'GEN';
        }

        $barcodes = [];
        for ($i = 0; $i < $quantity; $i++) {
            $seq = $startNumber + $i;
            $barcodes[] = sprintf('%s-%s-%04d', $prefix, $categoryCode, $seq);
        }

        $existingBarcodes = BookCopy::query()
            ->whereIn('kode_barcode', $barcodes)
            ->pluck('kode_barcode')
            ->all();

        if ($existingBarcodes !== []) {
            $sample = implode(', ', array_slice($existingBarcodes, 0, 5));

            return redirect()
                ->route('copies.index')
                ->withInput()
                ->with('center_notification_title', 'Barcode Sudah Terdaftar')
                ->with('center_notification', "Gagal generate {$quantity} eksemplar karena barcode berikut sudah ada di database: {$sample}. Ubah angka awal atau kode kategori.");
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

        return redirect()
            ->route('copies.index')
            ->with('success', "{$quantity} eksemplar buku \"{$book->judul}\" berhasil ditambahkan ({$firstCode} s.d. {$lastCode}).");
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

        try {
            DB::transaction(function () use ($copy, $validated, $oldBookId, $newBookId): void {
                $copy->update($validated);
                $this->syncBookStock($oldBookId);

                if ($oldBookId !== $newBookId) {
                    $this->syncBookStock($newBookId);
                }
            });
        } catch (ValidationException $e) {
            return redirect()
                ->route('copies.index')
                ->withInput()
                ->withErrors($e->errors());
        }

        return redirect()->route('copies.index')->with('success', 'Data eksemplar buku berhasil diperbarui.');
    }

    public function destroy(BookCopy $copy): RedirectResponse
    {
        $bookId = (int) $copy->id_buku;

        try {
            DB::transaction(function () use ($copy, $bookId): void {
                $copy->delete();
                $this->syncBookStock($bookId);
            });
        } catch (QueryException) {
            return redirect()
                ->route('copies.index')
                ->with('center_notification_title', 'Eksemplar Tidak Dapat Dihapus')
                ->with('center_notification', "Eksemplar dengan kode barcode {$copy->kode_barcode} tidak dapat dihapus karena sudah tercatat pada riwayat transaksi peminjaman.");
        }

        return redirect()->route('copies.index')->with('success', 'Data eksemplar buku berhasil dihapus.');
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

        if ($blockedBarcodes !== []) {
            $blockedList = implode(', ', $blockedBarcodes);
            $message = $deletedCount > 0
                ? "{$deletedCount} eksemplar berhasil dihapus, tetapi barcode berikut tidak dapat dihapus karena sudah ada di riwayat transaksi: {$blockedList}."
                : "Eksemplar dengan barcode ({$blockedList}) tidak dapat dihapus karena sudah tercatat pada riwayat transaksi peminjaman.";

            return redirect()
                ->route('copies.index')
                ->with('center_notification_title', 'Sebagian / Seluruh Eksemplar Tidak Dapat Dihapus')
                ->with('center_notification', $message);
        }

        return redirect()
            ->route('copies.index')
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

            return redirect()
                ->route('copies.index')
                ->with('center_notification_title', 'Penghapusan Sebagian Selesai')
                ->with('center_notification', $message);
        }

        return redirect()
            ->route('copies.index')
            ->with('success', "{$deletedCount} eksemplar buku \"{$book->judul}\" berhasil dipilih dan dihapus otomatis.");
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
}