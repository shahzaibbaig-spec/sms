<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;
use App\Support\TeacherAssignmentAccess;

class StudentPolicy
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
        if ($user->hasAnyRole(['admin', 'principal', 'accounts'])) {
            return true;
        }

        return $user->hasRole('teacher') && $user->can('sis.students.view');
    }

    public function view(User $user, Student $student): bool
    {
        if ($user->hasAnyRole(['admin', 'principal', 'accounts'])) {
            return true;
        }

        if (! $user->hasRole('teacher') || ! $user->can('sis.students.view')) {
            return false;
        }

        return TeacherAssignmentAccess::canAccessStudentClass($user, (int) $student->current_class_id);
    }

    public function create(User $user): bool
    {
        return $user->can('sis.students.create');
    }

    public function update(User $user, Student $student): bool
    {
        return $user->can('sis.students.update');
    }

    public function delete(User $user, Student $student): bool
    {
        return $user->can('sis.students.delete');
    }

    public function viewBilling(User $user, Student $student): bool
    {
        return $this->view($user, $student);
    }
}

