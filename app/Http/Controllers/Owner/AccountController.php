<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\UpdateAccountRequest;
use App\Http\Requests\Owner\UpdatePasswordRequest;
use App\Mail\AccountEmailChangedMail;
use App\Mail\NewEmailVerificationMail;
use App\Mail\PasswordChangedMail;
use App\Models\User;
use App\Support\Format;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** T-16 Akun Saya: nama, email masuk, dan kata sandi Owner. Akun selalu diambil dari sesi, tidak pernah dari isian. */
class AccountController extends Controller
{
    // Masa berlaku tautan konfirmasi email baru, sama dengan tautan Lupa Sandi.
    public const MASA_TAUTAN_MENIT = 60;

    // Form data diri dan ganti kata sandi, beserta email baru yang menunggu konfirmasi.
    public function edit(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('owner.account', [
            'nama' => $user->nama,
            'email' => $user->email,
            'emailTertunda' => $user->email_tertunda,
            'masaTautan' => self::MASA_TAUTAN_MENIT,
        ]);
    }

    // Simpan nama. Email baru belum dipakai: disimpan sebagai tertunda dan tautan konfirmasi dikirim ke email itu.
    public function update(UpdateAccountRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();
        $gantiEmail = $request->emailBerubah();

        $user->nama = $data['nama'];

        // Permintaan baru menggantikan yang lama, jadi tautan sebelumnya otomatis tidak berlaku.
        if ($gantiEmail) {
            $user->email_tertunda = $data['email'];
        }

        $user->save();

        if (! $gantiEmail) {
            return redirect()->route('account.edit')
                ->with('toast', ['variant' => 'success', 'message' => 'Data akun berhasil disimpan']);
        }

        $this->kirimTautanKonfirmasi($user);

        return redirect()->route('account.edit')
            ->with('toast', ['variant' => 'success', 'message' => 'Tautan konfirmasi dikirim ke email baru']);
    }

    // Kirim ulang tautan konfirmasi, paling sering sekali per menit.
    public function resendEmailVerification(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->email_tertunda === null) {
            return redirect()->route('account.edit');
        }

        $kunci = $this->kunciKirimTautan($user);

        if (RateLimiter::tooManyAttempts($kunci, 1)) {
            // teks sendiri: tidak ada di Figma
            return redirect()->route('account.edit')->with('toast', [
                'variant' => 'error',
                'message' => 'Tunggu '.RateLimiter::availableIn($kunci).' detik sebelum mengirim ulang',
            ]);
        }

        $this->kirimTautanKonfirmasi($user);

