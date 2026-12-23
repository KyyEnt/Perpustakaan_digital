<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $authUser = auth()->user();
        $userRole = strtolower(trim((string) ($authUser->role->role ?? '')));

        $tab = $request->string('tab')->toString();

        // Jika yang login adalah petugas, paksa tab langsung ke 'member'
        if ($userRole === 'petugas') {
            $tab = 'member';
        } elseif (! in_array($tab, ['staff', 'member'], true)) {
            $tab = 'staff';
        }

        $search = trim((string) $request->string('search'));
        $userOrderColumn = Schema::hasColumn('users', 'updated_at') ? 'updated_at' : 'id';

        // Sembunyikan akun admin; tampilkan hanya petugas untuk admin
        if ($userRole === 'admin') {
            $staffUsers = User::query()
                ->with('role')
                ->whereHas('role', fn ($r) => $r->whereRaw('LOWER(role) = ?', ['petugas']))
                ->when($search !== '' && $tab === 'staff', function ($q) use ($search): void {
                    $q->where(function ($sub) use ($search): void {
                        $sub->where('nama', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhereHas('role', fn ($r) => $r->where('role', 'like', "%{$search}%"));
                    });
                })
                ->orderByDesc($userOrderColumn)
                ->orderByDesc('id')
                ->paginate(10, ['*'], 'staff_page')
                ->withQueryString();
        } else {
            $staffUsers = User::query()
                ->whereRaw('1 = 0')
                ->paginate(10, ['*'], 'staff_page')
                ->withQueryString();
        }

        $memberUsers = User::query()
            ->with(['role', 'member' => fn ($m) => $m->withTrashed()])
            ->where(function ($q): void {
                $q->whereHas('role', fn ($r) => $r->whereIn(DB::raw('LOWER(role)'), ['member', 'anggota']))
                    ->orWhereHas('member', fn ($m) => $m->withTrashed());
            })
            ->where(function ($q): void {
                $q->whereNull('status')
                    ->orWhere('status', '!=', 'pending');
            })
            ->when($search !== '' && $tab === 'member', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('member', fn ($m) => $m->withTrashed()
                            ->where(function ($ms) use ($search): void {
                                $ms->where('no_kartu_member', 'like', "%{$search}%")
                                    ->orWhere('no_telp', 'like', "%{$search}%");
                            }));
                });
            })
            ->orderByDesc($userOrderColumn)
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'member_page')
            ->withQueryString();

        // Akun terhapus (soft deleted):
        // - Admin: melihat petugas & member yang terhapus (admin disembunyikan)
        // - Petugas: hanya melihat member yang terhapus
        $allowedTrashedRoles = $userRole === 'admin'
            ? ['petugas', 'member', 'anggota']
            : ['member', 'anggota'];

        $trashedOrderColumn = Schema::hasColumn('users', 'deleted_at') ? 'deleted_at' : 'id';

        $trashedUsers = User::onlyTrashed()
            ->with(['role', 'member' => fn ($q) => $q->withTrashed()])
            ->whereHas('role', fn ($r) => $r->whereIn(DB::raw('LOWER(role)'), $allowedTrashedRoles))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('member', fn ($m) => $m->withTrashed()
                            ->where(function ($ms) use ($search): void {
                                $ms->where('no_kartu_member', 'like', "%{$search}%")
                                    ->orWhere('no_telp', 'like', "%{$search}%");
                            }));
                });
            })
            ->orderByDesc($trashedOrderColumn)
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'trashed_page')
            ->withQueryString();

        $registrations = $this->pendingMemberQuery()->get();
        $pendingCount = $registrations->count();

        return view('admin.users.index', compact(
            'tab',
            'search',
            'staffUsers',
            'memberUsers',
            'trashedUsers',
            'pendingCount',
            'registrations'
        ));
    }

    public function createStaff(): View
    {
        $petugasRoleId = $this->resolveRoleId('petugas', 2);

        return view('admin.users.create-staff', compact('petugasRoleId'));
    }

    public function storeStaff(Request $request): RedirectResponse
    {
        $petugasRoleId = $this->resolveRoleId('petugas', 2);

        $allowedStaffRoleIds = Role::query()
            ->whereIn(DB::raw('LOWER(role)'), ['petugas', 'staff'])
            ->pluck('id')
            ->when($petugasRoleId, fn($col) => $col->push((int) $petugasRoleId))
            ->unique()
            ->values()
            ->all();

        $roleRule = ! empty($allowedStaffRoleIds)
            ? ['nullable', 'integer', Rule::in($allowedStaffRoleIds)]
            : ['nullable', 'integer', Rule::exists('roles', 'id')];

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'role_id' => $roleRule,
            'status' => ['required', 'string', Rule::in(['active', 'inactive'])],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $finalRoleId = (int) ($validated['role_id'] ?? $petugasRoleId);

        User::query()->create([
            'nama' => trim($validated['nama']),
            'email' => strtolower(trim($validated['email'])),
            'role_id' => $finalRoleId,
            'status' => $validated['status'],
            'password' => $this->formatPasswordForUser($validated['password']),
        ]);

        return redirect()
            ->route('admin.users.index', ['tab' => 'staff'])
            ->with('success', 'Akun petugas baru berhasil ditambahkan.');
    }

    public function createMember(): View
    {
        $suggestedCardNumber = $this->generateMemberCardNumber();
        $memberRoleId = $this->resolveMemberRoleId();

        return view('admin.users.create-member', compact('suggestedCardNumber', 'memberRoleId'));
    }

    public function storeMember(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'status' => ['required', 'string', Rule::in(['active', 'inactive'])],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'limit_pinjam_buku' => ['nullable', 'integer', 'min:1', 'max:50'],
            'jenis_kelamin' => ['required', 'string', Rule::in(['P', 'L'])],
            'no_telp' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:500'],
        ]);

        $memberRoleId = $this->resolveMemberRoleId();

        DB::transaction(function () use ($validated, $memberRoleId): void {
            $cardNumber = $this->generateMemberCardNumber();

            $user = User::query()->create([
                'nama' => trim($validated['nama']),
                'email' => strtolower(trim($validated['email'])),
                'role_id' => $memberRoleId,
                'status' => $validated['status'],
                'password' => $this->formatPasswordForUser($validated['password']),
            ]);

            Member::query()->create([
                'user_id' => $user->id,
                'no_kartu_member' => $cardNumber,
                'limit_pinjam_buku' => (int) ($validated['limit_pinjam_buku'] ?? 3),
                'jenis_kelamin' => $validated['jenis_kelamin'] ?? null,
                'no_telp' => isset($validated['no_telp']) ? trim($validated['no_telp']) : null,
                'alamat' => isset($validated['alamat']) ? trim($validated['alamat']) : null,
            ]);
        });

        return redirect()
            ->route('admin.users.index', ['tab' => 'member'])
            ->with('success', 'Akun dan keanggotaan member baru berhasil ditambahkan.');
    }

    /**
     * Pendaftaran mandiri calon member: langsung tersimpan di tabel `users` & `members`
     * dengan status `pending` hingga disetujui oleh admin/petugas.
     */
    public function registerMember(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'jenis_kelamin' => ['nullable', 'string', Rule::in(['P', 'L'])],
            'no_telp' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:500'],
        ]);

        $memberRoleId = $this->resolveMemberRoleId();

        DB::transaction(function () use ($validated, $memberRoleId): void {
            $user = User::query()->create([
                'nama' => trim($validated['nama']),
                'email' => strtolower(trim($validated['email'])),
                'role_id' => $memberRoleId,
                'status' => 'pending',
                'password' => $this->formatPasswordForUser($validated['password']),
            ]);

            Member::query()->create([
                'user_id' => $user->id,
                'no_kartu_member' => $this->generateMemberCardNumber(),
                'limit_pinjam_buku' => 3,
                'jenis_kelamin' => $validated['jenis_kelamin'] ?? null,
                'no_telp' => isset($validated['no_telp']) ? trim($validated['no_telp']) : null,
                'alamat' => isset($validated['alamat']) ? trim($validated['alamat']) : null,
            ]);
        });

        return back()->with('success', 'Pendaftaran berhasil dikirim dan menunggu persetujuan petugas/admin.');
    }

    public function edit(Request $request, User $user): View
    {
        $user->load(['role', 'member' => fn ($q) => $q->withTrashed()]);

        $isMemberView = $request->string('type')->toString() === 'member'
            || $user->hasRole('member')
            || $user->hasRole('anggota')
            || $user->member !== null;

        if ($isMemberView) {
            $suggestedCardNumber = $user->member?->no_kartu_member ?: $this->generateMemberCardNumber();

            return view('admin.users.edit-member', compact('user', 'suggestedCardNumber'));
        }

        $staffRoles = Role::query()
            ->whereIn(DB::raw('LOWER(role)'), ['admin', 'petugas'])
            ->orderBy('id')
            ->get();

        return view('admin.users.edit-staff', compact('user', 'staffRoles'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $user->load(['role', 'member' => fn ($q) => $q->withTrashed()]);

        $isMember = $request->boolean('is_member')
            || $request->string('type')->toString() === 'member'
            || $user->hasRole('member')
            || $user->hasRole('anggota')
            || $user->member !== null;

        if ($isMember) {
            $existingMember = Member::withTrashed()->where('user_id', $user->id)->first();

            $validated = $request->validate([
                'nama' => ['required', 'string', 'max:150'],
                'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)->whereNull('deleted_at')],
                'status' => ['required', 'string', Rule::in(['active', 'inactive', 'pending'])],
                'password' => ['nullable', 'string', 'min:8'],
                'no_kartu_member' => [
                    'nullable',
                    'string',
                    'max:20',
                    'regex:/^MBR-\d{4}-\d{3,}$/i',
                    Rule::unique('members', 'no_kartu_member')->ignore($existingMember?->id),
                ],
                'limit_pinjam_buku' => ['nullable', 'integer', 'min:1', 'max:50'],
                'jenis_kelamin' => ['required', 'string', Rule::in(['P', 'L'])],
                'no_telp' => ['nullable', 'string', 'max:30'],
                'alamat' => ['nullable', 'string', 'max:500'],
            ]);

            $memberRoleId = $this->resolveMemberRoleId();
            $cardNumber = $existingMember?->no_kartu_member
                ?: (! empty($validated['no_kartu_member'])
                    ? strtoupper(trim($validated['no_kartu_member']))
                    : $this->generateMemberCardNumber());

            DB::transaction(function () use ($user, $existingMember, $validated, $memberRoleId, $cardNumber): void {
                $userPayload = [
                    'nama' => trim($validated['nama']),
                    'email' => strtolower(trim($validated['email'])),
                    'role_id' => $memberRoleId,
                    'status' => $validated['status'],
                ];

                if (! empty($validated['password'])) {
                    $userPayload['password'] = $this->formatPasswordForUser($validated['password']);
                }

                $user->update($userPayload);

                $memberPayload = [
                    'no_kartu_member' => $cardNumber,
                    'limit_pinjam_buku' => (int) ($validated['limit_pinjam_buku'] ?? $existingMember?->limit_pinjam_buku ?? 3),
                    'jenis_kelamin' => $validated['jenis_kelamin'] ?? $existingMember?->jenis_kelamin,
                    'no_telp' => array_key_exists('no_telp', $validated)
                        ? (filled($validated['no_telp']) ? trim((string) $validated['no_telp']) : null)
                        : $existingMember?->no_telp,
                    'alamat' => array_key_exists('alamat', $validated)
                        ? (filled($validated['alamat']) ? trim((string) $validated['alamat']) : null)
                        : $existingMember?->alamat,
                ];

                if ($existingMember) {
                    if ($existingMember->trashed()) {
                        $existingMember->restore();
                    }
                    $existingMember->update($memberPayload);
                } else {
                    Member::query()->create(array_merge(['user_id' => $user->id], $memberPayload));
                }
            });

            return redirect()
                ->route('admin.users.index', ['tab' => 'member'])
                ->with('success', 'Data akun dan keanggotaan member berhasil diperbarui.');
        }

        $allowedStaffRoleIds = Role::query()
            ->whereIn(DB::raw('LOWER(role)'), ['admin', 'petugas'])
            ->pluck('id')
            ->all();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)->whereNull('deleted_at')],
            'role_id' => ['required', 'integer', Rule::in($allowedStaffRoleIds)],
            'status' => ['required', 'string', Rule::in(['active', 'inactive'])],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $userPayload = [
            'nama' => trim($validated['nama']),
            'email' => strtolower(trim($validated['email'])),
            'role_id' => (int) $validated['role_id'],
            'status' => $validated['status'],
        ];

        if (! empty($validated['password'])) {
            $userPayload['password'] = $this->formatPasswordForUser($validated['password']);
        }

        $user->update($userPayload);

        return redirect()
            ->route('admin.users.index', ['tab' => 'staff'])
            ->with('success', 'Data akun admin/petugas berhasil diperbarui.');
    }

    /**
     * Menghapus akun (Soft Delete):
     * - Admin: bisa menghapus petugas dan member (role admin dilindungi).
     * - Petugas: hanya bisa menghapus role member.
     */
    public function destroy(User $user): RedirectResponse
    {
        $user->loadMissing(['role', 'member']);

        $actorRole = strtolower(trim((string) (auth()->user()->role->role ?? '')));
        $targetRole = strtolower(trim((string) ($user->role->role ?? '')));
        $isMemberTarget = in_array($targetRole, ['member', 'anggota'], true) || $user->member !== null;

        if ($targetRole === 'admin') {
            return back()->with('error', 'Akun dengan role Admin dilindungi dan tidak dapat dihapus.');
        }

        if ((int) auth()->id() === (int) $user->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang Anda gunakan.');
        }

        if ($actorRole === 'petugas' && ! $isMemberTarget) {
            return back()->with('error', 'Petugas hanya diizinkan menghapus akun dengan role Member.');
        }

        if ($actorRole === 'admin' && $targetRole !== 'petugas' && ! $isMemberTarget) {
            return back()->with('error', 'Akun ini tidak dapat dihapus.');
        }

        if ($isMemberTarget && $user->member && $this->memberHasActiveLoans($user)) {
            return back()->with('error', 'Akun member tidak dapat dihapus karena masih memiliki peminjaman buku yang aktif.');
        }

        DB::transaction(function () use ($user): void {
            if ($user->member) {
                $user->member->delete();
            }

            $user->delete();
        });

        $tabRedirect = ($actorRole === 'admin' && $targetRole === 'petugas') ? 'staff' : 'member';

        return redirect()
            ->route('admin.users.index', ['tab' => $tabRedirect])
            ->with('success', "Akun {$user->nama} berhasil dihapus (soft delete).");
    }

    /**
     * Memulihkan akun (Restore Soft Delete):
     * - Admin: bisa memulihkan akun petugas dan member.
     * - Petugas: hanya bisa memulihkan akun role member.
     */
    public function restore(int $id): RedirectResponse
    {
        $actorRole = strtolower(trim((string) (auth()->user()->role->role ?? '')));

        $user = User::withTrashed()
            ->with(['role', 'member' => fn ($q) => $q->withTrashed()])
            ->findOrFail($id);

        $targetRole = strtolower(trim((string) ($user->role->role ?? '')));
        $memberRecord = Member::withTrashed()->where('user_id', $user->id)->first();
        $isMemberTarget = in_array($targetRole, ['member', 'anggota'], true) || $memberRecord !== null;

        if ($targetRole === 'admin') {
            return back()->with('error', 'Akun dengan role Admin tidak dapat dipulihkan melalui fitur ini.');
        }

        if ($actorRole === 'petugas' && ! $isMemberTarget) {
            return back()->with('error', 'Petugas hanya diizinkan memulihkan akun dengan role Member.');
        }

        if ($actorRole === 'admin' && $targetRole !== 'petugas' && ! $isMemberTarget) {
            return back()->with('error', 'Akun ini tidak dapat dipulihkan.');
        }

        if (! $user->trashed()) {
            return back()->with('error', 'Akun tersebut tidak dalam status terhapus.');
        }

        DB::transaction(function () use ($user, $memberRecord, $isMemberTarget): void {
            $user->restore();

            $restorePayload = ['status' => 'active'];
            if (Schema::hasColumn('users', 'role_id')) {
                $restorePayload['role_id'] = $isMemberTarget ? $this->resolveMemberRoleId() : $user->role_id;
            }
            $user->forceFill($restorePayload)->save();

            if ($memberRecord) {
                if ($memberRecord->trashed()) {
                    $memberRecord->restore();
                }
                if (empty($memberRecord->no_kartu_member)) {
                    $memberRecord->update([
                        'no_kartu_member' => $this->generateMemberCardNumber(),
                    ]);
                }
            } elseif ($isMemberTarget) {
                Member::query()->create([
                    'user_id' => $user->id,
                    'no_kartu_member' => $this->generateMemberCardNumber(),
                    'limit_pinjam_buku' => 3,
                ]);
            }
        });

        $tabRedirect = ($actorRole === 'admin' && $targetRole === 'petugas') ? 'staff' : 'member';

        return redirect()
            ->route('admin.users.index', ['tab' => $tabRedirect])
            ->with('success', "Akun {$user->nama} berhasil dipulihkan.");
    }

    /**
     * Auto-generate nomor kartu member unik dengan panjang tepat 10 karakter (varchar(10)).
     */
    private function generateMemberCardNumber(): string
    {
        $year = now()->format('Y'); // otomatis mengikuti tahun berjalan, misal 2026 -> 2027
        $prefix = "MBR-{$year}-";

        $existingCards = Member::query()
            ->withTrashed() // hapus ->withTrashed() jika model Member tidak memakai SoftDeletes
            ->where('no_kartu_member', 'like', $prefix . '%')
            ->lockForUpdate()
            ->pluck('no_kartu_member');

        $maxSeq = 0;
        foreach ($existingCards as $card) {
            if (preg_match('/^MBR-' . preg_quote($year, '/') . '-(\d+)$/i', trim((string) $card), $matches)) {
                $seq = (int) $matches[1];
                if ($seq > $maxSeq) {
                    $maxSeq = $seq;
                }
            }
        }

        $nextSeq = $maxSeq + 1;

        return $prefix . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Mengecek peminjaman aktif secara aman menyesuaikan nama tabel & kolom di database.
     */
    private function memberHasActiveLoans(User $user): bool
    {
        if (! $user->member) {
            return false;
        }

        $loanModel = new Loan();
        $loanTable = $loanModel->getTable();

        if (! Schema::hasTable($loanTable)) {
            return false;
        }

        $candidateColumns = ['id_member', 'member_id', 'anggota_id', 'id_anggota', 'user_id'];
        $column = null;

        foreach ($candidateColumns as $candidate) {
            if (Schema::hasColumn($loanTable, $candidate)) {
                $column = $candidate;
                break;
            }
        }

        if ($column === null) {
            return false;
        }

        $referenceId = $column === 'user_id' ? $user->id : $user->member->id;

        $query = $loanModel->newQuery()->where($column, $referenceId);

        if (Schema::hasColumn($loanTable, 'status')) {
            $query->whereIn(DB::raw('LOWER(status)'), ['aktif', 'active', 'dipinjam', 'borrowed']);
        } elseif (Schema::hasColumn($loanTable, 'tanggal_kembali')) {
            $query->whereNull('tanggal_kembali');
        }

        return $query->exists();
    }

    private function resolveRoleId(string $roleName, int $fallbackId): int
    {
        $id = Role::query()
            ->whereRaw('LOWER(role) = ?', [strtolower($roleName)])
            ->value('id');

        return $id ? (int) $id : $fallbackId;
    }

    private function resolveMemberRoleId(): int
    {
        $id = Role::query()
            ->whereIn(DB::raw('LOWER(role)'), ['member', 'anggota'])
            ->orderBy('id')
            ->value('id');

        return $id ? (int) $id : 3;
    }

    private function formatPasswordForUser(string $plainPassword): string
    {
        $casts = (new User())->getCasts();
        if (($casts['password'] ?? null) === 'hashed') {
            return $plainPassword;
        }

        return Hash::make($plainPassword);
    }

    private function pendingMemberQuery()
    {
        $orderColumn = Schema::hasColumn('users', 'created_at') ? 'created_at' : 'id';

        return User::query()
            ->with(['role', 'member' => fn ($m) => $m->withTrashed()])
            ->where('status', 'pending')
            ->where(function ($q): void {
                $q->whereHas('role', fn ($r) => $r->whereIn(DB::raw('LOWER(role)'), ['member', 'anggota']))
                    ->orWhereHas('member', fn ($m) => $m->withTrashed());
            })
            ->orderByDesc($orderColumn)
            ->orderByDesc('id');
    }

    public function pendingMembers(): View
    {
        $registrations = $this->pendingMemberQuery()->get();

        return view('admin.users.pending', compact('registrations'));
    }

    public function approveMember(int $id): RedirectResponse
    {
        $user = $this->pendingMemberQuery()->findOrFail($id);
        $memberRoleId = $this->resolveMemberRoleId();

        DB::transaction(function () use ($user, $memberRoleId): void {
            $user->forceFill([
                'role_id' => $memberRoleId,
                'status' => 'active',
            ])->save();

            $existingMember = Member::withTrashed()->where('user_id', $user->id)->first();
            if ($existingMember) {
                if ($existingMember->trashed()) {
                    $existingMember->restore();
                }
                if (empty($existingMember->no_kartu_member)) {
                    $existingMember->update([
                        'no_kartu_member' => $this->generateMemberCardNumber(),
                    ]);
                }
            } else {
                Member::query()->create([
                    'user_id' => $user->id,
                    'no_kartu_member' => $this->generateMemberCardNumber(),
                    'limit_pinjam_buku' => 3,
                ]);
            }
        });

        return redirect()->back()->with('success', 'Pendaftaran berhasil disetujui dan akun member telah diaktifkan.');
    }

    public function rejectMember(int $id): RedirectResponse
    {
        $user = $this->pendingMemberQuery()->findOrFail($id);

        DB::transaction(function () use ($user): void {
            Member::withTrashed()->where('user_id', $user->id)->forceDelete();
            $user->forceDelete();
        });

        return redirect()->back()->with('success', 'Pendaftaran ditolak dan data dihapus.');
    }
}