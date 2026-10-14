<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StaffRequest extends FormRequest
{
    public function rules(): array
    {
        $member = $this->route('member');

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:180', Rule::unique('users', 'email')->ignore($member?->id)],
            'password' => [$member === null ? 'required' : 'nullable', 'string', 'min:10'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'password.required' => 'Please set a password.',
            'password.min' => 'Use at least :min characters.',
        ];
    }
}
