<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateApplicationNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('note')?->user_id === $this->user()?->id;
    }

    public function rules(): array
    {
        return [
            'kind' => ['nullable', 'string', Rule::in(['note', 'activity'])],
            'body' => ['required', 'string', 'max:5000'],
        ];
    }
}
