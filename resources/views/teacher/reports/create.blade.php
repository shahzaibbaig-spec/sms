<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-xl font-semibold text-slate-900">Create Teacher Report</h2>
            <a href="{{ route('teacher.reports.index') }}" class="rounded border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Back to Reports
            </a>
        </div>
    </x-slot>

    <div class="max-w-5xl space-y-6">
        @if ($errors->any())
            <div class="rounded border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                <ul class="list-disc ps-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="rounded-xl border border-slate-200 bg-white p-6">
            <form method="POST" action="{{ route('teacher.reports.store') }}" class="space-y-5">
                @csrf

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Teacher Name</label>
                        <input type="text" value="{{ $teacher->user?->name ?? $teacher->name ?? 'N/A' }}" disabled class="w-full rounded border-slate-300 bg-slate-50 text-sm text-slate-700">
                    </div>
                    <div>
                        <label for="report_date" class="mb-1 block text-sm font-medium text-slate-700">Report Date</label>
                        <input
                            type="date"
                            id="report_date"
                            name="report_date"
                            value="{{ old('report_date', $defaults['date']) }}"
                            required
                            class="w-full rounded border-slate-300 text-sm"
                        >
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="report_type" class="mb-1 block text-sm font-medium text-slate-700">Report Type</label>
                        <select id="report_type" name="report_type" required class="w-full rounded border-slate-300 text-sm">
                            <option value="general" @selected(old('report_type', $defaults['report_type']) === 'general')>General</option>
                            <option value="progress" @selected(old('report_type') === 'progress')>Progress</option>
                            <option value="discipline" @selected(old('report_type') === 'discipline')>Discipline</option>
                        </select>
                    </div>
                    <div>
                        <label for="student_id" class="mb-1 block text-sm font-medium text-slate-700">Related Student (optional)</label>
                        <select id="student_id" name="student_id" class="w-full rounded border-slate-300 text-sm">
                            <option value="">No specific student</option>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}" @selected((int) old('student_id') === (int) $student->id)>
                                    {{ $student->full_name }} ({{ $student->admission_no ?: $student->admission_number }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label for="class_id" class="mb-1 block text-sm font-medium text-slate-700">Class</label>
                        <select id="class_id" name="class_id" required class="w-full rounded border-slate-300 text-sm">
                            <option value="">Select class</option>
                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}" @selected((int) old('class_id', $defaults['class_id']) === (int) $class->id)>
                                    {{ $class->academicClass?->name ?? $class->name }} - {{ $class->sectionModel?->name ?? $class->section ?? 'N/A' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="section_id" class="mb-1 block text-sm font-medium text-slate-700">Section</label>
                        <select id="section_id" name="section_id" required class="w-full rounded border-slate-300 text-sm">
                            <option value="">Select section</option>
                            @foreach ($sections as $section)
                                <option value="{{ $section->id }}" @selected((int) old('section_id', $defaults['section_id']) === (int) $section->id)>
                                    {{ $section->academicClass?->name ?? 'Class' }} - {{ $section->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="subject_id" class="mb-1 block text-sm font-medium text-slate-700">Subject</label>
                        <select id="subject_id" name="subject_id" required class="w-full rounded border-slate-300 text-sm">
                            <option value="">Select subject</option>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}" @selected((int) old('subject_id', $defaults['subject_id']) === (int) $subject->id)>
                                    {{ $subject->name }}{{ $subject->code ? ' ('.$subject->code.')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="title" class="mb-1 block text-sm font-medium text-slate-700">Title</label>
                    <input
                        type="text"
                        id="title"
                        name="title"
                        value="{{ old('title') }}"
                        required
                        maxlength="255"
                        class="w-full rounded border-slate-300 text-sm"
                    >
                </div>

                <div>
                    <label for="description" class="mb-1 block text-sm font-medium text-slate-700">Description</label>
                    <textarea
                        id="description"
                        name="description"
                        rows="6"
                        required
                        class="w-full rounded border-slate-300 text-sm"
                    >{{ old('description') }}</textarea>
                </div>

                <div class="flex items-center justify-end gap-3">
                    <a href="{{ route('teacher.reports.index') }}" class="rounded border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Cancel
                    </a>
                    <button class="rounded bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                        Save Draft
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>

