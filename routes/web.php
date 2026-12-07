<?php

use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BookCopyController;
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
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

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

    return view('dashboard', compact('stats', 'recentBooks', 'alertLoans'));
})->middleware(['auth'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('users/staff/create', [AdminUserController::class, 'createStaff'])->name('users.staff.create');
        Route::post('users/staff', [AdminUserController::class, 'storeStaff'])->name('users.staff.store');
        Route::get('users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}', [AdminUserController::class, 'update'])->name('users.update');

        // Route Tambahan untuk Persetujuan Pendaftaran Member
        Route::get('member-requests', [AdminUserController::class, 'pendingMembers'])->name('member.requests');
        Route::post('member-requests/{id}/approve', [AdminUserController::class, 'approveMember'])->name('member.approve');
        Route::delete('member-requests/{id}/reject', [AdminUserController::class, 'rejectMember'])->name('member.reject');
    });

    Route::resource('authors', AuthorController::class)->except(['create', 'show', 'edit']);
    Route::resource('publishers', PublisherController::class)->except(['create', 'show', 'edit']);
    Route::resource('categories', CategoryController::class)->except(['create', 'show', 'edit']);
    Route::resource('racks', RackController::class)->except(['create', 'show', 'edit']);

    // 1. Peminjaman
    Route::get('loans', [LoanController::class, 'index'])->name('loans.index');
    Route::post('loans', [LoanController::class, 'store'])->name('loans.store');

    // 2. Pengembalian
    Route::get('returns', [LoanController::class, 'returnsIndex'])->name('returns.index');
    Route::post('loans/{loan}/return', [LoanController::class, 'processReturn'])->name('loans.return');

    // 3. Denda
    Route::get('fines', [LoanController::class, 'finesIndex'])->name('fines.index');
    Route::patch('fines/{fine}/pay', [LoanController::class, 'payFine'])->name('fines.pay');

    Route::get('ebooks/{ebook}/download', [EbookController::class, 'download'])->name('ebooks.download');
    Route::resource('ebooks', EbookController::class)->except(['create', 'show', 'edit', 'update']);

    Route::post('copies/bulk-store', [BookCopyController::class, 'bulkStore'])->name('copies.bulk-store');
    Route::delete('copies/bulk-destroy', [BookCopyController::class, 'bulkDestroy'])->name('copies.bulk-destroy');
    Route::delete('copies/bulk-destroy-by-count', [BookCopyController::class, 'bulkDestroyByCount'])->name('copies.bulk-destroy-by-count');
    Route::resource('copies', BookCopyController::class)->except(['create', 'show', 'edit']);

    Route::resource('books', BookController::class);
});

require __DIR__.'/auth.php';