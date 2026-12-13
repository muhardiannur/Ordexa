<?php

namespace App\Services\Pawoon;

use App\Models\Order;
use App\Models\PosIntegration;
use Illuminate\Support\Carbon;

/**
 * Baca transaksi dari POS Pawoon (GET /transactions, POS-12). Hanya membaca.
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
            // Jam lokal tanpa offset. Dengan format ISO beroffset (+07:00) Pawoon hanya membaca tanggalnya, sehingga
            // jendela yang berakhir hari ini tidak menemukan transaksi apa pun (terbukti dengan akun asli, 12 Des 2026).
            'start_device_timestamp' => $dari->copy()->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
            'end_device_timestamp' => $sampai->copy()->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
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

    // Transaksi dibatalkan kasir: statusnya failed (terbukti dengan akun asli), dihapus, atau di-void. TBD: KT-43.
    /** @param  array<string, mixed>  $transaksi */
    public static function dihapus(array $transaksi): bool
    {
        $status = strtoupper((string) ($transaksi['online_order_status'] ?? ''));

        return ! PawoonClient::belumDihapus($transaksi) || ! in_array($transaksi['void_id'] ?? null, [null, '', 'null'], true)
            || in_array($status, array_map('strtoupper', (array) config('pawoon.status_batal')), true);
    }

    // Kasir sudah menekan terima pada pesanan yang dikirim manual.
    /** @param  array<string, mixed>  $transaksi */
    public static function diterima(array $transaksi): bool
    {
        $status = $transaksi['online_order_status'] ?? null;

        return is_string($status) && strtoupper($status) === 'ACCEPTED';
    }

    // Transaksi sudah selesai di POS bila statusnya salah satu penanda di config. TBD: KT-44.
    /** @param  array<string, mixed>  $transaksi */
    public static function selesai(array $transaksi): bool
    {
        $status = $transaksi['online_order_status'] ?? null;

        return is_string($status) && in_array(strtoupper($status), array_map('strtoupper', (array) config('pawoon.status_selesai')), true);
    }
}
