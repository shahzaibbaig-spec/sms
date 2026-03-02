<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Admin Panel - Attendance Viewer</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow rounded p-6">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-6 gap-3">
                    <div>
                        <label class="text-sm text-gray-700">Date From</label>
                        <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="w-full rounded border-gray-300">
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Date To</label>
                        <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="w-full rounded border-gray-300">
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Class</label>
                        <select name="class_id" class="w-full rounded border-gray-300">
                            <option value="">All classes</option>
                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}" @selected((int) ($filters['class_id'] ?? 0) === $class->id)>
                                    {{ $class->name }} {{ $class->section }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Section</label>
                        <select name="section_id" class="w-full rounded border-gray-300">
                            <option value="">All sections</option>
                            @foreach ($sections as $section)
                                <option value="{{ $section->id }}" @selected((int) ($filters['section_id'] ?? 0) === $section->id)>
                                    {{ $section->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Teacher</label>
                        <select name="teacher_id" class="w-full rounded border-gray-300">
                            <option value="">All teachers</option>
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}" @selected((int) ($filters['teacher_id'] ?? 0) === $teacher->id)>
                                    {{ $teacher->user?->name ?? $teacher->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Status</label>
                        <select name="status" class="w-full rounded border-gray-300">
                            <option value="">All</option>
                            @foreach (['draft', 'submitted', 'locked'] as $status)
                                <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-6 flex items-end gap-2">
                        <button class="px-4 py-2 bg-indigo-600 text-white rounded">Apply Filters</button>
                        <a href="{{ route('admin.attendance.index') }}" class="px-4 py-2 bg-gray-100 border border-gray-300 text-gray-700 rounded">Reset</a>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow rounded p-6 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Date</th>
                            <th class="px-3 py-2 text-left">Class</th>
                            <th class="px-3 py-2 text-left">Section</th>
                            <th class="px-3 py-2 text-left">Period</th>
                            <th class="px-3 py-2 text-left">Subject</th>
                            <th class="px-3 py-2 text-left">Records</th>
                            <th class="px-3 py-2 text-left">Status</th>
                            <th class="px-3 py-2 text-left">Teacher</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sessions as $session)
                            <tr class="border-t">
                                <td class="px-3 py-2">{{ optional($session->attendance_date ?? $session->date)->format('Y-m-d') ?? 'N/A' }}</td>
                                <td class="px-3 py-2">{{ $session->schoolClass?->name ?? 'N/A' }}</td>
                                <td class="px-3 py-2">{{ $session->section?->name ?? $session->schoolClass?->section ?? 'N/A' }}</td>
                                <td class="px-3 py-2">{{ $session->period?->name ?? 'N/A' }}</td>
                                <td class="px-3 py-2">{{ $session->subject?->name ?? 'General' }}</td>
                                <td class="px-3 py-2">{{ $session->records_count }}</td>
                                <td class="px-3 py-2 capitalize">{{ $session->status ?? 'draft' }}</td>
                                <td class="px-3 py-2">{{ $session->teacher?->user?->name ?? 'N/A' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-3 py-3 text-gray-500">No attendance sessions found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-4">{{ $sessions->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
