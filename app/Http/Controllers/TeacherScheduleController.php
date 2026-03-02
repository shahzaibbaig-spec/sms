<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\TimetableSlot;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class TeacherScheduleController extends Controller
{
    private const DAY_NAMES = [
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
        7 => 'Sunday',
    ];

    public function adminIndex(Request $request): View
    {
        $this->authorize('viewAny', Teacher::class);

        $teachers = $this->teachersWithWorkload($request);

        return view('admin.teachers.schedule-index', [
            'teachers' => $teachers,
            'search' => trim((string) $request->input('q', '')),
        ]);
    }

    public function adminShow(Request $request, Teacher $teacher): View
    {
        $this->authorize('view', $teacher);

        $this->loadTeacherForSchedule($teacher);

        return view('admin.teachers.schedule-show', [
            'teacher' => $this->withWorkload($teacher),
            'weeklySchedule' => $this->buildWeeklySchedule($teacher),
            'dayNames' => self::DAY_NAMES,
            'support' => $this->scheduleSupportData(),
            'canManageAssignments' => $request->user()?->can('teacher.assignments.manage') ?? false,
            'assignRoute' => route('admin.teachers.assign', $teacher),
            'backRoute' => route('admin.teachers.index'),
        ]);
    }

    public function principalIndex(Request $request): View
    {
        $this->authorize('viewAny', Teacher::class);

        $teachers = $this->teachersWithWorkload($request);

        return view('principal.teachers.index', [
            'teachers' => $teachers,
            'search' => trim((string) $request->input('q', '')),
        ]);
    }

    public function principalShow(Request $request, Teacher $teacher): View
    {
        $this->authorize('view', $teacher);

        $this->loadTeacherForSchedule($teacher);

        return view('principal.teachers.schedule', [
            'teacher' => $this->withWorkload($teacher),
            'weeklySchedule' => $this->buildWeeklySchedule($teacher),
            'dayNames' => self::DAY_NAMES,
            'support' => $this->scheduleSupportData(),
            'canManageAssignments' => $request->user()?->can('teacher.assignments.manage') ?? false,
            'assignRoute' => route('principal.teachers.assign', $teacher),
            'backRoute' => route('principal.teachers.index'),
        ]);
    }

    public function mySchedule(Request $request): View
    {
        $teacher = $request->user()?->teacher;
        abort_if(! $teacher, 403, 'Teacher profile not found.');
        $this->authorize('viewSchedule', $teacher);

        $this->loadTeacherForSchedule($teacher);

        return view('teacher.schedule.my-schedule', [
            'teacher' => $this->withWorkload($teacher),
            'weeklySchedule' => $this->buildWeeklySchedule($teacher),
            'dayNames' => self::DAY_NAMES,
        ]);
    }

    public function assign(Request $request, Teacher $teacher): RedirectResponse
    {
        $this->authorize('manageAssignments', $teacher);

        $validated = $request->validate([
            'assignment_id' => ['nullable', 'integer', 'exists:teacher_assignments,id'],
            'class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'section_id' => ['required', 'integer', 'exists:sections,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'period_id' => ['nullable', 'integer', 'exists:periods,id'],
            'day_of_week' => ['nullable', 'integer', 'between:1,7'],
        ]);

        $class = SchoolClass::query()
            ->select(['id', 'academic_class_id', 'section_id', 'name', 'section'])
            ->findOrFail((int) $validated['class_id']);

        $section = Section::query()
            ->select(['id', 'academic_class_id', 'name'])
            ->findOrFail((int) $validated['section_id']);

        if ((int) $section->academic_class_id !== (int) $class->academic_class_id) {
            return back()->withErrors([
                'section_id' => 'Selected section does not belong to the selected class.',
            ])->withInput();
        }

        if ((int) ($class->section_id ?? 0) > 0 && (int) $class->section_id !== (int) $section->id) {
            return back()->withErrors([
                'section_id' => 'Section mismatch for selected class.',
            ])->withInput();
        }

        $subject = Subject::query()
            ->select(['id', 'school_class_id', 'name'])
            ->findOrFail((int) $validated['subject_id']);

        if ((int) $subject->school_class_id !== (int) $class->id) {
            return back()->withErrors([
                'subject_id' => 'Selected subject is not linked to the selected class.',
            ])->withInput();
        }

        $payload = [
            'teacher_id' => $teacher->id,
            'class_id' => $class->id,
            'academic_class_id' => $class->academic_class_id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'academic_year_id' => (int) $validated['academic_year_id'],
            'period_id' => isset($validated['period_id']) ? (int) $validated['period_id'] : null,
            'day_of_week' => isset($validated['day_of_week']) ? (int) $validated['day_of_week'] : null,
        ];

        $assignmentId = isset($validated['assignment_id']) ? (int) $validated['assignment_id'] : null;

        if ($assignmentId) {
            $assignment = TeacherAssignment::query()
                ->where('teacher_id', $teacher->id)
                ->find($assignmentId);

            if (! $assignment) {
                return back()->withErrors([
                    'assignment_id' => 'Assignment not found for selected teacher.',
                ]);
            }

            $duplicate = TeacherAssignment::query()
                ->where('teacher_id', $teacher->id)
                ->where('academic_class_id', $payload['academic_class_id'])
                ->where('section_id', $payload['section_id'])
                ->where('subject_id', $payload['subject_id'])
                ->whereKeyNot($assignment->id)
                ->first();

            if ($duplicate) {
                return back()->withErrors([
                    'subject_id' => 'This class/section/subject assignment already exists for the teacher.',
                ])->withInput();
            }

            $assignment->update($payload);
        } else {
            $existing = TeacherAssignment::query()
                ->where('teacher_id', $teacher->id)
                ->where('academic_class_id', $payload['academic_class_id'])
                ->where('section_id', $payload['section_id'])
                ->where('subject_id', $payload['subject_id'])
                ->first();

            if ($existing) {
                $existing->update($payload);
            } else {
                TeacherAssignment::query()->create($payload);
            }
        }

        return back()->with('status', 'Teacher assignment saved successfully.');
    }

    private function teachersWithWorkload(Request $request): LengthAwarePaginator
    {
        $search = trim((string) $request->input('q', ''));

        $query = Teacher::query()
            ->with([
                'user:id,name,email',
                'assignments:id,teacher_id,class_id,academic_class_id,section_id,subject_id',
            ])
            ->orderBy('name')
            ->orderBy('employee_id');

        if ($search !== '') {
            $query->where(function ($innerQuery) use ($search): void {
                $innerQuery->where('name', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search): void {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $teachers = $query->paginate(20)->withQueryString();

        $teachers->setCollection(
            $teachers->getCollection()->map(fn (Teacher $teacher): Teacher => $this->withWorkload($teacher))
        );

        return $teachers;
    }

    private function withWorkload(Teacher $teacher): Teacher
    {
        $teacher->loadMissing('assignments:id,teacher_id,class_id,academic_class_id,section_id,subject_id');

        $assignments = $teacher->assignments;
        $classKeys = $assignments
            ->map(function (TeacherAssignment $assignment): string {
                if ((int) ($assignment->class_id ?? 0) > 0) {
                    return 'class:'.$assignment->class_id;
                }

                return 'pair:'.$assignment->academic_class_id.':'.$assignment->section_id;
            })
            ->filter()
            ->unique()
            ->count();

        $subjectCount = $assignments->pluck('subject_id')->filter()->unique()->count();

        $teacher->setAttribute('workload_assignments_count', $assignments->count());
        $teacher->setAttribute('workload_classes_count', $classKeys);
        $teacher->setAttribute('workload_subjects_count', $subjectCount);

        return $teacher;
    }

    private function loadTeacherForSchedule(Teacher $teacher): void
    {
        $teacher->load([
            'user:id,name,email',
            'profile:id,teacher_id,address,emergency_contact,bio,notes',
            'assignments' => function ($query): void {
                $query->with([
                    'schoolClass:id,name,section,academic_class_id,section_id',
                    'academicClass:id,name',
                    'section:id,name,academic_class_id',
                    'subject:id,name,code,school_class_id',
                    'academicYear:id,name,is_current',
                    'period:id,name,start_time,end_time,sort_order',
                ])
                    ->orderByRaw('COALESCE(day_of_week, 999)')
                    ->orderByRaw('COALESCE(period_id, 999999)')
                    ->orderBy('id');
            },
        ]);
    }

    /**
     * @return array<int, \Illuminate\Support\Collection<int, array<string, mixed>>>
     */
    private function buildWeeklySchedule(Teacher $teacher): array
    {
        $rows = collect();
        $existingKeys = [];

        $timetableSlots = TimetableSlot::query()
            ->where('teacher_id', $teacher->id)
            ->with([
                'period:id,name,start_time,end_time,sort_order',
                'academicClass:id,name',
                'section:id,name,academic_class_id',
                'subject:id,name,code',
            ])
            ->get();

        foreach ($timetableSlots as $slot) {
            $day = (int) $slot->day_of_week;
            if ($day < 1 || $day > 7) {
                continue;
            }

            $key = implode('|', [
                $day,
                (int) ($slot->period_id ?? 0),
                (int) ($slot->academic_class_id ?? 0),
                (int) ($slot->section_id ?? 0),
                (int) ($slot->subject_id ?? 0),
            ]);
            $existingKeys[$key] = true;

            $rows->push([
                'day_of_week' => $day,
                'period_sort' => (int) ($slot->period?->sort_order ?? 999),
                'period_name' => $slot->period?->name ?? 'N/A',
                'period_time' => $slot->period
                    ? substr((string) $slot->period->start_time, 0, 5).' - '.substr((string) $slot->period->end_time, 0, 5)
                    : null,
                'class_label' => trim((string) ($slot->academicClass?->name ?? 'N/A').' - '.(string) ($slot->section?->name ?? 'N/A')),
                'subject_name' => $slot->subject?->name ?? 'General',
                'source' => 'timetable_slot',
            ]);
        }

        $scheduledAssignments = TeacherAssignment::query()
            ->where('teacher_id', $teacher->id)
            ->whereNotNull('day_of_week')
            ->whereNotNull('period_id')
            ->with([
                'schoolClass:id,name,section,academic_class_id,section_id',
                'academicClass:id,name',
                'section:id,name,academic_class_id',
                'subject:id,name,code,school_class_id',
                'period:id,name,start_time,end_time,sort_order',
            ])
            ->get();

        foreach ($scheduledAssignments as $assignment) {
            $day = (int) ($assignment->day_of_week ?? 0);
            if ($day < 1 || $day > 7) {
                continue;
            }

            $classId = (int) ($assignment->class_id ?? 0);
            $academicClassId = (int) ($assignment->academic_class_id ?? 0);
            $sectionId = (int) ($assignment->section_id ?? 0);
            $subjectId = (int) ($assignment->subject_id ?? 0);
            $periodId = (int) ($assignment->period_id ?? 0);

            $key = implode('|', [$day, $periodId, $academicClassId, $sectionId, $subjectId]);
            if (isset($existingKeys[$key])) {
                continue;
            }

            $classLabel = 'N/A';
            if ($assignment->schoolClass) {
                $classLabel = trim((string) $assignment->schoolClass->name.' - '.(string) ($assignment->section?->name ?? $assignment->schoolClass->section));
            } elseif ($assignment->academicClass && $assignment->section) {
                $classLabel = trim((string) $assignment->academicClass->name.' - '.(string) $assignment->section->name);
            }

            $rows->push([
                'day_of_week' => $day,
                'period_sort' => (int) ($assignment->period?->sort_order ?? 999),
                'period_name' => $assignment->period?->name ?? 'N/A',
                'period_time' => $assignment->period
                    ? substr((string) $assignment->period->start_time, 0, 5).' - '.substr((string) $assignment->period->end_time, 0, 5)
                    : null,
                'class_label' => $classLabel,
                'subject_name' => $assignment->subject?->name ?? 'General',
                'source' => 'assignment',
            ]);
        }

        $grouped = [];
        foreach (self::DAY_NAMES as $day => $label) {
            $grouped[$day] = $rows
                ->where('day_of_week', $day)
                ->sortBy([
                    ['period_sort', 'asc'],
                    ['class_label', 'asc'],
                    ['subject_name', 'asc'],
                ])
                ->values();
        }

        return $grouped;
    }

    /**
     * @return array{classes:\Illuminate\Database\Eloquent\Collection<int, SchoolClass>, sections:\Illuminate\Database\Eloquent\Collection<int, Section>, subjects:\Illuminate\Database\Eloquent\Collection<int, Subject>, academicYears:\Illuminate\Database\Eloquent\Collection<int, AcademicYear>, periods:\Illuminate\Database\Eloquent\Collection<int, Period>}
     */
    private function scheduleSupportData(): array
    {
        return [
            'classes' => SchoolClass::query()
                ->with(['academicClass:id,name', 'sectionModel:id,name,academic_class_id'])
                ->orderBy('name')
                ->orderBy('section')
                ->get(['id', 'name', 'section', 'academic_class_id', 'section_id']),
            'sections' => Section::query()
                ->with('academicClass:id,name')
                ->orderBy('name')
                ->get(['id', 'name', 'academic_class_id']),
            'subjects' => Subject::query()
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'school_class_id']),
            'academicYears' => AcademicYear::query()
                ->orderByDesc('is_current')
                ->orderByDesc('start_date')
                ->get(['id', 'name', 'is_current']),
            'periods' => Period::query()
                ->orderBy('sort_order')
                ->orderBy('start_time')
                ->get(['id', 'name', 'start_time', 'end_time', 'sort_order']),
        ];
    }
}
