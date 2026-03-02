<?php

namespace App\Policies;

use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AttendanceSessionPolicy
{
    /**
     * Per-request teacher access cache keyed by user ID.
     *
     * @var array<int, array{
     *     class_map: array<int, bool>,
     *     class_pair_map: array<int, string>,
     *     class_teacher_class_map: array<int, bool>,
     *     class_teacher_pair_map: array<string, bool>,
     *     pair_map: array<string, bool>,
     *     subject_map: array<string, bool>,
     *     period_subject_map: array<string, bool>,
     *     period_pair_map: array<string, bool>
     * }>
     */
    private static array $teacherScopeCache = [];

    /**
     * Per-request parent student map keyed by user ID.
     *
     * @var array<int, array<int, bool>>
     */
    private static array $parentStudentMapCache = [];

    /**
     * @var array<string, bool>
     */
    private static array $schemaBoolCache = [];

    /**
     * @var array{table: string|null, parent_key: string|null}|null
     */
    private static ?array $parentStudentPivotCache = null;

    public function before(User $user, string $ability): bool|null
    {
        if ((bool) ($user->is_super_user ?? false) || $user->hasRole('admin')) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        if ($user->hasRole('principal')) {
            return $user->can('attendance.view');
        }

        if ($user->hasRole('accounts')) {
            return $user->can('attendance.view');
        }

        if ($user->hasRole('teacher')) {
            return $user->can('attendance.view');
        }

        if ($user->hasRole('parent')) {
            return $user->can('parent.attendance.view')
                && ! empty(self::resolveParentStudentMap($user));
        }

        return false;
    }

    public function view(User $user, AttendanceSession $session): bool
    {
        if ($user->hasRole('principal')) {
            return $user->can('attendance.view');
        }

        if ($user->hasRole('accounts')) {
            return $user->can('attendance.view');
        }

        if ($user->hasRole('teacher')) {
            return $user->can('attendance.view')
                && self::teacherCanAccessSession($user, $session);
        }

        if ($user->hasRole('parent')) {
            return self::parentCanViewSession($user, $session);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('teacher') && $user->can('attendance.mark');
    }

    public function mark(User $user, AttendanceSession $session): bool
    {
        if (! $user->hasRole('teacher') || ! $user->can('attendance.mark')) {
            return false;
        }

        if (self::isLockedSession($session)) {
            return false;
        }

        return self::teacherCanAccessSession($user, $session);
    }

    public function submit(User $user, AttendanceSession $session): bool
    {
        return $this->mark($user, $session);
    }

    public function update(User $user, AttendanceSession $session): bool
    {
        if (! $user->hasRole('teacher') || ! $user->can('attendance.edit')) {
            return false;
        }

        if (! self::teacherCanAccessSession($user, $session)) {
            return false;
        }

        return self::teacherCanEditSession($session);
    }

    public function edit(User $user, AttendanceSession $session): bool
    {
        return $this->update($user, $session);
    }

    public function lock(User $user, AttendanceSession $session): bool
    {
        return $user->hasRole('principal') && $user->can('attendance.lock');
    }

    public function reports(User $user): bool
    {
        return $user->hasRole('principal') && $user->can('attendance.reports');
    }

    public function generateReports(User $user): bool
    {
        return $this->reports($user);
    }

    public function approveCorrection(User $user, AttendanceSession $session): bool
    {
        return $user->hasRole('principal') && $user->can('attendance.lock');
    }

    public function approveCorrections(User $user): bool
    {
        return $user->hasRole('principal') && $user->can('attendance.lock');
    }

    public static function teacherCanAccessSession(User $user, AttendanceSession $session): bool
    {
        if (! $user->hasRole('teacher')) {
            return false;
        }

        $scope = self::resolveTeacherScope($user);

        $classId = (int) ($session->class_id ?? 0);
        $pairKey = null;
        $canAccessClass = false;
        $canAccessAsClassTeacher = false;

        if ($classId > 0) {
            if (isset($scope['class_map'][$classId])) {
                $canAccessClass = true;
            }

            if (isset($scope['class_teacher_class_map'][$classId])) {
                $canAccessAsClassTeacher = true;
            }

            $pairKey = $scope['class_pair_map'][$classId] ?? null;
            if ($pairKey !== null && isset($scope['pair_map'][$pairKey])) {
                $canAccessClass = true;
            }

            if ($pairKey !== null && isset($scope['class_teacher_pair_map'][$pairKey])) {
                $canAccessAsClassTeacher = true;
            }
        }

        if (! $canAccessClass || ! $canAccessAsClassTeacher) {
            $fallbackPairKey = self::pairKey($session->academic_class_id ?? null, $session->section_id ?? null);
            if ($fallbackPairKey !== null) {
                if (isset($scope['pair_map'][$fallbackPairKey])) {
                    $canAccessClass = true;
                    $pairKey = $fallbackPairKey;
                }

                if (isset($scope['class_teacher_pair_map'][$fallbackPairKey])) {
                    $canAccessAsClassTeacher = true;
                    $pairKey = $pairKey ?: $fallbackPairKey;
                }
            }
        }

        if (! $canAccessClass) {
            return false;
        }

        $subjectId = (int) ($session->subject_id ?? 0);
        if ($subjectId <= 0) {
            return $canAccessAsClassTeacher;
        }

        if ($pairKey === null || ! isset($scope['subject_map'][$pairKey.':'.$subjectId])) {
            return false;
        }

        $periodId = (int) ($session->period_id ?? 0);
        if ($periodId > 0 && ! empty($scope['period_subject_map'])) {
            return isset($scope['period_subject_map'][$pairKey.':'.$subjectId.':'.$periodId]);
        }

        return true;
    }

    public static function teacherCanEditSession(AttendanceSession $session): bool
    {
        if (self::isLockedSession($session)) {
            return false;
        }

        $status = (string) ($session->status ?? '');
        if ($status !== '' && ! in_array($status, ['draft', 'submitted'], true)) {
            return false;
        }

        return self::sessionDate($session) === now()->toDateString();
    }

    public static function parentCanViewSession(User $user, AttendanceSession $session, ?int $studentId = null): bool
    {
        if (! $user->hasRole('parent') || ! $user->can('parent.attendance.view')) {
            return false;
        }

        if (! in_array((string) ($session->status ?? ''), ['submitted', 'locked'], true)) {
            return false;
        }

        $studentMap = self::resolveParentStudentMap($user);
        if (empty($studentMap)) {
            return false;
        }

        if ($studentId !== null) {
            return isset($studentMap[(int) $studentId]);
        }

        return AttendanceRecord::query()
            ->where('attendance_session_id', (int) $session->getKey())
            ->whereIn('student_id', array_keys($studentMap))
            ->exists();
    }

    /**
     * @return array<int, bool>
     */
    public static function parentStudentMap(User $user): array
    {
        return self::resolveParentStudentMap($user);
    }

    public static function isLockedSession(AttendanceSession $session): bool
    {
        if ((string) ($session->status ?? '') === 'locked') {
            return true;
        }

        if ((bool) ($session->is_locked ?? false)) {
            return true;
        }

        return ! is_null($session->locked_at);
    }

    public static function sessionDate(AttendanceSession $session): ?string
    {
        if ($session->attendance_date) {
            return $session->attendance_date->toDateString();
        }

        if ($session->date) {
            return $session->date->toDateString();
        }

        return null;
    }

    /**
     * @return array{
     *     class_map: array<int, bool>,
     *     class_pair_map: array<int, string>,
     *     class_teacher_class_map: array<int, bool>,
     *     class_teacher_pair_map: array<string, bool>,
     *     pair_map: array<string, bool>,
     *     subject_map: array<string, bool>,
     *     period_subject_map: array<string, bool>,
     *     period_pair_map: array<string, bool>
     * }
     */
    private static function resolveTeacherScope(User $user): array
    {
        $userId = (int) $user->getKey();

        if ($userId > 0 && isset(self::$teacherScopeCache[$userId])) {
            return self::$teacherScopeCache[$userId];
        }

        $user->loadMissing([
            'teacher:id,user_id',
            'teacher.classTeacherAssignments:id,teacher_id,academic_class_id,section_id',
        ]);

        $teacher = $user->teacher;
        if (! $teacher) {
            $empty = [
                'class_map' => [],
                'class_pair_map' => [],
                'class_teacher_class_map' => [],
                'class_teacher_pair_map' => [],
                'pair_map' => [],
                'subject_map' => [],
                'period_subject_map' => [],
                'period_pair_map' => [],
            ];

            if ($userId > 0) {
                self::$teacherScopeCache[$userId] = $empty;
            }

            return $empty;
        }

        $assignmentColumns = ['id', 'teacher_id', 'academic_class_id', 'section_id', 'subject_id'];
        if (self::teacherAssignmentsHasPeriodColumn()) {
            $assignmentColumns[] = 'period_id';
        }

        $teacher->loadMissing([
            'assignments' => function ($query) use ($assignmentColumns): void {
                $query->select($assignmentColumns);
            },
        ]);

        $pairMap = [];
        $subjectMap = [];
        $periodSubjectMap = [];
        $periodPairMap = [];
        $classTeacherPairMap = [];

        foreach ($teacher->classTeacherAssignments as $assignment) {
            $pairKey = self::pairKey($assignment->academic_class_id, $assignment->section_id);
            if ($pairKey !== null) {
                $pairMap[$pairKey] = true;
                $classTeacherPairMap[$pairKey] = true;
            }
        }

        foreach ($teacher->assignments as $assignment) {
            $pairKey = self::pairKey($assignment->academic_class_id, $assignment->section_id);
            if ($pairKey === null) {
                continue;
            }

            $pairMap[$pairKey] = true;

            $subjectId = (int) $assignment->subject_id;
            if ($subjectId > 0) {
                $subjectMap[$pairKey.':'.$subjectId] = true;
            }

            if (self::teacherAssignmentsHasPeriodColumn()) {
                $periodId = (int) ($assignment->period_id ?? 0);
                if ($periodId > 0) {
                    $periodPairMap[$pairKey.':'.$periodId] = true;
                    if ($subjectId > 0) {
                        $periodSubjectMap[$pairKey.':'.$subjectId.':'.$periodId] = true;
                    }
                }
            }
        }

        $classMap = [];
        $classPairMap = [];
        $classTeacherClassMap = [];

        $legacyClasses = SchoolClass::query()
            ->select(['id', 'academic_class_id', 'section_id'])
            ->where('class_teacher_id', $teacher->id)
            ->get();

        foreach ($legacyClasses as $legacyClass) {
            $legacyClassId = (int) $legacyClass->id;
            $classMap[$legacyClassId] = true;

            $pairKey = self::pairKey($legacyClass->academic_class_id, $legacyClass->section_id);
            if ($pairKey !== null) {
                $pairMap[$pairKey] = true;
                $classPairMap[$legacyClassId] = $pairKey;
                $classTeacherPairMap[$pairKey] = true;
                $classTeacherClassMap[$legacyClassId] = true;
            }
        }

        if (! empty($pairMap)) {
            $academicClassIds = [];
            $sectionIds = [];

            foreach (array_keys($pairMap) as $pairKey) {
                [$academicClassId, $sectionId] = array_map('intval', explode(':', $pairKey, 2));
                if ($academicClassId > 0) {
                    $academicClassIds[$academicClassId] = true;
                }
                if ($sectionId > 0) {
                    $sectionIds[$sectionId] = true;
                }
            }

            if (! empty($academicClassIds) && ! empty($sectionIds)) {
                $candidateClasses = SchoolClass::query()
                    ->select(['id', 'academic_class_id', 'section_id'])
                    ->whereIn('academic_class_id', array_keys($academicClassIds))
                    ->whereIn('section_id', array_keys($sectionIds))
                    ->get();

                foreach ($candidateClasses as $candidateClass) {
                    $pairKey = self::pairKey($candidateClass->academic_class_id, $candidateClass->section_id);
                    if ($pairKey === null || ! isset($pairMap[$pairKey])) {
                        continue;
                    }

                    $candidateClassId = (int) $candidateClass->id;
                    $classMap[$candidateClassId] = true;
                    $classPairMap[$candidateClassId] = $pairKey;

                    if (isset($classTeacherPairMap[$pairKey])) {
                        $classTeacherClassMap[$candidateClassId] = true;
                    }
                }
            }
        }

        $resolved = [
            'class_map' => $classMap,
            'class_pair_map' => $classPairMap,
            'class_teacher_class_map' => $classTeacherClassMap,
            'class_teacher_pair_map' => $classTeacherPairMap,
            'pair_map' => $pairMap,
            'subject_map' => $subjectMap,
            'period_subject_map' => $periodSubjectMap,
            'period_pair_map' => $periodPairMap,
        ];

        if ($userId > 0) {
            self::$teacherScopeCache[$userId] = $resolved;
        }

        return $resolved;
    }

    /**
     * @return array<int, bool>
     */
    private static function resolveParentStudentMap(User $user): array
    {
        $userId = (int) $user->getKey();
        if ($userId > 0 && isset(self::$parentStudentMapCache[$userId])) {
            return self::$parentStudentMapCache[$userId];
        }

        $studentMap = [];

        $user->loadMissing('portalProfile:id,user_id,student_id');
        $portalStudentId = (int) ($user->portalProfile?->student_id ?? 0);
        if ($portalStudentId > 0) {
            $studentMap[$portalStudentId] = true;
        }

        $pivot = self::resolveParentStudentPivot();
        if (
            $pivot['table'] !== null &&
            $pivot['parent_key'] !== null &&
            self::schemaHasColumn($pivot['table'], 'student_id')
        ) {
            $linkedStudentIds = DB::table($pivot['table'])
                ->where($pivot['parent_key'], $userId)
                ->pluck('student_id');

            foreach ($linkedStudentIds as $studentId) {
                $studentId = (int) $studentId;
                if ($studentId > 0) {
                    $studentMap[$studentId] = true;
                }
            }
        }

        if (
            self::schemaHasTable('guardians') &&
            self::schemaHasTable('student_guardians') &&
            self::schemaHasColumn('student_guardians', 'guardian_id') &&
            self::schemaHasColumn('student_guardians', 'student_id')
        ) {
            $guardianIds = collect();

            if (self::schemaHasColumn('guardians', 'user_id')) {
                $guardianIds = DB::table('guardians')
                    ->where('user_id', $userId)
                    ->pluck('id');
            } elseif (! empty($user->email) && self::schemaHasColumn('guardians', 'email')) {
                $guardianIds = DB::table('guardians')
                    ->where('email', $user->email)
                    ->pluck('id');
            }

            if ($guardianIds->isNotEmpty()) {
                $linkedStudentIds = DB::table('student_guardians')
                    ->whereIn('guardian_id', $guardianIds->all())
                    ->pluck('student_id');

                foreach ($linkedStudentIds as $studentId) {
                    $studentId = (int) $studentId;
                    if ($studentId > 0) {
                        $studentMap[$studentId] = true;
                    }
                }
            }
        }

        if ($userId > 0) {
            self::$parentStudentMapCache[$userId] = $studentMap;
        }

        return $studentMap;
    }

    /**
     * @return array{table: string|null, parent_key: string|null}
     */
    private static function resolveParentStudentPivot(): array
    {
        if (self::$parentStudentPivotCache !== null) {
            return self::$parentStudentPivotCache;
        }

        foreach (['parent_student', 'parent_students'] as $table) {
            if (! self::schemaHasTable($table)) {
                continue;
            }

            if (self::schemaHasColumn($table, 'parent_id')) {
                return self::$parentStudentPivotCache = [
                    'table' => $table,
                    'parent_key' => 'parent_id',
                ];
            }

            if (self::schemaHasColumn($table, 'user_id')) {
                return self::$parentStudentPivotCache = [
                    'table' => $table,
                    'parent_key' => 'user_id',
                ];
            }
        }

        return self::$parentStudentPivotCache = [
            'table' => null,
            'parent_key' => null,
        ];
    }

    private static function teacherAssignmentsHasPeriodColumn(): bool
    {
        return self::schemaHasTable('teacher_assignments')
            && self::schemaHasColumn('teacher_assignments', 'period_id');
    }

    private static function schemaHasTable(string $table): bool
    {
        $cacheKey = 'table:'.$table;

        if (array_key_exists($cacheKey, self::$schemaBoolCache)) {
            return self::$schemaBoolCache[$cacheKey];
        }

        return self::$schemaBoolCache[$cacheKey] = Schema::hasTable($table);
    }

    private static function schemaHasColumn(string $table, string $column): bool
    {
        $cacheKey = 'column:'.$table.'.'.$column;

        if (array_key_exists($cacheKey, self::$schemaBoolCache)) {
            return self::$schemaBoolCache[$cacheKey];
        }

        return self::$schemaBoolCache[$cacheKey] = Schema::hasColumn($table, $column);
    }

    private static function pairKey(mixed $academicClassId, mixed $sectionId): ?string
    {
        $academicClassId = (int) $academicClassId;
        $sectionId = (int) $sectionId;

        if ($academicClassId <= 0 || $sectionId <= 0) {
            return null;
        }

        return $academicClassId.':'.$sectionId;
    }
}
