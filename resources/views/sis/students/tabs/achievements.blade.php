<div class="space-y-5">
    <div class="flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900">Achievements</h3>
        @if ($canCreate)
            <button type="button" class="inline-flex items-center px-3 py-2 rounded-md text-sm bg-indigo-600 text-white">Add Achievement</button>
        @endif
    </div>

    <div class="space-y-3">
        @forelse ($achievements as $achievement)
            <div class="rounded-md border border-gray-200 p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-medium text-gray-900">{{ $achievement->title }}</p>
                    <p class="text-xs text-gray-500">{{ $achievement->date?->format('Y-m-d') ?: 'N/A' }}</p>
                </div>
                <p class="text-sm text-gray-600 mt-1">
                    Category: {{ $achievement->category ?: 'N/A' }} | Awarded By: {{ $achievement->awarded_by ?: 'N/A' }}
                </p>
                <p class="text-sm text-gray-700 mt-2">{{ $achievement->description ?: 'No description.' }}</p>
            </div>
        @empty
            <div class="rounded-md border border-dashed border-gray-300 p-6 text-sm text-gray-600">
                No achievements recorded yet.
            </div>
        @endforelse
    </div>
</div>
