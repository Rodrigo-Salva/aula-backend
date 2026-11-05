<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\AuthorizesByRole;

/** Cuentas de usuario: solo administración. */
class UserPolicy
{
    use AuthorizesByRole;

    protected function allows(User $user): bool
    {
        return $user->role === 'admin';
    }
}
