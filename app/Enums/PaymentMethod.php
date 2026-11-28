<?php

namespace App\Enums;

/** Metode bayar (payments.metode). Langganan hanya QRIS. */
enum PaymentMethod: string
{
    case Qris = 'qris';
    case Tunai = 'tunai';

    public function label(): string
    {
        return match ($this) {
            self::Qris => 'QRIS',
            self::Tunai => 'Tunai',
        };
    }
}
