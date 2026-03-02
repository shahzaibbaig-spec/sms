<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Teacher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    /**
     * Optional admin full attendance viewer.
     */
    public function index(Request $request): View|JsonResponse
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'status' => ['nullable', 'in:draft,submitted,locked'],
        ]);

        $dateFrom = $validated['date_from'] ?? now()->toDateString();
        $dateTo = $validated['date_to'] ?? $dateFrom;
        $classId = isset($validated['class_id']) ? (int) $validated['class_id'] : null;
        $sectionId = isset($validated['section_id']) ? (int) $validated['section_id'] : null;
        $teacherId = isset($validated['teacher_id']) ? (int) $validated['teacher_id'] : null;
        $status = $validated['status'] ?? null;

        $sessionsQuery = AttendanceSession::query()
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

        $this->applySessionFilters($sessionsQuery, $dateFrom, $dateTo, $classId, $sectionId, $teacherId, $status);

        $sessions = $sessionsQuery
            ->orderBy('attendance_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(25)
            ->withQueryString();

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'filters' => [
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'class_id' => $classId,
                    'section_id' => $sectionId,
                    'teacher_id' => $teacherId,
                    'status' => $status,
                ],
                'data' => $sessions,
            ]);
        }

        return view('admin.attendance.index', [
            'sessions' => $sessions,
            'classes' => SchoolClass::query()->orderBy('name')->orderBy('section')->get(['id', 'name', 'section']),
            'sections' => Section::query()->orderBy('name')->get(['id', 'name']),
            'teachers' => Teacher::query()->with('user:id,name')->where('is_active', true)->orderBy('name')->get(['id', 'name', 'user_id']),
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'class_id' => $classId,
                'section_id' => $sectionId,
                'teacher_id' => $teacherId,
                'status' => $status,
            ],
        ]);
    }

    private function applySessionFilters(
        $query,
        string $dateFrom,
        string $dateTo,
        ?int $classId,
        ?int $sectionId,
        ?int $teacherId,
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

        if ($status) {
            $query->where('status', $status);
        }
    }
}

