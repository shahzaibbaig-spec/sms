<?php

namespace App\Http\Controllers;

use App\Models\LessonPlannerEntry;
use App\Models\AcademicClass;
use App\Models\Subject;
use App\Services\GeminiLessonPlannerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LessonPlannerController extends Controller
{
    private const PLAN_TYPES = ['single', 'pbl', 'custom'];

    private const QUIZ_TYPES = [
        'Multiple Choice',
        'True / False',
        'Fill in the Blanks',
        'Short Answer',
    ];

    public function index(Request $request): View
    {
        $context = $this->contextFromRequest($request);
        $routeBase = $this->routeBaseFromContext($context);

        $entries = LessonPlannerEntry::query()
            ->where('user_id', $request->user()->id)
            ->where('role_context', $context)
            ->latest()
            ->get();

        $selectedId = $request->integer('entry');
        $selectedEntry = null;
        if ($selectedId > 0) {
            $selectedEntry = $entries->firstWhere('id', $selectedId);
        }

        if (! $selectedEntry) {
            $selectedEntry = $entries->first();
        }

        return view('lesson-planner.index', [
            'entries' => $entries,
            'selectedEntry' => $selectedEntry,
            'context' => $context,
            'routeBase' => $routeBase,
            'quizTypes' => self::QUIZ_TYPES,
            'durations' => [30, 40, 45, 60, 90, 120],
            'pblDurations' => ['1 Week', '2 Weeks', '3 Weeks', '1 Month', '6 Weeks', 'Full Semester'],
            'languages' => ['English', 'Urdu'],
            'gradeOptions' => AcademicClass::query()->orderBy('level_order')->orderBy('name')->pluck('name')->unique()->values(),
            'subjectOptions' => Subject::query()->orderBy('name')->pluck('name')->unique()->values(),
        ]);
    }

    public function generate(Request $request, GeminiLessonPlannerService $service): RedirectResponse
    {
        $context = $this->contextFromRequest($request);
        $routeBase = $this->routeBaseFromContext($context);

        $validated = $request->validate([
            'plan_type' => ['required', Rule::in(self::PLAN_TYPES)],
            'grade' => ['required', 'string', 'max:120'],
            'subject' => ['nullable', 'string', 'max:120'],
            'topic' => ['nullable', 'string', 'max:200'],
            'slos' => ['nullable', 'array'],
            'slos.*' => ['nullable', 'string', 'max:300'],
            'subjects_text' => ['nullable', 'string', 'max:2000'],
            'pbl_theme' => ['nullable', 'string', 'max:255'],
            'duration' => ['required', 'string', 'max:50'],
            'language' => ['required', 'string', 'max:20'],
            'objectives' => ['nullable', 'string', 'max:5000'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'custom_files' => ['nullable', 'array'],
            'custom_files.*' => ['nullable', 'file', 'max:10240'],
        ]);

        $planType = (string) $validated['plan_type'];
        $subjects = $this->splitList((string) ($validated['subjects_text'] ?? ''));

        if ($planType === 'single' && (empty($validated['subject']) || empty($validated['topic']))) {
            return back()->withErrors([
                'subject' => 'Subject and topic are required for single lesson planning.',
            ])->withInput();
        }

        if ($planType === 'pbl' && (empty($subjects) || empty($validated['pbl_theme']))) {
            return back()->withErrors([
                'subjects' => 'Subjects and PBL theme are required for PBL plans.',
            ])->withInput();
        }

        /** @var array<int, array{type:string,mimeType?:string,content?:string,name?:string}> $customContent */
        $customContent = [];
        $customFileMetadata = [];

        if ($planType === 'custom') {
            foreach ($request->file('custom_files', []) as $file) {
                if (! $file || ! $file->isValid()) {
                    continue;
                }

                $mime = (string) $file->getMimeType();
                $name = (string) $file->getClientOriginalName();

                if (str_starts_with($mime, 'image/')) {
                    $customContent[] = [
                        'type' => 'image',
                        'name' => $name,
                        'mimeType' => $mime,
                        'content' => base64_encode((string) file_get_contents($file->getRealPath())),
                    ];
                    $customFileMetadata[] = ['name' => $name, 'type' => 'image'];
                    continue;
                }

                // Accept text-like files for custom content analysis.
                if ($this->isTextLikeMime($mime)) {
                    $customContent[] = [
                        'type' => 'text',
                        'name' => $name,
                        'content' => (string) file_get_contents($file->getRealPath()),
                    ];
                    $customFileMetadata[] = ['name' => $name, 'type' => 'text'];
                }
            }

            if (empty($customContent)) {
                return back()->withErrors([
                    'custom_files' => 'Upload at least one text or image file for custom-content planning.',
                ])->withInput();
            }
        }

        $logoPath = null;
        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')?->store('lesson-planner/logos', 'public');
        }

        try {
            $servicePayload = [
                'planType' => $planType,
                'grade' => $validated['grade'],
                'subject' => $validated['subject'] ?? null,
                'topic' => $validated['topic'] ?? null,
                'slos' => array_values(array_filter(array_map('trim', $validated['slos'] ?? []))),
                'subjects' => $subjects,
                'pblTheme' => $validated['pbl_theme'] ?? null,
                'duration' => $validated['duration'],
                'language' => $validated['language'],
                'objectives' => $validated['objectives'] ?? null,
            ];

            $result = $service->generateLessonPlan($servicePayload, $customContent);
        } catch (\Throwable $e) {
            return back()->withErrors([
                'planner' => $e->getMessage(),
            ])->withInput();
        }

        $entry = LessonPlannerEntry::query()->create([
            'user_id' => $request->user()->id,
            'role_context' => $context,
            'plan_type' => $planType,
            'grade' => (string) $validated['grade'],
            'request_payload' => [
                'plan_type' => $planType,
                'grade' => $validated['grade'],
                'subject' => $validated['subject'] ?? null,
                'topic' => $validated['topic'] ?? null,
                'slos' => array_values(array_filter(array_map('trim', $validated['slos'] ?? []))),
                'subjects' => $subjects,
                'pbl_theme' => $validated['pbl_theme'] ?? null,
                'duration' => $validated['duration'],
                'language' => $validated['language'],
                'objectives' => $validated['objectives'] ?? null,
                'custom_files' => $customFileMetadata,
            ],
            'lesson_plan' => (string) ($result['text'] ?? ''),
            'grounding_chunks' => $result['grounding_chunks'] ?? [],
            'logo_path' => $logoPath,
        ]);

        return redirect()
            ->route($routeBase.'.index', ['entry' => $entry->id])
            ->with('status', 'Lesson plan generated successfully.');
    }

    public function generatePresentation(Request $request, LessonPlannerEntry $entry, GeminiLessonPlannerService $service): RedirectResponse
    {
        $context = $this->contextFromRequest($request);
        $routeBase = $this->routeBaseFromContext($context);
        $this->authorizeEntry($request, $entry, $context);

        $validated = $request->validate([
            'include_images' => ['nullable', 'boolean'],
        ]);

        try {
            $slides = $service->generatePresentation(
                $entry->lesson_plan,
                (bool) ($validated['include_images'] ?? true)
            );
        } catch (\Throwable $e) {
            return back()->withErrors([
                'presentation' => $e->getMessage(),
            ]);
        }

        $entry->update([
            'presentation_slides' => $slides,
            'presentation_with_images' => (bool) ($validated['include_images'] ?? true),
        ]);

        return redirect()
            ->route($routeBase.'.index', ['entry' => $entry->id])
            ->with('status', 'Presentation generated successfully.');
    }

    public function generateQuiz(Request $request, LessonPlannerEntry $entry, GeminiLessonPlannerService $service): RedirectResponse
    {
        $context = $this->contextFromRequest($request);
        $routeBase = $this->routeBaseFromContext($context);
        $this->authorizeEntry($request, $entry, $context);

        $validated = $request->validate([
            'quiz_type' => ['required', Rule::in(self::QUIZ_TYPES)],
        ]);

        try {
            $quiz = $service->generateQuiz($entry->lesson_plan, (string) $validated['quiz_type']);
        } catch (\Throwable $e) {
            return back()->withErrors([
                'quiz' => $e->getMessage(),
            ]);
        }

        $entry->update([
            'quiz_type' => (string) $validated['quiz_type'],
            'quiz_text' => $quiz,
        ]);

        return redirect()
            ->route($routeBase.'.index', ['entry' => $entry->id])
            ->with('status', 'Quiz generated successfully.');
    }

    private function contextFromRequest(Request $request): string
    {
        $name = (string) $request->route()?->getName();

        return str_starts_with($name, 'principal.') ? 'principal' : 'teacher';
    }

    private function routeBaseFromContext(string $context): string
    {
        return $context === 'principal'
            ? 'principal.lesson-planner'
            : 'teacher.lesson-planner';
    }

    private function authorizeEntry(Request $request, LessonPlannerEntry $entry, string $context): void
    {
        abort_unless(
            $entry->user_id === $request->user()->id && $entry->role_context === $context,
            403
        );
    }

    private function isTextLikeMime(string $mime): bool
    {
        if (str_starts_with($mime, 'text/')) {
            return true;
        }

        return in_array($mime, [
            'application/json',
            'application/xml',
            'application/x-yaml',
            'text/csv',
        ], true);
    }

    /**
     * @return array<int, string>
     */
    private function splitList(string $raw): array
    {
        $parts = preg_split('/[\r\n,]+/', $raw) ?: [];

        return array_values(array_filter(array_map(
            static fn (string $item): string => trim($item),
            $parts
        )));
    }
}
