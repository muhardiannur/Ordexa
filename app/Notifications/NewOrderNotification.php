<?php

namespace App\Notifications;

use App\Support\Format;

/** T-15 "Pesanan baru": pesanan lunas masuk (webhook QRIS atau konfirmasi tunai kasir). Tujuan: T-02. */
class NewOrderNotification extends NotifikasiDasbor
{
    public const JENIS = 'pesanan_baru';

    public function __construct(
        private readonly string $kodePesanan,
        private readonly string $nomorMeja,
        private readonly int $total,
        private readonly string $metode = 'QRIS',
    ) {}

    protected function isi(): array
    {
        return [
            // Teks sama dengan frame Figma "Notifikasi (panel)" (Notif/Baru).
            'judul' => "Pesanan baru dari {$this->nomorMeja}",
            'keterangan' => Format::rupiah($this->total).' · dibayar '.$this->metode,
            'url' => route('orders.index', absolute: false),
        ];
    }
}
