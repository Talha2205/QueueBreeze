<?php

namespace App\Http\Requests;

use App\Enums\NotificationChannel;
use App\Models\Doctor;
use App\Support\Phone;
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
                    if (Phone::normalize((string) $value, $this->region()) === null) {
                        $fail('Enter a valid mobile number. Pick your country, then type the number.');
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
        return (string) Phone::normalize((string) $this->input('phone'), $this->region());
    }

    /** The clinic's country, for numbers typed without a +country code. */
    private function region(): string
    {
        return Doctor::with('clinic')->find($this->integer('doctor_id'))?->clinic->country ?? 'PK';
    }
}
