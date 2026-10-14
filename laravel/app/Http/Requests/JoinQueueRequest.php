<?php

namespace App\Http\Requests;

use App\Enums\NotificationChannel;
use App\Support\PakistaniPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JoinQueueRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (PakistaniPhone::normalize((string) $value) === null) {
                        $fail('Enter a valid Pakistani mobile number, for example 3001234567.');
                    }
                },
            ],
            'channel' => ['required', Rule::in([NotificationChannel::SMS->value, NotificationChannel::WHATSAPP->value])],
            // Honeypot: real visitors never fill this in.
            'website' => ['nullable', 'prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Please enter your name.',
            'phone.required' => 'Please enter your mobile number.',
            'channel.required' => 'Please choose SMS or WhatsApp.',
            'channel.in' => 'Please choose SMS or WhatsApp.',
        ];
    }

    public function phoneE164(): string
    {
        return (string) PakistaniPhone::normalize((string) $this->input('phone'));
    }
}
