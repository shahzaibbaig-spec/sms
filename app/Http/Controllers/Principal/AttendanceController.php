<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\PrincipalAttendanceFilterRequest;
use App\Http\Requests\Attendance\PrincipalAttendanceReportRequest;
use App\Models\AttendanceAuditLog;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\Period;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Teacher;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    /**
     * GET /principal/attendance
     * Filtered attendance session listing.
     */
    public function index(PrincipalAttendanceFilterRequest $request): View|JsonResponse
    {
        $this->authorize('viewAny', AttendanceSession::class);

        $validated = $request->validated();
        $attendanceMode = $this->resolveAttendanceMode();

        $dateFrom = $validated['date_from'] ?? now()->toDateString();
        $dateTo = $validated['date_to'] ?? $dateFrom;
        $classId = isset($validated['class_id']) ? (int) $validated['class_id'] : null;
        $sectionId = isset($validated['section_id']) ? (int) $validated['section_id'] : null;
        $teacherId = isset($validated['teacher_id']) ? (int) $validated['teacher_id'] : null;
        $periodId = isset($validated['period_id']) ? (int) $validated['period_id'] : null;
        $status = $validated['status'] ?? null;

        $sessionQuery = AttendanceSession::query()
            ->with([
                'period:id,name,start_time,end_time,sort_order',
                'schoolClass:id,name,section',
                'section:id,name',
                'subject:id,name,code',
                'teacher.user:id,name',
                'attendanceRecords:id,attendance_session_id,student_id,status',
            ])
            ->withCount([
                'attendanceRecords as records_count',
                'attendanceRecords as present_count' => fn ($query) => $query->where('status', 'present'),
                'attendanceRecords as absent_count' => fn ($query) => $query->where('status', 'absent'),
                'attendanceRecords as late_count' => fn ($query) => $query->where('status', 'late'),
                'attendanceRecords as leave_count' => fn ($query) => $query->where('status', 'leave'),
            ]);

        $this->applySessionFilters($sessionQuery, $dateFrom, $dateTo, $classId, $sectionId, $teacherId, $periodId, $status);

        $sessions = $sessionQuery
            ->orderBy('attendance_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(20)
            ->withQueryString();

        $summarySessionQuery = AttendanceSession::query();
        $this->applySessionFilters($summarySessionQuery, $dateFrom, $dateTo, $classId, $sectionId, $teacherId, $periodId, null);

        $recordsSummaryQuery = AttendanceRecord::query()
            ->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')
            ->select('attendance_records.*');

        $this->applyRecordSessionFilters($recordsSummaryQuery, $dateFrom, $dateTo, $classId, $sectionId, $teacherId, $periodId, null);

        $summary = [
            'total_sessions' => (clone $summarySessionQuery)->count(),
            'draft_sessions' => (clone $summarySessionQuery)->where('status', 'draft')->count(),
            'submitted_sessions' => (clone $summarySessionQuery)->where('status', 'submitted')->count(),
            'locked_sessions' => (clone $summarySessionQuery)->where('status', 'locked')->count(),
            'total_records' => (clone $recordsSummaryQuery)->count(),
        ];

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'filters' => [
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'class_id' => $classId,
                    'section_id' => $sectionId,
                    'teacher_id' => $teacherId,
                    'period_id' => $periodId,
                    'status' => $status,
                ],
                'attendance_mode' => $attendanceMode,
                'summary' => $summary,
                'data' => $sessions,
            ]);
        }

        return view('principal.attendance.index', [
            'attendanceMode' => $attendanceMode,
            'sessions' => $sessions,
            'summary' => $summary,
            'classes' => SchoolClass::query()->orderBy('name')->orderBy('section')->get(['id', 'name', 'section']),
            'sections' => Section::query()->orderBy('name')->get(['id', 'name']),
            'teachers' => Teacher::query()->with('user:id,name')->where('is_active', true)->orderBy('name')->get(['id', 'name', 'user_id']),
            'periods' => Period::query()->orderBy('sort_order')->orderBy('start_time')->get(['id', 'name', 'start_time', 'end_time']),
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'class_id' => $classId,
                'section_id' => $sectionId,
                'teacher_id' => $teacherId,
                'period_id' => $periodId,
                'status' => $status,
            ],
        ]);
    }

    /**
     * PATCH /principal/attendance/mode
     * Toggle school attendance mode between morning-only and period-wise.
     */
    public function updateMode(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'attendance_mode' => ['required', 'in:morning,period_wise'],
        ]);

        $settings = Cache::get('admin.settings', []);
        if (! is_array($settings)) {
            $settings = [];
        }

        $settings['attendance_mode'] = $validated['attendance_mode'];
        $settings['updated_by'] = $request->user()?->only(['id', 'name']);
        $settings['updated_at'] = now()->toDateTimeString();

        Cache::forever('admin.settings', $settings);

        $message = $validated['attendance_mode'] === 'period_wise'
            ? 'Attendance mode switched to period-wise.'
            : 'Attendance mode switched to morning-only.';

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message' => $message,
                'attendance_mode' => $settings['attendance_mode'],
            ]);
        }

        return back()->with('status', $message);
    }

    /**
     * GET /principal/attendance/reports
     * Summary chart endpoint.
     */
    public function reports(PrincipalAttendanceReportRequest $request): JsonResponse
    {
        $this->authorize('reports', AttendanceSession::class);

        $validated = $request->validated();

        $dateFrom = $validated['date_from'] ?? now()->startOfMonth()->toDateString();
        $dateTo = $validated['date_to'] ?? now()->toDateString();
        $classId = isset($validated['class_id']) ? (int) $validated['class_id'] : null;
        $sectionId = isset($validated['section_id']) ? (int) $validated['section_id'] : null;
        $teacherId = isset($validated['teacher_id']) ? (int) $validated['teacher_id'] : null;
        $periodId = isset($validated['period_id']) ? (int) $validated['period_id'] : null;

        $recordQuery = AttendanceRecord::query()
            ->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')
            ->select('attendance_records.*');

        $this->applyRecordSessionFilters($recordQuery, $dateFrom, $dateTo, $classId, $sectionId, $teacherId, $periodId, null);

        $statusBreakdown = (clone $recordQuery)
            ->selectRaw('attendance_records.status as status, COUNT(*) as total')
            ->groupBy('attendance_records.status')
            ->pluck('total', 'status');

        $dailyTrend = (clone $recordQuery)
            ->selectRaw('COALESCE(attendance_sessions.attendance_date, attendance_sessions.date) as attendance_day')
            ->selectRaw('attendance_records.status as status')
            ->selectRaw('COUNT(*) as total')
            ->groupByRaw('COALESCE(attendance_sessions.attendance_date, attendance_sessions.date), attendance_records.status')
            ->orderByRaw('COALESCE(attendance_sessions.attendance_date, attendance_sessions.date)')
            ->get()
            ->map(fn ($row): array => [
                'day' => $row->attendance_day,
                'status' => $row->status,
                'total' => (int) $row->total,
            ])
            ->values();

        $sessionQuery = AttendanceSession::query();
        $this->applySessionFilters($sessionQuery, $dateFrom, $dateTo, $classId, $sectionId, $teacherId, $periodId, null);

        $sessionStatusBreakdown = (clone $sessionQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'class_id' => $classId,
                'section_id' => $sectionId,
                'teacher_id' => $teacherId,
                'period_id' => $periodId,
            ],
            'summary' => [
                'attendance_records' => [
                    'present' => (int) ($statusBreakdown['present'] ?? 0),
                    'absent' => (int) ($statusBreakdown['absent'] ?? 0),
                    'late' => (int) ($statusBreakdown['late'] ?? 0),
                    'leave' => (int) ($statusBreakdown['leave'] ?? 0),
                ],
                'sessions' => [
                    'draft' => (int) ($sessionStatusBreakdown['draft'] ?? 0),
                    'submitted' => (int) ($sessionStatusBreakdown['submitted'] ?? 0),
                    'locked' => (int) ($sessionStatusBreakdown['locked'] ?? 0),
                ],
            ],
            'daily_trend' => $dailyTrend,
        ]);
    }

    /**
     * GET /principal/attendance/reports/compliance
     * Teacher attendance compliance metrics for dashboard widgets/charts.
     */
    public function compliance(PrincipalAttendanceReportRequest $request): JsonResponse
    {
        $this->authorize('reports', AttendanceSession::class);

        $validated = $request->validated();

        $dateFrom = $validated['date_from'] ?? now()->startOfMonth()->toDateString();
        $dateTo = $validated['date_to'] ?? now()->toDateString();
        $classId = isset($validated['class_id']) ? (int) $validated['class_id'] : null;
        $sectionId = isset($validated['section_id']) ? (int) $validated['section_id'] : null;
        $teacherId = isset($validated['teacher_id']) ? (int) $validated['teacher_id'] : null;
        $periodId = isset($validated['period_id']) ? (int) $validated['period_id'] : null;
        $onTimeWindowMinutes = (int) ($validated['on_time_window'] ?? 10);

        $sessionQuery = AttendanceSession::query()
            ->select([
                'id',
                'attendance_date',
                'date',
                'period_id',
                'class_id',
                'section_id',
                'teacher_id',
                'taken_by_teacher_id',
                'status',
                'submitted_at',
                'locked_at',
                'updated_at',
            ])
            ->with([
                'period:id,name,start_time,end_time,sort_order',
                'teacher.user:id,name',
                'takenByTeacher.user:id,name',
            ]);

        $this->applySessionFilters($sessionQuery, $dateFrom, $dateTo, $classId, $sectionId, $teacherId, $periodId, null);

        $sessions = $sessionQuery->get();

        /** @var array<int, array<string, int|float|string|null>> $teacherMetricsMap */
        $teacherMetricsMap = [];

        foreach ($sessions as $session) {
            $sessionTeacher = $session->teacher ?: $session->takenByTeacher;
            $resolvedTeacherId = (int) ($sessionTeacher?->id ?? $session->teacher_id ?? $session->taken_by_teacher_id ?? 0);

            if ($resolvedTeacherId <= 0) {
                continue;
            }

            if (! isset($teacherMetricsMap[$resolvedTeacherId])) {
                $teacherMetricsMap[$resolvedTeacherId] = [
                    'teacher_id' => $resolvedTeacherId,
                    'teacher_name' => $sessionTeacher?->user?->name ?? $sessionTeacher?->name ?? ('Teacher #'.$resolvedTeacherId),
                    'on_time_submissions' => 0,
                    'late_submissions' => 0,
                    'missing_sessions' => 0,
                    'submitted_sessions' => 0,
                    'on_time_percentage' => 0.0,
                ];
            }

            $status = (string) ($session->status ?? '');
            if ($status === 'draft' || $status === '') {
                $teacherMetricsMap[$resolvedTeacherId]['missing_sessions']++;
                continue;
            }

            if (! in_array($status, ['submitted', 'locked'], true)) {
                continue;
            }

            $teacherMetricsMap[$resolvedTeacherId]['submitted_sessions']++;

            $submittedAt = $session->submitted_at ?? $session->locked_at ?? $session->updated_at;
            $periodStart = $this->resolveSessionPeriodStart($session);

            if (! $submittedAt || ! $periodStart) {
                $teacherMetricsMap[$resolvedTeacherId]['late_submissions']++;
                continue;
            }

            $onTimeCutoff = $periodStart->copy()->addMinutes($onTimeWindowMinutes);

            if ($submittedAt->lte($onTimeCutoff)) {
                $teacherMetricsMap[$resolvedTeacherId]['on_time_submissions']++;
            } else {
                $teacherMetricsMap[$resolvedTeacherId]['late_submissions']++;
            }
        }

        $teacherMetrics = collect(array_values($teacherMetricsMap))
            ->map(function (array $row): array {
                $submittedSessions = (int) $row['submitted_sessions'];
                $onTimeSubmissions = (int) $row['on_time_submissions'];

                $row['on_time_percentage'] = $submittedSessions > 0
                    ? round(($onTimeSubmissions / $submittedSessions) * 100, 2)
                    : 0.0;

                return $row;
            })
            ->sortBy('teacher_name')
            ->values();

        $summary = [
            'teachers' => $teacherMetrics->count(),
            'on_time_submissions' => (int) $teacherMetrics->sum('on_time_submissions'),
            'late_submissions' => (int) $teacherMetrics->sum('late_submissions'),
            'missing_sessions' => (int) $teacherMetrics->sum('missing_sessions'),
            'average_on_time_percentage' => $teacherMetrics->count() > 0
                ? round((float) $teacherMetrics->avg('on_time_percentage'), 2)
                : 0.0,
        ];

        return response()->json([
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'class_id' => $classId,
                'section_id' => $sectionId,
                'teacher_id' => $teacherId,
                'period_id' => $periodId,
                'on_time_window' => $onTimeWindowMinutes,
            ],
            'summary' => $summary,
            'teachers' => $teacherMetrics,
            'chart' => [
                'labels' => $teacherMetrics->pluck('teacher_name')->values(),
                'on_time_percentage' => $teacherMetrics->pluck('on_time_percentage')->values(),
                'missing_sessions' => $teacherMetrics->pluck('missing_sessions')->values(),
                'late_submissions' => $teacherMetrics->pluck('late_submissions')->values(),
            ],
        ]);
    }

    /**
     * POST /principal/attendance/{session}/lock
     */
    public function lock(Request $request, AttendanceSession $session): JsonResponse|RedirectResponse
    {
        $this->authorize('lock', $session);

        if ((string) $session->status === 'locked') {
            $message = ['message' => 'Session is already locked.'];
            return $request->expectsJson() || $request->wantsJson()
                ? response()->json($message, 422)
                : back()->withErrors($message);
        }

        DB::transaction(function () use ($request, $session): void {
            $oldValues = $session->only(['status', 'locked_at', 'locked_by', 'is_locked']);

            $session->status = 'locked';
            $session->locked_at = now();
            $session->locked_by = $request->user()->id;
            $session->is_locked = true;
            $session->save();

            AttendanceAuditLog::query()->create([
                'attendance_record_id' => null,
                'attendance_session_id' => $session->id,
                'action' => 'session_locked',
                'old_values' => $oldValues,
                'new_values' => $session->only(['status', 'locked_at', 'locked_by', 'is_locked']),
                'performed_by' => $request->user()->id,
                'reason' => null,
            ]);
        });

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Attendance session locked successfully.',
                'session' => $session->fresh(),
            ]);
        }

        return back()->with('status', 'Attendance session locked successfully.');
    }

    private function applySessionFilters(
        $query,
        string $dateFrom,
        string $dateTo,
        ?int $classId,
        ?int $sectionId,
        ?int $teacherId,
        ?int $periodId,
        ?string $status
    ): void {
        $query->whereBetween(DB::raw('COALESCE(attendance_date, date)'), [$dateFrom, $dateTo]);

        if ($classId) {
            $query->where('class_id', $classId);
        }

        if ($sectionId) {
            $query->where('section_id', $sectionId);
        }

        if ($teacherId) {
            $query->where(function ($teacherQuery) use ($teacherId): void {
                $teacherQuery->where('teacher_id', $teacherId)
                    ->orWhere('taken_by_teacher_id', $teacherId);
            });
        }

        if ($periodId) {
            $query->where('period_id', $periodId);
        }

        if ($status) {
            $query->where('status', $status);
        }
    }

    private function applyRecordSessionFilters(
        $query,
        string $dateFrom,
        string $dateTo,
        ?int $classId,
        ?int $sectionId,
        ?int $teacherId,
        ?int $periodId,
        ?string $sessionStatus
    ): void {
        $query->whereBetween(DB::raw('COALESCE(attendance_sessions.attendance_date, attendance_sessions.date)'), [$dateFrom, $dateTo]);

        if ($classId) {
            $query->where('attendance_sessions.class_id', $classId);
        }

        if ($sectionId) {
            $query->where('attendance_sessions.section_id', $sectionId);
        }

        if ($teacherId) {
            $query->where(function ($teacherQuery) use ($teacherId): void {
                $teacherQuery->where('attendance_sessions.teacher_id', $teacherId)
                    ->orWhere('attendance_sessions.taken_by_teacher_id', $teacherId);
            });
        }

        if ($periodId) {
            $query->where('attendance_sessions.period_id', $periodId);
        }

        if ($sessionStatus) {
            $query->where('attendance_sessions.status', $sessionStatus);
        }
    }

    private function resolveSessionPeriodStart(AttendanceSession $session): ?Carbon
    {
        $sessionDate = $session->attendance_date?->toDateString()
            ?? $session->date?->toDateString();

        $periodStartTime = (string) ($session->period?->start_time ?? '');

        if ($sessionDate === null || $periodStartTime === '') {
            return null;
        }

        try {
            return Carbon::parse($sessionDate.' '.$periodStartTime, config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }
    }

    private function resolveAttendanceMode(): string
    {
        $stored = Cache::get('admin.settings', []);
        $mode = is_array($stored) ? ($stored['attendance_mode'] ?? 'morning') : 'morning';

        return in_array($mode, ['morning', 'period_wise'], true) ? $mode : 'morning';
    }
}
