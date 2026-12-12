<?php

namespace App\Notifications;

/** T-15 "Menu belum punya produk POS" [Usulan]: satu per hari selama ada yang belum terhubung. Tujuan: T-14. */
class MenuUnmappedNotification extends NotifikasiDasbor
{
    public const JENIS = 'menu_belum_terhubung';

    public function __construct(private readonly int $jumlah) {}

    protected function isi(): array
    {
        return [
            // Teks sama dengan frame Figma (Notif/Pemetaan).
            'judul' => "{$this->jumlah} menu Ordexa belum punya produk POS",
            'keterangan' => 'Pemetaan menu',
            'url' => route('pos.mapping', absolute: false),
        ];
    }
}
