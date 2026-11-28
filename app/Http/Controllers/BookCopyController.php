<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Rack;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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
        $books = Book::query()->orderBy('judul')->get();
        $racks = Rack::query()->orderBy('kode_rak')->get();

        return view('copies.index', compact('copies', 'books', 'racks'));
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

        DB::transaction(function () use ($validated): void {
            BookCopy::query()->create($validated);
            $this->syncBookStock((int) $validated['id_buku']);
        });

        return redirect()->route('copies.index')->with('success', 'Data eksemplar buku berhasil ditambahkan.');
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

        DB::transaction(function () use ($copy, $validated, $oldBookId, $newBookId): void {
            $copy->update($validated);
            $this->syncBookStock($oldBookId);

            if ($oldBookId !== $newBookId) {
                $this->syncBookStock($newBookId);
            }
        });

        return redirect()->route('copies.index')->with('success', 'Data eksemplar buku berhasil diperbarui.');
    }

    public function destroy(BookCopy $copy): RedirectResponse
    {
        $bookId = (int) $copy->id_buku;

        DB::transaction(function () use ($copy, $bookId): void {
            $copy->delete();
            $this->syncBookStock($bookId);
        });

        return redirect()->route('copies.index')->with('success', 'Data eksemplar buku berhasil dihapus.');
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