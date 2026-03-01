<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Teacher Panel - Mark Attendance</h2>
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
                <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="text-sm text-gray-700">Class</label>
                        <select name="class_id" class="w-full rounded border-gray-300">
                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}" @selected($selectedClass && $selectedClass->id === $class->id)>
                                    {{ $class->name }} {{ $class->section }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Date</label>
                        <input type="date" name="date" value="{{ $selectedDate }}" class="w-full rounded border-gray-300">
                    </div>
                    <div class="flex items-end">
                        <button class="px-4 py-2 bg-emerald-600 text-white rounded">Load Students</button>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow rounded p-6">
                @if (! $selectedClass)
                    <p class="text-gray-500">No class assigned to you as class teacher.</p>
                @else
                    <h3 class="text-lg font-semibold mb-4">Attendance for {{ $selectedClass->name }} {{ $selectedClass->section }} ({{ $selectedDate }})</h3>
                    <form method="POST" action="{{ route('teacher.attendance.store') }}">
                        @csrf
                        <input type="hidden" name="school_class_id" value="{{ $selectedClass->id }}">
                        <input type="hidden" name="date" value="{{ $selectedDate }}">

                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead class="bg-gray-100">
                                    <tr>
                                        <th class="px-3 py-2 text-left">Student</th>
                                        <th class="px-3 py-2 text-left">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($selectedClass->students as $student)
                                        <tr class="border-t">
                                            <td class="px-3 py-2">{{ $student->full_name }}</td>
                                            <td class="px-3 py-2">
                                                @php
                                                    $status = $existing[$student->id]->status ?? 'present';
                                                @endphp
                                                <select name="status[{{ $student->id }}]" class="rounded border-gray-300 text-sm">
                                                    <option value="present" @selected($status === 'present')>Present</option>
                                                    <option value="absent" @selected($status === 'absent')>Absent</option>
                                                    <option value="late" @selected($status === 'late')>Late</option>
                                                    <option value="leave" @selected($status === 'leave')>Leave</option>
                                                </select>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="2" class="px-3 py-3 text-gray-500">No students found in this class.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        @if ($selectedClass->students->count() > 0)
                            <div class="mt-4">
                                <button class="px-4 py-2 bg-emerald-600 text-white rounded">Save Attendance</button>
                            </div>
                        @endif
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
