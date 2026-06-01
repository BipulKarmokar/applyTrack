<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInterviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('interview')?->user_id === $this->user()?->id;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(['phone_screen', 'technical', 'onsite', 'final', 'behavioral'])],
            'scheduled_at' => ['required', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
            'outcome' => ['nullable', 'string', Rule::in(['pending', 'passed', 'failed', 'rescheduled'])],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
