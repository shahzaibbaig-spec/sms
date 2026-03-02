<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Admin Panel - User Management</h2>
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
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold">Create User</h3>
                    @can('roles.manage')
                        <a href="{{ route('admin.users.permissions.matrix') }}" class="px-3 py-2 bg-slate-900 text-white rounded text-xs">
                            Open RBAC Matrix
                        </a>
                    @endcan
                </div>
                <form method="POST" action="{{ route('admin.users.store') }}" class="grid grid-cols-1 md:grid-cols-6 gap-4">
                    @csrf
                    <input type="text" name="name" placeholder="Name" class="rounded border-gray-300" required>
                    <input type="email" name="email" placeholder="Email" class="rounded border-gray-300" required>
                    <select name="role" class="rounded border-gray-300" required>
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}">{{ $role->label() }}</option>
                        @endforeach
                    </select>
                    <input type="password" name="password" placeholder="Password" class="rounded border-gray-300" required>
                    <select name="student_id" class="rounded border-gray-300">
                        <option value="">Portal Student (if Student/Parent)</option>
                        @foreach ($students as $student)
                            <option value="{{ $student->id }}">
                                {{ $student->admission_number }} - {{ $student->full_name }}
                            </option>
                        @endforeach
                    </select>
                    <select name="relation_type" class="rounded border-gray-300">
                        <option value="parent">Parent</option>
                        <option value="student">Student</option>
                    </select>
                    <div class="md:col-span-6">
                        <button class="px-4 py-2 bg-blue-600 text-white rounded">Create User</button>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow rounded p-6 overflow-x-auto">
                <h3 class="text-lg font-semibold mb-4">Existing Users</h3>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Name</th>
                            <th class="px-3 py-2 text-left">Email</th>
                            <th class="px-3 py-2 text-left">Role</th>
                            <th class="px-3 py-2 text-left">Linked Student</th>
                            <th class="px-3 py-2 text-left">Update</th>
                            <th class="px-3 py-2 text-left">Delete</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            @php
                                $currentRole = $user->role->value ?? $user->role;
                            @endphp
                            <tr class="border-t">
                                <td class="px-3 py-2">{{ $user->name }}</td>
                                <td class="px-3 py-2">{{ $user->email }}</td>
                                <td class="px-3 py-2 capitalize">{{ $currentRole }}</td>
                                <td class="px-3 py-2">
                                    @if ($user->portalProfile?->student)
                                        {{ $user->portalProfile->student->admission_number }} - {{ $user->portalProfile->student->full_name }}
                                        <div class="text-xs text-gray-500 capitalize">{{ $user->portalProfile->relation_type }}</div>
                                    @else
                                        <span class="text-xs text-gray-400">Not linked</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="flex flex-wrap gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="text" name="name" value="{{ $user->name }}" class="rounded border-gray-300 text-xs">
                                        <select name="role" class="rounded border-gray-300 text-xs">
                                            @foreach ($roles as $role)
                                                <option value="{{ $role->value }}" @selected($currentRole === $role->value)>
                                                    {{ $role->label() }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <select name="student_id" class="rounded border-gray-300 text-xs">
                                            <option value="">No student link</option>
                                            @foreach ($students as $student)
                                                <option value="{{ $student->id }}" @selected($user->portalProfile?->student_id === $student->id)>
                                                    {{ $student->admission_number }} - {{ $student->full_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <select name="relation_type" class="rounded border-gray-300 text-xs">
                                            <option value="parent" @selected(($user->portalProfile?->relation_type ?? 'parent') === 'parent')>Parent</option>
                                            <option value="student" @selected(($user->portalProfile?->relation_type ?? 'parent') === 'student')>Student</option>
                                        </select>
                                        <input type="password" name="password" placeholder="New password" class="rounded border-gray-300 text-xs">
                                        <button class="px-3 py-1 bg-indigo-600 text-white rounded text-xs">Save</button>
                                    </form>
                                </td>
                                <td class="px-3 py-2">
                                    @if (auth()->id() !== $user->id)
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Delete this user?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="px-3 py-1 bg-red-600 text-white rounded text-xs">Delete</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="mt-4">
                    {{ $users->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
