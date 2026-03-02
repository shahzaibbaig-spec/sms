<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Admin Panel - Report Card Templates</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="bg-green-100 border border-green-300 text-green-700 px-4 py-3 rounded">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="bg-red-100 border border-red-300 text-red-700 px-4 py-3 rounded">
                    <ul class="list-disc ps-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Templates</h3>
                    <p class="text-sm text-gray-500">Manage report card layout behavior and display options.</p>
                </div>
                <a href="{{ route('admin.report-card-templates.create') }}" class="px-4 py-2 bg-indigo-600 text-white rounded">
                    Create Template
                </a>
            </div>

            <div class="bg-white shadow rounded p-6 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Name</th>
                            <th class="px-3 py-2 text-left">Scale Type</th>
                            <th class="px-3 py-2 text-left">Display Toggles</th>
                            <th class="px-3 py-2 text-left">Status</th>
                            <th class="px-3 py-2 text-left">Used By</th>
                            <th class="px-3 py-2 text-left">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($templates as $template)
                            @php
                                $layout = is_array($template->layout_json) ? $template->layout_json : [];
                                $showGpa = (bool) ($layout['show_gpa'] ?? false);
                                $showRemarks = (bool) ($layout['show_remarks'] ?? $template->show_teacher_remarks);
                            @endphp
                            <tr class="border-t">
                                <td class="px-3 py-2">
                                    <div class="font-medium text-gray-900">{{ $template->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $template->description ?: 'No description' }}</div>
                                </td>
                                <td class="px-3 py-2 uppercase">{{ $template->grading_scale_type }}</td>
                                <td class="px-3 py-2">
                                    <div class="flex flex-wrap gap-1">
                                        <span class="px-2 py-1 rounded text-xs {{ $template->show_attendance ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">
                                            Attendance
                                        </span>
                                        <span class="px-2 py-1 rounded text-xs {{ $showRemarks ? 'bg-indigo-100 text-indigo-700' : 'bg-gray-100 text-gray-600' }}">
                                            Remarks
                                        </span>
                                        <span class="px-2 py-1 rounded text-xs {{ $showGpa ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-600' }}">
                                            GPA
                                        </span>
                                    </div>
                                </td>
                                <td class="px-3 py-2">
                                    <span class="px-2 py-1 rounded text-xs {{ $template->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                                        {{ $template->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-3 py-2">{{ (int) $template->report_cards_count }}</td>
                                <td class="px-3 py-2">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('admin.report-card-templates.edit', $template) }}" class="px-3 py-1 bg-slate-800 text-white rounded text-xs">
                                            Edit
                                        </a>
                                        <form method="POST" action="{{ route('admin.report-card-templates.destroy', $template) }}" onsubmit="return confirm('Delete this template?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="px-3 py-1 bg-red-600 text-white rounded text-xs">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-3 py-3 text-gray-500">No templates found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-4">
                    {{ $templates->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

