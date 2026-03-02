<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Admin Panel - Edit Report Card Template</h2>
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
                <form method="POST" action="{{ route('admin.report-card-templates.update', $template) }}" class="space-y-5">
                    @csrf
                    @method('PATCH')

                    @include('admin.report-card-templates._form', [
                        'template' => $template,
                        'layoutJsonText' => $layoutJsonText,
                    ])

                    <div class="flex items-center justify-between pt-2">
                        <a href="{{ route('admin.report-card-templates.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded">
                            Back
                        </a>
                        <button class="px-4 py-2 bg-indigo-600 text-white rounded">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>

