<?php

namespace App\Policies\v1;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('students.view');
    }

    /** El personal ve cualquier alumno; un apoderado solo los vinculados a su cuenta. */
    public function view(User $user, Student $student): bool
    {
        return $user->hasPermission('students.view')
            || ($user->hasPermission('portal.view') && $user->students()->whereKey($student->id)->exists());
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('students.manage');
    }

    public function update(User $user, Student $student): bool
    {
        return $user->hasPermission('students.manage');
    }
}
