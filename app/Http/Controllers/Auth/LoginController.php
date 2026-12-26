<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }

        return view('auth.login');
    }

    /**
     * Untuk versi awal menggunakan login username/password biasa.
     * Username diambil otomatis dari bagian sebelum '@' pada email pengguna
     * (contoh: muh.hadid@bps.go.id -> username: muh.hadid) saat akun dibuat
     * di halaman Pengaturan, lihat PengaturanController::store().
     *
     * Saat SSO BPS sudah tersedia, ganti method ini menjadi redirect
     * ke endpoint OAuth SSO BPS lalu tangani callback-nya di method terpisah.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['username' => 'Username atau kata sandi tidak sesuai.'])
                ->onlyInput('username');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
