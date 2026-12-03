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
    // Simpan pesan aman dan status HTTP-nya.
    /** @param  int|null  $status  status HTTP; null bila server tidak bisa dihubungi */
    public function __construct(string $message, public readonly ?int $status = null)
    {
        parent::__construct($message, $status ?? 0);
    }
}
