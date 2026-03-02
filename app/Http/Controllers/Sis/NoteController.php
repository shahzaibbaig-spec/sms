<?php

namespace App\Http\Controllers\Sis;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sis\NoteStoreRequest;
use App\Models\Student;
use App\Models\StudentNote;
use App\Services\Sis\AuditLogService;
use App\Support\SisStudentAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NoteController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {
    }

    public function index(Request $request, Student $student): JsonResponse
    {
        $this->authorize('view', $student);
        abort_unless($request->user()->can('sis.notes.view'), 403);

        if ($request->user()->hasRole('teacher') && ! SisStudentAccess::teacherCanAccessStudent($request->user(), $student)) {
            abort(403);
        }

        $query = $student->notes()->with(['createdBy:id,name', 'updatedBy:id,name']);
        $this->applyVisibilityScope($query, $request);

        return response()->json($query->latest()->paginate(25));
    }

    public function store(NoteStoreRequest $request, Student $student): JsonResponse
    {
        $this->authorize('view', $student);

        if ($request->user()->hasRole('teacher') && ! SisStudentAccess::teacherCanAccessStudent($request->user(), $student)) {
            abort(403);
        }

        $data = $request->validated();
        $scope = $data['visibility_scope'] ?? 'all_staff';

        if ($request->user()->hasRole('teacher') && ! in_array($scope, ['all_staff', 'teachers_only'], true)) {
            abort(403, 'Teachers can only create all_staff or teachers_only notes.');
        }

        if ($request->user()->hasRole('principal') && ! in_array($scope, ['all_staff', 'principal_only'], true)) {
            abort(403, 'Principal can only create all_staff or principal_only notes.');
        }

        $note = StudentNote::create([
            'student_id' => $student->id,
            'note' => $data['note'],
            'visibility_scope' => $scope,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        $this->auditLogService->logModel(
            model: $note,
            action: 'created',
            oldValues: null,
            newValues: $note->toArray(),
            performedBy: $request->user(),
            request: $request
        );

        return response()->json($note, 201);
    }

    private function applyVisibilityScope(Builder $query, Request $request): void
    {
        $user = $request->user();

        if ($user->hasRole('admin')) {
            return;
        }

        if ($user->hasRole('principal')) {
            $query->whereIn('visibility_scope', ['all_staff', 'principal_only']);
            return;
        }

        if ($user->hasRole('teacher')) {
            $query->whereIn('visibility_scope', ['all_staff', 'teachers_only']);
            return;
        }

        $query->whereIn('visibility_scope', ['all_staff']);
    }
}
