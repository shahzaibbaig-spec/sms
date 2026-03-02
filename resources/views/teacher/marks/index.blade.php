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
                <h3 class="text-lg font-semibold mb-4">Marks Filters</h3>
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <div>
                        <label class="text-sm text-gray-700">Class</label>
                        <select name="class_id" class="w-full rounded border-gray-300" required>
                            <option value="">Select class</option>
                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}" @selected($selectedClass && $selectedClass->id === $class->id)>
                                    {{ $class->name }} {{ $class->section }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Subject (Assigned)</label>
                        <select name="subject_id" class="w-full rounded border-gray-300" @disabled($subjects->isEmpty())>
                            <option value="">Select subject</option>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}" @selected($selectedSubjectId === $subject->id)>
                                    {{ $subject->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Exam Type</label>
                        <select name="exam_id" class="w-full rounded border-gray-300" @disabled($exams->isEmpty())>
                            <option value="">Select exam</option>
                            @foreach ($exams as $exam)
                                <option value="{{ $exam->id }}" @selected($selectedExamId === $exam->id)>
                                    {{ $exam->name }} ({{ $exam->year }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button class="px-4 py-2 bg-emerald-600 text-white rounded">Load Students</button>
                    </div>
                </form>

                <div class="mt-4 text-sm text-gray-600">
                    <span class="font-medium">Default exam types:</span>
                    {{ implode(', ', $defaultExamNames) }}
                </div>
            </div>

            @if (! $selectedClass)
                <div class="bg-white shadow rounded p-6">
                    <p class="text-gray-500">No class assigned to you for marks entry.</p>
                </div>
            @elseif ($subjects->isEmpty())
                <div class="bg-white shadow rounded p-6">
                    <p class="text-gray-700">No subject assignment found for <span class="font-semibold">{{ $selectedClass->name }} {{ $selectedClass->section }}</span>. Ask principal to assign subject(s) to you.</p>
                </div>
            @elseif ($exams->isEmpty())
                <div class="bg-white shadow rounded p-6 space-y-4">
                    <p class="text-gray-700">No exam is configured for the selected class/subject yet.</p>
                    <form method="POST" action="{{ route('teacher.marks.exam-request') }}" class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        @csrf
                        <input type="hidden" name="school_class_id" value="{{ $selectedClass->id }}">
                        <input type="text" name="requested_exam_name" placeholder="Requested exam name" class="rounded border-gray-300" required>
                        <input type="text" name="reason" placeholder="Reason (optional)" class="rounded border-gray-300">
                        <button class="px-4 py-2 bg-indigo-600 text-white rounded">Request Principal to Create Exam</button>
                    </form>
                </div>
            @else
                <div class="bg-white shadow rounded p-6 space-y-6">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-semibold">Enter Marks - {{ $selectedClass->name }} {{ $selectedClass->section }}</h3>
                            <p class="text-sm text-gray-600">
                                Subject: <span class="font-medium">{{ $selectedSubject?->name ?? '-' }}</span> |
                                Exam: <span class="font-medium">{{ $selectedExam?->name ?? '-' }}</span>
                                @if ($selectedExam?->is_locked)
                                    <span class="text-red-600 font-semibold">(Locked)</span>
                                @endif
                            </p>
                        </div>
                        <form method="POST" action="{{ route('teacher.marks.exam-request') }}" class="flex flex-col md:flex-row gap-2">
                            @csrf
                            <input type="hidden" name="school_class_id" value="{{ $selectedClass->id }}">
                            <input type="text" name="requested_exam_name" placeholder="New exam request" class="rounded border-gray-300 text-sm" required>
                            <button class="px-3 py-2 bg-indigo-600 text-white rounded text-sm">Request Principal</button>
                        </form>
                    </div>

                    <form method="POST" action="{{ route('teacher.marks.store') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="school_class_id" value="{{ $selectedClass->id }}">
                        <input type="hidden" name="subject_id" value="{{ $selectedSubjectId }}">
                        <input type="hidden" name="exam_id" value="{{ $selectedExamId }}">

                        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                            <div>
                                <label class="text-sm text-gray-700">Total Marks (applies to all students)</label>
                                @php
                                    $prefilledTotal = optional($existingMarks->first())->total_marks ?? 100;
                                @endphp
                                <input type="number" step="0.01" name="total_marks" value="{{ old('total_marks', $prefilledTotal) }}" class="w-full rounded border-gray-300" required>
                            </div>
                            <div class="md:col-span-3 flex items-end">
                                <button
                                    type="submit"
                                    class="px-4 py-2 bg-emerald-600 text-white rounded"
                                    @disabled($selectedExam?->is_locked)
                                >
                                    Save Marks
                                </button>
                            </div>
                        </div>

                        <div class="overflow-x-auto border rounded">
                            <table class="min-w-full text-sm">
                                <thead class="bg-gray-100">
                                    <tr>
                                        <th class="px-3 py-2 text-left">Roll No</th>
                                        <th class="px-3 py-2 text-left">Admission No</th>
                                        <th class="px-3 py-2 text-left">Student Name</th>
                                        <th class="px-3 py-2 text-left">Obtained Marks</th>
                                        <th class="px-3 py-2 text-left">Remarks</th>
                                        <th class="px-3 py-2 text-left">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($students as $student)
                                        @php
                                            $existing = $existingMarks->get($student->id);
                                            $locked = (bool) ($existing?->is_locked);
                                            $oldObtained = old('entries.'.$student->id.'.obtained_marks');
                                            $oldRemarks = old('entries.'.$student->id.'.remarks');
                                        @endphp
                                        <tr class="border-t">
                                            <td class="px-3 py-2">{{ $rollNumbers->get((int) $student->id) ?? '-' }}</td>
                                            <td class="px-3 py-2">{{ $student->admission_no ?: $student->admission_number ?: '-' }}</td>
                                            <td class="px-3 py-2">{{ $student->full_name }}</td>
                                            <td class="px-3 py-2">
                                                <input
                                                    type="number"
                                                    step="0.01"
                                                    min="0"
                                                    name="entries[{{ $student->id }}][obtained_marks]"
                                                    value="{{ $oldObtained ?? ($existing?->obtained_marks ?? $existing?->marks_obtained) }}"
                                                    class="w-32 rounded border-gray-300"
                                                    @disabled($locked || $selectedExam?->is_locked)
                                                >
                                            </td>
                                            <td class="px-3 py-2">
                                                <input
                                                    type="text"
                                                    name="entries[{{ $student->id }}][remarks]"
                                                    value="{{ $oldRemarks ?? ($existing?->remarks ?? '') }}"
                                                    class="w-full rounded border-gray-300"
                                                    @disabled($locked || $selectedExam?->is_locked)
                                                >
                                            </td>
                                            <td class="px-3 py-2">
                                                @if ($selectedExam?->is_locked)
                                                    <span class="text-xs font-semibold text-red-600">Exam Locked</span>
                                                @elseif ($locked)
                                                    <span class="text-xs font-semibold text-red-600">Locked by Principal</span>
                                                @elseif ($existing)
                                                    <span class="text-xs font-semibold text-emerald-600">Existing</span>
                                                @else
                                                    <span class="text-xs text-gray-500">New</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="px-3 py-3 text-gray-500">No students found for selected class.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>

