<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Teacher Payslip</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1f2937; font-size: 13px; }
        .wrapper { border: 1px solid #e5e7eb; padding: 24px; }
        .header { margin-bottom: 16px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: top; }
        .header-right { text-align: right; }
        .title { font-size: 24px; font-weight: 700; }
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
                    <td class="header-right">Month: {{ $payroll->payroll_month->format('M Y') }}</td>
                </tr>
            </table>
        </div>

        <div class="section">
            <div class="row"><span class="label">Teacher:</span> {{ $payroll->teacher->user->name }}</div>
            <div class="row"><span class="label">Employee ID:</span> {{ $payroll->teacher->employee_id }}</div>
        </div>

        <div class="section">
            <div class="row"><span class="label">Basic Salary:</span> {{ number_format($payroll->basic_salary, 2) }}</div>
            <div class="row"><span class="label">Allowances:</span> {{ number_format($payroll->allowances, 2) }}</div>
            <div class="row"><span class="label">Deductions:</span> {{ number_format($payroll->deductions, 2) }}</div>
            <div class="net">Net Salary: {{ number_format($payroll->net_salary, 2) }}</div>
            <div class="row"><span class="label">Status:</span> {{ strtoupper($payroll->status) }}</div>
            @if ($payroll->paid_at)
                <div class="row"><span class="label">Paid At:</span> {{ $payroll->paid_at->format('Y-m-d H:i') }}</div>
            @endif
        </div>
    </div>
</body>
</html>
