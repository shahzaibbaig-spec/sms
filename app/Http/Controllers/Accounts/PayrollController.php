<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Controllers\Controller;
use App\Models\Payroll;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\Teacher;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class PayrollController extends Controller
{
    public function index(Request $request): View
    {
        $selectedRunId = $request->integer('run_id');

        $selectedRun = PayrollRun::with([
            'processor',
            'items.teacher.user',
            'items.salaryProfile',
            'items.payslip',
        ])
            ->when($selectedRunId > 0, fn ($query) => $query->whereKey($selectedRunId))
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->first();

        return view('accounts.payroll.index', [
            'teachers' => Teacher::with(['user', 'salaryProfile'])->where('is_active', true)->orderBy('employee_id')->get(),
            'payrolls' => Payroll::with('teacher.user')->latest('payroll_month')->paginate(25, ['*'], 'payroll_page'),
            'payrollRuns' => PayrollRun::with(['processor'])->withCount('items')
                ->orderByDesc('year')
                ->orderByDesc('month')
                ->paginate(10, ['*'], 'run_page'),
            'selectedRun' => $selectedRun,
        ]);
    }

    public function generateRun(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'run_month' => ['required', 'date_format:Y-m'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $runDate = Carbon::createFromFormat('Y-m', $validated['run_month'])->startOfMonth();
        $teachers = Teacher::with(['user', 'salaryProfile'])->where('is_active', true)->get();

        if ($teachers->isEmpty()) {
            return back()->withErrors(['run_month' => 'No active teachers found for payroll generation.']);
        }

        $generatedItems = 0;
        $runId = null;

        DB::transaction(function () use ($validated, $runDate, $teachers, &$generatedItems, &$runId, $request): void {
            $payrollRun = PayrollRun::updateOrCreate(
                [
                    'month' => (int) $runDate->format('m'),
                    'year' => (int) $runDate->format('Y'),
                ],
                [
                    'processed_by' => $request->user()->id,
                    'status' => 'processed',
                    'notes' => $validated['notes'] ?? null,
                ]
            );

            $runId = $payrollRun->id;

            foreach ($teachers as $teacher) {
                [$basic, $allowances, $deductions, $gross, $net] = $this->resolvePayrollNumbers($teacher);

                $item = PayrollItem::updateOrCreate(
                    [
                        'payroll_run_id' => $payrollRun->id,
                        'teacher_id' => $teacher->id,
                    ],
                    [
                        'salary_profile_id' => $teacher->salary_profile_id,
                        'gross' => $gross,
                        'deductions' => $deductions,
                        'net' => $net,
                        'status' => 'generated',
                    ]
                );

                $legacyPayroll = Payroll::query()
                    ->where('teacher_id', $teacher->id)
                    ->whereDate('payroll_month', $runDate->toDateString())
                    ->first();

                if ($legacyPayroll) {
                    $legacyPayroll->update([
                        'basic_salary' => $basic,
                        'allowances' => $allowances,
                        'deductions' => $deductions,
                        'net_salary' => $net,
                        'status' => 'generated',
                        'paid_at' => null,
                        'notes' => $validated['notes'] ?? 'Generated from payroll run '.$payrollRun->id,
                    ]);
                } else {
                    Payroll::create([
                        'teacher_id' => $teacher->id,
                        'payroll_month' => $runDate->toDateString(),
                        'basic_salary' => $basic,
                        'allowances' => $allowances,
                        'deductions' => $deductions,
                        'net_salary' => $net,
                        'status' => 'generated',
                        'paid_at' => null,
                        'notes' => $validated['notes'] ?? 'Generated from payroll run '.$payrollRun->id,
                    ]);
                }

                $pdfPath = $this->generateRunPayslipPdf($payrollRun, $item);

                Payslip::updateOrCreate(
                    ['payroll_item_id' => $item->id],
                    [
                        'pdf_path' => $pdfPath,
                        'generated_at' => now(),
                    ]
                );

                $generatedItems++;
            }
        });

        return redirect()
            ->route('accounts.payroll.index', ['run_id' => $runId])
            ->with('status', "Payroll run generated successfully for {$generatedItems} teacher(s).");
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'teacher_id' => ['required', 'exists:teachers,id'],
            'payroll_month' => ['required', 'date_format:Y-m'],
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'allowances' => ['nullable', 'numeric', 'min:0'],
            'deductions' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $allowances = (float) ($validated['allowances'] ?? 0);
        $deductions = (float) ($validated['deductions'] ?? 0);
        $basic = (float) $validated['basic_salary'];
        $net = max($basic + $allowances - $deductions, 0);
        $payrollMonth = Carbon::createFromFormat('Y-m', $validated['payroll_month'])->startOfMonth()->toDateString();

        $payroll = Payroll::query()
            ->where('teacher_id', $validated['teacher_id'])
            ->whereDate('payroll_month', $payrollMonth)
            ->first();

        if ($payroll) {
            $payroll->update([
                'basic_salary' => $basic,
                'allowances' => $allowances,
                'deductions' => $deductions,
                'net_salary' => $net,
                'status' => 'generated',
                'paid_at' => null,
                'notes' => $validated['notes'] ?? null,
            ]);
        } else {
            Payroll::create([
                'teacher_id' => $validated['teacher_id'],
                'payroll_month' => $payrollMonth,
                'basic_salary' => $basic,
                'allowances' => $allowances,
                'deductions' => $deductions,
                'net_salary' => $net,
                'status' => 'generated',
                'paid_at' => null,
                'notes' => $validated['notes'] ?? null,
            ]);
        }

        return back()->with('status', 'Payroll generated successfully.');
    }

    public function update(Request $request, Payroll $payroll): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:generated,paid'],
        ]);

        $payroll->update([
            'status' => $validated['status'],
            'paid_at' => $validated['status'] === 'paid' ? now() : null,
        ]);

        return back()->with('status', 'Payroll status updated successfully.');
    }

    public function show(Payroll $payroll): View
    {
        $payroll->load('teacher.user');

        return view('accounts.payroll.payslip', [
            'payroll' => $payroll,
        ]);
    }

    public function downloadPdf(Payroll $payroll): Response
    {
        $payroll->load('teacher.user');

        $pdf = Pdf::loadView('accounts.payroll.payslip-pdf', [
            'payroll' => $payroll,
        ])->setPaper('a4');

        $fileName = sprintf(
            'payslip_%s_%s.pdf',
            $payroll->teacher->employee_id,
            $payroll->payroll_month->format('Y_m')
        );

        return $pdf->download($fileName);
    }

    public function downloadRunItemPdf(PayrollRun $payrollRun, PayrollItem $payrollItem): BinaryFileResponse
    {
        abort_if($payrollItem->payroll_run_id !== $payrollRun->id, 404);

        $payrollItem->loadMissing(['teacher.user', 'salaryProfile', 'payslip']);

        $pdfPath = $payrollItem->payslip?->pdf_path;
        if (! $pdfPath || ! Storage::disk('public')->exists($pdfPath)) {
            $pdfPath = $this->generateRunPayslipPdf($payrollRun, $payrollItem);

            Payslip::updateOrCreate(
                ['payroll_item_id' => $payrollItem->id],
                [
                    'pdf_path' => $pdfPath,
                    'generated_at' => now(),
                ]
            );
        }

        $downloadName = sprintf(
            'run_payslip_%s_%04d_%02d.pdf',
            $payrollItem->teacher->employee_id,
            $payrollRun->year,
            $payrollRun->month
        );

        return response()->download(storage_path('app/public/'.$pdfPath), $downloadName);
    }

    private function generateRunPayslipPdf(PayrollRun $payrollRun, PayrollItem $payrollItem): string
    {
        $payrollItem->loadMissing(['teacher.user', 'salaryProfile']);

        $pdf = Pdf::loadView('accounts.payroll.run-item-pdf', [
            'payrollRun' => $payrollRun,
            'payrollItem' => $payrollItem,
        ])->setPaper('a4');

        $path = sprintf(
            'payslips/%04d-%02d/%s.pdf',
            $payrollRun->year,
            $payrollRun->month,
            strtolower((string) $payrollItem->teacher->employee_id)
        );

        Storage::disk('public')->put($path, $pdf->output());

        return $path;
    }

    /**
     * @return array{0: float, 1: float, 2: float, 3: float, 4: float}
     */
    private function resolvePayrollNumbers(Teacher $teacher): array
    {
        $profile = $teacher->salaryProfile;
        $basic = (float) ($profile?->basic ?? $teacher->base_salary ?? 0);

        $allowances = collect((array) ($profile?->allowances_json ?? []))
            ->map(static fn ($value): float => (float) $value)
            ->sum();

        $deductions = collect((array) ($profile?->deductions_json ?? []))
            ->map(static fn ($value): float => (float) $value)
            ->sum();

        $gross = $basic + $allowances;
        $net = max($gross - $deductions, 0);

        return [
            round($basic, 2),
            round($allowances, 2),
            round($deductions, 2),
            round($gross, 2),
            round($net, 2),
        ];
    }
}
