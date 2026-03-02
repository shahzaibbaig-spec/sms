<?php

namespace App\Http\Requests\Sis;

use Illuminate\Foundation\Http\FormRequest;

class AchievementStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sis.notes.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'date' => ['nullable', 'date'],
            'description' => ['nullable', 'string'],
            'awarded_by' => ['nullable', 'string', 'max:255'],
        ];
    }
}
