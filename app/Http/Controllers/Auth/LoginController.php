<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Satu halaman login untuk semua peran: pelanggan, admin, dan owner.
 * Setelah masuk, masing-masing diarahkan ke halamannya sendiri.
 */
class LoginController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        // is_active => true: akun nonaktif tidak bisa masuk
        $berhasil = Auth::attempt(
            $credentials + ['is_active' => true],
            $request->boolean('remember')
        );

        if (! $berhasil) {
            return back()
                ->withErrors(['email' => 'Email atau password salah, atau akun tidak aktif.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $user = Auth::user();

        // Pelanggan tidak diarahkan ke alamat panel yang sempat dibuka sebelum login
        if ($user->isCustomer()) {
            $request->session()->forget('url.intended');

            return redirect($user->homeUrl())->with('success', 'Halo, '.$user->name.'. Kamu sudah masuk.');
        }

        return redirect()->intended($user->homeUrl());
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('catalog.index');
    }
}
