<?php

namespace App\Http\Requests\Admin;

use App\Models\Doctor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class DoctorRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['token_prefix' => strtoupper(trim((string) $this->input('token_prefix')))]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'specialty' => ['nullable', 'string', 'max:120'],
            'token_prefix' => ['required', 'regex:/^[A-Z]$/'],
            'avg_consultation_minutes' => ['required', 'integer', 'between:1,240'],
            'is_available_today' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return ['token_prefix.regex' => 'Use a single letter, for example A.'];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('token_prefix')) {
                    return;
                }

                $clash = Doctor::where('clinic_id', $this->user()->clinic_id)
                    ->where('token_prefix', $this->input('token_prefix'))
                    ->when($this->route('doctor'), fn ($query, Doctor $doctor) => $query->whereKeyNot($doctor->id))
                    ->first();

                if ($clash !== null) {
                    $validator->errors()->add('token_prefix', sprintf('Prefix %s is already used by %s.', $clash->token_prefix, $clash->name));
                }
            },
        ];
    }
}
