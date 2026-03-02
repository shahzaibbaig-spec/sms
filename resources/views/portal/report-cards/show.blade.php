<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Parent Portal - Report Card</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow rounded p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-sm text-gray-500">Student</p>
                        <p class="text-2xl font-semibold text-gray-900">{{ $reportCard->student?->full_name ?? 'N/A' }}</p>
                        <p class="text-sm text-gray-500 mt-1">
                            Admission: {{ $reportCard->student?->admission_no ?: $reportCard->student?->admission_number ?: 'N/A' }}
                        </p>
                        <p class="text-sm text-gray-500">
                            Class: {{ $reportCard->schoolClass?->name ?? 'N/A' }} {{ $reportCard->section?->name ?? '' }}
                        </p>
                        <p class="text-sm text-gray-500">
                            Term: {{ $reportCard->term }} | Academic Year: {{ $reportCard->academicYear?->name ?? 'N/A' }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('parent.report-cards.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded">
                            Back
                        </a>
                        <a href="{{ route('reportcards.download', $reportCard) }}" class="px-4 py-2 bg-emerald-600 text-white rounded">
                            Download PDF
                        </a>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Total Marks</p>
                    <p class="text-2xl font-semibold text-gray-900">{{ number_format((float) $reportCard->total_marks, 2) }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Obtained Marks</p>
                    <p class="text-2xl font-semibold text-indigo-700">{{ number_format((float) $reportCard->obtained_marks, 2) }}</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Percentage</p>
                    <p class="text-2xl font-semibold text-emerald-700">{{ number_format((float) $reportCard->percentage, 2) }}%</p>
                </div>
                <div class="bg-white shadow rounded p-4">
                    <p class="text-sm text-gray-500">Grade</p>
                    <p class="text-2xl font-semibold text-slate-900">{{ $reportCard->overall_grade ?: '-' }}</p>
                </div>
            </div>

            <div class="bg-white shadow rounded p-6 overflow-x-auto">
                <h3 class="text-lg font-semibold mb-4">Subject-wise Performance</h3>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Subject</th>
                            <th class="px-3 py-2 text-left">Total</th>
                            <th class="px-3 py-2 text-left">Obtained</th>
                            <th class="px-3 py-2 text-left">Percentage</th>
                            <th class="px-3 py-2 text-left">Grade</th>
                            <th class="px-3 py-2 text-left">Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reportCard->reportCardSubjects as $subjectRow)
                            <tr class="border-t">
                                <td class="px-3 py-2">
                                    {{ $subjectRow->subject?->name ?? 'N/A' }}
                                    @if (! empty($subjectRow->subject?->code))
                                        <span class="text-xs text-gray-500">({{ $subjectRow->subject->code }})</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2">{{ number_format((float) $subjectRow->total_marks, 2) }}</td>
                                <td class="px-3 py-2">{{ number_format((float) $subjectRow->obtained_marks, 2) }}</td>
                                <td class="px-3 py-2">{{ number_format((float) $subjectRow->percentage, 2) }}%</td>
                                <td class="px-3 py-2">{{ $subjectRow->grade ?: '-' }}</td>
                                <td class="px-3 py-2">{{ $subjectRow->remarks ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-3 py-3 text-gray-500">No subject data available.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white shadow rounded p-6">
                    <h3 class="text-lg font-semibold mb-3">Attendance</h3>
                    <p class="text-sm text-gray-500">Attendance Percentage</p>
                    <p class="text-2xl font-semibold text-slate-900">
                        {{ $reportCard->attendance_percentage !== null ? number_format((float) $reportCard->attendance_percentage, 2).'%' : 'N/A' }}
                    </p>
                </div>
                <div class="bg-white shadow rounded p-6 space-y-4">
                    <div>
                        <h3 class="text-lg font-semibold">Teacher Remark</h3>
                        <p class="mt-1 text-sm text-gray-700">{{ $reportCard->teacher_remark ?: 'No remark provided.' }}</p>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold">Principal Remark</h3>
                        <p class="mt-1 text-sm text-gray-700">{{ $reportCard->principal_remark ?: 'No remark provided.' }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

