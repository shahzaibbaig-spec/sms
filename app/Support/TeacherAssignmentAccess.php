<?php

namespace App\Support;

use App\Models\SchoolClass;
use App\Models\User;

class TeacherAssignmentAccess
{
    /**
     * Per-request cache keyed by user ID.
     *
     * @var array<int, array{class_map: array<int, bool>, pair_map: array<string, bool>, subject_map: array<string, bool>}>
     */
    private static array $cache = [];

    public static function canAccessStudentClass(User $user, int $classId): bool
    {
        if ($classId <= 0) {
            return false;
        }

        $access = self::resolve($user);

        return isset($access['class_map'][$classId]);
    }

    public static function canAccessClass(User $user, SchoolClass $schoolClass): bool
    {
        $access = self::resolve($user);

        if (isset($access['class_map'][(int) $schoolClass->id])) {
            return true;
        }

        $pairKey = self::pairKey($schoolClass->academic_class_id, $schoolClass->section_id);
        if ($pairKey === null) {
            return false;
        }

        return isset($access['pair_map'][$pairKey]);
    }

    public static function canAccessClassSubject(User $user, SchoolClass $schoolClass, ?int $subjectId): bool
    {
        $subjectId = (int) $subjectId;
        if ($subjectId <= 0) {
            return false;
        }

        $access = self::resolve($user);

        $pairKey = self::pairKey($schoolClass->academic_class_id, $schoolClass->section_id);
        if ($pairKey === null) {
            return false;
        }

        if (! isset($access['pair_map'][$pairKey])) {
            return false;
        }

        return isset($access['subject_map'][$pairKey.':'.$subjectId]);
    }

    /**
     * @return array{class_map: array<int, bool>, pair_map: array<string, bool>, subject_map: array<string, bool>}
     */
    private static function resolve(User $user): array
    {
        $userId = (int) $user->getKey();

        if ($userId > 0 && isset(self::$cache[$userId])) {
            return self::$cache[$userId];
        }

        $user->loadMissing([
            'teacher:id,user_id',
            'teacher.assignments:id,teacher_id,academic_class_id,section_id,subject_id',
            'teacher.classTeacherAssignments:id,teacher_id,academic_class_id,section_id',
        ]);

        $teacher = $user->teacher;
        if (! $teacher) {
            $empty = [
                'class_map' => [],
                'pair_map' => [],
                'subject_map' => [],
            ];

            if ($userId > 0) {
                self::$cache[$userId] = $empty;
            }

            return $empty;
        }

        $pairMap = [];
        $subjectMap = [];

        foreach ($teacher->classTeacherAssignments as $assignment) {
            $pairKey = self::pairKey($assignment->academic_class_id, $assignment->section_id);
            if ($pairKey !== null) {
                $pairMap[$pairKey] = true;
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
        }

        $classMap = [];

        $legacyClassIds = SchoolClass::query()
            ->where('class_teacher_id', $teacher->id)
            ->pluck('id');

        foreach ($legacyClassIds as $legacyClassId) {
            $classMap[(int) $legacyClassId] = true;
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
                    if ($pairKey !== null && isset($pairMap[$pairKey])) {
                        $classMap[(int) $candidateClass->id] = true;
                    }
                }
            }
        }

        $resolved = [
            'class_map' => $classMap,
            'pair_map' => $pairMap,
            'subject_map' => $subjectMap,
        ];

        if ($userId > 0) {
            self::$cache[$userId] = $resolved;
        }

        return $resolved;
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

