<?php

namespace App\Policies\v1;

use App\Models\User;
use App\Policies\v1\Concerns\AuthorizesByRole;
use Illuminate\Database\Eloquent\Model;

/** Cuentas de usuario: solo administración. */
class UserPolicy
{
    use AuthorizesByRole;

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('users.view');
    }

    public function view(User $user, Model $model): bool
    {
        return $user->hasPermission('users.view');
    }

    /** Nadie puede editar una cuenta que tenga permisos que él mismo no tiene. */
    public function update(User $user, Model $model): bool
    {
        return $this->allows($user) && $user->canGrant($model->permissionKeys());
    }

    protected function allows(User $user): bool
    {
        return $user->hasPermission('users.manage');
    }
}
