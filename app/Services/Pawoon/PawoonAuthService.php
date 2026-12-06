<?php

namespace App\Services\Pawoon;

use App\Enums\PosConnectionStatus;
use App\Models\PosIntegration;
use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

/**
 * Token akses Pawoon: minta, simpan terenkripsi, perpanjang, dan tandai koneksi gagal.
 * Semua method yang membaca atau menulis integrasi butuh tenant aktif (TenantContext).
 */
class PawoonAuthService
{
    // Semua panggilan lewat klien Pawoon.
    public function __construct(private readonly PawoonClient $client) {}

    // Tukar kredensial jadi token tanpa menyimpan apa pun.
    /**
     * @return array{access_token: string, token_kedaluwarsa: Carbon}
     *
     * @throws PawoonException
     */
    public function mintaToken(#[SensitiveParameter] string $applicationId, #[SensitiveParameter] string $secretKey): array
    {
        $token = $this->client->mintaToken($applicationId, $secretKey);

        return [
            'access_token' => $token['access_token'],
            'token_kedaluwarsa' => now()->addSeconds($token['expires_in']),
        ];
    }

    // Kredensial tersimpan; null bila kosong atau tidak bisa didekripsi (APP_KEY berganti).
    /** @return array{application_id: string, secret_key: string}|null */
    public function kredensial(PosIntegration $integrasi): ?array
    {
        try {
            $applicationId = $integrasi->application_id_terenkripsi;
            $secretKey = $integrasi->secret_key_terenkripsi;
        } catch (DecryptException) {
            $this->tandaiGagal($integrasi);

            return null;
        }

        return $applicationId === null || $secretKey === null
            ? null
            : ['application_id' => $applicationId, 'secret_key' => $secretKey];
    }

    // Minta token baru memakai kredensial tersimpan. Koneksi yang sempat Gagal pulih bila berhasil.
    /** @throws PawoonException */
    public function perpanjang(PosIntegration $integrasi): string
    {
        $kredensial = $this->kredensial($integrasi)
            ?? throw new PawoonException('Kredensial Pawoon tersimpan tidak bisa dipakai.', 401);

        try {
            $token = $this->mintaToken($kredensial['application_id'], $kredensial['secret_key']);
        } catch (PawoonException $e) {
            // Gangguan sementara tidak mengubah status selama token lama masih berlaku.
            if ($e->kredensialDitolak() || $this->tokenHabis($integrasi)) {
                $this->tandaiGagal($integrasi);
            }

            throw $e;
        }

        $this->ubahBilaKredensialSama($integrasi, function (PosIntegration $terkini) use ($token): void {
            // Token lama dikosongkan dulu supaya yang sudah tidak terbaca tidak menggagalkan penyimpanan.
            $terkini->kosongkanKolomRahasia(['access_token_terenkripsi']);
            $terkini->access_token_terenkripsi = $token['access_token'];
            $terkini->token_kedaluwarsa = $token['token_kedaluwarsa'];

            if ($terkini->status_koneksi === PosConnectionStatus::Gagal && $terkini->pengaturanLengkap()) {
                $terkini->status_koneksi = PosConnectionStatus::Terhubung;
            }
        });

        return $token['access_token'];
    }

    // Jalankan panggilan bertoken; saat dibalas 401 token diperbarui lalu dicoba sekali lagi.
    /**
     * @template TReturn
     *
     * @param  Closure(string): TReturn  $panggilan
     * @return TReturn
     *
     * @throws PawoonException
     */
    public function denganToken(PosIntegration $integrasi, Closure $panggilan): mixed
    {
        $token = $this->tokenTersimpan($integrasi) ?? $this->perpanjang($integrasi);

        try {
            return $panggilan($token);
        } catch (PawoonException $e) {
            if ($e->status !== 401) {
                throw $this->catatPenolakan($integrasi, $e);
            }
        }

        $token = $this->perpanjang($integrasi);

        try {
            return $panggilan($token);
        } catch (PawoonException $e) {
            throw $this->catatPenolakan($integrasi, $e);
        }
    }

    // Hanya koneksi yang sedang Terhubung yang bisa jadi Gagal; Nonaktif dan Belum terhubung dibiarkan.
    public function tandaiGagal(PosIntegration $integrasi): void
    {
        $this->ubahBilaKredensialSama($integrasi, function (PosIntegration $terkini): void {
            if ($terkini->status_koneksi === PosConnectionStatus::Terhubung) {
                $terkini->status_koneksi = PosConnectionStatus::Gagal;
            }
        });
    }

    // Penolakan kredensial menjadikan koneksi Gagal; galat lain diteruskan apa adanya.
    private function catatPenolakan(PosIntegration $integrasi, PawoonException $e): PawoonException
    {
        if ($e->kredensialDitolak()) {
            $this->tandaiGagal($integrasi);
        }

        return $e;
    }

    // Token yang masih berlaku, atau null bila perlu minta baru.
    private function tokenTersimpan(PosIntegration $integrasi): ?string
    {
        if ($this->tokenHabis($integrasi)) {
            return null;
        }

        try {
            return $integrasi->access_token_terenkripsi;
        } catch (DecryptException) {
            return null;
        }
    }

    // Belum pernah ada token, atau masa berlakunya sudah lewat.
    private function tokenHabis(PosIntegration $integrasi): bool
    {
        return $integrasi->token_kedaluwarsa === null || $integrasi->token_kedaluwarsa->isPast();
    }

    // Baris dikunci dan dibaca ulang: bila Owner baru saja memutus atau mengganti kredensial,
    // hasil dari kredensial lama dibuang supaya tidak menimpa pilihan Owner.
    private function ubahBilaKredensialSama(PosIntegration $integrasi, Closure $ubah): void
    {
        DB::transaction(function () use ($integrasi, $ubah): void {
            $terkini = PosIntegration::query()->lockForUpdate()->find($integrasi->getKey());

            if ($terkini === null || $terkini->getRawOriginal('secret_key_terenkripsi') !== $integrasi->getRawOriginal('secret_key_terenkripsi')) {
                return;
            }

            $ubah($terkini);

            if ($terkini->isDirty()) {
                $terkini->save();
            }

            // Salinan milik pemanggil disamakan dengan isi database.
            $integrasi->setRawAttributes($terkini->getAttributes(), true);
        });
    }
}
