<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\AttendanceRecord;
use App\Models\Exam;
use App\Models\GradingScale;
use App\Models\Mark;
use App\Models\ReportCard;
use App\Models\ReportCardSubject;
use App\Models\ReportCardTemplate;
use App\Models\Student;
use App\Models\User;
use App\Support\TeacherAssignmentAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReportCardService
{
    /**
     * Generate or refresh a draft report card for a student/term.
     *
     * @param  array{
     *     student_id:int,
     *     academic_year_id:int,
     *     term:string,
     *     report_card_template_id?:int|null,
     *     grading_scale_name?:string|null,
     *     teacher_remark?:string|null,
     *     subject_remarks?:array<int|string, string|null>
     * }  $payload
     */
    public function generate(array $payload, User $actor): ReportCard
    {
        return DB::transaction(function () use ($payload, $actor): ReportCard {
            $student = Student::query()
                ->select(['id', 'current_class_id', 'class_id', 'section_id'])
                ->findOrFail((int) $payload['student_id']);

            $academicYear = AcademicYear::query()
                ->select(['id', 'start_date', 'end_date'])
                ->findOrFail((int) $payload['academic_year_id']);

            $term = trim((string) $payload['term']);
            if ($term === '') {
                throw ValidationException::withMessages([
                    'term' => 'Term is required.',
                ]);
            }

            $classId = (int) ($student->current_class_id ?: $student->class_id ?: 0);
            $sectionId = (int) ($student->section_id ?: 0);

            if ($classId <= 0 || $sectionId <= 0) {
                throw ValidationException::withMessages([
                    'student_id' => 'Student must have class and section assigned before report card generation.',
                ]);
            }

            if ($actor->hasRole('teacher') && ! TeacherAssignmentAccess::canAccessStudentClass($actor, $classId)) {
                throw new AuthorizationException('You can only generate report cards for your assigned classes.');
            }

            $template = $this->resolveTemplate($payload);
            $gradeScaleName = isset($payload['grading_scale_name']) ? trim((string) $payload['grading_scale_name']) : null;
            $gradingScales = $this->loadGradingScales($gradeScaleName);
            $subjectRemarks = is_array($payload['subject_remarks'] ?? null) ? $payload['subject_remarks'] : [];

            $subjectMarkRows = Mark::query()
                ->selectRaw('subject_id')
                ->selectRaw('SUM(COALESCE(total_marks, 0)) as total_marks_sum')
                ->selectRaw('SUM(COALESCE(obtained_marks, marks_obtained, 0)) as obtained_marks_sum')
                ->where('student_id', $student->id)
                ->where('term', $term)
                ->where('school_class_id', $classId)
                ->whereNotNull('subject_id')
                ->groupBy('subject_id')
                ->get();

            if ($subjectMarkRows->isEmpty()) {
                throw ValidationException::withMessages([
                    'term' => 'No marks found for selected student and term.',
                ]);
            }

            $totalMarks = round((float) $subjectMarkRows->sum('total_marks_sum'), 2);
            $obtainedMarks = round((float) $subjectMarkRows->sum('obtained_marks_sum'), 2);

            if ($totalMarks <= 0) {
                throw ValidationException::withMessages([
                    'term' => 'Total marks cannot be zero for report card generation.',
                ]);
            }

            $overallPercentage = round(($obtainedMarks / $totalMarks) * 100, 2);
            $overallGrade = $this->resolveGrade($overallPercentage, $gradingScales);
            $attendancePercentage = $this->calculateAttendancePercentage(
                studentId: $student->id,
                classId: $classId,
                sectionId: $sectionId,
                term: $term,
                academicYear: $academicYear
            );

            $reportCard = ReportCard::query()
                ->where('student_id', $student->id)
                ->where('academic_year_id', $academicYear->id)
                ->where('term', $term)
                ->first();

            if ($reportCard && in_array((string) $reportCard->status, ['approved', 'published'], true)) {
                throw ValidationException::withMessages([
                    'term' => 'Approved/published report cards cannot be regenerated as draft.',
                ]);
            }

            if (! $reportCard) {
                $reportCard = new ReportCard();
                $reportCard->student_id = $student->id;
                $reportCard->academic_year_id = $academicYear->id;
                $reportCard->term = $term;
            }

            $reportCard->report_card_template_id = $template->id;
            $reportCard->class_id = $classId;
            $reportCard->section_id = $sectionId;
            $reportCard->total_marks = $totalMarks;
            $reportCard->obtained_marks = $obtainedMarks;
            $reportCard->percentage = $overallPercentage;
            $reportCard->overall_grade = $overallGrade;
            $reportCard->attendance_percentage = $attendancePercentage;
            $reportCard->teacher_remark = isset($payload['teacher_remark']) ? (string) $payload['teacher_remark'] : $reportCard->teacher_remark;
            $reportCard->status = 'draft';
            $reportCard->generated_by = (int) $actor->id;
            $reportCard->approved_by = null;
            $reportCard->approved_at = null;
            $reportCard->save();

            ReportCardSubject::query()
                ->where('report_card_id', $reportCard->id)
                ->delete();

            $now = now();
            $subjectRowsToInsert = [];

            foreach ($subjectMarkRows as $row) {
                $subjectId = (int) ($row->subject_id ?? 0);
                if ($subjectId <= 0) {
                    continue;
                }

                $subjectTotal = round((float) ($row->total_marks_sum ?? 0), 2);
                $subjectObtained = round((float) ($row->obtained_marks_sum ?? 0), 2);
                $subjectPercentage = $subjectTotal > 0
                    ? round(($subjectObtained / $subjectTotal) * 100, 2)
                    : 0.0;

                $subjectRowsToInsert[] = [
                    'report_card_id' => $reportCard->id,
                    'subject_id' => $subjectId,
                    'total_marks' => $subjectTotal,
                    'obtained_marks' => $subjectObtained,
                    'percentage' => $subjectPercentage,
                    'grade' => $this->resolveGrade($subjectPercentage, $gradingScales),
                    'remarks' => $this->resolveSubjectRemark($subjectRemarks, $subjectId),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (empty($subjectRowsToInsert)) {
                throw ValidationException::withMessages([
                    'term' => 'No subject-level marks available for report card subjects.',
                ]);
            }

            ReportCardSubject::query()->insert($subjectRowsToInsert);

            return $reportCard->fresh([
                'template',
                'student',
                'academicYear',
                'schoolClass',
                'section',
                'reportCardSubjects.subject',
            ]);
        });
    }

    private function resolveTemplate(array $payload): ReportCardTemplate
    {
        $templateId = isset($payload['report_card_template_id'])
            ? (int) $payload['report_card_template_id']
            : 0;

        if ($templateId > 0) {
            $selectedTemplate = ReportCardTemplate::query()->findOrFail($templateId);
            if (! $selectedTemplate->is_active) {
                throw ValidationException::withMessages([
                    'report_card_template_id' => 'Selected report card template is inactive.',
                ]);
            }

            return $selectedTemplate;
        }

        $template = ReportCardTemplate::query()
            ->where('is_active', true)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();

        if (! $template) {
            throw ValidationException::withMessages([
                'report_card_template_id' => 'No active report card template found.',
            ]);
        }

        return $template;
    }

    private function loadGradingScales(?string $gradingScaleName): Collection
    {
        $query = GradingScale::query()
            ->select(['id', 'name', 'min_percentage', 'max_percentage', 'grade'])
            ->orderByDesc('min_percentage');

        if ($gradingScaleName !== null && $gradingScaleName !== '') {
            $query->where('name', $gradingScaleName);
        }

        $scales = $query->get();

        if ($scales->isEmpty()) {
            throw ValidationException::withMessages([
                'grading_scale_name' => 'No grading scale rules are configured.',
            ]);
        }

        return $scales;
    }

    private function resolveGrade(float $percentage, Collection $scales): ?string
    {
        $matched = $scales->first(function (GradingScale $scale) use ($percentage): bool {
            $min = (float) $scale->min_percentage;
            $max = (float) $scale->max_percentage;

            return $percentage >= $min && $percentage <= $max;
        });

        return $matched?->grade;
    }

    private function resolveSubjectRemark(array $subjectRemarks, int $subjectId): ?string
    {
        if (array_key_exists($subjectId, $subjectRemarks)) {
            return $subjectRemarks[$subjectId];
        }

        $stringKey = (string) $subjectId;
        if (array_key_exists($stringKey, $subjectRemarks)) {
            return $subjectRemarks[$stringKey];
        }

        return null;
    }

    private function calculateAttendancePercentage(
        int $studentId,
        int $classId,
        int $sectionId,
        string $term,
        AcademicYear $academicYear
    ): float {
        [$dateFrom, $dateTo] = $this->resolveAttendanceWindow($term, $academicYear);

        $attendanceSummary = AttendanceRecord::query()
            ->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')
            ->where('attendance_records.student_id', $studentId)
            ->where('attendance_sessions.class_id', $classId)
            ->where('attendance_sessions.section_id', $sectionId)
            ->whereIn('attendance_sessions.status', ['submitted', 'locked'])
            ->whereBetween(
                DB::raw('DATE(COALESCE(attendance_sessions.attendance_date, attendance_sessions.date))'),
                [$dateFrom, $dateTo]
            )
            ->selectRaw('COUNT(*) as total_sessions')
            ->selectRaw("SUM(CASE WHEN attendance_records.status IN ('present', 'late') THEN 1 ELSE 0 END) as present_like_sessions")
            ->first();

        $totalSessions = (int) ($attendanceSummary?->total_sessions ?? 0);
        $presentLikeSessions = (int) ($attendanceSummary?->present_like_sessions ?? 0);

        if ($totalSessions <= 0) {
            return 0.0;
        }

        return round(($presentLikeSessions / $totalSessions) * 100, 2);
    }

    /**
     * @return array{0:string, 1:string}
     */
    private function resolveAttendanceWindow(string $term, AcademicYear $academicYear): array
    {
        $startYear = (int) ($academicYear->start_date?->format('Y') ?? now()->year);
        $endYear = (int) ($academicYear->end_date?->format('Y') ?? $startYear);

        $examWindow = Exam::query()
            ->where('term', $term)
            ->whereBetween('year', [min($startYear, $endYear), max($startYear, $endYear)])
            ->whereNotNull('start_date')
            ->selectRaw('MIN(start_date) as min_start_date')
            ->selectRaw('MAX(COALESCE(end_date, start_date)) as max_end_date')
            ->first();

        $dateFrom = $examWindow?->min_start_date ?: $academicYear->start_date?->toDateString();
        $dateTo = $examWindow?->max_end_date ?: $academicYear->end_date?->toDateString();

        if (! $dateFrom || ! $dateTo) {
            $today = now()->toDateString();

            return [$today, $today];
        }

        if ($dateFrom > $dateTo) {
            return [$dateTo, $dateFrom];
        }

        return [$dateFrom, $dateTo];
    }
}
