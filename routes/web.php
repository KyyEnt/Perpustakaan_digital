<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\PublisherController;
use App\Http\Controllers\RackController;
use App\Http\Controllers\BookCopyController;
use App\Http\Controllers\EbookController;
use App\Models\Book;
use App\Models\Category;
use App\Models\Ebook;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    $stats = [
        'total_books' => Book::query()->count(),
        'available_stock' => (int) Book::query()->sum('stok_tersedia'),
        'categories' => Category::query()->count(),
        'ebooks' => Ebook::query()->count(),
    ];

    $recentBooks = Book::query()
        ->with(['publisher', 'authors', 'categories'])
        ->latest('id')
        ->take(5)
        ->get();

    return view('dashboard', compact('stats', 'recentBooks'));
})->middleware(['auth'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('authors', AuthorController::class)->except(['create', 'show', 'edit']);
    Route::resource('publishers', PublisherController::class)->except(['create', 'show', 'edit']);
    Route::resource('categories', CategoryController::class)->except(['create', 'show', 'edit']);
    Route::resource('racks', RackController::class)->except(['create', 'show', 'edit']);

    Route::resource('copies', BookCopyController::class)->except(['create', 'show', 'edit']);
    Route::get('ebooks/{ebook}/download', [EbookController::class, 'download'])->name('ebooks.download');
    Route::resource('ebooks', EbookController::class)->except(['create', 'show', 'edit', 'update']);

    Route::resource('books', BookController::class);
});

require __DIR__.'/auth.php';