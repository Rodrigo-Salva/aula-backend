<?php

namespace App\Actions\v1\Teacher;

use App\DTOs\v1\Teacher\TeacherDto;
use App\Models\Teacher;

class UpdateTeacherAction
{
    public function execute(Teacher $teacher, TeacherDto $dto): Teacher
    {
        $teacher->update($dto->attributes());

        return $teacher;
    }
}
