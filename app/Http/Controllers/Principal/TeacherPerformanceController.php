<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\AttendanceSession;
use App\Models\Mark;
use App\Models\ReportCard;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\TeacherReport;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class TeacherPerformanceController extends Controller
{
    public const OVERLOAD_CLASS_THRESHOLD = 6;

    private const ON_TIME_WINDOW_MINUTES = 10;

    public function index(Request $request): View
    {
        [$from, $to] = $this->resolveDateRange($request);

        $workload = $this->buildWorkloadData();
        $compliance = $this->buildAttendanceComplianceData($from, $to);
        $pendingReports = $this->buildPendingTeacherReportsData($from, $to);
        $overview = $this->buildPerformanceOverviewData($from, $to, $compliance);

        return view('principal.performance.index', [
            'from' => $from,
            'to' => $to,
            'workload' => $workload,
            'compliance' => $compliance,
            'pendingReports' => $pendingReports,
            'overview' => $overview,
        ]);
    }

    /**
     * Backward-compatible endpoint alias.
     */
    public function data(Request $request): JsonResponse
    {
        [$from, $to] = $this->resolveDateRange($request);
        $overview = $this->buildPerformanceOverviewData($from, $to, $this->buildAttendanceComplianceData($from, $to));

        return response()->json([
            ...$overview,
            // Keep old keys for compatibility with existing frontends.
            'labels' => $overview['chart']['labels'],
            'attendance' => $overview['chart']['attendance_submission_rate'],
            'marks' => $overview['chart']['class_results_average'],
            'late' => $overview['chart']['report_card_completion_rate'],
        ]);
    }

    public function workload(Request $request): JsonResponse
    {
        [$from, $to] = $this->resolveDateRange($request);

        return response()->json([
            'filters' => ['from' => $from, 'to' => $to],
            ...$this->buildWorkloadData(),
        ]);
    }

    public function compliance(Request $request): JsonResponse
    {
        [$from, $to] = $this->resolveDateRange($request);

        return response()->json([
            'filters' => ['from' => $from, 'to' => $to],
            ...$this->buildAttendanceComplianceData($from, $to),
        ]);
    }

    public function pendingReports(Request $request): JsonResponse
    {
        [$from, $to] = $this->resolveDateRange($request);

        return response()->json([
            'filters' => ['from' => $from, 'to' => $to],
            ...$this->buildPendingTeacherReportsData($from, $to),
        ]);
    }

    public function overview(Request $request): JsonResponse
    {
        [$from, $to] = $this->resolveDateRange($request);
        $compliance = $this->buildAttendanceComplianceData($from, $to);

        return response()->json([
            'filters' => ['from' => $from, 'to' => $to],
            ...$this->buildPerformanceOverviewData($from, $to, $compliance),
        ]);
    }

    /**
     * @return array{0:string,1:string}
     */
    private function resolveDateRange(Request $request): array
    {
        $from = $request->string('from')->toString() ?: now()->subDays(13)->toDateString();
        $to = $request->string('to')->toString() ?: now()->toDateString();

        try {
            $fromDate = Carbon::parse($from)->startOfDay();
            $toDate = Carbon::parse($to)->endOfDay();
        } catch (\Throwable) {
            $fromDate = now()->subDays(13)->startOfDay();
            $toDate = now()->endOfDay();
        }

        if ($fromDate->gt($toDate)) {
            [$fromDate, $toDate] = [$toDate->copy()->startOfDay(), $fromDate->copy()->endOfDay()];
        }

        return [$fromDate->toDateString(), $toDate->toDateString()];
    }

    /**
     * @return array{
     *   summary:array<string,int|float>,
     *   teachers:array<int,array<string,int|float|string|bool>>,
     *   chart:array<string,array<int,int|float|string>>
     * }
     */
    private function buildWorkloadData(): array
    {
        $teachers = $this->activeTeachersWithAssignments();

        $rows = $teachers
            ->map(function (Teacher $teacher): array {
                $assignments = $teacher->assignments ?? collect();

                $classCount = $assignments
                    ->map(function (TeacherAssignment $assignment): ?string {
                        if ((int) ($assignment->class_id ?? 0) > 0) {
                            return 'class:'.$assignment->class_id;
                        }

                        if ((int) ($assignment->academic_class_id ?? 0) > 0 && (int) ($assignment->section_id ?? 0) > 0) {
                            return 'pair:'.$assignment->academic_class_id.':'.$assignment->section_id;
                        }

                        return null;
                    })
                    ->filter()
                    ->unique()
                    ->count();

                $subjectCount = $assignments->pluck('subject_id')->filter()->unique()->count();
                $assignmentCount = $assignments->count();

                return [
                    'teacher_id' => (int) $teacher->id,
                    'teacher_name' => $teacher->user?->name ?? $teacher->name ?? ('Teacher #'.$teacher->id),
                    'class_count' => $classCount,
                    'subject_count' => $subjectCount,
                    'assignment_count' => $assignmentCount,
                    'overloaded' => $classCount > self::OVERLOAD_CLASS_THRESHOLD,
                ];
            })
            ->sortByDesc('class_count')
            ->values();

        $summary = [
            'total_teachers' => $rows->count(),
            'overloaded_teachers' => $rows->where('overloaded', true)->count(),
            'average_classes_per_teacher' => $rows->count() > 0
                ? round((float) $rows->avg('class_count'), 2)
                : 0.0,
        ];

        return [
            'summary' => $summary,
            'teachers' => $rows->all(),
            'chart' => [
                'labels' => $rows->pluck('teacher_name')->values()->all(),
                'class_counts' => $rows->pluck('class_count')->values()->all(),
                'subject_counts' => $rows->pluck('subject_count')->values()->all(),
                'assignment_counts' => $rows->pluck('assignment_count')->values()->all(),
                'overloaded_flags' => $rows->map(static fn (array $row): int => $row['overloaded'] ? 1 : 0)->values()->all(),
            ],
        ];
    }

    /**
     * @return array{
     *   module_available:bool,
     *   summary:array<string,int|float>,
     *   teachers:array<int,array<string,int|float|string>>,
     *   chart:array<string,array<int,int|float|string>>
     * }
     */
    private function buildAttendanceComplianceData(string $from, string $to): array
    {
        if (! Schema::hasTable('attendance_sessions')) {
            return [
                'module_available' => false,
                'summary' => [
                    'average_submission_rate' => 0.0,
                    'average_on_time_rate' => 0.0,
                    'missing_sessions' => 0,
                    'late_submissions' => 0,
                ],
                'teachers' => [],
                'chart' => [
                    'labels' => [],
                    'submission_rate' => [],
                    'on_time_rate' => [],
                    'missing_sessions' => [],
                    'late_submissions' => [],
                ],
            ];
        }

        $teachers = $this->activeTeachersWithAssignments();
        $metricsByTeacher = [];

        foreach ($teachers as $teacher) {
            $teacherId = (int) $teacher->id;
            $metricsByTeacher[$teacherId] = [
                'teacher_id' => $teacherId,
                'teacher_name' => $teacher->user?->name ?? $teacher->name ?? ('Teacher #'.$teacherId),
                'total_sessions' => 0,
                'submitted_sessions' => 0,
                'missing_sessions' => 0,
                'on_time_submissions' => 0,
                'late_submissions' => 0,
                'untracked_submissions' => 0,
                'submission_rate' => 0.0,
                'on_time_rate' => 0.0,
            ];
        }

        $sessions = AttendanceSession::query()
            ->with([
                'period:id,start_time,end_time',
                'teacher.user:id,name',
                'takenByTeacher.user:id,name',
            ])
            ->whereBetween(DB::raw('COALESCE(attendance_date, date)'), [$from, $to])
            ->get();

        foreach ($sessions as $session) {
            $sessionTeacher = $session->teacher ?: $session->takenByTeacher;
            $teacherId = (int) ($sessionTeacher?->id ?? $session->teacher_id ?? $session->taken_by_teacher_id ?? 0);

            if ($teacherId <= 0) {
                continue;
            }

            if (! isset($metricsByTeacher[$teacherId])) {
                $metricsByTeacher[$teacherId] = [
                    'teacher_id' => $teacherId,
                    'teacher_name' => $sessionTeacher?->user?->name ?? $sessionTeacher?->name ?? ('Teacher #'.$teacherId),
                    'total_sessions' => 0,
                    'submitted_sessions' => 0,
                    'missing_sessions' => 0,
                    'on_time_submissions' => 0,
                    'late_submissions' => 0,
                    'untracked_submissions' => 0,
                    'submission_rate' => 0.0,
                    'on_time_rate' => 0.0,
                ];
            }

            $metricsByTeacher[$teacherId]['total_sessions']++;

            $status = (string) ($session->status ?? '');
            if (! in_array($status, ['submitted', 'locked'], true)) {
                $metricsByTeacher[$teacherId]['missing_sessions']++;
                continue;
            }

            $metricsByTeacher[$teacherId]['submitted_sessions']++;

            $submittedAt = $session->submitted_at ?? $session->locked_at ?? $session->updated_at;
            $periodStart = $this->resolveSessionPeriodStart($session);

            if (! $submittedAt || ! $periodStart) {
                $metricsByTeacher[$teacherId]['untracked_submissions']++;
                continue;
            }

            $onTimeCutoff = $periodStart->copy()->addMinutes(self::ON_TIME_WINDOW_MINUTES);
            if ($submittedAt->lte($onTimeCutoff)) {
                $metricsByTeacher[$teacherId]['on_time_submissions']++;
            } else {
                $metricsByTeacher[$teacherId]['late_submissions']++;
            }
        }

        $rows = collect(array_values($metricsByTeacher))
            ->map(function (array $row): array {
                $totalSessions = (int) $row['total_sessions'];
                $submitted = (int) $row['submitted_sessions'];
                $onTime = (int) $row['on_time_submissions'];
                $late = (int) $row['late_submissions'];
                $tracked = $onTime + $late;

                $row['submission_rate'] = $totalSessions > 0
                    ? round(($submitted / $totalSessions) * 100, 2)
                    : 0.0;
                $row['on_time_rate'] = $tracked > 0
                    ? round(($onTime / $tracked) * 100, 2)
                    : 0.0;

                return $row;
            })
            ->sortBy('teacher_name')
            ->values();

        $summary = [
            'average_submission_rate' => $rows->count() > 0 ? round((float) $rows->avg('submission_rate'), 2) : 0.0,
            'average_on_time_rate' => $rows->count() > 0 ? round((float) $rows->avg('on_time_rate'), 2) : 0.0,
            'missing_sessions' => (int) $rows->sum('missing_sessions'),
            'late_submissions' => (int) $rows->sum('late_submissions'),
        ];

        return [
            'module_available' => true,
            'summary' => $summary,
            'teachers' => $rows->all(),
            'chart' => [
                'labels' => $rows->pluck('teacher_name')->values()->all(),
                'submission_rate' => $rows->pluck('submission_rate')->values()->all(),
                'on_time_rate' => $rows->pluck('on_time_rate')->values()->all(),
                'missing_sessions' => $rows->pluck('missing_sessions')->values()->all(),
                'late_submissions' => $rows->pluck('late_submissions')->values()->all(),
            ],
        ];
    }

    /**
     * @return array{
     *   summary:array<string,int>,
     *   chart:array{labels:array<int,string>,counts:array<int,int>}
     * }
     */
    private function buildPendingTeacherReportsData(string $from, string $to): array
    {
        if (! Schema::hasTable('teacher_reports')) {
            return [
                'summary' => [
                    'pending_count' => 0,
                    'discipline_pending' => 0,
                    'progress_pending' => 0,
                    'general_pending' => 0,
                ],
                'chart' => [
                    'labels' => ['Discipline', 'Progress', 'General'],
                    'counts' => [0, 0, 0],
                ],
            ];
        }

        $baseQuery = TeacherReport::query()
            ->whereBetween('created_at', [
                Carbon::parse($from)->startOfDay(),
                Carbon::parse($to)->endOfDay(),
            ]);

        if (Schema::hasColumn('teacher_reports', 'workflow_status')) {
            $baseQuery->where('workflow_status', 'submitted');
        } else {
            $baseQuery->where('status', 'submitted');
        }

        $byType = (clone $baseQuery)
            ->selectRaw('report_type, COUNT(*) as total')
            ->groupBy('report_type')
            ->pluck('total', 'report_type');

        $summary = [
            'pending_count' => (int) (clone $baseQuery)->count(),
            'discipline_pending' => (int) ($byType['discipline'] ?? 0),
            'progress_pending' => (int) ($byType['progress'] ?? 0),
            'general_pending' => (int) ($byType['general'] ?? 0),
        ];

        return [
            'summary' => $summary,
            'chart' => [
                'labels' => ['Discipline', 'Progress', 'General'],
                'counts' => [
                    $summary['discipline_pending'],
                    $summary['progress_pending'],
                    $summary['general_pending'],
                ],
            ],
        ];
    }

    /**
     * @param  array{
     *   module_available:bool,
     *   summary:array<string,int|float>,
     *   teachers:array<int,array<string,int|float|string>>,
     *   chart:array<string,array<int,int|float|string>>
     * }  $compliance
     * @return array{
     *   summary:array<string,int|float>,
     *   teachers:array<int,array<string,int|float|string>>,
     *   chart:array<string,array<int,int|float|string>>
     * }
     */
    private function buildPerformanceOverviewData(string $from, string $to, array $compliance): array
    {
        $teachers = $this->activeTeachersWithAssignments();

        $attendanceRateByTeacher = collect($compliance['teachers'] ?? [])
            ->mapWithKeys(static fn (array $row): array => [(int) $row['teacher_id'] => (float) $row['submission_rate']]);

        $classResultAverageByTeacher = Mark::query()
            ->whereNotNull('teacher_id')
            ->whereBetween('created_at', [
                Carbon::parse($from)->startOfDay(),
                Carbon::parse($to)->endOfDay(),
            ])
            ->selectRaw('teacher_id, AVG(CASE WHEN COALESCE(total_marks, 0) > 0 THEN (COALESCE(obtained_marks, marks_obtained, 0) * 100.0) / total_marks ELSE NULL END) as avg_result')
            ->groupBy('teacher_id')
            ->pluck('avg_result', 'teacher_id');

        $studentCountsByClass = Student::query()
            ->whereNotNull('current_class_id')
            ->selectRaw('current_class_id as class_id, COUNT(*) as total_students')
            ->groupBy('current_class_id')
            ->pluck('total_students', 'class_id');

        $reportCardCompletionsByUserClass = collect();
        if (Schema::hasTable('report_cards')) {
            $reportCardCompletionsByUserClass = ReportCard::query()
                ->whereIn('status', ['reviewed', 'approved', 'published'])
                ->whereNotNull('generated_by')
                ->whereNotNull('class_id')
                ->whereBetween('created_at', [
                    Carbon::parse($from)->startOfDay(),
                    Carbon::parse($to)->endOfDay(),
                ])
                ->selectRaw('generated_by, class_id, COUNT(DISTINCT student_id) as completed_students')
                ->groupBy('generated_by', 'class_id')
                ->get()
                ->mapWithKeys(static function ($row): array {
                    return [((int) $row->generated_by).':'.((int) $row->class_id) => (int) $row->completed_students];
                });
        }

        $classIdsByTeacher = $this->resolveClassIdsByTeacher($teachers);

        $rows = $teachers->map(function (Teacher $teacher) use (
            $attendanceRateByTeacher,
            $classResultAverageByTeacher,
            $studentCountsByClass,
            $reportCardCompletionsByUserClass,
            $classIdsByTeacher
        ): array {
            $teacherId = (int) $teacher->id;
            $teacherName = $teacher->user?->name ?? $teacher->name ?? ('Teacher #'.$teacherId);
            $userId = (int) ($teacher->user_id ?? 0);
            $classIds = $classIdsByTeacher[$teacherId] ?? [];

            $totalStudents = collect($classIds)
                ->sum(static fn (int $classId): int => (int) ($studentCountsByClass[$classId] ?? 0));

            $completedStudents = collect($classIds)
                ->sum(static fn (int $classId): int => (int) ($reportCardCompletionsByUserClass[$userId.':'.$classId] ?? 0));

            $reportCardCompletionRate = $totalStudents > 0
                ? round(($completedStudents / $totalStudents) * 100, 2)
                : 0.0;

            $attendanceSubmissionRate = round((float) ($attendanceRateByTeacher[$teacherId] ?? 0.0), 2);
            $classResultsAverage = round((float) ($classResultAverageByTeacher[$teacherId] ?? 0.0), 2);

            $performanceScore = round(
                ($attendanceSubmissionRate * 0.40)
                + ($reportCardCompletionRate * 0.30)
                + ($classResultsAverage * 0.30),
                2
            );

            return [
                'teacher_id' => $teacherId,
                'teacher_name' => $teacherName,
                'attendance_submission_rate' => $attendanceSubmissionRate,
                'report_card_completion_rate' => $reportCardCompletionRate,
                'class_results_average' => $classResultsAverage,
                'performance_score' => $performanceScore,
            ];
        })->sortByDesc('performance_score')->values();

        $summary = [
            'average_performance_score' => $rows->count() > 0 ? round((float) $rows->avg('performance_score'), 2) : 0.0,
            'average_attendance_submission_rate' => $rows->count() > 0 ? round((float) $rows->avg('attendance_submission_rate'), 2) : 0.0,
            'average_report_card_completion_rate' => $rows->count() > 0 ? round((float) $rows->avg('report_card_completion_rate'), 2) : 0.0,
            'average_class_results' => $rows->count() > 0 ? round((float) $rows->avg('class_results_average'), 2) : 0.0,
        ];

        return [
            'summary' => $summary,
            'teachers' => $rows->all(),
            'chart' => [
                'labels' => $rows->pluck('teacher_name')->values()->all(),
                'attendance_submission_rate' => $rows->pluck('attendance_submission_rate')->values()->all(),
                'report_card_completion_rate' => $rows->pluck('report_card_completion_rate')->values()->all(),
                'class_results_average' => $rows->pluck('class_results_average')->values()->all(),
                'performance_score' => $rows->pluck('performance_score')->values()->all(),
            ],
        ];
    }

    /**
     * @param  Collection<int, Teacher>  $teachers
     * @return array<int,array<int,int>>
     */
    private function resolveClassIdsByTeacher(Collection $teachers): array
    {
        $assignments = $teachers
            ->flatMap(static fn (Teacher $teacher): Collection => $teacher->assignments ?? collect())
            ->filter(static fn (TeacherAssignment $assignment): bool => (int) ($assignment->teacher_id ?? 0) > 0)
            ->values();

        $academicClassIds = $assignments->pluck('academic_class_id')->filter()->unique()->values();
        $sectionIds = $assignments->pluck('section_id')->filter()->unique()->values();

        $pairMap = [];
        if ($academicClassIds->isNotEmpty() && $sectionIds->isNotEmpty()) {
            $pairMap = SchoolClass::query()
                ->whereIn('academic_class_id', $academicClassIds->all())
                ->whereIn('section_id', $sectionIds->all())
                ->get(['id', 'academic_class_id', 'section_id'])
                ->mapWithKeys(static function (SchoolClass $class): array {
                    return [((int) $class->academic_class_id).':'.((int) $class->section_id) => (int) $class->id];
                })
                ->all();
        }

        $classIdsByTeacher = [];
        foreach ($assignments as $assignment) {
            $teacherId = (int) $assignment->teacher_id;
            if (! isset($classIdsByTeacher[$teacherId])) {
                $classIdsByTeacher[$teacherId] = [];
            }

            $classId = (int) ($assignment->class_id ?? 0);
            if ($classId <= 0) {
                $classId = (int) ($pairMap[((int) ($assignment->academic_class_id ?? 0)).':'.((int) ($assignment->section_id ?? 0))] ?? 0);
            }

            if ($classId > 0) {
                $classIdsByTeacher[$teacherId][$classId] = $classId;
            }
        }

        foreach ($classIdsByTeacher as $teacherId => $classIds) {
            $classIdsByTeacher[$teacherId] = array_values(array_map('intval', $classIds));
        }

        return $classIdsByTeacher;
    }

    /**
     * @return Collection<int, Teacher>
     */
    private function activeTeachersWithAssignments(): Collection
    {
        $query = Teacher::query()
            ->with([
                'user:id,name',
                'assignments:id,teacher_id,class_id,academic_class_id,section_id,subject_id',
            ])
            ->orderBy('name');

        if (Schema::hasColumn('teachers', 'is_active')) {
            $query->where('is_active', true);
        } elseif (Schema::hasColumn('teachers', 'status')) {
            $query->where('status', 'active');
        }

        return $query->get(['id', 'name', 'user_id']);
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
}
