<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Urutan seeder penting karena ada dependency:
     * 1. RolePermission harus pertama (dibutuhkan oleh SuperAdmin)
     * 2. SuperAdmin setelah roles dibuat
     * 3. Setting untuk konfigurasi default
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            SuperAdminSeeder::class,
            SettingSeeder::class,
            BranchSeeder::class,
            VehicleTypeSeeder::class,
        ]);
    }
}
