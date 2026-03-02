<?php

namespace App\Http\Controllers\Sis;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sis\DisciplineDecisionRequest;
use App\Http\Requests\Sis\DisciplineIncidentStoreRequest;
use App\Models\Student;
use App\Models\StudentDisciplineIncident;
use App\Services\Sis\AuditLogService;
use App\Support\SisStudentAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DisciplineController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', StudentDisciplineIncident::class);

        $query = StudentDisciplineIncident::query()->with([
            'student:id,admission_no,admission_number,name,first_name,last_name',
            'createdBy:id,name',
            'approvedBy:id,name',
        ]);

        if ($request->user()->hasRole('teacher')) {
            $query->whereHas('student', function ($studentQuery) use ($request): void {
                SisStudentAccess::applyTeacherScope($studentQuery, $request->user());
            });
        }

        return response()->json($query->latest('date')->paginate(25));
    }

    public function store(DisciplineIncidentStoreRequest $request, Student $student): JsonResponse
    {
        $this->authorize('create', [StudentDisciplineIncident::class, $student]);

        $incident = StudentDisciplineIncident::create([
            ...$request->validated(),
            'student_id' => $student->id,
            'created_by' => $request->user()->id,
            'approved_by' => null,
            'approved_at' => null,
        ]);

        $this->auditLogService->logModel(
            model: $incident,
            action: 'created',
            oldValues: null,
            newValues: $incident->toArray(),
            performedBy: $request->user(),
            request: $request
        );

        return response()->json($incident, 201);
    }

    public function approve(DisciplineDecisionRequest $request, StudentDisciplineIncident $incident): JsonResponse
    {
        $this->authorize('approve', $incident);

        $oldValues = $incident->toArray();
        $incident->update([
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'action_taken' => $request->validated('action_taken') ?? $incident->action_taken,
        ]);

        $this->auditLogService->logModel(
            model: $incident,
            action: 'approved',
            oldValues: $oldValues,
            newValues: $incident->fresh()->toArray(),
            performedBy: $request->user(),
            request: $request
        );

        return response()->json($incident->fresh());
    }

    public function reject(DisciplineDecisionRequest $request, StudentDisciplineIncident $incident): JsonResponse
    {
        $this->authorize('approve', $incident);

        $oldValues = $incident->toArray();
        $remarks = trim((string) ($request->validated('remarks') ?? 'No reason provided'));
        $actionTaken = trim((string) ($request->validated('action_taken') ?? 'Rejected'));

        $incident->update([
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'action_taken' => "{$actionTaken} | {$remarks}",
        ]);

        $this->auditLogService->logModel(
            model: $incident,
            action: 'rejected',
            oldValues: $oldValues,
            newValues: $incident->fresh()->toArray(),
            performedBy: $request->user(),
            request: $request
        );

        return response()->json($incident->fresh());
    }
}
