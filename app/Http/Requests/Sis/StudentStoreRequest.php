<?php

namespace App\Http\Requests\Sis;

use Illuminate\Foundation\Http\FormRequest;

class StudentStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sis.students.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'admission_number' => ['required', 'string', 'max:50', 'unique:students,admission_number'],
            'admission_no' => ['nullable', 'string', 'max:50', 'unique:students,admission_no'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'name' => ['nullable', 'string', 'max:255'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'max:20'],
            'admission_date' => ['nullable', 'date'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'religion' => ['nullable', 'string', 'max:100'],
            'class_id' => ['nullable', 'exists:school_classes,id'],
            'current_class_id' => ['nullable', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'academic_class_id' => ['nullable', 'exists:academic_classes,id'],
            'status' => ['nullable', 'string', 'max:30'],
            'is_active' => ['nullable', 'boolean'],
            'guardian_links' => ['nullable', 'array'],
            'guardian_links.*.guardian_id' => ['required_with:guardian_links', 'exists:guardians,id'],
            'guardian_links.*.relationship_type' => ['nullable', 'in:father,mother,guardian'],
            'guardian_links.*.is_primary' => ['nullable', 'boolean'],
            'initial_enrollment' => ['nullable', 'array'],
            'initial_enrollment.academic_year_id' => ['required_with:initial_enrollment', 'exists:academic_years,id'],
            'initial_enrollment.class_id' => ['required_with:initial_enrollment', 'exists:school_classes,id'],
            'initial_enrollment.section_id' => ['nullable', 'exists:sections,id'],
            'initial_enrollment.roll_no' => ['nullable', 'string', 'max:50'],
            'initial_enrollment.status' => ['nullable', 'string', 'max:30'],
        ];
    }
}
