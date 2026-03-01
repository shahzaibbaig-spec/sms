<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Accounts Panel - Payroll & Payslips</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="bg-green-100 border border-green-300 text-green-700 px-4 py-3 rounded">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="bg-red-100 border border-red-300 text-red-700 px-4 py-3 rounded">
                    <ul class="list-disc ps-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white shadow rounded p-6">
                <h3 class="text-lg font-semibold mb-4">Generate Monthly Payroll Run</h3>
                <form method="POST" action="{{ route('accounts.payroll.runs.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    @csrf
                    <input type="month" name="run_month" value="{{ now()->format('Y-m') }}" class="rounded border-gray-300" required>
                    <input type="text" name="notes" placeholder="Optional notes for this run" class="rounded border-gray-300">
                    <div>
                        <button class="px-4 py-2 bg-amber-700 text-white rounded">Generate Run</button>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow rounded p-6 overflow-x-auto">
                <h3 class="text-lg font-semibold mb-4">Payroll Runs</h3>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Month</th>
                            <th class="px-3 py-2 text-left">Processed By</th>
                            <th class="px-3 py-2 text-left">Items</th>
                            <th class="px-3 py-2 text-left">Status</th>
                            <th class="px-3 py-2 text-left">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payrollRuns as $run)
                            <tr class="border-t">
                                <td class="px-3 py-2">{{ \Carbon\Carbon::createFromDate($run->year, $run->month, 1)->format('M Y') }}</td>
                                <td class="px-3 py-2">{{ $run->processor?->name ?? 'N/A' }}</td>
                                <td class="px-3 py-2">{{ $run->items_count }}</td>
                                <td class="px-3 py-2 capitalize">{{ $run->status }}</td>
                                <td class="px-3 py-2">
                                    <a href="{{ route('accounts.payroll.index', ['run_id' => $run->id]) }}" class="px-3 py-1 bg-indigo-600 text-white rounded text-xs">
                                        View
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-3 py-3 text-gray-500">No payroll runs found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-4">{{ $payrollRuns->links() }}</div>
            </div>

            @if ($selectedRun)
                <div class="bg-white shadow rounded p-6 overflow-x-auto">
                    <h3 class="text-lg font-semibold mb-4">
                        Run Items - {{ \Carbon\Carbon::createFromDate($selectedRun->year, $selectedRun->month, 1)->format('F Y') }}
                    </h3>
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-3 py-2 text-left">Teacher</th>
                                <th class="px-3 py-2 text-left">Gross</th>
                                <th class="px-3 py-2 text-left">Deductions</th>
                                <th class="px-3 py-2 text-left">Net</th>
                                <th class="px-3 py-2 text-left">Payslip</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($selectedRun->items as $item)
                                <tr class="border-t">
                                    <td class="px-3 py-2">{{ $item->teacher?->user?->name ?? 'N/A' }}</td>
                                    <td class="px-3 py-2">{{ number_format($item->gross, 2) }}</td>
                                    <td class="px-3 py-2">{{ number_format($item->deductions, 2) }}</td>
                                    <td class="px-3 py-2">{{ number_format($item->net, 2) }}</td>
                                    <td class="px-3 py-2">
                                        <a href="{{ route('accounts.payroll.runs.items.payslip.pdf', [$selectedRun, $item]) }}"
                                           class="px-3 py-1 bg-amber-700 text-white rounded text-xs">
                                            Download PDF
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <div class="bg-white shadow rounded p-6">
                <h3 class="text-lg font-semibold mb-4">Generate / Update Single Teacher Payroll</h3>
                <form method="POST" action="{{ route('accounts.payroll.store') }}" class="grid grid-cols-1 md:grid-cols-6 gap-3">
                    @csrf
                    <select name="teacher_id" class="rounded border-gray-300" required>
                        <option value="">Select teacher</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}">
                                {{ $teacher->employee_id }} - {{ $teacher->user->name }}
                            </option>
                        @endforeach
                    </select>
                    <input type="month" name="payroll_month" class="rounded border-gray-300" required>
                    <input type="number" step="0.01" name="basic_salary" placeholder="Basic salary" class="rounded border-gray-300" required>
                    <input type="number" step="0.01" name="allowances" placeholder="Allowances" class="rounded border-gray-300" value="0">
                    <input type="number" step="0.01" name="deductions" placeholder="Deductions" class="rounded border-gray-300" value="0">
                    <input type="text" name="notes" placeholder="Notes" class="rounded border-gray-300">
                    <div class="md:col-span-6">
                        <button class="px-4 py-2 bg-blue-700 text-white rounded">Save Payroll</button>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow rounded p-6 overflow-x-auto">
                <h3 class="text-lg font-semibold mb-4">Payroll Records</h3>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Teacher</th>
                            <th class="px-3 py-2 text-left">Month</th>
                            <th class="px-3 py-2 text-left">Net Salary</th>
                            <th class="px-3 py-2 text-left">Status</th>
                            <th class="px-3 py-2 text-left">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payrolls as $payroll)
                            <tr class="border-t">
                                <td class="px-3 py-2">{{ $payroll->teacher->user->name }}</td>
                                <td class="px-3 py-2">{{ $payroll->payroll_month->format('M Y') }}</td>
                                <td class="px-3 py-2">{{ number_format($payroll->net_salary, 2) }}</td>
                                <td class="px-3 py-2">
                                    <span class="px-2 py-1 rounded text-xs {{ $payroll->status === 'paid' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' }}">
                                        {{ strtoupper($payroll->status) }}
                                    </span>
                                </td>
                                <td class="px-3 py-2">
                                    <div class="flex gap-2">
                                        <form method="POST" action="{{ route('accounts.payroll.update', $payroll) }}" class="flex gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" class="rounded border-gray-300 text-xs">
                                                <option value="generated" @selected($payroll->status === 'generated')>GENERATED</option>
                                                <option value="paid" @selected($payroll->status === 'paid')>PAID</option>
                                            </select>
                                            <button class="px-3 py-1 bg-indigo-600 text-white rounded text-xs">Save</button>
                                        </form>
                                        <a href="{{ route('accounts.payroll.payslip', $payroll) }}" class="px-3 py-1 bg-gray-700 text-white rounded text-xs">Payslip</a>
                                        <a href="{{ route('accounts.payroll.payslip.pdf', $payroll) }}" class="px-3 py-1 bg-amber-700 text-white rounded text-xs">Download PDF</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-3 py-3 text-gray-500">No payroll records found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-4">{{ $payrolls->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
