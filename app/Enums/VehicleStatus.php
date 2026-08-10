<?php

namespace App\Enums;

enum VehicleStatus: string
{
    case ARMADA_BARU = 'ARMADA BARU';
    case RUSAK_SELAMANYA = 'RUSAK SELAMANYA';
    case BEROPERASI = 'BEROPERASI';
    case RUSAK_SMENTARA = 'RUSAK SMENTARA'; // Typo in excel might be SMENTARA or SEMENTARA
    case RUSAK_SEMENTARA = 'RUSAK SEMENTARA';
    case DIJUAL = 'DIJUAL';
    case HILANG = 'HILANG';
    
    // Add other statuses as needed based on the Excel data.

    public static function fromName(string $name): ?self
    {
        $name = strtoupper(trim($name));
        foreach (self::cases() as $status) {
            if ($status->value === $name) {
                return $status;
            }
        }
        return null;
    }
}
