<?php

namespace App\Http\Requests\Admin;

use App\Enums\NotificationMode;
use App\Enums\PriorityRule;
use App\Enums\RecallPlacement;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClinicSettingsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'country' => ['required', Rule::in(Phone::regions())],
            'notify_threshold' => ['required', 'integer', 'between:1,20'],
            'priority_rule' => ['required', Rule::enum(PriorityRule::class)],
            'priority_after_n' => ['required', 'integer', 'between:0,50'],
            'recall_placement' => ['required', Rule::enum(RecallPlacement::class)],
            'prefer_checked_in' => ['boolean'],
            'wait_range_buffer_percent' => ['required', 'integer', 'between:0,100'],
            'notification_mode' => ['required', Rule::enum(NotificationMode::class)],
        ];
    }
}
