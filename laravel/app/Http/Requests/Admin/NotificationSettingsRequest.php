<?php

namespace App\Http\Requests\Admin;

use App\Enums\NotificationMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NotificationSettingsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'notify_threshold' => ['required', 'integer', 'between:1,20'],
            'whatsapp_desktop' => ['required', 'boolean'],
            'notification_mode' => ['required', Rule::enum(NotificationMode::class)],
        ];
    }
}
