<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\AuthorizesByRole;

/** Secciones: solo administración. */
class ClassroomPolicy
{
    use AuthorizesByRole;

    protected function allows(User $user): bool
    {
        return $user->role === 'admin';
    }
}
