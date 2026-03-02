@php
    $user = auth()->user();
    $canTogglePrimary = $user?->hasRole('admin') && $canEdit;
    $emergencyContacts = $student->contacts->where('contact_type', 'emergency');
@endphp

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900">Guardians & Contacts</h3>
        @if ($canEdit)
            <span class="inline-flex px-2 py-1 rounded text-xs bg-indigo-100 text-indigo-700">Manage Contacts</span>
        @endif
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse ($student->guardians as $guardian)
            <div class="rounded-md border border-gray-200 p-4 space-y-2 text-sm">
                <div class="flex items-center justify-between gap-2">
                    <p class="font-medium text-gray-900">{{ $guardian->full_name }}</p>
                    <span class="inline-flex px-2 py-1 rounded text-xs bg-gray-100 text-gray-700 capitalize">
                        {{ $guardian->pivot->relationship_type }}
                    </span>
                </div>
                <p class="text-gray-700">Phone: {{ $guardian->phone ?: 'N/A' }}</p>
                <p class="text-gray-700">Email: {{ $guardian->email ?: 'N/A' }}</p>
                <div class="pt-1">
                    @if ($guardian->pivot->is_primary)
                        <span class="inline-flex px-2 py-1 rounded text-xs bg-green-100 text-green-700">Primary Contact</span>
                    @elseif ($canTogglePrimary)
                        <button type="button" class="inline-flex px-2 py-1 rounded text-xs bg-gray-100 text-gray-700">
                            Set as Primary
                        </button>
                    @else
                        <span class="inline-flex px-2 py-1 rounded text-xs bg-gray-100 text-gray-600">Secondary</span>
                    @endif
                </div>
            </div>
        @empty
            <div class="md:col-span-2 rounded-md border border-dashed border-gray-300 p-6 text-sm text-gray-600">
                No guardians linked for this student.
            </div>
        @endforelse
    </div>

    <div class="space-y-3">
        <h4 class="text-sm font-semibold text-gray-800">Emergency Contacts</h4>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm border border-gray-200 rounded-md overflow-hidden">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-2 text-left font-medium text-gray-700">Name</th>
                        <th class="px-3 py-2 text-left font-medium text-gray-700">Relationship</th>
                        <th class="px-3 py-2 text-left font-medium text-gray-700">Phone</th>
                        <th class="px-3 py-2 text-left font-medium text-gray-700">Email</th>
                        <th class="px-3 py-2 text-left font-medium text-gray-700">Primary</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($emergencyContacts as $contact)
                        <tr>
                            <td class="px-3 py-2">{{ $contact->name }}</td>
                            <td class="px-3 py-2">{{ $contact->relationship ?: 'N/A' }}</td>
                            <td class="px-3 py-2">{{ $contact->phone ?: 'N/A' }}</td>
                            <td class="px-3 py-2">{{ $contact->email ?: 'N/A' }}</td>
                            <td class="px-3 py-2">{{ $contact->is_primary ? 'Yes' : 'No' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-4 text-gray-500">No emergency contacts configured.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
