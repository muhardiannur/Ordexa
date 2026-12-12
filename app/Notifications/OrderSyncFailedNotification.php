<?php

namespace App\Notifications;

/** T-15 "Gagal terkirim ke POS": tetap gagal setelah percobaan otomatis. Tujuan: T-02 tab Gagal Terkirim. */
class OrderSyncFailedNotification extends NotifikasiDasbor
{
    public const JENIS = 'gagal_terkirim';

    public function __construct(private readonly string $kodePesanan, private readonly bool $tunai = false) {}

    protected function isi(): array
    {
        return [
            // Teks mengikuti frame Figma (Notif/Gagal); kode pesanan ditambahkan karena satu notifikasi per pesanan.
            'judul' => "Pesanan {$this->kodePesanan} gagal terkirim ke POS Pawoon",
            'keterangan' => $this->tunai
                ? 'Belum dibayar di POS. Kirim ulang dari halaman Pesanan'
                : 'Kirim ulang dari halaman Pesanan',
            'url' => route('orders.index', ['tab' => 'gagal'], absolute: false),
        ];
    }
}
