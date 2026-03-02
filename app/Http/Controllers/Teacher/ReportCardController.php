<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ReportCard;
use App\Models\Student;
use App\Services\ReportCardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReportCardController extends Controller
{
    public function __construct(
        private readonly ReportCardService $reportCardService
    ) {
    }

    public function generate(Request $request): JsonResponse|RedirectResponse
    {
        abort_unless($request->user()?->can('reportcards.generate'), 403);

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'term' => ['required', 'string', 'max:100'],
            'report_card_template_id' => [
                'nullable',
                'integer',
                Rule::exists('report_card_templates', 'id')->where('is_active', true),
            ],
            'grading_scale_name' => ['nullable', 'string', 'max:100'],
            'teacher_remark' => ['nullable', 'string', 'max:5000'],
            'subject_remarks' => ['nullable', 'array'],
            'subject_remarks.*' => ['nullable', 'string', 'max:2000'],
        ]);

        $student = Student::query()
            ->select(['id', 'current_class_id', 'class_id'])
            ->findOrFail((int) $validated['student_id']);

        $this->authorize('generate', [ReportCard::class, $student]);

        try {
            $reportCard = $this->reportCardService->generate($validated, $request->user());
        } catch (ValidationException $exception) {
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'message' => 'Unable to generate report card.',
                    'errors' => $exception->errors(),
                ], 422);
            }

            throw $exception;
        }

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Report card generated successfully as draft.',
                'data' => $reportCard,
            ], 201);
        }

        return back()->with('status', 'Report card generated successfully as draft.');
    }
}
