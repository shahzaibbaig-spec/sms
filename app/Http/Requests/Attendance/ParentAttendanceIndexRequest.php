<?php

namespace App\Http\Requests\Attendance;

use Illuminate\Foundation\Http\FormRequest;

class ParentAttendanceIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('parent.attendance.view') ?? false;
    }

    public function rules(): array
    {
        return [
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'selected_date' => ['nullable', 'date'],
            'period_id' => ['nullable', 'integer', 'exists:periods,id'],
        ];
    }
}
