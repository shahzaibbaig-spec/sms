<?php

namespace App\Services\Sis;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentRegistrationService
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {
    }

    public function register(array $payload, User $performedBy, ?Request $request = null): Student
    {
        return DB::transaction(function () use ($payload, $performedBy, $request): Student {
            $guardianLinks = $payload['guardian_links'] ?? [];
            $initialEnrollment = $payload['initial_enrollment'] ?? null;

            unset($payload['guardian_links'], $payload['initial_enrollment']);

            if (empty($payload['name'] ?? null)) {
                $payload['name'] = trim(($payload['first_name'] ?? '').' '.($payload['last_name'] ?? ''));
            }

            $student = Student::create($payload);

            if (! empty($guardianLinks)) {
                foreach ($guardianLinks as $link) {
                    $student->guardians()->syncWithoutDetaching([
                        $link['guardian_id'] => [
                            'relationship_type' => $link['relationship_type'] ?? 'guardian',
                            'is_primary' => (bool) ($link['is_primary'] ?? false),
                        ],
                    ]);
                }
            }

            if (is_array($initialEnrollment) && ! empty($initialEnrollment)) {
                $enrollment = StudentEnrollment::create([
                    'student_id' => $student->id,
                    'academic_year_id' => $initialEnrollment['academic_year_id'],
                    'class_id' => $initialEnrollment['class_id'],
                    'section_id' => $initialEnrollment['section_id'] ?? null,
                    'roll_no' => $initialEnrollment['roll_no'] ?? null,
                    'status' => $initialEnrollment['status'] ?? 'active',
                ]);

                $this->syncStudentPlacementFromEnrollment($student, $enrollment);
            }

            $this->auditLogService->logModel(
                model: $student,
                action: 'created',
                oldValues: null,
                newValues: $student->fresh()->toArray(),
                performedBy: $performedBy,
                request: $request
            );

            return $student->fresh();
        });
    }

    private function syncStudentPlacementFromEnrollment(Student $student, StudentEnrollment $enrollment): void
    {
        $schoolClass = SchoolClass::find($enrollment->class_id);

        $student->update([
            'class_id' => $enrollment->class_id,
            'current_class_id' => $enrollment->class_id,
            'section_id' => $enrollment->section_id,
            'academic_class_id' => $schoolClass?->academic_class_id ?? $student->academic_class_id,
        ]);
    }
}
