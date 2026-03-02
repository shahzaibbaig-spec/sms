@php
    $dob = $student->date_of_birth?->format('Y-m-d') ?: 'N/A';
    $gender = $student->gender ? ucfirst((string) $student->gender) : 'N/A';
@endphp

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900">Overview</h3>
        @if ($canEdit)
            <span class="inline-flex px-2 py-1 rounded text-xs bg-indigo-100 text-indigo-700">Editable</span>
        @endif
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
        <div class="rounded-md border border-gray-200 p-4 space-y-2">
            <p class="text-xs uppercase tracking-wide text-gray-500">Basic Profile</p>
            <p class="text-gray-800"><span class="text-gray-500">Date of Birth:</span> {{ $dob }}</p>
            <p class="text-gray-800"><span class="text-gray-500">Gender:</span> {{ $gender }}</p>
            <p class="text-gray-800"><span class="text-gray-500">Address Summary:</span> {{ $addressSummary }}</p>
        </div>
        <div class="rounded-md border border-gray-200 p-4 space-y-2">
            <p class="text-xs uppercase tracking-wide text-gray-500">Emergency Contact</p>
            <p class="text-gray-900 font-medium">{{ $emergencyContact?->name ?? 'N/A' }}</p>
            <p class="text-gray-700">Relationship: {{ $emergencyContact?->relationship ?? 'N/A' }}</p>
            <p class="text-gray-700">Phone: {{ $emergencyContact?->phone ?? 'N/A' }}</p>
            <p class="text-gray-700">Email: {{ $emergencyContact?->email ?? 'N/A' }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 text-sm">
        <div class="rounded-md border border-gray-200 p-4">
            <p class="text-xs uppercase tracking-wide text-gray-500">Attendance %</p>
            <p class="mt-1 text-2xl font-semibold text-gray-900">
                {{ $summaryWidgets['attendancePercentage'] !== null ? $summaryWidgets['attendancePercentage'].'%' : 'N/A' }}
            </p>
        </div>
        <div class="rounded-md border border-gray-200 p-4">
            <p class="text-xs uppercase tracking-wide text-gray-500">Average Marks</p>
            <p class="mt-1 text-2xl font-semibold text-gray-900">
                {{ $summaryWidgets['averageMarksPercentage'] !== null ? $summaryWidgets['averageMarksPercentage'].'%' : 'N/A' }}
            </p>
        </div>
        <div class="rounded-md border border-gray-200 p-4">
            <p class="text-xs uppercase tracking-wide text-gray-500">Fee Status</p>
            <p class="mt-2">
                <span class="inline-flex px-2 py-1 rounded text-xs {{ $summaryWidgets['feeBadgeClass'] }}">
                    {{ $summaryWidgets['feeStatus'] }}
                </span>
            </p>
        </div>
        <div class="rounded-md border border-gray-200 p-4">
            <p class="text-xs uppercase tracking-wide text-gray-500">Discipline Count</p>
            <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $summaryWidgets['disciplineCount'] }}</p>
        </div>
    </div>

    @if ($canViewKortDetails && ! empty($kortDetails))
        <div class="rounded-md border border-gray-200 p-4 space-y-3">
            <h4 class="text-sm font-semibold text-gray-800">Imported KORT Details</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                @foreach ($kortDetails as $label => $value)
                    <div class="rounded border border-gray-100 bg-gray-50 px-3 py-2">
                        <p class="text-xs uppercase tracking-wide text-gray-500">{{ $label }}</p>
                        <p class="text-gray-900 whitespace-pre-line">{{ $value }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="space-y-3">
        <h4 class="text-sm font-semibold text-gray-800">Recent Activity (Last 10 Changes)</h4>
        <div class="space-y-2">
            @forelse ($recentActivities as $activity)
                <div class="rounded-md border border-gray-200 p-3 text-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="font-medium text-gray-900 capitalize">{{ str_replace('_', ' ', $activity->action) }}</p>
                        <p class="text-xs text-gray-500">{{ $activity->created_at?->format('Y-m-d H:i') }}</p>
                    </div>
                    <p class="text-xs text-gray-600 mt-1">
                        Entity: {{ class_basename((string) $activity->entity_type) }}
                        | By: {{ $activity->performedBy?->name ?: 'System' }}
                    </p>
                </div>
            @empty
                <div class="rounded-md border border-dashed border-gray-300 p-6 text-sm text-gray-600">
                    No activity found for this student yet.
                </div>
            @endforelse
        </div>
    </div>
</div>
