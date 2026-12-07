<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BookReturn;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\LoanDetail;
use App\Models\Member;
use App\Models\ReturnDetail;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoanController extends Controller
{
    private const DAILY_LATE_FINE = 2000;
    private const DAMAGED_FINE = 15000;
    private const LOST_FINE = 50000;

    public function index(Request $request): View
    {
        $query = Loan::query()
            ->with(['member.user', 'officer', 'details.copy.book', 'details.returnDetail.fines'])
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->string('status'));
        }

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($q) use ($search): void {
                $q->where('kode_transaksi', 'like', "%{$search}%")
                    ->orWhereHas('member', fn ($m) => $m->where('no_kartu_member', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('nama', 'like', "%{$search}%")));
            });
        }

        $loans = $query->paginate(10)->withQueryString();

        $members = Member::query()
            ->select([
                'members.*',
                DB::raw('(SELECT COUNT(*) FROM detail_peminjaman dp INNER JOIN peminjaman p ON p.id = dp.id_peminjaman WHERE p.id_member = members.id AND p.status = "aktif" AND dp.status = "dipinjam") AS sedang_dipinjam'),
            ])
            ->with('user')
            ->whereNull('deleted_at')
            ->get()
            ->map(function (Member $member): Member {
                $activeCount = (int) ($member->sedang_dipinjam ?? 0);
                $member->sedang_dipinjam = $activeCount;
                $member->sisa_kuota = max(0, (int) $member->limit_pinjam_buku - $activeCount);

                return $member;
            });

        $availableCopies = BookCopy::query()
            ->with(['book', 'rack'])
            ->where('status', 'Tersedia')
            ->where('kondisi', '!=', 'Hilang')
            ->orderBy('kode_barcode')
            ->get();

        return view('loans.index', compact('loans', 'members', 'availableCopies'));
    }

    public function returnsIndex(Request $request): View
    {
        $query = Loan::query()
            ->with(['member.user', 'officer', 'details.copy.book'])
            ->where('status', 'aktif')
            ->latest('id');

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($q) use ($search): void {
                $q->where('kode_transaksi', 'like', "%{$search}%")
                    ->orWhereHas('member', fn ($m) => $m->where('no_kartu_member', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('nama', 'like', "%{$search}%")));
            });
        }

        $activeLoans = $query->paginate(10)->withQueryString();

        return view('returns.index', compact('activeLoans'));
    }

    public function finesIndex(Request $request): View
    {
        $query = Fine::query()
            ->with(['returnDetail.loanDetail.loan.member.user', 'returnDetail.loanDetail.copy.book'])
            ->latest('id');

        if ($request->filled('status_pembayaran')) {
            $query->where('status_pembayaran', (string) $request->string('status_pembayaran'));
        }

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($q) use ($search): void {
                $q->where('jenis_denda', 'like', "%{$search}%")
                    ->orWhereHas('returnDetail.loanDetail.loan', fn ($l) => $l->where('kode_transaksi', 'like', "%{$search}%")
                        ->orWhereHas('member', fn ($m) => $m->where('no_kartu_member', 'like', "%{$search}%")
                            ->orWhereHas('user', fn ($u) => $u->where('nama', 'like', "%{$search}%"))))
                    ->orWhereHas('returnDetail.loanDetail.copy', fn ($c) => $c->where('kode_barcode', 'like', "%{$search}%")
                        ->orWhereHas('book', fn ($b) => $b->where('judul', 'like', "%{$search}%")));
            });
        }

        $fines = $query->paginate(10)->withQueryString();

        return view('fines.index', compact('fines'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_member' => ['required', 'integer', Rule::exists('members', 'id')],
            'tgl_pinjam' => ['required', 'date'],
            'tgl_jatuh_tempo' => ['required', 'date', 'after_or_equal:tgl_pinjam'],
            'copy_ids' => ['required', 'array', 'min:1'],
            'copy_ids.*' => ['required', 'integer', 'distinct', Rule::exists('eksemplar_buku', 'id')],
        ]);

        try {
            DB::transaction(function () use ($validated): void {
                $member = Member::query()->lockForUpdate()->findOrFail((int) $validated['id_member']);

                $activeBorrowedCount = LoanDetail::query()
                    ->where('status', 'dipinjam')
                    ->whereHas('loan', fn ($q) => $q->where('id_member', $member->id)->where('status', 'aktif'))
                    ->count();

                $requestedCount = count($validated['copy_ids']);
                $sisaKuota = max(0, (int) $member->limit_pinjam_buku - $activeBorrowedCount);

                if ($activeBorrowedCount + $requestedCount > (int) $member->limit_pinjam_buku) {
                    throw ValidationException::withMessages([
                        'limit' => "Jumlah buku melebihi batas limit pinjam anggota (sedang dipinjam: {$activeBorrowedCount}, sisa kuota: {$sisaKuota}, diminta: {$requestedCount}).",
                    ]);
                }

                $copies = BookCopy::query()
                    ->whereIn('id', $validated['copy_ids'])
                    ->lockForUpdate()
                    ->get();

                foreach ($copies as $copy) {
                    if ($copy->status !== 'Tersedia' || $copy->kondisi === 'Hilang') {
                        throw ValidationException::withMessages([
                            'limit' => "Eksemplar {$copy->kode_barcode} tidak tersedia untuk dipinjam.",
                        ]);
                    }
                }

                $loan = Loan::query()->create([
                    'kode_transaksi' => $this->generateLoanCode(),
                    'id_member' => $member->id,
                    'id_petugas' => Auth::id(),
                    'tgl_pinjam' => $validated['tgl_pinjam'],
                    'tgl_jatuh_tempo' => $validated['tgl_jatuh_tempo'],
                    'tgl_kembali' => null,
                    'status' => 'aktif',
                ]);

                $affectedBookIds = [];

                foreach ($copies as $copy) {
                    LoanDetail::query()->create([
                        'id_peminjaman' => $loan->id,
                        'id_eksemplar' => $copy->id,
                        'status' => 'dipinjam',
                    ]);

                    $copy->update([
                        'status' => 'Dipinjam',
                    ]);

                    $affectedBookIds[] = (int) $copy->id_buku;
                }

                foreach (array_unique($affectedBookIds) as $bookId) {
                    $this->syncBookStock($bookId);
                }
            });
        } catch (ValidationException $e) {
            return back()
                ->withInput()
                ->withErrors($e->errors())
                ->with('center_notification_title', 'Batas Peminjaman Tercapai')
                ->with('center_notification', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('loans.index')->with('success', 'Transaksi peminjaman berhasil dicatat.');
    }

    public function processReturn(Request $request, Loan $loan): RedirectResponse
    {
        if ($loan->status === 'selesai') {
            return redirect()
                ->route('returns.index')
                ->with('center_notification_title', 'Status Transaksi')
                ->with('center_notification', 'Transaksi peminjaman ini sudah selesai.');
        }

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.loan_detail_id' => ['required', 'integer', Rule::exists('detail_peminjaman', 'id')],
            'items.*.status_penyelesaian' => ['required', Rule::in(['Dikembalikan Bagus', 'Dikembalikan Rusak', 'Dinyatakan Hilang'])],
            'items.*.catatan_kondisi' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($loan, $validated): void {
            $returnDate = Carbon::today();
            $dueDate = Carbon::parse($loan->tgl_jatuh_tempo)->startOfDay();
            $lateDays = max(0, $dueDate->diffInDays($returnDate, false));

            $bookReturn = BookReturn::query()->create([
                'kode_pengembalian' => $this->generateReturnCode(),
                'id_peminjaman' => $loan->id,
                'id_petugas' => Auth::id(),
                'waktu_pengembalian' => now(),
            ]);

            $affectedBookIds = [];

            foreach ($validated['items'] as $item) {
                $loanDetail = LoanDetail::query()
                    ->where('id', (int) $item['loan_detail_id'])
                    ->where('id_peminjaman', $loan->id)
                    ->firstOrFail();

                if ($loanDetail->status === 'dikembalikan') {
                    continue;
                }

                $copy = BookCopy::query()->lockForUpdate()->findOrFail($loanDetail->id_eksemplar);
                $resolution = $item['status_penyelesaian'];

                $returnDetail = ReturnDetail::query()->create([
                    'id_pengembalian' => $bookReturn->id,
                    'id_detail_peminjaman' => $loanDetail->id,
                    'status_penyelesaian' => $resolution,
                    'catatan_kondisi' => $item['catatan_kondisi'] ?? null,
                ]);

                $loanDetail->update(['status' => 'dikembalikan']);

                if ($resolution === 'Dikembalikan Bagus') {
                    $copy->update([
                        'kondisi' => 'Bagus',
                        'status' => 'Tersedia',
                    ]);
                } elseif ($resolution === 'Dikembalikan Rusak') {
                    $copy->update([
                        'kondisi' => 'Rusak',
                        'status' => 'Perawatan',
                    ]);

                    Fine::query()->create([
                        'id_detail_pengembalian' => $returnDetail->id,
                        'jenis_denda' => 'Rusak',
                        'jumlah_denda' => self::DAMAGED_FINE,
                        'jumlah_dibayar' => 0,
                        'status_pembayaran' => 'Belum Bayar',
                        'keterangan' => 'Denda kondisi buku rusak saat pengembalian.',
                    ]);
                } else {
                    $copy->update([
                        'kondisi' => 'Hilang',
                        'status' => 'Perawatan',
                    ]);

                    Fine::query()->create([
                        'id_detail_pengembalian' => $returnDetail->id,
                        'jenis_denda' => 'Hilang',
                        'jumlah_denda' => self::LOST_FINE,
                        'jumlah_dibayar' => 0,
                        'status_pembayaran' => 'Belum Bayar',
                        'keterangan' => 'Denda eksemplar dinyatakan hilang.',
                    ]);
                }

                if ($lateDays > 0) {
                    Fine::query()->create([
                        'id_detail_pengembalian' => $returnDetail->id,
                        'jenis_denda' => 'Terlambat',
                        'jumlah_denda' => $lateDays * self::DAILY_LATE_FINE,
                        'jumlah_dibayar' => 0,
                        'status_pembayaran' => 'Belum Bayar',
                        'keterangan' => "Terlambat {$lateDays} hari dari jatuh tempo.",
                    ]);
                }

                $affectedBookIds[] = (int) $copy->id_buku;
            }

            $remainingActive = LoanDetail::query()
                ->where('id_peminjaman', $loan->id)
                ->where('status', 'dipinjam')
                ->count();

            if ($remainingActive === 0) {
                $loan->update([
                    'tgl_kembali' => $returnDate->toDateString(),
                    'status' => 'selesai',
                ]);
            }

            foreach (array_unique($affectedBookIds) as $bookId) {
                $this->syncBookStock($bookId);
            }
        });

        return redirect()->route('returns.index')->with('success', 'Pengembalian buku berhasil diproses.');
    }

    public function payFine(Request $request, Fine $fine): RedirectResponse
    {
        $validated = $request->validate([
            'bayar' => ['required', 'numeric', 'min:1'],
        ]);

        $jumlahDenda = (float) $fine->jumlah_denda;
        $dibayarLama = (float) $fine->jumlah_dibayar;
        $sisaDenda = max(0, $jumlahDenda - $dibayarLama);

        if ($sisaDenda <= 0) {
            return redirect()
                ->route('fines.index')
                ->with('center_notification_title', 'Status Denda')
                ->with('center_notification', 'Denda ini sudah lunas.');
        }

        $nominalMasuk = (float) $validated['bayar'];
        $kembalian = max(0, $nominalMasuk - $sisaDenda);
        $diterapkanKeDenda = min($sisaDenda, $nominalMasuk);
        $dibayarBaru = min($jumlahDenda, $dibayarLama + $diterapkanKeDenda);

        $status = 'Belum Bayar';
        if ($dibayarBaru >= $jumlahDenda) {
            $status = 'Lunas';
        } elseif ($dibayarBaru > 0) {
            $status = 'Sebagian';
        }

        $fine->update([
            'jumlah_dibayar' => $dibayarBaru,
            'status_pembayaran' => $status,
            'tgl_pembayaran' => now(),
        ]);

        if ($kembalian > 0) {
            $formattedKembalian = number_format($kembalian, 0, ',', '.');

            return redirect()
                ->route('fines.index')
                ->with('success', 'Pembayaran denda berhasil dicatat.')
                ->with('center_notification_title', 'Uang Kembalian Denda')
                ->with('center_notification', "Pembayaran diterima. Uang kembalian untuk anggota: Rp {$formattedKembalian}.");
        }

        return redirect()->route('fines.index')->with('success', 'Pembayaran denda berhasil diperbarui.');
    }

    private function generateLoanCode(): string
    {
        do {
            $code = 'PJM-' . date('Ymd') . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (Loan::query()->where('kode_transaksi', $code)->exists());

        return $code;
    }

    private function generateReturnCode(): string
    {
        do {
            $code = 'KMB-' . date('Ymd') . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (BookReturn::query()->where('kode_pengembalian', $code)->exists());

        return $code;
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

    public function memberHistory(): View
    {
        $user = Auth::user();
        
        // Cari data member yang berelasi dengan user yang sedang login
        $member = Member::query()->where('user_id', $user->id)->first();

        if (! $member) {
            $loans = collect();
        } else {
            // Ambil riwayat peminjaman milik member tersebut beserta detail bukunya
            $loans = Loan::query()
                ->with(['officer', 'details.copy.book', 'details.returnDetail.fines'])
                ->where('id_member', $member->id)
                ->latest('id')
                ->paginate(10);
        }

        return view('member.loans.history', compact('loans'));
    }
}