<?php

namespace App\Http\Controllers\Sis;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sis\ActivityStoreRequest;
use App\Models\Student;
use App\Models\StudentActivity;
use App\Services\Sis\AuditLogService;
use App\Support\SisStudentAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {
    }

    public function index(Request $request, Student $student): JsonResponse
    {
        $this->authorize('view', $student);

        if ($request->user()->hasRole('teacher') && ! SisStudentAccess::teacherCanAccessStudent($request->user(), $student)) {
            abort(403);
        }

        return response()->json(
            $student->activities()->latest('start_date')->paginate(25)
        );
    }

    public function store(ActivityStoreRequest $request, Student $student): JsonResponse
    {
        $this->authorize('view', $student);

        if ($request->user()->hasRole('teacher') && ! SisStudentAccess::teacherCanAccessStudent($request->user(), $student)) {
            abort(403);
        }

        $activity = StudentActivity::create([
            ...$request->validated(),
            'student_id' => $student->id,
        ]);

        $this->auditLogService->logModel(
            model: $activity,
            action: 'created',
            oldValues: null,
            newValues: $activity->toArray(),
            performedBy: $request->user(),
            request: $request
        );

        return response()->json($activity, 201);
    }
}
