<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Principal Panel - Teacher Schedule</h2>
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
                <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">{{ $teacher->user?->name ?? $teacher->name ?? 'N/A' }}</h3>
                        <p class="text-sm text-gray-600">
                            Employee ID: {{ $teacher->employee_id }} |
                            Designation: {{ $teacher->designation ?? 'N/A' }} |
                            Status: {{ $teacher->status ?? ($teacher->is_active ? 'active' : 'inactive') }}
                        </p>
                    </div>
                    <a href="{{ $backRoute }}" class="px-4 py-2 bg-gray-100 border border-gray-300 text-gray-700 rounded">Back to Teachers</a>
                </div>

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
                                                <th class="px-3 py-2 text-left">Source</th>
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
                                                    <td class="px-3 py-2 capitalize">{{ str_replace('_', ' ', (string) ($row['source'] ?? '')) }}</td>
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

            @if ($canManageAssignments)
                <div class="bg-white shadow rounded p-6">
                    <h3 class="text-lg font-semibold mb-4">Assign Teacher</h3>
                    <form method="POST" action="{{ $assignRoute }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
                        @csrf
                        <div>
                            <label class="text-sm text-gray-700">Class</label>
                            <select name="class_id" class="w-full rounded border-gray-300" required>
                                <option value="">Select class</option>
                                @foreach ($support['classes'] as $class)
                                    <option value="{{ $class->id }}" @selected((int) old('class_id') === $class->id)>
                                        {{ $class->academicClass?->name ?? $class->name }} - {{ $class->sectionModel?->name ?? $class->section ?? 'N/A' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-sm text-gray-700">Section</label>
                            <select name="section_id" class="w-full rounded border-gray-300" required>
                                <option value="">Select section</option>
                                @foreach ($support['sections'] as $section)
                                    <option value="{{ $section->id }}" @selected((int) old('section_id') === $section->id)>
                                        {{ $section->academicClass?->name ?? 'Class' }} - {{ $section->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-sm text-gray-700">Subject</label>
                            <select name="subject_id" class="w-full rounded border-gray-300" required>
                                <option value="">Select subject</option>
                                @foreach ($support['subjects'] as $subject)
                                    <option value="{{ $subject->id }}" @selected((int) old('subject_id') === $subject->id)>
                                        {{ $subject->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-sm text-gray-700">Academic Year</label>
                            <select name="academic_year_id" class="w-full rounded border-gray-300" required>
                                <option value="">Select year</option>
                                @foreach ($support['academicYears'] as $year)
                                    <option value="{{ $year->id }}" @selected((int) old('academic_year_id') === $year->id)>
                                        {{ $year->name }}{{ $year->is_current ? ' (Current)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-sm text-gray-700">Period (optional)</label>
                            <select name="period_id" class="w-full rounded border-gray-300">
                                <option value="">No period</option>
                                @foreach ($support['periods'] as $period)
                                    <option value="{{ $period->id }}" @selected((int) old('period_id') === $period->id)>
                                        {{ $period->name }} ({{ substr($period->start_time, 0, 5) }}-{{ substr($period->end_time, 0, 5) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-sm text-gray-700">Day (optional)</label>
                            <select name="day_of_week" class="w-full rounded border-gray-300">
                                <option value="">No day</option>
                                @foreach ($dayNames as $dayNumber => $dayLabel)
                                    <option value="{{ $dayNumber }}" @selected((int) old('day_of_week') === (int) $dayNumber)>
                                        {{ $dayLabel }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-4">
                            <button class="px-4 py-2 bg-indigo-600 text-white rounded">Save Assignment</button>
                        </div>
                    </form>
                </div>
            @endif

            <div class="bg-white shadow rounded p-6 overflow-x-auto">
                <h3 class="text-lg font-semibold mb-4">Current Assignments</h3>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Class</th>
                            <th class="px-3 py-2 text-left">Subject</th>
                            <th class="px-3 py-2 text-left">Academic Year</th>
                            <th class="px-3 py-2 text-left">Period/Day</th>
                            @if ($canManageAssignments)
                                <th class="px-3 py-2 text-left">Modify</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($teacher->assignments as $assignment)
                            <tr class="border-t align-top">
                                <td class="px-3 py-2">
                                    {{ $assignment->academicClass?->name ?? 'N/A' }} - {{ $assignment->section?->name ?? 'N/A' }}
                                </td>
                                <td class="px-3 py-2">{{ $assignment->subject?->name ?? 'N/A' }}</td>
                                <td class="px-3 py-2">{{ $assignment->academicYear?->name ?? 'N/A' }}</td>
                                <td class="px-3 py-2">
                                    {{ $assignment->period?->name ?? 'No period' }}
                                    @if ($assignment->day_of_week)
                                        <div class="text-xs text-gray-500">{{ $dayNames[(int) $assignment->day_of_week] ?? 'N/A' }}</div>
                                    @endif
                                </td>
                                @if ($canManageAssignments)
                                    <td class="px-3 py-2">
                                        <form method="POST" action="{{ $assignRoute }}" class="grid grid-cols-2 gap-2">
                                            @csrf
                                            <input type="hidden" name="assignment_id" value="{{ $assignment->id }}">
                                            <select name="class_id" class="rounded border-gray-300 text-xs" required>
                                                @foreach ($support['classes'] as $class)
                                                    <option value="{{ $class->id }}" @selected((int) ($assignment->class_id ?? 0) === $class->id)>
                                                        {{ $class->academicClass?->name ?? $class->name }} - {{ $class->sectionModel?->name ?? $class->section ?? 'N/A' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <select name="section_id" class="rounded border-gray-300 text-xs" required>
                                                @foreach ($support['sections'] as $section)
                                                    <option value="{{ $section->id }}" @selected((int) $assignment->section_id === $section->id)>
                                                        {{ $section->academicClass?->name ?? 'Class' }} - {{ $section->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <select name="subject_id" class="rounded border-gray-300 text-xs" required>
                                                @foreach ($support['subjects'] as $subject)
                                                    <option value="{{ $subject->id }}" @selected((int) $assignment->subject_id === $subject->id)>
                                                        {{ $subject->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <select name="academic_year_id" class="rounded border-gray-300 text-xs" required>
                                                @foreach ($support['academicYears'] as $year)
                                                    <option value="{{ $year->id }}" @selected((int) ($assignment->academic_year_id ?? 0) === $year->id)>
                                                        {{ $year->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <select name="period_id" class="rounded border-gray-300 text-xs">
                                                <option value="">No period</option>
                                                @foreach ($support['periods'] as $period)
                                                    <option value="{{ $period->id }}" @selected((int) ($assignment->period_id ?? 0) === $period->id)>
                                                        {{ $period->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <select name="day_of_week" class="rounded border-gray-300 text-xs">
                                                <option value="">No day</option>
                                                @foreach ($dayNames as $dayNumber => $dayLabel)
                                                    <option value="{{ $dayNumber }}" @selected((int) ($assignment->day_of_week ?? 0) === (int) $dayNumber)>
                                                        {{ $dayLabel }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <div class="col-span-2">
                                                <button class="px-3 py-1 bg-indigo-600 text-white rounded text-xs">Update</button>
                                            </div>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManageAssignments ? 5 : 4 }}" class="px-3 py-3 text-gray-500">No assignments found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
