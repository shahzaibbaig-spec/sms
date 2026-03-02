<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Parent Portal - Report Cards</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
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
                        <label class="text-sm text-gray-700">Student</label>
                        <select name="student_id" class="w-full rounded border-gray-300">
                            <option value="">All linked students</option>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}" @selected((int) ($filters['student_id'] ?? 0) === $student->id)>
                                    {{ $student->full_name }} ({{ $student->admission_no ?: $student->admission_number ?: 'N/A' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Term</label>
                        <input
                            type="text"
                            name="term"
                            value="{{ $filters['term'] ?? '' }}"
                            class="w-full rounded border-gray-300"
                            placeholder="Mid / Final / Annual"
                        >
                    </div>
                    <div>
                        <label class="text-sm text-gray-700">Academic Year ID</label>
                        <input
                            type="number"
                            min="1"
                            step="1"
                            name="academic_year_id"
                            value="{{ $filters['academic_year_id'] ?? '' }}"
                            class="w-full rounded border-gray-300"
                            placeholder="e.g. 1"
                        >
                    </div>
                    <div class="flex items-end gap-2">
                        <button class="px-4 py-2 bg-indigo-600 text-white rounded">Apply</button>
                        <a href="{{ route('parent.report-cards.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded">Reset</a>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow rounded p-6 overflow-x-auto">
                <h3 class="text-lg font-semibold mb-4">Published Report Cards</h3>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Student</th>
                            <th class="px-3 py-2 text-left">Term</th>
                            <th class="px-3 py-2 text-left">Academic Year</th>
                            <th class="px-3 py-2 text-left">Class</th>
                            <th class="px-3 py-2 text-left">Percentage</th>
                            <th class="px-3 py-2 text-left">Grade</th>
                            <th class="px-3 py-2 text-left">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reportCards as $reportCard)
                            <tr class="border-t">
                                <td class="px-3 py-2">
                                    <div class="font-medium">{{ $reportCard->student?->full_name ?? 'N/A' }}</div>
                                    <div class="text-xs text-gray-500">
                                        {{ $reportCard->student?->admission_no ?: $reportCard->student?->admission_number ?: 'N/A' }}
                                    </div>
                                </td>
                                <td class="px-3 py-2">{{ $reportCard->term }}</td>
                                <td class="px-3 py-2">{{ $reportCard->academicYear?->name ?? 'N/A' }}</td>
                                <td class="px-3 py-2">
                                    {{ $reportCard->schoolClass?->name ?? 'N/A' }} {{ $reportCard->section?->name ?? '' }}
                                </td>
                                <td class="px-3 py-2">{{ number_format((float) $reportCard->percentage, 2) }}%</td>
                                <td class="px-3 py-2">{{ $reportCard->overall_grade ?: '-' }}</td>
                                <td class="px-3 py-2">
                                    <div class="flex items-center gap-2">
                                        <a
                                            href="{{ route('parent.report-cards.show', $reportCard) }}"
                                            class="px-3 py-1.5 rounded bg-slate-900 text-white text-xs"
                                        >
                                            View
                                        </a>
                                        <a
                                            href="{{ route('reportcards.download', $reportCard) }}"
                                            class="px-3 py-1.5 rounded bg-emerald-600 text-white text-xs"
                                        >
                                            Download PDF
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-3 py-3 text-gray-500">No published report cards found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-4">
                    {{ $reportCards->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

