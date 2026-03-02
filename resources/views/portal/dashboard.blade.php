<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Student/Parent Portal</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="bg-green-100 border border-green-300 text-green-700 px-4 py-3 rounded">{{ session('status') }}</div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-white shadow rounded p-4 md:col-span-2">
                    <p class="text-sm text-gray-500">Student</p>
                    <p class="text-xl font-semibold">{{ $student->full_name }}</p>
                    <p class="text-sm text-gray-500 mt-1">Admission #: {{ $student->admission_number }}</p>
                    <p class="text-sm text-gray-500">Class: {{ $student->schoolClass?->name }} {{ $student->schoolClass?->section }}</p>
                    @can('parent.attendance.view')
                        <a href="{{ route('parent.attendance.index') }}" class="inline-flex items-center mt-3 px-3 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded">
                            View Attendance
                        </a>
                    @endcan
                    @can('viewAny', \App\Models\ReportCard::class)
                        <a href="{{ route('parent.report-cards.index') }}" class="inline-flex items-center mt-3 ms-2 px-3 py-2 text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 rounded">
                            View Report Cards
                        </a>
                    @endcan
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Present (30 days)</p>
                    <p class="text-2xl font-semibold text-emerald-600">{{ (int) ($attendanceSummary->present_count ?? 0) }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Absent (30 days)</p>
                    <p class="text-2xl font-semibold text-red-600">{{ (int) ($attendanceSummary->absent_count ?? 0) }}</p>
                </div>
            </div>

            @if ($overdueInvoices->isNotEmpty())
                <div class="bg-red-100 border border-red-300 text-red-700 px-4 py-3 rounded">
                    Fee reminder: {{ $overdueInvoices->count() }} invoice(s) are overdue.
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white shadow rounded p-6 overflow-x-auto">
                    <h3 class="text-lg font-semibold mb-4">Latest Results</h3>
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-3 py-2 text-left">Subject</th>
                                <th class="px-3 py-2 text-left">Term / Exam</th>
                                <th class="px-3 py-2 text-left">Marks</th>
                                <th class="px-3 py-2 text-left">Teacher</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($marks as $mark)
                                <tr class="border-t">
                                    <td class="px-3 py-2">{{ $mark->subject?->name ?? 'General' }}</td>
                                    <td class="px-3 py-2">{{ $mark->term }} / {{ $mark->exam_name }}</td>
                                    <td class="px-3 py-2">{{ rtrim(rtrim(number_format($mark->marks_obtained ?? $mark->obtained_marks, 2), '0'), '.') }}/{{ rtrim(rtrim(number_format($mark->total_marks, 2), '0'), '.') }}</td>
                                    <td class="px-3 py-2">{{ $mark->teacher->user->name }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-3 py-3 text-gray-500">No marks found yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="bg-white shadow rounded p-6 overflow-x-auto">
                    <h3 class="text-lg font-semibold mb-4">Fee Status</h3>
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-3 py-2 text-left">Month</th>
                                <th class="px-3 py-2 text-left">Due Date</th>
                                <th class="px-3 py-2 text-left">Amount</th>
                                <th class="px-3 py-2 text-left">Paid</th>
                                <th class="px-3 py-2 text-left">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($invoices as $invoice)
                                <tr class="border-t">
                                    <td class="px-3 py-2">{{ $invoice->invoice_month->format('M Y') }}</td>
                                    <td class="px-3 py-2">{{ $invoice->due_date->format('Y-m-d') }}</td>
                                    <td class="px-3 py-2">{{ number_format($invoice->amount, 2) }}</td>
                                    <td class="px-3 py-2">{{ number_format($invoice->amount_paid, 2) }}</td>
                                    <td class="px-3 py-2">
                                        <span class="px-2 py-1 rounded text-xs {{ $invoice->payment_status === 'paid' ? 'bg-green-100 text-green-700' : ($invoice->payment_status === 'overdue' ? 'bg-red-100 text-red-700' : ($invoice->payment_status === 'partial' ? 'bg-blue-100 text-blue-700' : 'bg-yellow-100 text-yellow-700')) }}">
                                            {{ strtoupper($invoice->payment_status) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-3 py-3 text-gray-500">No fee invoices available.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @if ($overdueInvoices->isNotEmpty())
        <script>
            window.addEventListener('load', function () {
                alert('Fee reminder: You have overdue fee invoice(s). Please contact the accounts office.');
            });
        </script>
    @endif
</x-app-layout>
