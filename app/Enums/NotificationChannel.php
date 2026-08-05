<?php

namespace App\Enums;

/**
 * Channel notifikasi yang didukung.
 * Saat ini aktif: DATABASE.
 * Disiapkan untuk: EMAIL, WHATSAPP, PUSH.
 */
enum NotificationChannel: string
{
    case DATABASE = 'DATABASE';
    case EMAIL = 'EMAIL';
    case WHATSAPP = 'WHATSAPP';
    case PUSH = 'PUSH';

    public function label(): string
    {
        return match ($this) {
            self::DATABASE => 'In-App',
            self::EMAIL => 'Email',
            self::WHATSAPP => 'WhatsApp',
            self::PUSH => 'Push Notification',
        };
    }
}
