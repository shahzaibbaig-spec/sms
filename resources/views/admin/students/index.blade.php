<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Admin Panel - Students</h2>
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

            <div class="bg-white shadow rounded p-6">
                <h3 class="text-lg font-semibold mb-4">Add Student</h3>
                <form method="POST" action="{{ route('admin.students.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    @csrf
                    <input type="text" name="admission_number" placeholder="Admission #" class="rounded border-gray-300" required>
                    <input type="text" name="first_name" placeholder="First name" class="rounded border-gray-300" required>
                    <input type="text" name="last_name" placeholder="Last name" class="rounded border-gray-300">
                    <input type="text" name="guardian_name" placeholder="Guardian name" class="rounded border-gray-300">
                    <input type="text" name="guardian_phone" placeholder="Guardian phone" class="rounded border-gray-300">
                    <select name="current_class_id" class="rounded border-gray-300">
                        <option value="">Select class</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}">{{ $class->name }} {{ $class->section }}</option>
                        @endforeach
                    </select>
                    <input type="number" step="0.01" name="monthly_fee" placeholder="Monthly fee" class="rounded border-gray-300" required>
                    <input type="number" name="fee_due_day" value="10" min="1" max="28" class="rounded border-gray-300" required>
                    <div class="md:col-span-4">
                        <button class="px-4 py-2 bg-blue-600 text-white rounded">Create Student</button>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow rounded p-6 overflow-x-auto">
                <h3 class="text-lg font-semibold mb-4">Students</h3>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Admission</th>
                            <th class="px-3 py-2 text-left">Name</th>
                            <th class="px-3 py-2 text-left">Class</th>
                            <th class="px-3 py-2 text-left">Monthly Fee</th>
                            <th class="px-3 py-2 text-left">Update</th>
                            <th class="px-3 py-2 text-left">Delete</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($students as $student)
                            <tr class="border-t align-top">
                                <td class="px-3 py-2">{{ $student->admission_number }}</td>
                                <td class="px-3 py-2">{{ $student->full_name }}</td>
                                <td class="px-3 py-2">{{ $student->schoolClass?->name }} {{ $student->schoolClass?->section }}</td>
                                <td class="px-3 py-2">{{ number_format($student->monthly_fee, 2) }}</td>
                                <td class="px-3 py-2">
                                    <form method="POST" action="{{ route('admin.students.update', $student) }}" class="grid grid-cols-2 gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="text" name="first_name" value="{{ $student->first_name }}" class="rounded border-gray-300 text-xs" required>
                                        <input type="text" name="last_name" value="{{ $student->last_name }}" class="rounded border-gray-300 text-xs">
                                        <input type="text" name="guardian_name" value="{{ $student->guardian_name }}" class="rounded border-gray-300 text-xs">
                                        <input type="text" name="guardian_phone" value="{{ $student->guardian_phone }}" class="rounded border-gray-300 text-xs">
                                        <select name="current_class_id" class="rounded border-gray-300 text-xs">
                                            <option value="">No class</option>
                                            @foreach ($classes as $class)
                                                <option value="{{ $class->id }}" @selected($student->current_class_id === $class->id)>
                                                    {{ $class->name }} {{ $class->section }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <input type="number" step="0.01" name="monthly_fee" value="{{ $student->monthly_fee }}" class="rounded border-gray-300 text-xs" required>
                                        <input type="number" name="fee_due_day" min="1" max="28" value="{{ $student->fee_due_day }}" class="rounded border-gray-300 text-xs" required>
                                        <label class="text-xs text-gray-700 flex items-center gap-2">
                                            <input type="checkbox" name="is_active" value="1" @checked($student->is_active)>
                                            Active
                                        </label>
                                        <div>
                                            <button class="px-3 py-1 bg-indigo-600 text-white rounded text-xs">Save</button>
                                        </div>
                                    </form>
                                </td>
                                <td class="px-3 py-2">
                                    <form method="POST" action="{{ route('admin.students.destroy', $student) }}" onsubmit="return confirm('Delete this student?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="px-3 py-1 bg-red-600 text-white rounded text-xs">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="mt-4">
                    {{ $students->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
