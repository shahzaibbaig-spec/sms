<div class="space-y-5">
    <div class="flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900">Documents</h3>
        <div class="flex items-center gap-2">
            @if ($canUpload)
                <button type="button" class="inline-flex items-center px-3 py-2 rounded-md text-sm bg-indigo-600 text-white">Upload</button>
            @endif
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full text-sm border border-gray-200 rounded-md overflow-hidden">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-3 py-2 text-left font-medium text-gray-700">Type</th>
                    <th class="px-3 py-2 text-left font-medium text-gray-700">File</th>
                    <th class="px-3 py-2 text-left font-medium text-gray-700">Uploaded By</th>
                    <th class="px-3 py-2 text-left font-medium text-gray-700">Verified</th>
                    <th class="px-3 py-2 text-left font-medium text-gray-700">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse ($documents as $document)
                    <tr>
                        <td class="px-3 py-2">{{ $document->type }}</td>
                        <td class="px-3 py-2">
                            <a href="{{ $document->download_url }}" class="text-indigo-700 hover:underline">
                                View
                            </a>
                        </td>
                        <td class="px-3 py-2">{{ $document->uploadedBy?->name ?: 'N/A' }}</td>
                        <td class="px-3 py-2">
                            @if ($document->verified_at)
                                <span class="inline-flex px-2 py-1 rounded text-xs bg-green-100 text-green-700">
                                    {{ $document->verifiedBy?->name ?: 'Verified' }} ({{ $document->verified_at->format('Y-m-d') }})
                                </span>
                            @else
                                <span class="inline-flex px-2 py-1 rounded text-xs bg-yellow-100 text-yellow-700">Pending</span>
                            @endif
                        </td>
                        <td class="px-3 py-2">
                            @if ($canVerify && ! $document->verified_at)
                                <button type="button" class="inline-flex items-center px-2 py-1 rounded text-xs bg-indigo-600 text-white">Verify</button>
                            @else
                                <span class="text-xs text-gray-400">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-3 py-4 text-gray-500">No documents uploaded.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
