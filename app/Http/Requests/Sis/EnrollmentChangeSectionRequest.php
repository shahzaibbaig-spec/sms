<?php

namespace App\Http\Requests\Sis;

use Illuminate\Foundation\Http\FormRequest;

class EnrollmentChangeSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sis.enrollments.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'section_id' => ['required', 'exists:sections,id'],
        ];
    }
}
