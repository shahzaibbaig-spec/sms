<?php

namespace App\Policies;

use App\Models\StudentMedicalProfile;
use App\Models\User;

class MedicalProfilePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('sis.medical.view');
    }

    public function view(User $user, StudentMedicalProfile $studentMedicalProfile): bool
    {
        return $user->can('sis.medical.view');
    }

    public function update(User $user, StudentMedicalProfile $studentMedicalProfile): bool
    {
        return $user->can('sis.medical.update');
    }
}
