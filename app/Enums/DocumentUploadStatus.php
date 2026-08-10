<?php

namespace App\Enums;

enum DocumentUploadStatus: string
{
    case PENDING = 'PENDING';
    case PROCESSING = 'PROCESSING';
    case COMPLETED = 'COMPLETED';
    case FAILED = 'FAILED';
    case SYNCING = 'SYNCING';
    case SYNCED = 'SYNCED';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Menunggu',
            self::PROCESSING => 'Diproses',
            self::COMPLETED => 'Selesai',
            self::FAILED => 'Gagal',
            self::SYNCING => 'Menyinkronkan',
            self::SYNCED => 'Tersinkronisasi',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PENDING => 'secondary',
            self::PROCESSING => 'info',
            self::COMPLETED => 'primary',
            self::FAILED => 'danger',
            self::SYNCING => 'warning',
            self::SYNCED => 'success',
        };
    }
}
