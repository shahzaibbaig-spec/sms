<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Principal Panel - Marks Oversight</h2>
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
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-3">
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
                    <div>
                        <label class="text-sm text-gray-700">Term</label>
                        <input type="text" name="term" value="{{ $selectedTerm }}" placeholder="e.g. Term 1" class="w-full rounded border-gray-300">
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
                            <th class="px-3 py-2 text-left">Student</th>
                            <th class="px-3 py-2 text-left">Class</th>
                            <th class="px-3 py-2 text-left">Subject</th>
                            <th class="px-3 py-2 text-left">Teacher</th>
                            <th class="px-3 py-2 text-left">Term / Exam</th>
                            <th class="px-3 py-2 text-left">Edit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($marks as $mark)
                            <tr class="border-t align-top">
                                <td class="px-3 py-2">{{ $mark->student->full_name }}</td>
                                <td class="px-3 py-2">{{ $mark->schoolClass->name }} {{ $mark->schoolClass->section }}</td>
                                <td class="px-3 py-2">{{ $mark->subject?->name ?? 'General' }}</td>
                                <td class="px-3 py-2">{{ $mark->teacher->user->name }}</td>
                                <td class="px-3 py-2">{{ $mark->term }} / {{ $mark->exam_name }}</td>
                                <td class="px-3 py-2">
                                    <form method="POST" action="{{ route('principal.marks.update', $mark) }}" class="flex flex-wrap gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="number" step="0.01" name="marks_obtained" value="{{ $mark->marks_obtained }}" class="rounded border-gray-300 text-xs w-24" required>
                                        <input type="number" step="0.01" name="total_marks" value="{{ $mark->total_marks }}" class="rounded border-gray-300 text-xs w-24" required>
                                        <input type="text" name="remarks" value="{{ $mark->remarks }}" class="rounded border-gray-300 text-xs" placeholder="Remarks">
                                        <input type="text" name="reason" class="rounded border-gray-300 text-xs" placeholder="Override reason" required>
                                        <button class="px-3 py-1 bg-indigo-600 text-white rounded text-xs">Save</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-3 py-3 text-gray-500">No marks found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-4">{{ $marks->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
