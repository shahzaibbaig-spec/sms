<?php

namespace App\Http\Requests\Sis;

use Illuminate\Foundation\Http\FormRequest;

class DisciplineDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sis.discipline.approve') ?? false;
    }

    public function rules(): array
    {
        return [
            'action_taken' => ['nullable', 'string'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ];
    }
}
