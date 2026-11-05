<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    /** El personal ve cualquier alumno; un apoderado solo los vinculados a su cuenta. */
    public function view(User $user, Student $student): bool
    {
        return $user->isStaff()
            || ($user->role === 'apoderado' && $user->students()->whereKey($student->id)->exists());
    }
}
