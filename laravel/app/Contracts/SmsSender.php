<?php

namespace App\Contracts;

use App\Services\Sms\SmsResult;

interface SmsSender
{
    public const TEST_MESSAGE = 'QueueBreeze test message: your SMS gateway is working.';

    /** @param string $phone E.164, e.g. +923001234567 */
    public function send(string $phone, string $message): SmsResult;

    /** Whether the sender can be reached right now. */
    public function health(): bool;
}
