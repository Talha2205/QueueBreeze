<?php

namespace App\Services\Notifications;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Development driver: writes push messages to the application log instead of sending them. */
final class LogGateway implements NotificationGateway
{
    public function sendPush(string $fcmToken, string $title, string $body): string
    {
        return $this->log('PUSH', Str::limit($fcmToken, 12), $title.' — '.$body);
    }

    private function log(string $channel, string $to, string $body): string
    {
        Log::info("[{$channel}] to {$to}: {$body}");

        return 'log-'.Str::uuid();
    }
}
