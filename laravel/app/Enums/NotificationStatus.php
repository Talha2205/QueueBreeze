<?php

namespace App\Enums;

enum NotificationStatus: string
{
    case QUEUED = 'QUEUED';
    case SENT = 'SENT';
    case FAILED = 'FAILED';
    // WhatsApp messages wait for the receptionist to send them from the clinic's own WhatsApp.
    case PENDING_MANUAL = 'PENDING_MANUAL';
    case SENT_MANUAL = 'SENT_MANUAL';
    case DISMISSED = 'DISMISSED';

    public function label(): string
    {
        return match ($this) {
            self::QUEUED => 'Queued',
            self::SENT => 'Sent',
            self::FAILED => 'Failed',
            self::PENDING_MANUAL => 'To send',
            self::SENT_MANUAL => 'Sent by staff',
            self::DISMISSED => 'Dismissed',
        };
    }
}
