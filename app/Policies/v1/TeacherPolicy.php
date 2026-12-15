<?php

namespace App\Policies\v1;

use App\Models\User;
use App\Policies\v1\Concerns\AuthorizesByRole;

/** Fichas de docentes: solo administración. */
class TeacherPolicy
{
    use AuthorizesByRole;

    protected function allows(User $user): bool
    {
        return $user->hasPermission('academic.manage');
    }
}
