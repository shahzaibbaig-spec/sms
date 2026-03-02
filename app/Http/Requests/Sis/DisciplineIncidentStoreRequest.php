<?php

namespace App\Http\Requests\Sis;

use Illuminate\Foundation\Http\FormRequest;

class DisciplineIncidentStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sis.discipline.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', 'max:100'],
            'severity' => ['nullable', 'string', 'max:30'],
            'date' => ['required', 'date'],
            'description' => ['nullable', 'string'],
            'action_taken' => ['nullable', 'string'],
        ];
    }
}
