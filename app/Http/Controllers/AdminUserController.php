<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use App\Models\MemberRegistration;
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
        $userRole = $user->role->role ?? '';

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
                $q->whereHas('role', fn ($r) => $r->where('role', 'member'))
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

        // Ambil jumlah total pendaftaran yang sedang menunggu persetujuan
        $pendingCount = MemberRegistration::count();

        return view('admin.users.index', compact('tab', 'search', 'staffUsers', 'memberUsers', 'pendingCount'));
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
        $user->load(['role', 'member']);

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
        $user->load(['role', 'member']);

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

                Member::query()->updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'no_kartu_member' => $validated['no_kartu_member'],
                        'limit_pinjam_buku' => (int) $validated['limit_pinjam_buku'],
                        'jenis_kelamin' => $validated['jenis_kelamin'],
                        'no_telp' => $validated['no_telp'] ?? null,
                        'alamat' => $validated['alamat'] ?? null,
                    ]
                );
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

        $user = User::create([
            'nama' => $reg->nama,
            'email' => $reg->email,
            'password' => $reg->password, 
            'role_id' => 3, // 3 = anggota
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

        return redirect()->back()->with('success', 'Pendaftaran berhasil disetujui dan akun member telah dibuat.');
    }

    public function rejectMember($id)
    {
        $reg = MemberRegistration::findOrFail($id);
        $reg->delete();

        return redirect()->back()->with('success', 'Pendaftaran ditolak dan data dihapus.');
    }
}