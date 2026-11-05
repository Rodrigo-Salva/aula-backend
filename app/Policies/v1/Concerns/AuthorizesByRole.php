<?php

namespace App\Policies\v1\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Abilities de un recurso CRUD que dependen solo del rol. La policy define `allows()`.
 */
trait AuthorizesByRole
{
    abstract protected function allows(User $user): bool;

    public function viewAny(User $user): bool
    {
        return $this->allows($user);
    }

    public function view(User $user, Model $model): bool
    {
        return $this->allows($user);
    }

    public function create(User $user): bool
    {
        return $this->allows($user);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->allows($user);
    }
}
