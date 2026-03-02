<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentNote;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\TeacherReport;
use App\Models\User;
use App\Notifications\TeacherReportApprovedNotification;
use App\Notifications\TeacherReportSubmittedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class TeacherReportController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', TeacherReport::class);

        $teacher = $this->resolveTeacherFromRequest($request);

        $statusFilter = (string) $request->input('status', 'all');
        $allowedStatuses = ['all', 'draft', 'submitted', 'approved'];
        if (! in_array($statusFilter, $allowedStatuses, true)) {
            $statusFilter = 'all';
        }

        $reports = TeacherReport::query()
            ->where('teacher_id', $teacher->id)
            ->with([
                'schoolClass:id,name,section',
                'section:id,name',
                'subject:id,name,code',
                'student:id,name,first_name,last_name,admission_no,admission_number',
                'approvedBy:id,name',
            ])
            ->when($statusFilter !== 'all', function ($query) use ($statusFilter): void {
                $query->where('workflow_status', $statusFilter);
            })
            ->orderByDesc('report_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('teacher.reports.index', [
            'teacher' => $teacher,
            'reports' => $reports,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', TeacherReport::class);

        $teacher = $this->resolveTeacherFromRequest($request);

        $assignments = TeacherAssignment::query()
            ->where('teacher_id', $teacher->id)
            ->with([
                'schoolClass:id,name,section,academic_class_id,section_id',
                'section:id,name,academic_class_id',
                'subject:id,name,code,school_class_id',
            ])
            ->orderBy('class_id')
            ->orderBy('section_id')
            ->orderBy('subject_id')
            ->get();

        $classIds = $assignments->pluck('class_id')->filter()->unique()->values();
        $academicClassIds = $assignments->pluck('academic_class_id')->filter()->unique()->values();
        $sectionIds = $assignments->pluck('section_id')->filter()->unique()->values();

        $classes = SchoolClass::query()
            ->whereIn('id', $classIds)
            ->with(['academicClass:id,name', 'sectionModel:id,name,academic_class_id'])
            ->orderBy('name')
            ->get(['id', 'name', 'section', 'academic_class_id', 'section_id']);

        $sections = Section::query()
            ->whereIn('id', $sectionIds)
            ->with('academicClass:id,name')
            ->orderBy('name')
            ->get(['id', 'name', 'academic_class_id']);

        $subjects = Subject::query()
            ->whereIn('id', $assignments->pluck('subject_id')->filter()->unique()->values())
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'school_class_id']);

        $students = collect();
        if ($classIds->isNotEmpty() || ($academicClassIds->isNotEmpty() && $sectionIds->isNotEmpty())) {
            $students = Student::query()
                ->where(function ($query) use ($classIds, $academicClassIds, $sectionIds): void {
                    if ($classIds->isNotEmpty()) {
                        $query->whereIn('current_class_id', $classIds->all());
                    }

                    if ($academicClassIds->isNotEmpty() && $sectionIds->isNotEmpty()) {
                        $query->orWhere(function ($nestedQuery) use ($academicClassIds, $sectionIds): void {
                            $nestedQuery
                                ->whereIn('academic_class_id', $academicClassIds->all())
                                ->whereIn('section_id', $sectionIds->all());
                        });
                    }
                })
                ->where(function ($query): void {
                    $query->where('status', 'active')
                        ->orWhere('is_active', true);
                })
                ->orderByRaw('COALESCE(name, first_name)')
                ->orderBy('last_name')
                ->get(['id', 'name', 'first_name', 'last_name', 'admission_no', 'admission_number', 'current_class_id', 'academic_class_id', 'section_id']);
        }

        $defaultAssignment = $assignments->first();

        return view('teacher.reports.create', [
            'teacher' => $teacher,
            'assignments' => $assignments,
            'classes' => $classes,
            'sections' => $sections,
            'subjects' => $subjects,
            'students' => $students,
            'defaults' => [
                'date' => now()->toDateString(),
                'class_id' => $defaultAssignment?->class_id,
                'section_id' => $defaultAssignment?->section_id,
                'subject_id' => $defaultAssignment?->subject_id,
                'report_type' => 'general',
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', TeacherReport::class);

        $teacher = $this->resolveTeacherFromRequest($request);

        $validated = $request->validate([
            'report_type' => ['required', 'in:discipline,progress,general'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'report_date' => ['required', 'date'],
            'class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'section_id' => ['required', 'integer', 'exists:sections,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
        ]);

        [$class, $section, $subject] = $this->resolveAcademicContext(
            (int) $validated['class_id'],
            (int) $validated['section_id'],
            (int) $validated['subject_id']
        );

        if ((int) $section->academic_class_id !== (int) $class->academic_class_id) {
            return back()->withErrors([
                'section_id' => 'Selected section does not belong to the selected class.',
            ])->withInput();
        }

        if ((int) $subject->school_class_id !== (int) $class->id) {
            return back()->withErrors([
                'subject_id' => 'Selected subject does not belong to the selected class.',
            ])->withInput();
        }

        if (! $this->teacherHasAssignmentFor($teacher, $class, $section, $subject)) {
            return back()->withErrors([
                'subject_id' => 'You can only create reports for your assigned class/section/subject.',
            ])->withInput();
        }

        $studentId = isset($validated['student_id']) ? (int) $validated['student_id'] : null;
        if ($studentId && ! $this->isStudentInAssignedClass($studentId, $class, $section)) {
            return back()->withErrors([
                'student_id' => 'Selected student does not belong to the selected class/section.',
            ])->withInput();
        }

        $report = TeacherReport::query()->create([
            'teacher_id' => $teacher->id,
            'student_id' => $studentId,
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'report_type' => $validated['report_type'],
            'report_date' => $validated['report_date'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'status' => 'draft',
            'workflow_status' => 'draft',
        ]);

        $this->saveToStudentFileIfApplicable($report->loadMissing(['teacher.user', 'student']), $request->user(), 'draft created');

        return redirect()
            ->route('teacher.reports.index')
            ->with('status', 'Report draft created successfully.');
    }

    public function submit(Request $request, TeacherReport $report): RedirectResponse
    {
        $this->authorize('submit', $report);

        $teacher = $this->resolveTeacherFromRequest($request);

        abort_unless((int) $report->teacher_id === (int) $teacher->id, 403, 'You can only submit your own report.');

        if ($report->workflow_status !== 'draft') {
            return back()->withErrors([
                'report' => 'Only draft reports can be submitted.',
            ]);
        }

        $report->update([
            'status' => 'submitted',
            'workflow_status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $report->refresh()->loadMissing([
            'teacher.user:id,name',
            'student:id,name,first_name,last_name,admission_no,admission_number',
            'student.guardians:id,email',
            'schoolClass:id,name,section',
            'subject:id,name',
        ]);

        $this->saveToStudentFileIfApplicable($report, $request->user(), 'submitted');

        if ($report->report_type === 'discipline') {
            $this->notifyPrincipalsOnDisciplineSubmission($report);
        }

        return back()->with('status', 'Report submitted successfully.');
    }

    public function principalIndex(Request $request): View
    {
        $this->authorize('viewAny', TeacherReport::class);

        $statusFilter = (string) $request->input('status', 'submitted');
        $allowedStatuses = ['submitted', 'approved', 'all'];
        if (! in_array($statusFilter, $allowedStatuses, true)) {
            $statusFilter = 'submitted';
        }

        $reports = TeacherReport::query()
            ->with([
                'teacher.user:id,name,email',
                'schoolClass:id,name,section',
                'section:id,name',
                'subject:id,name,code',
                'student:id,name,first_name,last_name,admission_no,admission_number',
                'approvedBy:id,name',
            ])
            ->when($statusFilter !== 'all', function ($query) use ($statusFilter): void {
                $query->where('workflow_status', $statusFilter);
            })
            ->orderByRaw("CASE WHEN workflow_status = 'submitted' THEN 0 ELSE 1 END")
            ->orderByDesc('report_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('principal.teacher-reports.index', [
            'reports' => $reports,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function approve(Request $request, TeacherReport $report): RedirectResponse
    {
        $this->authorize('approve', $report);

        $validated = $request->validate([
            'principal_comments' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($report->workflow_status !== 'submitted') {
            return back()->withErrors([
                'report' => 'Only submitted reports can be approved.',
            ]);
        }

        $report->update([
            'workflow_status' => 'approved',
            'approved_by' => $request->user()?->id,
            'approved_at' => now(),
            'principal_comments' => $validated['principal_comments'] ?? null,
        ]);

        $this->saveToStudentFileIfApplicable(
            $report->fresh()->loadMissing(['teacher.user', 'student']),
            $request->user(),
            'approved',
            $validated['principal_comments'] ?? null
        );

        $report = $report->fresh()->loadMissing([
            'teacher.user:id,name',
            'student:id,name,first_name,last_name,admission_no,admission_number',
            'student.guardians:id,email',
        ]);

        if ($report->report_type === 'discipline') {
            $this->notifyParentsOnDisciplineApproval($report);
        }

        return back()->with('status', 'Report approved successfully.');
    }

    private function resolveTeacherFromRequest(Request $request): Teacher
    {
        $teacher = $request->user()?->teacher;
        abort_if(! $teacher, 403, 'Teacher profile not found for this account.');

        return $teacher;
    }

    /**
     * @return array{0:SchoolClass,1:Section,2:Subject}
     */
    private function resolveAcademicContext(int $classId, int $sectionId, int $subjectId): array
    {
        $class = SchoolClass::query()
            ->select(['id', 'academic_class_id', 'section_id', 'name', 'section'])
            ->findOrFail($classId);

        $section = Section::query()
            ->select(['id', 'academic_class_id', 'name'])
            ->findOrFail($sectionId);

        $subject = Subject::query()
            ->select(['id', 'name', 'school_class_id'])
            ->findOrFail($subjectId);

        return [$class, $section, $subject];
    }

    private function teacherHasAssignmentFor(
        Teacher $teacher,
        SchoolClass $class,
        Section $section,
        Subject $subject
    ): bool {
        return TeacherAssignment::query()
            ->where('teacher_id', $teacher->id)
            ->where('subject_id', $subject->id)
            ->where(function ($query) use ($class, $section): void {
                $query
                    ->where('class_id', $class->id)
                    ->orWhere(function ($fallbackQuery) use ($class, $section): void {
                        $fallbackQuery
                            ->where('academic_class_id', $class->academic_class_id)
                            ->where('section_id', $section->id);
                    });
            })
            ->exists();
    }

    private function isStudentInAssignedClass(
        int $studentId,
        SchoolClass $class,
        Section $section
    ): bool {
        return Student::query()
            ->whereKey($studentId)
            ->where(function ($query) use ($class, $section): void {
                $query->where('current_class_id', $class->id)
                    ->orWhere(function ($nestedQuery) use ($class, $section): void {
                        $nestedQuery
                            ->where('academic_class_id', $class->academic_class_id)
                            ->where('section_id', $section->id);
                    });
            })
            ->exists();
    }

    private function saveToStudentFileIfApplicable(
        TeacherReport $report,
        ?User $performedBy,
        string $action,
        ?string $comments = null
    ): void {
        if (! $report->student_id) {
            return;
        }

        $report->loadMissing([
            'teacher.user:id,name',
            'subject:id,name',
            'schoolClass:id,name,section',
            'section:id,name',
            'student:id',
        ]);

        $teacherName = $report->teacher?->user?->name ?? $report->teacher?->name ?? 'Teacher';
        $classLabel = trim((string) ($report->schoolClass?->name ?? 'Class').' - '.(string) ($report->section?->name ?? $report->schoolClass?->section ?? 'N/A'));

        $note = "[Teacher Report - {$action}] {$report->title}\n"
            ."Type: {$report->report_type}\n"
            ."Teacher: {$teacherName}\n"
            ."Class: {$classLabel}\n"
            ."Subject: ".($report->subject?->name ?? 'N/A')."\n"
            ."Date: ".optional($report->report_date)->toDateString()."\n"
            ."Status: {$report->workflow_status}\n"
            ."Details: {$report->description}";

        if (! empty($comments)) {
            $note .= "\nPrincipal Comments: {$comments}";
        }

        StudentNote::query()->create([
            'student_id' => $report->student_id,
            'note' => $note,
            'visibility_scope' => 'all_staff',
            'created_by' => $performedBy?->id,
            'updated_by' => $performedBy?->id,
        ]);
    }

    private function notifyPrincipalsOnDisciplineSubmission(TeacherReport $report): void
    {
        $report->loadMissing([
            'teacher.user:id,name',
            'student:id,name,first_name,last_name,admission_no,admission_number',
        ]);

        $teacherName = $report->teacher?->user?->name ?? $report->teacher?->name ?? 'Teacher';
        $studentName = $report->student?->full_name;
        $studentId = (int) ($report->student_id ?? 0);

        $principalUsers = User::query()
            ->role('principal')
            ->select(['id', 'name', 'email'])
            ->get();

        if ($principalUsers->isNotEmpty()) {
            Notification::send($principalUsers, new TeacherReportSubmittedNotification([
                'report_id' => $report->id,
                'report_title' => $report->title,
                'teacher_name' => $teacherName,
                'student_id' => $studentId > 0 ? $studentId : null,
                'student_name' => $studentName,
                'report_type' => $report->report_type,
                'report_date' => optional($report->report_date)->toDateString(),
                'submitted_at' => optional($report->submitted_at)->toIso8601String(),
                'panel' => 'principal',
                'action_url' => route('principal.teacher-reports.index'),
            ]));
        }
    }

    private function notifyParentsOnDisciplineApproval(TeacherReport $report): void
    {
        $studentId = (int) ($report->student_id ?? 0);
        if ($studentId <= 0) {
            return;
        }

        $report->loadMissing([
            'teacher.user:id,name',
            'student:id,name,first_name,last_name,admission_no,admission_number',
            'student.guardians:id,email',
        ]);

        $parentUsers = $this->resolveParentUsersForStudent($report);
        if ($parentUsers->isEmpty()) {
            return;
        }

        $teacherName = $report->teacher?->user?->name ?? $report->teacher?->name ?? 'Teacher';

        Notification::send($parentUsers, new TeacherReportApprovedNotification([
            'report_id' => $report->id,
            'report_title' => $report->title,
            'teacher_name' => $teacherName,
            'student_id' => $studentId,
            'student_name' => $report->student?->full_name,
            'report_type' => $report->report_type,
            'report_date' => optional($report->report_date)->toDateString(),
            'approved_at' => optional($report->approved_at)->toIso8601String(),
            'principal_comments' => $report->principal_comments,
            'panel' => 'parent',
            'action_url' => route('parent.attendance.show', $studentId),
        ]));
    }

    /**
     * @return Collection<int, User>
     */
    private function resolveParentUsersForStudent(TeacherReport $report): Collection
    {
        $guardianEmails = $report->student?->guardians
            ?->pluck('email')
            ->filter()
            ->unique()
            ->values()
            ->all() ?? [];

        return User::query()
            ->role('parent')
            ->where(function ($query) use ($report, $guardianEmails): void {
                $query->whereHas('portalProfile', function ($portalQuery) use ($report): void {
                    $portalQuery->where('student_id', $report->student_id);
                });

                if (! empty($guardianEmails)) {
                    $query->orWhereIn('email', $guardianEmails);
                }
            })
            ->select(['id', 'name', 'email'])
            ->get();
    }
}
