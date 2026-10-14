<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use Illuminate\Support\Facades\Cache;

/** Whether the Android gateway phone answers, checked at most once a minute. */
final class SmsGatewayHealth
{
    public function __construct(private readonly SmsSender $sender) {}

    /** @return 'log'|'online'|'offline' */
    public function status(): string
    {
        if ($this->sender instanceof LogSmsSender) {
            return 'log';
        }

        return Cache::remember('sms-gateway-health', 60, fn () => $this->sender->health() ? 'online' : 'offline');
    }
}
