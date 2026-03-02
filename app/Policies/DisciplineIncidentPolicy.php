<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\StudentDisciplineIncident;
use App\Models\User;

class DisciplineIncidentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('sis.discipline.view');
    }

    public function view(User $user, StudentDisciplineIncident $incident): bool
    {
        return $user->can('sis.discipline.view');
    }

    public function create(User $user, Student $student): bool
    {
        return $user->can('sis.discipline.create');
    }

    public function approve(User $user, StudentDisciplineIncident $incident): bool
    {
        return $user->can('sis.discipline.approve');
    }
}
