<?php

namespace App\Policies\v1;

use App\Models\User;
use App\Policies\v1\Concerns\AuthorizesByRole;

/** Catálogo de cursos: solo administración. */
class CoursePolicy
{
    use AuthorizesByRole;

    protected function allows(User $user): bool
    {
        return $user->hasPermission('academic.manage');
    }
}
