<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-slate-900">Teacher Reports - Principal Review</h2>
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
            <form method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <label for="status" class="mb-1 block text-sm text-slate-600">Status</label>
                    <select id="status" name="status" class="w-52 rounded border-slate-300 text-sm">
                        <option value="submitted" @selected($statusFilter === 'submitted')>Submitted (Pending)</option>
                        <option value="approved" @selected($statusFilter === 'approved')>Approved</option>
                        <option value="all" @selected($statusFilter === 'all')>All</option>
                    </select>
                </div>
                <button class="rounded bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                    Apply Filter
                </button>
            </form>
        </div>

        <div class="space-y-4">
            @forelse ($reports as $report)
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-lg font-semibold text-slate-900">{{ $report->title }}</h3>
                                @php
                                    $badgeClass = match ($report->workflow_status) {
                                        'approved' => 'bg-emerald-100 text-emerald-700',
                                        default => 'bg-amber-100 text-amber-700',
                                    };
                                @endphp
                                <span class="{{ $badgeClass }} rounded-full px-2 py-1 text-xs font-semibold">
                                    {{ ucfirst($report->workflow_status) }}
                                </span>
                                <span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-medium text-slate-600">
                                    {{ ucfirst($report->report_type) }}
                                </span>
                            </div>

                            <p class="text-sm text-slate-600">
                                Teacher: <span class="font-medium text-slate-800">{{ $report->teacher?->user?->name ?? 'N/A' }}</span>
                                |
                                Date: <span class="font-medium text-slate-800">{{ optional($report->report_date)->format('Y-m-d') ?? 'N/A' }}</span>
                            </p>
                            <p class="text-sm text-slate-600">
                                Class: <span class="font-medium text-slate-800">{{ $report->schoolClass?->name ?? 'N/A' }} - {{ $report->section?->name ?? $report->schoolClass?->section ?? 'N/A' }}</span>
                                |
                                Subject: <span class="font-medium text-slate-800">{{ $report->subject?->name ?? 'N/A' }}</span>
                            </p>
                            @if ($report->student)
                                <p class="text-sm text-slate-600">
                                    Student: <span class="font-medium text-slate-800">{{ $report->student->full_name }}</span>
                                    ({{ $report->student->admission_no ?: $report->student->admission_number }})
                                </p>
                            @endif
                            <p class="whitespace-pre-line text-sm text-slate-700">{{ $report->description }}</p>
                        </div>

                        <div class="w-full max-w-md space-y-3 lg:w-96">
                            @if (($report->workflow_status ?? 'draft') === 'submitted')
                                <form method="POST" action="{{ route('principal.teacher-reports.approve', $report) }}" class="space-y-2 rounded-lg border border-slate-200 bg-slate-50 p-3">
                                    @csrf
                                    <label for="principal_comments_{{ $report->id }}" class="block text-sm font-medium text-slate-700">
                                        Principal Comments
                                    </label>
                                    <textarea
                                        id="principal_comments_{{ $report->id }}"
                                        name="principal_comments"
                                        rows="3"
                                        class="w-full rounded border-slate-300 text-sm"
                                        placeholder="Optional comments for teacher/record"
                                    >{{ old('principal_comments') }}</textarea>
                                    <button class="rounded bg-indigo-600 px-3 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                                        Approve Report
                                    </button>
                                </form>
                            @else
                                <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">
                                    <p class="font-medium">Approved by {{ $report->approvedBy?->name ?? 'Principal' }}</p>
                                    @if ($report->approved_at)
                                        <p class="text-xs">On {{ $report->approved_at->format('Y-m-d H:i') }}</p>
                                    @endif
                                    @if ($report->principal_comments)
                                        <p class="mt-2 whitespace-pre-line">{{ $report->principal_comments }}</p>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                    No teacher reports found for the selected filter.
                </div>
            @endforelse
        </div>

        <div>
            {{ $reports->links() }}
        </div>
    </div>
</x-app-layout>

