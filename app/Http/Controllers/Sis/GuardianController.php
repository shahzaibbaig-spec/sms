<?php

namespace App\Http\Controllers\Sis;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sis\GuardianAttachRequest;
use App\Http\Requests\Sis\GuardianUpdateContactRequest;
use App\Models\Guardian;
use App\Models\Student;
use App\Services\Sis\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuardianController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {
    }

    public function index(Request $request): View|JsonResponse
    {
        abort_unless($request->user()->can('sis.guardians.view'), 403);

        $search = trim((string) $request->query('search', $request->query('q', '')));

        $query = Guardian::query()->withCount('students');

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('guardian_code', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('cnic', 'like', "%{$search}%");
            });
        }

        $guardians = $query->latest()->paginate(25)->withQueryString();

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json($guardians);
        }

        return view('sis.guardians.index', [
            'guardians' => $guardians,
            'search' => $search,
            'panelTitle' => 'Admin Panel - SIS Guardians',
        ]);
    }

    public function create(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('sis.guardians.update'), 403);

        return response()->json([
            'fields' => [
                'guardian_code',
                'first_name',
                'last_name',
                'cnic',
                'phone',
                'email',
                'occupation',
                'is_active',
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('sis.guardians.update'), 403);

        $validated = $request->validate([
            'guardian_code' => ['nullable', 'string', 'max:50', 'unique:guardians,guardian_code'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'cnic' => ['nullable', 'string', 'max:25'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'occupation' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $guardian = Guardian::create([
            ...$validated,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        $this->auditLogService->logModel(
            model: $guardian,
            action: 'created',
            oldValues: null,
            newValues: $guardian->toArray(),
            performedBy: $request->user(),
            request: $request
        );

        return response()->json($guardian, 201);
    }

    public function show(Request $request, Guardian $guardian): JsonResponse
    {
        abort_unless($request->user()->can('sis.guardians.view'), 403);

        return response()->json($guardian->load('students:id,admission_no,admission_number,name,first_name,last_name'));
    }

    public function edit(Request $request, Guardian $guardian): JsonResponse
    {
        abort_unless($request->user()->can('sis.guardians.update'), 403);

        return response()->json([
            'guardian' => $guardian,
            'fields' => [
                'guardian_code',
                'first_name',
                'last_name',
                'cnic',
                'phone',
                'email',
                'occupation',
                'is_active',
            ],
        ]);
    }

    public function update(Request $request, Guardian $guardian): JsonResponse
    {
        abort_unless($request->user()->can('sis.guardians.update'), 403);

        $validated = $request->validate([
            'guardian_code' => ['nullable', 'string', 'max:50', 'unique:guardians,guardian_code,'.$guardian->id],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'cnic' => ['nullable', 'string', 'max:25'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'occupation' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $oldValues = $guardian->toArray();
        $guardian->update([
            ...$validated,
            'is_active' => (bool) ($validated['is_active'] ?? $guardian->is_active),
        ]);

        $this->auditLogService->logModel(
            model: $guardian,
            action: 'updated',
            oldValues: $oldValues,
            newValues: $guardian->fresh()->toArray(),
            performedBy: $request->user(),
            request: $request
        );

        return response()->json($guardian->fresh());
    }

    public function destroy(Request $request, Guardian $guardian): JsonResponse
    {
        abort_unless($request->user()->can('sis.guardians.update'), 403);

        $oldValues = $guardian->toArray();
        $guardianId = (int) $guardian->id;
        $guardian->delete();

        $this->auditLogService->log(
            entityType: Guardian::class,
            entityId: $guardianId,
            action: 'deleted',
            oldValues: $oldValues,
            newValues: null,
            performedBy: $request->user(),
            request: $request
        );

        return response()->json(['message' => 'Guardian deleted successfully.']);
    }

    public function attach(GuardianAttachRequest $request, Student $student): JsonResponse
    {
        $this->authorize('update', $student);

        $validated = $request->validated();
        $guardianId = (int) $validated['guardian_id'];
        $relationshipType = $validated['relationship_type'] ?? 'guardian';
        $isPrimary = (bool) ($validated['is_primary'] ?? false);

        $oldLinks = $student->guardians()->pluck('guardians.id')->all();

        if ($isPrimary) {
            foreach ($student->guardians()->pluck('guardians.id')->all() as $existingGuardianId) {
                $student->guardians()->updateExistingPivot($existingGuardianId, ['is_primary' => false]);
            }
        }

        $student->guardians()->syncWithoutDetaching([
            $guardianId => [
                'relationship_type' => $relationshipType,
                'is_primary' => $isPrimary,
            ],
        ]);

        $newLinks = $student->guardians()->pluck('guardians.id')->all();

        $this->auditLogService->log(
            entityType: Student::class,
            entityId: (int) $student->id,
            action: 'guardian_attached',
            oldValues: ['guardian_ids' => $oldLinks],
            newValues: ['guardian_ids' => $newLinks, 'attached_guardian_id' => $guardianId],
            performedBy: $request->user(),
            request: $request
        );

        return response()->json($student->load('guardians'));
    }

    public function detach(Request $request, Student $student, Guardian $guardian): JsonResponse
    {
        $this->authorize('update', $student);
        abort_unless($request->user()->can('sis.guardians.update'), 403);

        $oldLinks = $student->guardians()->pluck('guardians.id')->all();
        $student->guardians()->detach($guardian->id);
        $newLinks = $student->guardians()->pluck('guardians.id')->all();

        $this->auditLogService->log(
            entityType: Student::class,
            entityId: (int) $student->id,
            action: 'guardian_detached',
            oldValues: ['guardian_ids' => $oldLinks],
            newValues: ['guardian_ids' => $newLinks, 'detached_guardian_id' => $guardian->id],
            performedBy: $request->user(),
            request: $request
        );

        return response()->json($student->load('guardians'));
    }

    public function updateContact(GuardianUpdateContactRequest $request, Guardian $guardian): JsonResponse
    {
        abort_unless($request->user()->hasAnyRole(['admin', 'principal']), 403);

        $oldValues = $guardian->toArray();
        $guardian->update($request->validated());

        $this->auditLogService->logModel(
            model: $guardian,
            action: 'contact_updated',
            oldValues: $oldValues,
            newValues: $guardian->fresh()->toArray(),
            performedBy: $request->user(),
            request: $request
        );

        return response()->json($guardian->fresh());
    }
}
