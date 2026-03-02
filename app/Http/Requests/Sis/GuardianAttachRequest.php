<?php

namespace App\Http\Requests\Sis;

use Illuminate\Foundation\Http\FormRequest;

class GuardianAttachRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sis.guardians.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'guardian_id' => ['required', 'exists:guardians,id'],
            'relationship_type' => ['nullable', 'in:father,mother,guardian'],
            'is_primary' => ['nullable', 'boolean'],
        ];
    }
}
