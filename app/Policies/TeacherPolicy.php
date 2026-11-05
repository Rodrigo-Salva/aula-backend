<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\AuthorizesByRole;

/** Fichas de docentes: solo administración. */
class TeacherPolicy
{
    use AuthorizesByRole;

    protected function allows(User $user): bool
    {
        return $user->role === 'admin';
    }
}
