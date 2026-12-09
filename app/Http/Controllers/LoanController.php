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
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoanController extends Controller
{
    private const DAILY_LATE_FINE = 2000;
    private const DAMAGED_FINE = 15000;
    private const LOST_FINE = 50000;

    private const FINE_STATUS_UNPAID = 'Belum Bayar';
    private const FINE_STATUS_PARTIAL = 'Sebagian';
    private const FINE_STATUS_PAID = 'Lunas';

    public function index(Request $request): View
    {
        $query = Loan::query()
            ->with(['member.user', 'officer', 'details.copy.book', 'details.copy.rack', 'details.returnDetail.fines'])
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->string('status'));
        }

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($q) use ($search): void {
                $q->where('kode_transaksi', 'like', "%{$search}%")
                    ->orWhereHas('member', fn ($m) => $m->where('no_kartu_member', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('nama', 'like', "%{$search}%")))
                    ->orWhereHas('details.copy.book', fn ($b) => $b->where('judul', 'like', "%{$search}%"));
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

        $hasItemDueDate = Schema::hasColumn('detail_peminjaman', 'tgl_jatuh_tempo');

        return view('loans.index', compact('loans', 'members', 'availableCopies', 'hasItemDueDate'));
    }

    public function returnsIndex(Request $request): View
    {
        $query = Loan::query()
            ->with(['member.user', 'officer', 'details.copy.book', 'details.copy.rack'])
            ->where('status', 'aktif')
            ->latest('id');

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($q) use ($search): void {
                $q->where('kode_transaksi', 'like', "%{$search}%")
                    ->orWhereHas('member', fn ($m) => $m->where('no_kartu_member', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('nama', 'like', "%{$search}%")))
                    ->orWhereHas('details.copy', fn ($c) => $c->where('kode_barcode', 'like', "%{$search}%")
                        ->orWhereHas('book', fn ($b) => $b->where('judul', 'like', "%{$search}%")));
            });
        }

        $activeLoans = $query->paginate(10)->withQueryString();
        $hasItemDueDate = Schema::hasColumn('detail_peminjaman', 'tgl_jatuh_tempo');

        return view('returns.index', compact('activeLoans', 'hasItemDueDate'));
    }

    public function finesIndex(Request $request): View
    {
        $memberSearch = trim((string) $request->input('member', ''));
        $showAll = $request->boolean('tampilkan_semua');
        $statusFilter = trim((string) $request->input('status_pembayaran', ''));

        $query = Fine::query()
            ->with([
                'returnDetail.loanDetail.loan.member.user',
                'returnDetail.loanDetail.copy.book',
            ])
            ->latest('id');

        // Pencarian berdasarkan nama member atau nomor kartu anggota.
        if ($memberSearch !== '') {
            $query->whereHas('returnDetail.loanDetail.loan.member', function ($memberQuery) use ($memberSearch): void {
                $memberQuery->where('no_kartu_member', 'like', "%{$memberSearch}%")
                    ->orWhereHas('user', function ($userQuery) use ($memberSearch): void {
                        $userQuery->where('nama', 'like', "%{$memberSearch}%");
                    });
            });
        }

        // Filter status pembayaran.
        if ($statusFilter !== '') {
            if (in_array($statusFilter, [self::FINE_STATUS_UNPAID, 'Belum Lunas'], true)) {
                $query->whereIn('status_pembayaran', [self::FINE_STATUS_UNPAID, 'Belum Lunas']);
            } elseif (in_array($statusFilter, [self::FINE_STATUS_PARTIAL, self::FINE_STATUS_PAID], true)) {
                $query->where('status_pembayaran', $statusFilter);
            }
        }

        // Saat halaman pertama kali dibuka, daftar denda dikosongkan.
        // Data baru ditampilkan setelah mencari member atau memilih Tampilkan Semua.
        if ($memberSearch === '' && ! $showAll) {
            $query->whereRaw('1 = 0');
        }

        // Rekap mengikuti pencarian dan filter yang sedang aktif.
        $totalDataDenda = (clone $query)->count();
        $totalTagihan = (clone $query)->sum('jumlah_denda');
        $totalPendapatan = (clone $query)->sum('jumlah_dibayar');
        $sisaTagihan = max(0, (float) $totalTagihan - (float) $totalPendapatan);
        $jumlahLunas = (clone $query)->where('status_pembayaran', self::FINE_STATUS_PAID)->count();

        $fines = $query->paginate(10)->withQueryString();

        return view('fines.index', compact(
            'fines',
            'memberSearch',
            'showAll',
            'statusFilter',
            'totalDataDenda',
            'totalTagihan',
            'totalPendapatan',
            'sisaTagihan',
            'jumlahLunas'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_member' => ['required', 'integer', Rule::exists('members', 'id')],
            'tgl_pinjam' => ['required', 'date'],
            'tgl_jatuh_tempo' => ['required', 'date', 'after_or_equal:tgl_pinjam'],
            'copy_ids' => ['required', 'array', 'min:1'],
            'copy_ids.*' => ['required', 'integer', 'distinct', Rule::exists('eksemplar_buku', 'id')],
            'item_due_dates' => ['nullable', 'array'],
            'item_due_dates.*' => ['nullable', 'date'],
        ]);

        $hasItemDueDate = Schema::hasColumn('detail_peminjaman', 'tgl_jatuh_tempo');
        $defaultDueDate = Carbon::parse($validated['tgl_jatuh_tempo']);

        try {
            DB::transaction(function () use ($validated, $hasItemDueDate, $defaultDueDate): void {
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
                            'copy_ids' => "Eksemplar {$copy->kode_barcode} tidak tersedia untuk dipinjam.",
                        ]);
                    }
                }

                $maxDueDate = $defaultDueDate->copy();
                $itemDueMap = [];
                foreach ($validated['copy_ids'] as $copyId) {
                    $rawDue = $validated['item_due_dates'][(string) $copyId] ?? $validated['item_due_dates'][$copyId] ?? null;
                    $due = $rawDue ? Carbon::parse($rawDue) : $defaultDueDate->copy();
                    if ($due->lt(Carbon::parse($validated['tgl_pinjam']))) {
                        throw ValidationException::withMessages([
                            'item_due_dates' => 'Tanggal jatuh tempo per buku tidak boleh lebih awal dari tanggal pinjam.',
                        ]);
                    }
                    $itemDueMap[(int) $copyId] = $due->toDateString();
                    if ($due->gt($maxDueDate)) {
                        $maxDueDate = $due->copy();
                    }
                }

                $loan = Loan::query()->create([
                    'kode_transaksi' => $this->generateLoanCode(),
                    'id_member' => $member->id,
                    'id_petugas' => Auth::id(),
                    'tgl_pinjam' => $validated['tgl_pinjam'],
                    'tgl_jatuh_tempo' => $maxDueDate->toDateString(),
                    'tgl_kembali' => null,
                    'status' => 'aktif',
                ]);

                $affectedBookIds = [];

                foreach ($copies as $copy) {
                    $payload = [
                        'id_peminjaman' => $loan->id,
                        'id_eksemplar' => $copy->id,
                        'status' => 'dipinjam',
                    ];
                    if ($hasItemDueDate) {
                        $payload['tgl_jatuh_tempo'] = $itemDueMap[(int) $copy->id] ?? $defaultDueDate->toDateString();
                    }

                    LoanDetail::query()->create($payload);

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
                ->withErrors($e->errors());
        }

        return redirect()->route('loans.index')->with('success', 'Transaksi peminjaman berhasil dicatat.');
    }

    public function update(Request $request, Loan $loan): RedirectResponse
    {
        $hasReturnedItems = $loan->details()->where('status', 'dikembalikan')->exists();
        if ($loan->status === 'selesai' || $hasReturnedItems) {
            return back()->withErrors([
                'loan' => 'Transaksi yang sudah selesai atau memiliki buku yang sudah dikembalikan tidak dapat diedit.',
            ]);
        }

        $validated = $request->validate([
            'tgl_pinjam' => ['required', 'date'],
            'tgl_jatuh_tempo' => ['required', 'date', 'after_or_equal:tgl_pinjam'],
            'copy_ids' => ['required', 'array', 'min:1'],
            'copy_ids.*' => ['required', 'integer', 'distinct', Rule::exists('eksemplar_buku', 'id')],
            'item_due_dates' => ['nullable', 'array'],
            'item_due_dates.*' => ['nullable', 'date'],
        ]);

        $hasItemDueDate = Schema::hasColumn('detail_peminjaman', 'tgl_jatuh_tempo');
        $defaultDueDate = Carbon::parse($validated['tgl_jatuh_tempo']);

        try {
            DB::transaction(function () use ($loan, $validated, $hasItemDueDate, $defaultDueDate): void {
                $member = Member::query()->lockForUpdate()->findOrFail((int) $loan->id_member);

                $otherActiveCount = LoanDetail::query()
                    ->where('status', 'dipinjam')
                    ->where('id_peminjaman', '!=', $loan->id)
                    ->whereHas('loan', fn ($q) => $q->where('id_member', $member->id)->where('status', 'aktif'))
                    ->count();

                $newCount = count($validated['copy_ids']);
                if ($otherActiveCount + $newCount > (int) $member->limit_pinjam_buku) {
                    throw ValidationException::withMessages([
                        'limit' => "Total pinjaman melebihi limit anggota (pinjaman lain aktif: {$otherActiveCount}, limit: {$member->limit_pinjam_buku}, diminta: {$newCount}).",
                    ]);
                }

                $existingDetails = LoanDetail::query()->where('id_peminjaman', $loan->id)->get();
                $existingCopyIds = $existingDetails->pluck('id_eksemplar')->map(fn ($v) => (int) $v)->all();
                $targetCopyIds = array_map('intval', $validated['copy_ids']);

                $removedCopyIds = array_diff($existingCopyIds, $targetCopyIds);
                $addedCopyIds = array_diff($targetCopyIds, $existingCopyIds);

                $affectedBookIds = [];

                if (! empty($removedCopyIds)) {
                    $removedCopies = BookCopy::query()->whereIn('id', $removedCopyIds)->lockForUpdate()->get();
                    foreach ($removedCopies as $rc) {
                        $rc->update([
                            'status' => $rc->kondisi === 'Hilang' ? 'Perawatan' : 'Tersedia',
                        ]);
                        $affectedBookIds[] = (int) $rc->id_buku;
                    }
                    LoanDetail::query()
                        ->where('id_peminjaman', $loan->id)
                        ->whereIn('id_eksemplar', $removedCopyIds)
                        ->delete();
                }

                if (! empty($addedCopyIds)) {
                    $addedCopies = BookCopy::query()->whereIn('id', $addedCopyIds)->lockForUpdate()->get();
                    foreach ($addedCopies as $ac) {
                        if ($ac->status !== 'Tersedia' || $ac->kondisi === 'Hilang') {
                            throw ValidationException::withMessages([
                                'copy_ids' => "Eksemplar {$ac->kode_barcode} tidak tersedia.",
                            ]);
                        }
                    }
                }

                $maxDueDate = $defaultDueDate->copy();
                $itemDueMap = [];
                foreach ($targetCopyIds as $copyId) {
                    $rawDue = $validated['item_due_dates'][(string) $copyId] ?? $validated['item_due_dates'][$copyId] ?? null;
                    $due = $rawDue ? Carbon::parse($rawDue) : $defaultDueDate->copy();
                    if ($due->lt(Carbon::parse($validated['tgl_pinjam']))) {
                        throw ValidationException::withMessages([
                            'item_due_dates' => 'Tanggal jatuh tempo per buku tidak boleh lebih awal dari tanggal pinjam.',
                        ]);
                    }
                    $itemDueMap[$copyId] = $due->toDateString();
                    if ($due->gt($maxDueDate)) {
                        $maxDueDate = $due->copy();
                    }
                }

                foreach ($targetCopyIds as $copyId) {
                    $detailPayload = [];
                    if ($hasItemDueDate) {
                        $detailPayload['tgl_jatuh_tempo'] = $itemDueMap[$copyId];
                    }

                    $existingDetail = LoanDetail::query()
                        ->where('id_peminjaman', $loan->id)
                        ->where('id_eksemplar', $copyId)
                        ->first();

                    if ($existingDetail) {
                        if (! empty($detailPayload)) {
                            $existingDetail->update($detailPayload);
                        }
                    } else {
                        LoanDetail::query()->create(array_merge([
                            'id_peminjaman' => $loan->id,
                            'id_eksemplar' => $copyId,
                            'status' => 'dipinjam',
                        ], $detailPayload));

                        $copy = BookCopy::query()->lockForUpdate()->findOrFail($copyId);
                        $copy->update(['status' => 'Dipinjam']);
                        $affectedBookIds[] = (int) $copy->id_buku;
                    }
                }

                $loan->update([
                    'tgl_pinjam' => $validated['tgl_pinjam'],
                    'tgl_jatuh_tempo' => $maxDueDate->toDateString(),
                ]);

                foreach (array_unique($affectedBookIds) as $bookId) {
                    $this->syncBookStock($bookId);
                }
            });
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->route('loans.index')->with('success', "Transaksi {$loan->kode_transaksi} berhasil diperbarui.");
    }

    public function destroy(Loan $loan): RedirectResponse
    {
        $hasReturnedItems = $loan->details()->where('status', 'dikembalikan')->exists();
        if ($loan->status === 'selesai' || $hasReturnedItems) {
            return back()->withErrors([
                'loan' => 'Transaksi yang sudah selesai atau sudah memiliki pengembalian buku tidak dapat dihapus.',
            ]);
        }

        $kode = $loan->kode_transaksi;

        DB::transaction(function () use ($loan): void {
            $affectedBookIds = [];
            $details = LoanDetail::query()->where('id_peminjaman', $loan->id)->get();

            foreach ($details as $detail) {
                $copy = BookCopy::query()->lockForUpdate()->find($detail->id_eksemplar);
                if ($copy) {
                    $copy->update([
                        'status' => $copy->kondisi === 'Hilang' ? 'Perawatan' : 'Tersedia',
                    ]);
                    $affectedBookIds[] = (int) $copy->id_buku;
                }
            }

            LoanDetail::query()->where('id_peminjaman', $loan->id)->delete();
            $loan->delete();

            foreach (array_unique($affectedBookIds) as $bookId) {
                $this->syncBookStock($bookId);
            }
        });

        return redirect()->route('loans.index')->with('success', "Transaksi {$kode} berhasil dihapus dan stok eksemplar dikembalikan.");
    }

    public function processReturn(Request $request, Loan $loan): RedirectResponse
    {
        if ($loan->status === 'selesai') {
            return redirect()
                ->route('returns.index')
                ->withErrors(['status' => 'Transaksi peminjaman ini sudah selesai.']);
        }

        $validated = $request->validate([
            'tgl_kembali' => ['nullable', 'date'],
            'selected_detail_ids' => ['required', 'array', 'min:1'],
            'selected_detail_ids.*' => ['required', 'integer', Rule::exists('detail_peminjaman', 'id')],
            'items' => ['required', 'array', 'min:1'],
            'items.*.loan_detail_id' => ['required', 'integer', Rule::exists('detail_peminjaman', 'id')],
            'items.*.status_penyelesaian' => ['required', Rule::in(['Dikembalikan Bagus', 'Dikembalikan Rusak', 'Dinyatakan Hilang'])],
            'items.*.catatan_kondisi' => ['nullable', 'string'],
        ]);

        $selectedIds = array_map('intval', $validated['selected_detail_ids']);
        $itemsByDetailId = collect($validated['items'])->keyBy(fn ($row) => (int) $row['loan_detail_id']);
        $hasItemDueDate = Schema::hasColumn('detail_peminjaman', 'tgl_jatuh_tempo');

        DB::transaction(function () use ($loan, $validated, $selectedIds, $itemsByDetailId, $hasItemDueDate): void {
            $returnDate = ! empty($validated['tgl_kembali'])
                ? Carbon::parse($validated['tgl_kembali'])->startOfDay()
                : Carbon::today();

            $bookReturn = BookReturn::query()->create([
                'kode_pengembalian' => $this->generateReturnCode(),
                'id_peminjaman' => $loan->id,
                'id_petugas' => Auth::id(),
                'waktu_pengembalian' => $returnDate->copy()->setTimeFrom(now()),
            ]);

            $affectedBookIds = [];

            foreach ($selectedIds as $detailId) {
                if (! $itemsByDetailId->has($detailId)) {
                    continue;
                }

                $item = $itemsByDetailId->get($detailId);

                $loanDetail = LoanDetail::query()
                    ->where('id', $detailId)
                    ->where('id_peminjaman', $loan->id)
                    ->firstOrFail();

                if ($loanDetail->status === 'dikembalikan') {
                    continue;
                }

                $rawDue = ($hasItemDueDate && ! empty($loanDetail->tgl_jatuh_tempo))
                    ? $loanDetail->tgl_jatuh_tempo
                    : $loan->tgl_jatuh_tempo;

                $dueDate = Carbon::parse($rawDue)->startOfDay();
                $lateDays = max(0, (int) $dueDate->diffInDays($returnDate, false));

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
                        'status_pembayaran' => self::FINE_STATUS_UNPAID,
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
                        'status_pembayaran' => self::FINE_STATUS_UNPAID,
                        'keterangan' => 'Denda eksemplar dinyatakan hilang.',
                    ]);
                }

                if ($lateDays > 0) {
                    Fine::query()->create([
                        'id_detail_pengembalian' => $returnDetail->id,
                        'jenis_denda' => 'Terlambat',
                        'jumlah_denda' => $lateDays * self::DAILY_LATE_FINE,
                        'jumlah_dibayar' => 0,
                        'status_pembayaran' => self::FINE_STATUS_UNPAID,
                        'keterangan' => "Terlambat {$lateDays} hari (jatuh tempo {$dueDate->format('d/m/Y')}).",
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

        return redirect()->route('returns.index')->with('success', 'Pengembalian buku yang dipilih berhasil diproses.');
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
                ->with('success', 'Denda ini sudah lunas.');
        }

        $nominalMasuk = (float) $validated['bayar'];
        $kembalian = max(0, $nominalMasuk - $sisaDenda);
        $diterapkanKeDenda = min($sisaDenda, $nominalMasuk);
        $dibayarBaru = min($jumlahDenda, $dibayarLama + $diterapkanKeDenda);

        $status = self::FINE_STATUS_UNPAID;
        if ($dibayarBaru >= $jumlahDenda) {
            $status = self::FINE_STATUS_PAID;
        } elseif ($dibayarBaru > 0) {
            $status = self::FINE_STATUS_PARTIAL;
        }

        $fine->update([
            'jumlah_dibayar' => $dibayarBaru,
            'status_pembayaran' => $status,
            'tgl_pembayaran' => now(),
        ]);

        $message = 'Pembayaran denda berhasil dicatat.';
        if ($kembalian > 0) {
            $formattedKembalian = number_format($kembalian, 0, ',', '.');
            $message .= " Kembalian anggota: Rp {$formattedKembalian}.";
        }

        return redirect()->route('fines.index')->with('success', $message);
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
        $member = Member::query()->where('user_id', $user->id)->first();

        if (! $member) {
            $loans = collect();
        } else {
            $loans = Loan::query()
                ->with(['officer', 'details.copy.book', 'details.returnDetail.fines'])
                ->where('id_member', $member->id)
                ->latest('id')
                ->paginate(10);
        }

        return view('member.loans.history', compact('loans'));
    }
}