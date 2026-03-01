<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ExamController extends Controller
{
    public function index(): View
    {
        return view('principal.exams.index', [
            'exams' => Exam::with('examSubjects.subject')->latest()->paginate(15),
            'classes' => AcademicClass::orderBy('level_order')->orderBy('name')->get(),
            'subjects' => Subject::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'term' => ['required', 'string', 'max:100'],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        Exam::updateOrCreate(
            [
                'name' => $validated['name'],
                'term' => $validated['term'],
                'year' => $validated['year'],
            ],
            [
                'start_date' => $validated['start_date'] ?? null,
                'end_date' => $validated['end_date'] ?? null,
                'is_locked' => false,
            ]
        );

        return back()->with('status', 'Exam saved successfully.');
    }

    public function storeSubjectConfig(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'exam_id' => ['required', 'exists:exams,id'],
            'academic_class_id' => ['required', 'exists:academic_classes,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'total_marks' => ['required', 'numeric', 'gt:0'],
            'passing_marks' => ['required', 'numeric', 'min:0'],
        ]);

        if ($validated['passing_marks'] > $validated['total_marks']) {
            return back()->withErrors(['passing_marks' => 'Passing marks cannot exceed total marks.']);
        }

        ExamSubject::updateOrCreate(
            [
                'exam_id' => $validated['exam_id'],
                'academic_class_id' => $validated['academic_class_id'],
                'subject_id' => $validated['subject_id'],
            ],
            [
                'total_marks' => $validated['total_marks'],
                'passing_marks' => $validated['passing_marks'],
            ]
        );

        return back()->with('status', 'Exam subject configuration saved.');
    }
}
