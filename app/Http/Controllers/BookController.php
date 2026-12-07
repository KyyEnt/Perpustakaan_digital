<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Publisher;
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
            ->with(['publisher', 'authors', 'categories', 'ebook'])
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
            $categoryId = (int) $request->input('category_id');
            $query->whereHas('categories', fn ($c) => $c->where('categories.id', $categoryId));
        }

        $books = $query->paginate(10)->withQueryString();
        $categories = Category::query()->orderBy('nama_kategori')->get();

        return view('books.index', compact('books', 'categories'));
    }

    public function create(): View
    {
        $publishers = Publisher::query()->orderBy('nama_penerbit')->get();
        $authors = Author::query()->orderBy('nama_penulis')->get();
        $categories = Category::query()->orderBy('nama_kategori')->get();

        return view('books.create', compact('publishers', 'authors', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'isbn' => ['required', 'string', 'max:20', 'regex:/^[0-9-]+$/', Rule::unique('books', 'isbn')],
            'tahun_terbit' => ['required', 'integer', 'min:1901', 'max:' . date('Y')],
            'sinopsis' => ['nullable', 'string'],
            'cover_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'publisher_id' => ['required', 'integer', Rule::exists('publishers', 'id')],
            'edisi' => ['nullable', 'string', 'max:100'],
            'jumlah_halaman' => ['required', 'integer', 'min:1'],
            'bahasa' => ['nullable', 'string', 'max:50'],
            'author_ids' => ['required', 'array', 'min:1'],
            'author_ids.*' => ['integer', Rule::exists('authors', 'id')],
            'category_ids' => ['required', 'array', 'min:1'],
            'category_ids.*' => ['integer', Rule::exists('categories', 'id')],
        ], [
            'isbn.regex' => 'Format ISBN hanya boleh berisi angka dan tanda hubung (-).',
        ]);

        $coverPath = $request->file('cover_image')->store('covers', 'public');

        $bookId = null;

        DB::transaction(function () use ($validated, $coverPath, &$bookId): void {
            $book = Book::query()->create([
                'judul' => $validated['judul'],
                'isbn' => $validated['isbn'],
                'tahun_terbit' => (int) $validated['tahun_terbit'],
                'sinopsis' => $validated['sinopsis'] ?? null,
                'cover_image' => $coverPath,
                'publisher_id' => (int) $validated['publisher_id'],
                'edisi' => $validated['edisi'] ?? null,
                'jumlah_halaman' => (int) $validated['jumlah_halaman'],
                'bahasa' => $validated['bahasa'] ?? 'Indonesia',
                'stok_tersedia' => 0,
                'total_stok' => 0,
            ]);

            $book->authors()->sync($validated['author_ids']);
            $book->categories()->sync($validated['category_ids']);

            // Ambil ID buku yang baru saja dibuat untuk keperluan redirect
            $bookId = $book->id;
        });

        return redirect()->route('copies.index', ['book_id' => $bookId])
            ->with('success', 'Identitas buku berhasil disimpan. Silakan tambahkan stok/eksemplar pada halaman ini.');
    }

    public function edit(Book $book): View
    {
        $book->load(['authors', 'categories']);
        $publishers = Publisher::query()->orderBy('nama_penerbit')->get();
        $authors = Author::query()->orderBy('nama_penulis')->get();
        $categories = Category::query()->orderBy('nama_kategori')->get();

        return view('books.edit', compact('book', 'publishers', 'authors', 'categories'));
    }

    public function update(Request $request, Book $book): RedirectResponse
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'isbn' => ['required', 'string', 'max:20', 'regex:/^[0-9-]+$/', Rule::unique('books', 'isbn')->ignore($book->id)],
            'tahun_terbit' => ['required', 'integer', 'min:1901', 'max:' . date('Y')],
            'sinopsis' => ['nullable', 'string'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'publisher_id' => ['required', 'integer', Rule::exists('publishers', 'id')],
            'edisi' => ['nullable', 'string', 'max:100'],
            'jumlah_halaman' => ['required', 'integer', 'min:1'],
            'bahasa' => ['nullable', 'string', 'max:50'],
            'author_ids' => ['required', 'array', 'min:1'],
            'author_ids.*' => ['integer', Rule::exists('authors', 'id')],
            'category_ids' => ['required', 'array', 'min:1'],
            'category_ids.*' => ['integer', Rule::exists('categories', 'id')],
        ], [
            'isbn.regex' => 'Format ISBN hanya boleh berisi angka dan tanda hubung (-).',
        ]);

        $coverPath = $book->cover_image;
        if ($request->hasFile('cover_image')) {
            if ($coverPath && Storage::disk('public')->exists($coverPath)) {
                Storage::disk('public')->delete($coverPath);
            }
            $coverPath = $request->file('cover_image')->store('covers', 'public');
        }

        DB::transaction(function () use ($book, $validated, $coverPath): void {
            $totalStok = BookCopy::query()->where('id_buku', $book->id)->count();
            $stokTersedia = BookCopy::query()
                ->where('id_buku', $book->id)
                ->where('status', 'Tersedia')
                ->where('kondisi', '!=', 'Hilang')
                ->count();

            $book->update([
                'judul' => $validated['judul'],
                'isbn' => $validated['isbn'],
                'tahun_terbit' => (int) $validated['tahun_terbit'],
                'sinopsis' => $validated['sinopsis'] ?? null,
                'cover_image' => $coverPath,
                'publisher_id' => (int) $validated['publisher_id'],
                'edisi' => $validated['edisi'] ?? null,
                'jumlah_halaman' => (int) $validated['jumlah_halaman'],
                'bahasa' => $validated['bahasa'] ?? 'Indonesia',
                'stok_tersedia' => $stokTersedia,
                'total_stok' => $totalStok,
            ]);

            $book->authors()->sync($validated['author_ids']);
            $book->categories()->sync($validated['category_ids']);
        });

        return redirect()->route('books.index')->with('success', 'Data identitas buku berhasil diperbarui.');
    }

    public function destroy(Book $book): RedirectResponse
    {
        if ($book->cover_image && Storage::disk('public')->exists($book->cover_image)) {
            Storage::disk('public')->delete($book->cover_image);
        }

        $book->delete();

        return redirect()->route('books.index')->with('success', 'Data buku berhasil dihapus.');
    }
}