<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Dasar notifikasi T-15: disimpan di tabel notifications dengan isi seragam
 * (jenis, judul, keterangan, url) supaya panel tinggal menampilkannya.
 * Teks judul dan keterangan: teks sendiri, belum dicocokkan dengan frame Figma "Notifikasi (panel)".
 */
abstract class NotifikasiDasbor extends Notification
{
    /** Kunci jenis untuk panel dan tes. */
    public const JENIS = '';

    /**
     * Isi khusus tiap jenis: judul, keterangan, url (alamat relatif), dan boleh kunci untuk mencegah kiriman ganda.
     *
     * @return array<string, mixed>
     */
    abstract protected function isi(): array;

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return ['jenis' => static::JENIS] + $this->isi();
    }
}
