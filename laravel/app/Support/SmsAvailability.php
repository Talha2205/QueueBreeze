<?php

namespace App\Support;

/**
 * Whether patients and staff can pick SMS. Off until a real gateway is set up (SMS_DRIVER=android),
 * so the app shows SMS as "coming soon" instead of recording messages nobody receives.
 * SMS_AVAILABLE=true/false overrides it.
 */
final class SmsAvailability
{
    public static function enabled(): bool
    {
        return (bool) config('services.android_sms.available');
    }
}
