<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\FeeInvoice;
use App\Models\Mark;
use App\Models\Payroll;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login');
        }

        $role = $user->getRoleNames()->first()
            ?? ($user->role instanceof UserRole ? $user->role->value : (string) $user->role);

        if (! in_array($role, UserRole::values(), true)) {
            abort(403);
        }

        if ($role === UserRole::Parent->value) {
            return redirect()->route('portal.dashboard');
        }

        return view('dashboard', [
            'role' => $role,
            'summary' => [
                'students' => Student::count(),
                'teachers' => Teacher::count(),
                'classes' => SchoolClass::count(),
                'attendanceToday' => StudentAttendance::whereDate('date', now()->toDateString())->count(),
                'marksRecorded' => Mark::count(),
                'overdueFees' => FeeInvoice::where('payment_status', 'overdue')->count(),
                'pendingPayrolls' => Payroll::where('status', 'generated')->count(),
            ],
        ]);
    }
}
