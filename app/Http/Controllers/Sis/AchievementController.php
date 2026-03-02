<?php

namespace App\Http\Controllers\Sis;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sis\AchievementStoreRequest;
use App\Models\Student;
use App\Models\StudentAchievement;
use App\Services\Sis\AuditLogService;
use App\Support\SisStudentAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AchievementController extends Controller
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
            $student->achievements()->latest('date')->paginate(25)
        );
    }

    public function store(AchievementStoreRequest $request, Student $student): JsonResponse
    {
        $this->authorize('view', $student);

        if ($request->user()->hasRole('teacher') && ! SisStudentAccess::teacherCanAccessStudent($request->user(), $student)) {
            abort(403);
        }

        $achievement = StudentAchievement::create([
            ...$request->validated(),
            'student_id' => $student->id,
        ]);

        $this->auditLogService->logModel(
            model: $achievement,
            action: 'created',
            oldValues: null,
            newValues: $achievement->toArray(),
            performedBy: $request->user(),
            request: $request
        );

        return response()->json($achievement, 201);
    }
}
