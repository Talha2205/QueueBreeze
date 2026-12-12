<?php

namespace App\Services\Notifications;

/** Delivers one browser push message and returns the provider's message id. Throws on failure. */
interface NotificationGateway
{
    public function sendPush(string $fcmToken, string $title, string $body): string;
}
