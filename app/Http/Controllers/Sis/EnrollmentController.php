<?php

namespace App\Http\Controllers\Sis;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sis\EnrollmentChangeSectionRequest;
use App\Http\Requests\Sis\EnrollmentPromoteRequest;
use App\Http\Requests\Sis\EnrollmentSetRollNoRequest;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Services\Sis\StudentPromotionService;
use Illuminate\Http\JsonResponse;

class EnrollmentController extends Controller
{
    public function __construct(
        protected StudentPromotionService $promotionService
    ) {
    }

    public function promote(EnrollmentPromoteRequest $request, Student $student): JsonResponse
    {
        $this->authorize('update', $student);

        $enrollment = $this->promotionService->promote(
            student: $student,
            payload: $request->validated(),
            performedBy: $request->user(),
            request: $request
        );

        return response()->json($enrollment->load(['academicYear', 'schoolClass', 'section']), 201);
    }

    public function changeSection(EnrollmentChangeSectionRequest $request, StudentEnrollment $enrollment): JsonResponse
    {
        $this->authorize('update', $enrollment->student);

        $updated = $this->promotionService->changeSection(
            enrollment: $enrollment,
            sectionId: (int) $request->validated('section_id'),
            performedBy: $request->user(),
            request: $request
        );

        return response()->json($updated->load(['academicYear', 'schoolClass', 'section']));
    }

    public function setRollNo(EnrollmentSetRollNoRequest $request, StudentEnrollment $enrollment): JsonResponse
    {
        $this->authorize('update', $enrollment->student);

        $updated = $this->promotionService->setRollNo(
            enrollment: $enrollment,
            rollNo: (string) $request->validated('roll_no'),
            performedBy: $request->user(),
            request: $request
        );

        return response()->json($updated->load(['academicYear', 'schoolClass', 'section']));
    }
}
