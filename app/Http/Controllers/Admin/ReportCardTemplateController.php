<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReportCardTemplate;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReportCardTemplateController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $templates = ReportCardTemplate::query()
            ->withCount('reportCards')
            ->orderByDesc('is_active')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Report card templates loaded successfully.',
                'data' => $templates,
            ]);
        }

        return view('admin.report-card-templates.index', [
            'templates' => $templates,
        ]);
    }

    public function create(): View
    {
        return view('admin.report-card-templates.create', [
            'template' => new ReportCardTemplate([
                'grading_scale_type' => 'percentage',
                'show_attendance' => true,
                'show_teacher_remarks' => true,
                'show_principal_signature' => true,
                'layout_json' => [
                    'show_remarks' => true,
                    'show_principal_remarks' => true,
                    'show_gpa' => false,
                    'accent_color' => '#1f4e78',
                ],
                'is_active' => true,
            ]),
            'layoutJsonText' => '',
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $this->validateTemplate($request);

        $template = ReportCardTemplate::query()->create($validated);

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Report card template created successfully.',
                'data' => $template->fresh(),
            ], 201);
        }

        return redirect()
            ->route('admin.report-card-templates.edit', $template)
            ->with('status', 'Report card template created successfully.');
    }

    public function edit(ReportCardTemplate $reportCardTemplate): View
    {
        return view('admin.report-card-templates.edit', [
            'template' => $reportCardTemplate,
            'layoutJsonText' => $this->buildLayoutJsonText($reportCardTemplate),
        ]);
    }

    public function update(Request $request, ReportCardTemplate $reportCardTemplate): RedirectResponse|JsonResponse
    {
        $validated = $this->validateTemplate($request, $reportCardTemplate);

        if (
            $reportCardTemplate->is_active
            && ! $validated['is_active']
            && ! $this->hasAnotherActiveTemplate($reportCardTemplate->id)
        ) {
            throw ValidationException::withMessages([
                'is_active' => 'At least one active report card template is required.',
            ]);
        }

        $reportCardTemplate->fill($validated);
        $reportCardTemplate->save();

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Report card template updated successfully.',
                'data' => $reportCardTemplate->fresh(),
            ]);
        }

        return back()->with('status', 'Report card template updated successfully.');
    }

    public function destroy(Request $request, ReportCardTemplate $reportCardTemplate): RedirectResponse|JsonResponse
    {
        if ($reportCardTemplate->is_active && ! $this->hasAnotherActiveTemplate($reportCardTemplate->id)) {
            throw ValidationException::withMessages([
                'template' => 'At least one active report card template must remain.',
            ]);
        }

        try {
            $reportCardTemplate->delete();
        } catch (QueryException $exception) {
            $message = 'This template is in use by report cards and cannot be deleted.';

            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'message' => $message,
                ], 422);
            }

            return back()->withErrors(['template' => $message]);
        }

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Report card template deleted successfully.',
            ]);
        }

        return redirect()
            ->route('admin.report-card-templates.index')
            ->with('status', 'Report card template deleted successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateTemplate(Request $request, ?ReportCardTemplate $template = null): array
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('report_card_templates', 'name')->ignore($template?->id),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'grading_scale_type' => ['required', Rule::in(['percentage', 'grade', 'gpa', 'custom'])],
            'is_active' => ['nullable', 'boolean'],
            'show_attendance' => ['nullable', 'boolean'],
            'show_remarks' => ['nullable', 'boolean'],
            'show_principal_signature' => ['nullable', 'boolean'],
            'show_gpa' => ['nullable', 'boolean'],
            'school_name' => ['nullable', 'string', 'max:150'],
            'school_address' => ['nullable', 'string', 'max:255'],
            'accent_color' => ['nullable', 'regex:/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/'],
            'school_logo' => ['nullable', 'string', 'max:255'],
            'principal_signature' => ['nullable', 'string', 'max:255'],
            'layout_json' => ['nullable', 'string'],
        ]);

        $parsedLayoutJson = $this->decodeLayoutJson($validated['layout_json'] ?? null);
        $existingLayout = is_array($template?->layout_json) ? $template->layout_json : [];

        $layout = array_replace($existingLayout, $parsedLayoutJson);
        $layout['show_remarks'] = $request->boolean('show_remarks', true);
        $layout['show_principal_remarks'] = $request->boolean('show_remarks', true);
        $layout['show_gpa'] = $request->boolean('show_gpa');

        $optionalLayoutFields = [
            'school_name',
            'school_address',
            'accent_color',
            'school_logo',
            'principal_signature',
        ];

        foreach ($optionalLayoutFields as $field) {
            if ($request->filled($field)) {
                $layout[$field] = $validated[$field];
            } elseif (array_key_exists($field, $layout) && ! $request->has($field)) {
                // Preserve existing value when field is omitted.
                continue;
            } else {
                unset($layout[$field]);
            }
        }

        $layout = array_filter($layout, static fn ($value): bool => ! ($value === null || $value === ''));

        return [
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'grading_scale_type' => $validated['grading_scale_type'],
            'show_attendance' => $request->boolean('show_attendance', true),
            'show_teacher_remarks' => $request->boolean('show_remarks', true),
            'show_principal_signature' => $request->boolean('show_principal_signature', true),
            'layout_json' => $layout,
            'is_active' => $request->boolean('is_active', true),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeLayoutJson(?string $layoutJson): array
    {
        if ($layoutJson === null || trim($layoutJson) === '') {
            return [];
        }

        $decoded = json_decode($layoutJson, true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            throw ValidationException::withMessages([
                'layout_json' => 'Layout JSON must be a valid JSON object.',
            ]);
        }

        return $decoded;
    }

    private function hasAnotherActiveTemplate(int $excludeId): bool
    {
        return ReportCardTemplate::query()
            ->where('is_active', true)
            ->where('id', '!=', $excludeId)
            ->exists();
    }

    private function buildLayoutJsonText(ReportCardTemplate $template): string
    {
        $layout = is_array($template->layout_json) ? $template->layout_json : [];

        return empty($layout)
            ? ''
            : (json_encode($layout, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '');
    }
}

