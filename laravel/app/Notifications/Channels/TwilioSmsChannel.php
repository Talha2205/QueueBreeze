<?php

namespace App\Notifications\Channels;

use App\Enums\NotificationChannel;
use App\Models\NotificationLog;
use App\Services\Notifications\NotificationGateway;

class TwilioSmsChannel extends GatewayChannel
{
    protected function channel(): NotificationChannel
    {
        return NotificationChannel::SMS;
    }

    protected function route(): string
    {
        return 'twilio';
    }

    protected function deliver(NotificationGateway $gateway, string $to, NotificationLog $log): string
    {
        return $gateway->sendSms($to, $log->body);
    }
}
