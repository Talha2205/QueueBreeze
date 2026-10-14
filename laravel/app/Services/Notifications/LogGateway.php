<?php

namespace App\Services\Notifications;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Development driver: writes messages to the application log instead of sending them. */
final class LogGateway implements NotificationGateway
{
    public function sendSms(string $toE164, string $body): string
    {
        return $this->log('SMS', $toE164, $body);
    }

    public function sendWhatsApp(string $toE164, string $body): string
    {
        return $this->log('WHATSAPP', $toE164, $body);
    }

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
