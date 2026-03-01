<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Principal Panel - Attendance Overview</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Daily Records</p>
                    <p class="text-2xl font-semibold">{{ $analytics['daily'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Weekly Records</p>
                    <p class="text-2xl font-semibold">{{ $analytics['weekly'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Monthly Records</p>
                    <p class="text-2xl font-semibold">{{ $analytics['monthly'] }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Late This Month</p>
                    <p class="text-2xl font-semibold text-amber-600">{{ $analytics['late'] }}</p>
                </div>
            </div>

            <div class="bg-white shadow rounded p-6">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <div>
                        <label class="text-sm text-gray-700">Date</label>
                        <input type="date" name="date" value="{{ $selectedDate }}" class="w-full rounded border-gray-300">
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Class</label>
                        <select name="class_id" class="w-full rounded border-gray-300">
                            <option value="">All classes</option>
                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}" @selected($selectedClassId === $class->id)>
                                    {{ $class->name }} {{ $class->section }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2 flex items-end">
                        <button class="px-4 py-2 bg-indigo-600 text-white rounded">Apply Filters</button>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow rounded p-6 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Date</th>
                            <th class="px-3 py-2 text-left">Class</th>
                            <th class="px-3 py-2 text-left">Student</th>
                            <th class="px-3 py-2 text-left">Status</th>
                            <th class="px-3 py-2 text-left">Marked By</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($records as $record)
                            <tr class="border-t">
                                <td class="px-3 py-2">{{ $record->date->format('Y-m-d') }}</td>
                                <td class="px-3 py-2">{{ $record->schoolClass->name }} {{ $record->schoolClass->section }}</td>
                                <td class="px-3 py-2">{{ $record->student->full_name }}</td>
                                <td class="px-3 py-2 capitalize">{{ $record->status }}</td>
                                <td class="px-3 py-2">{{ $record->teacher->user->name }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-3 py-3 text-gray-500">No attendance records found for selected filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-4">{{ $records->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
