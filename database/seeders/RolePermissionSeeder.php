<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Seeder untuk roles dan permissions.
 *
 * Roles (lihat App\Enums\UserRole):
 * - super-admin: Akses penuh ke seluruh sistem
 * - admin: Mengelola data master, pengguna, dan operasional penagihan
 * - pimpinan: Dashboard, monitoring, dan laporan eksekutif
 * - finance: Verifikasi pembayaran dan laporan keuangan
 * - petugas: Penagihan lapangan (cetak tagihan, SPK, kunjungan)
 *
 * Role lama "operator" dipindahkan ke "petugas" dan "manager" ke "pimpinan".
 *
 * Permissions mengikuti format: {module}.{action}
 */
class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // =========================================================
        // PERMISSIONS
        // =========================================================

        $permissions = [
            // Master Documents (Upload Kendaraan Excel)
            'documents.view',
            'documents.upload',
            'documents.delete',

            // User Management
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',

            // Role Management (role tetap; hanya permission yang bisa diatur)
            'roles.view',
            'roles.edit',

            // Branch (Cabang / Wilayah)
            'branches.view',
            'branches.create',
            'branches.edit',
            'branches.delete',

            // Company
            'companies.view',
            'companies.create',
            'companies.edit',
            'companies.delete',

            // Vehicle Type
            'vehicle-types.view',
            'vehicle-types.create',
            'vehicle-types.edit',
            'vehicle-types.delete',

            // Tariff
            'tariffs.view',
            'tariffs.create',
            'tariffs.edit',
            'tariffs.delete',

            // Vehicle
            'vehicles.view',
            'vehicles.create',
            'vehicles.edit',
            'vehicles.delete',

            // Billing
            'billings.view',
            'billings.generate',
            'billings.delete',

            // Invoice
            'invoices.view',
            'invoices.generate',
            'invoices.download',

            // Kunjungan Penagihan (tab On Going & Data Selesai)
            'visits.view',      // Lihat tab On Going
            'visits.manage',    // Cetak tagihan ke On Going, SPK, upload, keterangan, selesai
            'visits.completed', // Lihat & unduh tab Data Selesai

            // Payment
            'payments.view',
            'payments.create',
            'payments.edit',
            'payments.delete',
            'payments.verify',

            // Dashboard
            'dashboard.view',

            // Reports
            'reports.view',
            'reports.export',

            // Import
            'imports.execute',
            'imports.view',

            // Audit Log
            'audit-logs.view',

            // Settings
            'settings.view',
            'settings.edit',

            // Notifications
            'notifications.view',
            'notifications.manage',

            // Rekap Pembayaran (manual)
            'rekap-pembayaran.view',
            'rekap-pembayaran.create',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Hapus permission yang sudah tidak dipakai (modul Loket & pembuatan role)
        Permission::whereIn('name', [
            'counters.view', 'counters.create', 'counters.edit', 'counters.delete',
            'roles.create', 'roles.delete',
        ])->delete();

        // =========================================================
        // ROLES
        // =========================================================

        foreach (UserRole::names() as $name) {
            Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        // Pindahkan pengguna dari role lama, lalu hapus role yang tidak disediakan
        $this->migrateLegacyRole('operator', UserRole::PETUGAS->value);
        $this->migrateLegacyRole('manager', UserRole::PIMPINAN->value);
        Role::whereNotIn('name', UserRole::names())->get()->each(function (Role $role) {
            if ($role->users()->count() === 0) {
                $role->delete();
            }
        });

        // Super Admin — akses penuh via Gate::before di AppServiceProvider

        // Admin — mengelola data master dan operasional
        Role::findByName(UserRole::ADMIN->value)->syncPermissions([
            'documents.view', 'documents.upload', 'documents.delete',
            'users.view', 'users.create', 'users.edit', 'users.delete',
            'roles.view',
            'branches.view', 'branches.create', 'branches.edit', 'branches.delete',
            'companies.view', 'companies.create', 'companies.edit', 'companies.delete',
            'vehicle-types.view', 'vehicle-types.create', 'vehicle-types.edit', 'vehicle-types.delete',
            'tariffs.view', 'tariffs.create', 'tariffs.edit', 'tariffs.delete',
            'vehicles.view', 'vehicles.create', 'vehicles.edit', 'vehicles.delete',
            'billings.view', 'billings.generate',
            'invoices.view', 'invoices.generate', 'invoices.download',
            'visits.view', 'visits.manage', 'visits.completed',
            'payments.view',
            'dashboard.view',
            'reports.view', 'reports.export',
            'imports.execute', 'imports.view',
            'audit-logs.view',
            'notifications.view', 'notifications.manage',
            'rekap-pembayaran.view', 'rekap-pembayaran.create',
        ]);

        // Pimpinan — dashboard dan laporan eksekutif
        Role::findByName(UserRole::PIMPINAN->value)->syncPermissions([
            'users.view',
            'companies.view',
            'vehicles.view',
            'branches.view',
            'tariffs.view',
            'billings.view',
            'invoices.view', 'invoices.download',
            'visits.completed',
            'payments.view',
            'dashboard.view',
            'reports.view', 'reports.export',
            'audit-logs.view',
            'notifications.view',
        ]);

        // Finance — verifikasi pembayaran dan laporan keuangan
        Role::findByName(UserRole::FINANCE->value)->syncPermissions([
            'companies.view',
            'vehicles.view',
            'tariffs.view',
            'branches.view',
            'billings.view',
            'invoices.view', 'invoices.download',
            'visits.completed',
            'payments.view', 'payments.verify',
            'rekap-pembayaran.view',
            'dashboard.view',
            'reports.view', 'reports.export',
            'notifications.view',
        ]);

        // Petugas — penagihan lapangan
        Role::findByName(UserRole::PETUGAS->value)->syncPermissions([
            'companies.view',
            'vehicles.view',
            'branches.view',
            'billings.view', 'billings.generate',
            'invoices.view', 'invoices.generate', 'invoices.download',
            'visits.view', 'visits.manage', 'visits.completed',
            'payments.view', 'payments.create',
            'rekap-pembayaran.view', 'rekap-pembayaran.create',
            'dashboard.view',
            'reports.view',
            'notifications.view',
        ]);

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    private function migrateLegacyRole(string $from, string $to): void
    {
        $legacy = Role::where('name', $from)->where('guard_name', 'web')->first();
        if (!$legacy) {
            return;
        }

        User::role($from)->get()->each(function (User $user) use ($from, $to) {
            $user->removeRole($from);
            $user->assignRole($to);
        });

        $legacy->delete();
    }
}
