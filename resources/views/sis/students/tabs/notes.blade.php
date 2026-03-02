@php
    $scopeLabelMap = [
        'all_staff' => 'Staff-only',
        'principal_only' => 'Principal/Admin only',
        'teachers_only' => 'Teachers only',
        'accounts_only' => 'Accounts-only',
    ];
@endphp

<div class="space-y-5">
    <div class="flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900">Notes</h3>
        @if ($canCreate)
            <button type="button" class="inline-flex items-center px-3 py-2 rounded-md text-sm bg-indigo-600 text-white">
                Add Note
            </button>
        @endif
    </div>

    <div class="space-y-3">
        @forelse ($notes as $note)
            @php
                $scope = (string) $note->visibility_scope;
                $scopeLabel = $scopeLabelMap[$scope] ?? ucfirst(str_replace('_', ' ', $scope));
            @endphp
            <div class="rounded-md border border-gray-200 p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-xs uppercase tracking-wide text-gray-500">{{ $scopeLabel }}</p>
                    <p class="text-xs text-gray-500">{{ $note->created_at->format('Y-m-d H:i') }}</p>
                </div>
                <p class="text-sm text-gray-800 mt-2 whitespace-pre-line">{{ $note->note }}</p>
                <p class="text-xs text-gray-500 mt-2">
                    By {{ $note->createdBy?->name ?: 'Unknown' }}
                </p>
            </div>
        @empty
            <div class="rounded-md border border-dashed border-gray-300 p-6 text-sm text-gray-600">
                No notes available for this visibility scope.
            </div>
        @endforelse
    </div>
</div>
