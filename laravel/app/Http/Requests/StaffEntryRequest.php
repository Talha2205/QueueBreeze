<?php

namespace App\Http\Requests;

use App\Enums\NotificationChannel;
use App\Support\PakistaniPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StaffEntryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => [
                'nullable',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (null === PakistaniPhone::normalize((string) $value)) {
                        $fail('Enter a valid Pakistani mobile number, or leave it empty.');
                    }
                },
            ],
            'channel' => ['nullable', 'required_with:phone', Rule::in([NotificationChannel::SMS->value, NotificationChannel::WHATSAPP->value])],
            'priority' => ['boolean'],
            'priority_reason' => ['nullable', 'required_if_accepted:priority', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Please enter the patient name.',
            'channel.required_with' => 'Choose SMS or WhatsApp for notifications.',
            'priority_reason.required_if_accepted' => 'Please give a short reason for the priority.',
        ];
    }

    public function phoneE164(): ?string
    {
        return $this->filled('phone') ? PakistaniPhone::normalize((string) $this->input('phone')) : null;
    }

    public function channel(): ?NotificationChannel
    {
        return null === $this->phoneE164() ? null : NotificationChannel::from($this->input('channel'));
    }

    public function priorityReason(): ?string
    {
        return $this->boolean('priority') ? trim((string) $this->input('priority_reason')) : null;
    }
}
