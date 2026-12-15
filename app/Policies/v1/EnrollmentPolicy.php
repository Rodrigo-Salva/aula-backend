<?php

namespace App\Policies\v1;

use App\Models\User;
use App\Policies\v1\Concerns\AuthorizesByRole;

/** Matrículas: administración y secretaría. */
class EnrollmentPolicy
{
    use AuthorizesByRole;

    protected function allows(User $user): bool
    {
        return $user->hasPermission('enrollments.manage');
    }
}
