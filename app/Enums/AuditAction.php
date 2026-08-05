<?php

namespace App\Enums;

/**
 * Aksi yang dicatat dalam audit log.
 */
enum AuditAction: string
{
    case CREATE = 'CREATE';
    case UPDATE = 'UPDATE';
    case DELETE = 'DELETE';
    case LOGIN = 'LOGIN';
    case LOGOUT = 'LOGOUT';
    case GENERATE_BILLING = 'GENERATE_BILLING';
    case GENERATE_INVOICE = 'GENERATE_INVOICE';
    case VERIFY_PAYMENT = 'VERIFY_PAYMENT';
    case REJECT_PAYMENT = 'REJECT_PAYMENT';
    case IMPORT = 'IMPORT';
    case EXPORT = 'EXPORT';

    public function label(): string
    {
        return match ($this) {
            self::CREATE => 'Tambah Data',
            self::UPDATE => 'Ubah Data',
            self::DELETE => 'Hapus Data',
            self::LOGIN => 'Login',
            self::LOGOUT => 'Logout',
            self::GENERATE_BILLING => 'Generate Tagihan',
            self::GENERATE_INVOICE => 'Generate Invoice',
            self::VERIFY_PAYMENT => 'Verifikasi Pembayaran',
            self::REJECT_PAYMENT => 'Tolak Pembayaran',
            self::IMPORT => 'Import Data',
            self::EXPORT => 'Export Data',
        };
    }
}
