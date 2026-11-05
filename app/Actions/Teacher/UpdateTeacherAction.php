<?php

namespace App\Actions\Teacher;

use App\DTOs\Teacher\TeacherDto;
use App\Models\Teacher;

class UpdateTeacherAction
{
    public function execute(Teacher $teacher, TeacherDto $dto): Teacher
    {
        $teacher->update($dto->attributes());

        return $teacher;
    }
}
