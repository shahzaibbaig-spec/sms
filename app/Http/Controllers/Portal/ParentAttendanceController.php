<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\ParentAttendanceIndexRequest;
use App\Http\Requests\Attendance\ParentAttendanceStudentRequest;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\Guardian;
use App\Models\Period;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class ParentAttendanceController extends Controller
{
    public function index(ParentAttendanceIndexRequest $request): View|JsonResponse
    {
        $this->authorize('viewAny', AttendanceSession::class);

        $user = $request->user();
        abort_if(! $user, 401);

        $allowedStudentIds = $this->resolveAllowedStudentIds($user);
        abort_if(empty($allowedStudentIds), 403, 'No student attendance access is configured for this parent/guardian account.');

        $validated = $request->validated();

        $selectedStudentId = isset($validated['student_id']) ? (int) $validated['student_id'] : (int) $allowedStudentIds[0];
        abort_unless(in_array($selectedStudentId, $allowedStudentIds, true), 403, 'You can only view your own child attendance records.');

        $dateFrom = $validated['date_from'] ?? now()->subDays(6)->toDateString();
        $dateTo = $validated['date_to'] ?? now()->toDateString();
        $selectedDate = $validated['selected_date'] ?? $dateTo;
        if ($selectedDate < $dateFrom || $selectedDate > $dateTo) {
            $selectedDate = $dateTo;
        }
        $periodId = isset($validated['period_id']) ? (int) $validated['period_id'] : null;

        $students = Student::query()
            ->whereIn('id', $allowedStudentIds)
            ->with(['schoolClass:id,name,section'])
            ->orderByRaw('COALESCE(name, first_name)')
            ->orderBy('last_name')
            ->get(['id', 'name', 'first_name', 'last_name', 'admission_no', 'admission_number', 'current_class_id']);

        $selectedStudent = $students->firstWhere('id', $selectedStudentId);
        abort_if(! $selectedStudent, 404, 'Student not found.');

        $periods = Period::query()
            ->orderBy('sort_order')
            ->orderBy('start_time')
            ->get(['id', 'name', 'start_time', 'end_time', 'sort_order']);

        $records = $this->queryStudentAttendanceRecords($selectedStudentId, $dateFrom, $dateTo, $periodId)->get();

        $todayDate = now()->toDateString();
        $todayRecords = $this->queryStudentAttendanceRecords($selectedStudentId, $todayDate, $todayDate, $periodId)->get();
        $todaySummary = [
            'date' => $todayDate,
            'present' => $todayRecords->where('status', 'present')->count(),
            'absent' => $todayRecords->where('status', 'absent')->count(),
            'late' => $todayRecords->where('status', 'late')->count(),
            'leave' => $todayRecords->where('status', 'leave')->count(),
            'total' => $todayRecords->count(),
        ];

        $dailySummary = $records
            ->groupBy(function (AttendanceRecord $record): string {
                return $this->sessionDate($record->attendanceSession);
            })
            ->map(function ($grouped, string $date): array {
                $collection = $grouped instanceof \Illuminate\Support\Collection ? $grouped : collect($grouped);

                return [
                    'date' => $date,
                    'present' => $collection->where('status', 'present')->count(),
                    'absent' => $collection->where('status', 'absent')->count(),
                    'late' => $collection->where('status', 'late')->count(),
                    'leave' => $collection->where('status', 'leave')->count(),
                    'total' => $collection->count(),
                ];
            })
            ->values()
            ->sortByDesc('date')
            ->values();

        $selectedDateRecords = $records
            ->filter(function (AttendanceRecord $record) use ($selectedDate): bool {
                return $this->sessionDate($record->attendanceSession) === $selectedDate;
            })
            ->sortBy(function (AttendanceRecord $record): string {
                $session = $record->attendanceSession;
                $sortOrder = $session?->period?->sort_order ?? 0;

                return str_pad((string) $sortOrder, 4, '0', STR_PAD_LEFT).'|'.str_pad((string) ($session?->id ?? 0), 8, '0', STR_PAD_LEFT);
            })
            ->values();

        $totals = [
            'present' => $records->where('status', 'present')->count(),
            'absent' => $records->where('status', 'absent')->count(),
            'late' => $records->where('status', 'late')->count(),
            'leave' => $records->where('status', 'leave')->count(),
            'total' => $records->count(),
        ];

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'student' => [
                    'id' => $selectedStudent->id,
                    'name' => $selectedStudent->full_name,
                    'admission_no' => $selectedStudent->admission_no ?: $selectedStudent->admission_number,
                ],
                'filters' => [
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'selected_date' => $selectedDate,
                    'period_id' => $periodId,
                ],
                'totals' => $totals,
                'today_summary' => $todaySummary,
                'daily_summary' => $dailySummary,
                'period_records' => $selectedDateRecords,
            ]);
        }

        return view('portal.attendance.index', [
            'students' => $students,
            'selectedStudent' => $selectedStudent,
            'periods' => $periods,
            'records' => $selectedDateRecords,
            'todaySummary' => $todaySummary,
            'dailySummary' => $dailySummary,
            'totals' => $totals,
            'filters' => [
                'student_id' => $selectedStudent->id,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'selected_date' => $selectedDate,
                'period_id' => $periodId,
            ],
        ]);
    }

    public function show(ParentAttendanceStudentRequest $request, Student $student): View|JsonResponse
    {
        $this->authorize('viewAny', AttendanceSession::class);

        $user = $request->user();
        abort_if(! $user, 401);

        $allowedStudentIds = $this->resolveAllowedStudentIds($user);
        abort_if(empty($allowedStudentIds), 403, 'No student attendance access is configured for this parent/guardian account.');
        abort_unless(in_array((int) $student->id, $allowedStudentIds, true), 403, 'You can only view your own child attendance records.');

        $validated = $request->validated();
        $dateFrom = $validated['date_from'] ?? now()->subDays(6)->toDateString();
        $dateTo = $validated['date_to'] ?? now()->toDateString();
        $periodId = isset($validated['period_id']) ? (int) $validated['period_id'] : null;

        $student->loadMissing('schoolClass:id,name,section');

        $periods = Period::query()
            ->orderBy('sort_order')
            ->orderBy('start_time')
            ->get(['id', 'name', 'start_time', 'end_time', 'sort_order']);

        $records = $this->queryStudentAttendanceRecords((int) $student->id, $dateFrom, $dateTo, $periodId)
            ->orderByDesc('attendance_session_id')
            ->paginate(50)
            ->withQueryString();

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'student' => [
                    'id' => $student->id,
                    'name' => $student->full_name,
                    'admission_no' => $student->admission_no ?: $student->admission_number,
                ],
                'filters' => [
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'period_id' => $periodId,
                ],
                'data' => $records,
            ]);
        }

        return view('portal.attendance.student', [
            'student' => $student,
            'records' => $records,
            'periods' => $periods,
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'period_id' => $periodId,
            ],
        ]);
    }

    private function queryStudentAttendanceRecords(
        int $studentId,
        string $dateFrom,
        string $dateTo,
        ?int $periodId
    ): Builder {
        return AttendanceRecord::query()
            ->where('student_id', $studentId)
            ->whereHas('attendanceSession', function (Builder $query) use ($dateFrom, $dateTo, $periodId): void {
                $query->whereIn('status', ['submitted', 'locked'])
                    ->whereRaw('DATE(COALESCE(attendance_date, date)) >= ?', [$dateFrom])
                    ->whereRaw('DATE(COALESCE(attendance_date, date)) <= ?', [$dateTo]);

                if ($periodId) {
                    $query->where('period_id', $periodId);
                }
            })
            ->with([
                'attendanceSession' => function ($query): void {
                    $query->select([
                        'id',
                        'period_id',
                        'class_id',
                        'section_id',
                        'subject_id',
                        'teacher_id',
                        'attendance_date',
                        'date',
                        'status',
                        'submitted_at',
                    ])->with([
                        'period:id,name,start_time,end_time,sort_order',
                        'schoolClass:id,name,section',
                        'section:id,name',
                        'subject:id,name,code',
                        'teacher.user:id,name',
                    ]);
                },
            ]);
    }

    /**
     * @return int[]
     */
    private function resolveAllowedStudentIds(User $user): array
    {
        $studentIds = [];

        $user->loadMissing('portalProfile');
        $portalStudentId = (int) ($user->portalProfile?->student_id ?? 0);
        if ($portalStudentId > 0) {
            $studentIds[$portalStudentId] = true;
        }

        // Fallback: infer guardian ownership by matching user email with guardian email.
        if (! empty($user->email)) {
            $guardianIds = Guardian::query()
                ->where('email', $user->email)
                ->pluck('id');

            if ($guardianIds->isNotEmpty()) {
                $linkedStudentIds = StudentGuardian::query()
                    ->whereIn('guardian_id', $guardianIds)
                    ->pluck('student_id');

                foreach ($linkedStudentIds as $studentId) {
                    $studentId = (int) $studentId;
                    if ($studentId > 0) {
                        $studentIds[$studentId] = true;
                    }
                }
            }
        }

        return array_values(array_map('intval', array_keys($studentIds)));
    }

    private function sessionDate(?AttendanceSession $session): string
    {
        if (! $session) {
            return 'N/A';
        }

        if ($session->attendance_date) {
            return $session->attendance_date->toDateString();
        }

        if ($session->date) {
            return $session->date->toDateString();
        }

        return 'N/A';
    }
}
