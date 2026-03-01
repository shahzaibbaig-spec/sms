<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\SchoolClass;
use App\Models\StudentAttendance;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $date = $request->string('date')->toString() ?: now()->toDateString();
        $classId = $request->integer('class_id');

        $query = StudentAttendance::with(['student', 'teacher.user', 'schoolClass'])
            ->whereDate('date', $date);

        if ($classId > 0) {
            $query->where('school_class_id', $classId);
        }

        $daily = AttendanceRecord::query()
            ->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')
            ->whereDate('attendance_sessions.date', now()->toDateString())
            ->count();

        $weekly = AttendanceRecord::query()
            ->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')
            ->whereBetween('attendance_sessions.date', [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()])
            ->count();

        $monthly = AttendanceRecord::query()
            ->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')
            ->whereMonth('attendance_sessions.date', now()->month)
            ->whereYear('attendance_sessions.date', now()->year)
            ->count();

        $statusBreakdown = AttendanceRecord::query()
            ->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')
            ->selectRaw('attendance_records.status, COUNT(*) as aggregate')
            ->whereBetween('attendance_sessions.date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->groupBy('attendance_records.status')
            ->pluck('aggregate', 'attendance_records.status');

        return view('principal.attendance.index', [
            'records' => $query->orderBy('school_class_id')->orderBy('student_id')->paginate(30)->withQueryString(),
            'classes' => SchoolClass::orderBy('name')->orderBy('section')->get(),
            'selectedDate' => $date,
            'selectedClassId' => $classId > 0 ? $classId : null,
            'analytics' => [
                'daily' => $daily,
                'weekly' => $weekly,
                'monthly' => $monthly,
                'present' => (int) ($statusBreakdown['present'] ?? 0),
                'absent' => (int) ($statusBreakdown['absent'] ?? 0),
                'late' => (int) ($statusBreakdown['late'] ?? 0),
                'leave' => (int) ($statusBreakdown['leave'] ?? 0),
            ],
        ]);
    }
}
