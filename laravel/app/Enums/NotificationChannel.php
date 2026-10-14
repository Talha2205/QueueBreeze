<?php

namespace App\Enums;

enum NotificationChannel: string
{
    case SMS = 'SMS';
    case WHATSAPP = 'WHATSAPP';
    case PUSH = 'PUSH';

    public function label(): string
    {
        return match ($this) {
            self::SMS => 'SMS',
            self::WHATSAPP => 'WhatsApp',
            self::PUSH => 'Push',
        };
    }
}
