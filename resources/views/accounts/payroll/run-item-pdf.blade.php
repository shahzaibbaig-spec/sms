<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Monthly Payroll Payslip</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1f2937; font-size: 13px; }
        .wrapper { border: 1px solid #e5e7eb; padding: 24px; }
        .header { margin-bottom: 16px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: top; }
        .header-right { text-align: right; }
        .title { font-size: 22px; font-weight: 700; }
        .section { margin-top: 16px; border-top: 1px solid #e5e7eb; padding-top: 12px; }
        .row { margin-bottom: 8px; }
        .label { font-weight: 700; }
        .net { font-size: 18px; font-weight: 700; margin-top: 12px; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="header">
            <table class="header-table">
                <tr>
                    <td class="title">Teacher Payslip</td>
                    <td class="header-right">
                        Month: {{ \Carbon\Carbon::createFromDate($payrollRun->year, $payrollRun->month, 1)->format('M Y') }}<br>
                        Run #{{ $payrollRun->id }}
                    </td>
                </tr>
            </table>
        </div>

        <div class="section">
            <div class="row"><span class="label">Teacher:</span> {{ $payrollItem->teacher?->user?->name ?? 'N/A' }}</div>
            <div class="row"><span class="label">Employee ID:</span> {{ $payrollItem->teacher?->employee_id ?? 'N/A' }}</div>
            <div class="row"><span class="label">Designation:</span> {{ $payrollItem->teacher?->designation ?? 'N/A' }}</div>
        </div>

        <div class="section">
            <div class="row"><span class="label">Gross Salary:</span> {{ number_format($payrollItem->gross, 2) }}</div>
            <div class="row"><span class="label">Deductions:</span> {{ number_format($payrollItem->deductions, 2) }}</div>
            <div class="net">Net Salary: {{ number_format($payrollItem->net, 2) }}</div>
            <div class="row"><span class="label">Status:</span> {{ strtoupper($payrollItem->status) }}</div>
        </div>

        <div class="section">
            <div class="row"><span class="label">Generated At:</span> {{ now()->format('Y-m-d H:i') }}</div>
        </div>
    </div>
</body>
</html>
