<?php

namespace App\Http\Requests\Attendance;

use Illuminate\Foundation\Http\FormRequest;

class PrincipalAttendanceReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('attendance.reports') ?? false;
    }

    public function rules(): array
    {
        return [
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'period_id' => ['nullable', 'integer', 'exists:periods,id'],
            'on_time_window' => ['nullable', 'integer', 'min:1', 'max:120'],
        ];
    }
}
