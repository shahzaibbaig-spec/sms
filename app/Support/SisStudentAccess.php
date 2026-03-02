<?php

namespace App\Support;

use App\Models\ClassTeacher;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class SisStudentAccess
{
    public static function teacherCanAccessStudent(User $user, Student $student): bool
    {
        $teacher = $user->teacher;
        if (! $teacher) {
            return false;
        }

        $legacyClassIds = SchoolClass::query()
            ->where('class_teacher_id', $teacher->id)
            ->pluck('id')
            ->all();

        if (in_array((int) $student->current_class_id, $legacyClassIds, true) || in_array((int) $student->class_id, $legacyClassIds, true)) {
            return true;
        }

        $academicClassId = (int) ($student->academic_class_id
            ?: optional($student->schoolClass)->academic_class_id
            ?: optional($student->sisClass)->academic_class_id);
        $sectionId = (int) ($student->section_id
            ?: optional($student->schoolClass)->section_id
            ?: optional($student->sisClass)->section_id);

        if ($academicClassId <= 0 || $sectionId <= 0) {
            return false;
        }

        $isClassTeacher = ClassTeacher::query()
            ->where('teacher_id', $teacher->id)
            ->where('academic_class_id', $academicClassId)
            ->where('section_id', $sectionId)
            ->exists();

        if ($isClassTeacher) {
            return true;
        }

        return TeacherAssignment::query()
            ->where('teacher_id', $teacher->id)
            ->where('academic_class_id', $academicClassId)
            ->where('section_id', $sectionId)
            ->exists();
    }

    public static function applyTeacherScope(Builder $query, User $user): Builder
    {
        $teacher = $user->teacher;
        if (! $teacher) {
            return $query->whereRaw('1 = 0');
        }

        $legacyClassIds = SchoolClass::query()
            ->where('class_teacher_id', $teacher->id)
            ->pluck('id')
            ->unique()
            ->values()
            ->all();

        $pairs = collect()
            ->merge(
                ClassTeacher::query()
                    ->where('teacher_id', $teacher->id)
                    ->get(['academic_class_id', 'section_id'])
            )
            ->merge(
                TeacherAssignment::query()
                    ->where('teacher_id', $teacher->id)
                    ->get(['academic_class_id', 'section_id'])
            )
            ->map(static fn ($item): array => [
                (int) $item->academic_class_id,
                (int) $item->section_id,
            ])
            ->unique(static fn (array $pair): string => $pair[0].'-'.$pair[1])
            ->values();

        if (empty($legacyClassIds) && $pairs->isEmpty()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $subQuery) use ($legacyClassIds, $pairs): void {
            if (! empty($legacyClassIds)) {
                $subQuery->whereIn('current_class_id', $legacyClassIds)
                    ->orWhereIn('class_id', $legacyClassIds);
            }

            foreach ($pairs as $pair) {
                [$academicClassId, $sectionId] = $pair;
                $subQuery->orWhere(function (Builder $pairQuery) use ($academicClassId, $sectionId): void {
                    $pairQuery->where('academic_class_id', $academicClassId)
                        ->where('section_id', $sectionId);
                });
            }
        });
    }
}
