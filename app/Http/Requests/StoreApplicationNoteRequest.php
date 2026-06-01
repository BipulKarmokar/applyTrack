<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApplicationNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('application')) ?? false;
    }

    public function rules(): array
    {
        return [
            'kind' => ['nullable', 'string', Rule::in(['note', 'activity'])],
            'body' => ['required', 'string', 'max:5000'],
        ];
    }
}
