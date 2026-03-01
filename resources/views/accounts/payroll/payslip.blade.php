<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Teacher Payslip</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow rounded p-8 space-y-4">
                <div class="flex justify-between items-center">
                    <h3 class="text-2xl font-semibold">Payslip</h3>
                    <span class="text-sm text-gray-500">Month: {{ $payroll->payroll_month->format('M Y') }}</span>
                </div>

                <div class="border-t pt-4">
                    <p><span class="font-semibold">Teacher:</span> {{ $payroll->teacher->user->name }}</p>
                    <p><span class="font-semibold">Employee ID:</span> {{ $payroll->teacher->employee_id }}</p>
                </div>

                <div class="border-t pt-4 space-y-2">
                    <p><span class="font-semibold">Basic Salary:</span> {{ number_format($payroll->basic_salary, 2) }}</p>
                    <p><span class="font-semibold">Allowances:</span> {{ number_format($payroll->allowances, 2) }}</p>
                    <p><span class="font-semibold">Deductions:</span> {{ number_format($payroll->deductions, 2) }}</p>
                    <p class="text-lg"><span class="font-semibold">Net Salary:</span> {{ number_format($payroll->net_salary, 2) }}</p>
                    <p><span class="font-semibold">Status:</span> {{ strtoupper($payroll->status) }}</p>
                    @if ($payroll->paid_at)
                        <p><span class="font-semibold">Paid At:</span> {{ $payroll->paid_at->format('Y-m-d H:i') }}</p>
                    @endif
                </div>

                <div class="pt-4 flex gap-3">
                    <a href="{{ route('accounts.payroll.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded">Back</a>
                    <button onclick="window.print()" class="px-4 py-2 bg-amber-600 text-white rounded">Print Payslip</button>
                    <a href="{{ route('accounts.payroll.payslip.pdf', $payroll) }}" class="px-4 py-2 bg-indigo-700 text-white rounded">Download PDF</a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
