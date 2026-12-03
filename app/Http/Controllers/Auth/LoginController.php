<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Support\LoginAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** P-04 Login (Owner dan Super Admin, satu form). */
class LoginController extends Controller
{
    // Tampilkan form masuk.
    public function create(): View
    {
        return view('auth.login');
    }

    // Periksa email dan kata sandi, lalu arahkan sesuai peran.
    public function store(LoginRequest $request): RedirectResponse
    {
        $user = $request->authenticate();

        // ID sesi diganti supaya sesi lama tidak bisa dibajak.
        $request->session()->regenerate();

        // Akun benar tetapi belum bayar: diteruskan ke pilih paket tanpa dianggap masuk.
        if ($user === null) {
            // teks sendiri: tidak ada di Figma
            return redirect()->route('register.plan')
                ->with('toast', ['variant' => 'info', 'message' => 'Selesaikan pembayaran untuk mengaktifkan akun.']);
        }

        return redirect(LoginAccess::destination($user, $request->session()->pull('url.intended')));
    }

    /** Tombol Keluar di sidebar; kembali ke P-04. */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
