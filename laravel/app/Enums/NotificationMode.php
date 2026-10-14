<?php

namespace App\Enums;

enum NotificationMode: string
{
    case LOG = 'log';
    case LIVE = 'live';

    public function label(): string
    {
        return match ($this) {
            self::LOG => 'Log only (development)',
            self::LIVE => 'Live (Twilio SMS/WhatsApp + Firebase push)',
        };
    }
}
