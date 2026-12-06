<?php

namespace App\Services\Pawoon;

use RuntimeException;

/**
 * Kegagalan panggilan Pawoon. Pesannya sudah bebas kredensial dan token, jadi aman disimpan di
 * log_sinkronisasi atau dicatat. Sengaja tanpa "previous exception", karena exception bawaan
 * HTTP client memuat header dan isi permintaan.
 */
class PawoonException extends RuntimeException
{
    // Bukan status HTTP asli: Pawoon membalas berhasil tetapi tanpa produk.
    public const DAFTAR_KOSONG = 204;

    // Simpan pesan aman dan status HTTP-nya.
    /** @param  int|null  $status  status HTTP; null bila server tidak bisa dihubungi */
    public function __construct(string $message, public readonly ?int $status = null)
    {
        parent::__construct($message, $status ?? 0);
    }

    // Kredensial atau token ditolak, jadi tidak ada gunanya diulang.
    public function kredensialDitolak(): bool
    {
        return in_array($this->status, [401, 403], true);
    }

    // Gangguan sementara: server tidak terjangkau, kehabisan waktu, kebanyakan permintaan, atau galat server.
    public function bisaDiulang(): bool
    {
        return $this->status === null || in_array($this->status, [408, 429], true) || $this->status >= 500;
    }

    // Kalimat untuk Owner; isi balasan Pawoon sengaja tidak ikut ditampilkan.
    public function pesanPengguna(): string
    {
        // teks sendiri: tidak ada di Figma
        return match (true) {
            $this->kredensialDitolak() => 'Application ID atau Secret Key ditolak Pawoon. Periksa lagi, lalu coba hubungkan.',
            $this->status === self::DAFTAR_KOSONG => 'Pawoon tidak mengirim satu pun produk, jadi daftar produk di Ordexa tidak diubah. Periksa outlet dan produk di dasbor Pawoon, lalu coba lagi.',
            $this->bisaDiulang() => 'Pawoon sedang tidak bisa dihubungi. Coba lagi beberapa saat.',
            default => "Pawoon menolak permintaan (kode {$this->status}). Periksa pengaturan di dasbor Pawoon, lalu coba lagi.",
        };
    }
}
