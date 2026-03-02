<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Admin Panel - System Settings</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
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

            <div class="bg-white shadow rounded p-6">
                <h3 class="text-lg font-semibold mb-4">School Settings</h3>

                <form method="POST" action="{{ route('admin.settings.update') }}" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @csrf
                    @method('PATCH')

                    <div class="md:col-span-2">
                        <label class="block text-sm text-gray-700 mb-1">School Name</label>
                        <input
                            type="text"
                            name="school_name"
                            value="{{ old('school_name', $settings['school_name']) }}"
                            class="w-full rounded border-gray-300"
                            required
                        >
                    </div>

                    <div>
                        <label class="block text-sm text-gray-700 mb-1">Timezone</label>
                        @php($selectedTimezone = old('timezone', $settings['timezone']))
                        <select name="timezone" class="w-full rounded border-gray-300" required>
                            @foreach (timezone_identifiers_list() as $timezone)
                                <option value="{{ $timezone }}" @selected($selectedTimezone === $timezone)>
                                    {{ $timezone }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm text-gray-700 mb-1">Academic Year</label>
                        <select name="academic_year_id" class="w-full rounded border-gray-300">
                            <option value="">Select academic year</option>
                            @foreach ($academicYears as $academicYear)
                                <option value="{{ $academicYear->id }}" @selected((string) old('academic_year_id', $settings['academic_year_id']) === (string) $academicYear->id)>
                                    {{ $academicYear->name }}
                                    @if ($academicYear->is_current)
                                        (Current)
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm text-gray-700 mb-1">Passing Percentage</label>
                        <input
                            type="number"
                            min="0"
                            max="100"
                            step="0.01"
                            name="grading_rules[passing_percentage]"
                            value="{{ old('grading_rules.passing_percentage', $settings['grading_rules']['passing_percentage'] ?? '') }}"
                            class="w-full rounded border-gray-300"
                        >
                    </div>

                    <div>
                        <label class="block text-sm text-gray-700 mb-1">GPA Scale</label>
                        <input
                            type="number"
                            min="1"
                            max="10"
                            step="0.01"
                            name="grading_rules[gpa_scale]"
                            value="{{ old('grading_rules.gpa_scale', $settings['grading_rules']['gpa_scale'] ?? '') }}"
                            class="w-full rounded border-gray-300"
                        >
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm text-gray-700 mb-1">Grading Notes</label>
                        <input
                            type="text"
                            name="grading_rules[remark]"
                            value="{{ old('grading_rules.remark', $settings['grading_rules']['remark'] ?? '') }}"
                            class="w-full rounded border-gray-300"
                            placeholder="Optional grading rules note"
                        >
                    </div>

                    <div class="md:col-span-2 flex items-center justify-between mt-2">
                        <div class="text-xs text-gray-500">
                            Last updated:
                            {{ $settings['updated_at'] ?? 'N/A' }}
                            @if ($updatedBy)
                                by {{ $updatedBy['name'] ?? 'N/A' }}
                            @endif
                        </div>
                        <button class="px-4 py-2 bg-indigo-600 text-white rounded">Save Settings</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
