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
    case EDC = 'EDC';
    case OTHER = 'OTHER';

    public function label(): string
    {
        return match ($this) {
            self::TRANSFER => 'Transfer Bank',
            self::CASH => 'Tunai',
            self::CHECK => 'Cek/Giro',
            self::EDC => 'EDC',
            self::OTHER => 'Lainnya',
        };
    }
}
