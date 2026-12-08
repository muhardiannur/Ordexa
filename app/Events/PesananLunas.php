<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Pembayaran pesanan tercatat lunas. Dikirim tepat sekali per pesanan. Pendengarnya menyusul:
 * struk email (Sprint 3.5) dan SendOrderToPos (Sprint 4). Membawa ID karena pendengar di antrean
 * harus memasang tenant sendiri.
 */
final class PesananLunas
{
    use Dispatchable;

    public function __construct(public readonly int $idTenant, public readonly int $idPesanan) {}
}
