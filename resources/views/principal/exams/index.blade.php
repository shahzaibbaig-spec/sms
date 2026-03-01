<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Principal Panel - Exams & Subject Configuration</h2>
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
                    <h3 class="text-lg font-semibold mb-4">Create / Update Exam</h3>
                    <form method="POST" action="{{ route('principal.exams.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @csrf
                        <input type="text" name="name" placeholder="Exam name (Mid / Final / Preboard)" class="rounded border-gray-300" required>
                        <input type="text" name="term" placeholder="Term (Term 1 / Term 2)" class="rounded border-gray-300" required>
                        <input type="number" name="year" value="{{ now()->year }}" class="rounded border-gray-300" min="2000" max="2100" required>
                        <input type="date" name="start_date" class="rounded border-gray-300">
                        <input type="date" name="end_date" class="rounded border-gray-300 md:col-span-2">
                        <div class="md:col-span-2">
                            <button class="px-4 py-2 bg-indigo-600 text-white rounded">Save Exam</button>
                        </div>
                    </form>
                </div>

                <div class="bg-white shadow rounded p-6">
                    <h3 class="text-lg font-semibold mb-4">Configure Exam Subject</h3>
                    <form method="POST" action="{{ route('principal.exams.subjects.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @csrf
                        <select name="exam_id" class="rounded border-gray-300" required>
                            <option value="">Select exam</option>
                            @foreach ($exams as $exam)
                                <option value="{{ $exam->id }}">{{ $exam->name }} - {{ $exam->term }} {{ $exam->year }}</option>
                            @endforeach
                        </select>
                        <select name="academic_class_id" class="rounded border-gray-300" required>
                            <option value="">Select class</option>
                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}">{{ $class->name }}</option>
                            @endforeach
                        </select>
                        <select name="subject_id" class="rounded border-gray-300" required>
                            <option value="">Select subject</option>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                            @endforeach
                        </select>
                        <input type="number" step="0.01" name="total_marks" value="100" class="rounded border-gray-300" required>
                        <input type="number" step="0.01" name="passing_marks" value="40" class="rounded border-gray-300 md:col-span-2" required>
                        <div class="md:col-span-2">
                            <button class="px-4 py-2 bg-indigo-600 text-white rounded">Save Exam Subject</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="bg-white shadow rounded p-6 overflow-x-auto">
                <h3 class="text-lg font-semibold mb-4">Exam List</h3>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Exam</th>
                            <th class="px-3 py-2 text-left">Term / Year</th>
                            <th class="px-3 py-2 text-left">Date Range</th>
                            <th class="px-3 py-2 text-left">Subjects Configured</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($exams as $exam)
                            <tr class="border-t">
                                <td class="px-3 py-2">{{ $exam->name }}</td>
                                <td class="px-3 py-2">{{ $exam->term }} / {{ $exam->year }}</td>
                                <td class="px-3 py-2">
                                    {{ optional($exam->start_date)->format('Y-m-d') ?? '-' }} to {{ optional($exam->end_date)->format('Y-m-d') ?? '-' }}
                                </td>
                                <td class="px-3 py-2">{{ $exam->examSubjects->count() }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-3 py-3 text-gray-500">No exams configured yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-4">{{ $exams->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
