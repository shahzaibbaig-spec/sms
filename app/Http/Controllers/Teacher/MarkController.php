<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ClassTeacher;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\Mark;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MarkController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = $request->user()?->teacher;
        abort_if(! $teacher, 403, 'Teacher profile not found.');

        $classId = $request->integer('class_id');

        $legacyClassIds = SchoolClass::query()
            ->where('class_teacher_id', $teacher->id)
            ->pluck('id')
            ->all();

        $assignedClassIds = SchoolClass::query()
            ->whereIn('id', $legacyClassIds)
            ->orWhereIn('id', SchoolClass::query()
                ->whereIn('academic_class_id', ClassTeacher::query()->where('teacher_id', $teacher->id)->pluck('academic_class_id'))
                ->whereIn('section_id', ClassTeacher::query()->where('teacher_id', $teacher->id)->pluck('section_id')))
            ->orWhereIn('id', SchoolClass::query()
                ->whereIn('academic_class_id', TeacherAssignment::query()->where('teacher_id', $teacher->id)->pluck('academic_class_id'))
                ->whereIn('section_id', TeacherAssignment::query()->where('teacher_id', $teacher->id)->pluck('section_id')))
            ->pluck('id')
            ->unique()
            ->values()
            ->all();

        $classes = SchoolClass::with(['students', 'subjects'])
            ->whereIn('id', $assignedClassIds)
            ->orderBy('name')
            ->orderBy('section')
            ->get();

        $selectedClass = $classes->firstWhere('id', $classId) ?? $classes->first();
        $subjects = collect();
        $exams = collect();
        if ($selectedClass) {
            $assignedSubjectIds = TeacherAssignment::query()
                ->where('teacher_id', $teacher->id)
                ->where('academic_class_id', $selectedClass->academic_class_id)
                ->where('section_id', $selectedClass->section_id)
                ->pluck('subject_id');

            $subjects = $assignedSubjectIds->isNotEmpty()
                ? Subject::whereIn('id', $assignedSubjectIds)->orderBy('name')->get()
                : $selectedClass->subjects;

            $examIds = ExamSubject::query()
                ->where('academic_class_id', $selectedClass->academic_class_id)
                ->pluck('exam_id')
                ->unique();
            $exams = Exam::whereIn('id', $examIds)->orderByDesc('year')->orderBy('name')->get();
        }

        $marks = collect();
        if ($selectedClass) {
            $marks = Mark::with(['student', 'subject'])
                ->where('school_class_id', $selectedClass->id)
                ->where('teacher_id', $teacher->id)
                ->latest()
                ->paginate(20)
                ->withQueryString();
        }

        return view('teacher.marks.index', [
            'classes' => $classes,
            'selectedClass' => $selectedClass,
            'subjects' => $subjects,
            'exams' => $exams,
            'marks' => $marks,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $teacher = $request->user()?->teacher;
        abort_if(! $teacher, 403, 'Teacher profile not found.');

        $validated = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'student_id' => ['required', 'exists:students,id'],
            'subject_id' => ['nullable', 'exists:subjects,id'],
            'exam_id' => ['nullable', 'exists:exams,id'],
            'term' => ['required', 'string', 'max:100'],
            'exam_name' => ['required', 'string', 'max:100'],
            'marks_obtained' => ['required', 'numeric', 'min:0'],
            'total_marks' => ['required', 'numeric', 'gt:0'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $allowedClassIds = SchoolClass::query()
            ->where('class_teacher_id', $teacher->id)
            ->orWhereIn('academic_class_id', ClassTeacher::query()->where('teacher_id', $teacher->id)->pluck('academic_class_id'))
            ->orWhereIn('academic_class_id', TeacherAssignment::query()->where('teacher_id', $teacher->id)->pluck('academic_class_id'))
            ->pluck('id')
            ->unique()
            ->values()
            ->all();

        $class = SchoolClass::query()
            ->whereIn('id', $allowedClassIds)
            ->findOrFail($validated['school_class_id']);
        $studentExists = $class->students()->whereKey($validated['student_id'])->exists();
        abort_if(! $studentExists, 422, 'Selected student is not in your class.');

        $isClassTeacher = ClassTeacher::query()
            ->where('teacher_id', $teacher->id)
            ->where('academic_class_id', $class->academic_class_id)
            ->where('section_id', $class->section_id)
            ->exists() || $class->class_teacher_id === $teacher->id;

        $isSubjectAssigned = empty($validated['subject_id']) ? false : TeacherAssignment::query()
            ->where('teacher_id', $teacher->id)
            ->where('academic_class_id', $class->academic_class_id)
            ->where('section_id', $class->section_id)
            ->where('subject_id', $validated['subject_id'])
            ->exists();

        abort_if(! $isClassTeacher && ! $isSubjectAssigned, 403, 'You are not assigned to this class/subject.');

        if (! empty($validated['subject_id'])) {
            Subject::where('school_class_id', $class->id)->findOrFail($validated['subject_id']);
        }

        if (! empty($validated['exam_id'])) {
            $configured = ExamSubject::query()
                ->where('exam_id', $validated['exam_id'])
                ->where('academic_class_id', $class->academic_class_id)
                ->when(! empty($validated['subject_id']), fn ($q) => $q->where('subject_id', $validated['subject_id']))
                ->exists();

            abort_if(! $configured, 422, 'This exam is not configured for selected class/subject.');
        }

        if ($validated['marks_obtained'] > $validated['total_marks']) {
            return back()->withErrors(['marks_obtained' => 'Marks obtained cannot exceed total marks.']);
        }

        Mark::create([
            ...$validated,
            'exam_id' => $validated['exam_id'] ?? null,
            'academic_class_id' => $class->academic_class_id,
            'section_id' => $class->section_id,
            'teacher_id' => $teacher->id,
            'obtained_marks' => $validated['marks_obtained'],
        ]);

        return back()->with('status', 'Mark recorded successfully.');
    }

    public function update(Request $request, Mark $mark): RedirectResponse
    {
        $teacher = $request->user()?->teacher;
        abort_if(! $teacher, 403, 'Teacher profile not found.');
        abort_if($mark->teacher_id !== $teacher->id, 403);
        abort_if((bool) $mark->is_locked, 403, 'This mark entry is locked by principal.');

        $validated = $request->validate([
            'marks_obtained' => ['required', 'numeric', 'min:0'],
            'total_marks' => ['required', 'numeric', 'gt:0'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validated['marks_obtained'] > $validated['total_marks']) {
            return back()->withErrors(['marks_obtained' => 'Marks obtained cannot exceed total marks.']);
        }

        $mark->update([
            ...$validated,
            'obtained_marks' => $validated['marks_obtained'],
        ]);

        return back()->with('status', 'Mark updated successfully.');
    }
}
