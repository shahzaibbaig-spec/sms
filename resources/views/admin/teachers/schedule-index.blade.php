<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Admin Panel - Teacher Schedules</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="bg-green-100 border border-green-300 text-green-700 px-4 py-3 rounded">{{ session('status') }}</div>
            @endif

            <div class="bg-white shadow rounded p-6">
                <form method="GET" class="flex flex-col gap-3 md:flex-row md:items-end">
                    <div class="flex-1">
                        <label class="text-sm text-gray-700">Search Teacher</label>
                        <input
                            type="text"
                            name="q"
                            value="{{ $search }}"
                            placeholder="Name, email, employee ID"
                            class="w-full rounded border-gray-300"
                        >
                    </div>
                    <div class="flex gap-2">
                        <button class="px-4 py-2 bg-indigo-600 text-white rounded">Search</button>
                        <a href="{{ route('admin.teachers.index') }}" class="px-4 py-2 bg-gray-100 border border-gray-300 text-gray-700 rounded">Reset</a>
                        <a href="{{ route('admin.teachers.manage') }}" class="px-4 py-2 bg-slate-700 text-white rounded">Manage Teachers</a>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow rounded p-6 overflow-x-auto">
                <h3 class="text-lg font-semibold mb-4">Teacher Workload Summary</h3>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Employee ID</th>
                            <th class="px-3 py-2 text-left">Teacher</th>
                            <th class="px-3 py-2 text-left">Designation</th>
                            <th class="px-3 py-2 text-left">Assignments</th>
                            <th class="px-3 py-2 text-left">Classes</th>
                            <th class="px-3 py-2 text-left">Subjects</th>
                            <th class="px-3 py-2 text-left">Schedule</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($teachers as $teacher)
                            <tr class="border-t">
                                <td class="px-3 py-2">{{ $teacher->employee_id }}</td>
                                <td class="px-3 py-2">
                                    <div class="font-medium text-gray-900">{{ $teacher->user?->name ?? $teacher->name ?? 'N/A' }}</div>
                                    <div class="text-xs text-gray-500">{{ $teacher->user?->email ?? 'N/A' }}</div>
                                </td>
                                <td class="px-3 py-2">{{ $teacher->designation ?? 'N/A' }}</td>
                                <td class="px-3 py-2">{{ (int) ($teacher->workload_assignments_count ?? 0) }}</td>
                                <td class="px-3 py-2">{{ (int) ($teacher->workload_classes_count ?? 0) }}</td>
                                <td class="px-3 py-2">{{ (int) ($teacher->workload_subjects_count ?? 0) }}</td>
                                <td class="px-3 py-2">
                                    <a href="{{ route('admin.teachers.show', $teacher) }}" class="px-3 py-1 bg-indigo-600 text-white rounded text-xs">
                                        View Schedule
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-3 py-3 text-gray-500">No teachers found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-4">{{ $teachers->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>

