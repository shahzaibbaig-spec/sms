<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Admin Panel - RBAC Matrix</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-[92rem] mx-auto sm:px-6 lg:px-8 space-y-6">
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

            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">User Permission Matrix</h3>
                    <p class="text-sm text-gray-500">
                        Check boxes to grant direct permissions per user. Admin/Super Admin columns are locked with full access.
                    </p>
                </div>
                <a href="{{ route('admin.users.index') }}" class="px-4 py-2 rounded bg-gray-200 text-gray-700 text-sm">
                    Back To Users
                </a>
            </div>

            <form method="POST" action="{{ route('admin.users.permissions.matrix.update') }}" class="space-y-6">
                @csrf

                @foreach ($permissionsByModule as $module => $permissions)
                    <div class="bg-white shadow rounded p-4 overflow-x-auto">
                        <h4 class="text-base font-semibold text-gray-800 mb-3 uppercase">{{ $module }}</h4>

                        <table class="min-w-full text-xs border border-gray-200">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="px-3 py-2 text-left whitespace-nowrap sticky left-0 bg-gray-100 z-10">Permission</th>
                                    @foreach ($users as $user)
                                        @php
                                            $isFullAccess = (bool) ($fullAccessUserMap[$user->id] ?? false);
                                        @endphp
                                        <th class="px-2 py-2 text-center whitespace-nowrap min-w-40">
                                            <div class="font-medium">{{ $user->name }}</div>
                                            <div class="text-[10px] text-gray-500">{{ $user->email }}</div>
                                            @if ($isFullAccess)
                                                <span class="inline-block mt-1 px-2 py-0.5 rounded bg-indigo-100 text-indigo-700 text-[10px]">
                                                    Full Access
                                                </span>
                                            @endif
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($permissions as $permission)
                                    <tr class="border-t">
                                        <td class="px-3 py-2 font-medium text-gray-800 bg-white sticky left-0 z-10">
                                            {{ $permission->name }}
                                        </td>
                                        @foreach ($users as $user)
                                            @php
                                                $permissionName = $permission->name;
                                                $isFullAccess = (bool) ($fullAccessUserMap[$user->id] ?? false);
                                                $hasDirect = (bool) ($directPermissionMap[$user->id][$permissionName] ?? false);
                                                $hasEffective = (bool) ($effectivePermissionMap[$user->id][$permissionName] ?? false);
                                                $viaRoleOnly = $hasEffective && ! $hasDirect && ! $isFullAccess;
                                            @endphp
                                            <td class="px-2 py-2 text-center">
                                                @if ($isFullAccess)
                                                    <input type="checkbox" checked disabled>
                                                    <input type="hidden" name="matrix[{{ $user->id }}][{{ $permissionName }}]" value="1">
                                                @else
                                                    <label class="inline-flex items-center justify-center gap-1">
                                                        <input
                                                            type="checkbox"
                                                            name="matrix[{{ $user->id }}][{{ $permissionName }}]"
                                                            value="1"
                                                            @checked($hasDirect)
                                                        >
                                                        @if ($viaRoleOnly)
                                                            <span class="text-[10px] text-amber-700" title="Granted via role">R</span>
                                                        @endif
                                                    </label>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach

                <div class="flex items-center justify-end">
                    <button class="px-4 py-2 rounded bg-indigo-600 text-white text-sm">Save Matrix</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>

