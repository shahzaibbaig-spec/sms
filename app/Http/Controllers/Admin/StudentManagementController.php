<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StudentManagementController extends Controller
{
    public function index(): View
    {
        return view('admin.students.index', [
            'students' => Student::with('schoolClass')->latest()->paginate(20),
            'classes' => SchoolClass::orderBy('name')->orderBy('section')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'admission_number' => ['required', 'string', 'max:50', 'unique:students,admission_number'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'guardian_name' => ['nullable', 'string', 'max:255'],
            'guardian_phone' => ['nullable', 'string', 'max:30'],
            'current_class_id' => ['nullable', 'exists:school_classes,id'],
            'monthly_fee' => ['required', 'numeric', 'min:0'],
            'fee_due_day' => ['required', 'integer', 'between:1,28'],
        ]);

        Student::create($validated);

        return back()->with('status', 'Student created successfully.');
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'guardian_name' => ['nullable', 'string', 'max:255'],
            'guardian_phone' => ['nullable', 'string', 'max:30'],
            'current_class_id' => ['nullable', 'exists:school_classes,id'],
            'monthly_fee' => ['required', 'numeric', 'min:0'],
            'fee_due_day' => ['required', 'integer', 'between:1,28'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = (bool) ($validated['is_active'] ?? false);

        $student->update($validated);

        return back()->with('status', 'Student updated successfully.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        $student->delete();

        return back()->with('status', 'Student deleted successfully.');
    }
}
