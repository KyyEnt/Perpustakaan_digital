<?php

use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\EbookController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublisherController;
use App\Http\Controllers\RackController;
use App\Models\Book;
use App\Models\Category;
use App\Models\Ebook;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Publisher;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    $search = trim((string) $request->query('q', ''));
    $categoryId = $request->query('category');

    $totalBooks = Book::query()->whereNull('deleted_at')->count();
    $totalCategories = Category::query()->count();
    $totalEbooks = Ebook::query()
        ->whereHas('book', function ($q) {
            $q->whereNull('deleted_at');
        })
        ->distinct('id_buku')
        ->count('id_buku');

    $categories = Category::query()
        ->withCount(['books' => function ($q) {
            $q->whereNull('books.deleted_at');
        }])
        ->orderBy('nama_kategori')
        ->get();

    $booksQuery = Book::query()
        ->with(['authors', 'publisher', 'categories'])
        ->whereNull('books.deleted_at');

    if ($search !== '') {
        $booksQuery->where(function ($q) use ($search) {
            $q->where('judul', 'like', "%{$search}%")
                ->orWhere('isbn', 'like', "%{$search}%")
                ->orWhereHas('authors', function ($aq) use ($search) {
                    $aq->where('nama_penulis', 'like', "%{$search}%");
                });
        });
    }

    if (! empty($categoryId)) {
        $booksQuery->whereHas('categories', function ($cq) use ($categoryId) {
            $cq->where('categories.id', $categoryId);
        });
    }

    $limit = ($search !== '' || ! empty($categoryId)) ? 8 : 4;
    $books = $booksQuery->orderByDesc('id')->take($limit)->get();

    $bookIds = $books->pluck('id')->all();
    $ebookBookIds = ! empty($bookIds)
        ? Ebook::query()->whereIn('id_buku', $bookIds)->pluck('id_buku')->all()
        : [];

    $authorsByBook = $books->mapWithKeys(fn ($book) => [$book->id => $book->authors]);
    $categoriesByBook = $books->mapWithKeys(fn ($book) => [$book->id => $book->categories]);

    $featuredBook = Book::query()
        ->with('authors')
        ->whereNull('deleted_at')
        ->whereNotNull('sinopsis')
        ->orderByDesc('id')
        ->first();

    $featuredAuthors = $featuredBook
        ? $featuredBook->authors->pluck('nama_penulis')
        : collect();

    return view('welcome', compact(
        'search',
        'categoryId',
        'totalBooks',
        'totalCategories',
        'totalEbooks',
        'categories',
        'books',
        'authorsByBook',
        'categoriesByBook',
        'ebookBookIds',
        'featuredBook',
        'featuredAuthors'
    ));
});

// Pendaftaran mandiri calon member (menyimpan ke `users` dengan status `pending` & `members`)
// Catatan: pastikan route POST `/register` di `routes/auth.php` tidak duplikat/menimpa rute ini.
Route::post('/register', [AdminUserController::class, 'registerMember'])
    ->middleware('guest')
    ->name('register');

// Dashboard umum / Redirect otomatis berdasarkan role setelah login
Route::get('/dashboard', function () {
    $user = Auth::user();
    $roleName = $user->role->role ?? '';

    if ($roleName === 'admin') {
        return redirect()->route('admin.dashboard');
    }

    if ($roleName === 'petugas') {
        return redirect()->route('petugas.dashboard');
    }

    return redirect()->route('member.dashboard');
})->middleware(['auth'])->name('dashboard');

