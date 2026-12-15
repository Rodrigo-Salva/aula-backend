<?php

namespace App\Policies\v1;

use App\Models\User;
use App\Policies\v1\Concerns\AuthorizesByRole;

/** Años escolares: solo administración. */
class AcademicYearPolicy
{
    use AuthorizesByRole;

    protected function allows(User $user): bool
    {
        return $user->hasPermission('academic.manage');
    }
}
