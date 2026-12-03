<?php

namespace App\Services\Midtrans;

use RuntimeException;

/** Galat Midtrans: pesannya bebas kredensial; code = status_code balasan (0 bila tidak ada). */
final class MidtransException extends RuntimeException
{
    // Kode 406 berarti order ID sudah pernah dipakai.
    public function isDuplicateOrderId(): bool
    {
        return $this->getCode() === 406;
    }
}
