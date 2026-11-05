<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\AuthorizesByRole;

/** Catálogo de cursos: solo administración. */
class CoursePolicy
{
    use AuthorizesByRole;

    protected function allows(User $user): bool
    {
        return $user->role === 'admin';
    }
}
