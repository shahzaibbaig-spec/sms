<?php

namespace App\Policies;

use App\Models\Exam;
use App\Models\Mark;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\TeacherAssignmentAccess;

class MarksPolicy
{
    /**
     * Tiny in-process cache for exam lock state.
     *
     * @var array<int, bool>
     */
    private static array $examLockedCache = [];

    public function before(User $user, string $ability): bool|null
    {
        if ((bool) ($user->is_super_user ?? false)) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        if ($user->hasAnyRole(['admin', 'principal'])) {
            return true;
        }

        return $user->hasRole('teacher') && $user->can('marks.view');
    }

    public function view(User $user, Mark $mark): bool
    {
        if ($user->hasAnyRole(['admin', 'principal'])) {
            return true;
        }

        if (! $user->hasRole('teacher') || ! $user->can('marks.view')) {
            return false;
        }

        return $this->teacherCanAccessMark($user, $mark);
    }

    public function enter(User $user, SchoolClass $schoolClass, ?int $subjectId = null, ?int $examId = null): bool
    {
        if ($user->hasAnyRole(['admin', 'principal'])) {
            return $user->can('marks.enter') || $user->can('marks.edit');
        }

        if (! $user->hasRole('teacher') || ! $user->can('marks.enter')) {
            return false;
        }

        if ($this->isExamLocked($examId)) {
            return false;
        }

        return TeacherAssignmentAccess::canAccessClassSubject($user, $schoolClass, $subjectId);
    }

    public function create(User $user, SchoolClass $schoolClass, ?int $subjectId = null, ?int $examId = null): bool
    {
        return $this->enter($user, $schoolClass, $subjectId, $examId);
    }

    public function edit(User $user, Mark $mark): bool
    {
        return $this->update($user, $mark);
    }

    public function update(User $user, Mark $mark): bool
    {
        if ($user->hasAnyRole(['admin', 'principal'])) {
            return $user->can('marks.edit');
        }

        if (! $user->hasRole('teacher') || ! $user->can('marks.edit')) {
            return false;
        }

        if ((bool) $mark->is_locked) {
            return false;
        }

        if ($this->isExamLocked((int) ($mark->exam_id ?? 0))) {
            return false;
        }

        $mark->loadMissing('schoolClass:id,academic_class_id,section_id');
        if (! $mark->schoolClass) {
            return false;
        }

        $teacher = $user->teacher;
        if (! $teacher) {
            return false;
        }

        if ((int) $mark->teacher_id !== (int) $teacher->id) {
            return false;
        }

        return TeacherAssignmentAccess::canAccessClassSubject($user, $mark->schoolClass, (int) $mark->subject_id);
    }

    private function teacherCanAccessMark(User $user, Mark $mark): bool
    {
        $mark->loadMissing('schoolClass:id,academic_class_id,section_id');
        if (! $mark->schoolClass) {
            return false;
        }

        return TeacherAssignmentAccess::canAccessClassSubject($user, $mark->schoolClass, (int) $mark->subject_id);
    }

    private function isExamLocked(?int $examId): bool
    {
        $examId = (int) $examId;
        if ($examId <= 0) {
            return false;
        }

        if (array_key_exists($examId, self::$examLockedCache)) {
            return self::$examLockedCache[$examId];
        }

        self::$examLockedCache[$examId] = (bool) Exam::query()
            ->whereKey($examId)
            ->value('is_locked');

        return self::$examLockedCache[$examId];
    }
}

