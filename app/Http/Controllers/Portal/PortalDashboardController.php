<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\FeeInvoice;
use App\Models\Mark;
use App\Models\StudentAttendance;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $portalProfile = $user?->portalProfile()->with('student.schoolClass')->first();

        abort_if(! $portalProfile, 403, 'Portal profile is not configured for this account.');

        $student = $portalProfile->student;

        FeeInvoice::query()
            ->where('student_id', $student->id)
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->whereDate('due_date', '<', now()->toDateString())
            ->update([
                'status' => 'overdue',
                'payment_status' => 'overdue',
            ]);

        $attendanceSummary = StudentAttendance::query()
            ->where('student_id', $student->id)
            ->whereDate('date', '>=', now()->subDays(30)->toDateString())
            ->selectRaw("SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count")
            ->selectRaw("SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count")
            ->selectRaw("SUM(CASE WHEN status = 'leave' THEN 1 ELSE 0 END) as leave_count")
            ->first();

        $marks = Mark::with(['subject', 'teacher.user'])
            ->where('student_id', $student->id)
            ->latest()
            ->take(15)
            ->get();

        $invoices = FeeInvoice::where('student_id', $student->id)
            ->orderByDesc('invoice_month')
            ->get();

        $overdueInvoices = $invoices->filter(static fn (FeeInvoice $invoice): bool => $invoice->payment_status === 'overdue');

        return view('portal.dashboard', [
            'portalProfile' => $portalProfile,
            'student' => $student,
            'attendanceSummary' => $attendanceSummary,
            'marks' => $marks,
            'invoices' => $invoices,
            'overdueInvoices' => $overdueInvoices,
        ]);
    }
}
