<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Development driver: writes the SMS to the application log instead of sending it. */
final class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message): SmsResult
    {
        Log::info("[SMS] to {$phone}: {$message}");

        return new SmsResult(true, 'log-'.Str::uuid());
    }

    public function health(): bool
    {
        return true;
    }
}
