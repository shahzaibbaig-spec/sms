<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Guardian;
use App\Models\ReportCard;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ParentReportCardController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', ReportCard::class);

        $user = $request->user();
        abort_if(! $user, 401);

        $allowedStudentIds = $this->resolveAllowedStudentIds($user);
        abort_if(empty($allowedStudentIds), 403, 'No student report card access is configured for this parent account.');

        $validated = $request->validate([
            'student_id' => ['nullable', 'integer'],
            'term' => ['nullable', 'string', 'max:100'],
            'academic_year_id' => ['nullable', 'integer'],
        ]);

        $studentId = isset($validated['student_id']) ? (int) $validated['student_id'] : null;
        if ($studentId !== null && ! in_array($studentId, $allowedStudentIds, true)) {
            abort(403, 'You can only view your own child report cards.');
        }

        $students = Student::query()
            ->whereIn('id', $allowedStudentIds)
            ->with(['schoolClass:id,name,section'])
            ->orderByRaw('COALESCE(name, first_name)')
            ->orderBy('last_name')
            ->get(['id', 'name', 'first_name', 'last_name', 'admission_no', 'admission_number', 'current_class_id']);

        $reportCards = ReportCard::query()
            ->where('status', 'published')
            ->whereIn('student_id', $allowedStudentIds)
            ->when($studentId !== null, fn ($query) => $query->where('student_id', $studentId))
            ->when(! empty($validated['term']), fn ($query) => $query->where('term', $validated['term']))
            ->when(
                ! empty($validated['academic_year_id']),
                fn ($query) => $query->where('academic_year_id', (int) $validated['academic_year_id'])
            )
            ->with([
                'student:id,name,first_name,last_name,admission_no,admission_number,current_class_id',
                'schoolClass:id,name,section',
                'section:id,name',
                'academicYear:id,name',
            ])
            ->orderByDesc('approved_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('portal.report-cards.index', [
            'students' => $students,
            'reportCards' => $reportCards,
            'filters' => [
                'student_id' => $studentId,
                'term' => $validated['term'] ?? null,
                'academic_year_id' => isset($validated['academic_year_id']) ? (int) $validated['academic_year_id'] : null,
            ],
        ]);
    }

    public function show(Request $request, ReportCard $reportCard): View
    {
        $this->authorize('view', $reportCard);

        $reportCard->loadMissing([
            'student:id,name,first_name,last_name,admission_no,admission_number,current_class_id,section_id',
            'schoolClass:id,name,section',
            'section:id,name',
            'academicYear:id,name',
            'reportCardSubjects.subject:id,name,code',
        ]);

        return view('portal.report-cards.show', [
            'reportCard' => $reportCard,
        ]);
    }

    /**
     * @return int[]
     */
    private function resolveAllowedStudentIds(User $user): array
    {
        $studentIds = [];

        $user->loadMissing('portalProfile');
        $portalStudentId = (int) ($user->portalProfile?->student_id ?? 0);
        if ($portalStudentId > 0) {
            $studentIds[$portalStudentId] = true;
        }

        if (! empty($user->email)) {
            $guardianIds = Guardian::query()
                ->where('email', $user->email)
                ->pluck('id');

            if ($guardianIds->isNotEmpty()) {
                $linkedStudentIds = StudentGuardian::query()
                    ->whereIn('guardian_id', $guardianIds)
                    ->pluck('student_id');

                foreach ($linkedStudentIds as $studentId) {
                    $studentId = (int) $studentId;
                    if ($studentId > 0) {
                        $studentIds[$studentId] = true;
                    }
                }
            }
        }

        return array_values(array_map('intval', array_keys($studentIds)));
    }
}

