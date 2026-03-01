<?php

namespace App\Http\Controllers\Teacher;

use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\ClassTeacher;
use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\StudentAttendance;
use App\Models\TeacherAssignment;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = $request->user()?->teacher;
        abort_if(! $teacher, 403, 'Teacher profile not found.');

        $classId = $request->integer('class_id');
        $date = $request->string('date')->toString() ?: now()->toDateString();

        $assignedClassIds = SchoolClass::query()
            ->where('class_teacher_id', $teacher->id)
            ->orWhereIn('academic_class_id', ClassTeacher::query()->where('teacher_id', $teacher->id)->pluck('academic_class_id'))
            ->orWhereIn('academic_class_id', TeacherAssignment::query()->where('teacher_id', $teacher->id)->pluck('academic_class_id'))
            ->pluck('id')
            ->unique()
            ->values()
            ->all();

        $classes = SchoolClass::with('students')
            ->whereIn('id', $assignedClassIds)
            ->orderBy('name')
            ->orderBy('section')
            ->get();

        $selectedClass = $classes->firstWhere('id', $classId) ?? $classes->first();

        $existing = collect();
        if ($selectedClass) {
            $existing = StudentAttendance::where('school_class_id', $selectedClass->id)
                ->whereDate('date', $date)
                ->get()
                ->keyBy('student_id');
        }

        return view('teacher.attendance.index', [
            'classes' => $classes,
            'selectedClass' => $selectedClass,
            'selectedDate' => $date,
            'existing' => $existing,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $teacher = $request->user()?->teacher;
        abort_if(! $teacher, 403, 'Teacher profile not found.');

        $validated = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'date' => ['required', 'date'],
            'status' => ['required', 'array'],
            'status.*' => ['required', 'in:present,absent,late,leave'],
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
            ->with('students')
            ->findOrFail($validated['school_class_id']);

        $session = null;
        if ($class->academic_class_id && $class->section_id) {
            $session = AttendanceSession::updateOrCreate(
                [
                    'academic_class_id' => $class->academic_class_id,
                    'section_id' => $class->section_id,
                    'date' => $validated['date'],
                ],
                [
                    'taken_by_teacher_id' => $teacher->id,
                    'is_locked' => false,
                ]
            );
        }

        foreach ($class->students as $student) {
            if (! isset($validated['status'][$student->id])) {
                continue;
            }

            StudentAttendance::updateOrCreate(
                [
                    'school_class_id' => $class->id,
                    'student_id' => $student->id,
                    'date' => $validated['date'],
                ],
                [
                    'teacher_id' => $teacher->id,
                    'status' => $validated['status'][$student->id],
                    'remarks' => null,
                ]
            );

            if ($session) {
                AttendanceRecord::updateOrCreate(
                    [
                        'attendance_session_id' => $session->id,
                        'student_id' => $student->id,
                    ],
                    [
                        'status' => $validated['status'][$student->id],
                        'remarks' => null,
                    ]
                );
            }
        }

        return back()->with('status', 'Attendance saved successfully.');
    }
}
