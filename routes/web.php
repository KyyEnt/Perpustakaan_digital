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
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Dashboard umum / Redirect otomatis berdasarkan role setelah login
Route::get('/dashboard', function () {
    $user = Auth::user();
    $roleName = $user->role->role ?? '';

    if ($roleName === 'admin') {
        return redirect()->route('admin.dashboard');
    } elseif ($roleName === 'petugas') {
        return redirect()->route('petugas.dashboard');
    } else {
        return redirect()->route('member.dashboard');
    }
})->middleware(['auth'])->name('dashboard');

// ==========================================
// 1. ROUTE KHUSUS MEMBER / ANGGOTA
// ==========================================
Route::middleware(['auth', 'role:anggota'])->prefix('member')->name('member.')->group(function () {
    Route::get('/dashboard', function () {
        return view('member.dashboard');
    })->name('dashboard');

    Route::get('/books', [BookController::class, 'index'])->name('books.index');
    Route::get('/loans/history', [LoanController::class, 'memberHistory'])->name('loans.history');
    Route::get('ebooks/{ebook}/download', [EbookController::class, 'download'])->name('ebooks.download');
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
    Route::get('users/staff/create', [AdminUserController::class, 'createStaff'])->name('users.staff.create');
    Route::post('users/staff', [AdminUserController::class, 'storeStaff'])->name('users.staff.store');
    Route::get('users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
    Route::put('users/{user}', [AdminUserController::class, 'update'])->name('users.update');
});

// ==========================================
// 4. ROUTE OPERASIONAL & MANAJEMEN MEMBER (Bisa diakses Admin & Petugas)
// ==========================================
Route::middleware(['auth', 'role:admin|petugas'])->group(function () {
    // Lihat Daftar User / Member & Hapus User (Soft Delete)
    Route::get('users', [AdminUserController::class, 'index'])->name('admin.users.index');
    Route::delete('users/{user}', [AdminUserController::class, 'destroy'])->name('admin.users.destroy');
    Route::post('users/{id}/restore', [AdminUserController::class, 'restore'])->name('admin.users.restore');

    // Persetujuan Member Baru
    Route::get('member-requests', [AdminUserController::class, 'pendingMembers'])->name('admin.member.requests');
    Route::post('member-requests/{id}/approve', [AdminUserController::class, 'approveMember'])->name('admin.member.approve');
    Route::delete('member-requests/{id}/reject', [AdminUserController::class, 'rejectMember'])->name('admin.member.reject');

    // Sirkulasi
    Route::get('/loans', [LoanController::class, 'index'])->name('loans.index');
    Route::post('/loans', [LoanController::class, 'store'])->name('loans.store');
    Route::patch('/loans/{loan}', [LoanController::class, 'update'])->name('loans.update');
    Route::delete('/loans/{loan}', [LoanController::class, 'destroy'])->name('loans.destroy');
    Route::post('/loans/{loan}/return', [LoanController::class, 'processReturn'])->name('loans.return');

    Route::get('/returns', [LoanController::class, 'returnsIndex'])->name('returns.index');

    Route::get('/fines', [LoanController::class, 'finesIndex'])->name('fines.index');
    Route::patch('/fines/{fine}/pay', [LoanController::class, 'payFine'])->name('fines.pay');

    // Katalog Buku & Eksemplar (digabung ke BookController)
    Route::resource('authors', AuthorController::class)->except(['create', 'show', 'edit']);
    Route::resource('publishers', PublisherController::class)->except(['create', 'show', 'edit']);
    Route::resource('categories', CategoryController::class)->except(['create', 'show', 'edit']);
    Route::resource('racks', RackController::class)->except(['create', 'show', 'edit']);

    Route::get('ebooks/{ebook}/download', [EbookController::class, 'download'])->name('ebooks.download');
    Route::resource('ebooks', EbookController::class)->except(['create', 'show', 'edit', 'update']);

    Route::post('books/{book}/copies/bulk', [BookController::class, 'bulkStoreCopies'])->name('books.copies.bulk-store');
    Route::put('books/{book}/copies/{copy}', [BookController::class, 'updateCopy'])->name('books.copies.update');
    Route::delete('books/{book}/copies/{copy}', [BookController::class, 'destroyCopy'])->name('books.copies.destroy');
    Route::delete('books/{book}/copies/bulk', [BookController::class, 'bulkDestroyCopies'])->name('books.copies.bulk-destroy');
    Route::delete('books/{book}/copies/bulk-by-count', [BookController::class, 'bulkDestroyCopiesByCount'])->name('books.copies.bulk-destroy-by-count');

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