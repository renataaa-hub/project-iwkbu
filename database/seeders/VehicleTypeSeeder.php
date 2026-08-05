<?php

namespace Database\Seeders;

use App\Models\Tariff;
use App\Models\VehicleType;
use Illuminate\Database\Seeder;

class VehicleTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [
                'code' => 'BUS-AKAP',
                'name' => 'Bus AKAP',
                'description' => 'Bus Antar Kota Antar Provinsi',
                'tariff' => 60000,
            ],
            [
                'code' => 'BUS-AKDP',
                'name' => 'Bus AKDP',
                'description' => 'Bus Antar Kota Dalam Provinsi',
                'tariff' => 45000,
            ],
            [
                'code' => 'ANGKOT',
                'name' => 'Angkutan Kota',
                'description' => 'Angkutan Dalam Kota',
                'tariff' => 30000,
            ],
            [
                'code' => 'TAKSI',
                'name' => 'Taksi',
                'description' => 'Taksi Argometer',
                'tariff' => 35000,
            ],
        ];

        foreach ($types as $t) {
            $type = VehicleType::firstOrCreate(
                ['code' => $t['code']],
                [
                    'name' => $t['name'],
                    'description' => $t['description'],
                    'is_active' => true,
                ]
            );

            Tariff::firstOrCreate(
                ['vehicle_type_id' => $type->id, 'code' => 'TRF-'.$t['code']],
                [
                    'name' => 'Tarif Dasar ' . $t['name'],
                    'amount' => $t['tariff'],
                    'effective_date' => '2024-01-01',
                    'end_date' => null,
                    'is_active' => true,
                ]
            );
        }
    }
}
