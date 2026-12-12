<?php

namespace App\Http\Requests;

use App\Enums\NotificationChannel;
use App\Rules\SmsAvailable;
use App\Models\QueueEntry;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SendNotificationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'recipient_type' => ['required', Rule::in(['entry', 'phone'])],
            'channel' => ['required', Rule::enum(NotificationChannel::class), new SmsAvailable],
            'body' => ['required', 'string', 'max:480'],
            'queue_entry_id' => [
                'required_if:recipient_type,entry',
                'nullable',
                'integer',
                Rule::exists('queue_entries', 'id')->where('clinic_id', $this->user()->clinic_id),
            ],
            'phone' => [
                'required_if:recipient_type,phone',
                'nullable',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($this->input('recipient_type') === 'phone' && Phone::normalize((string) $value, $this->user()->clinic->country) === null) {
                        $fail('Enter a valid mobile number with its country code, e.g. +92 300 1234567.');
                    }
                },
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $channel = $this->channel();
                $entry = $this->entry();

                if ($channel === NotificationChannel::PUSH && $entry === null) {
                    $validator->errors()->add('channel', 'Push notifications can only be sent to a patient who enabled them.');
                } elseif ($channel === NotificationChannel::PUSH && $entry->fcm_token === null) {
                    $validator->errors()->add('channel', 'This patient has not enabled push notifications.');
                } elseif ($channel !== NotificationChannel::PUSH && $entry !== null && $entry->patient_phone === null) {
                    $validator->errors()->add('queue_entry_id', 'This patient has no phone number on file.');
                }
            },
        ];
    }

    public function channel(): NotificationChannel
    {
        return NotificationChannel::from($this->input('channel'));
    }

    public function entry(): ?QueueEntry
    {
        return $this->input('recipient_type') === 'entry' ? QueueEntry::find($this->integer('queue_entry_id')) : null;
    }

    public function phoneE164(): ?string
    {
        return $this->input('recipient_type') === 'phone' ? Phone::normalize((string) $this->input('phone'), $this->user()->clinic->country) : null;
    }
}
