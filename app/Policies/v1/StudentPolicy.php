<?php

namespace App\Policies\v1;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    /** El personal ve cualquier alumno; un apoderado solo los vinculados a su cuenta. */
    public function view(User $user, Student $student): bool
    {
        return $user->isStaff()
            || ($user->role === 'apoderado' && $user->students()->whereKey($student->id)->exists());
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Student $student): bool
    {
        return $user->isStaff();
    }
}
