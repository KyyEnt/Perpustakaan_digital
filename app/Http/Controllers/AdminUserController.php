<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\Member;
use App\Models\MemberRegistration;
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
        $userRole = strtolower((string) ($authUser->role->role ?? ''));

        $tab = $request->string('tab')->toString();

        // Jika yang login adalah petugas, paksa tab langsung ke 'member'
        if ($userRole === 'petugas') {
            $tab = 'member';
        } elseif (! in_array($tab, ['staff', 'member'], true)) {
            $tab = 'staff';
        }

        $search = trim((string) $request->string('search'));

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
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'member_page')
            ->withQueryString();

        // Akun terhapus (soft deleted):
        // - Admin: melihat petugas & member yang terhapus (admin disembunyikan)
        // - Petugas: hanya melihat member yang terhapus
        $allowedTrashedRoles = $userRole === 'admin'
            ? ['petugas', 'member', 'anggota']
            : ['member', 'anggota'];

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
            ->orderByDesc('deleted_at')
            ->paginate(10, ['*'], 'trashed_page')
            ->withQueryString();

        $registrations = MemberRegistration::query()->latest()->get();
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
            ->whereIn(DB::raw('LOWER(role)'), ['petugas'])
            ->pluck('id')
            ->all();

        if (! empty($allowedStaffRoleIds)) {
            $roleRule = ['nullable', 'integer', Rule::in($allowedStaffRoleIds)];
        } else {
            $roleRule = ['nullable', 'integer', Rule::exists('roles', 'id')];
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'role_id' => $roleRule,
            'status' => ['required', 'string', Rule::in(['active', 'inactive'])],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::query()->create([
            'nama' => trim($validated['nama']),
            'email' => strtolower(trim($validated['email'])),
            'role_id' => (int) ($validated['role_id'] ?? $petugasRoleId),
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
            'no_kartu_member' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('members', 'no_kartu_member')->whereNull('deleted_at'),
            ],
            'limit_pinjam_buku' => ['nullable', 'integer', 'min:1', 'max:50'],
            'jenis_kelamin' => ['nullable', 'string', Rule::in(['P', 'L'])],
            'no_telp' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:500'],
        ]);

        $memberRoleId = $this->resolveMemberRoleId();
        $cardNumber = ! empty($validated['no_kartu_member'])
            ? trim($validated['no_kartu_member'])
            : $this->generateMemberCardNumber();

        DB::transaction(function () use ($validated, $memberRoleId, $cardNumber): void {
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

    public function edit(Request $request, User $user): View
    {
        $user->load(['role', 'member' => fn ($q) => $q->withTrashed()]);

        $isMemberView = $request->string('type')->toString() === 'member'
            || $user->hasRole('member')
            || $user->member !== null;

        if ($isMemberView) {
            $suggestedCardNumber = $user->member?->no_kartu_member ?? $this->generateMemberCardNumber();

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
            || $user->hasRole('member')
            || $user->member !== null;

        if ($isMember) {
            $validated = $request->validate([
                'nama' => ['required', 'string', 'max:150'],
                'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)->whereNull('deleted_at')],
                'status' => ['required', 'string', Rule::in(['active', 'inactive'])],
                'password' => ['nullable', 'string', 'min:8'],
                'no_kartu_member' => [
                    'required',
                    'string',
                    'max:50',
                    Rule::unique('members', 'no_kartu_member')->ignore($user->member?->id)->whereNull('deleted_at'),
                ],
                'limit_pinjam_buku' => ['required', 'integer', 'min:1', 'max:50'],
                'jenis_kelamin' => ['required', 'string', Rule::in(['P', 'L'])],
                'no_telp' => ['nullable', 'string', 'max:30'],
                'alamat' => ['nullable', 'string', 'max:500'],
            ]);

            $memberRoleId = $this->resolveMemberRoleId();

            DB::transaction(function () use ($user, $validated, $memberRoleId): void {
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

                $existingMember = Member::withTrashed()->where('user_id', $user->id)->first();
                $memberPayload = [
                    'no_kartu_member' => trim($validated['no_kartu_member']),
                    'limit_pinjam_buku' => (int) $validated['limit_pinjam_buku'],
                    'jenis_kelamin' => $validated['jenis_kelamin'],
                    'no_telp' => isset($validated['no_telp']) ? trim($validated['no_telp']) : null,
                    'alamat' => isset($validated['alamat']) ? trim($validated['alamat']) : null,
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

        $actorRole = strtolower((string) (auth()->user()->role->role ?? ''));
        $targetRole = strtolower((string) ($user->role->role ?? ''));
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

        if ($isMemberTarget && $user->member) {
            $loanMemberColumn = Schema::hasColumn('loans', 'id_member') ? 'id_member' : 'member_id';

            $hasActiveLoans = Loan::query()
                ->where($loanMemberColumn, $user->member->id)
                ->whereIn(DB::raw('LOWER(status)'), ['aktif', 'active', 'dipinjam'])
                ->exists();

            if ($hasActiveLoans) {
                return back()->with('error', 'Akun member tidak dapat dihapus karena masih memiliki peminjaman buku yang aktif.');
            }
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
        $actorRole = strtolower((string) (auth()->user()->role->role ?? ''));

        $user = User::withTrashed()
            ->with(['role', 'member' => fn ($q) => $q->withTrashed()])
            ->findOrFail($id);

        $targetRole = strtolower((string) ($user->role->role ?? ''));
        $isMemberTarget = in_array($targetRole, ['member', 'anggota'], true) || $user->member !== null;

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

        DB::transaction(function () use ($user, $isMemberTarget): void {
            $user->restore();
            $user->forceFill(['status' => 'active'])->save();

            if ($user->member) {
                if ($user->member->trashed()) {
                    $user->member->restore();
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

    private function generateMemberCardNumber(): string
    {
        do {
            $code = 'MBR-' . date('Y') . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (Member::withTrashed()->where('no_kartu_member', $code)->exists());

        return $code;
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

    public function pendingMembers(): View
    {
        $registrations = MemberRegistration::query()->latest()->get();

        return view('admin.users.pending', compact('registrations'));
    }

    public function approveMember(int $id): RedirectResponse
    {
        $reg = MemberRegistration::query()->findOrFail($id);
        $memberRoleId = $this->resolveMemberRoleId();

        DB::transaction(function () use ($reg, $memberRoleId): void {
            $existingUser = User::withTrashed()
                ->whereRaw('LOWER(email) = ?', [strtolower((string) $reg->email)])
                ->first();

            if ($existingUser) {
                if ($existingUser->trashed()) {
                    $existingUser->restore();
                }

                $existingUser->forceFill([
                    'nama' => $reg->nama,
                    'role_id' => $memberRoleId,
                    'status' => 'active',
                ])->save();

                $user = $existingUser;
            } else {
                $user = User::query()->create([
                    'nama' => $reg->nama,
                    'email' => strtolower(trim((string) $reg->email)),
                    'password' => $reg->password,
                    'role_id' => $memberRoleId,
                    'status' => 'active',
                ]);
            }

            $existingMember = Member::withTrashed()->where('user_id', $user->id)->first();
            $memberPayload = [
                'limit_pinjam_buku' => $existingMember?->limit_pinjam_buku ?? 3,
                'jenis_kelamin' => $reg->jenis_kelamin ?? $existingMember?->jenis_kelamin,
                'alamat' => $reg->alamat ?? $existingMember?->alamat,
                'no_telp' => $reg->no_telp ?? $existingMember?->no_telp,
            ];

            if ($existingMember) {
                if ($existingMember->trashed()) {
                    $existingMember->restore();
                }
                $existingMember->update($memberPayload);
            } else {
                Member::query()->create(array_merge([
                    'user_id' => $user->id,
                    'no_kartu_member' => $this->generateMemberCardNumber(),
                ], $memberPayload));
            }

            $reg->delete();
        });

        return redirect()->back()->with('success', 'Pendaftaran berhasil disetujui dan akun member telah dibuat.');
    }

    public function rejectMember(int $id): RedirectResponse
    {
        $reg = MemberRegistration::query()->findOrFail($id);
        $reg->delete();

        return redirect()->back()->with('success', 'Pendaftaran ditolak dan data dihapus.');
    }
}