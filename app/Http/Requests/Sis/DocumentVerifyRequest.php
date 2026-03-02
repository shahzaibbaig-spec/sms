<?php

namespace App\Http\Requests\Sis;

use Illuminate\Foundation\Http\FormRequest;

class DocumentVerifyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sis.documents.verify') ?? false;
    }

    public function rules(): array
    {
        return [
            'remarks' => ['nullable', 'string', 'max:500'],
        ];
    }
}
