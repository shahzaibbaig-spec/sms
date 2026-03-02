<?php

namespace App\Http\Controllers;

use App\Models\ReportCard;
use App\Services\ReportCardPdfService;
use App\Services\Sis\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportCardWorkflowController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly ReportCardPdfService $reportCardPdfService
    ) {
    }

    public function review(Request $request, ReportCard $reportCard): JsonResponse|RedirectResponse
    {
        $this->authorize('review', $reportCard);

        $validated = $request->validate([
            'teacher_remark' => ['nullable', 'string', 'max:5000'],
        ]);

        $isAdminOverride = $request->user()?->hasRole('admin') || (bool) ($request->user()?->is_super_user ?? false);
        if (! $isAdminOverride && (string) $reportCard->status !== 'draft') {
            $message = ['message' => 'Only draft report cards can be reviewed.'];

            return $request->expectsJson() || $request->wantsJson()
                ? response()->json($message, 422)
                : back()->withErrors($message);
        }

        $reportCard->teacher_remark = $validated['teacher_remark'] ?? $reportCard->teacher_remark;
        $reportCard->status = 'reviewed';
        $reportCard->save();

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Report card moved to reviewed status.',
                'data' => $reportCard->fresh(),
            ]);
        }

        return back()->with('status', 'Report card moved to reviewed status.');
    }

    public function approve(Request $request, ReportCard $reportCard): JsonResponse|RedirectResponse
    {
        $this->authorize('approve', $reportCard);

        $validated = $request->validate([
            'principal_remark' => ['nullable', 'string', 'max:5000'],
        ]);

        $isAdminOverride = $request->user()?->hasRole('admin') || (bool) ($request->user()?->is_super_user ?? false);
        if (! $isAdminOverride && (string) $reportCard->status !== 'reviewed') {
            $message = ['message' => 'Only reviewed report cards can be approved.'];

            return $request->expectsJson() || $request->wantsJson()
                ? response()->json($message, 422)
                : back()->withErrors($message);
        }

        DB::transaction(function () use ($request, $reportCard, $validated): void {
            $oldValues = $reportCard->only(['status', 'principal_remark', 'approved_by', 'approved_at']);

            if (array_key_exists('principal_remark', $validated)) {
                $reportCard->principal_remark = $validated['principal_remark'];
            }

            $reportCard->status = 'approved';
            $reportCard->approved_by = (int) $request->user()->id;
            $reportCard->approved_at = now();
            $reportCard->save();

            $this->reportCardPdfService->generateAndStore($reportCard);

            $this->auditLogService->logModel(
                model: $reportCard,
                action: 'report_card_approved',
                oldValues: $oldValues,
                newValues: $reportCard->only(['status', 'principal_remark', 'approved_by', 'approved_at', 'pdf_path']),
                performedBy: $request->user(),
                request: $request
            );
        });

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Report card approved successfully.',
                'data' => $reportCard->fresh(),
            ]);
        }

        return back()->with('status', 'Report card approved successfully.');
    }

    public function publish(Request $request, ReportCard $reportCard): JsonResponse|RedirectResponse
    {
        $this->authorize('publish', $reportCard);

        if ((string) $reportCard->status !== 'approved') {
            $message = ['message' => 'Only approved report cards can be published.'];

            return $request->expectsJson() || $request->wantsJson()
                ? response()->json($message, 422)
                : back()->withErrors($message);
        }

        DB::transaction(function () use ($request, $reportCard): void {
            $oldValues = $reportCard->only(['status']);

            $reportCard->status = 'published';
            $reportCard->save();

            $this->reportCardPdfService->generateAndStore($reportCard);

            $this->auditLogService->logModel(
                model: $reportCard,
                action: 'report_card_published',
                oldValues: $oldValues,
                newValues: $reportCard->only(['status', 'pdf_path']),
                performedBy: $request->user(),
                request: $request
            );
        });

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Report card published successfully.',
                'data' => $reportCard->fresh(),
            ]);
        }

        return back()->with('status', 'Report card published successfully.');
    }

    public function download(Request $request, ReportCard $reportCard): BinaryFileResponse
    {
        $this->authorize('view', $reportCard);

        $pdfPath = $reportCard->pdf_path;
        if (! $pdfPath || ! Storage::disk('public')->exists($pdfPath)) {
            $pdfPath = $this->reportCardPdfService->generateAndStore($reportCard);
        }

        $studentCode = $reportCard->student?->admission_no
            ?: $reportCard->student?->admission_number
            ?: 'student_'.$reportCard->student_id;

        $downloadName = sprintf(
            'report_card_%s_%s_%s.pdf',
            strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', (string) $studentCode)),
            strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', (string) $reportCard->term)),
            strtolower((string) $reportCard->status)
        );

        return response()->download(storage_path('app/public/'.$pdfPath), $downloadName);
    }
}
