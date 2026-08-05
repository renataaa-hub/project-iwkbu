<?php

namespace App\Enums;

/**
 * Status tagihan (billing).
 *
 * UNPAID   - Belum ada pembayaran
 * PARTIAL  - Sebagian sudah dibayar
 * PAID     - Sudah lunas
 * CANCELLED - Tagihan dibatalkan
 */
enum BillingStatus: string
{
    case UNPAID = 'UNPAID';
    case PARTIAL = 'PARTIAL';
    case PAID = 'PAID';
    case CANCELLED = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::UNPAID => 'Belum Bayar',
            self::PARTIAL => 'Bayar Sebagian',
            self::PAID => 'Lunas',
            self::CANCELLED => 'Dibatalkan',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::UNPAID => 'danger',
            self::PARTIAL => 'warning',
            self::PAID => 'success',
            self::CANCELLED => 'secondary',
        };
    }
}
