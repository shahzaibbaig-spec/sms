<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Teacher Panel - My Weekly Schedule</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow rounded p-6">
                <h3 class="text-lg font-semibold text-gray-900">{{ $teacher->user?->name ?? $teacher->name ?? 'N/A' }}</h3>
                <p class="text-sm text-gray-600">
                    Employee ID: {{ $teacher->employee_id }} |
                    Designation: {{ $teacher->designation ?? 'N/A' }}
                </p>

                <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-3 text-sm">
                    <div class="rounded border border-gray-200 p-3">
                        <p class="text-gray-500">Assignments</p>
                        <p class="text-lg font-semibold">{{ (int) ($teacher->workload_assignments_count ?? 0) }}</p>
                    </div>
                    <div class="rounded border border-gray-200 p-3">
                        <p class="text-gray-500">Classes</p>
                        <p class="text-lg font-semibold">{{ (int) ($teacher->workload_classes_count ?? 0) }}</p>
                    </div>
                    <div class="rounded border border-gray-200 p-3">
                        <p class="text-gray-500">Subjects</p>
                        <p class="text-lg font-semibold">{{ (int) ($teacher->workload_subjects_count ?? 0) }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white shadow rounded p-6">
                <h3 class="text-lg font-semibold mb-4">Weekly Timetable</h3>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    @foreach ($dayNames as $dayNumber => $dayLabel)
                        @php($rows = $weeklySchedule[$dayNumber] ?? collect())
                        <div class="rounded border border-gray-200 overflow-hidden">
                            <div class="px-4 py-2 bg-gray-50 border-b border-gray-200 font-medium text-gray-900">
                                {{ $dayLabel }}
                            </div>
                            @if ($rows->isEmpty())
                                <p class="px-4 py-3 text-sm text-gray-500">No scheduled slots.</p>
                            @else
                                <div class="overflow-x-auto">
                                    <table class="min-w-full text-sm">
                                        <thead class="bg-gray-100">
                                            <tr>
                                                <th class="px-3 py-2 text-left">Period</th>
                                                <th class="px-3 py-2 text-left">Class</th>
                                                <th class="px-3 py-2 text-left">Subject</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($rows as $row)
                                                <tr class="border-t">
                                                    <td class="px-3 py-2">
                                                        {{ $row['period_name'] ?? 'N/A' }}
                                                        @if (! empty($row['period_time']))
                                                            <div class="text-xs text-gray-500">{{ $row['period_time'] }}</div>
                                                        @endif
                                                    </td>
                                                    <td class="px-3 py-2">{{ $row['class_label'] ?? 'N/A' }}</td>
                                                    <td class="px-3 py-2">{{ $row['subject_name'] ?? 'N/A' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

