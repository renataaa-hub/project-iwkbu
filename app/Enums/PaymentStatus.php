<?php

namespace App\Enums;

/**
 * Status pembayaran.
 *
 * PENDING  - Menunggu verifikasi Finance
 * VERIFIED - Sudah diverifikasi/disetujui
 * REJECTED - Ditolak oleh Finance
 */
enum PaymentStatus: string
{
    case PENDING = 'PENDING';
    case VERIFIED = 'VERIFIED';
    case REJECTED = 'REJECTED';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Menunggu Verifikasi',
            self::VERIFIED => 'Terverifikasi',
            self::REJECTED => 'Ditolak',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::PENDING => 'warning',
            self::VERIFIED => 'success',
            self::REJECTED => 'danger',
        };
    }
}
