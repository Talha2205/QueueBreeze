<?php

namespace App\Enums;

enum NotificationType: string
{
    case JOINED = 'JOINED';
    case APPROACHING = 'APPROACHING';
    case CALLED = 'CALLED';
    case SKIPPED = 'SKIPPED';
    case RECALLED = 'RECALLED';
    case CANCELLED = 'CANCELLED';
    case MANUAL = 'MANUAL';

    /** @return list<self> the types sent automatically when the queue changes, each with an editable template */
    public static function automatic(): array
    {
        return [self::JOINED, self::APPROACHING, self::CALLED, self::SKIPPED, self::RECALLED, self::CANCELLED];
    }

    public function label(): string
    {
        return match ($this) {
            self::JOINED => 'Joined',
            self::APPROACHING => 'Turn approaching',
            self::CALLED => 'Called in',
            self::SKIPPED => 'Skipped',
            self::RECALLED => 'Back in queue',
            self::CANCELLED => 'Cancelled',
            self::MANUAL => 'Manual',
        };
    }
}
