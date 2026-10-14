<?php

namespace App\Services\Notifications;

/** Delivers one message and returns the provider's message id. Throws on failure. */
interface NotificationGateway
{
    public function sendSms(string $toE164, string $body): string;

    public function sendWhatsApp(string $toE164, string $body): string;

    public function sendPush(string $fcmToken, string $title, string $body): string;
}
