<?php

namespace App\Services\Auth;

use App\Mail\RegistrationCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * P-02: kode 6 angka untuk membuktikan email pendaftar.
 * Yang disimpan di cache hanya hash kodenya, bukan kode aslinya.
 */
class KodeVerifikasiEmail
{
    /** Lama kode berlaku (menit). */
    public const BERLAKU_MENIT = 10;

    /** Jumlah salah sebelum kode dimatikan. */
    public const MAKS_SALAH = 5;

    /** Jeda sebelum boleh kirim ulang ke alamat yang sama (detik). */
    public const JEDA_DETIK = 60;

    /** Paling banyak email kode per akun dalam satu jam, supaya tidak dipakai membanjiri kotak masuk. */
    public const MAKS_PER_JAM = 5;

    // Hasil kirim.
    public const TERKIRIM = 'terkirim';

    public const TUNGGU = 'tunggu';

    public const BATAS = 'batas';

    public const GAGAL = 'gagal';

    // Hasil periksa.
    public const BENAR = 'benar';

    public const SALAH = 'salah';

    public const KEDALUWARSA = 'kedaluwarsa';

    public const HABIS = 'habis';

    // Kirim kode pertama; diam saja bila alamat ini sudah pernah dikirimi dalam satu jam terakhir.
    public function siapkan(User $user): string
    {
        return $this->tercatat($user) === null ? $this->kirim($user) : self::TERKIRIM;
    }

    // Buat kode baru lalu kirim; kode lama otomatis tidak berlaku.
    public function kirim(User $user): string
    {
        if ($this->jedaDetik($user) > 0) {
            return self::TUNGGU;
        }

        $batas = 'kode-kirim:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($batas, self::MAKS_PER_JAM)) {
            return self::BATAS;
        }

        $kode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Dikirim langsung (tanpa antrean) karena pendaftar sedang menunggu di layar.
        try {
            Mail::to($user->email)->send(new RegistrationCodeMail($user->nama, $kode, self::BERLAKU_MENIT));
        } catch (Throwable $e) {
            report($e);

            return self::GAGAL;
        }

        // Jatah per jam hanya terpakai bila email benar-benar terkirim.
        RateLimiter::hit($batas, 3600);
        RateLimiter::clear('kode-salah:'.$user->getKey());

        // Disimpan satu jam supaya kode kedaluwarsa tidak memicu kirim otomatis lagi.
        Cache::put($this->kunci($user), [
            'email' => $user->email,
            'hash' => Hash::make($kode),
            'berlaku_sampai' => now()->addMinutes(self::BERLAKU_MENIT)->timestamp,
            'dikirim' => now()->timestamp,
        ], now()->addHour());

        return self::TERKIRIM;
    }

    // Cocokkan kode isian; yang benar menandai email terverifikasi.
    public function periksa(User $user, string $kode): string
    {
        $data = $this->tercatat($user);

        if ($data === null || $data['berlaku_sampai'] < now()->timestamp) {
            return self::KEDALUWARSA;
        }

        $salah = 'kode-salah:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($salah, self::MAKS_SALAH)) {
            return self::HABIS;
        }

        if (! Hash::check($kode, $data['hash'])) {
            RateLimiter::hit($salah, 3600);

            return RateLimiter::tooManyAttempts($salah, self::MAKS_SALAH) ? self::HABIS : self::SALAH;
        }

        $user->forceFill(['email_terverifikasi_pada' => now()])->save();
        Cache::forget($this->kunci($user));
        RateLimiter::clear($salah);

        return self::BENAR;
    }

    // Sisa percobaan untuk pesan galat.
    public function sisaPercobaan(User $user): int
    {
        return RateLimiter::remaining('kode-salah:'.$user->getKey(), self::MAKS_SALAH);
    }

    // Sisa hitungan sebelum "Kirim ulang" boleh ditekan.
    public function jedaDetik(User $user): int
    {
        $data = $this->tercatat($user);

        return $data === null ? 0 : max(0, $data['dikirim'] + self::JEDA_DETIK - now()->timestamp);
    }

    // Catatan kode untuk alamat email yang sekarang; ganti email berarti belum ada catatan.
    private function tercatat(User $user): ?array
    {
        $data = Cache::get($this->kunci($user));

        return is_array($data) && $data['email'] === $user->email ? $data : null;
    }

    private function kunci(User $user): string
    {
        return 'kode-email:'.$user->getKey();
    }
}
