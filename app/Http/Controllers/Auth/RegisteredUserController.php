<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\MemberRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Tampilkan halaman form pendaftaran.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Tangani proses penyimpanan data pendaftaran member baru.
     */
    public function store(Request $request): RedirectResponse
    {
        // Validasi input pendaftaran (pastikan email belum terdaftar di tabel users maupun member_registrations)
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:150',
                Rule::unique('users', 'email'),
                Rule::unique('member_registrations', 'email')
            ],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'alamat' => ['nullable', 'string'],
            'no_telp' => ['nullable', 'string', 'max:13'],
        ]);

        // Simpan data ke tabel penampung sementara (member_registrations) dengan aman
        MemberRegistration::query()->create([
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'jenis_kelamin' => $validated['jenis_kelamin'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
            'no_telp' => $validated['no_telp'] ?? null,
        ]);

        // Redirect kembali ke halaman login tanpa melakukan login otomatis
        return redirect()->route('login')->with('status', 'Pendaftaran berhasil! Akun Anda sedang menunggu persetujuan dari petugas atau admin.');
    }
}