<?php

namespace App\Services\Sis;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentPromotionService
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {
    }

    public function promote(Student $student, array $payload, User $performedBy, ?Request $request = null): StudentEnrollment
    {
        return DB::transaction(function () use ($student, $payload, $performedBy, $request): StudentEnrollment {
            $existing = StudentEnrollment::query()
                ->where('student_id', $student->id)
                ->where('academic_year_id', $payload['academic_year_id'])
                ->first();

            $oldEnrollment = $existing?->toArray();

            $enrollment = StudentEnrollment::updateOrCreate(
                [
                    'student_id' => $student->id,
                    'academic_year_id' => $payload['academic_year_id'],
                ],
                [
                    'class_id' => $payload['class_id'],
                    'section_id' => $payload['section_id'] ?? null,
                    'roll_no' => $payload['roll_no'] ?? null,
                    'status' => $payload['status'] ?? 'active',
                ]
            );

            $this->syncStudentPlacement($student, $enrollment);

            $this->auditLogService->logModel(
                model: $enrollment,
                action: $existing ? 'promoted_updated' : 'promoted_created',
                oldValues: $oldEnrollment,
                newValues: $enrollment->fresh()->toArray(),
                performedBy: $performedBy,
                request: $request
            );

            return $enrollment->fresh();
        });
    }

    public function changeSection(StudentEnrollment $enrollment, int $sectionId, User $performedBy, ?Request $request = null): StudentEnrollment
    {
        return DB::transaction(function () use ($enrollment, $sectionId, $performedBy, $request): StudentEnrollment {
            $old = $enrollment->toArray();
            $enrollment->update(['section_id' => $sectionId]);

            $this->syncStudentPlacement($enrollment->student, $enrollment->fresh());

            $this->auditLogService->logModel(
                model: $enrollment,
                action: 'section_changed',
                oldValues: $old,
                newValues: $enrollment->fresh()->toArray(),
                performedBy: $performedBy,
                request: $request
            );

            return $enrollment->fresh();
        });
    }

    public function setRollNo(StudentEnrollment $enrollment, string $rollNo, User $performedBy, ?Request $request = null): StudentEnrollment
    {
        $old = $enrollment->toArray();
        $enrollment->update(['roll_no' => $rollNo]);

        $this->auditLogService->logModel(
            model: $enrollment,
            action: 'roll_no_updated',
            oldValues: $old,
            newValues: $enrollment->fresh()->toArray(),
            performedBy: $performedBy,
            request: $request
        );

        return $enrollment->fresh();
    }

    private function syncStudentPlacement(Student $student, StudentEnrollment $enrollment): void
    {
        $class = SchoolClass::find($enrollment->class_id);

        $student->update([
            'class_id' => $enrollment->class_id,
            'current_class_id' => $enrollment->class_id,
            'section_id' => $enrollment->section_id,
            'academic_class_id' => $class?->academic_class_id ?? $student->academic_class_id,
        ]);
    }
}
