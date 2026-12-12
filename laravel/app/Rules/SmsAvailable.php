<?php

namespace App\Rules;

use App\Enums\NotificationChannel;
use App\Support\SmsAvailability;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Refuses the SMS channel while SMS is "coming soon". */
final class SmsAvailable implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === NotificationChannel::SMS->value && ! SmsAvailability::enabled()) {
            $fail('SMS updates are coming soon. Please choose WhatsApp.');
        }
    }
}
