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
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();
        $userRole = strtolower($user->role->role ?? '');

        $tab = $request->string('tab')->toString();

        // Jika yang login adalah petugas, paksa tab langsung ke 'member'
        if ($userRole === 'petugas') {
            $tab = 'member';
        } elseif (! in_array($tab, ['staff', 'member'], true)) {
            $tab = 'staff';
        }

        $search = trim((string) $request->string('search'));

        // Jika admin, ambil data staff. Jika petugas, buat paginator kosong agar method total() di Blade tidak error.
        if ($userRole === 'admin') {
            $staffUsers = User::query()
                ->with('role')
                ->whereHas('role', fn ($r) => $r->whereIn('role', ['admin', 'petugas']))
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
                ->where('id', 0)
                ->paginate(10, ['*'], 'staff_page')
                ->withQueryString();
        }

        $memberUsers = User::query()
            ->with(['role', 'member'])
            ->where(function ($q): void {
                $q->whereHas('role', fn ($r) => $r->whereIn('role', ['member', 'anggota']))
                    ->orWhereHas('member');
            })
            ->when($search !== '' && $tab === 'member', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('member', fn ($m) => $m->where('no_kartu_member', 'like', "%{$search}%")
                            ->orWhere('no_telp', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'member_page')
            ->withQueryString();

        // Akun terhapus (soft deleted):
        // - Admin: melihat petugas & member yang terhapus
        // - Petugas: hanya melihat member yang terhapus
        $allowedTrashedRoles = $userRole === 'admin'
            ? ['petugas', 'member', 'anggota']
            : ['member', 'anggota'];

        $trashedUsers = User::onlyTrashed()
            ->with(['role', 'member' => fn ($q) => $q->withTrashed()])
            ->whereHas('role', fn ($r) => $r->whereIn('role', $allowedTrashedRoles))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('member', fn ($m) => $m->withTrashed()
                            ->where('no_kartu_member', 'like', "%{$search}%")
                            ->orWhere('no_telp', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('deleted_at')
            ->paginate(10, ['*'], 'trashed_page')
            ->withQueryString();

        // Ambil daftar dan jumlah total pendaftaran yang sedang menunggu persetujuan
        $registrations = MemberRegistration::latest()->get();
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
        $petugasRoleId = (int) (Role::query()->where('role', 'petugas')->value('id') ?? 2);

        return view('admin.users.create-staff', compact('petugasRoleId'));
    }

    public function storeStaff(Request $request): RedirectResponse
    {
        $petugasRoleId = (int) (Role::query()->where('role', 'petugas')->value('id') ?? 2);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'role_id' => ['nullable', 'integer', Rule::exists('roles', 'id')],
            'status' => ['required', 'string', Rule::in(['active', 'inactive'])],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::query()->create([
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'role_id' => (int) ($validated['role_id'] ?? $petugasRoleId),
            'status' => $validated['status'],
            'password' => $validated['password'],
        ]);

        return redirect()
            ->route('admin.users.index', ['tab' => 'staff'])
            ->with('success', 'Akun petugas baru berhasil ditambahkan.');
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
            ->whereIn('role', ['admin', 'petugas'])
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
                'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
                'status' => ['required', 'string', Rule::in(['active', 'inactive'])],
                'password' => ['nullable', 'string', 'min:8'],
                'no_kartu_member' => [
                    'required',
                    'string',
                    'max:50',
                    Rule::unique('members', 'no_kartu_member')->ignore($user->member?->id),
                ],
                'limit_pinjam_buku' => ['required', 'integer', 'min:1', 'max:50'],
                'jenis_kelamin' => ['required', 'string', Rule::in(['P', 'L'])],
                'no_telp' => ['nullable', 'string', 'max:30'],
                'alamat' => ['nullable', 'string', 'max:500'],
            ]);

            $memberRoleId = (int) (Role::query()->where('role', 'member')->value('id') ?? 3);

            DB::transaction(function () use ($user, $validated, $memberRoleId): void {
                $userPayload = [
                    'nama' => $validated['nama'],
                    'email' => $validated['email'],
                    'role_id' => $memberRoleId,
                    'status' => $validated['status'],
                ];

                if (! empty($validated['password'])) {
                    $userPayload['password'] = $validated['password'];
                }

                $user->update($userPayload);

                $existingMember = Member::withTrashed()->where('user_id', $user->id)->first();
                $memberPayload = [
                    'no_kartu_member' => $validated['no_kartu_member'],
                    'limit_pinjam_buku' => (int) $validated['limit_pinjam_buku'],
                    'jenis_kelamin' => $validated['jenis_kelamin'],
                    'no_telp' => $validated['no_telp'] ?? null,
                    'alamat' => $validated['alamat'] ?? null,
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
            ->whereIn('role', ['admin', 'petugas'])
            ->pluck('id')
            ->all();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role_id' => ['required', 'integer', Rule::in($allowedStaffRoleIds)],
            'status' => ['required', 'string', Rule::in(['active', 'inactive'])],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $userPayload = [
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'role_id' => (int) $validated['role_id'],
            'status' => $validated['status'],
        ];

        if (! empty($validated['password'])) {
            $userPayload['password'] = $validated['password'];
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
        $actorRole = strtolower(auth()->user()->role->role ?? '');
        $targetRole = strtolower($user->role->role ?? '');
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
            $hasActiveLoans = Loan::query()
                ->where('id_member', $user->member->id)
                ->where('status', 'aktif')
                ->exists();

            if ($hasActiveLoans) {
                return back()->with('error', 'Akun member tidak dapat dihapus karena masih memiliki peminjaman buku yang aktif.');
            }
        }

        DB::transaction(function () use ($user): void {
            if ($user->member) {
                $user->member()->delete();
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
        $actorRole = strtolower(auth()->user()->role->role ?? '');

        $user = User::withTrashed()
            ->with(['role', 'member' => fn ($q) => $q->withTrashed()])
            ->findOrFail($id);

        $targetRole = strtolower($user->role->role ?? '');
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

        DB::transaction(function () use ($user): void {
            $user->restore();

            if ($user->member && $user->member->trashed()) {
                $user->member->restore();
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

    public function pendingMembers()
    {
        $registrations = MemberRegistration::latest()->get();
        return view('admin.users.pending', compact('registrations'));
    }

    public function approveMember($id)
    {
        $reg = MemberRegistration::findOrFail($id);

        DB::transaction(function () use ($reg): void {
            $user = User::create([
                'nama' => $reg->nama,
                'email' => $reg->email,
                'password' => $reg->password,
                'role_id' => 3,
                'status' => 'active',
            ]);

            $noKartu = 'MBR' . str_pad((string) random_int(0, 9999999), 7, '0', STR_PAD_LEFT);

            Member::create([
                'user_id' => $user->id,
                'no_kartu_member' => $noKartu,
                'limit_pinjam_buku' => 3,
                'jenis_kelamin' => $reg->jenis_kelamin,
                'alamat' => $reg->alamat,
                'no_telp' => $reg->no_telp,
                'deleted_at' => null,
            ]);

            $reg->delete();
        });

        return redirect()->back()->with('success', 'Pendaftaran berhasil disetujui dan akun member telah dibuat.');
    }

    public function rejectMember($id)
    {
        $reg = MemberRegistration::findOrFail($id);
        $reg->delete();

        return redirect()->back()->with('success', 'Pendaftaran ditolak dan data dihapus.');
    }
}