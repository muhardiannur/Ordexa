<?php

namespace App\Services\Pawoon;

use App\Models\Order;
use App\Models\PosIntegration;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Baca transaksi dan pembayarannya dari POS Pawoon (GET /transactions, POS-12). Hanya membaca.
 * Butuh tenant aktif.
 */
class PawoonTransactionService
{
    // Klien Pawoon dan pengurus token.
    public function __construct(
        private readonly PawoonClient $client,
        private readonly PawoonAuthService $auth,
    ) {}

    // Semua transaksi outlet dalam satu jendela waktu, semua halaman. Tidak bisa difilter per kode atau id.
    /**
     * @return list<array<string, mixed>>
     *
     * @throws PawoonException
     */
    public function daftar(PosIntegration $integrasi, Carbon $dari, Carbon $sampai): array
    {
        $query = [
            'outlet_id' => $integrasi->id_outlet_pos,
            'start_device_timestamp' => $dari->toIso8601String(),
            'end_device_timestamp' => $sampai->toIso8601String(),
        ];

        return $this->auth->denganToken($integrasi, fn (string $token): array => $this->client->semuaHalaman('/transactions', $query, $token));
    }

    // Id transaksi di POS untuk pesanan ini bila POS sudah menerimanya, dicari lewat kode pesanan. Dipakai
    // sebelum mengirim ulang, supaya pengiriman yang sebenarnya sampai tetapi balasannya hilang tidak dobel.
    /** @throws PawoonException */
    public function cariPesanan(PosIntegration $integrasi, Order $pesanan): ?string
    {
        $dari = $pesanan->waktu_dibuat->copy()->subMinutes(10);

        foreach ($this->daftar($integrasi, $dari, now()->addMinutes(10)) as $transaksi) {
            if (($transaksi['receipt_code'] ?? null) === $pesanan->kode_pesanan && filled($transaksi['id'] ?? null)) {
                return (string) $transaksi['id'];
            }
        }

        return null;
    }

    // Baris pembayaran yang belum dihapus. Ada satu saja berarti kasir sudah menerima pembayaran. TBD: KT-43.
    /**
     * @return list<array<string, mixed>>
     *
     * @throws PawoonException
     */
    public function pembayaran(PosIntegration $integrasi, string $idTransaksi): array
    {
        $baris = $this->auth->denganToken(
            $integrasi,
            fn (string $token): array => $this->client->semuaHalaman('/transactions/'.rawurlencode($idTransaksi).'/payments', [], $token),
        );

        return array_values(array_filter($baris, PawoonClient::belumDihapus(...)));
    }

    // Transaksi dihapus atau di-void kasir. TBD: KT-43, bentuk datanya belum diverifikasi dengan akun uji.
    /** @param  array<string, mixed>  $transaksi */
    public static function dihapus(array $transaksi): bool
    {
        return ! PawoonClient::belumDihapus($transaksi) || ! in_array($transaksi['void_id'] ?? null, [null, '', 'null'], true);
    }

    // Transaksi sudah selesai di POS bila statusnya salah satu penanda di config. TBD: KT-44.
    /** @param  array<string, mixed>  $transaksi */
    public static function selesai(array $transaksi): bool
    {
        $status = $transaksi['online_order_status'] ?? null;

        return is_string($status) && in_array(strtoupper($status), array_map('strtoupper', (array) config('pawoon.status_selesai')), true);
    }

    // Waktu pembayaran paling awal dari baris pembayaran, atau null bila tidak terbaca.
    /** @param  list<array<string, mixed>>  $baris */
    public static function waktuBayar(array $baris): ?Carbon
    {
        $waktu = [];

        foreach ($baris as $b) {
            $teks = $b['timestamp'] ?? $b['created_at'] ?? null;

            try {
                if (is_string($teks) && $teks !== '' && $teks !== 'null') {
                    $waktu[] = Carbon::parse($teks)->setTimezone(config('app.timezone'));
                }
            } catch (Throwable) {
                // Isian yang tidak terbaca dilewati.
            }
        }

        return $waktu === [] ? null : collect($waktu)->min();
    }
}
