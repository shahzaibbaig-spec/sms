<?php

namespace App\Http\Requests\Attendance;

use Illuminate\Foundation\Http\FormRequest;

class TeacherAttendanceStartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('attendance.mark') ?? false;
    }

    public function rules(): array
    {
        return [
            'date' => ['nullable', 'date'],
            'class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'period_id' => ['required', 'integer', 'exists:periods,id'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
        ];
    }
}

