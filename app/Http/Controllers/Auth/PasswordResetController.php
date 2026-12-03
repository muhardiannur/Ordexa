<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** P-05 Lupa Kata Sandi dan P-07 Atur Kata Sandi Baru (Owner dan Super Admin). */
class PasswordResetController extends Controller
{
    // P-05: form isi email.
    public function request(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Email tidak terdaftar diberi tahu lewat alert (diputuskan 27 Nov 2026). Percobaan
     * dibatasi per IP di ForgotPasswordRequest supaya daftar email tidak mudah diraba.
     */
    public function email(ForgotPasswordRequest $request): RedirectResponse
    {
        $request->throttle();

        // Kirim tautan reset, lalu tampilkan hasilnya di halaman yang sama.
        $status = Password::sendResetLink($request->only('email'));
        $halaman = redirect()->route('password.request');

        return match ($status) {
            Password::ResetLinkSent => $halaman->with('reset_email', $request->string('email')->toString()),
            Password::ResetThrottled => $halaman->withInput()->withErrors(['reset_ditunda' => 'Coba lagi dalam 1 menit.']),
            default => $halaman->withInput()->withErrors(['reset_gagal' => __($status)]),
        };
    }

    // P-07: form sandi baru, sekaligus memeriksa tautannya masih berlaku.
    public function edit(Request $request, string $token): View
    {
        $email = (string) $request->query('email', '');
        $user = $email === '' ? null : Password::getUser(['email' => $email]);

        return view('auth.reset-password', [
            'token' => $token,
            'email' => $email,
            'tokenValid' => $user !== null && Password::tokenExists($user, $token),
        ]);
    }

    // Simpan sandi baru memakai token dari tautan email.
    public function update(ResetPasswordRequest $request): RedirectResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill(['kata_sandi_hash' => $password, 'remember_token' => Str::random(60)])->save();

                // Sesi lain milik akun ini diakhiri.
                if (config('session.driver') === 'database') {
                    DB::table((string) config('session.table'))->where('user_id', $user->getKey())->delete();
                }

                event(new PasswordReset($user));
            },
        );

        $next = redirect()->route('password.reset', ['token' => $request->string('token')->toString(), 'email' => $request->string('email')->toString()]);

        // Token salah, sudah dipakai, atau kedaluwarsa: halaman yang sama menampilkan "tautan tidak berlaku".
        return $status === Password::PasswordReset ? $next->with('reset_done', true) : $next;
    }
}
