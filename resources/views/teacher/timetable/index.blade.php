<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Teacher Panel - Daily Timetable</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (! $slotsTableReady)
                <div class="bg-amber-100 border border-amber-300 text-amber-800 px-4 py-3 rounded">
                    Timetable slots are not ready yet. Please ask admin to run migrations.
                </div>
            @endif

            <div class="bg-white shadow rounded p-6">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="text-sm text-gray-700">Date</label>
                        <input type="date" name="date" value="{{ $selectedDate->toDateString() }}" class="w-full rounded border-gray-300">
                    </div>
                    <div class="md:col-span-2 flex items-end gap-2">
                        <button class="px-4 py-2 bg-indigo-600 text-white rounded">Load Timetable</button>
                        <a href="{{ route('teacher.timetable.index') }}" class="px-4 py-2 bg-gray-100 border border-gray-300 text-gray-700 rounded">Today</a>
                    </div>
                </form>
                <p class="mt-3 text-sm text-gray-600">
                    Showing timetable for <span class="font-medium">{{ $dayName }}</span> ({{ $selectedDate->toDateString() }}).
                </p>
            </div>

            @if ($isClassTeacher)
                <div class="bg-white shadow rounded p-6 space-y-4">
                    <h3 class="text-lg font-semibold text-gray-900">Class-wise Timetable (Class Teacher)</h3>

                    @if ($classwiseSlots->isEmpty())
                        <p class="text-sm text-gray-500">No class timetable found for your assigned class-teacher sections on this day.</p>
                    @else
                        @foreach ($classwiseSlots as $classLabel => $slots)
                            <div class="rounded border border-gray-200 overflow-hidden">
                                <div class="px-4 py-2 bg-gray-50 border-b border-gray-200 font-semibold text-gray-900">
                                    {{ $classLabel }}
                                </div>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full text-sm">
                                        <thead class="bg-gray-100">
                                            <tr>
                                                <th class="px-3 py-2 text-left">Period</th>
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
                                                    <td class="px-3 py-2">{{ $slot->subject?->name ?? 'Class Teacher' }}</td>
                                                    <td class="px-3 py-2">{{ $slot->teacher?->user?->name ?? $slot->teacher?->name ?? 'N/A' }}</td>
                                                    <td class="px-3 py-2">{{ $slot->slot_type === 'class_teacher' ? 'Class Teacher' : 'Subject' }}</td>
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

            <div class="bg-white shadow rounded p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">
                    {{ $isClassTeacher ? 'My Teacher Timetable' : 'My Daily Timetable' }}
                </h3>

                @if ($ownSlots->isEmpty())
                    <p class="text-sm text-gray-500">No timetable slots assigned to you for this day.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="px-3 py-2 text-left">Period</th>
                                    <th class="px-3 py-2 text-left">Class</th>
                                    <th class="px-3 py-2 text-left">Section</th>
                                    <th class="px-3 py-2 text-left">Subject</th>
                                    <th class="px-3 py-2 text-left">Type</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($ownSlots as $slot)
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
                                        <td class="px-3 py-2">{{ $slot->slot_type === 'class_teacher' ? 'Class Teacher' : 'Subject' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>

