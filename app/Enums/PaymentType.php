<?php

namespace App\Enums;

/** Jenis pembayaran (payments.jenis_pembayaran). */
enum PaymentType: string
{
    case Pesanan = 'pesanan';
    case Langganan = 'langganan';

    public function label(): string
    {
        return match ($this) {
            self::Pesanan => 'Pesanan',
            self::Langganan => 'Langganan',
        };
    }
}