        return redirect()->route('account.edit')
            ->with('toast', ['variant' => 'success', 'message' => 'Tautan konfirmasi dikirim ulang']);
    }

    // Batalkan penggantian email; tautan yang sudah terkirim ikut tidak berlaku.
    public function cancelEmailChange(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->email_tertunda !== null) {
            $user->forceFill(['email_tertunda' => null])->save();
        }

        return redirect()->route('account.edit')
            ->with('toast', ['variant' => 'success', 'message' => 'Penggantian email dibatalkan']);
    }

    // Tautan dari email baru dibuka oleh pemilik akun yang sedang masuk: email masuk resmi diganti.
    public function verifyEmail(Request $request, int $pengguna, string $hash): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $emailBaru = $user->email_tertunda;

        // Tautan rusak, kedaluwarsa, milik akun lain, sudah dibatalkan, atau sudah diganti permintaan lain.
        $berlaku = $request->hasValidRelativeSignature()
            && $pengguna === (int) $user->getKey()
            && $emailBaru !== null
            && hash_equals(sha1($emailBaru), $hash);

        if (! $berlaku) {
            // teks sendiri: tidak ada di Figma. Ajakan kirim ulang hanya bila masih ada email yang menunggu.
            return redirect()->route('account.edit')->with('toast', [
                'variant' => 'error',
                'message' => $emailBaru !== null
                    ? 'Tautan konfirmasi tidak berlaku. Kirim ulang dari halaman ini'
                    : 'Tautan konfirmasi tidak berlaku',
            ]);
        }

        $emailLama = $user->email;

        try {
            DB::transaction(function () use ($user, $emailBaru, $emailLama): void {
                $user->forceFill(['email' => $emailBaru, 'email_tertunda' => null])->save();

                // Tautan Lupa Sandi yang masih berlaku untuk email lama tidak boleh dipakai lagi.
                $this->hapusTautanReset($emailLama);
            });
        } catch (UniqueConstraintViolationException) {
            // Email itu dipakai akun lain sejak tautan dikirim; permintaan dihapus supaya tidak menggantung.
            $user->refresh()->forceFill(['email_tertunda' => null])->save();

            // teks sendiri: tidak ada di Figma
            return redirect()->route('account.edit')->with('toast', [
                'variant' => 'error',
                'message' => 'Email ini sudah dipakai akun lain. Pakai email lain',
            ]);
        }

        Mail::to($emailLama)->queue(new AccountEmailChangedMail($user->nama, $emailLama, $emailBaru, $this->waktuSekarang()));

        return redirect()->route('account.edit')
            ->with('toast', ['variant' => 'success', 'message' => 'Email masuk berhasil diganti']);
    }

    // Ganti kata sandi; sesi di perangkat lain diakhiri, sesi ini tetap masuk.
    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        // Token "ingat saya" diganti supaya cookie lama di perangkat lain tidak berlaku.
        $user->forceFill([
            'kata_sandi_hash' => $request->validated('sandi_baru'),
            'remember_token' => Str::random(60),
        ])->save();

        // ID sesi ini diganti dan sesi lama dihapus, lalu sesi lain milik akun ini diakhiri.
        $request->session()->regenerate(true);

        if (config('session.driver') === 'database') {
            DB::table((string) config('session.table'))
                ->where('user_id', $user->getKey())
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        $this->hapusTautanReset($user->email);

        Mail::to($user->email)->queue(new PasswordChangedMail(
            $user->nama,
            $this->waktuSekarang(),
            rtrim((string) config('app.url'), '/').route('password.request', absolute: false),
        ));

        return redirect()->route('account.edit')
            ->with('toast', ['variant' => 'success', 'message' => 'Kata sandi berhasil diganti']);
    }

    // Tautan bertanda tangan ke email tertunda. Alamatnya memakai APP_URL, bukan header Host dari permintaan.
    private function kirimTautanKonfirmasi(User $user): void
    {
        $path = URL::temporarySignedRoute(
            'account.email.verify',
            now()->addMinutes(self::MASA_TAUTAN_MENIT),
            ['pengguna' => $user->getKey(), 'hash' => sha1((string) $user->email_tertunda)],
            absolute: false,
        );

        RateLimiter::hit($this->kunciKirimTautan($user), 60);

        Mail::to($user->email_tertunda)->queue(new NewEmailVerificationMail(
            $user->nama,
            (string) $user->email_tertunda,
            rtrim((string) config('app.url'), '/').$path,
            self::MASA_TAUTAN_MENIT,
        ));
    }

    // Satu kunci per akun untuk membatasi kirim ulang tautan.
    private function kunciKirimTautan(User $user): string
    {
        return 'tautan-email-akun:'.$user->getKey();
    }

    // Hapus tautan Lupa Sandi yang belum dipakai untuk satu email.
    private function hapusTautanReset(string $email): void
    {
        $broker = (string) config('auth.defaults.passwords');

        DB::table((string) config("auth.passwords.{$broker}.table"))->where('email', $email)->delete();
    }

    // Waktu untuk isi email, misalnya "7 Des 2026, 10.42".
    private function waktuSekarang(): string
    {
        return Format::tanggal(now()).', '.Format::jam(now());
    }
}
