<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Teacher Panel - Attendance Sessions</h2>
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
                        <label class="text-sm text-gray-700">Date</label>
                        <input type="date" name="date" value="{{ $attendanceDate }}" class="w-full rounded border-gray-300">
                    </div>
                    <div class="md:col-span-2 flex items-end gap-2">
                        <button class="px-4 py-2 bg-emerald-600 text-white rounded">Load Sessions</button>
                        <a href="{{ route('teacher.attendance.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded">Today</a>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow rounded p-6">
                <h3 class="text-lg font-semibold mb-4">Today's Assigned Sessions</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-3 py-2 text-left">Class</th>
                                <th class="px-3 py-2 text-left">Section</th>
                                <th class="px-3 py-2 text-left">Period</th>
                                <th class="px-3 py-2 text-left">Subject</th>
                                <th class="px-3 py-2 text-left">Status</th>
                                <th class="px-3 py-2 text-left">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($sessions as $session)
                                <tr class="border-t">
                                    <td class="px-3 py-2">{{ $session->schoolClass?->name ?? 'N/A' }}</td>
                                    <td class="px-3 py-2">{{ $session->section?->name ?? $session->schoolClass?->section ?? 'N/A' }}</td>
                                    <td class="px-3 py-2">
                                        @if ($session->period)
                                            {{ $session->period->name }} ({{ substr($session->period->start_time, 0, 5) }}-{{ substr($session->period->end_time, 0, 5) }})
                                        @else
                                            N/A
                                        @endif
                                    </td>
                                    <td class="px-3 py-2">{{ $session->subject?->name ?? 'General' }}</td>
                                    <td class="px-3 py-2 capitalize">{{ $session->status ?? 'draft' }}</td>
                                    <td class="px-3 py-2">
                                        <a href="{{ route('teacher.attendance.show', $session) }}" class="px-3 py-1 bg-emerald-600 text-white rounded text-xs">
                                            Open Roster
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-3 py-3 text-gray-500">No sessions found for {{ $attendanceDate }}.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white shadow rounded p-6">
                <div class="mb-4">
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $attendanceMode === 'period_wise' ? 'bg-indigo-100 text-indigo-700' : 'bg-emerald-100 text-emerald-700' }}">
                        Attendance Mode: {{ $attendanceMode === 'period_wise' ? 'Period-wise' : 'Morning-only' }}
                    </span>
                </div>

                <h3 class="text-lg font-semibold mb-2">Start Attendance</h3>
                <p class="text-sm text-gray-600 mb-5">
                    @if ($attendanceMode === 'period_wise')
                        Principal has enabled period-wise attendance. Morning attendance start is currently disabled.
                    @else
                        Principal has enabled morning-only attendance (default). Subject-wise attendance start is currently disabled.
                    @endif
                </p>

                <div class="space-y-5">
                    @if ($attendanceMode === 'morning')
                        <div>
                            <h4 class="text-sm font-semibold text-gray-900 mb-2">Morning Attendance (Class Teacher)</h4>
                            @if (! $morningPeriod)
                                <p class="text-gray-500 text-sm">No periods configured yet. Ask admin to create periods first.</p>
                            @elseif ($quickStarts->isEmpty())
                                <p class="text-gray-500 text-sm">Morning attendance is already started for all your class-teacher sections.</p>
                            @else
                                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                                    @foreach ($quickStarts as $slot)
                                        <form method="POST" action="{{ route('teacher.attendance.start') }}" class="rounded border border-gray-200 p-3 hover:bg-gray-50">
                                            @csrf
                                            <input type="hidden" name="date" value="{{ $slot['payload']['date'] }}">
                                            <input type="hidden" name="class_id" value="{{ $slot['payload']['class_id'] }}">
                                            <input type="hidden" name="section_id" value="{{ $slot['payload']['section_id'] }}">
                                            <input type="hidden" name="period_id" value="{{ $slot['payload']['period_id'] }}">

                                            <p class="font-medium text-gray-900">{{ $slot['class']->name }} {{ $slot['class']->section }}</p>
                                            <p class="text-sm text-gray-600 mb-3">
                                                {{ $slot['period']->name }} ({{ substr($slot['period']->start_time, 0, 5) }}-{{ substr($slot['period']->end_time, 0, 5) }})
                                            </p>
                                            <button type="submit" class="px-3 py-1 bg-emerald-600 text-white rounded text-xs">
                                                Start Morning Attendance
                                            </button>
                                        </form>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @else
                        <div>
                            <h4 class="text-sm font-semibold text-gray-900 mb-2">Period-wise Subject Attendance</h4>
                            @if ($periods->isEmpty())
                                <p class="text-gray-500 text-sm">No periods configured yet. Ask admin to create periods first.</p>
                            @elseif ($subjectStartOptions->isEmpty())
                                <p class="text-gray-500 text-sm">No subject-teacher assignments found for your account.</p>
                            @else
                                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                                    @foreach ($subjectStartOptions as $option)
                                        <form method="POST" action="{{ route('teacher.attendance.start') }}" class="rounded border border-gray-200 p-3 hover:bg-gray-50 space-y-2">
                                            @csrf
                                            <input type="hidden" name="date" value="{{ $option['payload']['date'] }}">
                                            <input type="hidden" name="class_id" value="{{ $option['payload']['class_id'] }}">
                                            <input type="hidden" name="section_id" value="{{ $option['payload']['section_id'] }}">
                                            <input type="hidden" name="subject_id" value="{{ $option['payload']['subject_id'] }}">

                                            <p class="font-medium text-gray-900">{{ $option['class']->name }} {{ $option['class']->section }}</p>
                                            <p class="text-sm text-gray-700">{{ $option['subject']->name }}</p>
                                            <div>
                                                <label class="text-xs text-gray-600">Period</label>
                                                <select name="period_id" class="w-full rounded border-gray-300 text-sm" required>
                                                    @foreach ($periods as $period)
                                                        <option value="{{ $period->id }}">
                                                            {{ $period->name }} ({{ substr($period->start_time, 0, 5) }}-{{ substr($period->end_time, 0, 5) }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <button type="submit" class="px-3 py-1 bg-indigo-600 text-white rounded text-xs">
                                                Start Subject Attendance
                                            </button>
                                        </form>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
