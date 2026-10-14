<?php

namespace App\Enums;

enum NotificationType: string
{
    case JOINED = 'JOINED';
    case APPROACHING = 'APPROACHING';
    case CALLED = 'CALLED';
    case MANUAL = 'MANUAL';
}
