<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:150', Rule::unique(User::class, 'email')],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $anggotaRoleId = Role::query()->where('role', 'anggota')->value('id') ?? 3;

        $user = DB::transaction(function () use ($validated, $anggotaRoleId): User {
            $user = User::query()->create([
                'nama' => $validated['nama'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role_id' => $anggotaRoleId,
                'status' => 'active',
                'last_login' => now(),
            ]);

            Member::query()->create([
                'user_id' => $user->id,
                'no_kartu_member' => $this->generateCardNumber(),
                'limit_pinjam_buku' => 3,
                'jenis_kelamin' => 'L',
                'alamat' => '-',
                'no_telp' => null,
                'deleted_at' => null,
            ]);

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }

    private function generateCardNumber(): string
    {
        do {
            $cardNumber = 'MBR' . str_pad((string) random_int(0, 9999999), 7, '0', STR_PAD_LEFT);
        } while (Member::withTrashed()->where('no_kartu_member', $cardNumber)->exists());

        return $cardNumber;
    }
}