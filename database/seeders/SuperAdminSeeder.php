<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeder untuk membuat akun Super Admin default.
 *
 * Di server (APP_ENV=production) email & kata sandi wajib diisi lewat variabel
 * SUPERADMIN_EMAIL dan SUPERADMIN_PASSWORD, agar tidak ada akun dengan sandi "password".
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SUPERADMIN_EMAIL', 'admin@iwkbu.jasaraharja.co.id');
        $password = env('SUPERADMIN_PASSWORD');

        if (app()->isProduction() && (blank($password) || strlen($password) < 12)) {
            throw new \RuntimeException('Isi variabel SUPERADMIN_PASSWORD (minimal 12 karakter) sebelum menjalankan seeder di produksi.');
        }

        $superAdmin = User::firstOrCreate(
            ['email' => strtolower($email)],
            [
                'name' => 'Super Administrator',
                'password' => Hash::make($password ?: 'password'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $superAdmin->assignRole('super-admin');
    }
}
