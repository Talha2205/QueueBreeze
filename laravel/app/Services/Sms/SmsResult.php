<?php

namespace App\Services\Sms;

final class SmsResult
{
    /** @param string $response the gateway's message id on success, a staff-readable reason on failure */
    public function __construct(public readonly bool $ok, public readonly string $response) {}
}
