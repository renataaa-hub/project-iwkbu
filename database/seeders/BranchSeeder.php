<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Counter;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        $branches = [
            [
                'code' => 'B01',
                'name' => 'Cabang Utama Jakarta',
                'address' => 'Jl. HR Rasuna Said Kav. C-2 Kuningan, Jakarta',
                'counters' => [
                    ['code' => 'C01-01', 'name' => 'Loket A Jakarta'],
                    ['code' => 'C01-02', 'name' => 'Loket B Jakarta'],
                ]
            ],
            [
                'code' => 'B02',
                'name' => 'Cabang Jawa Barat',
                'address' => 'Jl. Soekarno Hatta No. 123, Bandung',
                'counters' => [
                    ['code' => 'C02-01', 'name' => 'Loket A Bandung'],
                ]
            ],
            [
                'code' => 'B03',
                'name' => 'Cabang Jawa Timur',
                'address' => 'Jl. Diponegoro No. 45, Surabaya',
                'counters' => [
                    ['code' => 'C03-01', 'name' => 'Loket A Surabaya'],
                ]
            ],
        ];

        foreach ($branches as $b) {
            $branch = Branch::firstOrCreate(
                ['code' => $b['code']],
                [
                    'name' => $b['name'],
                    'address' => $b['address'],
                    'is_active' => true,
                ]
            );

            foreach ($b['counters'] as $c) {
                Counter::firstOrCreate(
                    ['code' => $c['code']],
                    [
                        'branch_id' => $branch->id,
                        'name' => $c['name'],
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
