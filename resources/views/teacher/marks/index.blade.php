<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Teacher Panel - Marks Entry</h2>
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
                    <div class="md:col-span-2 flex items-end">
                        <button class="px-4 py-2 bg-emerald-600 text-white rounded">Load</button>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow rounded p-6">
                @if (! $selectedClass)
                    <p class="text-gray-500">No class assigned to you as class teacher.</p>
                @else
                    <h3 class="text-lg font-semibold mb-4">Add Mark ({{ $selectedClass->name }} {{ $selectedClass->section }})</h3>
                    <form method="POST" action="{{ route('teacher.marks.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        @csrf
                        <input type="hidden" name="school_class_id" value="{{ $selectedClass->id }}">
                        <select name="student_id" class="rounded border-gray-300" required>
                            <option value="">Select student</option>
                            @foreach ($selectedClass->students as $student)
                                <option value="{{ $student->id }}">{{ $student->full_name }}</option>
                            @endforeach
                        </select>
                        <select name="subject_id" class="rounded border-gray-300">
                            <option value="">General</option>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                            @endforeach
                        </select>
                        <select name="exam_id" class="rounded border-gray-300">
                            <option value="">No exam config</option>
                            @foreach ($exams as $exam)
                                <option value="{{ $exam->id }}">{{ $exam->name }} - {{ $exam->term }} {{ $exam->year }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="term" placeholder="Term (e.g. Term 1)" class="rounded border-gray-300" required>
                        <input type="text" name="exam_name" placeholder="Exam name" class="rounded border-gray-300" required>
                        <input type="number" step="0.01" name="marks_obtained" placeholder="Marks obtained" class="rounded border-gray-300" required>
                        <input type="number" step="0.01" name="total_marks" value="100" class="rounded border-gray-300" required>
                        <input type="text" name="remarks" placeholder="Remarks" class="rounded border-gray-300">
                        <div class="md:col-span-3">
                            <button class="px-4 py-2 bg-emerald-600 text-white rounded">Save Mark</button>
                        </div>
                    </form>
                @endif
            </div>

            <div class="bg-white shadow rounded p-6 overflow-x-auto">
                <h3 class="text-lg font-semibold mb-4">Your Marks</h3>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Student</th>
                            <th class="px-3 py-2 text-left">Subject</th>
                            <th class="px-3 py-2 text-left">Term / Exam</th>
                            <th class="px-3 py-2 text-left">Edit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($selectedClass && $marks->count() > 0)
                            @foreach ($marks as $mark)
                                <tr class="border-t">
                                    <td class="px-3 py-2">{{ $mark->student->full_name }}</td>
                                    <td class="px-3 py-2">{{ $mark->subject?->name ?? 'General' }}</td>
                                    <td class="px-3 py-2">{{ $mark->term }} / {{ $mark->exam_name }}</td>
                                    <td class="px-3 py-2">
                                        @if ($mark->is_locked)
                                            <span class="text-xs text-red-600 font-semibold">Locked by principal</span>
                                        @else
                                            <form method="POST" action="{{ route('teacher.marks.update', $mark) }}" class="flex gap-2 flex-wrap">
                                                @csrf
                                                @method('PATCH')
                                                <input type="number" step="0.01" name="marks_obtained" value="{{ $mark->marks_obtained }}" class="rounded border-gray-300 text-xs w-24" required>
                                                <input type="number" step="0.01" name="total_marks" value="{{ $mark->total_marks }}" class="rounded border-gray-300 text-xs w-24" required>
                                                <input type="text" name="remarks" value="{{ $mark->remarks }}" class="rounded border-gray-300 text-xs" placeholder="Remarks">
                                                <button class="px-3 py-1 bg-indigo-600 text-white rounded text-xs">Update</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="4" class="px-3 py-3 text-gray-500">No marks available.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>

                @if ($selectedClass && method_exists($marks, 'links'))
                    <div class="mt-4">{{ $marks->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
