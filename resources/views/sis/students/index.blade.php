<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $panelTitle }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow rounded p-6">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <div class="md:col-span-3">
                        <label class="text-sm text-gray-700">Search Students</label>
                        <input type="text"
                               name="search"
                               value="{{ $search }}"
                               placeholder="Name, admission no, father name, guardian phone"
                               class="w-full rounded border-gray-300">
                    </div>
                    <div class="md:col-span-1 flex items-end gap-2">
                        <button class="px-4 py-2 bg-indigo-600 text-white rounded">Apply</button>
                        @if (filled($search))
                            <a href="{{ url()->current() }}" class="px-4 py-2 bg-gray-200 text-gray-800 rounded">Reset</a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="bg-white shadow rounded p-6 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Admission No</th>
                            <th class="px-3 py-2 text-left">Student</th>
                            @unless ($billingView)
                                <th class="px-3 py-2 text-left">Father Name</th>
                            @endunless
                            <th class="px-3 py-2 text-left">Class / Section</th>
                            <th class="px-3 py-2 text-left">Primary Guardian</th>
                            <th class="px-3 py-2 text-left">Status</th>
                            @if ($canOpenProfile)
                                <th class="px-3 py-2 text-left">Action</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($students as $student)
                            @php
                                $admissionNo = $student->admission_no ?: $student->admission_number ?: 'N/A';
                                $primaryGuardian = $student->guardians->firstWhere('pivot.is_primary', true) ?: $student->guardians->first();
                            @endphp
                            <tr class="border-t align-top">
                                <td class="px-3 py-2">{{ $admissionNo }}</td>
                                <td class="px-3 py-2">{{ $student->full_name }}</td>
                                @unless ($billingView)
                                    <td class="px-3 py-2">{{ $student->father_name ?: 'N/A' }}</td>
                                @endunless
                                <td class="px-3 py-2">
                                    {{ $student->schoolClass?->name ?? 'N/A' }}
                                    @if ($student->section?->name)
                                        / {{ $student->section->name }}
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    @if ($primaryGuardian)
                                        <div>{{ trim(($primaryGuardian->first_name ?? '').' '.($primaryGuardian->last_name ?? '')) ?: 'Guardian' }}</div>
                                        <div class="text-xs text-gray-500">{{ $primaryGuardian->phone ?: 'No phone' }}</div>
                                    @else
                                        <span class="text-gray-500">N/A</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    <span class="px-2 py-1 rounded text-xs {{ strtolower((string) $student->status) === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700' }}">
                                        {{ strtoupper((string) ($student->status ?: 'unknown')) }}
                                    </span>
                                </td>
                                @if ($canOpenProfile)
                                    <td class="px-3 py-2">
                                        <a href="{{ route('sis.students.show', $student) }}" class="px-3 py-1 bg-indigo-600 text-white rounded text-xs">
                                            View Profile
                                        </a>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canOpenProfile ? ($billingView ? 6 : 7) : ($billingView ? 5 : 6) }}" class="px-3 py-4 text-gray-500">
                                    No students found for the selected filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-4">
                    {{ $students->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

