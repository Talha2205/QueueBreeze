<?php

namespace App\Services\Notifications;

use App\Enums\NotificationMode;
use App\Models\Clinic;

final class GatewayResolver
{
    public function for(Clinic $clinic): NotificationGateway
    {
        return $clinic->notification_mode === NotificationMode::LIVE
            ? app(LiveGateway::class)
            : app(LogGateway::class);
    }
}
