<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('AI Lesson Planner') }} ({{ ucfirst($context) }})
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="bg-green-100 border border-green-300 text-green-700 px-4 py-3 rounded">
                    {{ session('status') }}
                </div>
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

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-1 space-y-6">
                    <div class="bg-white shadow rounded p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Generate Lesson Plan</h3>

                        <form id="lesson-planner-form"
                              method="POST"
                              action="{{ route($routeBase . '.generate') }}"
                              enctype="multipart/form-data"
                              class="space-y-4">
                            @csrf

                            <div>
                                <label class="text-sm text-gray-700">Plan Type</label>
                                <select name="plan_type" id="plan_type" class="w-full rounded border-gray-300" required>
                                    <option value="single" @selected(old('plan_type', 'single') === 'single')>Single Lesson</option>
                                    <option value="pbl" @selected(old('plan_type') === 'pbl')>Project-Based Learning (PBL)</option>
                                    <option value="custom" @selected(old('plan_type') === 'custom')>Custom Content</option>
                                </select>
                            </div>

                            <div>
                                <label class="text-sm text-gray-700">Grade / Class</label>
                                <input type="text" name="grade" list="grade-options" value="{{ old('grade') }}" class="w-full rounded border-gray-300" placeholder="e.g. Class 7, Grade 9" required>
                                <datalist id="grade-options">
                                    @foreach ($gradeOptions as $gradeOption)
                                        <option value="{{ $gradeOption }}"></option>
                                    @endforeach
                                </datalist>
                            </div>

                            <div class="plan-mode plan-single space-y-4">
                                <div>
                                    <label class="text-sm text-gray-700">Subject</label>
                                    <input type="text" name="subject" list="subject-options" value="{{ old('subject') }}" class="w-full rounded border-gray-300" placeholder="e.g. Science">
                                    <datalist id="subject-options">
                                        @foreach ($subjectOptions as $subjectOption)
                                            <option value="{{ $subjectOption }}"></option>
                                        @endforeach
                                    </datalist>
                                </div>
                                <div>
                                    <label class="text-sm text-gray-700">Topic</label>
                                    <input type="text" name="topic" value="{{ old('topic') }}" class="w-full rounded border-gray-300" placeholder="e.g. Cell Structure">
                                </div>
                                <div>
                                    <label class="text-sm text-gray-700">SLOs (optional)</label>
                                    <div class="space-y-2">
                                        <input type="text" name="slos[]" value="{{ old('slos.0') }}" class="w-full rounded border-gray-300" placeholder="SLO 1">
                                        <input type="text" name="slos[]" value="{{ old('slos.1') }}" class="w-full rounded border-gray-300" placeholder="SLO 2">
                                        <input type="text" name="slos[]" value="{{ old('slos.2') }}" class="w-full rounded border-gray-300" placeholder="SLO 3">
                                    </div>
                                </div>
                            </div>

                            <div class="plan-mode plan-pbl space-y-4 hidden">
                                <div>
                                    <label class="text-sm text-gray-700">Integrated Subjects</label>
                                    <textarea name="subjects_text" class="w-full rounded border-gray-300" rows="3" placeholder="One subject per line or comma separated">{{ old('subjects_text') }}</textarea>
                                </div>
                                <div>
                                    <label class="text-sm text-gray-700">PBL Theme / Driving Question</label>
                                    <input type="text" name="pbl_theme" value="{{ old('pbl_theme') }}" class="w-full rounded border-gray-300" placeholder="e.g. Sustainable Cities">
                                </div>
                            </div>

                            <div class="plan-mode plan-custom hidden">
                                <label class="text-sm text-gray-700">Upload Content Files</label>
                                <input type="file" name="custom_files[]" multiple class="w-full rounded border-gray-300">
                                <p class="text-xs text-gray-500 mt-1">Supported: text files and images (max 10MB each).</p>
                            </div>

                            <div>
                                <label class="text-sm text-gray-700">Duration</label>
                                <select name="duration" id="duration" class="w-full rounded border-gray-300" required>
                                    @foreach ($durations as $duration)
                                        <option value="{{ $duration }}" @selected((string) old('duration', '45') === (string) $duration)>
                                            {{ $duration }} minutes
                                        </option>
                                    @endforeach
                                    @foreach ($pblDurations as $duration)
                                        <option value="{{ $duration }}" @selected((string) old('duration') === $duration)>
                                            {{ $duration }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="text-sm text-gray-700">Language</label>
                                <select name="language" class="w-full rounded border-gray-300" required>
                                    @foreach ($languages as $language)
                                        <option value="{{ $language }}" @selected(old('language', 'English') === $language)>
                                            {{ $language }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="text-sm text-gray-700">Objectives / Project Goals (optional)</label>
                                <textarea name="objectives" rows="3" class="w-full rounded border-gray-300" placeholder="Add custom objectives">{{ old('objectives') }}</textarea>
                            </div>

                            <div>
                                <label class="text-sm text-gray-700">Header Logo (optional)</label>
                                <input type="file" name="logo" accept="image/*" class="w-full rounded border-gray-300">
                            </div>

                            <button class="w-full px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700">
                                Generate Plan
                            </button>
                        </form>
                    </div>

                    <div class="bg-white shadow rounded p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Plan History</h3>
                        @if ($entries->isEmpty())
                            <p class="text-sm text-gray-500">No lesson plans generated yet.</p>
                        @else
                            <div class="space-y-2 max-h-80 overflow-y-auto">
                                @foreach ($entries as $entry)
                                    <a href="{{ route($routeBase . '.index', ['entry' => $entry->id]) }}"
                                       class="block p-3 rounded border {{ $selectedEntry?->id === $entry->id ? 'border-indigo-500 bg-indigo-50' : 'border-gray-200 hover:bg-gray-50' }}">
                                        <p class="text-sm font-medium text-gray-900 capitalize">
                                            {{ $entry->plan_type }} plan - {{ $entry->grade }}
                                        </p>
                                        <p class="text-xs text-gray-500">
                                            {{ $entry->created_at?->format('M d, Y h:i A') }}
                                        </p>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-white shadow rounded p-6 border border-gray-200">
                        @if (! $selectedEntry)
                            <div class="text-center text-gray-500 py-16">
                                <p class="text-lg font-medium">Your generated lesson plan will appear here.</p>
                                <p class="text-sm mt-2">Use the form on the left to create one.</p>
                            </div>
                        @else
                            @if ($selectedEntry->logo_path)
                                <div class="mb-4">
                                    <img src="{{ asset('storage/' . $selectedEntry->logo_path) }}" alt="Lesson logo" class="h-14 w-auto object-contain">
                                </div>
                            @endif

                            <div class="prose max-w-none">
                                {!! \Illuminate\Support\Str::markdown($selectedEntry->lesson_plan) !!}
                            </div>

                            @if (! empty($selectedEntry->grounding_chunks))
                                <div class="mt-4 p-3 rounded bg-blue-50 border border-blue-200">
                                    <p class="text-sm text-blue-800">
                                        Web grounding sources used: {{ count($selectedEntry->grounding_chunks) }}
                                    </p>
                                </div>
                            @endif
                        @endif
                    </div>

                    @if ($selectedEntry)
                        <div class="bg-white shadow rounded p-6 border border-gray-200">
                            <h3 class="text-lg font-semibold text-gray-900">Presentation Generator</h3>
                            <p class="text-sm text-gray-600 mt-1">Create slides from this lesson plan, with optional AI images.</p>

                            <form method="POST" action="{{ route($routeBase . '.presentation', $selectedEntry) }}" class="mt-4 flex flex-wrap items-center gap-4">
                                @csrf
                                <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                                    <input type="checkbox" name="include_images" value="1" class="rounded border-gray-300"
                                        @checked((bool) ($selectedEntry->presentation_with_images ?? true))>
                                    Include AI images
                                </label>
                                <button class="px-4 py-2 bg-purple-600 text-white rounded hover:bg-purple-700">
                                    Generate Presentation
                                </button>
                            </form>

                            @if (! empty($selectedEntry->presentation_slides))
                                <div class="mt-6 space-y-4">
                                    @foreach ($selectedEntry->presentation_slides as $slide)
                                        <div class="border border-gray-200 rounded p-4">
                                            <h4 class="font-semibold text-gray-900">
                                                Slide {{ $slide['slideNumber'] ?? '?' }}: {{ $slide['title'] ?? 'Untitled' }}
                                            </h4>
                                            <p class="text-sm text-gray-700 whitespace-pre-wrap mt-2">{{ $slide['content'] ?? '' }}</p>
                                            @if (! empty($slide['imageUrl']))
                                                <img src="{{ $slide['imageUrl'] }}" alt="Slide image" class="mt-3 rounded max-h-72">
                                            @elseif (! empty($slide['imagePrompt']))
                                                <p class="text-xs text-gray-500 mt-2">Image prompt: {{ $slide['imagePrompt'] }}</p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="bg-white shadow rounded p-6 border border-gray-200">
                            <h3 class="text-lg font-semibold text-gray-900">Quiz Generator</h3>
                            <form method="POST" action="{{ route($routeBase . '.quiz', $selectedEntry) }}" class="mt-4 flex flex-wrap items-center gap-3">
                                @csrf
                                <select name="quiz_type" class="rounded border-gray-300">
                                    @foreach ($quizTypes as $quizType)
                                        <option value="{{ $quizType }}" @selected(($selectedEntry->quiz_type ?? '') === $quizType)>
                                            {{ $quizType }}
                                        </option>
                                    @endforeach
                                </select>
                                <button class="px-4 py-2 bg-emerald-600 text-white rounded hover:bg-emerald-700">
                                    Generate Quiz
                                </button>
                            </form>

                            @if ($selectedEntry->quiz_text)
                                <div class="prose max-w-none mt-6">
                                    {!! \Illuminate\Support\Str::markdown($selectedEntry->quiz_text) !!}
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <script>
        (function() {
            const planType = document.getElementById('plan_type');
            if (!planType) {
                return;
            }

            const sections = {
                single: document.querySelectorAll('.plan-single'),
                pbl: document.querySelectorAll('.plan-pbl'),
                custom: document.querySelectorAll('.plan-custom')
            };

            function updateVisibility() {
                const value = planType.value;
                Object.keys(sections).forEach((key) => {
                    sections[key].forEach((el) => {
                        el.classList.toggle('hidden', key !== value);
                    });
                });
            }

            planType.addEventListener('change', updateVisibility);
            updateVisibility();
        })();
    </script>
</x-app-layout>
