<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Admin Panel - Period Management</h2>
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
                <h3 class="text-lg font-semibold mb-4">Create Period</h3>
                <form method="POST" action="{{ route('admin.periods.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    @csrf
                    <input type="text" name="name" placeholder="Period name" class="rounded border-gray-300" required>
                    <input type="time" name="start_time" class="rounded border-gray-300" required>
                    <input type="time" name="end_time" class="rounded border-gray-300" required>
                    <input type="number" name="sort_order" min="0" value="0" class="rounded border-gray-300">
                    <div class="md:col-span-4">
                        <button class="px-4 py-2 bg-indigo-600 text-white rounded">Create Period</button>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow rounded p-6 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Name</th>
                            <th class="px-3 py-2 text-left">Start</th>
                            <th class="px-3 py-2 text-left">End</th>
                            <th class="px-3 py-2 text-left">Sort</th>
                            <th class="px-3 py-2 text-left">Update</th>
                            <th class="px-3 py-2 text-left">Delete</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($periods as $period)
                            <tr class="border-t align-top">
                                <td class="px-3 py-2">{{ $period->name }}</td>
                                <td class="px-3 py-2">{{ substr($period->start_time, 0, 5) }}</td>
                                <td class="px-3 py-2">{{ substr($period->end_time, 0, 5) }}</td>
                                <td class="px-3 py-2">{{ $period->sort_order }}</td>
                                <td class="px-3 py-2">
                                    <form method="POST" action="{{ route('admin.periods.update', $period) }}" class="grid grid-cols-2 gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="text" name="name" value="{{ $period->name }}" class="rounded border-gray-300 text-xs" required>
                                        <input type="number" name="sort_order" min="0" value="{{ $period->sort_order }}" class="rounded border-gray-300 text-xs">
                                        <input type="time" name="start_time" value="{{ substr($period->start_time, 0, 5) }}" class="rounded border-gray-300 text-xs" required>
                                        <input type="time" name="end_time" value="{{ substr($period->end_time, 0, 5) }}" class="rounded border-gray-300 text-xs" required>
                                        <div class="col-span-2">
                                            <button class="px-3 py-1 bg-indigo-600 text-white rounded text-xs">Save</button>
                                        </div>
                                    </form>
                                </td>
                                <td class="px-3 py-2">
                                    <form method="POST" action="{{ route('admin.periods.destroy', $period) }}" onsubmit="return confirm('Delete this period?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="px-3 py-1 bg-red-600 text-white rounded text-xs">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-3 py-3 text-gray-500">No periods created yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-4">{{ $periods->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
