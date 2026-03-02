<?php

namespace App\Http\Requests\Sis;

use Illuminate\Foundation\Http\FormRequest;

class EnrollmentSetRollNoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sis.enrollments.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'roll_no' => ['required', 'string', 'max:50'],
        ];
    }
}
