<?php

namespace App\Http\Requests;

use App\Enums\NotificationChannel;
use App\Rules\SmsAvailable;
use App\Rules\MobileNumber;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StaffEntryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', new MobileNumber($this->user()->clinic->country, 'Enter a valid mobile number with its country, or leave it empty.')],
            'channel' => ['nullable', 'required_with:phone', Rule::in([NotificationChannel::SMS->value, NotificationChannel::WHATSAPP->value]), new SmsAvailable],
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
        return $this->filled('phone') ? Phone::normalize((string) $this->input('phone'), $this->user()->clinic->country) : null;
    }

    public function channel(): ?NotificationChannel
    {
        return $this->phoneE164() === null ? null : NotificationChannel::from($this->input('channel'));
    }

    public function priorityReason(): ?string
    {
        return $this->boolean('priority') ? trim((string) $this->input('priority_reason')) : null;
    }
}
