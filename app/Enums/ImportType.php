<?php

namespace App\Enums;

/**
 * Tipe data yang bisa diimport via Excel.
 */
enum ImportType: string
{
    case COMPANY = 'COMPANY';
    case VEHICLE = 'VEHICLE';
    case TARIFF = 'TARIFF';
    case PAYMENT = 'PAYMENT';

    public function label(): string
    {
        return match ($this) {
            self::COMPANY => 'Perusahaan',
            self::VEHICLE => 'Kendaraan',
            self::TARIFF => 'Tarif',
            self::PAYMENT => 'Pembayaran',
        };
    }
}
