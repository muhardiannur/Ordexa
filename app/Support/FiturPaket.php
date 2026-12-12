<?php

namespace App\Support;

/** Fitur paket tenant aktif (batas_fitur). Tenant tanpa langganan dianggap tidak punya fitur apa pun. */
final class FiturPaket
{
    public static function punya(string $fitur): bool
    {
        return KuotaPaket::paket()?->punyaFitur($fitur) ?? false;
    }
}
