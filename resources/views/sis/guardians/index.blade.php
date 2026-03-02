<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $panelTitle }}</h2>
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
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <div class="md:col-span-3">
                        <label class="text-sm text-gray-700">Search Guardians</label>
                        <input type="text"
                               name="search"
                               value="{{ $search }}"
                               placeholder="Guardian code, name, phone, email, CNIC"
                               class="w-full rounded border-gray-300">
                    </div>
                    <div class="md:col-span-1 flex items-end gap-2">
                        <button class="px-4 py-2 bg-indigo-600 text-white rounded">Apply</button>
                        @if (filled($search))
                            <a href="{{ route('admin.sis.guardians.index') }}" class="px-4 py-2 bg-gray-200 text-gray-800 rounded">Reset</a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="bg-white shadow rounded p-6 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Guardian Code</th>
                            <th class="px-3 py-2 text-left">Name</th>
                            <th class="px-3 py-2 text-left">Phone</th>
                            <th class="px-3 py-2 text-left">Email</th>
                            <th class="px-3 py-2 text-left">Linked Students</th>
                            <th class="px-3 py-2 text-left">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($guardians as $guardian)
                            <tr class="border-t">
                                <td class="px-3 py-2">{{ $guardian->guardian_code ?: 'N/A' }}</td>
                                <td class="px-3 py-2">{{ $guardian->full_name ?: 'N/A' }}</td>
                                <td class="px-3 py-2">{{ $guardian->phone ?: 'N/A' }}</td>
                                <td class="px-3 py-2">{{ $guardian->email ?: 'N/A' }}</td>
                                <td class="px-3 py-2">{{ $guardian->students_count }}</td>
                                <td class="px-3 py-2">
                                    <span class="px-2 py-1 rounded text-xs {{ $guardian->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700' }}">
                                        {{ $guardian->is_active ? 'ACTIVE' : 'INACTIVE' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-3 py-4 text-gray-500">No guardians found for the selected filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-4">
                    {{ $guardians->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
