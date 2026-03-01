<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Accounts Panel - Fee Tracking</h2>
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

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Overdue Students</p>
                    <p class="text-2xl font-semibold text-red-600">{{ $stats['overdue_students'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Due Today</p>
                    <p class="text-2xl font-semibold text-amber-600">{{ $stats['due_today'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Paid This Month</p>
                    <p class="text-2xl font-semibold text-green-600">{{ $stats['paid_this_month'] }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white shadow rounded p-6">
                    <h3 class="text-lg font-semibold mb-4">Create / Update Fee Invoice</h3>
                    <form method="POST" action="{{ route('accounts.fees.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @csrf
                        <select name="student_id" class="rounded border-gray-300 md:col-span-2" required>
                            <option value="">Select student</option>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}">
                                    {{ $student->admission_number }} - {{ $student->full_name }}
                                </option>
                            @endforeach
                        </select>
                        <input type="month" name="invoice_month" class="rounded border-gray-300" required>
                        <input type="date" name="due_date" class="rounded border-gray-300" required>
                        <input type="number" step="0.01" name="amount" placeholder="Amount" class="rounded border-gray-300" required>
                        <input type="text" name="notes" placeholder="Optional notes" class="rounded border-gray-300">
                        <div class="md:col-span-2">
                            <button class="px-4 py-2 bg-amber-600 text-white rounded">Save Invoice</button>
                        </div>
                    </form>
                </div>

                <div class="bg-white shadow rounded p-6">
                    <h3 class="text-lg font-semibold mb-3">Due Reminder Alerts</h3>
                    @if ($overdueReminders->isEmpty())
                        <p class="text-sm text-gray-500">No overdue reminders right now.</p>
                    @else
                        <ul class="space-y-2 text-sm">
                            @foreach ($overdueReminders as $reminder)
                                <li class="border rounded p-3 bg-red-50 border-red-100">
                                    <div class="font-medium text-red-700">
                                        {{ $reminder->student?->full_name ?? 'Unknown student' }}
                                    </div>
                                    <div class="text-red-600">
                                        Due: {{ $reminder->due_date->format('Y-m-d') }} |
                                        Amount: {{ number_format($reminder->amount, 2) }}
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <h4 class="text-md font-semibold mt-6 mb-3">Recent Notifications</h4>
                    @if ($recentNotifications->isEmpty())
                        <p class="text-sm text-gray-500">No notifications available.</p>
                    @else
                        <ul class="space-y-2 text-sm max-h-52 overflow-y-auto pe-1">
                            @foreach ($recentNotifications as $notification)
                                <li class="border rounded p-3 {{ $notification->read_at ? 'bg-gray-50 border-gray-200' : 'bg-amber-50 border-amber-200' }}">
                                    <div class="font-medium">{{ $notification->data['student_name'] ?? 'Fee Notification' }}</div>
                                    <div class="text-gray-600">{{ $notification->data['message'] ?? 'Fee reminder' }}</div>
                                    <div class="text-xs text-gray-500 mt-1">{{ $notification->created_at->format('Y-m-d H:i') }}</div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <div class="bg-white shadow rounded p-6 overflow-x-auto">
                <h3 class="text-lg font-semibold mb-4">Fee Ledger</h3>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Student</th>
                            <th class="px-3 py-2 text-left">Month</th>
                            <th class="px-3 py-2 text-left">Due Date</th>
                            <th class="px-3 py-2 text-left">Amount</th>
                            <th class="px-3 py-2 text-left">Paid</th>
                            <th class="px-3 py-2 text-left">Balance</th>
                            <th class="px-3 py-2 text-left">Status</th>
                            <th class="px-3 py-2 text-left">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($invoices as $invoice)
                            @php
                                $balance = max((float) $invoice->amount - (float) $invoice->amount_paid, 0);
                                $status = $invoice->payment_status;
                            @endphp
                            <tr class="border-t align-top">
                                <td class="px-3 py-2">
                                    {{ $invoice->student->admission_number }} - {{ $invoice->student->full_name }}
                                </td>
                                <td class="px-3 py-2">{{ $invoice->invoice_month->format('M Y') }}</td>
                                <td class="px-3 py-2">{{ $invoice->due_date->format('Y-m-d') }}</td>
                                <td class="px-3 py-2">{{ number_format($invoice->amount, 2) }}</td>
                                <td class="px-3 py-2">{{ number_format($invoice->amount_paid, 2) }}</td>
                                <td class="px-3 py-2">{{ number_format($balance, 2) }}</td>
                                <td class="px-3 py-2">
                                    <span class="px-2 py-1 rounded text-xs {{ $status === 'paid' ? 'bg-green-100 text-green-700' : ($status === 'overdue' ? 'bg-red-100 text-red-700' : ($status === 'partial' ? 'bg-blue-100 text-blue-700' : 'bg-yellow-100 text-yellow-700')) }}">
                                        {{ strtoupper($status) }}
                                    </span>
                                </td>
                                <td class="px-3 py-2 space-y-2 min-w-[270px]">
                                    <form method="POST" action="{{ route('accounts.fees.update', $invoice) }}" class="flex gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" class="rounded border-gray-300 text-xs">
                                            <option value="unpaid" @selected($status === 'unpaid')>UNPAID</option>
                                            <option value="partial" @selected($status === 'partial')>PARTIAL</option>
                                            <option value="overdue" @selected($status === 'overdue')>OVERDUE</option>
                                            <option value="paid" @selected($status === 'paid')>PAID</option>
                                        </select>
                                        <button class="px-3 py-1 bg-indigo-600 text-white rounded text-xs">Save</button>
                                    </form>

                                    <form method="POST" action="{{ route('accounts.fees.payments.store', $invoice) }}" class="grid grid-cols-2 gap-2">
                                        @csrf
                                        <input type="number" step="0.01" min="0.01" name="paid_amount" placeholder="Payment amount" class="rounded border-gray-300 text-xs" required>
                                        <input type="date" name="paid_on" value="{{ now()->toDateString() }}" class="rounded border-gray-300 text-xs" required>
                                        <input type="text" name="method" placeholder="Method (cash/bank)" class="rounded border-gray-300 text-xs" required>
                                        <input type="text" name="ref_no" placeholder="Ref no (optional)" class="rounded border-gray-300 text-xs">
                                        <div class="col-span-2">
                                            <input type="text" name="notes" placeholder="Payment notes (optional)" class="rounded border-gray-300 text-xs w-full mb-2">
                                            <button class="px-3 py-1 bg-emerald-600 text-white rounded text-xs">Record Payment</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-3 py-3 text-gray-500">No invoices found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-4">{{ $invoices->links() }}</div>
            </div>
        </div>
    </div>

    @if ($overdueReminders->isNotEmpty())
        <script>
            window.addEventListener('load', function () {
                alert('You have overdue fee reminders. Please check the alerts panel.');
            });
        </script>
    @endif
</x-app-layout>
