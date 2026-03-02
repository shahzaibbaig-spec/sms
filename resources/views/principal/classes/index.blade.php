<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Principal Panel - Academic Structure</h2>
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

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                <div class="bg-white shadow rounded p-6">
                    <h3 class="text-lg font-semibold mb-4">Add Class + Section</h3>
                    <form method="POST" action="{{ route('principal.classes.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @csrf
                        <input type="text" name="name" placeholder="Class name (e.g. Grade 6)" class="rounded border-gray-300 md:col-span-2" required>
                        <input type="text" name="section" placeholder="Section (A/B/C)" class="rounded border-gray-300">
                        <select name="class_teacher_id" class="rounded border-gray-300">
                            <option value="">Assign class teacher</option>
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}">{{ $teacher->user->name }} ({{ $teacher->employee_id }})</option>
                            @endforeach
                        </select>
                        <input type="text" name="default_subject" placeholder="Optional first subject" class="rounded border-gray-300 md:col-span-2">
                        <div class="md:col-span-2">
                            <button class="px-4 py-2 bg-indigo-600 text-white rounded">Add Class</button>
                        </div>
                    </form>
                </div>

                <div class="bg-white shadow rounded p-6">
                    <h3 class="text-lg font-semibold mb-4">Add Section to Existing Class</h3>
                    <form method="POST" action="{{ route('principal.classes.sections.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @csrf
                        <select name="academic_class_id" class="rounded border-gray-300" required>
                            <option value="">Select class</option>
                            @foreach ($academicClasses as $academicClass)
                                <option value="{{ $academicClass->id }}">{{ $academicClass->name }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="name" placeholder="Section (A/B/C)" class="rounded border-gray-300" required>
                        <div class="md:col-span-2">
                            <button class="px-4 py-2 bg-indigo-600 text-white rounded">Add Section</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="bg-white shadow rounded p-6">
                <h3 class="text-lg font-semibold mb-2">Teacher Role Assignment</h3>
                <p class="text-sm text-gray-600 mb-4">
                    Assign a teacher as class teacher for morning attendance, subject teacher for lessons, or both roles together.
                </p>
                <form method="POST" action="{{ route('principal.classes.role-assignments.store') }}" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                    @csrf
                    <select name="teacher_id" class="rounded border-gray-300" required>
                        <option value="">Teacher</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}">{{ $teacher->user->name }} ({{ $teacher->employee_id }})</option>
                        @endforeach
                    </select>
                    <select name="academic_class_id" class="rounded border-gray-300" required>
                        <option value="">Class</option>
                        @foreach ($academicClasses as $academicClass)
                            <option value="{{ $academicClass->id }}">{{ $academicClass->name }}</option>
                        @endforeach
                    </select>
                    <select name="section_id" class="rounded border-gray-300" required>
                        <option value="">Section</option>
                        @foreach ($sections as $section)
                            <option value="{{ $section->id }}">{{ $section->academicClass->name }} - {{ $section->name }}</option>
                        @endforeach
                    </select>
                    <select name="subject_id" class="rounded border-gray-300 md:col-span-2 xl:col-span-1">
                        <option value="">Subject (required only for subject role)</option>
                        @foreach ($subjects as $subject)
                            <option value="{{ $subject->id }}">{{ $subject->name }} ({{ $subject->schoolClass->name }} {{ $subject->schoolClass->section }})</option>
                        @endforeach
                    </select>
                    <label class="flex items-center gap-2 rounded border border-gray-200 px-3 py-2 text-sm text-gray-700">
                        <input type="checkbox" name="assign_as_class_teacher" value="1" class="rounded border-gray-300 text-indigo-600">
                        Class teacher (morning attendance)
                    </label>
                    <label class="flex items-center gap-2 rounded border border-gray-200 px-3 py-2 text-sm text-gray-700">
                        <input type="checkbox" name="assign_as_subject_teacher" value="1" class="rounded border-gray-300 text-indigo-600">
                        Subject teacher
                    </label>
                    <div class="md:col-span-2 xl:col-span-3">
                        <button class="px-4 py-2 bg-indigo-600 text-white rounded">Save Teacher Roles</button>
                    </div>
                </form>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                <div class="bg-white shadow rounded p-6">
                    <h3 class="text-lg font-semibold mb-4">Assign Teacher to Subject</h3>
                    <form method="POST" action="{{ route('principal.classes.assignments.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @csrf
                        <select name="teacher_id" class="rounded border-gray-300" required>
                            <option value="">Teacher</option>
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}">{{ $teacher->user->name }}</option>
                            @endforeach
                        </select>
                        <select name="academic_class_id" class="rounded border-gray-300" required>
                            <option value="">Class</option>
                            @foreach ($academicClasses as $academicClass)
                                <option value="{{ $academicClass->id }}">{{ $academicClass->name }}</option>
                            @endforeach
                        </select>
                        <select name="section_id" class="rounded border-gray-300" required>
                            <option value="">Section</option>
                            @foreach ($sections as $section)
                                <option value="{{ $section->id }}">{{ $section->academicClass->name }} - {{ $section->name }}</option>
                            @endforeach
                        </select>
                        <select name="subject_id" class="rounded border-gray-300" required>
                            <option value="">Subject</option>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}">{{ $subject->name }} ({{ $subject->schoolClass->name }} {{ $subject->schoolClass->section }})</option>
                            @endforeach
                        </select>
                        <div class="md:col-span-2">
                            <button class="px-4 py-2 bg-indigo-600 text-white rounded">Save Assignment</button>
                        </div>
                    </form>
                </div>

                <div class="bg-white shadow rounded p-6">
                    <h3 class="text-lg font-semibold mb-4">Assign Class Teacher</h3>
                    <form method="POST" action="{{ route('principal.classes.class-teachers.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @csrf
                        <select name="teacher_id" class="rounded border-gray-300" required>
                            <option value="">Teacher</option>
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}">{{ $teacher->user->name }}</option>
                            @endforeach
                        </select>
                        <select name="academic_class_id" class="rounded border-gray-300" required>
                            <option value="">Class</option>
                            @foreach ($academicClasses as $academicClass)
                                <option value="{{ $academicClass->id }}">{{ $academicClass->name }}</option>
                            @endforeach
                        </select>
                        <select name="section_id" class="rounded border-gray-300 md:col-span-2" required>
                            <option value="">Section</option>
                            @foreach ($sections as $section)
                                <option value="{{ $section->id }}">{{ $section->academicClass->name }} - {{ $section->name }}</option>
                            @endforeach
                        </select>
                        <div class="md:col-span-2">
                            <button class="px-4 py-2 bg-indigo-600 text-white rounded">Set Class Teacher</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="bg-white shadow rounded p-6">
                <h3 class="text-lg font-semibold mb-4">Add Subject to Class</h3>
                <form method="POST" action="{{ route('principal.classes.subjects.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    @csrf
                    <select name="school_class_id" class="rounded border-gray-300" required>
                        <option value="">Class</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}">{{ $class->name }} {{ $class->section }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="name" placeholder="Subject name" class="rounded border-gray-300" required>
                    <input type="text" name="code" placeholder="Code" class="rounded border-gray-300">
                    <select name="teacher_id" class="rounded border-gray-300">
                        <option value="">Subject teacher</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}">{{ $teacher->user->name }}</option>
                        @endforeach
                    </select>
                    <div class="md:col-span-4">
                        <button class="px-4 py-2 bg-indigo-600 text-white rounded">Save Subject</button>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow rounded p-6 overflow-x-auto">
                <h3 class="text-lg font-semibold mb-4">Current Classes</h3>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Class</th>
                            <th class="px-3 py-2 text-left">Section</th>
                            <th class="px-3 py-2 text-left">Mapped Academic Class</th>
                            <th class="px-3 py-2 text-left">Class Teacher</th>
                            <th class="px-3 py-2 text-left">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($classes as $class)
                            <tr class="border-t">
                                <td class="px-3 py-2">{{ $class->name }}</td>
                                <td class="px-3 py-2">{{ $class->section }}</td>
                                <td class="px-3 py-2">{{ $class->academicClass?->name }} {{ $class->sectionModel?->name }}</td>
                                <td class="px-3 py-2">{{ $class->classTeacher?->user?->name ?? 'Not assigned' }}</td>
                                <td class="px-3 py-2">
                                    <form method="POST" action="{{ route('principal.classes.destroy', $class) }}" onsubmit="return confirm('Delete this class?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="px-3 py-1 bg-red-600 text-white rounded text-xs">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-3 py-3 text-gray-500">No classes found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                <div class="bg-white shadow rounded p-6 overflow-x-auto">
                    <h3 class="text-lg font-semibold mb-4">Recent Subject Assignments</h3>
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-3 py-2 text-left">Teacher</th>
                                <th class="px-3 py-2 text-left">Class/Section</th>
                                <th class="px-3 py-2 text-left">Subject</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($teacherAssignments as $assignment)
                                <tr class="border-t">
                                    <td class="px-3 py-2">{{ $assignment->teacher->user->name }}</td>
                                    <td class="px-3 py-2">{{ $assignment->academicClass->name }} - {{ $assignment->section->name }}</td>
                                    <td class="px-3 py-2">{{ $assignment->subject->name }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-3 py-3 text-gray-500">No assignments yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="bg-white shadow rounded p-6 overflow-x-auto">
                    <h3 class="text-lg font-semibold mb-4">Class Teacher Assignments</h3>
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-3 py-2 text-left">Teacher</th>
                                <th class="px-3 py-2 text-left">Class/Section</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($classTeacherAssignments as $assignment)
                                <tr class="border-t">
                                    <td class="px-3 py-2">{{ $assignment->teacher->user->name }}</td>
                                    <td class="px-3 py-2">{{ $assignment->academicClass->name }} - {{ $assignment->section->name }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="px-3 py-3 text-gray-500">No class teachers assigned.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
