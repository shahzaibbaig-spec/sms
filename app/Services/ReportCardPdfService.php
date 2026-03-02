<?php

namespace App\Services;

use App\Models\GradingScale;
use App\Models\ReportCard;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReportCardPdfService
{
    public function generateAndStore(ReportCard $reportCard): string
    {
        $reportCard->loadMissing([
            'template',
            'student',
            'academicYear',
            'schoolClass',
            'section',
            'approvedBy',
            'reportCardSubjects.subject',
        ]);

        $templateConfig = is_array($reportCard->template?->layout_json)
            ? $reportCard->template->layout_json
            : [];

        $schoolName = (string) ($templateConfig['school_name'] ?? config('app.name', 'School'));
        $schoolAddress = (string) ($templateConfig['school_address'] ?? '');
        $accentColor = (string) ($templateConfig['accent_color'] ?? '#1f4e78');
        $showRemarks = (bool) ($templateConfig['show_remarks'] ?? true);
        $showPrincipalRemarks = (bool) ($templateConfig['show_principal_remarks'] ?? true);
        $showGpa = (bool) ($templateConfig['show_gpa'] ?? false);
        $overallGpa = $showGpa ? $this->calculateOverallGpa($reportCard) : null;
        $schoolLogoDataUri = $this->resolveDataUri($templateConfig['school_logo'] ?? null, [
            'school-logo.png',
            'logo.png',
            'images/school-logo.png',
            'images/logo.png',
        ]);
        $principalSignatureDataUri = $this->resolveDataUri($templateConfig['principal_signature'] ?? null, [
            'signatures/principal-signature.png',
            'principal-signature.png',
        ]);

        $pdf = Pdf::loadView('reportcards.pdf', [
            'reportCard' => $reportCard,
            'schoolName' => $schoolName,
            'schoolAddress' => $schoolAddress,
            'accentColor' => $accentColor,
            'showRemarks' => $showRemarks,
            'showPrincipalRemarks' => $showPrincipalRemarks,
            'showGpa' => $showGpa,
            'overallGpa' => $overallGpa,
            'schoolLogoDataUri' => $schoolLogoDataUri,
            'principalSignatureDataUri' => $principalSignatureDataUri,
            'generatedAt' => now(),
        ])->setPaper('a4');

        $academicYearSlug = Str::slug((string) ($reportCard->academicYear?->name ?? now()->format('Y')));
        $termSlug = Str::slug((string) $reportCard->term);
        $statusSlug = Str::slug((string) $reportCard->status);
        $studentCode = Str::slug((string) ($reportCard->student?->admission_no ?: $reportCard->student?->admission_number ?: $reportCard->student_id));

        $path = sprintf(
            'report-cards/%s/report_card_%s_%s_%s.pdf',
            $academicYearSlug ?: now()->format('Y'),
            $studentCode ?: ('student_'.$reportCard->student_id),
            $termSlug ?: 'term',
            $statusSlug ?: 'draft'
        );

        Storage::disk('public')->put($path, $pdf->output());

        if ($reportCard->pdf_path !== $path) {
            $reportCard->pdf_path = $path;
            $reportCard->save();
        }

        return $path;
    }

    private function resolveDataUri(mixed $preferredPath, array $fallbackPublicPaths): ?string
    {
        $candidatePaths = [];

        if (is_string($preferredPath) && trim($preferredPath) !== '') {
            $candidatePaths[] = trim($preferredPath);
        }

        foreach ($fallbackPublicPaths as $fallbackPath) {
            $candidatePaths[] = $fallbackPath;
        }

        foreach ($candidatePaths as $relativePath) {
            $absolutePath = public_path(ltrim($relativePath, '/\\'));
            if (! is_file($absolutePath)) {
                continue;
            }

            $binary = file_get_contents($absolutePath);
            if ($binary === false) {
                continue;
            }

            $extension = strtolower((string) pathinfo($absolutePath, PATHINFO_EXTENSION));
            $mimeType = match ($extension) {
                'jpg', 'jpeg' => 'image/jpeg',
                'gif' => 'image/gif',
                'svg' => 'image/svg+xml',
                default => 'image/png',
            };

            return 'data:'.$mimeType.';base64,'.base64_encode($binary);
        }

        return null;
    }

    private function calculateOverallGpa(ReportCard $reportCard): ?float
    {
        $subjectPercentages = $reportCard->reportCardSubjects
            ->pluck('percentage')
            ->filter(static fn ($value): bool => $value !== null)
            ->map(static fn ($value): float => (float) $value)
            ->values();

        if ($subjectPercentages->isEmpty()) {
            return null;
        }

        $scales = GradingScale::query()
            ->whereNotNull('gpa')
            ->orderByDesc('min_percentage')
            ->get(['min_percentage', 'max_percentage', 'gpa']);

        if ($scales->isEmpty()) {
            return null;
        }

        $gpaPoints = [];
        foreach ($subjectPercentages as $percentage) {
            $matchedScale = $scales->first(static function (GradingScale $scale) use ($percentage): bool {
                $min = (float) $scale->min_percentage;
                $max = (float) $scale->max_percentage;

                return $percentage >= $min && $percentage <= $max;
            });

            if ($matchedScale && $matchedScale->gpa !== null) {
                $gpaPoints[] = (float) $matchedScale->gpa;
            }
        }

        if (empty($gpaPoints)) {
            return null;
        }

        return round(array_sum($gpaPoints) / count($gpaPoints), 2);
    }
}
