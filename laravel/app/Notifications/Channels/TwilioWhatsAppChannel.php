<?php

namespace App\Notifications\Channels;

use App\Enums\NotificationChannel;
use App\Models\NotificationLog;
use App\Services\Notifications\NotificationGateway;

class TwilioWhatsAppChannel extends GatewayChannel
{
    protected function channel(): NotificationChannel
    {
        return NotificationChannel::WHATSAPP;
    }

    protected function route(): string
    {
        return 'twilio';
    }

    protected function deliver(NotificationGateway $gateway, string $to, NotificationLog $log): string
    {
        return $gateway->sendWhatsApp($to, $log->body);
    }
}
