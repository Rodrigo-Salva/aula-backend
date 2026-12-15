<?php

namespace App\Policies\v1;

use App\Models\User;
use App\Policies\v1\Concerns\AuthorizesByRole;

/** Cuentas de usuario: solo administración. */
class UserPolicy
{
    use AuthorizesByRole;

    protected function allows(User $user): bool
    {
        return $user->hasPermission('users.manage');
    }
}
