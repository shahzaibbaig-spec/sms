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

    public function destroy(SchoolClass $schoolClass): RedirectResponse
    {
        $schoolClass->delete();

        return back()->with('status', 'Class deleted successfully.');
    }
}
