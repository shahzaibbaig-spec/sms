<?php

namespace App\Http\Requests\Sis;

use Illuminate\Foundation\Http\FormRequest;

class ActivityStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sis.notes.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'activity_type' => ['nullable', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:255'],
            'role' => ['nullable', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ];
    }
}
