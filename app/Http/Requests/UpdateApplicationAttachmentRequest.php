<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateApplicationAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('attachment')) ?? false;
    }

    public function rules(): array
    {
        return [
            'category' => ['required', 'string', Rule::in(['resume', 'cover_letter', 'job_description', 'other'])],
        ];
    }
}
