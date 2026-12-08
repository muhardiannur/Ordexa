<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Tenant;
use Illuminate\Http\Request;

/**
 * KT-102: kode pesanan berurutan dan mudah ditebak, jadi C-05 s.d. C-09 hanya untuk perangkat
 * pembuatnya atau sesi riwayat beremail sama. Selain itu 404. Butuh tenant aktif.
 */
final class AksesPesanan
{
    public static function cari(Request $request, string $kode): Order
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');
        $sesi = SesiPelanggan::untuk($request->session(), $tenant);
        $pesanan = Order::query()->where('kode_pesanan', $kode)->first();

        abort_if($pesanan === null, 404);

        $buatanSendiri = in_array($pesanan->getKey(), $sesi->pesanan(), true);
        $email = $sesi->emailRiwayat();
        $emailSama = $email !== null && mb_strtolower($email) === mb_strtolower($pesanan->email_customer);

        abort_unless($buatanSendiri || $emailSama, 404);

        return $pesanan;
    }
}
