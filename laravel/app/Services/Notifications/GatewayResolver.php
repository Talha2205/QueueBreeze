<?php

namespace App\Services\Notifications;

use App\Enums\NotificationMode;
use App\Models\Clinic;

final class GatewayResolver
{
    public function for(Clinic $clinic): NotificationGateway
    {
        return NotificationMode::LIVE === $clinic->notification_mode
            ? app(LiveGateway::class)
            : app(LogGateway::class);
    }
}
