<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Admin Panel - Teachers</h2>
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
                <h3 class="text-lg font-semibold mb-4">Add Teacher</h3>
                <form method="POST" action="{{ route('admin.teachers.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    @csrf
                    <input type="text" name="name" placeholder="Name" class="rounded border-gray-300" required>
                    <input type="email" name="email" placeholder="Email" class="rounded border-gray-300" required>
                    <input type="password" name="password" placeholder="Password" class="rounded border-gray-300" required>
                    <input type="text" name="employee_id" placeholder="Employee ID" class="rounded border-gray-300" required>
                    <input type="text" name="phone" placeholder="Phone" class="rounded border-gray-300">
                    <input type="text" name="cnic" placeholder="CNIC (optional)" class="rounded border-gray-300">
                    <input type="text" name="designation" placeholder="Designation" class="rounded border-gray-300">
                    <input type="number" step="0.01" name="base_salary" placeholder="Base salary" class="rounded border-gray-300" required>
                    <input type="date" name="joined_on" class="rounded border-gray-300">
                    <div class="md:col-span-4">
                        <button class="px-4 py-2 bg-blue-600 text-white rounded">Create Teacher</button>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow rounded p-6 overflow-x-auto">
                <h3 class="text-lg font-semibold mb-4">Teachers</h3>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Employee</th>
                            <th class="px-3 py-2 text-left">Name</th>
                            <th class="px-3 py-2 text-left">Email</th>
                            <th class="px-3 py-2 text-left">CNIC</th>
                            <th class="px-3 py-2 text-left">Designation</th>
                            <th class="px-3 py-2 text-left">Salary</th>
                            <th class="px-3 py-2 text-left">Update</th>
                            <th class="px-3 py-2 text-left">Delete</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($teachers as $teacher)
                            <tr class="border-t align-top">
                                <td class="px-3 py-2">{{ $teacher->employee_id }}</td>
                                <td class="px-3 py-2">{{ $teacher->user->name }}</td>
                                <td class="px-3 py-2">{{ $teacher->user->email }}</td>
                                <td class="px-3 py-2">{{ $teacher->cnic ?? 'N/A' }}</td>
                                <td class="px-3 py-2">{{ $teacher->designation ?? 'N/A' }}</td>
                                <td class="px-3 py-2">{{ number_format($teacher->base_salary, 2) }}</td>
                                <td class="px-3 py-2">
                                    <form method="POST" action="{{ route('admin.teachers.update', $teacher) }}" class="grid grid-cols-2 gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="text" name="name" value="{{ $teacher->user->name }}" class="rounded border-gray-300 text-xs" required>
                                        <input type="text" name="phone" value="{{ $teacher->phone }}" class="rounded border-gray-300 text-xs">
                                        <input type="text" name="cnic" value="{{ $teacher->cnic }}" class="rounded border-gray-300 text-xs" placeholder="CNIC">
                                        <input type="text" name="designation" value="{{ $teacher->designation }}" class="rounded border-gray-300 text-xs" placeholder="Designation">
                                        <input type="number" step="0.01" name="base_salary" value="{{ $teacher->base_salary }}" class="rounded border-gray-300 text-xs" required>
                                        <input type="date" name="joined_on" value="{{ optional($teacher->joined_on)->format('Y-m-d') }}" class="rounded border-gray-300 text-xs">
                                        <label class="text-xs text-gray-700 flex items-center gap-2">
                                            <input type="checkbox" name="is_active" value="1" @checked($teacher->is_active)>
                                            Active
                                        </label>
                                        <div>
                                            <button class="px-3 py-1 bg-indigo-600 text-white rounded text-xs">Save</button>
                                        </div>
                                    </form>
                                </td>
                                <td class="px-3 py-2">
                                    <form method="POST" action="{{ route('admin.teachers.destroy', $teacher) }}" onsubmit="return confirm('Delete this teacher and linked user?')">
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
                    {{ $teachers->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