// ==========================================
// 1. ROUTE KHUSUS MEMBER / ANGGOTA
// ==========================================
Route::middleware(['auth', 'role:anggota'])->prefix('member')->name('member.')->group(function () {
    Route::get('/dashboard', function (Request $request) {
        $user = Auth::user();

        $member = Member::query()
            ->with('user')
            ->where('user_id', $user->id)
            ->whereNull('deleted_at')
            ->first();

        $search = trim((string) $request->query('q', ''));
        $selectedCategoryId = $request->query('category');
        $selectedPublisherId = $request->query('publisher');

        $loanCountsSubquery = DB::table('detail_peminjaman')
            ->join('eksemplar_buku', 'detail_peminjaman.id_eksemplar', '=', 'eksemplar_buku.id')
            ->select('eksemplar_buku.id_buku', DB::raw('COUNT(*) as total_dipinjam'))
            ->groupBy('eksemplar_buku.id_buku');

        $baseBooksQuery = Book::query()
            ->with(['authors', 'publisher', 'categories', 'ebook'])
            ->leftJoinSub($loanCountsSubquery, 'loan_stats', function ($join) {
                $join->on('books.id', '=', 'loan_stats.id_buku');
            })
            ->whereNull('books.deleted_at')
            ->select('books.*', DB::raw('COALESCE(loan_stats.total_dipinjam, 0) as total_dipinjam'));

        if ($search !== '') {
            $baseBooksQuery->where(function ($q) use ($search) {
                $q->where('books.judul', 'like', "%{$search}%")
                    ->orWhere('books.isbn', 'like', "%{$search}%")
                    ->orWhereHas('authors', function ($aq) use ($search) {
                        $aq->where('nama_penulis', 'like', "%{$search}%");
                    });
            });
        }

        if (! empty($selectedCategoryId)) {
            $baseBooksQuery->whereHas('categories', function ($cq) use ($selectedCategoryId) {
                $cq->where('categories.id', $selectedCategoryId);
            });
        }

        if (! empty($selectedPublisherId)) {
            $baseBooksQuery->where('books.publisher_id', $selectedPublisherId);
        }

        $filteredBooks = (clone $baseBooksQuery)
            ->orderByDesc('books.id')
            ->take(18)
            ->get();

        $bestSellerBooks = (clone $baseBooksQuery)
            ->orderByDesc('total_dipinjam')
            ->orderByDesc('books.id')
            ->take(12)
            ->get();

        $newArrivalBooks = (clone $baseBooksQuery)
            ->orderByDesc('books.created_at')
            ->orderByDesc('books.id')
            ->take(12)
            ->get();

        $categories = Category::query()
            ->with(['books' => function ($q) {
                $q->whereNull('books.deleted_at')->latest('books.id')->take(3);
            }])
            ->withCount(['books' => function ($q) {
                $q->whereNull('books.deleted_at');
            }])
            ->orderByDesc('books_count')
            ->get();

        $publishers = Publisher::query()
            ->whereNull('deleted_at')
            ->orderBy('nama_penerbit')
            ->take(10)
            ->get();

        $ebooks = Ebook::query()
            ->with(['book.authors', 'book.publisher'])
            ->latest('id')
            ->take(8)
            ->get();

        $activeLoansCount = 0;
        $unpaidFinesTotal = 0.0;

        if ($member) {
            $activeLoansCount = Loan::query()
                ->where('id_member', $member->id)
                ->where('status', 'aktif')
                ->count();

            $unpaidFinesTotal = (float) Fine::query()
                ->join('detail_pengembalian', 'denda.id_detail_pengembalian', '=', 'detail_pengembalian.id')
                ->join('detail_peminjaman', 'detail_pengembalian.id_detail_peminjaman', '=', 'detail_peminjaman.id')
                ->join('peminjaman', 'detail_peminjaman.id_peminjaman', '=', 'peminjaman.id')
                ->where('peminjaman.id_member', $member->id)
                ->where('denda.status_pembayaran', '!=', 'Lunas')
                ->selectRaw('COALESCE(SUM(GREATEST(0, denda.jumlah_denda - denda.jumlah_dibayar)), 0) as sisa')
                ->value('sisa');
        }

        return view('member.dashboard', compact(
            'member',
            'search',
            'selectedCategoryId',
            'selectedPublisherId',
            'filteredBooks',
            'bestSellerBooks',
            'newArrivalBooks',
            'categories',
            'publishers',
            'ebooks',
            'activeLoansCount',
            'unpaidFinesTotal'
        ));
    })->name('dashboard');

    Route::get('/books', [BookController::class, 'index'])->name('books.index');
    Route::get('/loans/history', [LoanController::class, 'memberHistory'])->name('loans.history');
    Route::get('/ebooks/{ebook}/download', [EbookController::class, 'download'])->name('ebooks.download');
});

// ==========================================
// 2. ROUTE KHUSUS DASHBOARD PETUGAS
// ==========================================
Route::middleware(['auth', 'role:petugas'])->prefix('petugas')->name('petugas.')->group(function () {
    Route::get('/dashboard', function () {
        $unpaidFinesTotal = (float) Fine::query()
            ->where('status_pembayaran', '!=', 'Lunas')
            ->selectRaw('COALESCE(SUM(GREATEST(0, jumlah_denda - jumlah_dibayar)), 0) as sisa_denda')
            ->value('sisa_denda');

        $alertThreshold = Carbon::today()->addDays(2)->toDateString();

        $alertLoans = Loan::query()
            ->with(['member.user', 'details.copy.book'])
            ->where('status', 'aktif')
            ->whereDate('tgl_jatuh_tempo', '<=', $alertThreshold)
            ->orderBy('tgl_jatuh_tempo')
            ->get();

        $stats = [
            'total_books' => Book::query()->count(),
            'available_stock' => (int) Book::query()->sum('stok_tersedia'),
            'categories' => Category::query()->count(),
            'ebooks' => Ebook::query()->count(),
            'active_loans' => Loan::query()->where('status', 'aktif')->count(),
            'unpaid_fines' => $unpaidFinesTotal,
        ];

        $recentBooks = Book::query()
            ->with(['publisher', 'authors', 'categories'])
            ->latest('id')
            ->take(5)
            ->get();

        return view('petugas.dashboard', compact('stats', 'recentBooks', 'alertLoans'));
    })->name('dashboard');

    Route::get('/loans', [LoanController::class, 'index'])->name('loans.index');
    Route::get('/returns', [LoanController::class, 'returnsIndex'])->name('returns.index');
});

