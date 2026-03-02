<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-xl font-semibold text-slate-900">Teacher Reports</h2>
            <a href="{{ route('teacher.reports.create') }}" class="rounded bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                Create Report
            </a>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                <ul class="list-disc ps-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <form method="GET" class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
                <div>
                    <p class="text-sm text-slate-500">Teacher</p>
                    <p class="font-medium text-slate-900">{{ $teacher->user?->name ?? $teacher->name ?? 'N/A' }}</p>
                </div>

                <div class="flex flex-wrap items-end gap-3">
                    <div>
                        <label for="status" class="mb-1 block text-sm text-slate-600">Status</label>
                        <select id="status" name="status" class="w-44 rounded border-slate-300 text-sm">
                            <option value="all" @selected($statusFilter === 'all')>All</option>
                            <option value="draft" @selected($statusFilter === 'draft')>Draft</option>
                            <option value="submitted" @selected($statusFilter === 'submitted')>Submitted</option>
                            <option value="approved" @selected($statusFilter === 'approved')>Approved</option>
                        </select>
                    </div>
                    <button class="rounded bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                        Filter
                    </button>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-slate-600">
                        <tr>
                            <th class="px-4 py-3 font-medium">Date</th>
                            <th class="px-4 py-3 font-medium">Type</th>
                            <th class="px-4 py-3 font-medium">Title</th>
                            <th class="px-4 py-3 font-medium">Class / Subject</th>
                            <th class="px-4 py-3 font-medium">Student</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 font-medium">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($reports as $report)
                            <tr class="align-top">
                                <td class="px-4 py-3 text-slate-700">
                                    {{ optional($report->report_date)->format('Y-m-d') ?? 'N/A' }}
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700">
                                        {{ ucfirst($report->report_type) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-900">{{ $report->title }}</p>
                                    <p class="mt-1 line-clamp-2 text-xs text-slate-500">{{ $report->description }}</p>
                                </td>
                                <td class="px-4 py-3 text-slate-700">
                                    <p>{{ $report->schoolClass?->name ?? 'N/A' }} - {{ $report->section?->name ?? $report->schoolClass?->section ?? 'N/A' }}</p>
                                    <p class="text-xs text-slate-500">{{ $report->subject?->name ?? 'N/A' }}</p>
                                </td>
                                <td class="px-4 py-3 text-slate-700">
                                    @if ($report->student)
                                        <p>{{ $report->student->full_name }}</p>
                                        <p class="text-xs text-slate-500">{{ $report->student->admission_no ?: $report->student->admission_number }}</p>
                                    @else
                                        <span class="text-xs text-slate-400">N/A</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @php
                                        $badgeClass = match ($report->workflow_status) {
                                            'approved' => 'bg-emerald-100 text-emerald-700',
                                            'submitted' => 'bg-amber-100 text-amber-700',
                                            default => 'bg-slate-100 text-slate-700',
                                        };
                                    @endphp
                                    <span class="{{ $badgeClass }} rounded-full px-2 py-1 text-xs font-semibold">
                                        {{ ucfirst($report->workflow_status ?? 'draft') }}
                                    </span>
                                    @if ($report->submitted_at)
                                        <p class="mt-1 text-xs text-slate-500">Submitted: {{ $report->submitted_at->format('Y-m-d H:i') }}</p>
                                    @endif
                                    @if ($report->approved_at)
                                        <p class="text-xs text-slate-500">Approved: {{ $report->approved_at->format('Y-m-d H:i') }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if (($report->workflow_status ?? 'draft') === 'draft')
                                        <form method="POST" action="{{ route('teacher.reports.submit', $report) }}">
                                            @csrf
                                            <button class="rounded bg-indigo-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-indigo-700">
                                                Submit
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">No action</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-6 text-center text-sm text-slate-500">
                                    No reports found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 px-4 py-3">
                {{ $reports->links() }}
            </div>
        </div>
    </div>
</x-app-layout>

