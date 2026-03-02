<?php

namespace App\Http\Controllers\Sis;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sis\MedicalProfileUpdateRequest;
use App\Models\Student;
use App\Models\StudentMedicalProfile;
use App\Services\Sis\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicalProfileController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {
    }

    public function show(Request $request, Student $student): JsonResponse
    {
        $profile = $student->medicalProfile ?? new StudentMedicalProfile(['student_id' => $student->id]);
        $this->authorize('view', $profile);

        if ($request->user()->hasRole('principal') && ! $request->user()->hasRole('admin')) {
            return response()->json([
                'student_id' => $student->id,
                'blood_group' => $profile->blood_group,
                'allergies' => $profile->allergies,
                'conditions' => $profile->conditions,
                'notes' => $profile->notes,
            ]);
        }

        return response()->json($profile);
    }

    public function update(MedicalProfileUpdateRequest $request, Student $student): JsonResponse
    {
        $profile = $student->medicalProfile ?? new StudentMedicalProfile(['student_id' => $student->id]);
        $this->authorize('update', $profile);

        $oldValues = $student->medicalProfile?->toArray();

        $profile->student_id = $student->id;
        $profile->fill($request->validated());
        $profile->save();

        $this->auditLogService->logModel(
            model: $profile,
            action: $oldValues ? 'updated' : 'created',
            oldValues: $oldValues,
            newValues: $profile->fresh()->toArray(),
            performedBy: $request->user(),
            request: $request
        );

        return response()->json($profile->fresh());
    }
}
