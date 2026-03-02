<div class="space-y-5">
    <div class="flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900">Discipline</h3>
        @if ($canCreate)
            <button type="button" class="inline-flex items-center px-3 py-2 rounded-md text-sm bg-indigo-600 text-white">
                Create Incident Draft
            </button>
        @endif
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full text-sm border border-gray-200 rounded-md overflow-hidden">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-3 py-2 text-left font-medium text-gray-700">Date</th>
                    <th class="px-3 py-2 text-left font-medium text-gray-700">Type</th>
                    <th class="px-3 py-2 text-left font-medium text-gray-700">Severity</th>
                    <th class="px-3 py-2 text-left font-medium text-gray-700">Status</th>
                    <th class="px-3 py-2 text-left font-medium text-gray-700">Comments / Action</th>
                    <th class="px-3 py-2 text-left font-medium text-gray-700">Approve</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse ($incidents as $incident)
                    @php
                        if ($incident->approved_at) {
                            $statusLabel = 'Approved';
                            $statusClass = 'bg-green-100 text-green-700';
                        } elseif ($incident->created_by) {
                            $statusLabel = 'Pending Approval';
                            $statusClass = 'bg-yellow-100 text-yellow-700';
                        } else {
                            $statusLabel = 'Draft';
                            $statusClass = 'bg-gray-100 text-gray-700';
                        }
                    @endphp
                    <tr>
                        <td class="px-3 py-2">{{ $incident->date?->format('Y-m-d') }}</td>
                        <td class="px-3 py-2">{{ $incident->type }}</td>
                        <td class="px-3 py-2 uppercase">{{ $incident->severity ?: 'N/A' }}</td>
                        <td class="px-3 py-2">
                            <span class="inline-flex px-2 py-1 rounded text-xs {{ $statusClass }}">
                                {{ $statusLabel }}
                            </span>
                        </td>
                        <td class="px-3 py-2">{{ $incident->action_taken ?: 'N/A' }}</td>
                        <td class="px-3 py-2">
                            @if ($canApprove && ! $incident->approved_at)
                                <button type="button" class="inline-flex items-center px-2 py-1 rounded text-xs bg-indigo-600 text-white">
                                    Approve with Comment
                                </button>
                            @else
                                <span class="text-xs text-gray-400">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-3 py-4 text-gray-500">No discipline incidents recorded.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
