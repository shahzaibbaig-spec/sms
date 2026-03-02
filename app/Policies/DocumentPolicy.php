<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\User;
use App\Support\SisStudentAccess;

class DocumentPolicy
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
        return $user->can('sis.students.view');
    }

    public function view(User $user, StudentDocument $document): bool
    {
        if (! $user->can('sis.students.view')) {
            return false;
        }

        if ($user->hasAnyRole(['admin', 'principal'])) {
            return true;
        }

        if ($user->hasRole('teacher')) {
            return SisStudentAccess::teacherCanAccessStudent($user, $document->student);
        }

        return false;
    }

    public function upload(User $user, Student $student): bool
    {
        if (! $user->can('sis.documents.upload')) {
            return false;
        }

        if ($user->hasAnyRole(['admin', 'principal'])) {
            return true;
        }

        if ($user->hasRole('teacher')) {
            return SisStudentAccess::teacherCanAccessStudent($user, $student);
        }

        return false;
    }

    public function create(User $user, Student $student): bool
    {
        return $this->upload($user, $student);
    }

    public function verify(User $user, StudentDocument $document): bool
    {
        return $user->hasRole('admin') && $user->can('sis.documents.verify');
    }

    public function update(User $user, StudentDocument $document): bool
    {
        return $this->verify($user, $document);
    }

    public function delete(User $user, StudentDocument $document): bool
    {
        return $user->hasRole('admin');
    }
}
