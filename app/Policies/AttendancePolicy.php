<?php

namespace App\Policies;

use App\Models\SchoolClass;
use App\Models\StudentAttendance;
use App\Models\User;
use App\Support\TeacherAssignmentAccess;

class AttendancePolicy
{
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

        return $user->hasRole('teacher') && $user->can('attendance.view');
    }

    public function view(User $user, StudentAttendance $attendance): bool
    {
        if ($user->hasAnyRole(['admin', 'principal'])) {
            return true;
        }

        if (! $user->hasRole('teacher') || ! $user->can('attendance.view')) {
            return false;
        }

        $attendance->loadMissing('schoolClass:id,academic_class_id,section_id');

        return $attendance->schoolClass !== null
            && TeacherAssignmentAccess::canAccessClass($user, $attendance->schoolClass);
    }

    public function mark(User $user, SchoolClass $schoolClass): bool
    {
        if ($user->hasAnyRole(['admin', 'principal'])) {
            return true;
        }

        if (! $user->hasRole('teacher') || ! $user->can('attendance.mark')) {
            return false;
        }

        return TeacherAssignmentAccess::canAccessClass($user, $schoolClass);
    }

    public function create(User $user, SchoolClass $schoolClass): bool
    {
        return $this->mark($user, $schoolClass);
    }

    public function edit(User $user, StudentAttendance $attendance): bool
    {
        return $this->update($user, $attendance);
    }

    public function update(User $user, StudentAttendance $attendance): bool
    {
        if ($user->hasAnyRole(['admin', 'principal'])) {
            return true;
        }

        if (! $user->hasRole('teacher') || ! $user->can('attendance.edit')) {
            return false;
        }

        $attendance->loadMissing('schoolClass:id,academic_class_id,section_id');

        return $attendance->schoolClass !== null
            && TeacherAssignmentAccess::canAccessClass($user, $attendance->schoolClass);
    }
}

