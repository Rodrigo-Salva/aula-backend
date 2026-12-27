<?php

namespace App\Policies\v1;

use App\Models\User;
use App\Policies\v1\Concerns\AuthorizesByRole;
use Illuminate\Database\Eloquent\Model;

/** Matrículas: administración y secretaría. */
class EnrollmentPolicy
{
    use AuthorizesByRole;

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('enrollments.view');
    }

    public function view(User $user, Model $model): bool
    {
        return $user->hasPermission('enrollments.view');
    }

    protected function allows(User $user): bool
    {
        return $user->hasPermission('enrollments.manage');
    }
}
