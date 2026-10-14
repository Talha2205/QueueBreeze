<?php

namespace App\Notifications\Channels;

use App\Enums\NotificationChannel;
use App\Models\NotificationLog;
use App\Services\Notifications\NotificationGateway;

class FcmChannel extends GatewayChannel
{
    protected function channel(): NotificationChannel
    {
        return NotificationChannel::PUSH;
    }

    protected function route(): string
    {
        return 'fcm';
    }

    protected function deliver(NotificationGateway $gateway, string $to, NotificationLog $log): string
    {
        $title = $log->queueEntry !== null
            ? 'QueueBreeze — Token '.$log->queueEntry->token_number
            : 'QueueBreeze — '.$log->clinic->name;

        return $gateway->sendPush($to, $title, $log->body);
    }
}
