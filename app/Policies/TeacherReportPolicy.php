<?php

namespace App\Policies;

use App\Models\TeacherReport;
use App\Models\User;

class TeacherReportPolicy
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
            return $user->can('teacher.reports.view');
        }

        if ($user->hasRole('teacher')) {
            return $user->can('teacher.reports.view') && $this->resolveTeacherId($user) !== null;
        }

        return false;
    }

    public function view(User $user, TeacherReport $report): bool
    {
        if ($user->hasRole('principal')) {
            return $user->can('teacher.reports.view');
        }

        if (! $user->hasRole('teacher') || ! $user->can('teacher.reports.view')) {
            return false;
        }

        $teacherId = $this->resolveTeacherId($user);
        if (! $teacherId) {
            return false;
        }

        return $teacherId === (int) $report->teacher_id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('teacher')
            && $user->can('teacher.reports.create')
            && $this->resolveTeacherId($user) !== null;
    }

    public function submit(User $user, TeacherReport $report): bool
    {
        if (! $user->hasRole('teacher') || ! $user->can('teacher.reports.create')) {
            return false;
        }

        $teacherId = $this->resolveTeacherId($user);
        if (! $teacherId) {
            return false;
        }

        return $teacherId === (int) $report->teacher_id
            && (string) ($report->workflow_status ?? 'draft') === 'draft';
    }

    public function approve(User $user, TeacherReport $report): bool
    {
        return $user->hasRole('principal')
            && $user->can('teacher.reports.approve')
            && (string) ($report->workflow_status ?? '') === 'submitted';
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

