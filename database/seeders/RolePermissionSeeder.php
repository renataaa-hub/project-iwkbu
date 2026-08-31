<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Seeder untuk roles dan permissions.
 *
 * Roles:
 * - super-admin: Akses penuh ke seluruh sistem
 * - admin: Mengelola data master dan operasional
 * - operator: Input data harian (perusahaan, kendaraan, pembayaran)
 * - finance: Verifikasi pembayaran dan laporan keuangan
 * - manager: Monitoring dan laporan
 * - pimpinan: Dashboard dan laporan eksekutif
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

            // Role Management
            'roles.view',
            'roles.create',
            'roles.edit',
            'roles.delete',

            // Branch
            'branches.view',
            'branches.create',
            'branches.edit',
            'branches.delete',

            // Counter
            'counters.view',
            'counters.create',
            'counters.edit',
            'counters.delete',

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

        // =========================================================
        // ROLES
        // =========================================================

        // Super Admin — akses penuh
        $superAdmin = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        // Super Admin mendapat semua permission via Gate::before di AuthServiceProvider

        // Admin — mengelola data master dan operasional
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->syncPermissions([
            'users.view', 'users.create', 'users.edit', 'users.delete',
            'roles.view',
            'branches.view', 'branches.create', 'branches.edit', 'branches.delete',
            'counters.view', 'counters.create', 'counters.edit', 'counters.delete',
            'companies.view', 'companies.create', 'companies.edit', 'companies.delete',
            'vehicle-types.view', 'vehicle-types.create', 'vehicle-types.edit', 'vehicle-types.delete',
            'tariffs.view', 'tariffs.create', 'tariffs.edit', 'tariffs.delete',
            'vehicles.view', 'vehicles.create', 'vehicles.edit', 'vehicles.delete',
            'billings.view', 'billings.generate',
            'invoices.view', 'invoices.generate', 'invoices.download',
            'payments.view',
            'dashboard.view',
            'reports.view', 'reports.export',
            'imports.execute', 'imports.view',
            'audit-logs.view',
            'notifications.view', 'notifications.manage',
            'rekap-pembayaran.view', 'rekap-pembayaran.create',
        ]);

        // Operator — input data harian
        $operator = Role::firstOrCreate(['name' => 'operator', 'guard_name' => 'web']);
        $operator->syncPermissions([
            'companies.view', 'companies.create', 'companies.edit',
            'vehicles.view', 'vehicles.create', 'vehicles.edit',
            'billings.view', 'billings.generate',
            'invoices.view', 'invoices.generate', 'invoices.download',
            'payments.view', 'payments.create', 'payments.edit',
            'dashboard.view',
            'reports.view', 'reports.export',
            'imports.execute', 'imports.view',
            'notifications.view',
            'rekap-pembayaran.view', 'rekap-pembayaran.create',
        ]);

        // Finance — verifikasi pembayaran dan laporan keuangan
        $finance = Role::firstOrCreate(['name' => 'finance', 'guard_name' => 'web']);
        $finance->syncPermissions([
            'companies.view',
            'vehicles.view',
            'tariffs.view',
            'branches.view',
            'counters.view',
            'billings.view',
            'invoices.view', 'invoices.download',
            'payments.view', 'payments.verify',
            'dashboard.view',
            'reports.view', 'reports.export',
            'notifications.view',
            'rekap-pembayaran.view',
        ]);

        // Manager — monitoring dan laporan
        $manager = Role::firstOrCreate(['name' => 'manager', 'guard_name' => 'web']);
        $manager->syncPermissions([
            'users.view',
            'companies.view',
            'vehicles.view',
            'tariffs.view',
            'branches.view',
            'counters.view',
            'billings.view',
            'invoices.view', 'invoices.download',
            'payments.view',
            'dashboard.view',
            'reports.view', 'reports.export',
            'audit-logs.view',
            'notifications.view',
        ]);

        // Pimpinan — dashboard dan laporan eksekutif
        $pimpinan = Role::firstOrCreate(['name' => 'pimpinan', 'guard_name' => 'web']);
        $pimpinan->syncPermissions([
            'companies.view',
            'vehicles.view',
            'branches.view',
            'billings.view',
            'invoices.view', 'invoices.download',
            'dashboard.view',
            'reports.view', 'reports.export',
            'audit-logs.view',
            'notifications.view',
        ]);
    }
}
