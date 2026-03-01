<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\AttendanceSession;
use App\Models\AttendanceRecord;
use App\Models\Mark;
use App\Models\StudentAttendance;
use App\Models\Teacher;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherPerformanceController extends Controller
{
    public function index(Request $request): View
    {
        $from = $request->string('from')->toString() ?: now()->subDays(13)->toDateString();
        $to = $request->string('to')->toString() ?: now()->toDateString();

        $attendanceByTeacher = StudentAttendance::query()
            ->selectRaw('teacher_id, COUNT(*) as attendance_count')
            ->whereBetween('date', [$from, $to])
            ->groupBy('teacher_id')
            ->pluck('attendance_count', 'teacher_id');

        $sessionByTeacher = AttendanceSession::query()
            ->selectRaw('taken_by_teacher_id, COUNT(*) as session_count')
            ->whereBetween('date', [$from, $to])
            ->groupBy('taken_by_teacher_id')
            ->pluck('session_count', 'taken_by_teacher_id');

        $lateByTeacher = AttendanceRecord::query()
            ->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')
            ->selectRaw('attendance_sessions.taken_by_teacher_id as teacher_id, SUM(CASE WHEN attendance_records.status = "late" THEN 1 ELSE 0 END) as late_count')
            ->whereBetween('attendance_sessions.date', [$from, $to])
            ->groupBy('attendance_sessions.taken_by_teacher_id')
            ->pluck('late_count', 'teacher_id');

        $marksByTeacher = Mark::query()
            ->selectRaw('teacher_id, COUNT(*) as marks_count')
            ->whereBetween('created_at', [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay()])
            ->groupBy('teacher_id')
            ->pluck('marks_count', 'teacher_id');

        $teachers = Teacher::with('user')->where('is_active', true)->get()->map(function (Teacher $teacher) use ($attendanceByTeacher, $sessionByTeacher, $marksByTeacher, $lateByTeacher) {
            $attendance = (int) ($attendanceByTeacher[$teacher->id] ?? 0) + (int) ($sessionByTeacher[$teacher->id] ?? 0);
            $marks = (int) ($marksByTeacher[$teacher->id] ?? 0);
            $late = (int) ($lateByTeacher[$teacher->id] ?? 0);
            $score = max($attendance + ($marks * 2) - $late, 0);

            return [
                'teacher' => $teacher,
                'attendance' => $attendance,
                'marks' => $marks,
                'late' => $late,
                'score' => $score,
            ];
        })->sortByDesc('score')->values();

        return view('principal.performance.index', [
            'teachers' => $teachers,
            'from' => $from,
            'to' => $to,
            'chartLabels' => $teachers->map(static fn (array $row): string => $row['teacher']->user->name)->values(),
            'chartAttendance' => $teachers->map(static fn (array $row): int => $row['attendance'])->values(),
            'chartMarks' => $teachers->map(static fn (array $row): int => $row['marks'])->values(),
            'chartLate' => $teachers->map(static fn (array $row): int => $row['late'])->values(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $view = $this->index($request)->getData();

        return response()->json([
            'labels' => $view['chartLabels'],
            'attendance' => $view['chartAttendance'],
            'marks' => $view['chartMarks'],
            'late' => $view['chartLate'],
        ]);
    }
}
