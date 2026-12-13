<?php

namespace App\Notifications;

use App\Support\Format;

/** T-15 "Pesanan lunas dibatalkan kasir": uangnya harus dikembalikan manual (KT-46). Tujuan: T-02. */
class OrderRejectedNotification extends NotifikasiDasbor
{
    public const JENIS = 'pesanan_ditolak';

    public function __construct(private readonly string $kodePesanan, private readonly int $total) {}

    protected function isi(): array
    {
        return [
            // teks sendiri: tidak ada di Figma
            'judul' => "Pesanan {$this->kodePesanan} dibatalkan kasir",
            'keterangan' => 'Sudah dibayar '.Format::rupiah($this->total).'. Kembalikan uang pelanggan',
            'url' => route('orders.index', absolute: false),
        ];
    }
}
