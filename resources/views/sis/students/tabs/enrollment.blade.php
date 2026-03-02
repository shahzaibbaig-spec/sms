<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <h3 class="text-lg font-semibold text-gray-900">Enrollment</h3>
        @if ($canEdit)
            <div class="flex flex-wrap gap-2">
                <button type="button" class="inline-flex items-center px-3 py-2 rounded-md text-sm bg-indigo-600 text-white">
                    Promote Student
                </button>
                <button type="button" class="inline-flex items-center px-3 py-2 rounded-md text-sm bg-gray-100 text-gray-700">
                    Change Section / Roll No
                </button>
            </div>
        @endif
    </div>

    <div class="space-y-3">
        <h4 class="text-sm font-semibold text-gray-800">Enrollment Timeline</h4>
        <div class="space-y-3">
            @forelse ($enrollments as $enrollment)
                <div class="rounded-md border border-gray-200 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="font-medium text-gray-900">
                            {{ $enrollment->academicYear?->name ?? 'N/A' }}
                        </p>
                        <span class="inline-flex px-2 py-1 rounded text-xs bg-gray-100 text-gray-700 capitalize">
                            {{ $enrollment->status }}
                        </span>
                    </div>
                    <p class="text-sm text-gray-700 mt-2">
                        Class/Section:
                        {{ $enrollment->schoolClass?->name ?? 'N/A' }} {{ $enrollment->schoolClass?->section ?? '' }}
                        @if ($enrollment->section?->name)
                            ({{ $enrollment->section->name }})
                        @endif
                    </p>
                    <p class="text-sm text-gray-700">Roll No: {{ $enrollment->roll_no ?: 'N/A' }}</p>
                </div>
            @empty
                <div class="rounded-md border border-dashed border-gray-300 p-6 text-sm text-gray-600">
                    No enrollment history found.
                </div>
            @endforelse
        </div>
    </div>
</div>
