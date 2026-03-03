<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Principal Panel - Daily Timetable</h2>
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

            @if (! $slotsTableReady)
                <div class="bg-amber-100 border border-amber-300 text-amber-800 px-4 py-3 rounded">
                    Timetable slots are not ready yet. Please run migrations to create the timetable module.
                </div>
            @endif

            <div class="bg-white shadow rounded p-6">
                <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Timetable Overview</h3>
                        <p class="text-sm text-gray-600">
                            Showing {{ $dayName }} ({{ $selectedDate->toDateString() }})
                        </p>
                    </div>
                </div>

                <form method="GET" class="mt-4 grid grid-cols-1 md:grid-cols-7 gap-3">
                    <div>
                        <label class="text-sm text-gray-700">Date</label>
                        <input type="date" name="date" value="{{ $filters['date'] }}" class="w-full rounded border-gray-300">
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Range</label>
                        <select name="range" class="w-full rounded border-gray-300">
                            <option value="daily" @selected(($filters['range'] ?? 'daily') === 'daily')>Daily</option>
                            <option value="weekly" @selected(($filters['range'] ?? '') === 'weekly')>Weekly</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">View Mode</label>
                        <select name="view_mode" class="w-full rounded border-gray-300">
                            <option value="classwise" @selected(($filters['view_mode'] ?? 'classwise') === 'classwise')>Class-wise</option>
                            <option value="teacherwise" @selected(($filters['view_mode'] ?? '') === 'teacherwise')>Teacher-wise</option>
                            <option value="subjectwise" @selected(($filters['view_mode'] ?? '') === 'subjectwise')>Subject-wise</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Class</label>
                        <select name="academic_class_id" class="w-full rounded border-gray-300">
                            <option value="">All classes</option>
                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}" @selected(($filters['academic_class_id'] ?? null) === $class->id)>
                                    {{ $class->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Section</label>
                        <select name="section_id" class="w-full rounded border-gray-300">
                            <option value="">All sections</option>
                            @foreach ($sections as $section)
                                <option value="{{ $section->id }}" @selected(($filters['section_id'] ?? null) === $section->id)>
                                    {{ $section->academicClass?->name }} - {{ $section->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Teacher</label>
                        <select name="teacher_id" class="w-full rounded border-gray-300">
                            <option value="">All teachers</option>
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}" @selected(($filters['teacher_id'] ?? null) === $teacher->id)>
                                    {{ $teacher->user?->name ?? $teacher->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Subject</label>
                        <select name="subject_id" class="w-full rounded border-gray-300">
                            <option value="">All subjects</option>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}" @selected(($filters['subject_id'] ?? null) === $subject->id)>
                                    {{ $subject->name }}@if ($subject->code) ({{ $subject->code }}) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-6 flex gap-2">
                        <button class="px-4 py-2 bg-indigo-600 text-white rounded">Apply</button>
                        <a href="{{ route('principal.timetable.index') }}" class="px-4 py-2 bg-gray-100 border border-gray-300 text-gray-700 rounded">Reset</a>
                    </div>
                </form>
            </div>

            @if (($filters['range'] ?? 'daily') === 'weekly')
                <div class="bg-white shadow rounded p-6 space-y-5">
                    <h3 class="text-lg font-semibold text-gray-900">Weekly Timetable View</h3>

                    @if ($weeklyGroupedEntries->isEmpty())
                        <p class="text-gray-500 text-sm">No timetable slots found for the selected filters.</p>
                    @else
                        @foreach ($weeklyGroupedEntries as $weeklyDay)
                            <div class="rounded border border-gray-200 p-4 space-y-4">
                                <h4 class="font-semibold text-gray-900">{{ $weeklyDay['day_name'] }}</h4>

                                @if ($weeklyDay['groups']->isEmpty())
                                    <p class="text-gray-500 text-sm">No slots for this day.</p>
                                @else
                                    @foreach ($weeklyDay['groups'] as $groupName => $slots)
                                        <div class="rounded border border-gray-200 overflow-hidden">
                                            <div class="px-4 py-2 bg-gray-50 border-b border-gray-200 font-semibold text-gray-900">
                                                {{ $groupName }}
                                            </div>
                                            <div class="overflow-x-auto">
                                                <table class="min-w-full text-sm">
                                                    <thead class="bg-gray-100">
                                                        <tr>
                                                            <th class="px-3 py-2 text-left">Period</th>
                                                            <th class="px-3 py-2 text-left">Class</th>
                                                            <th class="px-3 py-2 text-left">Section</th>
                                                            <th class="px-3 py-2 text-left">Subject</th>
                                                            <th class="px-3 py-2 text-left">Teacher</th>
                                                            <th class="px-3 py-2 text-left">Type</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($slots as $slot)
                                                            <tr class="border-t">
                                                                <td class="px-3 py-2">
                                                                    {{ $slot->period?->name ?? 'N/A' }}
                                                                    @if ($slot->period)
                                                                        <div class="text-xs text-gray-500">{{ substr($slot->period->start_time, 0, 5) }} - {{ substr($slot->period->end_time, 0, 5) }}</div>
                                                                    @endif
                                                                </td>
                                                                <td class="px-3 py-2">{{ $slot->academicClass?->name ?? 'N/A' }}</td>
                                                                <td class="px-3 py-2">{{ $slot->section?->name ?? 'N/A' }}</td>
                                                                <td class="px-3 py-2">{{ $slot->subject?->name ?? 'Class Teacher' }}</td>
                                                                <td class="px-3 py-2">{{ $slot->teacher?->user?->name ?? $slot->teacher?->name ?? 'N/A' }}</td>
                                                                <td class="px-3 py-2">
                                                                    <span class="inline-flex px-2 py-1 rounded text-xs {{ $slot->slot_type === 'class_teacher' ? 'bg-emerald-100 text-emerald-700' : 'bg-indigo-100 text-indigo-700' }}">
                                                                        {{ $slot->slot_type === 'class_teacher' ? 'Class Teacher' : 'Subject' }}
                                                                    </span>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                        @endforeach
                    @endif
                </div>
            @else
                <div class="bg-white shadow rounded p-6 space-y-5">
                    <h3 class="text-lg font-semibold text-gray-900">Daily Timetable View</h3>

                    @if ($groupedEntries->isEmpty())
                        <p class="text-gray-500 text-sm">No timetable slots found for the selected date/filters.</p>
                    @else
                        @foreach ($groupedEntries as $groupName => $slots)
                            <div class="rounded border border-gray-200 overflow-hidden">
                                <div class="px-4 py-2 bg-gray-50 border-b border-gray-200 font-semibold text-gray-900">
                                    {{ $groupName }}
                                </div>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full text-sm">
                                        <thead class="bg-gray-100">
                                            <tr>
                                                <th class="px-3 py-2 text-left">Period</th>
                                                <th class="px-3 py-2 text-left">Class</th>
                                                <th class="px-3 py-2 text-left">Section</th>
                                                <th class="px-3 py-2 text-left">Subject</th>
                                                <th class="px-3 py-2 text-left">Teacher</th>
                                                <th class="px-3 py-2 text-left">Type</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($slots as $slot)
                                                <tr class="border-t">
                                                    <td class="px-3 py-2">
                                                        {{ $slot->period?->name ?? 'N/A' }}
                                                        @if ($slot->period)
                                                            <div class="text-xs text-gray-500">{{ substr($slot->period->start_time, 0, 5) }} - {{ substr($slot->period->end_time, 0, 5) }}</div>
                                                        @endif
                                                    </td>
                                                    <td class="px-3 py-2">{{ $slot->academicClass?->name ?? 'N/A' }}</td>
                                                    <td class="px-3 py-2">{{ $slot->section?->name ?? 'N/A' }}</td>
                                                    <td class="px-3 py-2">{{ $slot->subject?->name ?? 'Class Teacher' }}</td>
                                                    <td class="px-3 py-2">{{ $slot->teacher?->user?->name ?? $slot->teacher?->name ?? 'N/A' }}</td>
                                                    <td class="px-3 py-2">
                                                        <span class="inline-flex px-2 py-1 rounded text-xs {{ $slot->slot_type === 'class_teacher' ? 'bg-emerald-100 text-emerald-700' : 'bg-indigo-100 text-indigo-700' }}">
                                                            {{ $slot->slot_type === 'class_teacher' ? 'Class Teacher' : 'Subject' }}
                                                        </span>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
            @endif

            @if ($slotsTableReady)
                <div class="bg-white shadow rounded p-6">
                    <h3 class="text-lg font-semibold mb-4">Add Timetable Slot</h3>
                    <form method="POST" action="{{ route('principal.timetable.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
                        @csrf

                        <div>
                            <label class="text-sm text-gray-700">Day</label>
                            <select name="day_of_week" class="w-full rounded border-gray-300" required>
                                @foreach ($dayOptions as $dayValue => $dayLabel)
                                    <option value="{{ $dayValue }}" @selected((int) old('day_of_week', $filters['day_of_week']) === (int) $dayValue)>
                                        {{ $dayLabel }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-sm text-gray-700">Period</label>
                            <select name="period_id" class="w-full rounded border-gray-300" required>
                                <option value="">Select period</option>
                                @foreach ($periods as $period)
                                    <option value="{{ $period->id }}" @selected((int) old('period_id') === $period->id)>
                                        {{ $period->name }} ({{ substr($period->start_time, 0, 5) }}-{{ substr($period->end_time, 0, 5) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-sm text-gray-700">Class</label>
                            <select name="academic_class_id" class="w-full rounded border-gray-300" required>
                                <option value="">Select class</option>
                                @foreach ($classes as $class)
                                    <option value="{{ $class->id }}" @selected((int) old('academic_class_id') === $class->id)>
                                        {{ $class->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-sm text-gray-700">Section</label>
                            <select name="section_id" class="w-full rounded border-gray-300" required>
                                <option value="">Select section</option>
                                @foreach ($sections as $section)
                                    <option value="{{ $section->id }}" @selected((int) old('section_id') === $section->id)>
                                        {{ $section->academicClass?->name }} - {{ $section->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-sm text-gray-700">Type</label>
                            <select name="slot_type" class="w-full rounded border-gray-300" required>
                                <option value="subject" @selected(old('slot_type', 'subject') === 'subject')>Subject Teacher</option>
                                <option value="class_teacher" @selected(old('slot_type') === 'class_teacher')>Class Teacher</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-sm text-gray-700">Subject (optional for class teacher)</label>
                            <select name="subject_id" class="w-full rounded border-gray-300">
                                <option value="">Class teacher slot (no subject)</option>
                                @foreach ($subjects as $subject)
                                    <option value="{{ $subject->id }}" @selected((int) old('subject_id') === $subject->id)>
                                        {{ $subject->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-sm text-gray-700">Teacher</label>
                            <select name="teacher_id" class="w-full rounded border-gray-300" required>
                                <option value="">Select teacher</option>
                                @foreach ($teachers as $teacher)
                                    <option value="{{ $teacher->id }}" @selected((int) old('teacher_id') === $teacher->id)>
                                        {{ $teacher->user?->name ?? $teacher->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-sm text-gray-700">Notes</label>
                            <input type="text" name="notes" value="{{ old('notes') }}" class="w-full rounded border-gray-300" placeholder="Optional">
                        </div>
                        <div class="md:col-span-4">
                            <button class="px-4 py-2 bg-indigo-600 text-white rounded">Save Slot</button>
                        </div>
                    </form>
                </div>

                <div class="bg-white shadow rounded p-6 overflow-x-auto">
                    <h3 class="text-lg font-semibold mb-4">Slots for {{ $dayName }}</h3>
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-3 py-2 text-left">Period</th>
                                <th class="px-3 py-2 text-left">Class</th>
                                <th class="px-3 py-2 text-left">Section</th>
                                <th class="px-3 py-2 text-left">Subject</th>
                                <th class="px-3 py-2 text-left">Teacher</th>
                                <th class="px-3 py-2 text-left">Type</th>
                                <th class="px-3 py-2 text-left">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($entries as $entry)
                                <tr class="border-t">
                                    <td class="px-3 py-2">
                                        {{ $entry->period?->name ?? 'N/A' }}
                                        @if ($entry->period)
                                            <div class="text-xs text-gray-500">{{ substr($entry->period->start_time, 0, 5) }} - {{ substr($entry->period->end_time, 0, 5) }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2">{{ $entry->academicClass?->name ?? 'N/A' }}</td>
                                    <td class="px-3 py-2">{{ $entry->section?->name ?? 'N/A' }}</td>
                                    <td class="px-3 py-2">{{ $entry->subject?->name ?? 'Class Teacher' }}</td>
                                    <td class="px-3 py-2">{{ $entry->teacher?->user?->name ?? $entry->teacher?->name ?? 'N/A' }}</td>
                                    <td class="px-3 py-2">{{ $entry->slot_type === 'class_teacher' ? 'Class Teacher' : 'Subject' }}</td>
                                    <td class="px-3 py-2">
                                        <form method="POST" action="{{ route('principal.timetable.destroy', $entry) }}" onsubmit="return confirm('Delete this timetable slot?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="px-3 py-1 bg-red-600 text-white rounded text-xs">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-3 py-3 text-gray-500">No timetable slots found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    <div class="mt-4">{{ $entries->links() }}</div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
