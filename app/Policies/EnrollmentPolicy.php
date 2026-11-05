<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\AuthorizesByRole;

/** Matrículas: administración y secretaría. */
class EnrollmentPolicy
{
    use AuthorizesByRole;

    protected function allows(User $user): bool
    {
        return $user->isStaff();
    }
}
