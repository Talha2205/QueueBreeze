<?php

namespace App\Http\Requests;

use App\Enums\NotificationChannel;
use App\Models\QueueEntry;
use App\Support\PakistaniPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SendNotificationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'recipient_type' => ['required', Rule::in(['entry', 'phone'])],
            'channel' => ['required', Rule::enum(NotificationChannel::class)],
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
                    if ('phone' === $this->input('recipient_type') && null === PakistaniPhone::normalize((string) $value)) {
                        $fail('Enter a valid Pakistani mobile number, e.g. 0300 1234567.');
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

                if (NotificationChannel::PUSH === $channel && null === $entry) {
                    $validator->errors()->add('channel', 'Push notifications can only be sent to a patient who enabled them.');
                } elseif (NotificationChannel::PUSH === $channel && null === $entry->fcm_token) {
                    $validator->errors()->add('channel', 'This patient has not enabled push notifications.');
                } elseif (NotificationChannel::PUSH !== $channel && null !== $entry && null === $entry->patient_phone) {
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
        return 'entry' === $this->input('recipient_type') ? QueueEntry::find($this->integer('queue_entry_id')) : null;
    }

    public function phoneE164(): ?string
    {
        return 'phone' === $this->input('recipient_type') ? PakistaniPhone::normalize((string) $this->input('phone')) : null;
    }
}
