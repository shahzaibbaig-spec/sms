<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Parent Portal - Attendance</h2>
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
                <form method="GET" class="grid grid-cols-1 md:grid-cols-6 gap-3">
                    <div>
                        <label class="text-sm text-gray-700">Student</label>
                        <select name="student_id" class="w-full rounded border-gray-300">
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}" @selected((int) $filters['student_id'] === $student->id)>
                                    {{ $student->full_name }} ({{ $student->admission_no ?: $student->admission_number ?: 'N/A' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Date From</label>
                        <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="w-full rounded border-gray-300">
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Date To</label>
                        <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="w-full rounded border-gray-300">
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Selected Date</label>
                        <input type="date" name="selected_date" value="{{ $filters['selected_date'] }}" class="w-full rounded border-gray-300">
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Period</label>
                        <select name="period_id" class="w-full rounded border-gray-300">
                            <option value="">All periods</option>
                            @foreach ($periods as $period)
                                <option value="{{ $period->id }}" @selected((int) ($filters['period_id'] ?? 0) === $period->id)>
                                    {{ $period->name }} ({{ substr($period->start_time, 0, 5) }}-{{ substr($period->end_time, 0, 5) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end gap-2">
                        <button class="px-4 py-2 bg-indigo-600 text-white rounded">Apply</button>
                        <a href="{{ route('parent.attendance.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded">Reset</a>
                        @if (! empty($filters['student_id']))
                            <a href="{{ route('parent.attendance.show', ['student' => $filters['student_id'], 'date_from' => $filters['date_from'], 'date_to' => $filters['date_to'], 'period_id' => $filters['period_id']]) }}"
                               class="px-4 py-2 bg-emerald-600 text-white rounded">
                                Period Details
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Today Present</p>
                    <p class="text-2xl font-semibold text-emerald-600">{{ $todaySummary['present'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Today Absent</p>
                    <p class="text-2xl font-semibold text-red-600">{{ $todaySummary['absent'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Today Late</p>
                    <p class="text-2xl font-semibold text-amber-600">{{ $todaySummary['late'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Today Leave</p>
                    <p class="text-2xl font-semibold text-sky-600">{{ $todaySummary['leave'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Today Periods</p>
                    <p class="text-2xl font-semibold text-gray-900">{{ $todaySummary['total'] }}</p>
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Range Present</p>
                    <p class="text-2xl font-semibold text-emerald-600">{{ $totals['present'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Range Absent</p>
                    <p class="text-2xl font-semibold text-red-600">{{ $totals['absent'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Range Late</p>
                    <p class="text-2xl font-semibold text-amber-600">{{ $totals['late'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Range Leave</p>
                    <p class="text-2xl font-semibold text-sky-600">{{ $totals['leave'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Range Total Records</p>
                    <p class="text-2xl font-semibold text-gray-900">{{ $totals['total'] }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                <div class="bg-white shadow rounded p-6 overflow-x-auto">
                    <h3 class="text-lg font-semibold mb-4">Daily Summary</h3>
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-3 py-2 text-left">Date</th>
                                <th class="px-3 py-2 text-left">Present</th>
                                <th class="px-3 py-2 text-left">Absent</th>
                                <th class="px-3 py-2 text-left">Late</th>
                                <th class="px-3 py-2 text-left">Leave</th>
                                <th class="px-3 py-2 text-left">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($dailySummary as $day)
                                <tr class="border-t">
                                    <td class="px-3 py-2">{{ $day['date'] }}</td>
                                    <td class="px-3 py-2 text-emerald-700">{{ $day['present'] }}</td>
                                    <td class="px-3 py-2 text-red-700">{{ $day['absent'] }}</td>
                                    <td class="px-3 py-2 text-amber-700">{{ $day['late'] }}</td>
                                    <td class="px-3 py-2 text-sky-700">{{ $day['leave'] }}</td>
                                    <td class="px-3 py-2 font-medium">{{ $day['total'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-3 py-3 text-gray-500">No attendance records in selected range.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="bg-white shadow rounded p-6 overflow-x-auto">
                    <h3 class="text-lg font-semibold mb-1">Period-by-Period ({{ $filters['selected_date'] }})</h3>
                    <p class="text-sm text-gray-500 mb-4">Only submitted/locked attendance sessions are visible.</p>
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-3 py-2 text-left">Date</th>
                                <th class="px-3 py-2 text-left">Period</th>
                                <th class="px-3 py-2 text-left">Subject</th>
                                <th class="px-3 py-2 text-left">Class</th>
                                <th class="px-3 py-2 text-left">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($records as $record)
                                @php
                                    $session = $record->attendanceSession;
                                    $statusClass = match ($record->status) {
                                        'present' => 'bg-emerald-100 text-emerald-700',
                                        'absent' => 'bg-red-100 text-red-700',
                                        'late' => 'bg-amber-100 text-amber-700',
                                        'leave' => 'bg-sky-100 text-sky-700',
                                        default => 'bg-gray-100 text-gray-700',
                                    };
                                @endphp
                                <tr class="border-t">
                                    <td class="px-3 py-2">
                                        {{ $session?->attendance_date?->format('Y-m-d') ?? $session?->date?->format('Y-m-d') ?? 'N/A' }}
                                    </td>
                                    <td class="px-3 py-2">
                                        {{ $session?->period?->name ?? 'N/A' }}
                                        @if ($session?->period)
                                            <div class="text-xs text-gray-500">{{ substr($session->period->start_time, 0, 5) }}-{{ substr($session->period->end_time, 0, 5) }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2">{{ $session?->subject?->name ?? 'General' }}</td>
                                    <td class="px-3 py-2">{{ $session?->schoolClass?->name }} {{ $session?->schoolClass?->section }}</td>
                                    <td class="px-3 py-2">
                                        <span class="px-2 py-1 rounded text-xs {{ $statusClass }}">{{ strtoupper($record->status) }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-3 py-3 text-gray-500">No period attendance records for the selected date.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
