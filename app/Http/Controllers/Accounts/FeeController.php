<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Controllers\Controller;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\Student;
use App\Support\OverdueFeeProcessor;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeeController extends Controller
{
    public function index(OverdueFeeProcessor $overdueFeeProcessor): View
    {
        $overdueFeeProcessor->process();

        $invoices = FeeInvoice::with(['student.schoolClass', 'payments'])
            ->orderByDesc('invoice_month')
            ->paginate(25);

        $overdueReminders = FeeInvoice::with('student')
            ->where('payment_status', 'overdue')
            ->orderBy('due_date')
            ->take(10)
            ->get();

        $stats = [
            'overdue_students' => FeeInvoice::query()
                ->where('payment_status', 'overdue')
                ->distinct('student_id')
                ->count('student_id'),
            'due_today' => FeeInvoice::query()
                ->whereDate('due_date', now()->toDateString())
                ->whereIn('payment_status', ['unpaid', 'partial', 'overdue'])
                ->count(),
            'paid_this_month' => FeeInvoice::query()
                ->where('payment_status', 'paid')
                ->whereMonth('paid_at', now()->month)
                ->whereYear('paid_at', now()->year)
                ->count(),
        ];

        return view('accounts.fees.index', [
            'students' => Student::with('schoolClass')->where('is_active', true)->orderBy('first_name')->get(),
            'invoices' => $invoices,
            'overdueReminders' => $overdueReminders,
            'recentNotifications' => request()->user()?->notifications()->latest()->take(10)->get() ?? collect(),
            'stats' => $stats,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'invoice_month' => ['required', 'date_format:Y-m'],
            'due_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $invoiceMonth = Carbon::createFromFormat('Y-m', $validated['invoice_month'])->startOfMonth();

        $invoice = FeeInvoice::query()
            ->where('student_id', $validated['student_id'])
            ->whereDate('invoice_month', $invoiceMonth->toDateString())
            ->first();

        if (! $invoice) {
            $invoice = new FeeInvoice([
                'student_id' => $validated['student_id'],
                'invoice_month' => $invoiceMonth->toDateString(),
            ]);
        }

        $invoice->fill([
            'month' => (int) $invoiceMonth->format('m'),
            'year' => (int) $invoiceMonth->format('Y'),
            'due_date' => $validated['due_date'],
            'amount' => $validated['amount'],
            'notes' => $validated['notes'] ?? null,
        ]);

        $paidAmount = $invoice->exists ? (float) $invoice->payments()->sum('paid_amount') : 0.0;
        $paymentStatus = $this->resolvePaymentStatus(
            $paidAmount,
            (float) $validated['amount'],
            Carbon::parse($validated['due_date'])->startOfDay()
        );

        $invoice->fill([
            'amount_paid' => $paidAmount,
            'payment_status' => $paymentStatus,
            'status' => $this->resolveLegacyStatus($paymentStatus),
            'paid_at' => $paymentStatus === 'paid' ? now() : null,
        ]);

        $invoice->save();

        return back()->with('status', 'Fee invoice saved successfully.');
    }

    public function update(Request $request, FeeInvoice $feeInvoice): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:unpaid,paid,overdue,partial'],
        ]);

        $paidAmount = (float) $feeInvoice->payments()->sum('paid_amount');
        if ($validated['status'] === 'paid') {
            $paidAmount = max($paidAmount, (float) $feeInvoice->amount);
        }
        if ($validated['status'] === 'unpaid') {
            $paidAmount = 0.0;
        }

        $feeInvoice->update([
            'amount_paid' => $paidAmount,
            'payment_status' => $validated['status'],
            'status' => $this->resolveLegacyStatus($validated['status']),
            'paid_at' => $validated['status'] === 'paid' ? now() : null,
        ]);

        return back()->with('status', 'Fee status updated successfully.');
    }

    public function recordPayment(Request $request, FeeInvoice $feeInvoice): RedirectResponse
    {
        $validated = $request->validate([
            'paid_amount' => ['required', 'numeric', 'gt:0'],
            'paid_on' => ['required', 'date'],
            'method' => ['required', 'string', 'max:50'],
            'ref_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        FeePayment::create([
            'fee_invoice_id' => $feeInvoice->id,
            'paid_amount' => $validated['paid_amount'],
            'paid_on' => $validated['paid_on'],
            'method' => $validated['method'],
            'ref_no' => $validated['ref_no'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        $freshPaid = (float) $feeInvoice->payments()->sum('paid_amount');
        $status = $this->resolvePaymentStatus(
            $freshPaid,
            (float) $feeInvoice->amount,
            $feeInvoice->due_date->copy()->startOfDay()
        );

        $feeInvoice->update([
            'amount_paid' => $freshPaid,
            'payment_status' => $status,
            'status' => $this->resolveLegacyStatus($status),
            'paid_at' => $status === 'paid' ? now() : null,
        ]);

        return back()->with('status', 'Payment recorded successfully.');
    }

    private function resolvePaymentStatus(float $paidAmount, float $invoiceAmount, Carbon $dueDate): string
    {
        if ($paidAmount >= $invoiceAmount && $invoiceAmount > 0) {
            return 'paid';
        }

        if ($paidAmount > 0) {
            return $dueDate->lt(now()->startOfDay()) ? 'overdue' : 'partial';
        }

        return $dueDate->lt(now()->startOfDay()) ? 'overdue' : 'unpaid';
    }

    private function resolveLegacyStatus(string $paymentStatus): string
    {
        if ($paymentStatus === 'paid') {
            return 'paid';
        }

        if ($paymentStatus === 'overdue') {
            return 'overdue';
        }

        return 'unpaid';
    }
}
