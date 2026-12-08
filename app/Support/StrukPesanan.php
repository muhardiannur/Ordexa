<?php

namespace App\Support;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Tenant;

/** Isi struk (PAY-6), satu sumber untuk C-09, email, dan lampiran PDF. Butuh tenant aktif. */
final class StrukPesanan
{
    /** @return array<string, mixed> */
    public static function data(Order $pesanan, Tenant $tenant): array
    {
        $pelacak = PelacakPesanan::data($pesanan);
        $dibayar = $pesanan->pembayaran()->where('status_pembayaran', PaymentStatus::Dibayar)->latest('id_pembayaran')->first();

        return [
            'nama_usaha' => $tenant->nama_usaha,
            'alamat' => $tenant->alamat,
            'kode_pesanan' => $pesanan->kode_pesanan,
            'meja' => $pesanan->nomor_meja,
            'waktu' => $dibayar?->waktu_bayar ?? $pesanan->waktu_dibuat,
            'metode' => self::metode($pelacak['metode']),
            'lunas' => $pelacak['lunas'],
            'status_bayar' => $pelacak['status_bayar']->label(),
            // Salinan saat dipesan, jadi tetap benar walau menu diubah.
            'items' => $pesanan->item()->orderBy('id_item_pesanan')->get()->map(fn (OrderItem $i): array => [
                'jumlah' => $i->jumlah,
                'nama_menu' => $i->nama_menu,
                'opsi' => implode(' · ', array_column($i->opsi_terpilih ?? [], 'nama_opsi')),
                'catatan' => $i->catatan_item,
                'subtotal' => $i->harga_satuan * $i->jumlah,
            ])->all(),
            'total' => $pesanan->total_harga,
            'catatan' => $pesanan->catatan,
        ];
    }

    // Sebutan metode di sisi pelanggan (frame C-11).
    public static function metode(PaymentMethod $metode): string
    {
        return $metode === PaymentMethod::Tunai ? 'Bayar di Kasir' : 'QRIS';
    }
}
