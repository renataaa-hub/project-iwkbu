<?php

namespace App\Enums;

/**
 * Role pengguna yang tersedia di sistem.
 *
 * Hanya lima role ini yang disediakan; role baru tidak dapat dibuat
 * dan role ini tidak dapat dihapus atau diganti namanya.
 */
enum UserRole: string
{
    case SUPER_ADMIN = 'super-admin';
    case ADMIN = 'admin';
    case PIMPINAN = 'pimpinan';
    case FINANCE = 'finance';
    case PETUGAS = 'petugas';

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Super Admin',
            self::ADMIN => 'Admin',
            self::PIMPINAN => 'Pimpinan',
            self::FINANCE => 'Finance',
            self::PETUGAS => 'Petugas',
        };
    }

    public static function labelFor(string $name): string
    {
        return self::tryFrom($name)?->label() ?? ucfirst(str_replace('-', ' ', $name));
    }

    /**
     * @return array<int, string>
     */
    public static function names(): array
    {
        return array_column(self::cases(), 'value');
    }
}
