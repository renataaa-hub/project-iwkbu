<?php

namespace App\Enums;

/**
 * Status kunjungan penagihan lapangan.
 *
 * ONGOING   - Tagihan sudah dicetak, petugas sedang menindaklanjuti (tab "On Going")
 * COMPLETED - Kunjungan selesai dan dikonfirmasi (tab "Data Selesai")
 */
enum CollectionVisitStatus: string
{
    case ONGOING = 'ONGOING';
    case COMPLETED = 'COMPLETED';

    public function label(): string
    {
        return match ($this) {
            self::ONGOING => 'On Going',
            self::COMPLETED => 'Selesai',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::ONGOING => 'warning',
            self::COMPLETED => 'success',
        };
    }
}
