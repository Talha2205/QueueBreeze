<?php

namespace App\Rules;

use App\Support\Phone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A number that can receive SMS or WhatsApp. Numbers without +country code are read in the clinic's country. */
final class MobileNumber implements ValidationRule
{
    public function __construct(
        private readonly string $region,
        private readonly string $message = 'Enter a valid mobile number.',
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || Phone::normalize($value, $this->region) === null) {
            $fail($this->message);
        }
    }
}
