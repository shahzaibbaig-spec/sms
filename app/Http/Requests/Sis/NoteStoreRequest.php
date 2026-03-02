<?php

namespace App\Http\Requests\Sis;

use Illuminate\Foundation\Http\FormRequest;

class NoteStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sis.notes.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'note' => ['required', 'string'],
            'visibility_scope' => ['nullable', 'in:all_staff,principal_only,accounts_only,teachers_only'],
        ];
    }
}
