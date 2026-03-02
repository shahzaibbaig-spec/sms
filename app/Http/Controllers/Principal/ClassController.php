<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\ClassTeacher;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ClassController extends Controller
{
    public function index(): View
    {
        $academicClasses = AcademicClass::with('sections')->orderBy('level_order')->orderBy('name')->get();

        return view('principal.classes.index', [
            'classes' => SchoolClass::with(['classTeacher.user', 'academicClass', 'sectionModel'])->orderBy('name')->orderBy('section')->get(),
            'teachers' => Teacher::with('user')->where('is_active', true)->get(),
            'academicClasses' => $academicClasses,
            'sections' => Section::with('academicClass')->orderBy('name')->get(),
            'subjects' => Subject::with('schoolClass')->orderBy('name')->get(),
            'teacherAssignments' => TeacherAssignment::with(['teacher.user', 'academicClass', 'section', 'subject'])
                ->latest()
                ->take(20)
                ->get(),
            'classTeacherAssignments' => ClassTeacher::with(['teacher.user', 'academicClass', 'section'])
                ->latest()
                ->take(20)
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'section' => ['nullable', 'string', 'max:50'],
            'class_teacher_id' => ['nullable', 'exists:teachers,id'],
            'default_subject' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated): void {
            $academicClass = AcademicClass::firstOrCreate(
                ['name' => $validated['name']],
                ['level_order' => preg_match('/\d+/', $validated['name'], $matches) ? (int) $matches[0] : 0]
            );

            $sectionModel = null;
            if (! empty($validated['section'])) {
                $sectionModel = Section::firstOrCreate([
                    'academic_class_id' => $academicClass->id,
                    'name' => strtoupper($validated['section']),
                ]);
            }

            $class = SchoolClass::create([
                'academic_class_id' => $academicClass->id,
                'section_id' => $sectionModel?->id,
                'name' => $validated['name'],
                'section' => $validated['section'] ?? null,
                'class_teacher_id' => $validated['class_teacher_id'] ?? null,
            ]);

            if (! empty($validated['default_subject'])) {
                Subject::create([
                    'school_class_id' => $class->id,
                    'teacher_id' => $validated['class_teacher_id'] ?? null,
                    'name' => $validated['default_subject'],
                ]);
            }

            if ($validated['class_teacher_id'] && $sectionModel) {
                ClassTeacher::updateOrCreate(
                    [
                        'academic_class_id' => $academicClass->id,
                        'section_id' => $sectionModel->id,
                    ],
                    [
                        'teacher_id' => $validated['class_teacher_id'],
                    ]
                );
            }
        });

        return back()->with('status', 'Class added successfully.');
    }

    public function storeSection(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_class_id' => ['required', 'exists:academic_classes,id'],
            'name' => ['required', 'string', 'max:50'],
        ]);

        Section::firstOrCreate([
            'academic_class_id' => $validated['academic_class_id'],
            'name' => strtoupper($validated['name']),
        ]);

        return back()->with('status', 'Section added successfully.');
    }

    public function storeSubject(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:100'],
            'teacher_id' => ['nullable', 'exists:teachers,id'],
        ]);

        Subject::updateOrCreate(
            [
                'school_class_id' => $validated['school_class_id'],
                'name' => $validated['name'],
            ],
            [
                'code' => $validated['code'] ?? null,
                'teacher_id' => $validated['teacher_id'] ?? null,
            ]
        );

        return back()->with('status', 'Subject saved successfully.');
    }

    public function storeTeacherAssignment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'teacher_id' => ['required', 'exists:teachers,id'],
            'academic_class_id' => ['required', 'exists:academic_classes,id'],
            'section_id' => ['required', 'exists:sections,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
        ]);

        TeacherAssignment::updateOrCreate($validated, []);

        return back()->with('status', 'Teacher subject assignment saved.');
    }

    public function storeClassTeacher(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'teacher_id' => ['required', 'exists:teachers,id'],
            'academic_class_id' => ['required', 'exists:academic_classes,id'],
            'section_id' => ['required', 'exists:sections,id'],
        ]);

        ClassTeacher::updateOrCreate(
            [
                'academic_class_id' => $validated['academic_class_id'],
                'section_id' => $validated['section_id'],
            ],
            [
                'teacher_id' => $validated['teacher_id'],
            ]
        );

        return back()->with('status', 'Class teacher assigned successfully.');
    }

    public function storeRoleAssignment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'teacher_id' => ['required', 'exists:teachers,id'],
            'academic_class_id' => ['required', 'exists:academic_classes,id'],
            'section_id' => ['required', 'exists:sections,id'],
            'subject_id' => ['nullable', 'exists:subjects,id'],
            'assign_as_class_teacher' => ['nullable', 'boolean'],
            'assign_as_subject_teacher' => ['nullable', 'boolean'],
        ]);

        $assignAsClassTeacher = $request->boolean('assign_as_class_teacher');
        $assignAsSubjectTeacher = $request->boolean('assign_as_subject_teacher');

        if (! $assignAsClassTeacher && ! $assignAsSubjectTeacher) {
            throw ValidationException::withMessages([
                'assign_as_class_teacher' => 'Select at least one role to assign.',
            ]);
        }

        $academicClassId = (int) $validated['academic_class_id'];
        $sectionId = (int) $validated['section_id'];
        $teacherId = (int) $validated['teacher_id'];
        $subjectId = isset($validated['subject_id']) ? (int) $validated['subject_id'] : null;

        $section = Section::query()
            ->select(['id', 'academic_class_id'])
            ->findOrFail($sectionId);

        if ((int) $section->academic_class_id !== $academicClassId) {
            throw ValidationException::withMessages([
                'section_id' => 'Selected section does not belong to selected class.',
            ]);
        }

        if ($assignAsSubjectTeacher && $subjectId === null) {
            throw ValidationException::withMessages([
                'subject_id' => 'Select a subject for subject teacher assignment.',
            ]);
        }

        if ($assignAsSubjectTeacher && $subjectId !== null) {
            $subject = Subject::query()
                ->select(['id', 'school_class_id'])
                ->findOrFail($subjectId);

            $belongsToClassSection = SchoolClass::query()
                ->whereKey($subject->school_class_id)
                ->where('academic_class_id', $academicClassId)
                ->where('section_id', $sectionId)
                ->exists();

            if (! $belongsToClassSection) {
                throw ValidationException::withMessages([
                    'subject_id' => 'Selected subject does not belong to selected class/section.',
                ]);
            }
        }

        DB::transaction(function () use (
            $assignAsClassTeacher,
            $assignAsSubjectTeacher,
            $teacherId,
            $academicClassId,
            $sectionId,
            $subjectId
        ): void {
            if ($assignAsClassTeacher) {
                ClassTeacher::updateOrCreate(
                    [
                        'academic_class_id' => $academicClassId,
                        'section_id' => $sectionId,
                    ],
                    [
                        'teacher_id' => $teacherId,
                    ]
                );
            }

            if ($assignAsSubjectTeacher && $subjectId !== null) {
                TeacherAssignment::updateOrCreate(
                    [
                        'teacher_id' => $teacherId,
                        'academic_class_id' => $academicClassId,
                        'section_id' => $sectionId,
                        'subject_id' => $subjectId,
                    ],
                    []
                );
            }
        });

        $status = match (true) {
            $assignAsClassTeacher && $assignAsSubjectTeacher => 'Teacher assigned as class teacher (morning attendance) and subject teacher.',
            $assignAsClassTeacher => 'Teacher assigned as class teacher for morning attendance.',
            default => 'Teacher assigned as subject teacher.',
        };

        return back()->with('status', $status);
    }

    public function destroy(SchoolClass $schoolClass): RedirectResponse
    {
        $schoolClass->delete();

        return back()->with('status', 'Class deleted successfully.');
    }
}
