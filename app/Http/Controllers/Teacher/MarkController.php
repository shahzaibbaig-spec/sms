<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ClassTeacher;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\Mark;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Notifications\TeacherExamCreationRequestNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class MarkController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = $request->user()?->teacher;
        abort_if(! $teacher, 403, 'Teacher profile not found.');

        $selectedClassId = $request->integer('class_id');
        $selectedSubjectId = $request->integer('subject_id');
        $selectedExamId = $request->integer('exam_id');

        $assignedClassIds = $this->resolveAssignedClassIds($teacher);

        $classes = SchoolClass::query()
            ->whereIn('id', $assignedClassIds)
            ->orderBy('name')
            ->orderBy('section')
            ->get(['id', 'name', 'section', 'academic_class_id', 'section_id']);

        $selectedClass = $classes->firstWhere('id', $selectedClassId) ?? $classes->first();

        $subjects = collect();
        $selectedSubject = null;
        $defaultExams = collect();
        $exams = collect();
        $selectedExam = null;
        $students = collect();
        $rollNumbers = collect();
        $existingMarks = collect();

        if ($selectedClass) {
            $subjects = $this->resolveAssignedSubjects($teacher, $selectedClass);
            $selectedSubject = $subjects->firstWhere('id', $selectedSubjectId) ?? $subjects->first();
            $selectedSubjectId = (int) ($selectedSubject?->id ?? 0);

            $defaultExams = $this->ensureDefaultExams((int) now()->format('Y'));
            $exams = $this->resolveExamOptions($selectedClass, $selectedSubjectId ?: null, $defaultExams);
            $selectedExam = $exams->firstWhere('id', $selectedExamId) ?? $exams->first();
            $selectedExamId = (int) ($selectedExam?->id ?? 0);

            $students = $this->resolveClassStudents($selectedClass);
            $rollNumbers = StudentEnrollment::query()
                ->where('class_id', $selectedClass->id)
                ->whereIn('student_id', $students->pluck('id'))
                ->orderByDesc('id')
                ->get(['student_id', 'roll_no'])
                ->unique('student_id')
                ->mapWithKeys(fn (StudentEnrollment $enrollment): array => [
                    (int) $enrollment->student_id => $enrollment->roll_no,
                ]);

            if ($selectedSubjectId > 0 && $selectedExamId > 0) {
                $existingMarks = Mark::query()
                    ->where('teacher_id', $teacher->id)
                    ->where('school_class_id', $selectedClass->id)
                    ->where('subject_id', $selectedSubjectId)
                    ->where('exam_id', $selectedExamId)
                    ->get([
                        'id',
                        'student_id',
                        'obtained_marks',
                        'marks_obtained',
                        'total_marks',
                        'remarks',
                        'is_locked',
                    ])
                    ->keyBy('student_id');
            }
        }

        return view('teacher.marks.index', [
            'classes' => $classes,
            'selectedClass' => $selectedClass,
            'subjects' => $subjects,
            'selectedSubject' => $selectedSubject,
            'selectedSubjectId' => $selectedSubjectId,
            'exams' => $exams,
            'selectedExam' => $selectedExam,
            'selectedExamId' => $selectedExamId,
            'students' => $students,
            'rollNumbers' => $rollNumbers,
            'existingMarks' => $existingMarks,
            'defaultExamNames' => [
                'Class Tests',
                'Bimonthly Tests',
                '1st Term Exams',
                'Final Term Exams',
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $teacher = $request->user()?->teacher;
        abort_if(! $teacher, 403, 'Teacher profile not found.');

        $validated = $request->validate([
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'exam_id' => ['required', 'integer', 'exists:exams,id'],
            'total_marks' => ['required', 'numeric', 'gt:0'],
            'entries' => ['required', 'array'],
            'entries.*.obtained_marks' => ['nullable', 'numeric', 'min:0'],
            'entries.*.remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $class = SchoolClass::query()
            ->findOrFail((int) $validated['school_class_id']);

        $subjectId = (int) $validated['subject_id'];
        $examId = (int) $validated['exam_id'];
        $totalMarks = (float) $validated['total_marks'];

        $this->authorize('enter', [Mark::class, $class, $subjectId, $examId]);

        $subject = Subject::query()
            ->where('school_class_id', $class->id)
            ->findOrFail($subjectId);

        $exam = Exam::query()->findOrFail($examId);
        $term = (string) ($exam->term ?: $exam->name);
        $examName = (string) $exam->name;

        $classStudentIds = $this->resolveClassStudents($class)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
        $classStudentMap = array_fill_keys($classStudentIds, true);

        $entries = collect($validated['entries']);
        $savePayload = [];
        $invalidStudentIds = [];

        foreach ($entries as $studentId => $entry) {
            $studentId = (int) $studentId;
            if ($studentId <= 0 || ! isset($classStudentMap[$studentId])) {
                if ($studentId > 0) {
                    $invalidStudentIds[] = $studentId;
                }
                continue;
            }

            $obtainedRaw = $entry['obtained_marks'] ?? null;
            if ($obtainedRaw === null || $obtainedRaw === '') {
                continue;
            }

            $obtained = (float) $obtainedRaw;
            if ($obtained > $totalMarks) {
                return back()
                    ->withInput()
                    ->withErrors([
                        "entries.{$studentId}.obtained_marks" => 'Obtained marks cannot exceed total marks.',
                    ]);
            }

            $savePayload[$studentId] = [
                'obtained_marks' => $obtained,
                'remarks' => isset($entry['remarks']) ? trim((string) $entry['remarks']) : null,
            ];
        }

        if (! empty($invalidStudentIds)) {
            return back()
                ->withInput()
                ->withErrors([
                    'entries' => 'One or more selected students are not part of this class.',
                ]);
        }

        $createdCount = 0;
        $updatedCount = 0;
        $lockedSkipped = 0;

        DB::transaction(function () use (
            $teacher,
            $class,
            $subject,
            $exam,
            $subjectId,
            $examId,
            $totalMarks,
            $term,
            $examName,
            $savePayload,
            &$createdCount,
            &$updatedCount,
            &$lockedSkipped
        ): void {
            $examSubject = ExamSubject::query()->firstOrNew([
                'exam_id' => $exam->id,
                'academic_class_id' => $class->academic_class_id,
                'subject_id' => $subject->id,
            ]);

            $examSubject->total_marks = $totalMarks;
            if (! $examSubject->exists) {
                $examSubject->passing_marks = round($totalMarks * 0.4, 2);
            }
            $examSubject->save();

            Mark::query()
                ->where('teacher_id', $teacher->id)
                ->where('school_class_id', $class->id)
                ->where('subject_id', $subjectId)
                ->where('exam_id', $examId)
                ->where('is_locked', false)
                ->update([
                    'total_marks' => $totalMarks,
                    'term' => $term,
                    'exam_name' => $examName,
                ]);

            foreach ($savePayload as $studentId => $entry) {
                $mark = Mark::query()->firstOrNew([
                    'teacher_id' => $teacher->id,
                    'student_id' => $studentId,
                    'school_class_id' => $class->id,
                    'subject_id' => $subjectId,
                    'exam_id' => $examId,
                ]);

                if ($mark->exists && (bool) $mark->is_locked) {
                    $lockedSkipped++;
                    continue;
                }

                $wasRecentlyCreated = ! $mark->exists;

                $mark->academic_class_id = $class->academic_class_id;
                $mark->section_id = $class->section_id;
                $mark->term = $term;
                $mark->exam_name = $examName;
                $mark->total_marks = $totalMarks;
                $mark->marks_obtained = $entry['obtained_marks'];
                $mark->obtained_marks = $entry['obtained_marks'];
                $mark->remarks = $entry['remarks'] ?: null;
                $mark->save();

                if ($wasRecentlyCreated) {
                    $createdCount++;
                } else {
                    $updatedCount++;
                }
            }
        });

        $status = 'Marks saved. Created: '.$createdCount.', Updated: '.$updatedCount.'.';
        if ($lockedSkipped > 0) {
            $status .= ' Locked entries skipped: '.$lockedSkipped.'.';
        }

        return redirect()
            ->route('teacher.marks.index', [
                'class_id' => $class->id,
                'subject_id' => $subjectId,
                'exam_id' => $examId,
            ])
            ->with('status', $status);
    }

    public function requestExamCreation(Request $request): RedirectResponse
    {
        $teacher = $request->user()?->teacher;
        abort_if(! $teacher, 403, 'Teacher profile not found.');

        $validated = $request->validate([
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'requested_exam_name' => ['required', 'string', 'max:100'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $class = SchoolClass::query()
            ->findOrFail((int) $validated['school_class_id']);

        $assignedClassIds = $this->resolveAssignedClassIds($teacher);
        abort_unless(in_array((int) $class->id, $assignedClassIds, true), 403, 'You are not assigned to this class.');

        $principals = User::role('principal')->get();
        if ($principals->isEmpty()) {
            return back()->withErrors([
                'requested_exam_name' => 'No principal account available to receive this request.',
            ]);
        }

        $payload = [
            'teacher_id' => (int) $teacher->id,
            'teacher_name' => $teacher->user?->name ?: $teacher->name ?: 'Teacher',
            'school_class_id' => (int) $class->id,
            'class_name' => trim($class->name.' '.($class->section ?? '')),
            'requested_exam_name' => trim((string) $validated['requested_exam_name']),
            'reason' => isset($validated['reason']) ? trim((string) $validated['reason']) : null,
            'requested_at' => now()->toDateTimeString(),
        ];

        Notification::send($principals, new TeacherExamCreationRequestNotification($payload));

        return back()->with('status', 'Exam request sent to principal successfully.');
    }

    public function update(Request $request, Mark $mark): RedirectResponse
    {
        $this->authorize('edit', $mark);

        $validated = $request->validate([
            'marks_obtained' => ['required', 'numeric', 'min:0'],
            'total_marks' => ['required', 'numeric', 'gt:0'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validated['marks_obtained'] > $validated['total_marks']) {
            return back()->withErrors(['marks_obtained' => 'Marks obtained cannot exceed total marks.']);
        }

        $mark->update([
            ...$validated,
            'obtained_marks' => $validated['marks_obtained'],
        ]);

        return back()->with('status', 'Mark updated successfully.');
    }

    /**
     * @return int[]
     */
    private function resolveAssignedClassIds(Teacher $teacher): array
    {
        $legacyClassIds = SchoolClass::query()
            ->where('class_teacher_id', $teacher->id)
            ->pluck('id')
            ->all();

        $classTeacherPairs = ClassTeacher::query()
            ->where('teacher_id', $teacher->id)
            ->get(['academic_class_id', 'section_id']);

        $subjectTeacherPairs = TeacherAssignment::query()
            ->where('teacher_id', $teacher->id)
            ->get(['academic_class_id', 'section_id']);

        $pairKeys = $classTeacherPairs
            ->concat($subjectTeacherPairs)
            ->map(static fn ($pair): string => ((int) $pair->academic_class_id).':'.((int) $pair->section_id))
            ->filter(static fn (string $key): bool => $key !== '0:0')
            ->unique()
            ->values();

        $pairMappedClassIds = [];
        if ($pairKeys->isNotEmpty()) {
            $pairMappedClassIds = SchoolClass::query()
                ->select('id')
                ->where(function ($query) use ($pairKeys): void {
                    foreach ($pairKeys as $pairKey) {
                        [$academicClassId, $sectionId] = array_map('intval', explode(':', $pairKey, 2));
                        if ($academicClassId <= 0 || $sectionId <= 0) {
                            continue;
                        }

                        $query->orWhere(function ($pairQuery) use ($academicClassId, $sectionId): void {
                            $pairQuery->where('academic_class_id', $academicClassId)
                                ->where('section_id', $sectionId);
                        });
                    }
                })
                ->pluck('id')
                ->all();
        }

        return collect($legacyClassIds)
            ->merge($pairMappedClassIds)
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    private function resolveAssignedSubjects(Teacher $teacher, SchoolClass $class): Collection
    {
        $subjectIds = TeacherAssignment::query()
            ->where('teacher_id', $teacher->id)
            ->where('academic_class_id', $class->academic_class_id)
            ->where('section_id', $class->section_id)
            ->pluck('subject_id')
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values();

        if ($subjectIds->isEmpty()) {
            return collect();
        }

        return Subject::query()
            ->where('school_class_id', $class->id)
            ->whereIn('id', $subjectIds)
            ->orderBy('name')
            ->get(['id', 'school_class_id', 'name', 'code']);
    }

    private function resolveClassStudents(SchoolClass $class): Collection
    {
        return Student::query()
            ->where(function ($query) use ($class): void {
                $query->where('current_class_id', $class->id)
                    ->orWhere('class_id', $class->id);
            })
            ->orderByRaw('COALESCE(admission_no, admission_number, "")')
            ->orderByRaw('COALESCE(name, first_name, "")')
            ->orderBy('last_name')
            ->get(['id', 'name', 'first_name', 'last_name', 'admission_no', 'admission_number']);
    }

    private function ensureDefaultExams(int $year): Collection
    {
        $definitions = [
            ['name' => 'Class Tests', 'term' => 'Class Tests'],
            ['name' => 'Bimonthly Tests', 'term' => 'Bimonthly Tests'],
            ['name' => '1st Term Exams', 'term' => '1st Term Exams'],
            ['name' => 'Final Term Exams', 'term' => 'Final Term Exams'],
        ];

        return collect($definitions)->map(function (array $definition) use ($year): Exam {
            return Exam::query()->updateOrCreate(
                [
                    'name' => $definition['name'],
                    'term' => $definition['term'],
                    'year' => $year,
                ],
                [
                    'start_date' => null,
                    'end_date' => null,
                    'is_locked' => false,
                ]
            );
        });
    }

    private function resolveExamOptions(SchoolClass $class, ?int $subjectId, Collection $defaultExams): Collection
    {
        $configuredExamIds = ExamSubject::query()
            ->where('academic_class_id', $class->academic_class_id)
            ->when(
                $subjectId && $subjectId > 0,
                fn ($query) => $query->where('subject_id', (int) $subjectId)
            )
            ->pluck('exam_id');

        $examIds = $configuredExamIds
            ->merge($defaultExams->pluck('id'))
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        if ($examIds->isEmpty()) {
            return collect();
        }

        return Exam::query()
            ->whereIn('id', $examIds)
            ->orderByDesc('year')
            ->orderBy('name')
            ->get(['id', 'name', 'term', 'year', 'is_locked']);
    }
}

