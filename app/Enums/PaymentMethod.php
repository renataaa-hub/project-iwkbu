<?php

namespace App\Enums;

/**
 * Metode pembayaran yang didukung.
 */
enum PaymentMethod: string
{
    case TRANSFER = 'TRANSFER';
    case CASH = 'CASH';
    case CHECK = 'CHECK';

    public function label(): string
    {
        return match ($this) {
            self::TRANSFER => 'Transfer Bank',
            self::CASH => 'Tunai',
            self::CHECK => 'Cek/Giro',
        };
    }
}
