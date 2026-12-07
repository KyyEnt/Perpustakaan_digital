<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        // Ambil user yang sedang login
        $user = Auth::user();
        
        // Pastikan relasi role tersedia dan ambil nilai rolenya ('admin', 'petugas', atau 'anggota')
        $roleName = $user->role ? $user->role->role : null;

        // Redirect dinamis berdasarkan role user
        if ($roleName === 'admin') {
            return redirect()->intended(route('admin.dashboard'));
        } elseif ($roleName === 'petugas') {
            return redirect()->intended(route('petugas.dashboard'));
        } elseif ($roleName === 'anggota') {
            return redirect()->intended(route('member.dashboard'));
        }

        // Fallback default jika role tidak cocok
        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}