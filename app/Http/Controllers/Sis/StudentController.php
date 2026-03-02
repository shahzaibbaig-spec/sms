<?php

namespace App\Http\Controllers\Sis;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sis\StudentStoreRequest;
use App\Http\Requests\Sis\StudentUpdateRequest;
use App\Models\AcademicClass;
use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\ClassTeacher;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAchievement;
use App\Models\StudentDisciplineIncident;
use App\Models\StudentDocument;
use App\Models\StudentEnrollment;
use App\Models\StudentMedicalProfile;
use App\Models\StudentNote;
use App\Models\User;
use App\Services\Sis\AuditLogService;
use App\Services\Sis\StudentRegistrationService;
use App\Support\SisStudentAccess;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function __construct(
        protected StudentRegistrationService $registrationService,
        protected AuditLogService $auditLogService
    ) {
    }

    public function index(Request $request): View|JsonResponse
    {
        $this->authorize('viewAny', Student::class);

        $students = $this->buildStudentListQuery($request)->orderBy('admission_number')->paginate(25)->withQueryString();

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json($students);
        }

        return $this->renderIndexView($request, $students);
    }

    public function teacherIndex(Request $request): View|JsonResponse
    {
        abort_unless($request->user()->hasRole('teacher'), 403);
        $this->authorize('viewAny', Student::class);

        $students = $this->buildStudentListQuery($request)->orderBy('admission_number')->paginate(25)->withQueryString();

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json($students);
        }

        return $this->renderIndexView($request, $students);
    }

    public function accountsIndex(Request $request): View|JsonResponse
    {
        abort_unless($request->user()->hasRole('accounts'), 403);
        $this->authorize('viewAny', Student::class);

        $students = $this->buildStudentListQuery($request, billingView: true)->orderBy('admission_number')->paginate(25)->withQueryString();

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json($students);
        }

        return $this->renderIndexView($request, $students, billingView: true);
    }

    public function globalSearch(Request $request): JsonResponse
    {
        return $this->search($request);
    }

    public function search(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Student::class);

        $validated = $request->validate([
            'q' => ['required', 'string', 'max:120'],
        ]);

        $search = trim((string) $validated['q']);

        if ($search === '') {
            return response()->json(['data' => []]);
        }

        $query = Student::query()
            ->select([
                'id',
                'admission_no',
                'admission_number',
                'name',
                'first_name',
                'last_name',
                'father_name',
                'current_class_id',
                'section_id',
                'status',
            ])
            ->with([
                'schoolClass:id,name,section',
                'section:id,name',
            ])
            ->where(function (Builder $builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('admission_no', 'like', "%{$search}%")
                    ->orWhere('admission_number', 'like', "%{$search}%");
            });

        if ($request->user()->hasRole('teacher')) {
            SisStudentAccess::applyTeacherScope($query, $request->user());
        }

        $canOpenProfile = $request->user()->hasAnyRole(['admin', 'principal', 'teacher']);

        $students = $query
            ->orderBy('name')
            ->limit(10)
            ->get()
            ->map(function (Student $student) use ($canOpenProfile): array {
                $admissionNumber = (string) ($student->admission_no ?: $student->admission_number ?: 'N/A');

                return [
                    'id' => $student->id,
                    'name' => $student->full_name ?: 'N/A',
                    'admission_no' => $admissionNumber,
                    'father_name' => $student->father_name,
                    'class' => $student->schoolClass?->name,
                    'section' => $student->section?->name,
                    'status' => $student->status,
                    'profile_url' => $canOpenProfile ? route('sis.students.show', $student) : null,
                ];
            })
            ->values();

        return response()->json(['data' => $students]);
    }

    public function create(): JsonResponse
    {
        $this->authorize('create', Student::class);

        return response()->json([
            'fields' => [
                'admission_number',
                'admission_no',
                'first_name',
                'last_name',
                'father_name',
                'phone',
                'date_of_birth',
                'gender',
                'admission_date',
                'class_id',
                'section_id',
                'academic_class_id',
            ],
            'classes' => SchoolClass::query()->orderBy('name')->get(['id', 'name', 'section']),
            'sections' => Section::query()->orderBy('name')->get(['id', 'name', 'academic_class_id']),
            'academic_classes' => AcademicClass::query()->orderBy('name')->get(['id', 'name']),
            'academic_years' => AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name', 'is_current']),
        ]);
    }

    public function store(StudentStoreRequest $request): JsonResponse
    {
        $student = $this->registrationService->register(
            payload: $request->validated(),
            performedBy: $request->user(),
            request: $request
        );

        return response()->json($student->load(['schoolClass', 'section']), 201);
    }

    public function show(Request $request, Student $student): View|JsonResponse
    {
        $this->authorize('view', $student);

        if ($request->expectsJson()) {
            $student->load([
                'schoolClass',
                'section',
                'guardians',
                'enrollments.academicYear',
                'enrollments.schoolClass',
                'enrollments.section',
            ]);

            return response()->json($student);
        }

        $student->load([
            'schoolClass:id,name,section',
            'section:id,name',
        ]);

        $currentEnrollment = $student->enrollments()
            ->with([
                'academicYear:id,name',
                'schoolClass:id,name,section',
                'section:id,name',
            ])
            ->latest('id')
            ->first();

        $user = $request->user();
        $isAdmin = $user->hasRole('admin');
        $canViewDetailedProfile = $this->canViewDetailedProfile($user, $student);

        return view('sis.students.show', [
            'student' => $student,
            'currentEnrollment' => $currentEnrollment,
            'quickActions' => [
                'canEdit' => $user->can('update', $student),
                'editUrl' => $isAdmin
                    ? route('admin.sis.students.edit', $student)
                    : null,
                'canManageEnrollment' => $user->can('sis.enrollments.manage') && $user->hasAnyRole(['admin', 'principal']),
                'canUploadDocument' => $user->can('upload', [StudentDocument::class, $student]),
                'canAddNote' => $user->can('sis.notes.create'),
                'canAddDiscipline' => $user->can('create', [StudentDisciplineIncident::class, $student]),
                'canAddAchievement' => $user->can('sis.notes.create'),
                'canExportProfile' => $canViewDetailedProfile,
                'profilePdfUrl' => $canViewDetailedProfile ? route('sis.students.profile-pdf', $student) : null,
            ],
            'tabEndpoints' => [
                'overview' => route('sis.students.tabs.overview', $student),
                'guardians' => route('sis.students.tabs.guardians', $student),
                'enrollment' => route('sis.students.tabs.enrollment', $student),
                'attendance' => route('sis.students.tabs.attendance', $student),
                'marks' => route('sis.students.tabs.marks', $student),
                'fees' => route('sis.students.tabs.fees', $student),
                'medical' => route('sis.students.tabs.medical', $student),
                'discipline' => route('sis.students.tabs.discipline', $student),
                'achievements' => route('sis.students.tabs.achievements', $student),
                'documents' => route('sis.students.tabs.documents', $student),
                'notes' => route('sis.students.tabs.notes', $student),
            ],
        ]);
    }

    public function profilePdf(Request $request, Student $student)
    {
        $this->authorize('view', $student);

        abort_unless(
            $this->canViewDetailedProfile($request->user(), $student),
            403,
            'Only class teachers, principal, and admin can export full student profile details.'
        );

        $student->load([
            'schoolClass:id,name,section',
            'section:id,name',
            'guardians:id,first_name,last_name,cnic,phone,email,occupation',
            'addresses:id,student_id,address_type,line_1,line_2,city,state,postal_code,country,is_primary',
            'contacts:id,student_id,guardian_id,contact_type,name,relationship,phone,email,is_primary',
            'enrollments:id,student_id,academic_year_id,class_id,section_id,roll_no,status,created_at',
            'enrollments.academicYear:id,name',
            'enrollments.schoolClass:id,name,section',
            'enrollments.section:id,name',
            'medicalProfile:id,student_id,blood_group,allergies,conditions,medications,doctor_name,doctor_contact,notes',
        ]);

        $currentEnrollment = $student->enrollments
            ->sortByDesc('id')
            ->first();

        $kortImportNote = $student->notes()
            ->where('note', 'like', '[KORT_IMPORT]%')
            ->latest('id')
            ->first();

        $pdf = Pdf::loadView('sis.students.profile-pdf', [
            'student' => $student,
            'currentEnrollment' => $currentEnrollment,
            'kortDetails' => $this->parseKortImportNote($kortImportNote),
            'generatedBy' => $request->user(),
            'generatedAt' => now(),
        ])->setPaper('a4');

        $safeAdmission = preg_replace('/[^A-Za-z0-9\-_]/', '-', (string) ($student->admission_no ?: $student->admission_number ?: $student->id));

        return $pdf->download('student-profile-'.$safeAdmission.'.pdf');
    }

    public function edit(Student $student): JsonResponse
    {
        $this->authorize('update', $student);

        return response()->json([
            'student' => $student->load(['schoolClass', 'section']),
            'classes' => SchoolClass::query()->orderBy('name')->get(['id', 'name', 'section']),
            'sections' => Section::query()->orderBy('name')->get(['id', 'name', 'academic_class_id']),
            'academic_classes' => AcademicClass::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(StudentUpdateRequest $request, Student $student): JsonResponse
    {
        $this->authorize('update', $student);

        $oldValues = $student->toArray();
        $validated = $request->validated();

        if ($request->user()->hasRole('principal') && ! $request->user()->hasRole('admin')) {
            $validated = array_intersect_key($validated, array_flip([
                'class_id',
                'current_class_id',
                'section_id',
                'academic_class_id',
                'status',
            ]));
        }

        $student->update($validated);

        $this->auditLogService->logModel(
            model: $student,
            action: 'updated',
            oldValues: $oldValues,
            newValues: $student->fresh()->toArray(),
            performedBy: $request->user(),
            request: $request
        );

        return response()->json($student->fresh());
    }

    public function destroy(Request $request, Student $student): JsonResponse
    {
        $this->authorize('delete', $student);

        $oldValues = $student->toArray();
        $studentId = $student->id;
        $student->delete();

        $this->auditLogService->log(
            entityType: Student::class,
            entityId: $studentId,
            action: 'deleted',
            oldValues: $oldValues,
            newValues: null,
            performedBy: $request->user(),
            request: $request
        );

        return response()->json(['message' => 'Student deleted successfully.']);
    }

    public function tabOverview(Request $request, Student $student): View
    {
        $this->authorize('view', $student);

        $student->load([
            'schoolClass:id,name,section',
            'section:id,name',
            'guardians:id,first_name,last_name,phone,email',
            'addresses:id,student_id,address_type,line_1,line_2,city,state,postal_code,country,is_primary',
            'contacts:id,student_id,guardian_id,contact_type,name,relationship,phone,email,is_primary',
        ]);

        $currentAddress = $student->addresses
            ->sortByDesc('is_primary')
            ->firstWhere('address_type', 'current')
            ?: $student->addresses->sortByDesc('is_primary')->first();

        $addressSummary = $currentAddress
            ? collect([
                $currentAddress->line_1,
                $currentAddress->line_2,
                $currentAddress->city,
                $currentAddress->state,
                $currentAddress->postal_code,
                $currentAddress->country,
            ])->filter(static fn (?string $value): bool => filled($value))->implode(', ')
            : 'N/A';

        $emergencyContact = $student->contacts
            ->where('contact_type', 'emergency')
            ->sortByDesc('is_primary')
            ->first()
            ?: $student->contacts
                ->sortByDesc('is_primary')
                ->firstWhere('contact_type', 'guardian');

        if (! $emergencyContact) {
            $primaryGuardian = $student->guardians->firstWhere('pivot.is_primary', true) ?: $student->guardians->first();

            if ($primaryGuardian) {
                $emergencyContact = (object) [
                    'name' => $primaryGuardian->full_name,
                    'relationship' => $primaryGuardian->pivot->relationship_type ?? 'guardian',
                    'phone' => $primaryGuardian->phone,
                    'email' => $primaryGuardian->email,
                ];
            }
        }

        $totalAttendanceRecords = $student->attendanceRecords()->count();
        $presentAttendanceRecords = $student->attendanceRecords()->whereIn('status', ['present', 'late'])->count();

        $attendancePercentage = $totalAttendanceRecords > 0
            ? round(($presentAttendanceRecords / $totalAttendanceRecords) * 100, 1)
            : null;

        $marksAggregate = $student->marks()
            ->selectRaw('COALESCE(SUM(COALESCE(obtained_marks, marks_obtained)), 0) as obtained_total')
            ->selectRaw('COALESCE(SUM(total_marks), 0) as marks_total')
            ->first();

        $averageMarksPercentage = $marksAggregate && (float) $marksAggregate->marks_total > 0
            ? round(((float) $marksAggregate->obtained_total / (float) $marksAggregate->marks_total) * 100, 1)
            : null;

        $latestInvoice = $student->feeInvoices()->latest('invoice_month')->first();
        $feeStatusRaw = strtoupper((string) ($latestInvoice?->payment_status ?? 'n/a'));
        $feeStatus = $feeStatusRaw === 'N/A' ? 'N/A' : $feeStatusRaw;
        $feeBadgeClass = match (strtolower((string) ($latestInvoice?->payment_status ?? ''))) {
            'paid' => 'bg-green-100 text-green-700',
            'partial' => 'bg-yellow-100 text-yellow-700',
            'overdue', 'unpaid' => 'bg-red-100 text-red-700',
            default => 'bg-gray-100 text-gray-700',
        };

        $disciplineCount = $student->disciplineIncidents()->count();

        $relatedAuditTargets = [
            Student::class => [$student->id],
            StudentMedicalProfile::class => array_values(array_filter([$student->medicalProfile?->id])),
            StudentEnrollment::class => $student->enrollments()->pluck('id')->all(),
            StudentDisciplineIncident::class => $student->disciplineIncidents()->pluck('id')->all(),
            StudentAchievement::class => $student->achievements()->pluck('id')->all(),
            StudentDocument::class => $student->documents()->pluck('id')->all(),
            StudentNote::class => $student->notes()->pluck('id')->all(),
        ];

        $recentActivities = AuditLog::query()
            ->with(['performedBy:id,name'])
            ->where(function (Builder $auditQuery) use ($relatedAuditTargets): void {
                foreach ($relatedAuditTargets as $entityType => $entityIds) {
                    if (empty($entityIds)) {
                        continue;
                    }

                    $auditQuery->orWhere(function (Builder $entityQuery) use ($entityType, $entityIds): void {
                        $entityQuery->where('entity_type', $entityType)
                            ->whereIn('entity_id', $entityIds);
                    });
                }
            })
            ->latest()
            ->limit(10)
            ->get();

        $canViewKortDetails = $this->canViewDetailedProfile($request->user(), $student);
        $kortImportNote = $student->notes()
            ->where('note', 'like', '[KORT_IMPORT]%')
            ->latest('id')
            ->first();

        return view('sis.students.tabs.overview', [
            'student' => $student,
            'canEdit' => $request->user()->can('update', $student),
            'addressSummary' => $addressSummary,
            'emergencyContact' => $emergencyContact,
            'canViewKortDetails' => $canViewKortDetails,
            'kortDetails' => $canViewKortDetails ? $this->parseKortImportNote($kortImportNote) : [],
            'summaryWidgets' => [
                'attendancePercentage' => $attendancePercentage,
                'averageMarksPercentage' => $averageMarksPercentage,
                'feeStatus' => $feeStatus,
                'feeBadgeClass' => $feeBadgeClass,
                'disciplineCount' => $disciplineCount,
            ],
            'recentActivities' => $recentActivities,
        ]);
    }

    public function tabGuardians(Request $request, Student $student): View
    {
        $this->authorize('view', $student);
        abort_unless($request->user()->can('sis.guardians.view'), 403);

        $student->load([
            'guardians',
            'contacts.guardian',
        ]);

        return view('sis.students.tabs.guardians', [
            'student' => $student,
            'canEdit' => $request->user()->can('sis.guardians.update') && $request->user()->hasAnyRole(['admin', 'principal']),
        ]);
    }

    public function tabEnrollment(Request $request, Student $student): View
    {
        $this->authorize('view', $student);

        $enrollments = $student->enrollments()
            ->with(['academicYear', 'schoolClass', 'section'])
            ->latest('created_at')
            ->get();

        return view('sis.students.tabs.enrollment', [
            'student' => $student,
            'enrollments' => $enrollments,
            'canEdit' => $request->user()->can('sis.enrollments.manage') && $request->user()->hasAnyRole(['admin', 'principal']),
        ]);
    }

    public function tabAttendance(Request $request, Student $student): View
    {
        $this->authorize('view', $student);

        return view('sis.students.tabs.attendance', [
            'student' => $student,
        ]);
    }

    public function tabMarks(Request $request, Student $student): View
    {
        $this->authorize('view', $student);

        return view('sis.students.tabs.marks', [
            'student' => $student,
        ]);
    }

    public function tabFees(Request $request, Student $student): View
    {
        $this->authorize('view', $student);

        return view('sis.students.tabs.fees', [
            'student' => $student,
        ]);
    }

    public function tabMedical(Request $request, Student $student): View
    {
        $profile = $student->medicalProfile ?? new StudentMedicalProfile(['student_id' => $student->id]);
        $this->authorize('view', $profile);

        $medicalAuditTrail = $profile->exists
            ? AuditLog::query()
                ->with(['performedBy:id,name'])
                ->where('entity_type', StudentMedicalProfile::class)
                ->where('entity_id', $profile->id)
                ->latest()
                ->limit(10)
                ->get()
            : collect();

        return view('sis.students.tabs.medical', [
            'student' => $student,
            'profile' => $profile,
            'canEdit' => $request->user()->can('update', $profile),
            'summaryOnly' => $request->user()->hasRole('principal') && ! $request->user()->hasRole('admin'),
            'medicalAuditTrail' => $medicalAuditTrail,
        ]);
    }

    public function tabDiscipline(Request $request, Student $student): View
    {
        $this->authorize('view', $student);
        abort_unless($request->user()->can('sis.discipline.view'), 403);

        $incidents = $student->disciplineIncidents()
            ->with(['createdBy:id,name', 'approvedBy:id,name'])
            ->latest('date')
            ->get();

        return view('sis.students.tabs.discipline', [
            'student' => $student,
            'incidents' => $incidents,
            'canCreate' => $request->user()->can('create', [StudentDisciplineIncident::class, $student]),
            'canApprove' => $request->user()->can('sis.discipline.approve') && $request->user()->hasAnyRole(['admin', 'principal']),
        ]);
    }

    public function tabAchievements(Request $request, Student $student): View
    {
        $this->authorize('view', $student);

        $achievements = $student->achievements()->latest('date')->get();

        return view('sis.students.tabs.achievements', [
            'student' => $student,
            'achievements' => $achievements,
            'canCreate' => $request->user()->can('sis.notes.create'),
        ]);
    }

    public function tabDocuments(Request $request, Student $student): View
    {
        $this->authorize('view', $student);

        $documents = $student->documents()
            ->with(['uploadedBy:id,name', 'verifiedBy:id,name'])
            ->latest()
            ->get();

        $documents->each(function (StudentDocument $document): void {
            $document->download_url = URL::temporarySignedRoute(
                'sis.documents.download',
                now()->addMinutes(10),
                ['document' => $document->id]
            );
        });

        return view('sis.students.tabs.documents', [
            'student' => $student,
            'documents' => $documents,
            'canUpload' => $request->user()->can('upload', [StudentDocument::class, $student]),
            'canVerify' => $request->user()->can('sis.documents.verify') && $request->user()->hasRole('admin'),
        ]);
    }

    public function tabNotes(Request $request, Student $student): View
    {
        $this->authorize('view', $student);
        abort_unless($request->user()->can('sis.notes.view'), 403);

        $query = $student->notes()->with(['createdBy:id,name', 'updatedBy:id,name']);
        $this->applyVisibilityScope($query, $request);
        $notes = $query->latest()->get();

        return view('sis.students.tabs.notes', [
            'student' => $student,
            'notes' => $notes,
            'canCreate' => $request->user()->can('sis.notes.create'),
        ]);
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

    private function canViewDetailedProfile(User $user, Student $student): bool
    {
        if ($user->hasAnyRole(['admin', 'principal'])) {
            return true;
        }

        if (! $user->hasRole('teacher')) {
            return false;
        }

        $teacher = $user->teacher;
        if (! $teacher) {
            return false;
        }

        $studentClassId = (int) ($student->current_class_id ?: $student->class_id);
        if ($studentClassId <= 0) {
            return false;
        }

        $schoolClass = SchoolClass::query()
            ->select(['id', 'class_teacher_id', 'academic_class_id', 'section_id'])
            ->find($studentClassId);

        if (! $schoolClass) {
            return false;
        }

        if ((int) ($schoolClass->class_teacher_id ?? 0) === (int) $teacher->id) {
            return true;
        }

        if ((int) ($schoolClass->academic_class_id ?? 0) <= 0 || (int) ($schoolClass->section_id ?? 0) <= 0) {
            return false;
        }

        return ClassTeacher::query()
            ->where('teacher_id', $teacher->id)
            ->where('academic_class_id', $schoolClass->academic_class_id)
            ->where('section_id', $schoolClass->section_id)
            ->exists();
    }

    /**
     * @return array<string, string>
     */
    private function parseKortImportNote(?StudentNote $note): array
    {
        if (! $note || blank($note->note)) {
            return [];
        }

        $details = [];
        $lines = preg_split('/\r\n|\r|\n/', (string) $note->note) ?: [];

        foreach ($lines as $line) {
            $line = trim((string) $line);
            if ($line === '' || $line === '[KORT_IMPORT]') {
                continue;
            }

            if (! str_contains($line, ':')) {
                continue;
            }

            [$key, $value] = array_map('trim', explode(':', $line, 2));
            if ($key === '' || $value === '' || strtoupper($value) === 'N/A') {
                continue;
            }

            $details[$key] = $value;
        }

        return $details;
    }

    private function renderIndexView(Request $request, LengthAwarePaginator $students, bool $billingView = false): View
    {
        $user = $request->user();
        $panelTitle = match (true) {
            $user->hasRole('admin') => 'Admin Panel - SIS Students',
            $user->hasRole('principal') => 'Principal Panel - SIS Students',
            $user->hasRole('teacher') => 'Teacher Panel - Assigned Students',
            $user->hasRole('accounts') => 'Accounts Panel - Student Billing View',
            default => 'SIS Students',
        };

        return view('sis.students.index', [
            'students' => $students,
            'search' => (string) $request->query('search', $request->query('q', '')),
            'panelTitle' => $panelTitle,
            'billingView' => $billingView,
            'canOpenProfile' => $user->hasAnyRole(['admin', 'principal', 'teacher']),
        ]);
    }

    private function buildStudentListQuery(Request $request, bool $billingView = false): Builder
    {
        $search = trim((string) ($request->query('search', $request->query('q', ''))));

        $query = Student::query();

        if ($billingView) {
            $query->select([
                'id',
                'admission_no',
                'admission_number',
                'name',
                'father_name',
                'current_class_id',
                'class_id',
                'section_id',
                'status',
            ]);
        }

        $query->with([
            'schoolClass:id,name,section',
            'section:id,name',
            'guardians:id,first_name,last_name,phone,email',
        ]);

        if ($search !== '') {
            $query->where(function (Builder $searchQuery) use ($search): void {
                $searchQuery->where('admission_no', 'like', "%{$search}%")
                    ->orWhere('admission_number', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('father_name', 'like', "%{$search}%")
                    ->orWhereHas('guardians', function (Builder $guardianQuery) use ($search): void {
                        $guardianQuery->where('phone', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->user()->hasRole('teacher')) {
            SisStudentAccess::applyTeacherScope($query, $request->user());
        }

        return $query;
    }
}
