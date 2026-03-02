<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\TeacherAttendanceIndexRequest;
use App\Http\Requests\Attendance\TeacherAttendanceMarkRequest;
use App\Http\Requests\Attendance\TeacherAttendanceStartRequest;
use App\Models\AttendanceAuditLog;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\Period;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    /**
     * GET /teacher/attendance
     * List today's assigned sessions with start-attendance options.
     */
    public function index(TeacherAttendanceIndexRequest $request): View|JsonResponse
    {
        $this->authorize('viewAny', AttendanceSession::class);

        $teacher = $this->resolveTeacher($request);
        $attendanceDate = $request->validated('date') ?? now()->toDateString();
        $attendanceMode = $this->resolveAttendanceMode();
        $scope = $this->resolveTeacherScope($teacher);

        $classes = SchoolClass::query()
            ->select(['id', 'name', 'section', 'academic_class_id', 'section_id'])
            ->with(['sectionModel:id,name'])
            ->whereIn('id', $scope['class_ids'])
            ->orderBy('name')
            ->orderBy('section')
            ->get();

        $periods = Period::query()
            ->orderBy('sort_order')
            ->orderBy('start_time')
            ->get(['id', 'name', 'start_time', 'end_time']);

        $morningPeriod = $periods->first();

        $sessions = AttendanceSession::query()
            ->with([
                'period:id,name,start_time,end_time,sort_order',
                'schoolClass:id,name,section,academic_class_id,section_id',
                'section:id,name',
                'subject:id,name,code',
            ])
            ->where(function ($query) use ($attendanceDate): void {
                $query->whereDate('attendance_date', $attendanceDate)
                    ->orWhere(function ($legacyQuery) use ($attendanceDate): void {
                        $legacyQuery->whereNull('attendance_date')
                            ->whereDate('date', $attendanceDate);
                    });
            })
            ->whereIn('class_id', $scope['class_ids'])
            ->where(function ($query) use ($teacher): void {
                $query->where('teacher_id', $teacher->id)
                    ->orWhereNull('teacher_id')
                    ->orWhere('taken_by_teacher_id', $teacher->id);
            })
            ->orderByRaw('COALESCE(period_id, 999999)')
            ->orderBy('class_id')
            ->get();

        $existingSlots = [];
        foreach ($sessions as $session) {
            $slotKey = $session->class_id.':'.($session->period_id ?? 0).':'.((int) ($session->subject_id ?? 0));
            $existingSlots[$slotKey] = true;
        }

        $classTeacherClassMap = array_fill_keys($scope['class_teacher_class_ids'], true);

        $quickStarts = collect();
        if ($attendanceMode === 'morning' && $morningPeriod) {
            foreach ($classes as $class) {
                if (! isset($classTeacherClassMap[(int) $class->id])) {
                    continue;
                }

                $slotKey = $class->id.':'.$morningPeriod->id.':0';
                if (isset($existingSlots[$slotKey])) {
                    continue;
                }

                $quickStarts->push([
                    'class' => $class,
                    'period' => $morningPeriod,
                    'payload' => [
                        'date' => $attendanceDate,
                        'class_id' => $class->id,
                        'section_id' => $class->section_id,
                        'period_id' => $morningPeriod->id,
                        'subject_id' => null,
                    ],
                ]);
            }
        }

        $classesById = $classes->keyBy(static fn (SchoolClass $class): int => (int) $class->id);
        $pairToClassId = [];
        foreach ($classes as $class) {
            $pairKey = $this->pairKey($class->academic_class_id, $class->section_id);
            if ($pairKey !== null) {
                $pairToClassId[$pairKey] = (int) $class->id;
            }
        }

        $teacher->loadMissing([
            'assignments:id,teacher_id,academic_class_id,section_id,subject_id',
            'assignments.subject:id,name,school_class_id',
        ]);

        $subjectStartMap = [];
        foreach ($teacher->assignments as $assignment) {
            $pairKey = $this->pairKey($assignment->academic_class_id, $assignment->section_id);
            if ($pairKey === null) {
                continue;
            }

            $classId = $pairToClassId[$pairKey] ?? null;
            if (! $classId) {
                continue;
            }

            $class = $classesById->get((int) $classId);
            $subject = $assignment->subject;
            if (! $class || ! $subject) {
                continue;
            }

            if ((int) ($subject->school_class_id ?? 0) !== (int) $class->id) {
                continue;
            }

            $mapKey = $class->id.':'.$subject->id;
            if (isset($subjectStartMap[$mapKey])) {
                continue;
            }

            $subjectStartMap[$mapKey] = [
                'class' => $class,
                'subject' => $subject,
                'payload' => [
                    'date' => $attendanceDate,
                    'class_id' => (int) $class->id,
                    'section_id' => (int) $class->section_id,
                    'subject_id' => (int) $subject->id,
                ],
            ];
        }

        $subjectStartOptions = $attendanceMode === 'period_wise'
            ? collect(array_values($subjectStartMap))
            : collect();

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'date' => $attendanceDate,
                'attendance_mode' => $attendanceMode,
                'sessions' => $sessions,
                'morning_quick_start' => $quickStarts,
                'subject_start_options' => $subjectStartOptions,
            ]);
        }

        return view('teacher.attendance.index', [
            'attendanceDate' => $attendanceDate,
            'attendanceMode' => $attendanceMode,
            'sessions' => $sessions,
            'classes' => $classes,
            'periods' => $periods,
            'quickStarts' => $quickStarts,
            'morningPeriod' => $morningPeriod,
            'subjectStartOptions' => $subjectStartOptions,
        ]);
    }

    /**
     * POST /teacher/attendance/start
     * Create attendance session for selected class/section/period/subject/date if absent.
     */
    public function start(TeacherAttendanceStartRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorize('create', AttendanceSession::class);

        $teacher = $this->resolveTeacher($request);
        $attendanceMode = $this->resolveAttendanceMode();
        $scope = $this->resolveTeacherScope($teacher);
        $validated = $request->validated();

        $attendanceDate = $validated['date'] ?? now()->toDateString();
        $classId = (int) $validated['class_id'];
        $periodId = (int) $validated['period_id'];
        $subjectId = isset($validated['subject_id']) ? (int) $validated['subject_id'] : null;
        $requestedSectionId = isset($validated['section_id']) ? (int) $validated['section_id'] : null;

        if ($attendanceMode === 'morning' && $subjectId !== null) {
            return back()->withErrors([
                'subject_id' => 'Subject attendance is disabled. Principal has enabled morning-only attendance mode.',
            ]);
        }

        if ($attendanceMode === 'period_wise' && $subjectId === null) {
            return back()->withErrors([
                'subject_id' => 'Morning attendance is disabled. Principal has enabled period-wise attendance mode.',
            ]);
        }

        if (! in_array($classId, $scope['class_ids'], true)) {
            abort(403, 'You are not assigned to the selected class.');
        }

        $class = SchoolClass::query()
            ->select(['id', 'academic_class_id', 'section_id'])
            ->findOrFail($classId);

        $sectionId = (int) ($requestedSectionId ?: $class->section_id);
        if ($sectionId <= 0 || $sectionId !== (int) $class->section_id) {
            return back()->withErrors(['section_id' => 'Selected section does not match the class.']);
        }

        $pairKey = $this->pairKey($class->academic_class_id, $class->section_id);
        if ($pairKey === null) {
            return back()->withErrors(['class_id' => 'Class mapping is incomplete.']);
        }

        if ($subjectId === null) {
            $isClassTeacher = in_array($classId, $scope['class_teacher_class_ids'], true)
                || isset($scope['class_teacher_pair_map'][$pairKey]);

            if (! $isClassTeacher) {
                abort(403, 'Only class teachers can start morning attendance.');
            }

            $morningPeriodId = $this->resolveMorningPeriodId();
            if ($morningPeriodId > 0 && $periodId !== $morningPeriodId) {
                return back()->withErrors([
                    'period_id' => 'Morning attendance can only be started for the first period.',
                ]);
            }
        } else {
            $subject = Subject::query()
                ->select(['id', 'school_class_id'])
                ->findOrFail($subjectId);

            if ((int) $subject->school_class_id !== $classId) {
                return back()->withErrors([
                    'subject_id' => 'Selected subject does not belong to selected class.',
                ]);
            }

            $subjectKey = $pairKey.':'.$subjectId;
            if (! isset($scope['subject_map'][$subjectKey])) {
                abort(403, 'You are not assigned to the selected subject.');
            }
        }

        $sessionForAuthorization = new AttendanceSession([
            'attendance_date' => $attendanceDate,
            'period_id' => $periodId,
            'class_id' => $classId,
            'section_id' => $sectionId,
            'subject_id' => $subjectId,
            'academic_class_id' => $class->academic_class_id,
            'status' => 'draft',
        ]);
        $this->authorize('mark', $sessionForAuthorization);

        $session = AttendanceSession::query()->firstOrCreate(
            [
                'attendance_date' => $attendanceDate,
                'period_id' => $periodId,
                'class_id' => $classId,
                'section_id' => $sectionId,
                'subject_id' => $subjectId,
            ],
            [
                'teacher_id' => $teacher->id,
                'taken_by_teacher_id' => $teacher->id,
                'academic_class_id' => $class->academic_class_id,
                'date' => $attendanceDate,
                'status' => 'draft',
                'is_locked' => false,
            ]
        );

        if (! $session->teacher_id) {
            $session->teacher_id = $teacher->id;
            $session->save();
        }

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Attendance session started.',
                'session' => $session,
                'redirect_to' => route('teacher.attendance.show', $session),
            ]);
        }

        return redirect()
            ->route('teacher.attendance.show', $session)
            ->with('status', 'Attendance session started.');
    }

    /**
     * GET /teacher/attendance/{session}
     * Roster UI for a single attendance session.
     */
    public function show(Request $request, AttendanceSession $session): View|JsonResponse
    {
        $this->authorize('view', $session);

        $class = $this->resolveSessionClass($session);
        abort_if(! $class, 422, 'Session is missing class/section mapping.');

        $session->loadMissing([
            'period:id,name,start_time,end_time,sort_order',
            'schoolClass:id,name,section,academic_class_id,section_id',
            'section:id,name',
            'subject:id,name,code',
        ]);

        $students = Student::query()
            ->where(function ($query) use ($class): void {
                $query->where('current_class_id', $class->id)
                    ->orWhere('class_id', $class->id);
            })
            ->orderByRaw('COALESCE(name, first_name)')
            ->orderBy('last_name')
            ->get(['id', 'name', 'first_name', 'last_name', 'admission_no', 'admission_number']);

        $rollNumbers = StudentEnrollment::query()
            ->where('class_id', $class->id)
            ->whereIn('student_id', $students->pluck('id'))
            ->orderByDesc('id')
            ->get(['student_id', 'roll_no'])
            ->unique('student_id')
            ->mapWithKeys(fn (StudentEnrollment $enrollment): array => [
                (int) $enrollment->student_id => $enrollment->roll_no,
            ]);

        $records = AttendanceRecord::query()
            ->where('attendance_session_id', $session->id)
            ->get(['id', 'attendance_session_id', 'student_id', 'status', 'remarks', 'marked_at'])
            ->keyBy('student_id');

        $canEditRoster = $this->canEditRoster($request->user(), $session);
        $canSubmitAttendance = $this->canSubmitSession($request->user(), $session);

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'session' => $session,
                'class' => $class,
                'students' => $students->map(function (Student $student) use ($records, $rollNumbers): array {
                    $record = $records->get($student->id);
                    return [
                        'id' => $student->id,
                        'name' => $student->full_name,
                        'admission_no' => $student->admission_no ?: $student->admission_number,
                        'roll_no' => $rollNumbers->get((int) $student->id),
                        'status' => $record?->status ?? 'present',
                        'remarks' => $record?->remarks,
                        'record_id' => $record?->id,
                    ];
                })->values(),
                'can_edit_roster' => $canEditRoster,
                'can_submit_attendance' => $canSubmitAttendance,
                'locked' => $this->isLockedSession($session),
            ]);
        }

        return view('teacher.attendance.show', [
            'session' => $session,
            'class' => $class,
            'students' => $students,
            'rollNumbers' => $rollNumbers,
            'records' => $records,
            'attendanceDate' => $this->sessionDate($session),
            'canEditRoster' => $canEditRoster,
            'canSubmitAttendance' => $canSubmitAttendance,
            'isLocked' => $this->isLockedSession($session),
        ]);
    }

    /**
     * POST /teacher/attendance/{session}/mark
     * AJAX update for a single student attendance status.
     */
    public function mark(TeacherAttendanceMarkRequest $request, AttendanceSession $session): JsonResponse
    {
        $status = (string) ($session->status ?? 'draft');
        $user = $request->user();

        if (! $this->canEditRoster($user, $session)) {
            return response()->json([
                'message' => 'Editing is disabled. You can edit only today\'s non-locked sessions.',
            ], 422);
        }

        if ($status === 'submitted') {
            $this->authorize('edit', $session);
        } elseif ($user?->can('edit', $session)) {
            // Explicit edit permission may be used during draft corrections.
        } else {
            $this->authorize('mark', $session);
        }

        $validated = $request->validated();

        $class = $this->resolveSessionClass($session);
        if (! $class) {
            return response()->json([
                'message' => 'Session class mapping not found.',
            ], 422);
        }

        $studentId = (int) $validated['student_id'];

        $studentBelongsToClass = Student::query()
            ->whereKey($studentId)
            ->where(function ($query) use ($class): void {
                $query->where('current_class_id', $class->id)
                    ->orWhere('class_id', $class->id);
            })
            ->exists();

        if (! $studentBelongsToClass) {
            return response()->json([
                'message' => 'Selected student does not belong to this session class.',
            ], 422);
        }

        $existingRecord = AttendanceRecord::query()
            ->where('attendance_session_id', $session->id)
            ->where('student_id', $studentId)
            ->first();

        if ($existingRecord && $status === 'submitted') {
            $this->authorize('edit', $existingRecord);
        }

        $record = DB::transaction(function () use ($request, $session, $validated, $existingRecord, $studentId): AttendanceRecord {
            $record = $existingRecord ?: AttendanceRecord::query()->firstOrNew([
                'attendance_session_id' => $session->id,
                'student_id' => $studentId,
            ]);

            $oldValues = $record->exists
                ? $record->only(['status', 'remarks', 'marked_at'])
                : null;

            $record->status = $validated['status'];
            $record->remarks = $validated['remarks'] ?? null;
            $record->marked_at = now();
            $record->save();

            AttendanceAuditLog::query()->create([
                'attendance_record_id' => $record->id,
                'attendance_session_id' => $session->id,
                'action' => $record->wasRecentlyCreated ? 'record_marked' : 'record_updated',
                'old_values' => $oldValues,
                'new_values' => $record->only(['status', 'remarks', 'marked_at']),
                'performed_by' => $request->user()->id,
                'reason' => $validated['reason'] ?? null,
            ]);

            return $record;
        });

        return response()->json([
            'message' => 'Attendance status updated.',
            'record' => $record,
        ]);
    }

    /**
     * POST /teacher/attendance/{session}/submit
     * Submit attendance session as complete.
     */
    public function submit(Request $request, AttendanceSession $session): JsonResponse|RedirectResponse
    {
        $this->authorize('submit', $session);
        $teacher = $this->resolveTeacher($request);

        if ($this->isLockedSession($session)) {
            $payload = ['message' => 'This session is already locked and cannot be submitted.'];
            return $request->expectsJson() || $request->wantsJson()
                ? response()->json($payload, 422)
                : back()->withErrors($payload);
        }

        if ((string) ($session->status ?? 'draft') === 'submitted') {
            $payload = ['message' => 'This session is already submitted.'];
            return $request->expectsJson() || $request->wantsJson()
                ? response()->json($payload, 422)
                : back()->withErrors($payload);
        }

        $class = $this->resolveSessionClass($session);
        if (! $class) {
            $payload = ['message' => 'Session class mapping not found.'];
            return $request->expectsJson() || $request->wantsJson()
                ? response()->json($payload, 422)
                : back()->withErrors($payload);
        }

        $studentCount = Student::query()
            ->where(function ($query) use ($class): void {
                $query->where('current_class_id', $class->id)
                    ->orWhere('class_id', $class->id);
            })
            ->count();

        $markedCount = AttendanceRecord::query()
            ->where('attendance_session_id', $session->id)
            ->count();

        if ($studentCount > 0 && $markedCount === 0) {
            $payload = ['message' => 'No attendance records found. Mark at least one student before submitting.'];
            return $request->expectsJson() || $request->wantsJson()
                ? response()->json($payload, 422)
                : back()->withErrors($payload);
        }

        DB::transaction(function () use ($request, $session, $teacher, $class, $studentCount, $markedCount): void {
            $oldValues = $session->only([
                'status',
                'submitted_at',
                'teacher_id',
                'taken_by_teacher_id',
                'attendance_date',
                'date',
            ]);

            $sessionDate = $this->sessionDate($session);

            $session->status = 'submitted';
            $session->submitted_at = now();
            $session->teacher_id = $session->teacher_id ?: $teacher->id;
            $session->taken_by_teacher_id = $session->taken_by_teacher_id ?: $teacher->id;
            $session->class_id = $session->class_id ?: $class->id;
            $session->section_id = $session->section_id ?: $class->section_id;
            $session->academic_class_id = $session->academic_class_id ?: $class->academic_class_id;
            $session->attendance_date = $session->attendance_date ?: $sessionDate;
            $session->date = $session->date ?: $sessionDate;
            $session->save();

            AttendanceAuditLog::query()->create([
                'attendance_record_id' => null,
                'attendance_session_id' => $session->id,
                'action' => 'session_submitted',
                'old_values' => $oldValues,
                'new_values' => [
                    'status' => $session->status,
                    'submitted_at' => optional($session->submitted_at)->toDateTimeString(),
                    'marked_records' => $markedCount,
                    'class_student_count' => $studentCount,
                ],
                'performed_by' => $request->user()->id,
                'reason' => null,
            ]);
        });

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Attendance session submitted successfully.',
                'session' => $session->fresh(),
            ]);
        }

        return back()->with('status', 'Attendance session submitted successfully.');
    }

    private function resolveTeacher(Request $request): Teacher
    {
        $teacher = $request->user()?->teacher;
        abort_if(! $teacher, 403, 'Teacher profile not found.');

        return $teacher;
    }

    private function resolveSessionClass(AttendanceSession $session): ?SchoolClass
    {
        $session->loadMissing('schoolClass:id,name,section,academic_class_id,section_id');

        if ($session->schoolClass) {
            return $session->schoolClass;
        }

        if ($session->class_id) {
            return SchoolClass::query()
                ->select(['id', 'name', 'section', 'academic_class_id', 'section_id'])
                ->find($session->class_id);
        }

        if ($session->academic_class_id && $session->section_id) {
            return SchoolClass::query()
                ->select(['id', 'name', 'section', 'academic_class_id', 'section_id'])
                ->where('academic_class_id', $session->academic_class_id)
                ->where('section_id', $session->section_id)
                ->first();
        }

        return null;
    }

    /**
     * @return array{
     *   class_ids: int[],
     *   class_teacher_class_ids: int[],
     *   class_teacher_pair_map: array<string, bool>,
     *   pair_map: array<string, bool>,
     *   subject_map: array<string, bool>
     * }
     */
    private function resolveTeacherScope(Teacher $teacher): array
    {
        $teacher->loadMissing([
            'assignments:id,teacher_id,academic_class_id,section_id,subject_id',
            'classTeacherAssignments:id,teacher_id,academic_class_id,section_id',
            'managedClasses:id,class_teacher_id,academic_class_id,section_id',
        ]);

        $pairMap = [];
        $subjectMap = [];
        $classIds = [];
        $classTeacherPairMap = [];
        $classTeacherClassIds = [];

        foreach ($teacher->managedClasses as $managedClass) {
            $classIds[(int) $managedClass->id] = true;
            $classTeacherClassIds[(int) $managedClass->id] = true;
            $pairKey = $this->pairKey($managedClass->academic_class_id, $managedClass->section_id);
            if ($pairKey !== null) {
                $pairMap[$pairKey] = true;
                $classTeacherPairMap[$pairKey] = true;
            }
        }

        foreach ($teacher->classTeacherAssignments as $assignment) {
            $pairKey = $this->pairKey($assignment->academic_class_id, $assignment->section_id);
            if ($pairKey !== null) {
                $pairMap[$pairKey] = true;
                $classTeacherPairMap[$pairKey] = true;
            }
        }

        foreach ($teacher->assignments as $assignment) {
            $pairKey = $this->pairKey($assignment->academic_class_id, $assignment->section_id);
            if ($pairKey === null) {
                continue;
            }

            $pairMap[$pairKey] = true;

            $subjectId = (int) $assignment->subject_id;
            if ($subjectId > 0) {
                $subjectMap[$pairKey.':'.$subjectId] = true;
            }
        }

        if (! empty($pairMap)) {
            $academicClassIds = [];
            $sectionIds = [];

            foreach (array_keys($pairMap) as $pairKey) {
                [$academicClassId, $sectionId] = array_map('intval', explode(':', $pairKey, 2));
                $academicClassIds[$academicClassId] = true;
                $sectionIds[$sectionId] = true;
            }

            $mappedClassIds = SchoolClass::query()
                ->select(['id', 'academic_class_id', 'section_id'])
                ->whereIn('academic_class_id', array_keys($academicClassIds))
                ->whereIn('section_id', array_keys($sectionIds))
                ->get();

            foreach ($mappedClassIds as $mappedClass) {
                $mappedClassId = (int) $mappedClass->id;
                $classIds[$mappedClassId] = true;

                $mappedPairKey = $this->pairKey($mappedClass->academic_class_id, $mappedClass->section_id);
                if ($mappedPairKey !== null && isset($classTeacherPairMap[$mappedPairKey])) {
                    $classTeacherClassIds[$mappedClassId] = true;
                }
            }
        }

        return [
            'class_ids' => array_values(array_map('intval', array_keys($classIds))),
            'class_teacher_class_ids' => array_values(array_map('intval', array_keys($classTeacherClassIds))),
            'class_teacher_pair_map' => $classTeacherPairMap,
            'pair_map' => $pairMap,
            'subject_map' => $subjectMap,
        ];
    }

    private function isLockedSession(AttendanceSession $session): bool
    {
        return (string) ($session->status ?? '') === 'locked'
            || (bool) ($session->is_locked ?? false)
            || ! is_null($session->locked_at);
    }

    private function canEditRoster(?User $user, AttendanceSession $session): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->isLockedSession($session)) {
            return false;
        }

        if ($this->sessionDate($session) !== now()->toDateString()) {
            return false;
        }

        $status = (string) ($session->status ?? 'draft');
        if ($status === 'submitted') {
            return $user->can('edit', $session);
        }

        if (! in_array($status, ['draft', ''], true)) {
            return false;
        }

        return $user->can('mark', $session) || $user->can('edit', $session);
    }

    private function canSubmitSession(?User $user, AttendanceSession $session): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->isLockedSession($session)) {
            return false;
        }

        if ((string) ($session->status ?? 'draft') !== 'draft') {
            return false;
        }

        return $user->can('submit', $session);
    }

    private function sessionDate(AttendanceSession $session): string
    {
        if ($session->attendance_date) {
            return $session->attendance_date->toDateString();
        }

        if ($session->date) {
            return $session->date->toDateString();
        }

        return now()->toDateString();
    }

    private function pairKey(mixed $academicClassId, mixed $sectionId): ?string
    {
        $academicClassId = (int) $academicClassId;
        $sectionId = (int) $sectionId;

        if ($academicClassId <= 0 || $sectionId <= 0) {
            return null;
        }

        return $academicClassId.':'.$sectionId;
    }

    private function resolveMorningPeriodId(): int
    {
        $period = Period::query()
            ->orderBy('sort_order')
            ->orderBy('start_time')
            ->value('id');

        return (int) ($period ?? 0);
    }

    private function resolveAttendanceMode(): string
    {
        $stored = Cache::get('admin.settings', []);
        $mode = is_array($stored) ? ($stored['attendance_mode'] ?? 'morning') : 'morning';

        return in_array($mode, ['morning', 'period_wise'], true) ? $mode : 'morning';
    }
}