// ==========================================
// 3. ROUTE KHUSUS DASHBOARD ADMIN
// ==========================================
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', function () {
        $unpaidFinesTotal = (float) Fine::query()
            ->where('status_pembayaran', '!=', 'Lunas')
            ->selectRaw('COALESCE(SUM(GREATEST(0, jumlah_denda - jumlah_dibayar)), 0) as sisa_denda')
            ->value('sisa_denda');

        $alertThreshold = Carbon::today()->addDays(2)->toDateString();

        $alertLoans = Loan::query()
            ->with(['member.user', 'details.copy.book'])
            ->where('status', 'aktif')
            ->whereDate('tgl_jatuh_tempo', '<=', $alertThreshold)
            ->orderBy('tgl_jatuh_tempo')
            ->get();

        $stats = [
            'total_books' => Book::query()->count(),
            'available_stock' => (int) Book::query()->sum('stok_tersedia'),
            'categories' => Category::query()->count(),
            'ebooks' => Ebook::query()->count(),
            'active_loans' => Loan::query()->where('status', 'aktif')->count(),
            'unpaid_fines' => $unpaidFinesTotal,
        ];

        $recentBooks = Book::query()
            ->with(['publisher', 'authors', 'categories'])
            ->latest('id')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentBooks', 'alertLoans'));
    })->name('dashboard');

    // Manajemen Staf khusus admin
    Route::get('/users/staff/create', [AdminUserController::class, 'createStaff'])->name('users.staff.create');
    Route::post('/users/staff', [AdminUserController::class, 'storeStaff'])->name('users.staff.store');
    Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
});

// ==========================================
// 4. ROUTE OPERASIONAL & MANAJEMEN MEMBER (Bisa diakses Admin & Petugas)
// ==========================================
Route::middleware(['auth', 'role:admin|petugas'])->group(function () {
    // Lihat Daftar User / Member & Hapus User (Soft Delete)
    Route::get('/users', [AdminUserController::class, 'index'])->name('admin.users.index');
    Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('admin.users.destroy');
    Route::post('/users/{id}/restore', [AdminUserController::class, 'restore'])->name('admin.users.restore');

    // Tambah Member Baru (Admin & Petugas)
    Route::get('/users/create-member', [AdminUserController::class, 'createMember'])->name('admin.users.create-member');
    Route::post('/users/store-member', [AdminUserController::class, 'storeMember'])->name('admin.users.store-member');

    // Persetujuan Member Baru (berbasis `User` berstatus `pending`)
    Route::get('/member-requests', [AdminUserController::class, 'pendingMembers'])->name('admin.member.requests');
    Route::post('/member-requests/{id}/approve', [AdminUserController::class, 'approveMember'])->name('admin.member.approve');
    Route::delete('/member-requests/{id}/reject', [AdminUserController::class, 'rejectMember'])->name('admin.member.reject');

    // Sirkulasi
    Route::get('/loans', [LoanController::class, 'index'])->name('loans.index');
    Route::post('/loans', [LoanController::class, 'store'])->name('loans.store');
    Route::patch('/loans/{loan}', [LoanController::class, 'update'])->name('loans.update');
    Route::delete('/loans/{loan}', [LoanController::class, 'destroy'])->name('loans.destroy');
    Route::post('/loans/{loan}/return', [LoanController::class, 'processReturn'])->name('loans.return');

    Route::get('/returns', [LoanController::class, 'returnsIndex'])->name('returns.index');

    Route::get('/fines', [LoanController::class, 'finesIndex'])->name('fines.index');
    Route::patch('/fines/{fine}/pay', [LoanController::class, 'payFine'])->name('fines.pay');

    // Master Data
    Route::resource('authors', AuthorController::class)->except(['create', 'show', 'edit']);
    Route::resource('publishers', PublisherController::class)->except(['create', 'show', 'edit']);
    Route::resource('categories', CategoryController::class)->except(['create', 'show', 'edit']);
    Route::resource('racks', RackController::class)->except(['create', 'show', 'edit']);

    // E-Book
    Route::get('/ebooks/{ebook}/download', [EbookController::class, 'download'])->name('ebooks.download');
    Route::resource('ebooks', EbookController::class)->except(['create', 'show', 'edit', 'update']);

    // Eksemplar Buku (letakkan rute statis di atas rute {copy} / {book})
    Route::post('/books/{book}/copies/bulk', [BookController::class, 'bulkStoreCopies'])->name('books.copies.bulk-store');
    Route::delete('/books/{book}/copies/bulk', [BookController::class, 'bulkDestroyCopies'])->name('books.copies.bulk-destroy');
    Route::delete('/books/{book}/copies/bulk-by-count', [BookController::class, 'bulkDestroyCopiesByCount'])->name('books.copies.bulk-destroy-by-count');
    Route::put('/books/{book}/copies/{copy}', [BookController::class, 'updateCopy'])->name('books.copies.update');
    Route::delete('/books/{book}/copies/{copy}', [BookController::class, 'destroyCopy'])->name('books.copies.destroy');

    // Katalog Buku
    Route::resource('books', BookController::class);
});

// ==========================================
// 5. PROFIL UMUM
// ==========================================
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';