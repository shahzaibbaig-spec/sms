<?php

namespace App\Policies;

use App\Models\Teacher;
use App\Models\User;

class TeacherPolicy
{
    /**
     * Per-request cache keyed by user ID.
     *
     * @var array<int, int|null>
     */
    private static array $teacherIdCache = [];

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
            return $user->can('teacher.view');
        }

        if ($user->hasRole('accounts')) {
            return $user->can('teacher.view');
        }

        return false;
    }

    public function view(User $user, Teacher $teacher): bool
    {
        if ($user->hasRole('principal')) {
            return $user->can('teacher.view');
        }

        if ($user->hasRole('accounts')) {
            return $user->can('teacher.view');
        }

        if (! $user->hasRole('teacher') || ! $user->can('teacher.view')) {
            return false;
        }

        return $this->isOwnTeacherProfile($user, $teacher);
    }

    public function viewSchedule(User $user, Teacher $teacher): bool
    {
        if ($user->hasRole('principal')) {
            return $user->can('teacher.schedule.view');
        }

        if (! $user->hasRole('teacher') || ! $user->can('teacher.schedule.view')) {
            return false;
        }

        return $this->isOwnTeacherProfile($user, $teacher);
    }

    public function manageAssignments(User $user, Teacher $teacher): bool
    {
        return $user->hasRole('principal') && $user->can('teacher.assignments.manage');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Teacher $teacher): bool
    {
        return false;
    }

    public function delete(User $user, Teacher $teacher): bool
    {
        return false;
    }

    private function isOwnTeacherProfile(User $user, Teacher $teacher): bool
    {
        $teacherId = $this->resolveTeacherId($user);
        if (! $teacherId) {
            return false;
        }

        return $teacherId === (int) $teacher->id;
    }

    private function resolveTeacherId(User $user): ?int
    {
        $userId = (int) $user->getKey();
        if ($userId > 0 && array_key_exists($userId, self::$teacherIdCache)) {
            return self::$teacherIdCache[$userId];
        }

        $user->loadMissing('teacher:id,user_id');

        $teacherId = (int) ($user->teacher?->id ?? 0);
        $resolved = $teacherId > 0 ? $teacherId : null;

        if ($userId > 0) {
            self::$teacherIdCache[$userId] = $resolved;
        }

        return $resolved;
    }
}

