<?php

namespace App\Http\Requests;

use App\Models\JobApplication;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateJobApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('application')) ?? false;
    }

    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', Rule::in(JobApplication::STATUSES)],
            'source' => ['nullable', 'string', 'max:255'],
            'employment_type' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'salary_range' => ['nullable', 'string', 'max:255'],
            'posting_url' => ['nullable', 'url', 'max:2048'],
            'priority' => ['nullable', 'string', Rule::in(['low', 'medium', 'high'])],
            'applied_at' => ['nullable', 'date'],
            'deadline_at' => ['nullable', 'date'],
            'description' => ['nullable', 'string'],
        ];
    }
}
