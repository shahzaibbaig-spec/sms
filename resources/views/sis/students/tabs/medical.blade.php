<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900">Medical</h3>
        @if ($canEdit)
            <button type="button" class="inline-flex items-center px-3 py-2 rounded-md text-sm bg-indigo-600 text-white">
                Edit Medical Profile
            </button>
        @endif
    </div>

    @if ($summaryOnly)
        <div class="rounded-md border border-indigo-200 bg-indigo-50 p-4 text-sm text-indigo-800">
            Principal view: medical summary only (allergies and emergency notes).
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
        <div class="rounded-md border border-gray-200 p-4">
            <p class="text-gray-500">Blood Group</p>
            <p class="font-medium text-gray-900 mt-1">{{ $profile->blood_group ?: 'N/A' }}</p>
        </div>
        <div class="rounded-md border border-gray-200 p-4">
            <p class="text-gray-500">Doctor Contact</p>
            <p class="font-medium text-gray-900 mt-1">{{ $profile->doctor_contact ?: 'N/A' }}</p>
        </div>
    </div>

    <div class="space-y-3 text-sm">
        <div class="rounded-md border border-gray-200 p-4">
            <p class="text-gray-500">Allergies</p>
            <p class="text-gray-900 mt-1">{{ $profile->allergies ?: 'N/A' }}</p>
        </div>
        <div class="rounded-md border border-gray-200 p-4">
            <p class="text-gray-500">Emergency Notes</p>
            <p class="text-gray-900 mt-1">{{ $profile->notes ?: 'N/A' }}</p>
        </div>

        @unless ($summaryOnly)
            <div class="rounded-md border border-gray-200 p-4">
                <p class="text-gray-500">Conditions</p>
                <p class="text-gray-900 mt-1">{{ $profile->conditions ?: 'N/A' }}</p>
            </div>
            <div class="rounded-md border border-gray-200 p-4">
                <p class="text-gray-500">Medications</p>
                <p class="text-gray-900 mt-1">{{ $profile->medications ?: 'N/A' }}</p>
            </div>
            <div class="rounded-md border border-gray-200 p-4">
                <p class="text-gray-500">Doctor Name</p>
                <p class="text-gray-900 mt-1">{{ $profile->doctor_name ?: 'N/A' }}</p>
            </div>
        @endunless
    </div>

    <div class="space-y-3">
        <h4 class="text-sm font-semibold text-gray-800">Medical Edit History</h4>
        <div class="space-y-2">
            @forelse ($medicalAuditTrail as $log)
                <div class="rounded-md border border-gray-200 p-3 text-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="font-medium text-gray-900 capitalize">{{ str_replace('_', ' ', $log->action) }}</p>
                        <p class="text-xs text-gray-500">{{ $log->created_at?->format('Y-m-d H:i') }}</p>
                    </div>
                    <p class="text-xs text-gray-600 mt-1">
                        By: {{ $log->performedBy?->name ?: 'System' }}
                    </p>
                </div>
            @empty
                <div class="rounded-md border border-dashed border-gray-300 p-6 text-sm text-gray-600">
                    No medical audit entries yet.
                </div>
            @endforelse
        </div>
    </div>
</div>
